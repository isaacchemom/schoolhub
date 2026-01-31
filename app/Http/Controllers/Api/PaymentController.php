'''<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Ledger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $payments = Payment::where('tenant_id', $request->user()->tenant_id)
            ->when($request->status, function ($q) use ($request) {
                return $q->where('status', $request->status);
            })
            ->when($request->student_id, function ($q) use ($request) {
                return $q->where('student_id', $request->student_id);
            })
            ->paginate(15);

        return response()->json($payments);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'student_id' => 'required|exists:students,id',
            'amount' => 'required|numeric',
            'payment_method_id' => 'required|exists:payment_methods,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $payment = Payment::create(array_merge(
            $request->validated(),
            [
                'tenant_id' => $request->user()->tenant_id,
                'transaction_id' => 'TXN-' . time(),
                'status' => 'pending',
                'created_by' => $request->user()->id,
            ]
        ));

        return response()->json([
            'message' => 'Payment created successfully',
            'payment' => $payment,
        ], 201);
    }

    public function show(Request $request, Payment $payment)
    {
        if ($payment->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json($payment);
    }

    public function update(Request $request, Payment $payment)
    {
        if ($payment->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $payment->update($request->all());

        return response()->json([
            'message' => 'Payment updated successfully',
            'payment' => $payment,
        ]);
    }

    public function destroy(Request $request, Payment $payment)
    {
        if ($payment->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $payment->delete();

        return response()->json(['message' => 'Payment deleted successfully']);
    }

    public function verify(Request $request, Payment $payment)
    {
        if ($payment->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $payment->markAsCompleted();

        return response()->json([
            'message' => 'Payment verified successfully',
            'payment' => $payment,
        ]);
    }

    public function refund(Request $request, Payment $payment)
    {
        if ($payment->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $payment->refund($request->amount);

        return response()->json(['message' => 'Refund processed successfully']);
    }

    public function getPaymentMethods(Request $request)
    {
        return response()->json(['methods' => []]);
    }

    public function addPaymentMethod(Request $request)
    {
        return response()->json(['message' => 'Payment method added']);
    }

    public function deletePaymentMethod(Request $request, $method)
    {
        return response()->json(['message' => 'Payment method deleted']);
    }

    public function getPendingReconciliation(Request $request)
    {
        $payments = Payment::where('tenant_id', $request->user()->tenant_id)
            ->where('status', 'pending')
            ->paginate(15);

        return response()->json($payments);
    }

    public function processReconciliation(Request $request)
    {
        return response()->json(['message' => 'Reconciliation processed']);
    }

    public function getDailyReport(Request $request)
    {
        $date = $request->date ?? now()->toDateString();
        $payments = Payment::where('tenant_id', $request->user()->tenant_id)
            ->whereDate('payment_date', $date)
            ->get();

        return response()->json([
            'date' => $date,
            'total' => $payments->sum('amount'),
            'count' => $payments->count(),
            'payments' => $payments,
        ]);
    }

    public function getMonthlyReport(Request $request)
    {
        $month = $request->month ?? now()->month;
        $year = $request->year ?? now()->year;

        $payments = Payment::where('tenant_id', $request->user()->tenant_id)
            ->whereYear('payment_date', $year)
            ->whereMonth('payment_date', $month)
            ->get();

        return response()->json([
            'month' => $month,
            'year' => $year,
            'total' => $payments->sum('amount'),
            'count' => $payments->count(),
            'payments' => $payments,
        ]);
    }

    public function getLedger(Request $request)
    {
        $ledger = Ledger::where('tenant_id', $request->user()->tenant_id)
            ->orderBy('entry_date', 'desc')
            ->paginate(20);

        return response()->json($ledger);
    }

    public function getStudentLedger(Request $request, $student)
    {
        $ledger = Ledger::where('tenant_id', $request->user()->tenant_id)
            ->where('student_id', $student)
            ->orderBy('entry_date', 'desc')
            ->paginate(20);

        return response()->json($ledger);
    }

    public function getTrialBalance(Request $request)
    {
        return response()->json(['message' => 'Trial balance']);
    }

    public function getIncomeStatement(Request $request)
    {
        return response()->json(['message' => 'Income statement']);
    }

    public function getBalanceSheet(Request $request)
    {
        return response()->json(['message' => 'Balance sheet']);
    }
}
'''
