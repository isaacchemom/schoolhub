<?php

/**
 * FEES MANAGEMENT MODULE - ELOQUENT MODELS
 * 
 * This file contains all model classes for the Fees Management module.
 * Copy each model class to: app/Models/
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Casts\AsJson;

// ============================================================================
// 1. FeeCategory Model
// ============================================================================
class FeeCategory extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function feeStructures(): HasMany
    {
        return $this->hasMany(FeeStructure::class);
    }
}

// ============================================================================
// 2. FeeStructure Model
// ============================================================================
class FeeStructure extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'fee_category_id',
        'amount',
        'frequency',
        'academic_year_id',
        'term_id',
        'is_active',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function feeCategory(): BelongsTo
    {
        return $this->belongsTo(FeeCategory::class);
    }

    public function studentFees(): HasMany
    {
        return $this->hasMany(StudentFee::class);
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function feeWaivers(): HasMany
    {
        return $this->hasMany(FeeWaiver::class);
    }
}

// ============================================================================
// 3. Student Model
// ============================================================================
class Student extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'admission_number',
        'first_name',
        'last_name',
        'email',
        'phone',
        'class_id',
        'admission_date',
        'graduation_date',
        'status',
        'notes',
    ];

    protected $casts = [
        'admission_date' => 'date',
        'graduation_date' => 'date',
    ];

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function studentFees(): HasMany
    {
        return $this->hasMany(StudentFee::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function balance(): HasOne
    {
        return $this->hasOne(StudentBalance::class);
    }

    public function feeWaivers(): HasMany
    {
        return $this->hasMany(FeeWaiver::class);
    }

    public function paymentPlans(): HasMany
    {
        return $this->hasMany(PaymentPlan::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    public function getOutstandingBalanceAttribute(): float
    {
        return $this->balance?->outstanding_balance ?? 0;
    }
}

// ============================================================================
// 4. StudentFee Model
// ============================================================================
class StudentFee extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'student_id',
        'fee_structure_id',
        'amount',
        'due_date',
        'status',
        'paid_amount',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_date' => 'date',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function feeStructure(): BelongsTo
    {
        return $this->belongsTo(FeeStructure::class);
    }

    public function getRemainingAmountAttribute(): float
    {
        return $this->amount - $this->paid_amount;
    }

    public function isOverdue(): bool
    {
        return $this->due_date < now() && $this->status !== 'paid';
    }
}

// ============================================================================
// 5. Invoice Model
// ============================================================================
class Invoice extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'invoice_number',
        'student_id',
        'amount',
        'due_date',
        'issued_date',
        'status',
        'paid_amount',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_date' => 'date',
        'issued_date' => 'date',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    public function getRemainingAmountAttribute(): float
    {
        return $this->amount - $this->paid_amount;
    }

    public function isOverdue(): bool
    {
        return $this->due_date < now() && !in_array($this->status, ['paid', 'cancelled']);
    }

    public function isFullyPaid(): bool
    {
        return $this->paid_amount >= $this->amount;
    }
}

// ============================================================================
// 6. InvoiceItem Model
// ============================================================================
class InvoiceItem extends Model
{
    protected $fillable = [
        'invoice_id',
        'fee_structure_id',
        'description',
        'quantity',
        'unit_price',
        'amount',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'amount' => 'decimal:2',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function feeStructure(): BelongsTo
    {
        return $this->belongsTo(FeeStructure::class);
    }
}

// ============================================================================
// 7. PaymentGateway Model
// ============================================================================
class PaymentGateway extends Model
{
    protected $fillable = [
        'name',
        'provider',
        'api_key',
        'api_secret',
        'webhook_url',
        'webhook_secret',
        'is_active',
        'configuration',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'configuration' => AsJson::class,
    ];

    protected $hidden = [
        'api_key',
        'api_secret',
        'webhook_secret',
    ];

    public function webhookLogs(): HasMany
    {
        return $this->hasMany(WebhookLog::class);
    }
}

// ============================================================================
// 8. Payment Model
// ============================================================================
class Payment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'payment_reference',
        'idempotency_key',
        'student_id',
        'invoice_id',
        'amount',
        'payment_method',
        'payment_date',
        'status',
        'gateway_transaction_id',
        'gateway_response',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'datetime',
        'gateway_response' => AsJson::class,
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function reconciliation(): HasOne
    {
        return $this->hasOne(PaymentReconciliation::class);
    }

    public function ledgerEntry(): HasOne
    {
        return $this->hasOne(LedgerEntry::class);
    }

    public function duplicates(): HasMany
    {
        return $this->hasMany(PaymentDuplicate::class, 'original_payment_id');
    }

    public function isDuplicate(): bool
    {
        return PaymentDuplicate::where('duplicate_payment_id', $this->id)->exists();
    }

    public function isReconciled(): bool
    {
        return $this->status === 'reconciled' || $this->reconciliation()->exists();
    }
}

// ============================================================================
// 9. PaymentReconciliation Model
// ============================================================================
class PaymentReconciliation extends Model
{
    protected $fillable = [
        'payment_id',
        'reconciliation_date',
        'reconciled_by',
        'notes',
    ];

    protected $casts = [
        'reconciliation_date' => 'datetime',
    ];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function reconciledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reconciled_by');
    }
}

// ============================================================================
// 10. LedgerEntry Model
// ============================================================================
class LedgerEntry extends Model
{
    protected $fillable = [
        'student_id',
        'payment_id',
        'invoice_id',
        'account_code',
        'debit_amount',
        'credit_amount',
        'description',
        'transaction_date',
        'reference_number',
    ];

    protected $casts = [
        'debit_amount' => 'decimal:2',
        'credit_amount' => 'decimal:2',
        'transaction_date' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}

// ============================================================================
// 11. StudentBalance Model
// ============================================================================
class StudentBalance extends Model
{
    protected $fillable = [
        'student_id',
        'total_fees',
        'total_paid',
        'outstanding_balance',
        'waivers',
        'last_updated',
    ];

    protected $casts = [
        'total_fees' => 'decimal:2',
        'total_paid' => 'decimal:2',
        'outstanding_balance' => 'decimal:2',
        'waivers' => 'decimal:2',
        'last_updated' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function recalculate(): void
    {
        $totalFees = StudentFee::where('student_id', $this->student_id)
            ->sum('amount');

        $totalPaid = Payment::where('student_id', $this->student_id)
            ->whereIn('status', ['confirmed', 'reconciled'])
            ->sum('amount');

        $waivers = FeeWaiver::where('student_id', $this->student_id)
            ->where('is_active', true)
            ->sum('amount');

        $this->update([
            'total_fees' => $totalFees,
            'total_paid' => $totalPaid,
            'waivers' => $waivers,
            'outstanding_balance' => $totalFees - $totalPaid - $waivers,
            'last_updated' => now(),
        ]);
    }
}

// ============================================================================
// 12. PaymentDuplicate Model
// ============================================================================
class PaymentDuplicate extends Model
{
    protected $fillable = [
        'original_payment_id',
        'duplicate_payment_id',
        'detection_method',
        'detected_at',
        'resolved_at',
        'resolution_status',
        'resolution_notes',
    ];

    protected $casts = [
        'detected_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public function originalPayment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'original_payment_id');
    }

    public function duplicatePayment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'duplicate_payment_id');
    }

    public function resolve(string $notes = null): void
    {
        $this->update([
            'resolution_status' => 'resolved',
            'resolved_at' => now(),
            'resolution_notes' => $notes,
        ]);
    }
}

// ============================================================================
// 13. WebhookLog Model
// ============================================================================
class WebhookLog extends Model
{
    protected $fillable = [
        'payment_gateway_id',
        'event_type',
        'payload',
        'status',
        'error_message',
        'processed_at',
    ];

    protected $casts = [
        'payload' => AsJson::class,
        'processed_at' => 'datetime',
    ];

    public function paymentGateway(): BelongsTo
    {
        return $this->belongsTo(PaymentGateway::class);
    }

    public function markAsProcessed(): void
    {
        $this->update([
            'status' => 'processed',
            'processed_at' => now(),
        ]);
    }

    public function markAsFailed(string $errorMessage): void
    {
        $this->update([
            'status' => 'failed',
            'error_message' => $errorMessage,
            'processed_at' => now(),
        ]);
    }
}

// ============================================================================
// 14. FeeWaiver Model
// ============================================================================
class FeeWaiver extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'student_id',
        'fee_structure_id',
        'amount',
        'waiver_type',
        'effective_date',
        'expiry_date',
        'reason',
        'approved_by',
        'approved_at',
        'is_active',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'effective_date' => 'date',
        'expiry_date' => 'date',
        'approved_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function feeStructure(): BelongsTo
    {
        return $this->belongsTo(FeeStructure::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isExpired(): bool
    {
        return $this->expiry_date && $this->expiry_date < now();
    }
}

// ============================================================================
// 15. PaymentPlan Model
// ============================================================================
class PaymentPlan extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'student_id',
        'invoice_id',
        'total_amount',
        'number_of_installments',
        'installment_amount',
        'start_date',
        'end_date',
        'status',
        'notes',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'installment_amount' => 'decimal:2',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(PaymentPlanInstallment::class);
    }

    public function getPaidInstallmentsAttribute(): int
    {
        return $this->installments()->where('status', 'paid')->count();
    }

    public function getProgressPercentageAttribute(): float
    {
        return ($this->paid_installments / $this->number_of_installments) * 100;
    }
}

// ============================================================================
// 16. PaymentPlanInstallment Model
// ============================================================================
class PaymentPlanInstallment extends Model
{
    protected $fillable = [
        'payment_plan_id',
        'installment_number',
        'amount',
        'due_date',
        'status',
        'paid_date',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'due_date' => 'date',
        'paid_date' => 'datetime',
    ];

    public function paymentPlan(): BelongsTo
    {
        return $this->belongsTo(PaymentPlan::class);
    }

    public function isOverdue(): bool
    {
        return $this->due_date < now() && $this->status !== 'paid';
    }
}

// ============================================================================
// 17. AuditLog Model
// ============================================================================
class AuditLog extends Model
{
    protected $fillable = [
        'model_type',
        'model_id',
        'user_id',
        'action',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'old_values' => AsJson::class,
        'new_values' => AsJson::class,
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
