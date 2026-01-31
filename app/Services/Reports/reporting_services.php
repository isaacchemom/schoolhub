<?php

/**
 * FEES MANAGEMENT MODULE - REPORTING & ANALYTICS SERVICES
 * 
 * This file contains reporting and analytics service classes.
 * Copy each service class to: app/Services/Reports/
 */

namespace App\Services\Reports;

use App\Models\{
    Student, Invoice, Payment, StudentBalance, LedgerEntry,
    StudentFee, PaymentPlan, FeeWaiver
};
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

// ============================================================================
// 1. OutstandingFeesReport - Generate outstanding fees reports
// ============================================================================
class OutstandingFeesReport
{
    /**
     * Get outstanding fees by student
     */
    public function getByStudent(
        ?string $sortBy = 'outstanding_balance',
        string $sortDirection = 'desc'
    ): EloquentCollection {
        return StudentBalance::with('student')
            ->where('outstanding_balance', '>', 0)
            ->orderBy($sortBy, $sortDirection)
            ->get();
    }

    /**
     * Get outstanding fees by class
     */
    public function getByClass(): Collection
    {
        return StudentBalance::with('student')
            ->where('outstanding_balance', '>', 0)
            ->get()
            ->groupBy(function ($balance) {
                return $balance->student->class_id;
            })
            ->map(function ($group) {
                return [
                    'class_id' => $group->first()->student->class_id,
                    'total_outstanding' => $group->sum('outstanding_balance'),
                    'student_count' => $group->count(),
                    'average_outstanding' => $group->avg('outstanding_balance'),
                ];
            });
    }

    /**
     * Get outstanding fees by term
     */
    public function getByTerm(): Collection
    {
        return StudentFee::with('student')
            ->whereIn('status', ['pending', 'partial', 'overdue'])
            ->get()
            ->groupBy(function ($fee) {
                return $fee->due_date->format('Y-m');
            })
            ->map(function ($group) {
                return [
                    'period' => $group->first()->due_date->format('F Y'),
                    'total_outstanding' => $group->sum(function ($fee) {
                        return $fee->amount - $fee->paid_amount;
                    }),
                    'student_count' => $group->count(),
                ];
            });
    }

    /**
     * Get aging report (overdue analysis)
     */
    public function getAgingReport(): array
    {
        $now = now();
        
        return [
            'current' => StudentBalance::where('outstanding_balance', '>', 0)
                ->whereHas('student', function ($query) use ($now) {
                    $query->whereHas('studentFees', function ($q) use ($now) {
                        $q->where('due_date', '>=', $now);
                    });
                })
                ->sum('outstanding_balance'),
            
            '30_days' => StudentBalance::where('outstanding_balance', '>', 0)
                ->whereHas('student', function ($query) use ($now) {
                    $query->whereHas('studentFees', function ($q) use ($now) {
                        $q->whereBetween('due_date', [
                            $now->copy()->subDays(30),
                            $now,
                        ]);
                    });
                })
                ->sum('outstanding_balance'),
            
            '60_days' => StudentBalance::where('outstanding_balance', '>', 0)
                ->whereHas('student', function ($query) use ($now) {
                    $query->whereHas('studentFees', function ($q) use ($now) {
                        $q->whereBetween('due_date', [
                            $now->copy()->subDays(60),
                            $now->copy()->subDays(30),
                        ]);
                    });
                })
                ->sum('outstanding_balance'),
            
            '90_days_plus' => StudentBalance::where('outstanding_balance', '>', 0)
                ->whereHas('student', function ($query) use ($now) {
                    $query->whereHas('studentFees', function ($q) use ($now) {
                        $q->where('due_date', '<', $now->copy()->subDays(60));
                    });
                })
                ->sum('outstanding_balance'),
        ];
    }

    /**
     * Export outstanding fees to array
     */
    public function export(): array
    {
        $students = $this->getByStudent();
        
        return $students->map(function ($balance) {
            return [
                'admission_number' => $balance->student->admission_number,
                'student_name' => $balance->student->full_name,
                'total_fees' => $balance->total_fees,
                'total_paid' => $balance->total_paid,
                'waivers' => $balance->waivers,
                'outstanding_balance' => $balance->outstanding_balance,
                'payment_percentage' => $balance->total_fees > 0 
                    ? round(($balance->total_paid / $balance->total_fees) * 100, 2)
                    : 0,
            ];
        })->toArray();
    }
}

