'''<?php

namespace App\Services\Security;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Exception;

class TenantIsolationService
{
    /**
     * Verify that a user belongs to a tenant
     */
    public function verifyUserBelongsToTenant(User $user, Tenant $tenant): bool
    {
        return $user->tenant_id === $tenant->id;
    }

    /**
     * Verify that a model belongs to a tenant
     */
    public function verifyModelBelongsToTenant(Model $model, Tenant $tenant): bool
    {
        if (!$model->hasAttribute('tenant_id')) {
            throw new Exception("Model " . get_class($model) . " does not have tenant_id attribute");
        }

        return $model->tenant_id === $tenant->id;
    }

    /**
     * Verify that a user can access a model
     */
    public function verifyUserCanAccessModel(User $user, Model $model): bool
    {
        // User must belong to the same tenant as the model
        return $this->verifyUserBelongsToTenant($user, $model->tenant) &&
               $this->verifyModelBelongsToTenant($model, $user->tenant);
    }

    /**
     * Verify cross-tenant access attempt (for logging/auditing)
     */
    public function logCrossTenantAccessAttempt(User $user, Model $model, string $action = 'access'): void
    {
        \Log::warning('Cross-tenant access attempt', [
            'user_id' => $user->id,
            'user_tenant_id' => $user->tenant_id,
            'model_type' => get_class($model),
            'model_id' => $model->id,
            'model_tenant_id' => $model->tenant_id,
            'action' => $action,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    /**
     * Enforce tenant isolation on a query
     */
    public function enforceTenantScope($query, Tenant $tenant)
    {
        return $query->where('tenant_id', $tenant->id);
    }

    /**
     * Verify that all items in a collection belong to a tenant
     */
    public function verifyCollectionBelongsToTenant($collection, Tenant $tenant): bool
    {
        foreach ($collection as $item) {
            if (!$this->verifyModelBelongsToTenant($item, $tenant)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get tenant from authenticated user
     */
    public function getCurrentTenant(): ?Tenant
    {
        if (!auth()->check()) {
            return null;
        }

        return auth()->user()->tenant;
    }

    /**
     * Verify that current user can perform action on model
     */
    public function authorizeModelAccess(Model $model, string $action = 'view'): bool
    {
        $user = auth()->user();
        $tenant = $this->getCurrentTenant();

        if (!$user || !$tenant) {
            return false;
        }

        // Check tenant isolation
        if (!$this->verifyUserCanAccessModel($user, $model)) {
            $this->logCrossTenantAccessAttempt($user, $model, $action);
            return false;
        }

        // Check role-based permissions
        return $this->checkPermission($user, $action);
    }

    /**
     * Check if user has permission for action
     */
    private function checkPermission(User $user, string $action): bool
    {
        $permissions = $user->permissions ?? [];

        // Super admin has all permissions
        if ($user->role === 'super_admin') {
            return true;
        }

        // Check specific permission
        return in_array($action, $permissions);
    }

    /**
     * Ensure all related models belong to same tenant
     */
    public function verifyRelatedModels(array $models, Tenant $tenant): bool
    {
        foreach ($models as $model) {
            if (!$this->verifyModelBelongsToTenant($model, $tenant)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Create a model with automatic tenant assignment
     */
    public function createWithTenant(string $modelClass, array $data, Tenant $tenant): Model
    {
        $data['tenant_id'] = $tenant->id;
        return $modelClass::create($data);
    }

    /**
     * Update a model with tenant verification
     */
    public function updateWithTenant(Model $model, array $data, Tenant $tenant): Model
    {
        if (!$this->verifyModelBelongsToTenant($model, $tenant)) {
            throw new Exception("Model does not belong to tenant");
        }

        $model->update($data);
        return $model;
    }

    /**
     * Delete a model with tenant verification
     */
    public function deleteWithTenant(Model $model, Tenant $tenant): bool
    {
        if (!$this->verifyModelBelongsToTenant($model, $tenant)) {
            throw new Exception("Model does not belong to tenant");
        }

        return $model->delete();
    }
}'''
