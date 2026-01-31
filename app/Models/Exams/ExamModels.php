'''<?php

/**
 * EXAMS MODULE - MODELS FOR MULTI-TENANT SAAS
 * 
 * Copy each model class to: app/Models/
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};
use Illuminate\Database\Eloquent\SoftDeletes;

// ============================================================================
// 1. Subject Model
// ============================================================================
class Subject extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'code',
        'name',
        'description',
        'teacher_id',
        'academic_year_id',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();

        // Automatically scope to tenant
        static::addGlobalScope('tenant', function ($query) {
            if (auth()->check()) {
                $query->where('tenant_id', auth()->user()->tenant_id);
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }

    public function marks(): HasMany
    {
        return $this->hasMany(Mark::class);
    }
}

// ============================================================================
// 2. ExamType Model
// ============================================================================
class ExamType extends Model
{
    protected $fillable = [
        'name',
        'description',
        'weight',
    ];

    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }
}

// ============================================================================
// 3. Exam Model
// ============================================================================
class Exam extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'code',
        'name',
        'exam_type_id',
        'academic_year_id',
        'term_id',
        'start_date',
        'end_date',
        'total_marks',
        'description',
        'is_published',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_published' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();

        static::addGlobalScope('tenant', function ($query) {
            if (auth()->check()) {
                $query->where('tenant_id', auth()->user()->tenant_id);
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function examType(): BelongsTo
    {
        return $this->belongsTo(ExamType::class);
    }

    public function marks(): HasMany
    {
        return $this->hasMany(Mark::class);
    }

    public function subjects()
    {
        return $this->belongsToMany(Subject::class, 'exam_subjects');
    }
}

// ============================================================================
// 4. Mark Model
// ============================================================================
class Mark extends Model
{
    protected $fillable = [
        'tenant_id',
        'student_id',
        'exam_id',
        'subject_id',
        'marks_obtained',
        'total_marks',
        'percentage',
        'grade_id',
        'teacher_comments',
    ];

    protected $casts = [
        'marks_obtained' => 'float',
        'total_marks' => 'integer',
        'percentage' => 'float',
    ];

    protected static function boot()
    {
        parent::boot();

        static::addGlobalScope('tenant', function ($query) {
            if (auth()->check()) {
                $query->where('tenant_id', auth()->user()->tenant_id);
            }
        });

        // Calculate percentage on save
        static::saving(function ($model) {
            if ($model->marks_obtained && $model->total_marks) {
                $model->percentage = ($model->marks_obtained / $model->total_marks) * 100;
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    /**
     * Calculate grade based on percentage
     */
    public function calculateGrade()
    {
        if (!$this->percentage) {
            return null;
        }

        $grade = Grade::where('tenant_id', $this->tenant_id)
            ->where('min_percentage', '<=', $this->percentage)
            ->where('max_percentage', '>=', $this->percentage)
            ->first();

        if ($grade) {
            $this->grade_id = $grade->id;
            $this->save();
        }

        return $grade;
    }
}

// ============================================================================
// 5. Grade Model
// ============================================================================
class Grade extends Model
{
    protected $fillable = [
        'tenant_id',
        'name',
        'min_percentage',
        'max_percentage',
        'gpa',
        'description',
        'academic_year_id',
    ];

    protected $casts = [
        'min_percentage' => 'float',
        'max_percentage' => 'float',
        'gpa' => 'float',
    ];

    protected static function boot()
    {
        parent::boot();

        static::addGlobalScope('tenant', function ($query) {
            if (auth()->check()) {
                $query->where('tenant_id', auth()->user()->tenant_id);
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function marks(): HasMany
    {
        return $this->hasMany(Mark::class);
    }
}

// ============================================================================
// 6. ReportCard Model
// ============================================================================
class ReportCard extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'student_id',
        'academic_year_id',
        'term_id',
        'gpa',
        'class_rank',
        'overall_rank',
        'principal_comments',
        'generated_date',
        'generated_by',
        'status',
    ];

    protected $casts = [
        'gpa' => 'float',
        'generated_date' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::addGlobalScope('tenant', function ($query) {
            if (auth()->check()) {
                $query->where('tenant_id', auth()->user()->tenant_id);
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function marks(): HasMany
    {
        return $this->hasMany(Mark::class, 'student_id', 'student_id');
    }
}

// ============================================================================
// 7. Ranking Model
// ============================================================================
class Ranking extends Model
{
    protected $fillable = [
        'tenant_id',
        'student_id',
        'academic_year_id',
        'term_id',
        'class_rank',
        'overall_rank',
        'gpa',
        'total_students',
    ];

    protected $casts = [
        'gpa' => 'float',
    ];

    protected static function boot()
    {
        parent::boot();

        static::addGlobalScope('tenant', function ($query) {
            if (auth()->check()) {
                $query->where('tenant_id', auth()->user()->tenant_id);
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}

// ============================================================================
// 8. Performance Model
// ============================================================================
class Performance extends Model
{
    protected $fillable = [
        'tenant_id',
        'student_id',
        'subject_id',
        'academic_year_id',
        'average_marks',
        'trend',
        'performance_level',
    ];

    protected $casts = [
        'average_marks' => 'float',
    ];

    protected static function boot()
    {
        parent::boot();

        static::addGlobalScope('tenant', function ($query) {
            if (auth()->check()) {
                $query->where('tenant_id', auth()->user()->tenant_id);
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}'''
