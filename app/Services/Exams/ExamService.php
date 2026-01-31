'''<?php

namespace App\Services\Exams;

use App\Models\{Exam, Subject, Mark, Grade, ReportCard, Ranking, Performance};
use Illuminate\Database\Eloquent\Collection;
use Carbon\Carbon;

class ExamService
{
    /**
     * Create an exam
     */
    public function createExam(array $data): Exam
    {
        return Exam::create($data);
    }

    /**
     * Update an exam
     */
    public function updateExam(Exam $exam, array $data): Exam
    {
        $exam->update($data);
        return $exam;
    }

    /**
     * Publish exam results
     */
    public function publishExam(Exam $exam): Exam
    {
        $exam->update(['is_published' => true]);
        return $exam;
    }

    /**
     * Get exams by term
     */
    public function getExamsByTerm($termId): Collection
    {
        return Exam::where('term_id', $termId)->get();
    }

    /**
     * Get exams by academic year
     */
    public function getExamsByAcademicYear($academicYearId): Collection
    {
        return Exam::where('academic_year_id', $academicYearId)->get();
    }

    /**
     * Get upcoming exams
     */
    public function getUpcomingExams(): Collection
    {
        return Exam::where('start_date', '>=', now())
            ->orderBy('start_date')
            ->get();
    }

    /**
     * Get completed exams
     */
    public function getCompletedExams(): Collection
    {
        return Exam::where('end_date', '<', now())
            ->orderBy('end_date', 'desc')
            ->get();
    }
}

class MarkService
{
    /**
     * Record marks for a student
     */
    public function recordMarks(array $data): Mark
    {
        $mark = Mark::create($data);
        
        // Calculate grade
        $mark->calculateGrade();
        
        return $mark;
    }

    /**
     * Update marks
     */
    public function updateMarks(Mark $mark, array $data): Mark
    {
        $mark->update($data);
        $mark->calculateGrade();
        return $mark;
    }

    /**
     * Get student marks for an exam
     */
    public function getStudentExamMarks($studentId, $examId): Collection
    {
        return Mark::where('student_id', $studentId)
            ->where('exam_id', $examId)
            ->get();
    }

    /**
     * Get student marks by subject
     */
    public function getStudentSubjectMarks($studentId, $subjectId): Collection
    {
        return Mark::where('student_id', $studentId)
            ->where('subject_id', $subjectId)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Calculate subject average for student
     */
    public function calculateSubjectAverage($studentId, $subjectId): float
    {
        $marks = $this->getStudentSubjectMarks($studentId, $subjectId);
        
        if ($marks->isEmpty()) {
            return 0;
        }

        return $marks->avg('marks_obtained');
    }

    /**
     * Calculate overall average for student
     */
    public function calculateOverallAverage($studentId): float
    {
        $marks = Mark::where('student_id', $studentId)->get();
        
        if ($marks->isEmpty()) {
            return 0;
        }

        return $marks->avg('percentage');
    }

    /**
     * Get class marks for an exam
     */
    public function getClassExamMarks($classId, $examId): Collection
    {
        return Mark::whereHas('student', function ($query) use ($classId) {
            $query->where('class_id', $classId);
        })
        ->where('exam_id', $examId)
        ->get();
    }

    /**
     * Calculate class statistics
     */
    public function getClassStatistics($classId, $examId): array
    {
        $marks = $this->getClassExamMarks($classId, $examId);
        
        if ($marks->isEmpty()) {
            return [];
        }

        $percentages = $marks->pluck('percentage');
        
        return [
            'total_students' => $marks->count(),
            'average' => $percentages->avg(),
            'highest' => $percentages->max(),
            'lowest' => $percentages->min(),
            'median' => $this->calculateMedian($percentages),
            'pass_count' => $percentages->filter(fn($p) => $p >= 40)->count(),
            'fail_count' => $percentages->filter(fn($p) => $p < 40)->count(),
        ];
    }

    /**
     * Calculate median
     */
    private function calculateMedian($values)
    {
        $sorted = $values->sort()->values();
        $count = $sorted->count();
        
        if ($count % 2 === 0) {
            return ($sorted[$count / 2 - 1] + $sorted[$count / 2]) / 2;
        }
        
        return $sorted[floor($count / 2)];
    }
}

class ReportCardService
{
    protected MarkService $markService;

    public function __construct(MarkService $markService)
    {
        $this->markService = $markService;
    }

    /**
     * Generate report card for student
     */
    public function generateReportCard($studentId, $academicYearId, $termId, $generatedBy): ReportCard
    {
        // Calculate GPA
        $gpa = $this->calculateGPA($studentId, $academicYearId, $termId);

        // Create report card
        $reportCard = ReportCard::create([
            'tenant_id' => auth()->user()->tenant_id,
            'student_id' => $studentId,
            'academic_year_id' => $academicYearId,
            'term_id' => $termId,
            'gpa' => $gpa,
            'generated_date' => now(),
            'generated_by' => $generatedBy,
            'status' => 'draft',
        ]);

        return $reportCard;
    }

    /**
     * Publish report card
     */
    public function publishReportCard(ReportCard $reportCard): ReportCard
    {
        $reportCard->update(['status' => 'published']);
        return $reportCard;
    }

    /**
     * Calculate GPA for student
     */
    public function calculateGPA($studentId, $academicYearId, $termId): float
    {
        $marks = Mark::where('student_id', $studentId)
            ->whereHas('exam', function ($query) use ($academicYearId, $termId) {
                $query->where('academic_year_id', $academicYearId)
                    ->where('term_id', $termId);
            })
            ->get();

        if ($marks->isEmpty()) {
            return 0;
        }

        $totalGPA = 0;
        $count = 0;

        foreach ($marks as $mark) {
            if ($mark->grade) {
                $totalGPA += $mark->grade->gpa ?? 0;
                $count++;
            }
        }

        return $count > 0 ? $totalGPA / $count : 0;
    }

    /**
     * Get report card data
     */
    public function getReportCardData(ReportCard $reportCard): array
    {
        $student = $reportCard->student;
        $marks = Mark::where('student_id', $student->id)
            ->whereHas('exam', function ($query) use ($reportCard) {
                $query->where('academic_year_id', $reportCard->academic_year_id)
                    ->where('term_id', $reportCard->term_id);
            })
            ->with('subject', 'grade')
            ->get();

        return [
            'student' => $student,
            'report_card' => $reportCard,
            'marks' => $marks,
            'subject_performance' => $this->getSubjectPerformance($student->id, $reportCard->academic_year_id, $reportCard->term_id),
        ];
    }

    /**
     * Get subject performance
     */
    private function getSubjectPerformance($studentId, $academicYearId, $termId): array
    {
        $marks = Mark::where('student_id', $studentId)
            ->whereHas('exam', function ($query) use ($academicYearId, $termId) {
                $query->where('academic_year_id', $academicYearId)
                    ->where('term_id', $termId);
            })
            ->with('subject')
            ->get()
            ->groupBy('subject_id');

        $performance = [];
        foreach ($marks as $subjectId => $subjectMarks) {
            $average = $subjectMarks->avg('percentage');
            $performance[$subjectId] = [
                'subject' => $subjectMarks->first()->subject,
                'average' => $average,
                'marks' => $subjectMarks,
            ];
        }

        return $performance;
    }
}

class RankingService
{
    /**
     * Calculate and update rankings
     */
    public function calculateRankings($academicYearId, $termId): void
    {
        // Get all students with marks for this term
        $students = \App\Models\Student::whereHas('marks', function ($query) use ($academicYearId, $termId) {
            $query->whereHas('exam', function ($q) use ($academicYearId, $termId) {
                $q->where('academic_year_id', $academicYearId)
                    ->where('term_id', $termId);
            });
        })->get();

        // Group by class and calculate rankings
        $byClass = $students->groupBy('class_id');

        foreach ($byClass as $classId => $classStudents) {
            // Calculate GPA for each student
            $studentGPAs = [];
            foreach ($classStudents as $student) {
                $gpa = $this->calculateStudentGPA($student->id, $academicYearId, $termId);
                $studentGPAs[$student->id] = $gpa;
            }

            // Sort by GPA descending
            arsort($studentGPAs);

            // Assign class ranks
            $classRank = 1;
            foreach ($studentGPAs as $studentId => $gpa) {
                Ranking::updateOrCreate(
                    [
                        'student_id' => $studentId,
                        'academic_year_id' => $academicYearId,
                        'term_id' => $termId,
                    ],
                    [
                        'tenant_id' => auth()->user()->tenant_id,
                        'class_rank' => $classRank,
                        'gpa' => $gpa,
                        'total_students' => count($studentGPAs),
                    ]
                );
                $classRank++;
            }
        }

        // Calculate overall rankings
        $this->calculateOverallRankings($academicYearId, $termId);
    }

    /**
     * Calculate overall rankings across all classes
     */
    private function calculateOverallRankings($academicYearId, $termId): void
    {
        $rankings = Ranking::where('academic_year_id', $academicYearId)
            ->where('term_id', $termId)
            ->orderBy('gpa', 'desc')
            ->get();

        $overallRank = 1;
        foreach ($rankings as $ranking) {
            $ranking->update(['overall_rank' => $overallRank]);
            $overallRank++;
        }
    }

    /**
     * Calculate student GPA
     */
    private function calculateStudentGPA($studentId, $academicYearId, $termId): float
    {
        $marks = Mark::where('student_id', $studentId)
            ->whereHas('exam', function ($query) use ($academicYearId, $termId) {
                $query->where('academic_year_id', $academicYearId)
                    ->where('term_id', $termId);
            })
            ->with('grade')
            ->get();

        if ($marks->isEmpty()) {
            return 0;
        }

        $totalGPA = 0;
        $count = 0;

        foreach ($marks as $mark) {
            if ($mark->grade) {
                $totalGPA += $mark->grade->gpa ?? 0;
                $count++;
            }
        }

        return $count > 0 ? $totalGPA / $count : 0;
    }

    /**
     * Get top performers
     */
    public function getTopPerformers($academicYearId, $termId, $limit = 10): Collection
    {
        return Ranking::where('academic_year_id', $academicYearId)
            ->where('term_id', $termId)
            ->orderBy('overall_rank')
            ->limit($limit)
            ->with('student')
            ->get();
    }
}'''
