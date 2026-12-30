<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('epin_supplier_purchases', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 100)->unique();

            $table->foreignId('provider_id')
                ->constrained('api_providers')->restrictOnDelete();

            $table->foreignId('epin_product_id')
                ->constrained('epin_products')->restrictOnDelete();

            $table->foreignId('mapping_id')
                ->constrained('epin_supplier_product_mappings')->restrictOnDelete();

            $table->string('request_id', 100)->unique();
            $table->string('provider_reference', 150)->nullable();

            $table->unsignedInteger('quantity_requested');
            $table->unsignedInteger('quantity_received')->default(0);

            $table->decimal('unit_cost', 15, 2);
            $table->decimal('total_cost', 15, 2);
            $table->char('currency', 3)->default('NGN');

            $table->string('status', 30)->default('pending');

            // Sanitized metadata only. Never persist PINs or serials here.
            $table->json('provider_response')->nullable();

            $table->text('failure_reason')->nullable();
            $table->unsignedInteger('reconciliation_attempts')->default(0);
            $table->timestamp('last_reconciled_at')->nullable();

            $table->foreignId('requested_by')
                ->nullable()->constrained('users')->nullOnDelete();

            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(
                ['provider_id', 'status'],
                'epin_supplier_purchase_provider_status_index'
            );

            $table->index(
                ['epin_product_id', 'status'],
                'epin_supplier_purchase_product_status_index'
            );

            $table->index(
                ['provider_id', 'provider_reference'],
                'epin_supplier_purchase_provider_reference_index'
            );

            $table->index(
                ['status', 'created_at'],
                'epin_supplier_purchase_status_created_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('epin_supplier_purchases');
    }
};
