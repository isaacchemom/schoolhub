'''<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\Fees\FeeService;
use App\Services\Exams\ExamService;
use App\Services\Payments\DuplicateDetectionService;
use App\Services\Security\TenantIsolationService;
use App\Services\Subscription\SubscriptionService;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(FeeService::class, function ($app) {
            return new FeeService();
        });

        $this->app->singleton(ExamService::class, function ($app) {
            return new ExamService();
        });

        $this->app->singleton(DuplicateDetectionService::class, function ($app) {
            return new DuplicateDetectionService();
        });

        $this->app->singleton(TenantIsolationService::class, function ($app) {
            return new TenantIsolationService();
        });

        $this->app->singleton(SubscriptionService::class, function ($app) {
            return new SubscriptionService();
        });
    }

    public function boot(): void
    {
        //
    }
}
'''
