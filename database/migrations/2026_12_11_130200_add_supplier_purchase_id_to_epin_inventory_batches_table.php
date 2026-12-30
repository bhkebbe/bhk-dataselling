<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('epin_inventory_batches', function (Blueprint $table) {
            $table->foreignId('supplier_purchase_id')
                ->nullable()
                ->after('epin_product_id')
                ->unique('epin_inventory_batches_supplier_purchase_unique')
                ->constrained('epin_supplier_purchases')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('epin_inventory_batches', function (Blueprint $table) {
            $table->dropUnique('epin_inventory_batches_supplier_purchase_unique');
            $table->dropConstrainedForeignId('supplier_purchase_id');
        });
    }
};
