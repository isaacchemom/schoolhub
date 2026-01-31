<?php

/**
 * FEES MANAGEMENT MODULE - API CONTROLLERS
 * 
 * This file contains all controller classes for the Fees Management module.
 * Copy each controller class to: app/Http/Controllers/Api/
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\{
    Student, FeeStructure, Invoice, Payment, StudentBalance,
    FeeWaiver, PaymentPlan, LedgerEntry
};
use App\Services\Fees\{FeeService, InvoiceService, BalanceService, PaymentPlanService};
use App\Services\Payments\{PaymentService, DuplicateDetectionService, LedgerService};
use App\Services\PaymentGateways\{PaymentGatewayManager, WebhookProcessor};
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

// ============================================================================
// 1. StudentController - Manage students
// ============================================================================
class StudentController extends Controller
{
    /**
     * Get all students with pagination
     */
    public function index(Request $request): JsonResponse
    {
        $query = Student::query();

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Search by name or admission number
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('admission_number', 'like', "%{$search}%");
            });
        }

        $students = $query->with('balance')
            ->paginate($request->per_page ?? 15);

        return response()->json([
            'success' => true,
            'data' => $students,
        ]);
    }

    /**
     * Get student details
     */
    public function show(Student $student): JsonResponse
    {
        $student->load('balance', 'invoices', 'payments', 'feeWaivers', 'paymentPlans');

        return response()->json([
            'success' => true,
            'data' => $student,
        ]);
    }

    /**
     * Create a new student
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'admission_number' => 'required|unique:students',
            'first_name' => 'required|string',
            'last_name' => 'required|string',
            'email' => 'nullable|email|unique:students',
            'phone' => 'nullable|string',
            'class_id' => 'nullable|integer',
            'admission_date' => 'required|date',
            'status' => 'in:active,inactive,graduated,suspended',
        ]);

        $student = Student::create($validated);

        // Initialize balance
        app(BalanceService::class)->initializeBalance($student);

        return response()->json([
            'success' => true,
            'message' => 'Student created successfully',
            'data' => $student,
        ], 201);
    }

    /**
     * Update student
     */
    public function update(Request $request, Student $student): JsonResponse
    {
        $validated = $request->validate([
            'first_name' => 'string',
            'last_name' => 'string',
            'email' => 'email|unique:students,email,' . $student->id,
            'phone' => 'nullable|string',
            'class_id' => 'nullable|integer',
            'status' => 'in:active,inactive,graduated,suspended',
        ]);

        $student->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Student updated successfully',
            'data' => $student,
        ]);
    }

    /**
     * Get student balance
     */
    public function getBalance(Student $student): JsonResponse
    {
        $balanceService = app(BalanceService::class);
        $balance = $balanceService->getBalanceSummary($student);

        return response()->json([
            'success' => true,
            'data' => $balance,
        ]);
    }

    /**
     * Get student payment history
     */
    public function getPaymentHistory(Student $student, Request $request): JsonResponse
    {
        $payments = Payment::where('student_id', $student->id)
            ->orderBy('payment_date', 'desc')
            ->paginate($request->per_page ?? 15);

        return response()->json([
            'success' => true,
            'data' => $payments,
        ]);
    }
}

// ============================================================================
// 2. FeeStructureController - Manage fee structures
// ============================================================================
class FeeStructureController extends Controller
{
    protected FeeService $feeService;

    public function __construct(FeeService $feeService)
    {
        $this->feeService = $feeService;
    }

    /**
     * Get all fee structures
     */
    public function index(Request $request): JsonResponse
    {
        $query = FeeStructure::with('feeCategory');

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($request->has('category_id')) {
            $query->where('fee_category_id', $request->category_id);
        }

        $structures = $query->paginate($request->per_page ?? 15);

        return response()->json([
            'success' => true,
            'data' => $structures,
        ]);
    }

