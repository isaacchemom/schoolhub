<?php

/**
 * FEES MANAGEMENT MODULE - DATABASE MIGRATIONS
 * 
 * This file contains all migration classes for the Fees Management module.
 * Copy each migration class to: database/migrations/YYYY_MM_DD_HHMMSS_migration_name.php
 */

// ============================================================================
// 1. Create Fee Categories Table
// ============================================================================
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFeeCategoriesTable extends Migration
{
    public function up()
    {
        Schema::create('fee_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('is_active');
        });
    }

    public function down()
    {
        Schema::dropIfExists('fee_categories');
    }
}

// ============================================================================
// 2. Create Fee Structures Table
// ============================================================================
class CreateFeeStructuresTable extends Migration
{
    public function up()
    {
        Schema::create('fee_structures', function (Blueprint $table) {
            $table->id();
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
            
            $table->foreign('fee_category_id')->references('id')->on('fee_categories');
            $table->index(['is_active', 'academic_year_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('fee_structures');
    }
}

// ============================================================================
// 3. Create Students Table
// ============================================================================
class CreateStudentsTable extends Migration
{
    public function up()
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('admission_number')->unique();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->nullable()->unique();
            $table->string('phone')->nullable();
            $table->unsignedBigInteger('class_id')->nullable();
            $table->date('admission_date');
            $table->date('graduation_date')->nullable();
            $table->enum('status', ['active', 'inactive', 'graduated', 'suspended'])->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['status', 'admission_date']);
            $table->index('admission_number');
        });
    }

    public function down()
    {
        Schema::dropIfExists('students');
    }
}

// ============================================================================
// 4. Create Student Fees Table
// ============================================================================
class CreateStudentFeesTable extends Migration
{
    public function up()
    {
        Schema::create('student_fees', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('fee_structure_id');
            $table->decimal('amount', 12, 2);
            $table->date('due_date');
            $table->enum('status', ['pending', 'partial', 'paid', 'overdue', 'waived'])->default('pending');
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
            $table->foreign('fee_structure_id')->references('id')->on('fee_structures');
            $table->index(['student_id', 'status']);
            $table->index('due_date');
        });
    }

    public function down()
    {
        Schema::dropIfExists('student_fees');
    }
}

// ============================================================================
// 5. Create Invoices Table
// ============================================================================
class CreateInvoicesTable extends Migration
{
    public function up()
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique();
            $table->unsignedBigInteger('student_id');
            $table->decimal('amount', 12, 2);
            $table->date('due_date');
            $table->date('issued_date');
            $table->enum('status', ['draft', 'sent', 'partial', 'paid', 'overdue', 'cancelled'])->default('draft');
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
            $table->index(['student_id', 'status']);
            $table->index('due_date');
            $table->index('issued_date');
        });
    }

    public function down()
    {
        Schema::dropIfExists('invoices');
    }
}

// ============================================================================
// 6. Create Invoice Items Table
// ============================================================================
class CreateInvoiceItemsTable extends Migration
{
    public function up()
    {
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('invoice_id');
            $table->unsignedBigInteger('fee_structure_id')->nullable();
            $table->string('description');
            $table->integer('quantity')->default(1);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('amount', 12, 2);
            $table->timestamps();
            
            $table->foreign('invoice_id')->references('id')->on('invoices')->onDelete('cascade');
            $table->foreign('fee_structure_id')->references('id')->on('fee_structures')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::dropIfExists('invoice_items');
    }
}

// ============================================================================
// 7. Create Payment Gateways Table
// ============================================================================
class CreatePaymentGatewaysTable extends Migration
{
    public function up()
    {
        Schema::create('payment_gateways', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('provider'); // m-pesa, bank_api, paypal, etc.
            $table->text('api_key')->nullable(); // Encrypted
            $table->text('api_secret')->nullable(); // Encrypted
            $table->string('webhook_url')->nullable();
            $table->text('webhook_secret')->nullable(); // Encrypted
            $table->boolean('is_active')->default(false);
            $table->json('configuration')->nullable();
            $table->timestamps();
            
            $table->index('provider');
            $table->index('is_active');
        });
    }

    public function down()
    {
        Schema::dropIfExists('payment_gateways');
    }
}

// ============================================================================
// 8. Create Payments Table
// ============================================================================
class CreatePaymentsTable extends Migration
{
    public function up()
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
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
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
            $table->foreign('invoice_id')->references('id')->on('invoices')->onDelete('set null');
            $table->index(['student_id', 'status']);
            $table->index('payment_date');
            $table->index('gateway_transaction_id');
            $table->index('idempotency_key');
        });
    }

    public function down()
    {
        Schema::dropIfExists('payments');
    }
}

// ============================================================================
// 9. Create Payment Reconciliations Table
// ============================================================================
class CreatePaymentReconciliationsTable extends Migration
{
    public function up()
    {
        Schema::create('payment_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('payment_id');
            $table->dateTime('reconciliation_date');
            $table->unsignedBigInteger('reconciled_by')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            
            $table->foreign('payment_id')->references('id')->on('payments')->onDelete('cascade');
            $table->index('reconciliation_date');
        });
    }

    public function down()
    {
        Schema::dropIfExists('payment_reconciliations');
    }
}

