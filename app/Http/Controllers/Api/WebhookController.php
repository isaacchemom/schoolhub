'''<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Subscription\SubscriptionService;
use App\Services\Payments\PaymentService;
use Illuminate\Http\Request;
use Stripe\Webhook;
use Stripe\Exception\SignatureVerificationException;

class WebhookController extends Controller
{
    protected SubscriptionService $subscriptionService;
    protected PaymentService $paymentService;

    public function __construct(
        SubscriptionService $subscriptionService,
        PaymentService $paymentService
    ) {
        $this->subscriptionService = $subscriptionService;
        $this->paymentService = $paymentService;
    }

    /**
     * Handle Stripe webhooks
     */
    public function handleStripeWebhook(Request $request)
    {
        $payload = $request->getContent();
        $sig_header = $request->header('Stripe-Signature');
        $endpoint_secret = config('services.stripe.webhook_secret');

        try {
            $event = Webhook::constructEvent($payload, $sig_header, $endpoint_secret);
        } catch (SignatureVerificationException $e) {
            return response()->json(['error' => 'Invalid signature'], 400);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Invalid payload'], 400);
        }

        // Handle different event types
        switch ($event->type) {
            case 'customer.subscription.created':
                $this->subscriptionService->handleSubscriptionCreated($event->data);
                break;

            case 'customer.subscription.updated':
                $this->subscriptionService->handleSubscriptionUpdated($event->data);
                break;

            case 'customer.subscription.deleted':
                $this->subscriptionService->handleSubscriptionDeleted($event->data);
                break;

            case 'invoice.payment_succeeded':
                $this->subscriptionService->handleInvoicePaymentSucceeded($event->data);
                break;

            case 'invoice.payment_failed':
                $this->subscriptionService->handleInvoicePaymentFailed($event->data);
                break;

            case 'charge.succeeded':
                // Handle student payment
                $this->handleChargeSucceeded($event->data);
                break;

            case 'charge.failed':
                // Handle failed student payment
                $this->handleChargeFailed($event->data);
                break;

            default:
                // Unhandled event type
                break;
        }

        return response()->json(['success' => true]);
    }

    /**
     * Handle M-Pesa payment webhook
     */
    public function handleMpesaWebhook(Request $request)
    {
        try {
            $data = $request->all();

            // Verify webhook signature
            if (!$this->verifyMpesaSignature($request)) {
                return response()->json(['error' => 'Invalid signature'], 400);
            }

            // Extract payment information
            $result = $data['Body']['stkCallback'] ?? null;

            if (!$result) {
                return response()->json(['error' => 'Invalid payload'], 400);
            }

            // Check if payment was successful
            if ($result['ResultCode'] != 0) {
                return response()->json(['error' => 'Payment failed'], 400);
            }

            // Extract payment details
            $callbackMetadata = $result['CallbackMetadata']['Item'] ?? [];
            $paymentData = $this->extractMpesaPaymentData($callbackMetadata, $result);

            // Process payment
            $this->paymentService->processPayment($paymentData);

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            \Log::error('M-Pesa webhook error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Handle Bank API payment webhook
     */
    public function handleBankWebhook(Request $request)
    {
        try {
            $data = $request->all();

            // Verify webhook signature
            if (!$this->verifyBankSignature($request)) {
                return response()->json(['error' => 'Invalid signature'], 400);
            }

            // Extract payment information
            $paymentData = [
                'student_id' => $this->matchStudentFromBankReference($data['reference']),
                'amount' => $data['amount'],
                'payment_method' => 'bank_transfer',
                'payment_date' => now(),
                'gateway_transaction_id' => $data['transaction_id'],
                'gateway_response' => $data,
                'status' => 'confirmed',
            ];

            // Process payment
            $this->paymentService->processPayment($paymentData);

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            \Log::error('Bank webhook error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Extract M-Pesa payment data from callback metadata
     */
    private function extractMpesaPaymentData(array $callbackMetadata, array $result): array
    {
        $data = [];

        foreach ($callbackMetadata as $item) {
            $name = $item['Name'] ?? null;
            $value = $item['Value'] ?? null;

            switch ($name) {
                case 'Amount':
                    $data['amount'] = $value;
                    break;
                case 'MpesaReceiptNumber':
                    $data['gateway_transaction_id'] = $value;
                    break;
                case 'TransactionDate':
                    $data['payment_date'] = \Carbon\Carbon::createFromFormat('YmdHis', $value);
                    break;
                case 'PhoneNumber':
                    $data['phone_number'] = $value;
                    break;
            }
        }

        // Extract student ID from account reference
        $data['student_id'] = $result['AccountReference'] ?? null;
        $data['payment_method'] = 'm-pesa';
        $data['status'] = 'confirmed';
        $data['gateway_response'] = $result;

        return $data;
    }

    /**
     * Verify M-Pesa webhook signature
     */
    private function verifyMpesaSignature(Request $request): bool
    {
        // Implement M-Pesa signature verification
        // This depends on your M-Pesa provider's implementation
        return true;
    }

    /**
     * Verify Bank webhook signature
     */
    private function verifyBankSignature(Request $request): bool
    {
        // Implement Bank API signature verification
        return true;
    }

    /**
     * Match student from bank transfer reference
     */
    private function matchStudentFromBankReference(string $reference): ?int
    {
        // Try to extract student ID from reference
        // Reference format: STUDENT_ID or ADM_NUMBER
        // This depends on your bank's reference format
        return null;
    }

    /**
     * Handle Stripe charge succeeded
     */
    private function handleChargeSucceeded(array $data)
    {
        $charge = $data['object'];

        // Extract student payment information
        $studentId = $charge['metadata']['student_id'] ?? null;
        $invoiceId = $charge['metadata']['invoice_id'] ?? null;

        if ($studentId) {
            $this->paymentService->processPayment([
                'student_id' => $studentId,
                'invoice_id' => $invoiceId,
                'amount' => $charge['amount'] / 100, // Stripe uses cents
                'payment_method' => 'online',
                'payment_date' => now(),
                'gateway_transaction_id' => $charge['id'],
                'gateway_response' => $charge,
                'status' => 'confirmed',
            ]);
        }
    }

    /**
     * Handle Stripe charge failed
     */
    private function handleChargeFailed(array $data)
    {
        $charge = $data['object'];

        // Log failed payment
        \Log::warning('Payment failed via Stripe', [
            'charge_id' => $charge['id'],
            'student_id' => $charge['metadata']['student_id'] ?? null,
            'amount' => $charge['amount'],
            'failure_message' => $charge['failure_message'] ?? null,
        ]);
    }
}'''
