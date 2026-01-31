'''<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Mark;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MarkController extends Controller
{
    public function index(Request $request)
    {
        $marks = Mark::where('tenant_id', $request->user()->tenant_id)
            ->when($request->exam_id, function ($q) use ($request) {
                return $q->where('exam_id', $request->exam_id);
            })
            ->when($request->student_id, function ($q) use ($request) {
                return $q->where('student_id', $request->student_id);
            })
            ->paginate(15);

        return response()->json($marks);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'student_id' => 'required|exists:students,id',
            'exam_id' => 'required|exists:exams,id',
            'subject_id' => 'required|exists:subjects,id',
            'marks' => 'required|numeric|min:0|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $mark = Mark::create(array_merge(
            $request->validated(),
            [
                'tenant_id' => $request->user()->tenant_id,
                'grade' => Mark::calculateGrade($request->marks),
                'recorded_by' => $request->user()->id,
                'recorded_at' => now(),
            ]
        ));

        return response()->json([
            'message' => 'Mark recorded successfully',
            'mark' => $mark,
        ], 201);
    }

    public function show(Request $request, Mark $mark)
    {
        if ($mark->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json($mark);
    }

    public function update(Request $request, Mark $mark)
    {
        if ($mark->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $mark->update($request->all());

        return response()->json([
            'message' => 'Mark updated successfully',
            'mark' => $mark,
        ]);
    }

    public function destroy(Request $request, Mark $mark)
    {
        if ($mark->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $mark->delete();

        return response()->json(['message' => 'Mark deleted successfully']);
    }

    public function bulkUpload(Request $request)
    {
        return response()->json(['message' => 'Bulk upload started']);
    }

    public function getStudentMarks(Request $request, $student)
    {
        $marks = Mark::where('tenant_id', $request->user()->tenant_id)
            ->where('student_id', $student)
            ->paginate(15);

        return response()->json($marks);
    }

    public function getExamMarks(Request $request, $exam)
    {
        $marks = Mark::where('tenant_id', $request->user()->tenant_id)
            ->where('exam_id', $exam)
            ->paginate(15);

        return response()->json($marks);
    }

    public function calculateGrades(Request $request)
    {
        return response()->json(['message' => 'Grades calculated']);
    }

    public function calculateRankings(Request $request)
    {
        return response()->json(['message' => 'Rankings calculated']);
    }
}
'''
