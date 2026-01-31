'''<?php

namespace App\Services\Fees;

use App\Models\{
    Student, StudentFee, Invoice, InvoiceItem, FeeStructure,
    StudentBalance, FeeWaiver, PaymentPlan, PaymentPlanInstallment
};
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Carbon\Carbon;
use Exception;

class FeeService
{
    /**
     * Create a new fee structure
     */
    public function createFeeStructure(array $data): FeeStructure
    {
        return FeeStructure::create($data);
    }

    /**
     * Update an existing fee structure
     */
    public function updateFeeStructure(FeeStructure $feeStructure, array $data): FeeStructure
    {
        $feeStructure->update($data);
        return $feeStructure;
    }

    /**
     * Assign a fee structure to a student
     */
    public function assignFeeToStudent(Student $student, FeeStructure $feeStructure, ?Carbon $dueDate = null): StudentFee
    {
        $dueDate = $dueDate ?? now()->addMonth();

        return StudentFee::create([
            'student_id' => $student->id,
            'fee_structure_id' => $feeStructure->id,
            'amount' => $feeStructure->amount,
            'due_date' => $dueDate,
            'status' => 'pending',
            'paid_amount' => 0,
        ]);
    }

    /**
     * Assign multiple fees to a student
     */
    public function assignFeesToStudent(Student $student, array $feeStructureIds): EloquentCollection
    {
        $feeStructures = FeeStructure::whereIn('id', $feeStructureIds)->get();
        $studentFees = [];

        foreach ($feeStructures as $feeStructure) {
            $studentFees[] = $this->assignFeeToStudent($student, $feeStructure);
        }

        return collect($studentFees);
    }

    /**
     * Get all outstanding fees for a student
     */
    public function getOutstandingFees(Student $student): EloquentCollection
    {
        return StudentFee::where('student_id', $student->id)
            ->whereIn('status', ['pending', 'partial', 'overdue'])
            ->get();
    }

    /**
     * Calculate total outstanding amount for a student
     */
    public function calculateOutstandingAmount(Student $student): float
    {
        return StudentFee::where('student_id', $student->id)
            ->whereIn('status', ['pending', 'partial', 'overdue'])
            ->sum('amount') - StudentFee::where('student_id', $student->id)
            ->whereIn('status', ['pending', 'partial', 'overdue'])
            ->sum('paid_amount');
    }

    /**
     * Get overdue fees for a student
     */
    public function getOverdueFees(Student $student): EloquentCollection
    {
        return StudentFee::where('student_id', $student->id)
            ->where('due_date', '<', now())
            ->whereIn('status', ['pending', 'partial', 'overdue'])
            ->get();
    }

    /**
     * Apply a fee waiver to a student
     */
    public function applyFeeWaiver(
        Student $student,
        float $amount,
        string $waiverType = 'partial',
        string $reason = '',
        ?FeeStructure $feeStructure = null,
        ?Carbon $expiryDate = null
    ): FeeWaiver {
        return FeeWaiver::create([
            'student_id' => $student->id,
            'fee_structure_id' => $feeStructure?->id,
            'amount' => $amount,
            'waiver_type' => $waiverType,
            'effective_date' => now(),
            'expiry_date' => $expiryDate,
            'reason' => $reason,
            'is_active' => true,
        ]);
    }

    /**
     * Get active waivers for a student
     */
    public function getActiveWaivers(Student $student): EloquentCollection
    {
        return FeeWaiver::where('student_id', $student->id)
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('expiry_date')
                    ->orWhere('expiry_date', '>=', now());
            })
            ->get();
    }

    /**
     * Calculate total waiver amount for a student
     */
    public function calculateTotalWaivers(Student $student): float
    {
        return $this->getActiveWaivers($student)->sum('amount');
    }

    /**
     * Update student fee status
     */
    public function updateFeeStatus(StudentFee $studentFee, string $status, float $paidAmount = 0): StudentFee
    {
        $studentFee->update([
            'status' => $status,
            'paid_amount' => $paidAmount,
        ]);

        return $studentFee;
    }

    /**
     * Get fees due within a specific date range
     */
    public function getFeesDueInRange(Carbon $startDate, Carbon $endDate): EloquentCollection
    {
        return StudentFee::whereBetween('due_date', [$startDate, $endDate])
            ->whereIn('status', ['pending', 'partial', 'overdue'])
            ->get();
    }
}'''
