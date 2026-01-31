'''<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'price_monthly',
        'price_yearly',
        'stripe_price_id_monthly',
        'stripe_price_id_yearly',
        'max_students',
        'max_teachers',
        'max_classes',
        'max_users',
        'features',
        'description',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'features' => 'array',
        'is_active' => 'boolean',
    ];

    // ========================================================================
    // RELATIONSHIPS
    // ========================================================================

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    // ========================================================================
    // SCOPES
    // ========================================================================

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // ========================================================================
    // BUSINESS LOGIC
    // ========================================================================

    /**
     * Get plan by slug
     */
    public static function findBySlug($slug)
    {
        return self::where('slug', $slug)->first();
    }

    /**
     * Check if plan has a feature
     */
    public function hasFeature($feature)
    {
        return $this->features[$feature] ?? false;
    }

    /**
     * Get plan name for display
     */
    public function getDisplayName()
    {
        return ucfirst($this->name);
    }

    /**
     * Get monthly price formatted
     */
    public function getFormattedMonthlyPrice()
    {
        return '$' . number_format($this->price_monthly, 2);
    }

    /**
     * Get yearly price formatted
     */
    public function getFormattedYearlyPrice()
    {
        if (!$this->price_yearly) {
            return null;
        }

        return '$' . number_format($this->price_yearly, 2);
    }

    /**
     * Calculate yearly savings
     */
    public function getYearlySavings()
    {
        if (!$this->price_yearly) {
            return 0;
        }

        $monthlyTotal = $this->price_monthly * 12;
        return $monthlyTotal - $this->price_yearly;
    }
}

/**
 * Subscription Model
 */
class Subscription extends Model
{
    protected $fillable = [
        'tenant_id',
        'subscription_plan_id',
        'stripe_subscription_id',
        'status',
        'billing_cycle',
        'current_period_start',
        'current_period_end',
        'canceled_at',
        'cancel_at_period_end',
        'trial_ends_at',
    ];

    protected $casts = [
        'current_period_start' => 'datetime',
        'current_period_end' => 'datetime',
        'canceled_at' => 'datetime',
        'cancel_at_period_end' => 'datetime',
        'trial_ends_at' => 'datetime',
    ];

    // ========================================================================
    // RELATIONSHIPS
    // ========================================================================

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function plan()
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(PlatformInvoice::class);
    }

    // ========================================================================
    // SCOPES
    // ========================================================================

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopePastDue($query)
    {
        return $query->where('status', 'past_due');
    }

    // ========================================================================
    // BUSINESS LOGIC
    // ========================================================================

    /**
     * Check if subscription is active
     */
    public function isActive()
    {
        return $this->status === 'active';
    }

    /**
     * Check if subscription is past due
     */
    public function isPastDue()
    {
        return $this->status === 'past_due';
    }

    /**
     * Check if subscription is canceled
     */
    public function isCanceled()
    {
        return $this->status === 'canceled';
    }

    /**
     * Get days remaining in current billing period
     */
    public function getDaysRemaining()
    {
        if (!$this->current_period_end) {
            return 0;
        }

        return now()->diffInDays($this->current_period_end, false);
    }

    /**
     * Cancel subscription at end of period
     */
    public function cancelAtPeriodEnd()
    {
        $this->update([
            'cancel_at_period_end' => true,
        ]);

        return $this;
    }

    /**
     * Resume canceled subscription
     */
    public function resume()
    {
        $this->update([
            'status' => 'active',
            'cancel_at_period_end' => false,
            'canceled_at' => null,
        ]);

        return $this;
    }
}'''