// ============================================================================
// 2. PaymentSummaryReport - Generate payment summary reports
// ============================================================================
class PaymentSummaryReport
{
    /**
     * Get payment summary by method
     */
    public function getByPaymentMethod(Carbon $startDate, Carbon $endDate): Collection
    {
        return Payment::whereBetween('payment_date', [$startDate, $endDate])
            ->where('status', 'confirmed')
            ->get()
            ->groupBy('payment_method')
            ->map(function ($group) {
                return [
                    'payment_method' => $group->first()->payment_method,
                    'total_amount' => $group->sum('amount'),
                    'transaction_count' => $group->count(),
                    'average_amount' => $group->avg('amount'),
                ];
            });
    }

    /**
     * Get payment summary by date
     */
    public function getByDate(Carbon $startDate, Carbon $endDate): Collection
    {
        return Payment::whereBetween('payment_date', [$startDate, $endDate])
            ->where('status', 'confirmed')
            ->get()
            ->groupBy(function ($payment) {
                return $payment->payment_date->format('Y-m-d');
            })
            ->map(function ($group) {
                return [
                    'date' => $group->first()->payment_date->format('Y-m-d'),
                    'total_amount' => $group->sum('amount'),
                    'transaction_count' => $group->count(),
                ];
            });
    }

    /**
     * Get payment summary by student
     */
    public function getByStudent(Carbon $startDate, Carbon $endDate): Collection
    {
        return Payment::with('student')
            ->whereBetween('payment_date', [$startDate, $endDate])
            ->where('status', 'confirmed')
            ->get()
            ->groupBy('student_id')
            ->map(function ($group) {
                $student = $group->first()->student;
                return [
                    'student_id' => $student->id,
                    'admission_number' => $student->admission_number,
                    'student_name' => $student->full_name,
                    'total_paid' => $group->sum('amount'),
                    'transaction_count' => $group->count(),
                ];
            });
    }

    /**
     * Get collection efficiency metrics
     */
    public function getCollectionEfficiency(Carbon $startDate, Carbon $endDate): array
    {
        $totalDue = StudentFee::whereBetween('due_date', [$startDate, $endDate])
            ->sum('amount');

        $totalCollected = Payment::whereBetween('payment_date', [$startDate, $endDate])
            ->where('status', 'confirmed')
            ->sum('amount');

        $efficiency = $totalDue > 0 ? ($totalCollected / $totalDue) * 100 : 0;

        return [
            'total_due' => $totalDue,
            'total_collected' => $totalCollected,
            'collection_efficiency' => round($efficiency, 2),
            'outstanding' => $totalDue - $totalCollected,
        ];
    }

    /**
     * Export payment summary to array
     */
    public function export(Carbon $startDate, Carbon $endDate): array
    {
        return [
            'period' => [
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
            ],
            'by_method' => $this->getByPaymentMethod($startDate, $endDate)->toArray(),
            'by_date' => $this->getByDate($startDate, $endDate)->toArray(),
            'efficiency' => $this->getCollectionEfficiency($startDate, $endDate),
        ];
    }
}

// ============================================================================
// 3. FinancialStatementReport - Generate financial statements
// ============================================================================
class FinancialStatementReport
{
    /**
     * Get income statement
     */
    public function getIncomeStatement(Carbon $startDate, Carbon $endDate): array
    {
        $tuitionRevenue = LedgerEntry::where('account_code', '4100')
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->sum('credit_amount');

        $otherRevenue = LedgerEntry::where('account_code', '4200')
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->sum('credit_amount');

        $totalRevenue = $tuitionRevenue + $otherRevenue;

        // Expenses (simplified)
        $expenses = [
            'staff_costs' => 0,
            'utilities' => 0,
            'maintenance' => 0,
            'other' => 0,
        ];

        $totalExpenses = array_sum($expenses);
        $netIncome = $totalRevenue - $totalExpenses;

        return [
            'period' => [
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
            ],
            'revenue' => [
                'tuition' => $tuitionRevenue,
                'other' => $otherRevenue,
                'total' => $totalRevenue,
            ],
            'expenses' => array_merge($expenses, ['total' => $totalExpenses]),
            'net_income' => $netIncome,
        ];
    }

