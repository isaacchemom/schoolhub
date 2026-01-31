'''<?php

namespace App\Services\Fees;

use App\Models\{Student, StudentBalance};

class BalanceService
{
    protected FeeService $feeService;

    public function __construct(FeeService $feeService)
    {
        $this->feeService = $feeService;
    }

    /**
     * Initialize balance for a student
     */
    public function initializeBalance(Student $student): StudentBalance
    {
        return StudentBalance::firstOrCreate(
            ['student_id' => $student->id],
            [
                'total_fees' => 0,
                'total_paid' => 0,
                'outstanding_balance' => 0,
                'waivers' => 0,
                'last_updated' => now(),
            ]
        );
    }

    /**
     * Recalculate balance for a student
     */
    public function recalculateBalance(Student $student): StudentBalance
    {
        $balance = $this->initializeBalance($student);
        $balance->recalculate();
        return $balance;
    }

    /**
     * Get student balance
     */
    public function getBalance(Student $student): StudentBalance
    {
        return $this->initializeBalance($student);
    }

    /**
     * Update balance after payment
     */
    public function updateBalanceAfterPayment(Student $student, float $amount): StudentBalance
    {
        $balance = $this->initializeBalance($student);
        
        $balance->update([
            'total_paid' => $balance->total_paid + $amount,
            'outstanding_balance' => max(0, $balance->outstanding_balance - $amount),
            'last_updated' => now(),
        ]);

        return $balance;
    }

    /**
     * Update balance after fee assignment
     */
    public function updateBalanceAfterFeeAssignment(Student $student, float $feeAmount): StudentBalance
    {
        $balance = $this->initializeBalance($student);
        
        $balance->update([
            'total_fees' => $balance->total_fees + $feeAmount,
            'outstanding_balance' => $balance->outstanding_balance + $feeAmount,
            'last_updated' => now(),
        ]);

        return $balance;
    }

    /**
     * Get balance summary for a student
     */
    public function getBalanceSummary(Student $student): array
    {
        $balance = $this->getBalance($student);
        
        return [
            'student_id' => $student->id,
            'student_name' => $student->full_name,
            'total_fees' => $balance->total_fees,
            'total_paid' => $balance->total_paid,
            'waivers' => $balance->waivers,
            'outstanding_balance' => $balance->outstanding_balance,
            'payment_percentage' => $balance->total_fees > 0 
                ? round(($balance->total_paid / $balance->total_fees) * 100, 2)
                : 0,
            'last_updated' => $balance->last_updated,
        ];
    }
}'''
