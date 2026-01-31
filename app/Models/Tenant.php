'''<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenant extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'domain',
        'status',
        'subscription_plan_id',
        'stripe_customer_id',
        'stripe_subscription_id',
        'subscription_status',
        'subscription_ends_at',
        'trial_ends_at',
        'logo_url',
        'color_scheme',
        'settings',
        'activated_at',
        'canceled_at',
    ];

    protected $casts = [
        'color_scheme' => 'array',
        'settings' => 'array',
        'subscription_ends_at' => 'datetime',
        'trial_ends_at' => 'datetime',
        'activated_at' => 'datetime',
        'canceled_at' => 'datetime',
    ];

    // ========================================================================
    // RELATIONSHIPS
    // ========================================================================

    public function subscriptionPlan()
    {
        return $this->belongsTo(SubscriptionPlan::class);
    }

    public function subscription()
    {
        return $this->hasOne(Subscription::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function feeStructures(): HasMany
    {
        return $this->hasMany(FeeStructure::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class);
    }

    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }

    public function marks(): HasMany
    {
        return $this->hasMany(Mark::class);
    }

    public function reportCards(): HasMany
    {
        return $this->hasMany(ReportCard::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    // ========================================================================
    // SCOPES
    // ========================================================================

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeOnTrial($query)
    {
        return $query->where('status', 'trial');
    }

    public function scopeSuspended($query)
    {
        return $query->where('status', 'suspended');
    }

    // ========================================================================
    // ACCESSORS & MUTATORS
    // ========================================================================

    public function getFullNameAttribute()
    {
        return $this->name;
    }

    // ========================================================================
    // BUSINESS LOGIC
    // ========================================================================

    /**
     * Resolve tenant from request (subdomain, domain, or path)
     */
    public static function fromRequest($request)
    {
        // Try subdomain first
        $host = $request->getHost();
        if (strpos($host, '.') !== false) {
            $subdomain = explode('.', $host)[0];
            if ($subdomain !== 'www' && $subdomain !== 'api') {
                $tenant = self::where('slug', $subdomain)->first();
                if ($tenant) {
                    return $tenant;
                }
            }
        }

        // Try custom domain
        $tenant = self::where('domain', $host)->first();
        if ($tenant) {
            return $tenant;
        }

        // Try path-based (for development)
        if ($request->has('tenant')) {
            return self::where('slug', $request->get('tenant'))->first();
        }

        return null;
    }

    /**
     * Check if tenant has access to a feature
     */
    public function hasFeature($feature)
    {
        if (!$this->subscriptionPlan) {
            return false;
        }

        $features = $this->subscriptionPlan->features ?? [];
        return $features[$feature] ?? false;
    }

    /**
     * Check if tenant can add more students
     */
    public function canAddStudent()
    {
        if (!$this->subscriptionPlan) {
            return false;
        }

        $studentCount = $this->students()->count();
        return $studentCount < $this->subscriptionPlan->max_students;
    }

    /**
     * Check if tenant can add more teachers
     */
    public function canAddTeacher()
    {
        if (!$this->subscriptionPlan) {
            return false;
        }

        $teacherCount = $this->users()
            ->where('role', 'teacher')
            ->count();
        
        return $teacherCount < $this->subscriptionPlan->max_teachers;
    }

    /**
     * Check if tenant can add more users
     */
    public function canAddUser()
    {
        if (!$this->subscriptionPlan) {
            return false;
        }

        $userCount = $this->users()->count();
        return $userCount < $this->subscriptionPlan->max_users;
    }

    /**
     * Get tenant usage statistics
     */
    public function getUsageStats()
    {
        return [
            'students' => [
                'used' => $this->students()->count(),
                'limit' => $this->subscriptionPlan->max_students ?? 0,
            ],
            'teachers' => [
                'used' => $this->users()->where('role', 'teacher')->count(),
                'limit' => $this->subscriptionPlan->max_teachers ?? 0,
            ],
            'users' => [
                'used' => $this->users()->count(),
                'limit' => $this->subscriptionPlan->max_users ?? 0,
            ],
        ];
    }

    /**
     * Check if subscription is active
     */
    public function isSubscriptionActive()
    {
        return $this->status === 'active' && 
               $this->subscription_status === 'active' &&
               (!$this->subscription_ends_at || $this->subscription_ends_at->isFuture());
    }

    /**
     * Check if trial is active
     */
    public function isTrialActive()
    {
        return $this->status === 'trial' &&
               $this->trial_ends_at &&
               $this->trial_ends_at->isFuture();
    }

    /**
     * Get days remaining in trial
     */
    public function getTrialDaysRemaining()
    {
        if (!$this->isTrialActive()) {
            return 0;
        }

        return now()->diffInDays($this->trial_ends_at, false);
    }

    /**
     * Activate tenant subscription
     */
    public function activateSubscription()
    {
        $this->update([
            'status' => 'active',
            'subscription_status' => 'active',
            'activated_at' => now(),
        ]);

        return $this;
    }

    /**
     * Suspend tenant
     */
    public function suspend($reason = '')
    {
        $this->update([
            'status' => 'suspended',
            'settings' => array_merge($this->settings ?? [], [
                'suspension_reason' => $reason,
                'suspended_at' => now(),
            ]),
        ]);

        return $this;
    }

    /**
     * Cancel subscription
     */
    public function cancelSubscription()
    {
        $this->update([
            'status' => 'canceled',
            'subscription_status' => 'canceled',
            'canceled_at' => now(),
        ]);

        return $this;
    }
}'''
