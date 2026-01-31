'''<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'student_id',
        'invoice_id',
        'payment_method_id',
        'transaction_id',
        'reference_number',
        'amount',
        'currency',
        'status',
        'payment_date',
        'verified_at',
        'notes',
        'metadata',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'datetime',
        'verified_at' => 'datetime',
        'metadata' => 'json',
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

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function ledgerEntry()
    {
        return $this->hasOne(Ledger::class);
    }

    // Scopes
    public function scopeByTenant($query, $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeByMethod($query, $method)
    {
        return $query->whereHas('paymentMethod', function ($q) use ($method) {
            $q->where('method', $method);
        });
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('payment_date', [$startDate, $endDate]);
    }

    // Methods
    public function markAsCompleted()
    {
        $this->update([
            'status' => 'completed',
            'verified_at' => now(),
        ]);
        
        // Update invoice if fully paid
        if ($this->invoice) {
            $this->invoice->update(['status' => 'paid']);
        }
    }

    public function markAsPending()
    {
        $this->update(['status' => 'pending']);
    }

    public function markAsFailed()
    {
        $this->update(['status' => 'failed']);
    }

    public function refund($amount = null)
    {
        $refundAmount = $amount ?? $this->amount;
        
        $this->update([
            'status' => 'refunded',
            'amount' => $this->amount - $refundAmount,
        ]);
    }

    public function isDuplicate()
    {
        return Payment::where('tenant_id', $this->tenant_id)
            ->where('student_id', $this->student_id)
            ->where('transaction_id', $this->transaction_id)
            ->where('id', '!=', $this->id)
            ->exists();
    }

    /**
     * Get gateway name from metadata
     */
    public function getGatewayName(): string
    {
        return $this->metadata['gateway'] ?? 'unknown';
    }

    /**
     * Get payment method display name
     */
    public function getPaymentMethodDisplay(): string
    {
        $gateway = $this->getGatewayName();

        return match($gateway) {
            'mpesa' => 'M-Pesa',
            'bank' => 'Bank Transfer',
            'stripe' => 'Credit Card',
            'paypal' => 'PayPal',
            default => ucfirst($gateway),
        };
    }

    /**
     * Get gateway transaction details
     */
    public function getGatewayDetails(): array
    {
        return $this->metadata['gateway_response'] ?? [];
    }

    /**
     * Verify payment integrity
     */
    public function isValid(): bool
    {
        // Check required fields
        if (!$this->transaction_id || !$this->student_id || !$this->amount) {
            return false;
        }

        // Check amount is positive
        if ($this->amount <= 0) {
            return false;
        }

        // Check status is valid
        $validStatuses = ['pending', 'completed', 'failed', 'reversed', 'refunded'];
        if (!in_array($this->status, $validStatuses)) {
            return false;
        }

        return true;
    }

    /**
     * Get payment summary
     */
    public function getSummary(): array
    {
        return [
            'id' => $this->id,
            'transaction_id' => $this->transaction_id,
            'student' => $this->student?->first_name . ' ' . $this->student?->last_name,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'status' => $this->status,
            'payment_method' => $this->getPaymentMethodDisplay(),
            'payment_date' => $this->payment_date?->format('Y-m-d H:i:s'),
            'verified_at' => $this->verified_at?->format('Y-m-d H:i:s'),
            'invoice_id' => $this->invoice_id,
        ];
    }

    /**
     * Scope for M-Pesa payments
     */
    public function scopeMpesa($query)
    {
        return $query->where('metadata->gateway', 'mpesa');
    }

    /**
     * Scope for Bank payments
     */
    public function scopeBank($query)
    {
        return $query->where('metadata->gateway', 'bank');
    }

    /**
     * Scope for verified payments
     */
    public function scopeVerified($query)
    {
        return $query->whereNotNull('verified_at');
    }
}
'''
