<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('epin_supplier_product_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('epin_product_id')->constrained('epin_products')->restrictOnDelete();
            $table->foreignId('provider_id')->constrained('api_providers')->restrictOnDelete();
            $table->string('supplier_product_code', 100);
            $table->string('supplier_service_code', 100)->nullable();
            $table->string('supplier_variation_code', 100)->nullable();
            $table->string('supplier_product_name', 150);
            $table->decimal('last_unit_cost', 15, 2)->nullable();
            $table->char('currency', 3)->default('NGN');
            $table->timestamp('last_price_checked_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(
                ['epin_product_id', 'provider_id'],
                'epin_supplier_mapping_product_provider_unique'
            );

            $table->index(
                ['provider_id', 'is_active'],
                'epin_supplier_mapping_provider_active_index'
            );

            $table->index(
                ['epin_product_id', 'is_active'],
                'epin_supplier_mapping_product_active_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('epin_supplier_product_mappings');
    }
};
