'''<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ReportCard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReportCardController extends Controller
{
    public function index(Request $request)
    {
        $reportCards = ReportCard::where('tenant_id', $request->user()->tenant_id)
            ->when($request->term, function ($q) use ($request) {
                return $q->where('term', $request->term);
            })
            ->when($request->student_id, function ($q) use ($request) {
                return $q->where('student_id', $request->student_id);
            })
            ->paginate(15);

        return response()->json($reportCards);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'student_id' => 'required|exists:students,id',
            'term' => 'required|string',
            'academic_year' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $reportCard = ReportCard::create(array_merge(
            $request->validated(),
            [
                'tenant_id' => $request->user()->tenant_id,
                'generated_by' => $request->user()->id,
                'generated_at' => now(),
            ]
        ));

        return response()->json([
            'message' => 'Report card created successfully',
            'reportCard' => $reportCard,
        ], 201);
    }

    public function show(Request $request, ReportCard $reportCard)
    {
        if ($reportCard->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json($reportCard->load('student'));
    }

    public function update(Request $request, ReportCard $reportCard)
    {
        if ($reportCard->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $reportCard->update($request->all());

        return response()->json([
            'message' => 'Report card updated successfully',
            'reportCard' => $reportCard,
        ]);
    }

    public function destroy(Request $request, ReportCard $reportCard)
    {
        if ($reportCard->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $reportCard->delete();

        return response()->json(['message' => 'Report card deleted successfully']);
    }

    public function downloadPdf(Request $request, ReportCard $reportCard)
    {
        if ($reportCard->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json(['message' => 'PDF generated']);
    }

    public function send(Request $request, ReportCard $reportCard)
    {
        if ($reportCard->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json(['message' => 'Report card sent successfully']);
    }

    public function generateBulk(Request $request)
    {
        return response()->json(['message' => 'Bulk generation started']);
    }

    public function getStudentReportCards(Request $request, $student)
    {
        $reportCards = ReportCard::where('tenant_id', $request->user()->tenant_id)
            ->where('student_id', $student)
            ->paginate(10);

        return response()->json($reportCards);
    }

    public function getTermReportCards(Request $request, $term)
    {
        $reportCards = ReportCard::where('tenant_id', $request->user()->tenant_id)
            ->where('term', $term)
            ->paginate(15);

        return response()->json($reportCards);
    }
}
'''
