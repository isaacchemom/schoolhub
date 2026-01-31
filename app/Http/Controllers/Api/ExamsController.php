'''<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\{Exam, Subject, Mark, Grade, ReportCard, Ranking};
use App\Services\Exams\{ExamService, MarkService, ReportCardService, RankingService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ExamsController extends Controller
{
    protected ExamService $examService;
    protected MarkService $markService;
    protected ReportCardService $reportCardService;
    protected RankingService $rankingService;

    public function __construct(
        ExamService $examService,
        MarkService $markService,
        ReportCardService $reportCardService,
        RankingService $rankingService
    ) {
        $this->examService = $examService;
        $this->markService = $markService;
        $this->reportCardService = $reportCardService;
        $this->rankingService = $rankingService;
        $this->middleware('auth:sanctum');
    }

    // ========================================================================
    // EXAM ENDPOINTS
    // ========================================================================

    /**
     * Get all exams
     */
    public function getExams()
    {
        $exams = Exam::with('examType')
            ->orderBy('start_date', 'desc')
            ->paginate(15);

        return response()->json(['data' => $exams]);
    }

    /**
     * Create an exam
     */
    public function createExam(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'code' => 'required|unique:exams,code',
            'name' => 'required|string',
            'exam_type_id' => 'required|exists:exam_types,id',
            'academic_year_id' => 'required',
            'term_id' => 'required',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'total_marks' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $data = $request->all();
            $data['tenant_id'] = auth()->user()->tenant_id;
            
            $exam = $this->examService->createExam($data);

            return response()->json([
                'data' => $exam,
                'message' => 'Exam created successfully',
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Get exam details
     */
    public function getExam($id)
    {
        $exam = Exam::with('examType', 'marks.student', 'marks.subject')
            ->find($id);

        if (!$exam) {
            return response()->json(['error' => 'Exam not found'], 404);
        }

        return response()->json(['data' => $exam]);
    }

    /**
     * Update exam
     */
    public function updateExam(Request $request, $id)
    {
        $exam = Exam::find($id);

        if (!$exam) {
            return response()->json(['error' => 'Exam not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'string',
            'start_date' => 'date',
            'end_date' => 'date|after:start_date',
            'total_marks' => 'integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $exam = $this->examService->updateExam($exam, $request->all());

            return response()->json([
                'data' => $exam,
                'message' => 'Exam updated successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Publish exam results
     */
    public function publishExam($id)
    {
        $exam = Exam::find($id);

        if (!$exam) {
            return response()->json(['error' => 'Exam not found'], 404);
        }

        try {
            $exam = $this->examService->publishExam($exam);

            return response()->json([
                'data' => $exam,
                'message' => 'Exam results published',
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    // ========================================================================
    // MARKS ENDPOINTS
    // ========================================================================

    /**
     * Record marks for a student
     */
    public function recordMarks(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'student_id' => 'required|exists:students,id',
            'exam_id' => 'required|exists:exams,id',
            'subject_id' => 'required|exists:subjects,id',
            'marks_obtained' => 'required|numeric|min:0',
            'total_marks' => 'required|numeric|min:1',
            'teacher_comments' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $data = $request->all();
            $data['tenant_id'] = auth()->user()->tenant_id;
            
            $mark = $this->markService->recordMarks($data);

            return response()->json([
                'data' => $mark,
                'message' => 'Marks recorded successfully',
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Get student marks
     */
    public function getStudentMarks($studentId)
    {
        $marks = Mark::where('student_id', $studentId)
            ->with('exam', 'subject', 'grade')
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return response()->json(['data' => $marks]);
    }

    /**
     * Get class exam marks
     */
    public function getClassExamMarks($classId, $examId)
    {
        try {
            $marks = $this->markService->getClassExamMarks($classId, $examId);
            $stats = $this->markService->getClassStatistics($classId, $examId);

            return response()->json([
                'data' => $marks,
                'statistics' => $stats,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    // ========================================================================
    // REPORT CARD ENDPOINTS
    // ========================================================================

    /**
     * Generate report card
     */
    public function generateReportCard(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'student_id' => 'required|exists:students,id',
            'academic_year_id' => 'required',
            'term_id' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $reportCard = $this->reportCardService->generateReportCard(
                $request->student_id,
                $request->academic_year_id,
                $request->term_id,
                auth()->id()
            );

            return response()->json([
                'data' => $reportCard,
                'message' => 'Report card generated successfully',
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Get student report cards
     */
    public function getStudentReportCards($studentId)
    {
        $reportCards = ReportCard::where('student_id', $studentId)
            ->with('generatedBy')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json(['data' => $reportCards]);
    }

    /**
     * Get report card details
     */
    public function getReportCard($id)
    {
        $reportCard = ReportCard::with('student', 'generatedBy')->find($id);

        if (!$reportCard) {
            return response()->json(['error' => 'Report card not found'], 404);
        }

        try {
            $data = $this->reportCardService->getReportCardData($reportCard);

            return response()->json(['data' => $data]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Publish report card
     */
    public function publishReportCard($id)
    {
        $reportCard = ReportCard::find($id);

        if (!$reportCard) {
            return response()->json(['error' => 'Report card not found'], 404);
        }

        try {
            $reportCard = $this->reportCardService->publishReportCard($reportCard);

            return response()->json([
                'data' => $reportCard,
                'message' => 'Report card published',
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    // ========================================================================
    // RANKING ENDPOINTS
    // ========================================================================

    /**
     * Calculate rankings
     */
    public function calculateRankings(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'academic_year_id' => 'required',
            'term_id' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $this->rankingService->calculateRankings(
                $request->academic_year_id,
                $request->term_id
            );

            return response()->json([
                'message' => 'Rankings calculated successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Get student ranking
     */
    public function getStudentRanking($studentId, $academicYearId, $termId)
    {
        $ranking = Ranking::where('student_id', $studentId)
            ->where('academic_year_id', $academicYearId)
            ->where('term_id', $termId)
            ->with('student')
            ->first();

        if (!$ranking) {
            return response()->json(['error' => 'Ranking not found'], 404);
        }

        return response()->json(['data' => $ranking]);
    }

    /**
     * Get top performers
     */
    public function getTopPerformers(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'academic_year_id' => 'required',
            'term_id' => 'required',
            'limit' => 'integer|min:1|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $limit = $request->get('limit', 10);
            $topPerformers = $this->rankingService->getTopPerformers(
                $request->academic_year_id,
                $request->term_id,
                $limit
            );

            return response()->json(['data' => $topPerformers]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Get class rankings
     */
    public function getClassRankings($classId, $academicYearId, $termId)
    {
        $rankings = Ranking::whereHas('student', function ($query) use ($classId) {
            $query->where('class_id', $classId);
        })
        ->where('academic_year_id', $academicYearId)
        ->where('term_id', $termId)
        ->orderBy('class_rank')
        ->with('student')
        ->get();

        return response()->json(['data' => $rankings]);
    }
}'''