    /**
     * Get balance sheet
     */
    public function getBalanceSheet(): array
    {
        // Assets
        $cash = LedgerEntry::where('account_code', '1010')->sum('debit_amount') -
                LedgerEntry::where('account_code', '1010')->sum('credit_amount');

        $studentReceivables = LedgerEntry::where('account_code', '1200')->sum('debit_amount') -
                              LedgerEntry::where('account_code', '1200')->sum('credit_amount');

        $totalAssets = $cash + $studentReceivables;

        // Liabilities
        $accountsPayable = LedgerEntry::where('account_code', '2100')->sum('credit_amount') -
                          LedgerEntry::where('account_code', '2100')->sum('debit_amount');

        $totalLiabilities = $accountsPayable;

        // Equity
        $totalEquity = $totalAssets - $totalLiabilities;

        return [
            'assets' => [
                'cash' => $cash,
                'student_receivables' => $studentReceivables,
                'total' => $totalAssets,
            ],
            'liabilities' => [
                'accounts_payable' => $accountsPayable,
                'total' => $totalLiabilities,
            ],
            'equity' => [
                'total' => $totalEquity,
            ],
            'total_liabilities_and_equity' => $totalLiabilities + $totalEquity,
        ];
    }

    /**
     * Export financial statements
     */
    public function export(Carbon $startDate, Carbon $endDate): array
    {
        return [
            'income_statement' => $this->getIncomeStatement($startDate, $endDate),
            'balance_sheet' => $this->getBalanceSheet(),
        ];
    }
}

// ============================================================================
// 4. StudentStatementReport - Individual student statements
// ============================================================================
class StudentStatementReport
{
    /**
     * Get student statement
     */
    public function getStatement(Student $student, ?Carbon $startDate = null, ?Carbon $endDate = null)
    {
        $startDate = $startDate ?? $student->admission_date;
        $endDate = $endDate ?? now();

        $invoices = Invoice::where('student_id', $student->id)
            ->whereBetween('issued_date', [$startDate, $endDate])
            ->get();

        $payments = Payment::where('student_id', $student->id)
            ->whereBetween('payment_date', [$startDate, $endDate])
            ->where('status', 'confirmed')
            ->get();

        $ledgerEntries = LedgerEntry::where('student_id', $student->id)
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->orderBy('transaction_date')
            ->get();

        $balance = $student->balance;

        return [
            'student' => [
                'id' => $student->id,
                'admission_number' => $student->admission_number,
                'name' => $student->full_name,
                'email' => $student->email,
                'phone' => $student->phone,
            ],
            'period' => [
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
            ],
            'summary' => [
                'total_fees' => $balance->total_fees,
                'total_paid' => $balance->total_paid,
                'waivers' => $balance->waivers,
                'outstanding_balance' => $balance->outstanding_balance,
                'payment_percentage' => $balance->total_fees > 0 
                    ? round(($balance->total_paid / $balance->total_fees) * 100, 2)
                    : 0,
            ],
            'invoices' => $invoices->map(function ($invoice) {
                return [
                    'invoice_number' => $invoice->invoice_number,
                    'issued_date' => $invoice->issued_date->format('Y-m-d'),
                    'due_date' => $invoice->due_date->format('Y-m-d'),
                    'amount' => $invoice->amount,
                    'paid_amount' => $invoice->paid_amount,
                    'status' => $invoice->status,
                ];
            })->toArray(),
            'payments' => $payments->map(function ($payment) {
                return [
                    'payment_reference' => $payment->payment_reference,
                    'payment_date' => $payment->payment_date->format('Y-m-d H:i:s'),
                    'amount' => $payment->amount,
                    'method' => $payment->payment_method,
                    'status' => $payment->status,
                ];
            })->toArray(),
            'ledger' => $ledgerEntries->map(function ($entry) {
                return [
                    'transaction_date' => $entry->transaction_date->format('Y-m-d'),
                    'description' => $entry->description,
                    'debit' => $entry->debit_amount,
                    'credit' => $entry->credit_amount,
                    'reference' => $entry->reference_number,
                ];
            })->toArray(),
        ];
    }

    /**
     * Export student statement
     */
    public function export(Student $student, ?Carbon $startDate = null, ?Carbon $endDate = null): array
    {
        return $this->getStatement($student, $startDate, $endDate);
    }
}

