'''<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Exam extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'subject_id',
        'name',
        'description',
        'exam_date',
        'total_marks',
        'passing_marks',
        'term',
        'academic_year',
        'status',
        'created_by',
    ];

    protected $casts = [
        'exam_date' => 'datetime',
        'total_marks' => 'integer',
        'passing_marks' => 'integer',
    ];

    // Relationships
    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function marks()
    {
        return $this->hasMany(Mark::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Scopes
    public function scopeByTenant($query, $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeByTerm($query, $term)
    {
        return $query->where('term', $term);
    }

    // Methods
    public function getAverageMarks()
    {
        return $this->marks()->avg('marks');
    }

    public function getHighestMarks()
    {
        return $this->marks()->max('marks');
    }

    public function getLowestMarks()
    {
        return $this->marks()->min('marks');
    }

    public function getPassPercentage()
    {
        $total = $this->marks()->count();
        if ($total === 0) return 0;
        
        $passed = $this->marks()
            ->where('marks', '>=', $this->passing_marks)
            ->count();
        
        return ($passed / $total) * 100;
    }

    public function publish()
    {
        $this->update(['status' => 'published']);
    }

    public function close()
    {
        $this->update(['status' => 'closed']);
    }
}
'''
