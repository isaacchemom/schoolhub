'''<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ExamController extends Controller
{
    public function index(Request $request)
    {
        $exams = Exam::where('tenant_id', $request->user()->tenant_id)
            ->when($request->term, function ($q) use ($request) {
                return $q->where('term', $request->term);
            })
            ->when($request->status, function ($q) use ($request) {
                return $q->where('status', $request->status);
            })
            ->paginate(15);

        return response()->json($exams);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'subject_id' => 'required|exists:subjects,id',
            'name' => 'required|string',
            'exam_date' => 'required|date',
            'total_marks' => 'required|integer',
            'passing_marks' => 'required|integer',
            'term' => 'required|string',
            'academic_year' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $exam = Exam::create(array_merge(
            $request->validated(),
            [
                'tenant_id' => $request->user()->tenant_id,
                'created_by' => $request->user()->id,
            ]
        ));

        return response()->json([
            'message' => 'Exam created successfully',
            'exam' => $exam,
        ], 201);
    }

    public function show(Request $request, Exam $exam)
    {
        if ($exam->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json($exam->load(['subject', 'marks']));
    }

    public function update(Request $request, Exam $exam)
    {
        if ($exam->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $exam->update($request->all());

        return response()->json([
            'message' => 'Exam updated successfully',
            'exam' => $exam,
        ]);
    }

    public function destroy(Request $request, Exam $exam)
    {
        if ($exam->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $exam->delete();

        return response()->json(['message' => 'Exam deleted successfully']);
    }

    public function getStudents(Request $request, Exam $exam)
    {
        if ($exam->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $students = $exam->marks()->with('student')->paginate(15);

        return response()->json($students);
    }

    public function publish(Request $request, Exam $exam)
    {
        if ($exam->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $exam->publish();

        return response()->json(['message' => 'Exam published successfully']);
    }

    public function close(Request $request, Exam $exam)
    {
        if ($exam->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $exam->close();

        return response()->json(['message' => 'Exam closed successfully']);
    }
}
'''
