'''<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $students = Student::where('tenant_id', $request->user()->tenant_id)
            ->when($request->class, function ($q) use ($request) {
                return $q->where('class', $request->class);
            })
            ->when($request->search, function ($q) use ($request) {
                return $q->where('first_name', 'like', "%{$request->search}%")
                    ->orWhere('last_name', 'like', "%{$request->search}%")
                    ->orWhere('admission_number', 'like', "%{$request->search}%");
            })
            ->paginate(15);

        return response()->json($students);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'admission_number' => 'required|unique:students',
            'first_name' => 'required|string',
            'last_name' => 'required|string',
            'class' => 'required|string',
            'admission_date' => 'required|date',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $student = Student::create(array_merge(
            $request->validated(),
            ['tenant_id' => $request->user()->tenant_id]
        ));

        return response()->json([
            'message' => 'Student created successfully',
            'student' => $student,
        ], 201);
    }

    public function show(Request $request, Student $student)
    {
        if ($student->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json($student->load(['invoices', 'payments', 'marks']));
    }

    public function update(Request $request, Student $student)
    {
        if ($student->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $student->update($request->all());

        return response()->json([
            'message' => 'Student updated successfully',
            'student' => $student,
        ]);
    }

    public function destroy(Request $request, Student $student)
    {
        if ($student->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $student->delete();

        return response()->json(['message' => 'Student deleted successfully']);
    }

    public function getFees(Request $request, Student $student)
    {
        if ($student->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json($student->feeStructures);
    }

    public function getPayments(Request $request, Student $student)
    {
        if ($student->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json($student->payments()->paginate(10));
    }

    public function getBalance(Request $request, Student $student)
    {
        if ($student->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json([
            'total_balance' => $student->getTotalBalance(),
            'outstanding_invoices' => $student->getOutstandingInvoices(),
        ]);
    }

    public function getMarks(Request $request, Student $student)
    {
        if ($student->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json($student->marks()->paginate(10));
    }

    public function getReportCards(Request $request, Student $student)
    {
        if ($student->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json($student->reportCards()->paginate(10));
    }

    public function bulkImport(Request $request)
    {
        // Implementation for bulk import
        return response()->json(['message' => 'Bulk import started']);
    }

    public function export(Request $request, Student $student)
    {
        // Implementation for export
        return response()->json(['message' => 'Export started']);
    }
}
'''
