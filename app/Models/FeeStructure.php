'''<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FeeStructure extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'name',
        'description',
        'class',
        'stream',
        'term',
        'academic_year',
        'tuition_fee',
        'registration_fee',
        'activity_fee',
        'transport_fee',
        'other_fees',
        'total_amount',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'tuition_fee' => 'decimal:2',
        'registration_fee' => 'decimal:2',
        'activity_fee' => 'decimal:2',
        'transport_fee' => 'decimal:2',
        'other_fees' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    // Relationships
    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function students()
    {
        return $this->belongsToMany(Student::class, 'student_fee_structures');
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
        return $query->where('is_active', true);
    }

    public function scopeByClass($query, $class)
    {
        return $query->where('class', $class);
    }

    public function scopeByTerm($query, $term)
    {
        return $query->where('term', $term);
    }

    // Methods
    public function calculateTotal()
    {
        $total = ($this->tuition_fee ?? 0) +
                 ($this->registration_fee ?? 0) +
                 ($this->activity_fee ?? 0) +
                 ($this->transport_fee ?? 0) +
                 ($this->other_fees ?? 0);
        
        $this->update(['total_amount' => $total]);
        return $total;
    }

    public function getBreakdown()
    {
        return [
            'tuition' => $this->tuition_fee,
            'registration' => $this->registration_fee,
            'activity' => $this->activity_fee,
            'transport' => $this->transport_fee,
            'other' => $this->other_fees,
            'total' => $this->total_amount,
        ];
    }
}
'''
