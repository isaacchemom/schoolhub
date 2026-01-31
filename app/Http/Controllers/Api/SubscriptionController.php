'''<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\{Tenant, Subscription, SubscriptionPlan};
use App\Services\Subscription\SubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SubscriptionController extends Controller
{
    protected SubscriptionService $subscriptionService;

    public function __construct(SubscriptionService $subscriptionService)
    {
        $this->subscriptionService = $subscriptionService;
        $this->middleware('auth:sanctum');
    }

    /**
     * Get available subscription plans
     */
    public function getPlans()
    {
        $plans = SubscriptionPlan::where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'data' => $plans,
        ]);
    }

    /**
     * Get current tenant subscription
     */
    public function getCurrentSubscription()
    {
        $tenant = auth()->user()->tenant;
        $subscription = $tenant->subscription;

        if (!$subscription) {
            return response()->json([
                'error' => 'No active subscription',
            ], 404);
        }

        return response()->json([
            'data' => $subscription->load('plan'),
        ]);
    }

    /**
     * Create a new subscription
     */
    public function createSubscription(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'plan_id' => 'required|exists:subscription_plans,id',
            'payment_method_id' => 'required|string',
            'billing_cycle' => 'required|in:monthly,yearly',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $tenant = auth()->user()->tenant;
            $plan = SubscriptionPlan::find($request->plan_id);

            $subscription = $this->subscriptionService->createSubscription(
                $tenant,
                $plan,
                $request->payment_method_id,
                $request->billing_cycle
            );

            return response()->json([
                'data' => $subscription->load('plan'),
                'message' => 'Subscription created successfully',
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Upgrade subscription plan
     */
    public function upgradePlan(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'plan_id' => 'required|exists:subscription_plans,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $tenant = auth()->user()->tenant;
            $plan = SubscriptionPlan::find($request->plan_id);

            $subscription = $this->subscriptionService->upgradePlan($tenant, $plan);

            return response()->json([
                'data' => $subscription->load('plan'),
                'message' => 'Plan upgraded successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Downgrade subscription plan
     */
    public function downgradePlan(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'plan_id' => 'required|exists:subscription_plans,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $tenant = auth()->user()->tenant;
            $plan = SubscriptionPlan::find($request->plan_id);

            $subscription = $this->subscriptionService->downgradePlan($tenant, $plan);

            return response()->json([
                'data' => $subscription->load('plan'),
                'message' => 'Plan downgraded successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Cancel subscription
     */
    public function cancelSubscription(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'immediately' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $tenant = auth()->user()->tenant;
            $immediately = $request->get('immediately', false);

            $subscription = $this->subscriptionService->cancelSubscription($tenant, $immediately);

            return response()->json([
                'data' => $subscription,
                'message' => 'Subscription canceled successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Resume canceled subscription
     */
    public function resumeSubscription()
    {
        try {
            $tenant = auth()->user()->tenant;
            $subscription = $this->subscriptionService->resumeSubscription($tenant);

            return response()->json([
                'data' => $subscription,
                'message' => 'Subscription resumed successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Get subscription usage
     */
    public function getUsage()
    {
        $tenant = auth()->user()->tenant;
        $usage = $tenant->getUsageStats();

        return response()->json([
            'data' => $usage,
        ]);
    }

    /**
     * Get subscription invoices
     */
    public function getInvoices()
    {
        $tenant = auth()->user()->tenant;
        $invoices = $tenant->platformInvoices()
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return response()->json([
            'data' => $invoices,
        ]);
    }
}'''
