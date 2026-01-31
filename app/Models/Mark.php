'''<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Mark extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'student_id',
        'exam_id',
        'subject_id',
        'marks',
        'grade',
        'remarks',
        'recorded_by',
        'recorded_at',
    ];

    protected $casts = [
        'marks' => 'decimal:2',
        'recorded_at' => 'datetime',
    ];

    // Relationships
    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    // Scopes
    public function scopeByTenant($query, $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    public function scopeByStudent($query, $studentId)
    {
        return $query->where('student_id', $studentId);
    }

    public function scopeByExam($query, $examId)
    {
        return $query->where('exam_id', $examId);
    }

    public function scopeBySubject($query, $subjectId)
    {
        return $query->where('subject_id', $subjectId);
    }

    // Methods
    public function calculateGrade()
    {
        $marks = $this->marks;
        
        if ($marks >= 80) return 'A';
        if ($marks >= 70) return 'B';
        if ($marks >= 60) return 'C';
        if ($marks >= 50) return 'D';
        if ($marks >= 40) return 'E';
        return 'F';
    }

    public function isPassed()
    {
        return $this->marks >= $this->exam->passing_marks;
    }

    public function getGradePoint()
    {
        $grade = $this->grade ?? $this->calculateGrade();
        
        $gradePoints = [
            'A' => 4.0,
            'B' => 3.0,
            'C' => 2.0,
            'D' => 1.0,
            'E' => 0.5,
            'F' => 0.0,
        ];
        
        return $gradePoints[$grade] ?? 0;
    }
}
'''