    /**
     * Create fee structure
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|unique:fee_structures',
            'description' => 'nullable|string',
            'fee_category_id' => 'required|exists:fee_categories,id',
            'amount' => 'required|numeric|min:0',
            'frequency' => 'required|in:one-time,monthly,termly,yearly',
            'academic_year_id' => 'nullable|integer',
            'term_id' => 'nullable|integer',
        ]);

        $structure = $this->feeService->createFeeStructure($validated);

        return response()->json([
            'success' => true,
            'message' => 'Fee structure created successfully',
            'data' => $structure,
        ], 201);
    }

    /**
     * Update fee structure
     */
    public function update(Request $request, FeeStructure $structure): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'string|unique:fee_structures,name,' . $structure->id,
            'description' => 'nullable|string',
            'amount' => 'numeric|min:0',
            'frequency' => 'in:one-time,monthly,termly,yearly',
            'is_active' => 'boolean',
        ]);

        $structure = $this->feeService->updateFeeStructure($structure, $validated);

        return response()->json([
            'success' => true,
            'message' => 'Fee structure updated successfully',
            'data' => $structure,
        ]);
    }

    /**
     * Assign fee to student
     */
    public function assignToStudent(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'fee_structure_id' => 'required|exists:fee_structures,id',
            'due_date' => 'nullable|date',
        ]);

        $student = Student::findOrFail($validated['student_id']);
        $structure = FeeStructure::findOrFail($validated['fee_structure_id']);

        $studentFee = $this->feeService->assignFeeToStudent(
            $student,
            $structure,
            $validated['due_date'] ? \Carbon\Carbon::parse($validated['due_date']) : null
        );

        // Update balance
        app(BalanceService::class)->updateBalanceAfterFeeAssignment($student, $structure->amount);

        return response()->json([
            'success' => true,
            'message' => 'Fee assigned successfully',
            'data' => $studentFee,
        ], 201);
    }
}

// ============================================================================
// 3. InvoiceController - Manage invoices
// ============================================================================
class InvoiceController extends Controller
{
    protected InvoiceService $invoiceService;

    public function __construct(InvoiceService $invoiceService)
    {
        $this->invoiceService = $invoiceService;
    }

    /**
     * Get all invoices
     */
    public function index(Request $request): JsonResponse
    {
        $query = Invoice::with('student', 'items');

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('student_id')) {
            $query->where('student_id', $request->student_id);
        }

        if ($request->has('date_from') && $request->has('date_to')) {
            $query->whereBetween('issued_date', [
                $request->date_from,
                $request->date_to,
            ]);
        }

        $invoices = $query->orderBy('issued_date', 'desc')
            ->paginate($request->per_page ?? 15);

        return response()->json([
            'success' => true,
            'data' => $invoices,
        ]);
    }

    /**
     * Get invoice details
     */
    public function show(Invoice $invoice): JsonResponse
    {
        $invoice->load('student', 'items', 'payments');

        return response()->json([
            'success' => true,
            'data' => $invoice,
        ]);
    }

    /**
     * Create invoice
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'items' => 'required|array|min:1',
            'items.*.description' => 'required|string',
            'items.*.quantity' => 'integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.amount' => 'required|numeric|min:0',
            'items.*.fee_structure_id' => 'nullable|exists:fee_structures,id',
            'due_date' => 'nullable|date',
        ]);

        $student = Student::findOrFail($validated['student_id']);
        $invoice = $this->invoiceService->createInvoice(
            $student,
            $validated['items'],
            $validated['due_date'] ? \Carbon\Carbon::parse($validated['due_date']) : null
        );

        return response()->json([
            'success' => true,
            'message' => 'Invoice created successfully',
            'data' => $invoice,
        ], 201);
    }

    /**
     * Send invoice
     */
    public function send(Invoice $invoice): JsonResponse
    {
        $this->invoiceService->sendInvoice($invoice);

        return response()->json([
            'success' => true,
            'message' => 'Invoice sent successfully',
            'data' => $invoice,
        ]);
    }

    /**
     * Cancel invoice
     */
    public function cancel(Request $request, Invoice $invoice): JsonResponse
    {
        $validated = $request->validate([
            'reason' => 'nullable|string',
        ]);

        $invoice = $this->invoiceService->cancelInvoice($invoice, $validated['reason'] ?? '');

        return response()->json([
            'success' => true,
            'message' => 'Invoice cancelled successfully',
            'data' => $invoice,
        ]);
    }
}

// ============================================================================
// 4. PaymentController - Manage payments
// ============================================================================
class PaymentController extends Controller
{
    protected PaymentService $paymentService;
    protected DuplicateDetectionService $duplicateDetectionService;

    public function __construct(
        PaymentService $paymentService,
        DuplicateDetectionService $duplicateDetectionService
    ) {
        $this->paymentService = $paymentService;
        $this->duplicateDetectionService = $duplicateDetectionService;
    }