// ============================================================================
// 10. Create Ledger Entries Table
// ============================================================================
class CreateLedgerEntriesTable extends Migration
{
    public function up()
    {
        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id')->nullable();
            $table->unsignedBigInteger('payment_id')->nullable();
            $table->unsignedBigInteger('invoice_id')->nullable();
            $table->string('account_code');
            $table->decimal('debit_amount', 12, 2)->default(0);
            $table->decimal('credit_amount', 12, 2)->default(0);
            $table->string('description');
            $table->dateTime('transaction_date');
            $table->string('reference_number')->nullable();
            $table->timestamps();
            
            $table->foreign('student_id')->references('id')->on('students')->onDelete('set null');
            $table->foreign('payment_id')->references('id')->on('payments')->onDelete('set null');
            $table->foreign('invoice_id')->references('id')->on('invoices')->onDelete('set null');
            $table->index(['account_code', 'transaction_date']);
            $table->index('student_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('ledger_entries');
    }
}

// ============================================================================
// 11. Create Student Balances Table
// ============================================================================
class CreateStudentBalancesTable extends Migration
{
    public function up()
    {
        Schema::create('student_balances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id')->unique();
            $table->decimal('total_fees', 12, 2)->default(0);
            $table->decimal('total_paid', 12, 2)->default(0);
            $table->decimal('outstanding_balance', 12, 2)->default(0);
            $table->decimal('waivers', 12, 2)->default(0);
            $table->dateTime('last_updated');
            $table->timestamps();
            
            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
            $table->index('outstanding_balance');
        });
    }

    public function down()
    {
        Schema::dropIfExists('student_balances');
    }
}

// ============================================================================
// 12. Create Payment Duplicates Table
// ============================================================================
class CreatePaymentDuplicatesTable extends Migration
{
    public function up()
    {
        Schema::create('payment_duplicates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('original_payment_id');
            $table->unsignedBigInteger('duplicate_payment_id');
            $table->enum('detection_method', ['idempotency_key', 'transaction_id', 'amount_timestamp', 'hash'])->default('idempotency_key');
            $table->dateTime('detected_at');
            $table->dateTime('resolved_at')->nullable();
            $table->enum('resolution_status', ['pending', 'resolved', 'manual_review'])->default('pending');
            $table->text('resolution_notes')->nullable();
            $table->timestamps();
            
            $table->foreign('original_payment_id')->references('id')->on('payments')->onDelete('cascade');
            $table->foreign('duplicate_payment_id')->references('id')->on('payments')->onDelete('cascade');
            $table->index('resolution_status');
        });
    }

    public function down()
    {
        Schema::dropIfExists('payment_duplicates');
    }
}

// ============================================================================
// 13. Create Webhook Logs Table
// ============================================================================
class CreateWebhookLogsTable extends Migration
{
    public function up()
    {
        Schema::create('webhook_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('payment_gateway_id');
            $table->string('event_type');
            $table->json('payload');
            $table->enum('status', ['received', 'processing', 'processed', 'failed'])->default('received');
            $table->text('error_message')->nullable();
            $table->dateTime('processed_at')->nullable();
            $table->timestamps();
            
            $table->foreign('payment_gateway_id')->references('id')->on('payment_gateways');
            $table->index(['payment_gateway_id', 'status']);
            $table->index('event_type');
        });
    }

    public function down()
    {
        Schema::dropIfExists('webhook_logs');
    }
}

// ============================================================================
// 14. Create Fee Waivers Table
// ============================================================================
class CreateFeeWaiversTable extends Migration
{
    public function up()
    {
        Schema::create('fee_waivers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('fee_structure_id')->nullable();
            $table->decimal('amount', 12, 2);
            $table->enum('waiver_type', ['partial', 'full', 'scholarship'])->default('partial');
            $table->date('effective_date');
            $table->date('expiry_date')->nullable();
            $table->text('reason');
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
            $table->foreign('fee_structure_id')->references('id')->on('fee_structures')->onDelete('set null');
            $table->index(['student_id', 'is_active']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('fee_waivers');
    }
}

// ============================================================================
// 15. Create Payment Plans Table
// ============================================================================
class CreatePaymentPlansTable extends Migration
{
    public function up()
    {
        Schema::create('payment_plans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('invoice_id')->nullable();
            $table->decimal('total_amount', 12, 2);
            $table->integer('number_of_installments');
            $table->decimal('installment_amount', 12, 2);
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('status', ['active', 'completed', 'cancelled', 'defaulted'])->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
            $table->foreign('invoice_id')->references('id')->on('invoices')->onDelete('set null');
            $table->index(['student_id', 'status']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('payment_plans');
    }
}

// ============================================================================
// 16. Create Payment Plan Installments Table
// ============================================================================
class CreatePaymentPlanInstallmentsTable extends Migration
{
    public function up()
    {
        Schema::create('payment_plan_installments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('payment_plan_id');
            $table->integer('installment_number');
            $table->decimal('amount', 12, 2);
            $table->date('due_date');
            $table->enum('status', ['pending', 'paid', 'overdue', 'waived'])->default('pending');
            $table->dateTime('paid_date')->nullable();
            $table->timestamps();
            
            $table->foreign('payment_plan_id')->references('id')->on('payment_plans')->onDelete('cascade');
            $table->index(['payment_plan_id', 'status']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('payment_plan_installments');
    }
}

// ============================================================================
// 17. Create Audit Logs Table
// ============================================================================
class CreateAuditLogsTable extends Migration
{
    public function up()
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action'); // created, updated, deleted
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();
            
            $table->index(['model_type', 'model_id']);
            $table->index('user_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('audit_logs');
    }
}
