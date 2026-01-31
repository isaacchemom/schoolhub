'''<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'student_id',
        'invoice_number',
        'fee_structure_id',
        'amount',
        'description',
        'due_date',
        'issued_date',
        'status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'due_date' => 'date',
        'issued_date' => 'date',
        'amount' => 'decimal:2',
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

    public function feeStructure()
    {
        return $this->belongsTo(FeeStructure::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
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

    public function scopeUnpaid($query)
    {
        return $query->where('status', 'unpaid');
    }

    public function scopeOverdue($query)
    {
        return $query->where('due_date', '<', now())
                    ->where('status', '!=', 'paid');
    }

    // Methods
    public function getAmountPaid()
    {
        return $this->payments()->where('status', 'completed')->sum('amount');
    }

    public function getAmountDue()
    {
        return $this->amount - $this->getAmountPaid();
    }

    public function isPaid()
    {
        return $this->status === 'paid' || $this->getAmountDue() <= 0;
    }

    public function isOverdue()
    {
        return $this->due_date < now() && !$this->isPaid();
    }

    public function markAsPaid()
    {
        $this->update(['status' => 'paid']);
    }

    public function markAsUnpaid()
    {
        $this->update(['status' => 'unpaid']);
    }
}
'''
