'''<?php

namespace App\Services\Security;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AuthorizationService
{
    /**
     * Define role-based permissions
     */
    private array $rolePermissions = [
        'super_admin' => [
            'manage_tenants',
            'manage_subscriptions',
            'manage_users',
            'view_analytics',
            'manage_fees',
            'manage_exams',
            'manage_students',
            'manage_reports',
            'manage_settings',
        ],
        'admin' => [
            'manage_users',
            'manage_students',
            'manage_fees',
            'manage_exams',
            'manage_subjects',
            'manage_classes',
            'view_analytics',
            'manage_reports',
            'manage_settings',
        ],
        'teacher' => [
            'view_students',
            'enter_marks',
            'view_marks',
            'view_reports',
            'manage_subjects',
            'view_class_analytics',
        ],
        'accountant' => [
            'manage_fees',
            'manage_payments',
            'view_invoices',
            'view_financial_reports',
            'manage_payment_plans',
            'reconcile_payments',
        ],
        'student' => [
            'view_own_profile',
            'view_own_marks',
            'view_own_report_card',
            'view_own_fees',
            'view_own_payments',
        ],
        'parent' => [
            'view_child_profile',
            'view_child_marks',
            'view_child_report_card',
            'view_child_fees',
            'view_child_payments',
        ],
    ];

    /**
     * Check if user has permission
     */
    public function hasPermission(User $user, string $permission): bool
    {
        $permissions = $this->rolePermissions[$user->role] ?? [];
        return in_array($permission, $permissions);
    }

    /**
     * Check if user has any of the given permissions
     */
    public function hasAnyPermission(User $user, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($user, $permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if user has all of the given permissions
     */
    public function hasAllPermissions(User $user, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (!$this->hasPermission($user, $permission)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Authorize user for an action
     */
    public function authorize(User $user, string $permission): bool
    {
        return $this->hasPermission($user, $permission);
    }

    /**
     * Get all permissions for a role
     */
    public function getPermissionsForRole(string $role): array
    {
        return $this->rolePermissions[$role] ?? [];
    }

    /**
     * Get all available roles
     */
    public function getAllRoles(): array
    {
        return array_keys($this->rolePermissions);
    }

    /**
     * Check if user can manage another user
     */
    public function canManageUser(User $manager, User $target): bool
    {
        // Super admin can manage anyone
        if ($manager->role === 'super_admin') {
            return true;
        }

        // Admin can manage users in their tenant (except super admin)
        if ($manager->role === 'admin' && $manager->tenant_id === $target->tenant_id) {
            return $target->role !== 'super_admin';
        }

        return false;
    }

    /**
     * Check if user can view student
     */
    public function canViewStudent(User $user, Model $student): bool
    {
        // Must be in same tenant
        if ($user->tenant_id !== $student->tenant_id) {
            return false;
        }

        // Admin, teacher, accountant can view all students
        if (in_array($user->role, ['admin', 'teacher', 'accountant'])) {
            return true;
        }

        // Student can view themselves
        if ($user->role === 'student' && $user->id === $student->user_id) {
            return true;
        }

        // Parent can view their children
        if ($user->role === 'parent') {
            return $student->parent_id === $user->id;
        }

        return false;
    }

    /**
     * Check if user can enter marks
     */
    public function canEnterMarks(User $user, Model $exam): bool
    {
        // Must be in same tenant
        if ($user->tenant_id !== $exam->tenant_id) {
            return false;
        }

        // Only teachers and admins can enter marks
        if (!in_array($user->role, ['admin', 'teacher'])) {
            return false;
        }

        // Teacher can only enter marks for their subjects
        if ($user->role === 'teacher') {
            return $exam->subjects()->where('teacher_id', $user->id)->exists();
        }

        return true;
    }

    /**
     * Check if user can manage fees
     */
    public function canManageFees(User $user): bool
    {
        return $user->tenant_id && in_array($user->role, ['admin', 'accountant']);
    }

    /**
     * Check if user can process payments
     */
    public function canProcessPayments(User $user): bool
    {
        return $user->tenant_id && in_array($user->role, ['admin', 'accountant']);
    }

    /**
     * Check if user can view financial reports
     */
    public function canViewFinancialReports(User $user): bool
    {
        return $user->tenant_id && in_array($user->role, ['admin', 'accountant']);
    }

    /**
     * Check if user can view analytics
     */
    public function canViewAnalytics(User $user): bool
    {
        return $user->tenant_id && in_array($user->role, ['admin', 'super_admin']);
    }
}'''
