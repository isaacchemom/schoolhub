'''<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'user_id',
        'admission_number',
        'first_name',
        'middle_name',
        'last_name',
        'email',
        'phone',
        'date_of_birth',
        'gender',
        'class',
        'stream',
        'guardian_name',
        'guardian_phone',
        'guardian_email',
        'address',
        'city',
        'state',
        'postal_code',
        'country',
        'admission_date',
        'status',
        'photo_url',
        'is_active',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'admission_date' => 'date',
        'is_active' => 'boolean',
    ];

    // Relationships
    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function marks()
    {
        return $this->hasMany(Mark::class);
    }

    public function reportCards()
    {
        return $this->hasMany(ReportCard::class);
    }

    public function ledgerEntries()
    {
        return $this->hasMany(Ledger::class);
    }

    public function feeStructures()
    {
        return $this->belongsToMany(FeeStructure::class, 'student_fee_structures');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByTenant($query, $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    public function scopeByClass($query, $class)
    {
        return $query->where('class', $class);
    }

    public function scopeByStream($query, $stream)
    {
        return $query->where('stream', $stream);
    }

    // Methods
    public function getFullName()
    {
        return "{$this->first_name} {$this->middle_name} {$this->last_name}";
    }

    public function getTotalBalance()
    {
        $invoiced = $this->invoices()->sum('amount');
        $paid = $this->payments()->where('status', 'completed')->sum('amount');
        return $invoiced - $paid;
    }

    public function getOutstandingInvoices()
    {
        return $this->invoices()->where('status', 'unpaid')->get();
    }

    public function getAverageMarks()
    {
        return $this->marks()->avg('marks');
    }

    public function getGradePoint()
    {
        $average = $this->getAverageMarks();
        if ($average >= 80) return 'A';
        if ($average >= 70) return 'B';
        if ($average >= 60) return 'C';
        if ($average >= 50) return 'D';
        return 'E';
    }
}
'''