    /**
     * Get all payments
     */
    public function index(Request $request): JsonResponse
    {
        $query = Payment::with('student', 'invoice');

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('student_id')) {
            $query->where('student_id', $request->student_id);
        }

        if ($request->has('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        if ($request->has('date_from') && $request->has('date_to')) {
            $query->whereBetween('payment_date', [
                $request->date_from,
                $request->date_to,
            ]);
        }

        $payments = $query->orderBy('payment_date', 'desc')
            ->paginate($request->per_page ?? 15);

        return response()->json([
            'success' => true,
            'data' => $payments,
        ]);
    }

    /**
     * Get payment details
     */
    public function show(Payment $payment): JsonResponse
    {
        $payment->load('student', 'invoice', 'reconciliation');

        return response()->json([
            'success' => true,
            'data' => $payment,
        ]);
    }

    /**
     * Create payment
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'invoice_id' => 'nullable|exists:invoices,id',
            'amount' => 'required|numeric|min:0',
            'payment_method' => 'required|in:m-pesa,bank_transfer,cash,check,online',
            'payment_date' => 'required|date_format:Y-m-d H:i:s',
            'notes' => 'nullable|string',
        ]);

        try {
            $payment = $this->paymentService->createPayment([
                'student_id' => $validated['student_id'],
                'invoice_id' => $validated['invoice_id'],
                'amount' => $validated['amount'],
                'payment_method' => $validated['payment_method'],
                'payment_date' => $validated['payment_date'],
                'notes' => $validated['notes'],
                'status' => 'pending',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Payment created successfully',
                'data' => $payment,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Confirm payment
     */
    public function confirm(Payment $payment): JsonResponse
    {
        $payment = $this->paymentService->confirmPayment($payment);

        return response()->json([
            'success' => true,
            'message' => 'Payment confirmed successfully',
            'data' => $payment,
        ]);
    }

    /**
     * Reconcile payment
     */
    public function reconcile(Payment $payment): JsonResponse
    {
        $payment = $this->paymentService->reconcilePayment($payment, auth()->id());

        return response()->json([
            'success' => true,
            'message' => 'Payment reconciled successfully',
            'data' => $payment,
        ]);
    }

