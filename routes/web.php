'''<?php

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\AuthController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Public Routes
Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

// Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

// Protected Routes
Route::middleware('auth')->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Fees Management
    Route::prefix('fees')->name('fees.')->group(function () {
        Route::get('/', [DashboardController::class, 'fees'])->name('index');
        Route::get('/create', [DashboardController::class, 'createFee'])->name('create');
        Route::get('/{fee}', [DashboardController::class, 'editFee'])->name('edit');
        Route::get('/structure', [DashboardController::class, 'feeStructure'])->name('structure');
    });

    // Invoices
    Route::prefix('invoices')->name('invoices.')->group(function () {
        Route::get('/', [DashboardController::class, 'invoices'])->name('index');
        Route::get('/create', [DashboardController::class, 'createInvoice'])->name('create');
        Route::get('/{invoice}', [DashboardController::class, 'viewInvoice'])->name('view');
    });

    // Payments
    Route::prefix('payments')->name('payments.')->group(function () {
        Route::get('/', [DashboardController::class, 'payments'])->name('index');
        Route::get('/create', [DashboardController::class, 'createPayment'])->name('create');
        Route::get('/{payment}', [DashboardController::class, 'viewPayment'])->name('view');
    });

    // Students
    Route::prefix('students')->name('students.')->group(function () {
        Route::get('/', [DashboardController::class, 'students'])->name('index');
        Route::get('/create', [DashboardController::class, 'createStudent'])->name('create');
        Route::get('/{student}', [DashboardController::class, 'viewStudent'])->name('view');
        Route::get('/{student}/edit', [DashboardController::class, 'editStudent'])->name('edit');
    });

    // Exams
    Route::prefix('exams')->name('exams.')->group(function () {
        Route::get('/', [DashboardController::class, 'exams'])->name('index');
        Route::get('/create', [DashboardController::class, 'createExam'])->name('create');
        Route::get('/{exam}', [DashboardController::class, 'viewExam'])->name('view');
        Route::get('/{exam}/marks', [DashboardController::class, 'examMarks'])->name('marks');
    });

    // Marks
    Route::prefix('marks')->name('marks.')->group(function () {
        Route::get('/', [DashboardController::class, 'marks'])->name('index');
        Route::get('/upload', [DashboardController::class, 'uploadMarks'])->name('upload');
        Route::get('/{student}', [DashboardController::class, 'studentMarks'])->name('student');
    });

    // Report Cards
    Route::prefix('report-cards')->name('reportCards.')->group(function () {
        Route::get('/', [DashboardController::class, 'reportCards'])->name('index');
        Route::get('/generate', [DashboardController::class, 'generateReportCards'])->name('generate');
        Route::get('/{reportCard}', [DashboardController::class, 'viewReportCard'])->name('view');
    });

    // Ledger
    Route::prefix('ledger')->name('ledger.')->group(function () {
        Route::get('/', [DashboardController::class, 'ledger'])->name('index');
        Route::get('/student/{student}', [DashboardController::class, 'studentLedger'])->name('student');
    });

    // Reports
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [DashboardController::class, 'reports'])->name('index');
        Route::get('/fees-collection', [DashboardController::class, 'feesCollectionReport'])->name('feesCollection');
        Route::get('/outstanding-fees', [DashboardController::class, 'outstandingFeesReport'])->name('outstandingFees');
        Route::get('/payment-summary', [DashboardController::class, 'paymentSummaryReport'])->name('paymentSummary');
        Route::get('/student-performance', [DashboardController::class, 'studentPerformanceReport'])->name('studentPerformance');
        Route::get('/exam-analysis', [DashboardController::class, 'examAnalysisReport'])->name('examAnalysis');
    });

    // Settings
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/', [DashboardController::class, 'settings'])->name('index');
        Route::get('/profile', [DashboardController::class, 'profileSettings'])->name('profile');
        Route::get('/school', [DashboardController::class, 'schoolSettings'])->name('school');
        Route::get('/payment-methods', [DashboardController::class, 'paymentMethodSettings'])->name('paymentMethods');
        Route::get('/notifications', [DashboardController::class, 'notificationSettings'])->name('notifications');
    });

    // Logout
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

// Catch-all for Inertia
Route::fallback(function () {
    return Inertia::render('404');
});
'''
