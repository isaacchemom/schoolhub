'''<?php

/**
 * SAAS PLATFORM - DATABASE MIGRATIONS
 * 
 * Multi-tenant database schema for the School ERP SaaS platform
 * Copy each migration to: database/migrations/YYYY_MM_DD_HHMMSS_migration_name.php
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// ============================================================================
// 1. Create Tenants Table
// ============================================================================
class CreateTenantsTable extends Migration
{
    public function up()
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique(); // subdomain
            $table->string('domain')->nullable()->unique(); // custom domain
            $table->enum('status', ['trial', 'active', 'suspended', 'canceled'])->default('trial');
            $table->unsignedBigInteger('subscription_plan_id')->nullable();
            $table->string('stripe_customer_id')->nullable()->unique();
            $table->string('stripe_subscription_id')->nullable()->unique();
            $table->enum('subscription_status', ['active', 'past_due', 'canceled', 'incomplete'])->nullable();
            $table->dateTime('subscription_ends_at')->nullable();
            $table->dateTime('trial_ends_at')->nullable();
            $table->string('logo_url')->nullable();
            $table->json('color_scheme')->nullable();
            $table->json('settings')->nullable();
            $table->dateTime('activated_at')->nullable();
            $table->dateTime('canceled_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('slug');
            $table->index('status');
            $table->index('subscription_status');
        });
    }

    public function down()
    {
        Schema::dropIfExists('tenants');
    }
}

// ============================================================================
// 2. Create Subscription Plans Table
// ============================================================================
class CreateSubscriptionPlansTable extends Migration
{
    public function up()
    {
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique(); // Starter, Professional, Enterprise
            $table->string('slug')->unique();
            $table->decimal('price_monthly', 10, 2);
            $table->decimal('price_yearly', 10, 2)->nullable();
            $table->string('stripe_price_id_monthly')->nullable();
            $table->string('stripe_price_id_yearly')->nullable();
            $table->integer('max_students')->default(500);
            $table->integer('max_teachers')->default(20);
            $table->integer('max_classes')->default(10);
            $table->integer('max_users')->default(50);
            $table->json('features')->nullable(); // Features included in plan
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            
            $table->index('is_active');
        });
    }

    public function down()
    {
        Schema::dropIfExists('subscription_plans');
    }
}

// ============================================================================
// 3. Create Subscriptions Table
// ============================================================================
class CreateSubscriptionsTable extends Migration
{
    public function up()
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('subscription_plan_id');
            $table->string('stripe_subscription_id')->nullable()->unique();
            $table->enum('status', ['active', 'past_due', 'canceled', 'incomplete'])->default('active');
            $table->enum('billing_cycle', ['monthly', 'yearly'])->default('monthly');
            $table->dateTime('current_period_start')->nullable();
            $table->dateTime('current_period_end')->nullable();
            $table->dateTime('canceled_at')->nullable();
            $table->dateTime('cancel_at_period_end')->nullable();
            $table->dateTime('trial_ends_at')->nullable();
            $table->timestamps();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->foreign('subscription_plan_id')->references('id')->on('subscription_plans');
            $table->index(['tenant_id', 'status']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('subscriptions');
    }
}

// ============================================================================
// 4. Create Invoices Table (Platform Invoices)
// ============================================================================
class CreatePlatformInvoicesTable extends Migration
{
    public function up()
    {
        Schema::create('platform_invoices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('subscription_id')->nullable();
            $table->string('invoice_number')->unique();
            $table->string('stripe_invoice_id')->nullable()->unique();
            $table->decimal('amount', 12, 2);
            $table->string('currency')->default('USD');
            $table->enum('status', ['draft', 'open', 'paid', 'void', 'uncollectible'])->default('open');
            $table->dateTime('issued_date');
            $table->dateTime('due_date')->nullable();
            $table->dateTime('paid_date')->nullable();
            $table->text('description')->nullable();
            $table->json('line_items')->nullable();
            $table->timestamps();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->foreign('subscription_id')->references('id')->on('subscriptions')->onDelete('set null');
            $table->index(['tenant_id', 'status']);
            $table->index('issued_date');
        });
    }

    public function down()
    {
        Schema::dropIfExists('platform_invoices');
    }
}

// ============================================================================
// 5. Create Users Table (Updated for Multi-Tenant)
// ============================================================================
class CreateUsersTable extends Migration
{
    public function up()
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->enum('role', ['super_admin', 'admin', 'teacher', 'accountant', 'student', 'parent'])->default('admin');
            $table->json('permissions')->nullable();
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->index(['tenant_id', 'email']);
            $table->index('role');
        });
    }

    public function down()
    {
        Schema::dropIfExists('users');
    }
}

// ============================================================================
// 6. Create Students Table (Multi-Tenant)
// ============================================================================
class CreateStudentsTable extends Migration
{
    public function up()
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('admission_number');
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->unsignedBigInteger('class_id')->nullable();
            $table->date('admission_date');
            $table->date('graduation_date')->nullable();
            $table->enum('status', ['active', 'inactive', 'graduated', 'suspended'])->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->unique(['tenant_id', 'admission_number']);
            $table->index(['tenant_id', 'status']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('students');
    }
}

// ============================================================================
// 7. Create Fee Structures Table (Multi-Tenant)
// ============================================================================
class CreateFeeStructuresTable extends Migration
{
    public function up()
    {
        Schema::create('fee_structures', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('fee_category_id');
            $table->decimal('amount', 12, 2);
            $table->enum('frequency', ['one-time', 'monthly', 'termly', 'yearly'])->default('termly');
            $table->unsignedBigInteger('academic_year_id')->nullable();
            $table->unsignedBigInteger('term_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->index(['tenant_id', 'is_active']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('fee_structures');
    }
}

// ============================================================================
// 8. Create Invoices Table (Student Invoices - Multi-Tenant)
// ============================================================================
class CreateStudentInvoicesTable extends Migration
{
    public function up()
    {
        Schema::create('student_invoices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('invoice_number');
            $table->unsignedBigInteger('student_id');
            $table->decimal('amount', 12, 2);
            $table->date('due_date');
            $table->date('issued_date');
            $table->enum('status', ['draft', 'sent', 'partial', 'paid', 'overdue', 'cancelled'])->default('draft');
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
            $table->unique(['tenant_id', 'invoice_number']);
            $table->index(['tenant_id', 'status']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('student_invoices');
    }
}

// ============================================================================
// 9. Create Payments Table (Multi-Tenant)
// ============================================================================
class CreatePaymentsTable extends Migration
{
    public function up()
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('payment_reference')->unique();
            $table->string('idempotency_key')->unique();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('invoice_id')->nullable();
            $table->decimal('amount', 12, 2);
            $table->enum('payment_method', ['m-pesa', 'bank_transfer', 'cash', 'check', 'online'])->default('m-pesa');
            $table->dateTime('payment_date');
            $table->enum('status', ['pending', 'confirmed', 'failed', 'reconciled', 'reversed'])->default('pending');
            $table->string('gateway_transaction_id')->nullable();
            $table->json('gateway_response')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
            $table->foreign('invoice_id')->references('id')->on('student_invoices')->onDelete('set null');
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'payment_date']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('payments');
    }
}

// ============================================================================
// 10. Create Subjects Table (Multi-Tenant)
// ============================================================================
class CreateSubjectsTable extends Migration
{
    public function up()
    {
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('teacher_id')->nullable();
            $table->unsignedBigInteger('academic_year_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->foreign('teacher_id')->references('id')->on('users')->onDelete('set null');
            $table->unique(['tenant_id', 'code']);
            $table->index(['tenant_id', 'is_active']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('subjects');
    }
}

// ============================================================================
// 11. Create Exams Table (Multi-Tenant)
// ============================================================================
class CreateExamsTable extends Migration
{
    public function up()
    {
        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('code')->unique();
            $table->string('name');
            $table->unsignedBigInteger('exam_type_id');
            $table->unsignedBigInteger('academic_year_id')->nullable();
            $table->unsignedBigInteger('term_id')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->integer('total_marks')->default(100);
            $table->text('description')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->unique(['tenant_id', 'code']);
            $table->index(['tenant_id', 'is_published']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('exams');
    }
}

// ============================================================================
// 12. Create Marks Table (Multi-Tenant)
// ============================================================================
class CreateMarksTable extends Migration
{
    public function up()
    {
        Schema::create('marks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('exam_id');
            $table->unsignedBigInteger('subject_id');
            $table->decimal('marks_obtained', 5, 2);
            $table->integer('total_marks')->default(100);
            $table->decimal('percentage', 5, 2)->nullable();
            $table->unsignedBigInteger('grade_id')->nullable();
            $table->text('teacher_comments')->nullable();
            $table->timestamps();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
            $table->foreign('exam_id')->references('id')->on('exams')->onDelete('cascade');
            $table->foreign('subject_id')->references('id')->on('subjects')->onDelete('cascade');
            $table->unique(['tenant_id', 'student_id', 'exam_id', 'subject_id']);
            $table->index(['tenant_id', 'student_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('marks');
    }
}

// ============================================================================
// 13. Create Grades Table (Multi-Tenant)
// ============================================================================
class CreateGradesTable extends Migration
{
    public function up()
    {
        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('name')->unique(); // A, B, C, etc.
            $table->decimal('min_percentage', 5, 2);
            $table->decimal('max_percentage', 5, 2);
            $table->decimal('gpa', 3, 2)->nullable();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('academic_year_id')->nullable();
            $table->timestamps();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->unique(['tenant_id', 'name']);
            $table->index(['tenant_id', 'min_percentage']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('grades');
    }
}

// ============================================================================
// 14. Create Report Cards Table (Multi-Tenant)
// ============================================================================
class CreateReportCardsTable extends Migration
{
    public function up()
    {
        Schema::create('report_cards', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('academic_year_id')->nullable();
            $table->unsignedBigInteger('term_id')->nullable();
            $table->decimal('gpa', 3, 2)->nullable();
            $table->string('class_rank')->nullable();
            $table->string('overall_rank')->nullable();
            $table->text('principal_comments')->nullable();
            $table->dateTime('generated_date');
            $table->unsignedBigInteger('generated_by')->nullable();
            $table->enum('status', ['draft', 'published', 'archived'])->default('draft');
            $table->timestamps();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
            $table->foreign('generated_by')->references('id')->on('users')->onDelete('set null');
            $table->unique(['tenant_id', 'student_id', 'academic_year_id', 'term_id']);
            $table->index(['tenant_id', 'status']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('report_cards');
    }
}

// ============================================================================
// 15. Create Rankings Table (Multi-Tenant)
// ============================================================================
class CreateRankingsTable extends Migration
{
    public function up()
    {
        Schema::create('rankings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('academic_year_id')->nullable();
            $table->unsignedBigInteger('term_id')->nullable();
            $table->integer('class_rank');
            $table->integer('overall_rank');
            $table->decimal('gpa', 3, 2)->nullable();
            $table->integer('total_students');
            $table->timestamps();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
            $table->unique(['tenant_id', 'student_id', 'academic_year_id', 'term_id']);
            $table->index(['tenant_id', 'class_rank']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('rankings');
    }
}

// ============================================================================
// 16. Create Audit Logs Table (Multi-Tenant)
// ============================================================================
class CreateAuditLogsTable extends Migration
{
    public function up()
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->string('action'); // created, updated, deleted
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
            $table->index(['tenant_id', 'model_type', 'model_id']);
            $table->index(['tenant_id', 'user_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('audit_logs');
    }
}

// ============================================================================
// 17. Create Webhook Events Table (Multi-Tenant)
// ============================================================================
class CreateWebhookEventsTable extends Migration
{
    public function up()
    {
        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable(); // NULL for platform events
            $table->string('event_type'); // payment.confirmed, subscription.created, etc.
            $table->json('payload');
            $table->enum('status', ['pending', 'processing', 'processed', 'failed'])->default('pending');
            $table->text('error_message')->nullable();
            $table->integer('retry_count')->default(0);
            $table->dateTime('processed_at')->nullable();
            $table->timestamps();
            
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->index(['tenant_id', 'status']);
            $table->index('event_type');
        });
    }

    public function down()
    {
        Schema::dropIfExists('webhook_events');
    }
}'''