    /**
     * Initiate M-Pesa payment
     */
    public function initiateMPesa(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'amount' => 'required|numeric|min:0',
            'phone_number' => 'required|string',
            'description' => 'nullable|string',
        ]);

        try {
            $gateway = PaymentGatewayManager::getGateway('m-pesa');
            $result = $gateway->initiatePayment($validated);

            if (!$result['success']) {
                return response()->json([
                    'success' => false,
                    'message' => $result['error'] ?? 'Payment initiation failed',
                ], 400);
            }

            return response()->json([
                'success' => true,
                'data' => $result,
            ]);
        } catch (\Exception $e) {
            Log::error('M-Pesa payment initiation failed', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * M-Pesa webhook
     */
    public function webhookMPesa(Request $request): JsonResponse
    {
        try {
            $payload = $request->all();
            $signature = $request->header('X-Signature');

            if (WebhookProcessor::process('m-pesa', $payload, $signature)) {
                return response()->json(['success' => true]);
            }

            return response()->json(['success' => false], 400);
        } catch (\Exception $e) {
            Log::error('M-Pesa webhook error', ['error' => $e->getMessage()]);
            return response()->json(['success' => false], 500);
        }
    }

    /**
     * Bank webhook
     */
    public function webhookBank(Request $request): JsonResponse
    {
        try {
            $payload = $request->all();
            $signature = $request->header('X-Signature');

            if (WebhookProcessor::process('bank_transfer', $payload, $signature)) {
                return response()->json(['success' => true]);
            }

            return response()->json(['success' => false], 400);
        } catch (\Exception $e) {
            Log::error('Bank webhook error', ['error' => $e->getMessage()]);
            return response()->json(['success' => false], 500);
        }
    }
}

// ============================================================================
// 5. FeeWaiverController - Manage fee waivers
// ============================================================================
class FeeWaiverController extends Controller
{
    protected FeeService $feeService;

    public function __construct(FeeService $feeService)
    {
        $this->feeService = $feeService;
    }

    /**
     * Get all waivers
     */
    public function index(Request $request): JsonResponse
    {
        $query = FeeWaiver::with('student', 'feeStructure');

        if ($request->has('student_id')) {
            $query->where('student_id', $request->student_id);
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $waivers = $query->paginate($request->per_page ?? 15);

        return response()->json([
            'success' => true,
            'data' => $waivers,
        ]);
    }

    /**
     * Create waiver
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'fee_structure_id' => 'nullable|exists:fee_structures,id',
            'amount' => 'required|numeric|min:0',
            'waiver_type' => 'required|in:partial,full,scholarship',
            'reason' => 'required|string',
            'expiry_date' => 'nullable|date',
        ]);

        $student = Student::findOrFail($validated['student_id']);
        $feeStructure = $validated['fee_structure_id'] 
            ? FeeStructure::findOrFail($validated['fee_structure_id'])
            : null;

        $waiver = $this->feeService->applyFeeWaiver(
            $student,
            $validated['amount'],
            $validated['waiver_type'],
            $validated['reason'],
            $feeStructure,
            $validated['expiry_date'] ? \Carbon\Carbon::parse($validated['expiry_date']) : null
        );

        // Update balance
        app(BalanceService::class)->recalculateBalance($student);

        return response()->json([
            'success' => true,
            'message' => 'Waiver created successfully',
            'data' => $waiver,
        ], 201);
    }

    /**
     * Approve waiver
     */
    public function approve(FeeWaiver $waiver): JsonResponse
    {
        $waiver->update([
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Waiver approved successfully',
            'data' => $waiver,
        ]);
    }
}

// ============================================================================
// 6. PaymentPlanController - Manage payment plans
// ============================================================================
class PaymentPlanController extends Controller
{
    protected PaymentPlanService $paymentPlanService;

    public function __construct(PaymentPlanService $paymentPlanService)
    {
        $this->paymentPlanService = $paymentPlanService;
    }

    /**
     * Get all payment plans
     */
    public function index(Request $request): JsonResponse
    {
        $query = PaymentPlan::with('student', 'installments');

        if ($request->has('student_id')) {
            $query->where('student_id', $request->student_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $plans = $query->paginate($request->per_page ?? 15);

        return response()->json([
            'success' => true,
            'data' => $plans,
        ]);
    }

    /**
     * Create payment plan
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'invoice_id' => 'nullable|exists:invoices,id',
            'total_amount' => 'required|numeric|min:0',
            'number_of_installments' => 'required|integer|min:1',
            'start_date' => 'required|date',
        ]);

        $student = Student::findOrFail($validated['student_id']);
        $plan = $this->paymentPlanService->createPaymentPlan(
            $student,
            $validated['total_amount'],
            $validated['number_of_installments'],
            \Carbon\Carbon::parse($validated['start_date']),
            $validated['invoice_id'] ? Invoice::findOrFail($validated['invoice_id']) : null
        );

        return response()->json([
            'success' => true,
            'message' => 'Payment plan created successfully',
            'data' => $plan,
        ], 201);
    }

    /**
     * Get payment plan details
     */
    public function show(PaymentPlan $plan): JsonResponse
    {
        $plan->load('student', 'installments');

        return response()->json([
            'success' => true,
            'data' => $plan,
        ]);
    }
}

// ============================================================================
// 7. LedgerController - View ledger entries
// ============================================================================
class LedgerController extends Controller
{
    protected LedgerService $ledgerService;

    public function __construct(LedgerService $ledgerService)
    {
        $this->ledgerService = $ledgerService;
    }

    /**
     * Get ledger entries
     */
    public function index(Request $request): JsonResponse
    {
        $query = LedgerEntry::query();

        if ($request->has('student_id')) {
            $query->where('student_id', $request->student_id);
        }

        if ($request->has('account_code')) {
            $query->where('account_code', $request->account_code);
        }

        if ($request->has('date_from') && $request->has('date_to')) {
            $query->whereBetween('transaction_date', [
                $request->date_from,
                $request->date_to,
            ]);
        }

        $entries = $query->orderBy('transaction_date', 'desc')
            ->paginate($request->per_page ?? 15);

        return response()->json([
            'success' => true,
            'data' => $entries,
        ]);
    }

    /**
     * Get student ledger
     */
    public function studentLedger(Student $student, Request $request): JsonResponse
    {
        $ledger = $this->ledgerService->getStudentLedger($student);

        return response()->json([
            'success' => true,
            'data' => $ledger,
        ]);
    }

    /**
     * Get trial balance
     */
    public function trialBalance(): JsonResponse
    {
        $trialBalance = $this->ledgerService->getTrialBalance();

        return response()->json([
            'success' => true,
            'data' => $trialBalance,
        ]);
    }
}
