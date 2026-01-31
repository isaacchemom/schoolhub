'''<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\FeeController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ExamController;
use App\Http\Controllers\Api\MarkController;
use App\Http\Controllers\Api\ReportCardController;
use App\Http\Controllers\Api\WebhookController;
use App\Http\Controllers\Api\DashboardController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public Routes
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/auth/reset-password', [AuthController::class, 'resetPassword']);

// Subscription Plans (Public)
Route::get('/subscriptions/plans', [SubscriptionController::class, 'getPlans']);

// Webhooks (No Auth Required)
Route::post('/webhooks/stripe', [WebhookController::class, 'handleStripe']);
Route::post('/webhooks/mpesa', [WebhookController::class, 'handleMpesa']);
Route::post('/webhooks/bank', [WebhookController::class, 'handleBank']);

// Protected Routes
Route::middleware('auth:sanctum')->group(function () {
    
    // Auth Routes
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/refresh', [AuthController::class, 'refresh']);
    Route::put('/auth/profile', [AuthController::class, 'updateProfile']);
    Route::post('/auth/change-password', [AuthController::class, 'changePassword']);

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/dashboard/stats', [DashboardController::class, 'getStats']);
    Route::get('/dashboard/charts', [DashboardController::class, 'getCharts']);

    // Subscription Routes
    Route::prefix('subscriptions')->group(function () {
        Route::get('/', [SubscriptionController::class, 'index']);
        Route::get('/current', [SubscriptionController::class, 'current']);
        Route::post('/', [SubscriptionController::class, 'create']);
        Route::put('/{subscription}', [SubscriptionController::class, 'update']);
        Route::post('/{subscription}/upgrade', [SubscriptionController::class, 'upgrade']);
        Route::post('/{subscription}/downgrade', [SubscriptionController::class, 'downgrade']);
        Route::post('/{subscription}/cancel', [SubscriptionController::class, 'cancel']);
        Route::get('/{subscription}/invoices', [SubscriptionController::class, 'getInvoices']);
        Route::post('/{subscription}/retry-payment', [SubscriptionController::class, 'retryPayment']);
    });

    // Student Routes
    Route::prefix('students')->group(function () {
        Route::get('/', [StudentController::class, 'index']);
        Route::post('/', [StudentController::class, 'store']);
        Route::get('/{student}', [StudentController::class, 'show']);
        Route::put('/{student}', [StudentController::class, 'update']);
        Route::delete('/{student}', [StudentController::class, 'destroy']);
        Route::get('/{student}/fees', [StudentController::class, 'getFees']);
        Route::get('/{student}/payments', [StudentController::class, 'getPayments']);
        Route::get('/{student}/balance', [StudentController::class, 'getBalance']);
        Route::get('/{student}/marks', [StudentController::class, 'getMarks']);
        Route::get('/{student}/report-cards', [StudentController::class, 'getReportCards']);
        Route::post('/{student}/bulk-import', [StudentController::class, 'bulkImport']);
        Route::get('/{student}/export', [StudentController::class, 'export']);
    });

    // Fee Routes
    Route::prefix('fees')->group(function () {
        Route::get('/', [FeeController::class, 'index']);
        Route::post('/', [FeeController::class, 'store']);
        Route::get('/{fee}', [FeeController::class, 'show']);
        Route::put('/{fee}', [FeeController::class, 'update']);
        Route::delete('/{fee}', [FeeController::class, 'destroy']);
        Route::post('/{fee}/duplicate', [FeeController::class, 'duplicate']);
        Route::get('/structure/list', [FeeController::class, 'getStructures']);
        Route::post('/structure/create', [FeeController::class, 'createStructure']);
        Route::put('/structure/{structure}', [FeeController::class, 'updateStructure']);
        Route::delete('/structure/{structure}', [FeeController::class, 'deleteStructure']);
    });

    // Invoice Routes
    Route::prefix('invoices')->group(function () {
        Route::get('/', [InvoiceController::class, 'index']);
        Route::post('/', [InvoiceController::class, 'store']);
        Route::get('/{invoice}', [InvoiceController::class, 'show']);
        Route::put('/{invoice}', [InvoiceController::class, 'update']);
        Route::delete('/{invoice}', [InvoiceController::class, 'destroy']);
        Route::post('/{invoice}/send', [InvoiceController::class, 'send']);
        Route::post('/{invoice}/remind', [InvoiceController::class, 'remind']);
        Route::post('/{invoice}/mark-paid', [InvoiceController::class, 'markPaid']);
        Route::post('/{invoice}/cancel', [InvoiceController::class, 'cancel']);
        Route::get('/{invoice}/pdf', [InvoiceController::class, 'downloadPdf']);
        Route::post('/bulk/create', [InvoiceController::class, 'bulkCreate']);
        Route::post('/bulk/send', [InvoiceController::class, 'bulkSend']);
    });

    // Payment Routes
    Route::prefix('payments')->group(function () {
        Route::get('/', [PaymentController::class, 'index']);
        Route::post('/', [PaymentController::class, 'store']);
        Route::get('/{payment}', [PaymentController::class, 'show']);
        Route::put('/{payment}', [PaymentController::class, 'update']);
        Route::delete('/{payment}', [PaymentController::class, 'destroy']);
        Route::post('/{payment}/verify', [PaymentController::class, 'verify']);
        Route::post('/{payment}/refund', [PaymentController::class, 'refund']);
        Route::get('/method/list', [PaymentController::class, 'getPaymentMethods']);
        Route::post('/method/add', [PaymentController::class, 'addPaymentMethod']);
        Route::delete('/method/{method}', [PaymentController::class, 'deletePaymentMethod']);
        Route::get('/reconciliation/pending', [PaymentController::class, 'getPendingReconciliation']);
        Route::post('/reconciliation/process', [PaymentController::class, 'processReconciliation']);
        Route::get('/report/daily', [PaymentController::class, 'getDailyReport']);
        Route::get('/report/monthly', [PaymentController::class, 'getMonthlyReport']);
    });

    // Exam Routes
    Route::prefix('exams')->group(function () {
        Route::get('/', [ExamController::class, 'index']);
        Route::post('/', [ExamController::class, 'store']);
        Route::get('/{exam}', [ExamController::class, 'show']);
        Route::put('/{exam}', [ExamController::class, 'update']);
        Route::delete('/{exam}', [ExamController::class, 'destroy']);
        Route::get('/{exam}/students', [ExamController::class, 'getStudents']);
        Route::post('/{exam}/publish', [ExamController::class, 'publish']);
        Route::post('/{exam}/close', [ExamController::class, 'close']);
    });

    // Mark Routes
    Route::prefix('marks')->group(function () {
        Route::get('/', [MarkController::class, 'index']);
        Route::post('/', [MarkController::class, 'store']);
        Route::get('/{mark}', [MarkController::class, 'show']);
        Route::put('/{mark}', [MarkController::class, 'update']);
        Route::delete('/{mark}', [MarkController::class, 'destroy']);
        Route::post('/bulk/upload', [MarkController::class, 'bulkUpload']);
        Route::get('/student/{student}', [MarkController::class, 'getStudentMarks']);
        Route::get('/exam/{exam}', [MarkController::class, 'getExamMarks']);
        Route::post('/calculate/grades', [MarkController::class, 'calculateGrades']);
        Route::post('/calculate/rankings', [MarkController::class, 'calculateRankings']);
    });

    // Report Card Routes
    Route::prefix('report-cards')->group(function () {
        Route::get('/', [ReportCardController::class, 'index']);
        Route::post('/', [ReportCardController::class, 'store']);
        Route::get('/{reportCard}', [ReportCardController::class, 'show']);
        Route::put('/{reportCard}', [ReportCardController::class, 'update']);
        Route::delete('/{reportCard}', [ReportCardController::class, 'destroy']);
        Route::get('/{reportCard}/pdf', [ReportCardController::class, 'downloadPdf']);
        Route::post('/{reportCard}/send', [ReportCardController::class, 'send']);
        Route::post('/generate/bulk', [ReportCardController::class, 'generateBulk']);
        Route::get('/student/{student}', [ReportCardController::class, 'getStudentReportCards']);
        Route::get('/term/{term}', [ReportCardController::class, 'getTermReportCards']);
    });

    // Ledger Routes
    Route::prefix('ledgers')->group(function () {
        Route::get('/', [PaymentController::class, 'getLedger']);
        Route::get('/student/{student}', [PaymentController::class, 'getStudentLedger']);
        Route::get('/report/trial-balance', [PaymentController::class, 'getTrialBalance']);
        Route::get('/report/income-statement', [PaymentController::class, 'getIncomeStatement']);
        Route::get('/report/balance-sheet', [PaymentController::class, 'getBalanceSheet']);
    });

    // Analytics Routes
    Route::prefix('analytics')->group(function () {
        Route::get('/fees/collection-rate', [DashboardController::class, 'getFeeCollectionRate']);
        Route::get('/fees/outstanding', [DashboardController::class, 'getOutstandingFees']);
        Route::get('/payments/by-method', [DashboardController::class, 'getPaymentsByMethod']);
        Route::get('/students/performance', [DashboardController::class, 'getStudentPerformance']);
        Route::get('/exams/statistics', [DashboardController::class, 'getExamStatistics']);
    });

    // Settings Routes
    Route::prefix('settings')->group(function () {
        Route::get('/', [DashboardController::class, 'getSettings']);
        Route::put('/', [DashboardController::class, 'updateSettings']);
        Route::get('/payment-methods', [DashboardController::class, 'getPaymentMethodSettings']);
        Route::put('/payment-methods', [DashboardController::class, 'updatePaymentMethodSettings']);
    });
});

// Fallback for undefined routes
Route::fallback(function () {
    return response()->json([
        'message' => 'Route not found',
        'status' => 404
    ], 404);
});
'''
