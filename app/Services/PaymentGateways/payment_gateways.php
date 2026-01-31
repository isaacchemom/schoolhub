<?php

/**
 * FEES MANAGEMENT MODULE - PAYMENT GATEWAY INTEGRATIONS
 * 
 * This file contains payment gateway integration classes.
 * Copy each class to: app/Services/PaymentGateways/
 */

namespace App\Services\PaymentGateways;

use App\Models\{Payment, PaymentGateway, WebhookLog};
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Exception;

// ============================================================================
// 1. PaymentGatewayInterface - Base interface for all gateways
// ============================================================================
interface PaymentGatewayInterface
{
    /**
     * Initiate a payment
     */
    public function initiatePayment(array $paymentData): array;

    /**
     * Check payment status
     */
    public function checkPaymentStatus(string $transactionId): array;

    /**
     * Handle webhook
     */
    public function handleWebhook(array $payload): bool;

    /**
     * Verify webhook signature
     */
    public function verifyWebhookSignature(string $signature, array $payload): bool;

    /**
     * Refund a payment
     */
    public function refundPayment(string $transactionId, float $amount): array;
}

// ============================================================================
// 2. MPesaGateway - M-Pesa payment integration
// ============================================================================
class MPesaGateway implements PaymentGatewayInterface
{
    protected PaymentGateway $gateway;
    protected string $baseUrl = 'https://api.safaricom.co.ke';
    protected string $sandboxUrl = 'https://sandbox.safaricom.co.ke';

    public function __construct()
    {
        $this->gateway = PaymentGateway::where('provider', 'm-pesa')->firstOrFail();
    }

    /**
     * Get access token from M-Pesa API
     */
    protected function getAccessToken(): string
    {
        $consumerKey = $this->gateway->api_key;
        $consumerSecret = $this->gateway->api_secret;
        $credentials = base64_encode("{$consumerKey}:{$consumerSecret}");

        $url = $this->isSandbox() 
            ? "{$this->sandboxUrl}/oauth/v1/generate?grant_type=client_credentials"
            : "{$this->baseUrl}/oauth/v1/generate?grant_type=client_credentials";

        $response = Http::withHeaders([
            'Authorization' => "Basic {$credentials}",
        ])->get($url);

        if (!$response->successful()) {
            throw new Exception('Failed to get M-Pesa access token');
        }

        return $response->json('access_token');
    }

    /**
     * Check if using sandbox environment
     */
    protected function isSandbox(): bool
    {
        return config('services.mpesa.sandbox', true);
    }

