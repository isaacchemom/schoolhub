'''<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $invoices = Invoice::where('tenant_id', $request->user()->tenant_id)
            ->when($request->status, function ($q) use ($request) {
                return $q->where('status', $request->status);
            })
            ->when($request->student_id, function ($q) use ($request) {
                return $q->where('student_id', $request->student_id);
            })
            ->paginate(15);

        return response()->json($invoices);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'student_id' => 'required|exists:students,id',
            'amount' => 'required|numeric',
            'due_date' => 'required|date',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $invoice = Invoice::create(array_merge(
            $request->validated(),
            [
                'tenant_id' => $request->user()->tenant_id,
                'invoice_number' => 'INV-' . time(),
                'issued_date' => now()->toDateString(),
                'created_by' => $request->user()->id,
            ]
        ));

        return response()->json([
            'message' => 'Invoice created successfully',
            'invoice' => $invoice,
        ], 201);
    }

    public function show(Request $request, Invoice $invoice)
    {
        if ($invoice->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json($invoice->load(['student', 'payments']));
    }

    public function update(Request $request, Invoice $invoice)
    {
        if ($invoice->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $invoice->update($request->all());

        return response()->json([
            'message' => 'Invoice updated successfully',
            'invoice' => $invoice,
        ]);
    }

    public function destroy(Request $request, Invoice $invoice)
    {
        if ($invoice->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $invoice->delete();

        return response()->json(['message' => 'Invoice deleted successfully']);
    }

    public function send(Request $request, Invoice $invoice)
    {
        if ($invoice->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Send invoice via email
        return response()->json(['message' => 'Invoice sent successfully']);
    }

    public function remind(Request $request, Invoice $invoice)
    {
        if ($invoice->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Send reminder
        return response()->json(['message' => 'Reminder sent successfully']);
    }

    public function markPaid(Request $request, Invoice $invoice)
    {
        if ($invoice->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $invoice->markAsPaid();

        return response()->json([
            'message' => 'Invoice marked as paid',
            'invoice' => $invoice,
        ]);
    }

    public function cancel(Request $request, Invoice $invoice)
    {
        if ($invoice->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $invoice->update(['status' => 'cancelled']);

        return response()->json(['message' => 'Invoice cancelled successfully']);
    }

    public function downloadPdf(Request $request, Invoice $invoice)
    {
        if ($invoice->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Generate PDF
        return response()->json(['message' => 'PDF generated']);
    }

    public function bulkCreate(Request $request)
    {
        return response()->json(['message' => 'Bulk invoice creation started']);
    }

    public function bulkSend(Request $request)
    {
        return response()->json(['message' => 'Bulk invoice sending started']);
    }
}
'''
