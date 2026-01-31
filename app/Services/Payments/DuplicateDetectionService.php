'''<?php

namespace App\Services\Payments;

use App\Models\{Payment, PaymentDuplicate};
use Illuminate\Support\Str;
use Carbon\Carbon;

class DuplicateDetectionService
{
    /**
     * Check if a payment is a duplicate
     */
    public function isDuplicate(array $paymentData): ?Payment
    {
        // Check by idempotency key
        if (!empty($paymentData['idempotency_key'])) {
            $duplicate = Payment::where('idempotency_key', $paymentData['idempotency_key'])->first();
            if ($duplicate) {
                return $duplicate;
            }
        }

        // Check by gateway transaction ID
        if (!empty($paymentData['gateway_transaction_id'])) {
            $duplicate = Payment::where('gateway_transaction_id', $paymentData['gateway_transaction_id'])
                ->where('status', '!=', 'failed')
                ->first();
            if ($duplicate) {
                return $duplicate;
            }
        }

        // Check by amount + timestamp (within 5 minutes)
        if (!empty($paymentData['student_id']) && !empty($paymentData['amount'])) {
            $fiveMinutesAgo = now()->subMinutes(5);
            $duplicate = Payment::where('student_id', $paymentData['student_id'])
                ->where('amount', $paymentData['amount'])
                ->where('payment_date', '>=', $fiveMinutesAgo)
                ->where('status', '!=', 'failed')
                ->first();
            if ($duplicate) {
                return $duplicate;
            }
        }

        return null;
    }

    /**
     * Generate idempotency key
     */
    public function generateIdempotencyKey(array $paymentData): string
    {
        $key = sprintf(
            '%s-%s-%s-%s',
            $paymentData['student_id'] ?? '',
            $paymentData['amount'] ?? '',
            $paymentData['payment_method'] ?? '',
            $paymentData['payment_date'] ?? now()->timestamp
        );

        return hash('sha256', $key);
    }

    /**
     * Record duplicate payment
     */
    public function recordDuplicate(Payment $original, Payment $duplicate, string $detectionMethod): PaymentDuplicate
    {
        return PaymentDuplicate::create([
            'original_payment_id' => $original->id,
            'duplicate_payment_id' => $duplicate->id,
            'detection_method' => $detectionMethod,
            'detected_at' => now(),
            'resolution_status' => 'pending',
        ]);
    }

    /**
     * Resolve duplicate by reversing the duplicate payment
     */
    public function resolveDuplicate(PaymentDuplicate $duplicate, string $notes = ''): void
    {
        $duplicate->duplicatePayment->update([
            'status' => 'reversed',
            'notes' => $notes ?? 'Duplicate payment - reversed',
        ]);

        $duplicate->resolve($notes);
    }

    /**
     * Get pending duplicates
     */
    public function getPendingDuplicates()
    {
        return PaymentDuplicate::where('resolution_status', 'pending')->get();
    }
}'''
