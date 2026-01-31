'''<?php

namespace App\Services\Subscription;

use App\Models\{Tenant, Subscription, SubscriptionPlan, PlatformInvoice};
use Stripe\StripeClient;
use Exception;

class SubscriptionService
{
    protected StripeClient $stripe;

    public function __construct()
    {
        $this->stripe = new StripeClient(config('services.stripe.secret'));
    }

    /**
     * Create a new subscription for a tenant
     */
    public function createSubscription(
        Tenant $tenant,
        SubscriptionPlan $plan,
        string $paymentMethodId,
        string $billingCycle = 'monthly'
    ): Subscription {
        // Create Stripe customer if not exists
        if (!$tenant->stripe_customer_id) {
            $customer = $this->stripe->customers->create([
                'email' => $tenant->users()->where('role', 'admin')->first()?->email,
                'name' => $tenant->name,
                'metadata' => [
                    'tenant_id' => $tenant->id,
                ],
            ]);

            $tenant->update(['stripe_customer_id' => $customer->id]);
        }

        // Get Stripe price ID
        $priceId = $billingCycle === 'yearly' 
            ? $plan->stripe_price_id_yearly 
            : $plan->stripe_price_id_monthly;

        if (!$priceId) {
            throw new Exception("Stripe price not configured for plan: {$plan->name}");
        }

        // Create Stripe subscription
        $stripeSubscription = $this->stripe->subscriptions->create([
            'customer' => $tenant->stripe_customer_id,
            'items' => [
                [
                    'price' => $priceId,
                ],
            ],
            'default_payment_method' => $paymentMethodId,
            'payment_behavior' => 'default_incomplete',
            'payment_settings' => [
                'save_default_payment_method' => 'on_subscription',
            ],
            'metadata' => [
                'tenant_id' => $tenant->id,
            ],
        ]);

        // Create local subscription record
        $subscription = Subscription::create([
            'tenant_id' => $tenant->id,
            'subscription_plan_id' => $plan->id,
            'stripe_subscription_id' => $stripeSubscription->id,
            'status' => $stripeSubscription->status,
            'billing_cycle' => $billingCycle,
            'current_period_start' => now()->timestamp($stripeSubscription->current_period_start),
            'current_period_end' => now()->timestamp($stripeSubscription->current_period_end),
        ]);

        // Update tenant
        $tenant->update([
            'subscription_plan_id' => $plan->id,
            'stripe_subscription_id' => $stripeSubscription->id,
            'subscription_status' => $stripeSubscription->status,
            'subscription_ends_at' => now()->timestamp($stripeSubscription->current_period_end),
        ]);

        return $subscription;
    }

    /**
     * Upgrade subscription to a new plan
     */
    public function upgradePlan(Tenant $tenant, SubscriptionPlan $newPlan): Subscription
    {
        $subscription = $tenant->subscription;

        if (!$subscription || !$subscription->stripe_subscription_id) {
            throw new Exception('No active subscription found');
        }

        // Get new price ID
        $priceId = $subscription->billing_cycle === 'yearly'
            ? $newPlan->stripe_price_id_yearly
            : $newPlan->stripe_price_id_monthly;

        // Update Stripe subscription
        $this->stripe->subscriptions->update(
            $subscription->stripe_subscription_id,
            [
                'items' => [
                    [
                        'id' => $subscription->stripe_subscription_id,
                        'price' => $priceId,
                    ],
                ],
                'proration_behavior' => 'create_prorations',
            ]
        );

        // Update local subscription
        $subscription->update([
            'subscription_plan_id' => $newPlan->id,
        ]);

        // Update tenant
        $tenant->update([
            'subscription_plan_id' => $newPlan->id,
        ]);

        return $subscription;
    }

    /**
     * Downgrade subscription to a new plan
     */
    public function downgradePlan(Tenant $tenant, SubscriptionPlan $newPlan): Subscription
    {
        // Same as upgrade, Stripe handles prorations
        return $this->upgradePlan($tenant, $newPlan);
    }

    /**
     * Cancel subscription
     */
    public function cancelSubscription(Tenant $tenant, bool $immediately = false): Subscription
    {
        $subscription = $tenant->subscription;

        if (!$subscription || !$subscription->stripe_subscription_id) {
            throw new Exception('No active subscription found');
        }

        if ($immediately) {
            // Cancel immediately
            $this->stripe->subscriptions->cancel($subscription->stripe_subscription_id);
            
            $subscription->update([
                'status' => 'canceled',
                'canceled_at' => now(),
            ]);

            $tenant->update([
                'subscription_status' => 'canceled',
                'canceled_at' => now(),
            ]);
        } else {
            // Cancel at period end
            $this->stripe->subscriptions->update(
                $subscription->stripe_subscription_id,
                ['cancel_at_period_end' => true]
            );

            $subscription->update([
                'cancel_at_period_end' => true,
            ]);
        }

        return $subscription;
    }

    /**
     * Resume canceled subscription
     */
    public function resumeSubscription(Tenant $tenant): Subscription
    {
        $subscription = $tenant->subscription;

        if (!$subscription || !$subscription->stripe_subscription_id) {
            throw new Exception('No subscription found');
        }

        // Update Stripe subscription
        $this->stripe->subscriptions->update(
            $subscription->stripe_subscription_id,
            ['cancel_at_period_end' => false]
        );

        // Update local subscription
        $subscription->update([
            'status' => 'active',
            'cancel_at_period_end' => false,
            'canceled_at' => null,
        ]);

        $tenant->update([
            'subscription_status' => 'active',
        ]);

        return $subscription;
    }

    /**
     * Handle Stripe webhook: customer.subscription.created
     */
    public function handleSubscriptionCreated(array $data): void
    {
        $stripeSubscription = $data['object'];
        
        $subscription = Subscription::where('stripe_subscription_id', $stripeSubscription['id'])->first();
        
        if ($subscription) {
            $subscription->update([
                'status' => $stripeSubscription['status'],
                'current_period_start' => now()->timestamp($stripeSubscription['current_period_start']),
                'current_period_end' => now()->timestamp($stripeSubscription['current_period_end']),
            ]);
        }
    }

    /**
     * Handle Stripe webhook: customer.subscription.updated
     */
    public function handleSubscriptionUpdated(array $data): void
    {
        $stripeSubscription = $data['object'];
        
        $subscription = Subscription::where('stripe_subscription_id', $stripeSubscription['id'])->first();
        
        if ($subscription) {
            $subscription->update([
                'status' => $stripeSubscription['status'],
                'current_period_start' => now()->timestamp($stripeSubscription['current_period_start']),
                'current_period_end' => now()->timestamp($stripeSubscription['current_period_end']),
            ]);

            $subscription->tenant->update([
                'subscription_status' => $stripeSubscription['status'],
            ]);
        }
    }

    /**
     * Handle Stripe webhook: customer.subscription.deleted
     */
    public function handleSubscriptionDeleted(array $data): void
    {
        $stripeSubscription = $data['object'];
        
        $subscription = Subscription::where('stripe_subscription_id', $stripeSubscription['id'])->first();
        
        if ($subscription) {
            $subscription->update([
                'status' => 'canceled',
                'canceled_at' => now(),
            ]);

            $subscription->tenant->update([
                'subscription_status' => 'canceled',
                'canceled_at' => now(),
            ]);
        }
    }

    /**
     * Handle Stripe webhook: invoice.payment_succeeded
     */
    public function handleInvoicePaymentSucceeded(array $data): void
    {
        $stripeInvoice = $data['object'];
        
        $invoice = PlatformInvoice::where('stripe_invoice_id', $stripeInvoice['id'])->first();
        
        if ($invoice) {
            $invoice->update([
                'status' => 'paid',
                'paid_date' => now(),
            ]);

            // Update subscription status
            if ($stripeInvoice['subscription']) {
                $subscription = Subscription::where('stripe_subscription_id', $stripeInvoice['subscription'])->first();
                if ($subscription) {
                    $subscription->update(['status' => 'active']);
                }
            }
        }
    }

    /**
     * Handle Stripe webhook: invoice.payment_failed
     */
    public function handleInvoicePaymentFailed(array $data): void
    {
        $stripeInvoice = $data['object'];
        
        $invoice = PlatformInvoice::where('stripe_invoice_id', $stripeInvoice['id'])->first();
        
        if ($invoice) {
            $invoice->update(['status' => 'open']);

            // Update subscription status
            if ($stripeInvoice['subscription']) {
                $subscription = Subscription::where('stripe_subscription_id', $stripeInvoice['subscription'])->first();
                if ($subscription) {
                    $subscription->update(['status' => 'past_due']);
                }
            }
        }
    }
}'''