    /**
     * Initiate M-Pesa payment (STK Push)
     */
    public function initiatePayment(array $paymentData): array
    {
        try {
            $accessToken = $this->getAccessToken();
            $timestamp = now()->format('YmdHis');
            $password = base64_encode(
                config('services.mpesa.shortcode') . 
                config('services.mpesa.passkey') . 
                $timestamp
            );

            $url = $this->isSandbox()
                ? "{$this->sandboxUrl}/mpesa/stkpush/v1/processrequest"
                : "{$this->baseUrl}/mpesa/stkpush/v1/processrequest";

            $response = Http::withHeaders([
                'Authorization' => "Bearer {$accessToken}",
            ])->post($url, [
                'BusinessShortCode' => config('services.mpesa.shortcode'),
                'Password' => $password,
                'Timestamp' => $timestamp,
                'TransactionType' => 'CustomerPayBillOnline',
                'Amount' => (int)$paymentData['amount'],
                'PartyA' => $paymentData['phone_number'],
                'PartyB' => config('services.mpesa.shortcode'),
                'PhoneNumber' => $paymentData['phone_number'],
                'CallBackURL' => route('api.payments.webhook.mpesa'),
                'AccountReference' => $paymentData['student_id'],
                'TransactionDesc' => $paymentData['description'] ?? 'School Fees Payment',
            ]);

            if (!$response->successful()) {
                return [
                    'success' => false,
                    'error' => $response->json('errorMessage'),
                    'response' => $response->json(),
                ];
            }

            return [
                'success' => true,
                'checkout_request_id' => $response->json('CheckoutRequestID'),
                'response_code' => $response->json('ResponseCode'),
                'response_description' => $response->json('ResponseDescription'),
            ];
        } catch (Exception $e) {
            Log::error('M-Pesa payment initiation failed', [
                'error' => $e->getMessage(),
                'payment_data' => $paymentData,
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Check M-Pesa payment status
     */
    public function checkPaymentStatus(string $transactionId): array
    {
        try {
            $accessToken = $this->getAccessToken();
            $timestamp = now()->format('YmdHis');
            $password = base64_encode(
                config('services.mpesa.shortcode') . 
                config('services.mpesa.passkey') . 
                $timestamp
            );

            $url = $this->isSandbox()
                ? "{$this->sandboxUrl}/mpesa/stkpushquery/v1/query"
                : "{$this->baseUrl}/mpesa/stkpushquery/v1/query";

            $response = Http::withHeaders([
                'Authorization' => "Bearer {$accessToken}",
            ])->post($url, [
                'BusinessShortCode' => config('services.mpesa.shortcode'),
                'Password' => $password,
                'Timestamp' => $timestamp,
                'CheckoutRequestID' => $transactionId,
            ]);

            return [
                'success' => $response->successful(),
                'status' => $response->json('ResultCode') === '0' ? 'completed' : 'pending',
                'response' => $response->json(),
            ];
        } catch (Exception $e) {
            Log::error('M-Pesa status check failed', [
                'error' => $e->getMessage(),
                'transaction_id' => $transactionId,
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Handle M-Pesa webhook callback
     */
    public function handleWebhook(array $payload): bool
    {
        try {
            // Log webhook
            WebhookLog::create([
                'payment_gateway_id' => $this->gateway->id,
                'event_type' => 'mpesa_callback',
                'payload' => $payload,
                'status' => 'processing',
            ]);

            // Extract payment data
            $data = $payload['Body']['stkCallback'] ?? [];
            
            if ($data['ResultCode'] !== 0) {
                // Payment failed
                Log::info('M-Pesa payment failed', $data);
                return true;
            }

            // Extract metadata
            $metadata = collect($data['CallbackMetadata']['Item'] ?? [])
                ->keyBy('Name')
                ->map(fn($item) => $item['Value']);

            $transactionId = $metadata['MpesaReceiptNumber'] ?? null;
            $amount = $metadata['Amount'] ?? 0;
            $phoneNumber = $metadata['PhoneNumber'] ?? null;
            $transactionDate = $metadata['TransactionDate'] ?? null;

            // Find or create payment
            $payment = Payment::where('gateway_transaction_id', $transactionId)->first();
            
            if (!$payment) {
                // Create new payment record
                $payment = Payment::create([
                    'payment_reference' => 'PAY-' . strtoupper(Str::random(12)),
                    'idempotency_key' => hash('sha256', $transactionId),
                    'student_id' => $data['AccountReference'] ?? null,
                    'amount' => $amount,
                    'payment_method' => 'm-pesa',
                    'payment_date' => Carbon::createFromFormat('YmdHis', $transactionDate),
                    'status' => 'confirmed',
                    'gateway_transaction_id' => $transactionId,
                    'gateway_response' => $data,
                ]);
            } else {
                // Update existing payment
                $payment->update([
                    'status' => 'confirmed',
                    'gateway_response' => $data,
                ]);
            }

            // Trigger payment confirmation event
            event(new \App\Events\PaymentConfirmed($payment));

            return true;
        } catch (Exception $e) {
            Log::error('M-Pesa webhook handling failed', [
                'error' => $e->getMessage(),
                'payload' => $payload,
            ]);

            return false;
        }
    }

    /**
     * Verify M-Pesa webhook signature
     */
    public function verifyWebhookSignature(string $signature, array $payload): bool
    {
        $webhookSecret = $this->gateway->webhook_secret;
        $expectedSignature = hash_hmac('sha256', json_encode($payload), $webhookSecret);
        
        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Refund M-Pesa payment
     */
    public function refundPayment(string $transactionId, float $amount): array
    {
        try {
            $accessToken = $this->getAccessToken();

            $url = $this->isSandbox()
                ? "{$this->sandboxUrl}/mpesa/reversal/v1/request"
                : "{$this->baseUrl}/mpesa/reversal/v1/request";

            $response = Http::withHeaders([
                'Authorization' => "Bearer {$accessToken}",
            ])->post($url, [
                'Initiator' => config('services.mpesa.initiator'),
                'SecurityCredential' => $this->encryptSecurityCredential(
                    config('services.mpesa.initiator_password')
                ),
                'CommandID' => 'TransactionReversal',
                'TransactionID' => $transactionId,
                'Amount' => (int)$amount,
                'ReceiverParty' => config('services.mpesa.shortcode'),
                'RecieverIdentifierType' => '4',
                'ResultURL' => route('api.payments.webhook.mpesa.reversal'),
                'QueueTimeOutURL' => route('api.payments.webhook.mpesa.reversal'),
                'Remarks' => 'Refund',
                'Occasion' => 'Refund',
            ]);

            return [
                'success' => $response->successful(),
                'response' => $response->json(),
            ];
        } catch (Exception $e) {
            Log::error('M-Pesa refund failed', [
                'error' => $e->getMessage(),
                'transaction_id' => $transactionId,
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Encrypt security credential for M-Pesa
     */
    protected function encryptSecurityCredential(string $credential): string
    {
        // This is a simplified version. In production, use proper encryption
        // with M-Pesa's public certificate
        return base64_encode($credential);
    }
}

// ============================================================================
// 3. BankGateway - Bank transfer payment integration
// ============================================================================
class BankGateway implements PaymentGatewayInterface
{
    protected PaymentGateway $gateway;

    public function __construct()
    {
        $this->gateway = PaymentGateway::where('provider', 'bank_transfer')->firstOrFail();
    }

    /**
     * Initiate bank payment (generates payment details)
     */
    public function initiatePayment(array $paymentData): array
    {
        // For bank transfers, we generate payment details for the student
        $bankDetails = $this->gateway->configuration;

        return [
            'success' => true,
            'payment_method' => 'bank_transfer',
            'bank_name' => $bankDetails['bank_name'] ?? 'School Bank',
            'account_number' => $bankDetails['account_number'] ?? '',
            'account_name' => $bankDetails['account_name'] ?? '',
            'swift_code' => $bankDetails['swift_code'] ?? '',
            'reference' => "STU-{$paymentData['student_id']}-" . now()->format('YmdHis'),
            'amount' => $paymentData['amount'],
        ];
    }

    /**
     * Check bank payment status (via API or manual reconciliation)
     */
    public function checkPaymentStatus(string $transactionId): array
    {
        try {
            // This would typically query a bank API
            // For now, we check our local payment records
            $payment = Payment::where('gateway_transaction_id', $transactionId)->first();

            return [
                'success' => true,
                'status' => $payment?->status ?? 'pending',
                'payment_id' => $payment?->id,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Handle bank webhook (from bank API)
     */
    public function handleWebhook(array $payload): bool
    {
        try {
            // Log webhook
            WebhookLog::create([
                'payment_gateway_id' => $this->gateway->id,
                'event_type' => 'bank_transfer_notification',
                'payload' => $payload,
                'status' => 'processing',
            ]);

            // Extract payment data from bank webhook
            $transactionId = $payload['transaction_id'] ?? $payload['reference'] ?? null;
            $amount = $payload['amount'] ?? 0;
            $senderAccount = $payload['sender_account'] ?? null;
            $transactionDate = $payload['transaction_date'] ?? null;

            // Find payment by reference
            $reference = $payload['reference'] ?? null;
            $studentId = $this->extractStudentIdFromReference($reference);

            // Find or create payment
            $payment = Payment::where('gateway_transaction_id', $transactionId)
                ->orWhere(function ($query) use ($studentId, $amount) {
                    $query->where('student_id', $studentId)
                        ->where('amount', $amount)
                        ->where('payment_method', 'bank_transfer')
                        ->where('status', 'pending');
                })
                ->first();

            if (!$payment) {
                // Create new payment record
                $payment = Payment::create([
                    'payment_reference' => $reference,
                    'idempotency_key' => hash('sha256', $transactionId),
                    'student_id' => $studentId,
                    'amount' => $amount,
                    'payment_method' => 'bank_transfer',
                    'payment_date' => Carbon::parse($transactionDate ?? now()),
                    'status' => 'confirmed',
                    'gateway_transaction_id' => $transactionId,
                    'gateway_response' => $payload,
                ]);
            } else {
                // Update existing payment
                $payment->update([
                    'status' => 'confirmed',
                    'gateway_transaction_id' => $transactionId,
                    'gateway_response' => $payload,
                ]);
            }

            // Trigger payment confirmation event
            event(new \App\Events\PaymentConfirmed($payment));

            return true;
        } catch (Exception $e) {
            Log::error('Bank webhook handling failed', [
                'error' => $e->getMessage(),
                'payload' => $payload,
            ]);

            return false;
        }
    }

    /**
     * Verify bank webhook signature
     */
    public function verifyWebhookSignature(string $signature, array $payload): bool
    {
        $webhookSecret = $this->gateway->webhook_secret;
        $expectedSignature = hash_hmac('sha256', json_encode($payload), $webhookSecret);
        
        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Refund bank payment (typically manual or via bank API)
     */
    public function refundPayment(string $transactionId, float $amount): array
    {
        return [
            'success' => true,
            'message' => 'Bank refund initiated. Please process manually through your bank.',
            'transaction_id' => $transactionId,
        ];
    }

    /**
     * Extract student ID from payment reference
     */
    protected function extractStudentIdFromReference(string $reference): ?int
    {
        // Expected format: STU-{student_id}-{timestamp}
        if (preg_match('/STU-(\d+)-/', $reference, $matches)) {
            return (int)$matches[1];
        }

        return null;
    }
}

// ============================================================================
// 4. PaymentGatewayManager - Factory for managing gateways
// ============================================================================
class PaymentGatewayManager
{
    /**
     * Get gateway instance by provider
     */
    public static function getGateway(string $provider): PaymentGatewayInterface
    {
        return match($provider) {
            'm-pesa' => new MPesaGateway(),
            'bank_transfer' => new BankGateway(),
            default => throw new Exception("Unknown payment gateway: {$provider}"),
        };
    }

    /**
     * Get all active gateways
     */
    public static function getActiveGateways(): array
    {
        return PaymentGateway::where('is_active', true)
            ->get()
            ->mapWithKeys(fn($gateway) => [
                $gateway->provider => self::getGateway($gateway->provider)
            ])
            ->toArray();
    }

    /**
     * Initiate payment with best available gateway
     */
    public static function initiatePayment(array $paymentData): array
    {
        $gateway = self::getGateway($paymentData['payment_method'] ?? 'm-pesa');
        return $gateway->initiatePayment($paymentData);
    }
}

// ============================================================================
// 5. WebhookProcessor - Process and validate webhooks
// ============================================================================
class WebhookProcessor
{
    /**
     * Process incoming webhook
     */
    public static function process(string $provider, array $payload, string $signature = ''): bool
    {
        try {
            // Get gateway
            $gateway = PaymentGatewayManager::getGateway($provider);

            // Verify signature
            if (!empty($signature) && !$gateway->verifyWebhookSignature($signature, $payload)) {
                Log::warning("Invalid webhook signature for provider: {$provider}");
                return false;
            }

            // Handle webhook
            return $gateway->handleWebhook($payload);
        } catch (Exception $e) {
            Log::error("Webhook processing failed for provider: {$provider}", [
                'error' => $e->getMessage(),
                'payload' => $payload,
            ]);

            return false;
        }
    }

    /**
     * Retry failed webhooks
     */
    public static function retryFailedWebhooks(): void
    {
        $failedWebhooks = WebhookLog::where('status', 'failed')
            ->where('created_at', '>=', now()->subHours(24))
            ->get();

        foreach ($failedWebhooks as $webhook) {
            try {
                $gateway = PaymentGatewayManager::getGateway($webhook->paymentGateway->provider);
                
                if ($gateway->handleWebhook($webhook->payload)) {
                    $webhook->markAsProcessed();
                }
            } catch (Exception $e) {
                Log::error("Webhook retry failed", [
                    'webhook_id' => $webhook->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}

// ============================================================================
// 6. PaymentReconciliationService - Reconcile payments
// ============================================================================
class PaymentReconciliationService
{
    /**
     * Reconcile pending payments
     */
    public static function reconcilePendingPayments(): void
    {
        $pendingPayments = Payment::where('status', 'confirmed')
            ->whereDoesntHave('reconciliation')
            ->get();

        foreach ($pendingPayments as $payment) {
            self::reconcilePayment($payment);
        }
    }

    /**
     * Reconcile a single payment
     */
    public static function reconcilePayment(Payment $payment): void
    {
        try {
            // Check if payment matches an invoice
            if ($payment->invoice) {
                // Update invoice payment status
                $invoice = $payment->invoice;
                $newPaidAmount = min($invoice->paid_amount + $payment->amount, $invoice->amount);
                
                $status = match(true) {
                    $newPaidAmount >= $invoice->amount => 'paid',
                    $newPaidAmount > 0 => 'partial',
                    default => 'sent',
                };

                $invoice->update([
                    'paid_amount' => $newPaidAmount,
                    'status' => $status,
                ]);
            }

            // Update payment status
            $payment->update(['status' => 'reconciled']);

            // Create reconciliation record
            \App\Models\PaymentReconciliation::create([
                'payment_id' => $payment->id,
                'reconciliation_date' => now(),
            ]);

            // Record ledger entry
            app(\App\Services\Payments\LedgerService::class)->recordPaymentEntry($payment);

            Log::info("Payment reconciled", ['payment_id' => $payment->id]);
        } catch (Exception $e) {
            Log::error("Payment reconciliation failed", [
                'payment_id' => $payment->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
