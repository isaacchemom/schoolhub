'''<?php

namespace App\Services\Fees;

use App\Models\{
    Student, StudentFee, Invoice, InvoiceItem, FeeStructure
};
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Carbon\Carbon;
use Exception;

class InvoiceService
{
    protected FeeService $feeService;

    public function __construct(FeeService $feeService)
    {
        $this->feeService = $feeService;
    }

    /**
     * Generate invoice number
     */
    public function generateInvoiceNumber(): string
    {
        $lastInvoice = Invoice::orderBy('id', 'desc')->first();
        $lastNumber = $lastInvoice ? intval(substr($lastInvoice->invoice_number, -6)) : 0;
        return 'INV-' . str_pad($lastNumber + 1, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Create an invoice for a student
     */
    public function createInvoice(Student $student, array $items, ?Carbon $dueDate = null): Invoice
    {
        $dueDate = $dueDate ?? now()->addDays(30);
        $totalAmount = collect($items)->sum('amount');

        $invoice = Invoice::create([
            'invoice_number' => $this->generateInvoiceNumber(),
            'student_id' => $student->id,
            'amount' => $totalAmount,
            'due_date' => $dueDate,
            'issued_date' => now(),
            'status' => 'draft',
            'paid_amount' => 0,
        ]);

        // Create invoice items
        foreach ($items as $item) {
            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'fee_structure_id' => $item['fee_structure_id'] ?? null,
                'description' => $item['description'],
                'quantity' => $item['quantity'] ?? 1,
                'unit_price' => $item['unit_price'],
                'amount' => $item['amount'],
            ]);
        }

        return $invoice->load('items');
    }

    /**
     * Create invoice from student fees
     */
    public function createInvoiceFromFees(Student $student, array $feeIds): Invoice
    {
        $studentFees = StudentFee::whereIn('id', $feeIds)
            ->where('student_id', $student->id)
            ->get();

        $items = $studentFees->map(function ($fee) {
            return [
                'fee_structure_id' => $fee->fee_structure_id,
                'description' => $fee->feeStructure->name,
                'quantity' => 1,
                'unit_price' => $fee->amount,
                'amount' => $fee->amount,
            ];
        })->toArray();

        return $this->createInvoice($student, $items);
    }

    /**
     * Send invoice to student
     */
    public function sendInvoice(Invoice $invoice): bool
    {
        $invoice->update(['status' => 'sent']);
        
        // TODO: Implement email sending logic
        // Mail::send(new SendInvoiceMail($invoice));
        
        return true;
    }

    /**
     * Record payment on invoice
     */
    public function recordPayment(Invoice $invoice, float $amount, string $paymentMethod = 'cash'): Invoice
    {
        $newPaidAmount = min($invoice->paid_amount + $amount, $invoice->amount);
        
        if ($newPaidAmount >= $invoice->amount) {
            $status = 'paid';
        } elseif ($newPaidAmount > 0) {
            $status = 'partial';
        } else {
            $status = $invoice->status;
        }

        $invoice->update([
            'paid_amount' => $newPaidAmount,
            'status' => $status,
        ]);

        return $invoice;
    }

    /**
     * Cancel an invoice
     */
    public function cancelInvoice(Invoice $invoice, string $reason = ''): Invoice
    {
        if ($invoice->paid_amount > 0) {
            throw new Exception('Cannot cancel invoice with payments recorded');
        }

        $invoice->update([
            'status' => 'cancelled',
            'notes' => $reason,
        ]);

        return $invoice;
    }

    /**
     * Get unpaid invoices for a student
     */
    public function getUnpaidInvoices(Student $student): EloquentCollection
    {
        return Invoice::where('student_id', $student->id)
            ->whereIn('status', ['sent', 'partial', 'overdue'])
            ->get();
    }

    /**
     * Get overdue invoices
     */
    public function getOverdueInvoices(): EloquentCollection
    {
        return Invoice::where('due_date', '<', now())
            ->whereIn('status', ['sent', 'partial', 'overdue'])
            ->update(['status' => 'overdue']);

        return Invoice::where('status', 'overdue')->get();
    }

    /**
     * Get invoices due within a date range
     */
    public function getInvoicesDueInRange(Carbon $startDate, Carbon $endDate): EloquentCollection
    {
        return Invoice::whereBetween('due_date', [$startDate, $endDate])
            ->whereIn('status', ['sent', 'partial', 'overdue'])
            ->get();
    }
}'''
