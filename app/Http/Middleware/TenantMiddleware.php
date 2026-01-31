'''<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

class TenantMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        // Resolve tenant from request
        $tenant = $this->resolveTenant($request);

        if (!$tenant) {
            return response()->json(['error' => 'Invalid tenant'], 400);
        }

        // Check if tenant is active
        if ($tenant->status !== 'active' && $tenant->status !== 'trial') {
            return response()->json(['error' => 'Tenant is not active'], 403);
        }

        // Set tenant context
        app()->instance('tenant', $tenant);
        $request->merge(['tenant' => $tenant]);

        // Add tenant_id to all queries automatically via global scope
        $this->applyTenantScope($tenant);

        return $next($request);
    }

    /**
     * Resolve tenant from request
     */
    private function resolveTenant(Request $request): ?Tenant
    {
        // Try subdomain first
        $host = $request->getHost();
        if (strpos($host, '.') !== false) {
            $parts = explode('.', $host);
            $subdomain = $parts[0];

            if (!in_array($subdomain, ['www', 'api', 'admin', 'localhost'])) {
                $tenant = Tenant::where('slug', $subdomain)->first();
                if ($tenant) {
                    return $tenant;
                }
            }
        }

        // Try custom domain
        $tenant = Tenant::where('domain', $host)->first();
        if ($tenant) {
            return $tenant;
        }

        // Try path-based (for development/testing)
        if ($request->has('tenant')) {
            return Tenant::where('slug', $request->get('tenant'))->first();
        }

        // Try from authenticated user
        if (auth()->check()) {
            return auth()->user()->tenant;
        }

        return null;
    }

    /**
     * Apply tenant scope to all models
     */
    private function applyTenantScope(Tenant $tenant): void
    {
        // List of models that need tenant scoping
        $models = [
            'App\Models\Student',
            'App\Models\FeeStructure',
            'App\Models\Invoice',
            'App\Models\Payment',
            'App\Models\Subject',
            'App\Models\Exam',
            'App\Models\Mark',
            'App\Models\ReportCard',
            'App\Models\User',
        ];

        foreach ($models as $model) {
            if (class_exists($model)) {
                $model::addGlobalScope('tenant', function ($query) use ($tenant) {
                    $query->where('tenant_id', $tenant->id);
                });
            }
        }
    }
}'''
