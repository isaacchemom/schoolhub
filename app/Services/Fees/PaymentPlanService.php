'''<?php

namespace App\Services\Fees;

use App\Models\{
    Student, PaymentPlan, PaymentPlanInstallment, Invoice
};
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Carbon\Carbon;

class PaymentPlanService
{
    /**
     * Create a payment plan
     */
    public function createPaymentPlan(
        Student $student,
        float $totalAmount,
        int $numberOfInstallments,
        Carbon $startDate,
        ?Invoice $invoice = null
    ): PaymentPlan {
        $installmentAmount = $totalAmount / $numberOfInstallments;
        $endDate = $startDate->copy()->addMonths($numberOfInstallments);

        $plan = PaymentPlan::create([
            'student_id' => $student->id,
            'invoice_id' => $invoice?->id,
            'total_amount' => $totalAmount,
            'number_of_installments' => $numberOfInstallments,
            'installment_amount' => $installmentAmount,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => 'active',
        ]);

        // Create installments
        for ($i = 1; $i <= $numberOfInstallments; $i++) {
            $dueDate = $startDate->copy()->addMonths($i - 1);
            
            PaymentPlanInstallment::create([
                'payment_plan_id' => $plan->id,
                'installment_number' => $i,
                'amount' => $installmentAmount,
                'due_date' => $dueDate,
                'status' => 'pending',
            ]);
        }

        return $plan->load('installments');
    }

    /**
     * Mark installment as paid
     */
    public function markInstallmentAsPaid(PaymentPlanInstallment $installment): PaymentPlanInstallment
    {
        $installment->update([
            'status' => 'paid',
            'paid_date' => now(),
        ]);

        // Check if all installments are paid
        $plan = $installment->paymentPlan;
        if ($plan->installments()->where('status', '!=', 'paid')->doesntExist()) {
            $plan->update(['status' => 'completed']);
        }

        return $installment;
    }

    /**
     * Get active payment plans for a student
     */
    public function getActivePaymentPlans(Student $student): EloquentCollection
    {
        return PaymentPlan::where('student_id', $student->id)
            ->where('status', 'active')
            ->get();
    }

    /**
     * Get overdue installments
     */
    public function getOverdueInstallments(): EloquentCollection
    {
        return PaymentPlanInstallment::where('due_date', '<', now())
            ->where('status', 'pending')
            ->get();
    }

    /**
     * Cancel a payment plan
     */
    public function cancelPaymentPlan(PaymentPlan $plan, string $reason = ''): PaymentPlan
    {
        $plan->update([
            'status' => 'cancelled',
            'notes' => $reason,
        ]);

        return $plan;
    }
}'''
