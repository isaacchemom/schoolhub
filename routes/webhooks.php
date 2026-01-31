'''<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\PaymentWebhookController;

/**
 * Payment Webhook Routes
 * These routes handle incoming payment notifications from M-Pesa and Bank APIs
 * No authentication required as webhooks are verified via signature
 */

Route::group(['prefix' => 'webhooks', 'middleware' => ['api']], function () {
    
    /**
     * M-Pesa Webhooks
     */
    Route::group(['prefix' => 'mpesa'], function () {
        // STK Push Callback - Called after user enters M-Pesa PIN
        Route::post('/stk-callback', [PaymentWebhookController::class, 'handleMpesaStkCallback'])
            ->name('webhook.mpesa.stk-callback');

        // C2B Validation - Called before processing C2B payment
        Route::post('/c2b-validation', [PaymentWebhookController::class, 'handleMpesaC2BValidation'])
            ->name('webhook.mpesa.c2b-validation');

        // C2B Confirmation - Called after successful C2B payment
        Route::post('/c2b-confirmation', [PaymentWebhookController::class, 'handleMpesaC2BConfirmation'])
            ->name('webhook.mpesa.c2b-confirmation');
    });

    /**
     * Bank API Webhooks
     */
    Route::group(['prefix' => 'bank'], function () {
        // Bank Payment Notification - Called when bank transfer is received
        Route::post('/payment-notification', [PaymentWebhookController::class, 'handleBankPaymentNotification'])
            ->name('webhook.bank.payment-notification');
    });

    /**
     * Stripe Webhooks (Optional)
     */
    Route::group(['prefix' => 'stripe'], function () {
        Route::post('/webhook', [PaymentWebhookController::class, 'handleStripeWebhook'])
            ->name('webhook.stripe');
    });

    /**
     * Payment Reconciliation (Protected)
     */
    Route::post('/reconcile-payments', [PaymentWebhookController::class, 'reconcilePendingPayments'])
        ->middleware(['auth:sanctum', 'admin'])
        ->name('webhook.reconcile-payments');
});
'''