// ============================================================================
// 5. ReconciliationReport - Payment reconciliation reports
// ============================================================================
class ReconciliationReport
{
    /**
     * Get reconciliation summary
     */
    public function getSummary(Carbon $startDate, Carbon $endDate): array
    {
        $totalPayments = Payment::whereBetween('payment_date', [$startDate, $endDate])
            ->where('status', 'confirmed')
            ->count();

        $reconciledPayments = Payment::whereBetween('payment_date', [$startDate, $endDate])
            ->where('status', 'reconciled')
            ->count();

        $unreconciledPayments = $totalPayments - $reconciledPayments;

        $totalAmount = Payment::whereBetween('payment_date', [$startDate, $endDate])
            ->where('status', 'confirmed')
            ->sum('amount');

        $reconciledAmount = Payment::whereBetween('payment_date', [$startDate, $endDate])
            ->where('status', 'reconciled')
            ->sum('amount');

        return [
            'period' => [
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
            ],
            'total_payments' => $totalPayments,
            'reconciled_payments' => $reconciledPayments,
            'unreconciled_payments' => $unreconciledPayments,
            'reconciliation_rate' => $totalPayments > 0 
                ? round(($reconciledPayments / $totalPayments) * 100, 2)
                : 0,
            'total_amount' => $totalAmount,
            'reconciled_amount' => $reconciledAmount,
            'unreconciled_amount' => $totalAmount - $reconciledAmount,
        ];
    }

    /**
     * Get unreconciled payments
     */
    public function getUnreconciledPayments(Carbon $startDate, Carbon $endDate)
    {
        return Payment::with('student', 'invoice')
            ->whereBetween('payment_date', [$startDate, $endDate])
            ->where('status', 'confirmed')
            ->whereDoesntHave('reconciliation')
            ->orderBy('payment_date')
            ->get()
            ->map(function ($payment) {
                return [
                    'id' => $payment->id,
                    'payment_reference' => $payment->payment_reference,
                    'student_name' => $payment->student->full_name,
                    'amount' => $payment->amount,
                    'payment_date' => $payment->payment_date->format('Y-m-d H:i:s'),
                    'payment_method' => $payment->payment_method,
                    'invoice_number' => $payment->invoice?->invoice_number,
                ];
            });
    }

    /**
     * Export reconciliation report
     */
    public function export(Carbon $startDate, Carbon $endDate): array
    {
        return [
            'summary' => $this->getSummary($startDate, $endDate),
            'unreconciled_payments' => $this->getUnreconciledPayments($startDate, $endDate)->toArray(),
        ];
    }
}

// ============================================================================
// 6. ReportGenerator - Main report generation service
// ============================================================================
class ReportGenerator
{
    protected OutstandingFeesReport $outstandingFeesReport;
    protected PaymentSummaryReport $paymentSummaryReport;
    protected FinancialStatementReport $financialStatementReport;
    protected StudentStatementReport $studentStatementReport;
    protected ReconciliationReport $reconciliationReport;

    public function __construct(
        OutstandingFeesReport $outstandingFeesReport,
        PaymentSummaryReport $paymentSummaryReport,
        FinancialStatementReport $financialStatementReport,
        StudentStatementReport $studentStatementReport,
        ReconciliationReport $reconciliationReport
    ) {
        $this->outstandingFeesReport = $outstandingFeesReport;
        $this->paymentSummaryReport = $paymentSummaryReport;
        $this->financialStatementReport = $financialStatementReport;
        $this->studentStatementReport = $studentStatementReport;
        $this->reconciliationReport = $reconciliationReport;
    }

    /**
     * Generate outstanding fees report
     */
    public function generateOutstandingFeesReport(): array
    {
        return [
            'by_student' => $this->outstandingFeesReport->getByStudent()->toArray(),
            'by_class' => $this->outstandingFeesReport->getByClass()->toArray(),
            'aging' => $this->outstandingFeesReport->getAgingReport(),
        ];
    }

    /**
     * Generate payment summary report
     */
    public function generatePaymentSummaryReport(Carbon $startDate, Carbon $endDate): array
    {
        return $this->paymentSummaryReport->export($startDate, $endDate);
    }

    /**
     * Generate financial statements
     */
    public function generateFinancialStatements(Carbon $startDate, Carbon $endDate): array
    {
        return $this->financialStatementReport->export($startDate, $endDate);
    }

    /**
     * Generate student statement
     */
    public function generateStudentStatement(Student $student, ?Carbon $startDate = null, ?Carbon $endDate = null): array
    {
        return $this->studentStatementReport->export($student, $startDate, $endDate);
    }

    /**
     * Generate reconciliation report
     */
    public function generateReconciliationReport(Carbon $startDate, Carbon $endDate): array
    {
        return $this->reconciliationReport->export($startDate, $endDate);
    }
}
