<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_voucher_suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('code', 60)->unique();
            $table->string('contact_person', 150)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->text('address')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('is_active');
        });

        Schema::create('data_voucher_products', function (Blueprint $table) {
            $table->id();
            $table->string('network', 80);
            $table->string('network_code', 40)->nullable();
            $table->string('plan_name', 150);
            $table->string('validity', 100)->nullable();
            $table->text('description')->nullable();
            $table->decimal('selling_price', 15, 2);
            $table->string('currency', 3)->default('NGN');
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['network', 'is_active']);
            $table->index('plan_name');
        });

        Schema::create('data_voucher_stock_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('data_voucher_suppliers')->restrictOnDelete();
            $table->foreignId('product_id')->constrained('data_voucher_products')->restrictOnDelete();
            $table->string('batch_reference', 100)->unique();
            $table->string('supplier_batch_reference', 150)->nullable();
            $table->string('source_format', 20)->default('manual');
            $table->string('original_filename', 255)->nullable();
            $table->decimal('unit_cost', 15, 2);
            $table->string('currency', 3)->default('NGN');
            $table->unsignedInteger('quantity_received');
            $table->unsignedInteger('quantity_imported')->default(0);
            $table->unsignedInteger('quantity_rejected')->default(0);
            $table->string('status', 30)->default('received');
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('received_at')->nullable();
            $table->timestamps();
            $table->index(['supplier_id', 'product_id']);
            $table->index(['status', 'received_at']);
        });

        Schema::create('data_voucher_sales', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 100)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('walk_in_customer_name', 150)->nullable();
            $table->string('walk_in_customer_phone', 30)->nullable();
            $table->decimal('subtotal', 15, 2);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2);
            $table->string('currency', 3)->default('NGN');
            $table->string('status', 30)->default('pending_payment');
            $table->string('payment_status', 30)->default('pending');
            $table->text('notes')->nullable();
            $table->foreignId('sold_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'payment_status']);
            $table->index('walk_in_customer_phone');
        });

        Schema::create('data_vouchers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('data_voucher_stock_batches')->restrictOnDelete();
            $table->foreignId('product_id')->constrained('data_voucher_products')->restrictOnDelete();
            $table->text('pin_encrypted');
            $table->char('pin_hash', 64)->unique();
            $table->text('serial_encrypted')->nullable();
            $table->char('serial_hash', 64)->nullable()->unique();
            $table->string('status', 30)->default('in_stock');
            $table->foreignId('reserved_sale_id')->nullable()->constrained('data_voucher_sales')->restrictOnDelete();
            $table->timestamp('reserved_until')->nullable();
            $table->foreignId('sold_sale_id')->nullable()->constrained('data_voucher_sales')->restrictOnDelete();
            $table->timestamp('last_print_requested_at')->nullable();
            $table->timestamp('sold_at')->nullable();
            $table->timestamps();
            $table->index(['product_id', 'status']);
            $table->index(['batch_id', 'status']);
            $table->index(['status', 'reserved_until']);
            $table->index('sold_sale_id');
        });

        Schema::create('data_voucher_sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('data_voucher_sales')->restrictOnDelete();
            $table->foreignId('voucher_id')->constrained('data_vouchers')->restrictOnDelete();
            $table->foreignId('product_id')->constrained('data_voucher_products')->restrictOnDelete();
            $table->string('network', 80);
            $table->string('plan_name', 150);
            $table->string('validity', 100)->nullable();
            $table->decimal('unit_price', 15, 2);
            $table->decimal('unit_cost', 15, 2);
            $table->string('currency', 3)->default('NGN');
            $table->timestamps();
            $table->unique(['sale_id', 'voucher_id']);
            $table->index('voucher_id');
        });

        Schema::create('data_voucher_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('data_voucher_sales')->restrictOnDelete();
            $table->string('reference', 100)->unique();
            $table->string('payment_method', 30);
            $table->decimal('amount', 15, 2);
            $table->string('currency', 3)->default('NGN');
            $table->string('status', 30)->default('pending');
            $table->foreignId('bank_account_id')->nullable()
                ->constrained('treasury_bank_accounts')->nullOnDelete();
            $table->string('transfer_reference', 150)->nullable()->unique();
            $table->string('transfer_bank_name', 150)->nullable();
            $table->string('transfer_account_name', 150)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('verification_notes')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['sale_id', 'status']);
            $table->index(['payment_method', 'status']);
            $table->index('created_at');
        });

        Schema::create('data_voucher_print_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('paper_size', 30)->default('custom');
            $table->longText('template_content')->nullable();
            $table->json('layout_settings')->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['is_active', 'is_default']);
        });

        Schema::create('data_voucher_print_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 100)->unique();
            $table->foreignId('template_id')->nullable()
                ->constrained('data_voucher_print_templates')->nullOnDelete();
            $table->string('print_type', 30)->default('initial');
            $table->text('reason')->nullable();
            $table->string('status', 30)->default('generated');
            $table->unsignedInteger('copies')->default(1);
            $table->foreignId('generated_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('generated_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['generated_by', 'generated_at']);
            $table->index(['print_type', 'status']);
        });

        Schema::create('data_voucher_print_job_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('print_job_id')->constrained('data_voucher_print_jobs')->restrictOnDelete();
            $table->foreignId('voucher_id')->constrained('data_vouchers')->restrictOnDelete();
            $table->unsignedInteger('copies')->default(1);
            $table->timestamps();
            $table->index(['voucher_id', 'created_at']);
            $table->index('print_job_id');
        });

        Schema::create('data_voucher_complaints', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 100)->unique();
            $table->foreignId('sale_id')->constrained('data_voucher_sales')->restrictOnDelete();
            $table->foreignId('voucher_id')->constrained('data_vouchers')->restrictOnDelete();
            $table->foreignId('customer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('customer_name', 150)->nullable();
            $table->string('customer_phone', 30)->nullable();
            $table->string('category', 80);
            $table->text('description');
            $table->string('status', 30)->default('open');
            $table->text('investigation_notes')->nullable();
            $table->text('supplier_response')->nullable();
            $table->text('resolution')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->json('evidence')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
            $table->index(['sale_id', 'voucher_id']);
            $table->index('customer_phone');
        });

        Schema::create('data_voucher_import_errors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('data_voucher_stock_batches')->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->string('error_code', 60);
            $table->text('safe_message');
            $table->json('row_metadata')->nullable();
            $table->timestamps();
            $table->index(['batch_id', 'row_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_voucher_import_errors');
        Schema::dropIfExists('data_voucher_complaints');
        Schema::dropIfExists('data_voucher_print_job_items');
        Schema::dropIfExists('data_voucher_print_jobs');
        Schema::dropIfExists('data_voucher_print_templates');
        Schema::dropIfExists('data_voucher_payments');
        Schema::dropIfExists('data_voucher_sale_items');
        Schema::dropIfExists('data_vouchers');
        Schema::dropIfExists('data_voucher_sales');
        Schema::dropIfExists('data_voucher_stock_batches');
        Schema::dropIfExists('data_voucher_products');
        Schema::dropIfExists('data_voucher_suppliers');
    }
};
