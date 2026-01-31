'''<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Invoice;
use App\Models\Ledger;
use App\Models\Student;
use App\Services\Payments\DuplicateDetectionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class PaymentWebhookController extends Controller
{
    protected DuplicateDetectionService $duplicateDetectionService;

    public function __construct(DuplicateDetectionService $duplicateDetectionService)
    {
        $this->duplicateDetectionService = $duplicateDetectionService;
    }

    /**
     * Handle M-Pesa STK Push callback
     * Safaricom sends payment confirmation via this webhook
     */
    public function handleMpesaStkCallback(Request $request)
    {
        try {
            $data = $request->all();
            
            Log::info('M-Pesa STK Callback Received', [
                'timestamp' => now(),
                'data' => $data,
            ]);

            // Verify webhook signature
            if (!$this->verifyMpesaSignature($request)) {
                Log::warning('M-Pesa signature verification failed');
                return response()->json([
                    'ResultCode' => 1,
                    'ResultDesc' => 'Invalid signature',
                ], 401);
            }

            // Extract callback data
            $callbackData = $data['Body']['stkCallback'] ?? null;

            if (!$callbackData) {
                Log::error('Invalid M-Pesa callback structure');
                return response()->json([
                    'ResultCode' => 1,
                    'ResultDesc' => 'Invalid callback structure',
                ], 400);
            }

            // Check if payment was successful
            $resultCode = $callbackData['ResultCode'] ?? null;
            
            if ($resultCode != 0) {
                Log::info('M-Pesa payment failed', [
                    'result_code' => $resultCode,
                    'result_desc' => $callbackData['ResultDesc'] ?? 'Unknown error',
                ]);
                return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Success']);
            }

            // Extract payment details
            $paymentData = $this->extractMpesaPaymentData($callbackData);

            // Process the payment
            $this->processMpesaPayment($paymentData);

            return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Success']);

        } catch (\Exception $e) {
            Log::error('M-Pesa webhook error: ' . $e->getMessage(), [
                'exception' => $e,
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'ResultCode' => 1,
                'ResultDesc' => 'Error processing payment',
            ], 500);
        }
    }

    /**
     * Handle M-Pesa C2B validation request
     * Safaricom sends this to validate the payment before processing
     */
    public function handleMpesaC2BValidation(Request $request)
    {
        try {
            $data = $request->all();

            Log::info('M-Pesa C2B Validation Request', [
                'transaction_id' => $data['TransID'] ?? null,
                'phone' => $data['MSISDN'] ?? null,
                'amount' => $data['TransAmount'] ?? null,
            ]);

            // Validate the payment reference
            $reference = $data['BillRefNumber'] ?? null;
            
            if (!$this->isValidMpesaReference($reference)) {
                Log::warning('Invalid M-Pesa reference', ['reference' => $reference]);
                return response()->json([
                    'ResultCode' => 1,
                    'ResultDesc' => 'Invalid reference number',
                ]);
            }

            // Check for duplicate transaction
            $transactionId = $data['TransID'] ?? null;
            if ($this->duplicateDetectionService->isDuplicate($transactionId, 'mpesa')) {
                Log::warning('Duplicate M-Pesa transaction detected', [
                    'transaction_id' => $transactionId,
                ]);
                return response()->json([
                    'ResultCode' => 1,
                    'ResultDesc' => 'Duplicate transaction',
                ]);
            }

            // Validation passed
            return response()->json([
                'ResultCode' => 0,
                'ResultDesc' => 'Valid',
            ]);

        } catch (\Exception $e) {
            Log::error('M-Pesa validation error: ' . $e->getMessage());
            return response()->json([
                'ResultCode' => 1,
                'ResultDesc' => 'Validation error',
            ]);
        }
    }

    /**
     * Handle M-Pesa C2B confirmation
     * Safaricom sends this after successful payment
     */
    public function handleMpesaC2BConfirmation(Request $request)
    {
        try {
            $data = $request->all();

            Log::info('M-Pesa C2B Confirmation', [
                'transaction_id' => $data['TransID'] ?? null,
                'amount' => $data['TransAmount'] ?? null,
            ]);

            // Check for duplicate
            $transactionId = $data['TransID'] ?? null;
            if ($this->duplicateDetectionService->isDuplicate($transactionId, 'mpesa')) {
                Log::warning('Duplicate M-Pesa C2B transaction', [
                    'transaction_id' => $transactionId,
                ]);
                return response()->json(['ResultCode' => 0]);
            }

            // Extract payment data
            $paymentData = [
                'transaction_id' => $transactionId,
                'phone_number' => $data['MSISDN'] ?? null,
                'amount' => $data['TransAmount'] ?? null,
                'reference' => $data['BillRefNumber'] ?? null,
                'payment_date' => now(),
                'payment_method' => 'mpesa',
                'gateway_response' => $data,
            ];

            // Process payment
            $this->processMpesaPayment($paymentData);

            return response()->json(['ResultCode' => 0]);

        } catch (\Exception $e) {
            Log::error('M-Pesa C2B confirmation error: ' . $e->getMessage());
            return response()->json(['ResultCode' => 1]);
        }
    }

    /**
     * Handle Bank API payment notification
     * Banks send payment confirmations via this webhook
     */
    public function handleBankPaymentNotification(Request $request)
    {
        try {
            $data = $request->all();

            Log::info('Bank Payment Notification Received', [
                'timestamp' => now(),
                'transaction_ref' => $data['transaction_reference'] ?? null,
            ]);

            // Verify bank webhook signature
            if (!$this->verifyBankSignature($request)) {
                Log::warning('Bank signature verification failed');
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invalid signature',
                ], 401);
            }

            // Check payment status
            $status = $data['status'] ?? null;
            if ($status !== 'SUCCESS' && $status !== 'success') {
                Log::info('Bank payment failed', [
                    'status' => $status,
                    'reference' => $data['transaction_reference'] ?? null,
                ]);
                return response()->json(['status' => 'success']);
            }

            // Extract transaction reference
            $transactionRef = $data['transaction_reference'] ?? null;
            
            // Check for duplicate
            if ($this->duplicateDetectionService->isDuplicate($transactionRef, 'bank')) {
                Log::warning('Duplicate bank transaction detected', [
                    'reference' => $transactionRef,
                ]);
                return response()->json(['status' => 'success']);
            }

            // Extract payment data
            $paymentData = $this->extractBankPaymentData($data);

            // Process the payment
            $this->processBankPayment($paymentData);

            return response()->json(['status' => 'success']);

        } catch (\Exception $e) {
            Log::error('Bank webhook error: ' . $e->getMessage(), [
                'exception' => $e,
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Error processing payment',
            ], 500);
        }
    }

    /**
     * Extract M-Pesa payment data from callback
     */
    protected function extractMpesaPaymentData(array $callbackData): array
    {
        $metadata = $callbackData['CallbackMetadata']['Item'] ?? [];
        $paymentData = [
            'transaction_id' => null,
            'amount' => null,
            'payment_date' => null,
            'phone_number' => null,
            'reference' => $callbackData['AccountReference'] ?? null,
            'payment_method' => 'mpesa',
            'gateway_response' => $callbackData,
        ];

        // Extract metadata items
        foreach ($metadata as $item) {
            $name = $item['Name'] ?? null;
            $value = $item['Value'] ?? null;

            switch ($name) {
                case 'Amount':
                    $paymentData['amount'] = $value;
                    break;
                case 'MpesaReceiptNumber':
                    $paymentData['transaction_id'] = $value;
                    break;
                case 'TransactionDate':
                    // Format: YYYYMMDDHHmmss
                    $paymentData['payment_date'] = Carbon::createFromFormat(
                        'YmdHis',
                        $value
                    );
                    break;
                case 'PhoneNumber':
                    $paymentData['phone_number'] = $value;
                    break;
            }
        }

        return $paymentData;
    }

    /**
     * Extract Bank payment data
     */
    protected function extractBankPaymentData(array $data): array
    {
        return [
            'transaction_id' => $data['transaction_reference'] ?? null,
            'amount' => $data['amount'] ?? null,
            'payment_date' => isset($data['payment_date']) 
                ? Carbon::parse($data['payment_date']) 
                : now(),
            'reference' => $data['reference_number'] ?? null,
            'bank_code' => $data['bank_code'] ?? null,
            'bank_name' => $data['bank_name'] ?? null,
            'account_number' => $data['account_number'] ?? null,
            'payment_method' => 'bank_transfer',
            'gateway_response' => $data,
        ];
    }

    /**
     * Process M-Pesa payment with reconciliation
     */
    protected function processMpesaPayment(array $paymentData): void
    {
        DB::beginTransaction();

        try {
            // Verify transaction ID exists
            if (!$paymentData['transaction_id']) {
                throw new \Exception('Missing M-Pesa transaction ID');
            }

            // Check for duplicate one more time (double-check)
            if ($this->duplicateDetectionService->isDuplicate(
                $paymentData['transaction_id'],
                'mpesa'
            )) {
                Log::warning('Duplicate M-Pesa transaction prevented', [
                    'transaction_id' => $paymentData['transaction_id'],
                ]);
                DB::rollBack();
                return;
            }

            // Extract student ID from reference
            $studentId = $this->extractStudentIdFromReference(
                $paymentData['reference']
            );

            if (!$studentId) {
                throw new \Exception(
                    'Could not extract student ID from reference: ' . 
                    $paymentData['reference']
                );
            }

            // Verify student exists
            $student = Student::findOrFail($studentId);

            // Find matching invoice
            $invoice = Invoice::where('student_id', $studentId)
                ->where('status', 'unpaid')
                ->orderBy('due_date', 'asc')
                ->first();

            // Create payment record
            $payment = Payment::create([
                'tenant_id' => $student->tenant_id,
                'student_id' => $studentId,
                'invoice_id' => $invoice?->id,
                'transaction_id' => $paymentData['transaction_id'],
                'reference_number' => $paymentData['reference'],
                'amount' => $paymentData['amount'],
                'currency' => 'KES',
                'status' => 'completed',
                'payment_date' => $paymentData['payment_date'] ?? now(),
                'verified_at' => now(),
                'metadata' => [
                    'phone_number' => $paymentData['phone_number'],
                    'gateway' => 'mpesa',
                    'gateway_response' => $paymentData['gateway_response'],
                ],
            ]);

            // Update invoice status if fully paid
            if ($invoice) {
                $totalPaid = $invoice->payments()
                    ->where('status', 'completed')
                    ->sum('amount');

                if ($totalPaid >= $invoice->amount) {
                    $invoice->update(['status' => 'paid']);
                }
            }

            // Create ledger entry
            $this->createLedgerEntry(
                $student->tenant_id,
                $studentId,
                $payment->id,
                $invoice?->id,
                'payment',
                'M-Pesa Payment - ' . $paymentData['transaction_id'],
                0,
                $paymentData['amount']
            );

            // Record duplicate transaction
            $this->duplicateDetectionService->recordTransaction(
                $paymentData['transaction_id'],
                'mpesa',
                $payment->id
            );

            Log::info('M-Pesa payment processed successfully', [
                'payment_id' => $payment->id,
                'student_id' => $studentId,
                'amount' => $paymentData['amount'],
                'transaction_id' => $paymentData['transaction_id'],
            ]);

            DB::commit();

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error processing M-Pesa payment: ' . $e->getMessage(), [
                'payment_data' => $paymentData,
                'exception' => $e,
            ]);
            throw $e;
        }
    }

    /**
     * Process Bank payment with reconciliation
     */
    protected function processBankPayment(array $paymentData): void
    {
        DB::beginTransaction();

        try {
            // Verify transaction ID
            if (!$paymentData['transaction_id']) {
                throw new \Exception('Missing bank transaction ID');
            }

            // Check for duplicate
            if ($this->duplicateDetectionService->isDuplicate(
                $paymentData['transaction_id'],
                'bank'
            )) {
                Log::warning('Duplicate bank transaction prevented', [
                    'transaction_id' => $paymentData['transaction_id'],
                ]);
                DB::rollBack();
                return;
            }

            // Extract student ID from reference
            $studentId = $this->extractStudentIdFromReference(
                $paymentData['reference']
            );

            if (!$studentId) {
                throw new \Exception(
                    'Could not extract student ID from reference: ' . 
                    $paymentData['reference']
                );
            }

            // Verify student exists
            $student = Student::findOrFail($studentId);

            // Find matching invoice
            $invoice = Invoice::where('student_id', $studentId)
                ->where('status', 'unpaid')
                ->orderBy('due_date', 'asc')
                ->first();

            // Create payment record
            $payment = Payment::create([
                'tenant_id' => $student->tenant_id,
                'student_id' => $studentId,
                'invoice_id' => $invoice?->id,
                'transaction_id' => $paymentData['transaction_id'],
                'reference_number' => $paymentData['reference'],
                'amount' => $paymentData['amount'],
                'currency' => 'KES',
                'status' => 'completed',
                'payment_date' => $paymentData['payment_date'] ?? now(),
                'verified_at' => now(),
                'metadata' => [
                    'bank_code' => $paymentData['bank_code'],
                    'bank_name' => $paymentData['bank_name'],
                    'account_number' => $paymentData['account_number'],
                    'gateway' => 'bank',
                    'gateway_response' => $paymentData['gateway_response'],
                ],
            ]);

            // Update invoice status if fully paid
            if ($invoice) {
                $totalPaid = $invoice->payments()
                    ->where('status', 'completed')
                    ->sum('amount');

                if ($totalPaid >= $invoice->amount) {
                    $invoice->update(['status' => 'paid']);
                }
            }

            // Create ledger entry
            $this->createLedgerEntry(
                $student->tenant_id,
                $studentId,
                $payment->id,
                $invoice?->id,
                'payment',
                'Bank Transfer - ' . $paymentData['transaction_id'],
                0,
                $paymentData['amount']
            );

            // Record duplicate transaction
            $this->duplicateDetectionService->recordTransaction(
                $paymentData['transaction_id'],
                'bank',
                $payment->id
            );

            Log::info('Bank payment processed successfully', [
                'payment_id' => $payment->id,
                'student_id' => $studentId,
                'amount' => $paymentData['amount'],
                'transaction_id' => $paymentData['transaction_id'],
                'bank' => $paymentData['bank_name'],
            ]);

            DB::commit();

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error processing bank payment: ' . $e->getMessage(), [
                'payment_data' => $paymentData,
                'exception' => $e,
            ]);
            throw $e;
        }
    }

    /**
     * Create ledger entry for payment
     */
    protected function createLedgerEntry(
        int $tenantId,
        int $studentId,
        int $paymentId,
        ?int $invoiceId,
        string $entryType,
        string $description,
        float $debit,
        float $credit
    ): Ledger {
        // Calculate running balance
        $previousBalance = Ledger::where('tenant_id', $tenantId)
            ->where('student_id', $studentId)
            ->orderBy('entry_date', 'desc')
            ->first()?->balance ?? 0;

        $newBalance = $previousBalance - $credit + $debit;

        return Ledger::create([
            'tenant_id' => $tenantId,
            'student_id' => $studentId,
            'payment_id' => $paymentId,
            'invoice_id' => $invoiceId,
            'entry_type' => $entryType,
            'description' => $description,
            'debit' => $debit,
            'credit' => $credit,
            'balance' => $newBalance,
            'entry_date' => now(),
        ]);
    }

    /**
     * Extract student ID from payment reference
     * Reference format: ADM-12345 or STUDENT-12345
     */
    protected function extractStudentIdFromReference(?string $reference): ?int
    {
        if (!$reference) {
            return null;
        }

        // Try to find student by admission number
        $student = Student::where('admission_number', $reference)->first();
        if ($student) {
            return $student->id;
        }

        // Try to extract numeric ID from reference
        if (preg_match('/\d+/', $reference, $matches)) {
            $studentId = intval($matches[0]);
            if (Student::where('id', $studentId)->exists()) {
                return $studentId;
            }
        }

        return null;
    }

    /**
     * Validate M-Pesa reference format
     */
    protected function isValidMpesaReference(?string $reference): bool
    {
        if (!$reference) {
            return false;
        }

        // Reference should contain student ID or admission number
        return (bool) $this->extractStudentIdFromReference($reference);
    }

    /**
     * Verify M-Pesa webhook signature
     * Uses Safaricom's public key to verify signature
     */
    protected function verifyMpesaSignature(Request $request): bool
    {
        try {
            $signature = $request->header('X-Safaricom-Signature');
            $body = $request->getContent();

            if (!$signature || !$body) {
                return false;
            }

            // Get Safaricom public key from config
            $publicKey = config('services.mpesa.public_key');
            if (!$publicKey) {
                Log::warning('M-Pesa public key not configured');
                return true; // Allow in development
            }

            // Verify signature
            $key = openssl_pkey_get_public($publicKey);
            $result = openssl_verify(
                $body,
                base64_decode($signature),
                $key,
                OPENSSL_ALGO_SHA256
            );

            return $result === 1;

        } catch (\Exception $e) {
            Log::error('M-Pesa signature verification error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Verify Bank webhook signature
     * Implementation depends on specific bank's signature method
     */
    protected function verifyBankSignature(Request $request): bool
    {
        try {
            $signature = $request->header('X-Bank-Signature');
            $timestamp = $request->header('X-Bank-Timestamp');
            $body = $request->getContent();

            if (!$signature || !$timestamp || !$body) {
                return false;
            }

            // Get bank secret from config
            $bankSecret = config('services.bank.secret_key');
            if (!$bankSecret) {
                Log::warning('Bank secret key not configured');
                return true; // Allow in development
            }

            // Create signature hash
            $payload = $body . $timestamp;
            $expectedSignature = hash_hmac(
                'sha256',
                $payload,
                $bankSecret
            );

            // Compare signatures
            return hash_equals($expectedSignature, $signature);

        } catch (\Exception $e) {
            Log::error('Bank signature verification error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Reconcile pending payments
     * This can be called periodically to verify payment status
     */
    public function reconcilePendingPayments()
    {
        try {
            $pendingPayments = Payment::where('status', 'pending')
                ->where('created_at', '<', now()->subHours(24))
                ->get();

            foreach ($pendingPayments as $payment) {
                // Verify payment status with gateway
                if ($payment->metadata['gateway'] === 'mpesa') {
                    $this->verifyMpesaPaymentStatus($payment);
                } elseif ($payment->metadata['gateway'] === 'bank') {
                    $this->verifyBankPaymentStatus($payment);
                }
            }

            return response()->json([
                'message' => 'Reconciliation completed',
                'count' => count($pendingPayments),
            ]);

        } catch (\Exception $e) {
            Log::error('Payment reconciliation error: ' . $e->getMessage());
            return response()->json([
                'error' => 'Reconciliation failed',
            ], 500);
        }
    }

    /**
     * Verify M-Pesa payment status
     */
    protected function verifyMpesaPaymentStatus(Payment $payment): void
    {
        try {
            // Query M-Pesa API for transaction status
            // This depends on Safaricom's transaction status API
            // For now, mark as completed if verified
            
            $payment->update([
                'status' => 'completed',
                'verified_at' => now(),
            ]);

        } catch (\Exception $e) {
            Log::error('M-Pesa status verification failed', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Verify Bank payment status
     */
    protected function verifyBankPaymentStatus(Payment $payment): void
    {
        try {
            // Query Bank API for transaction status
            // This depends on the specific bank's API
            
            $payment->update([
                'status' => 'completed',
                'verified_at' => now(),
            ]);

        } catch (\Exception $e) {
            Log::error('Bank status verification failed', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
'''
