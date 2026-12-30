<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('epin_products', function (Blueprint $table) {
            $table->id();
            $table->string('exam_type', 20);
            $table->string('name', 150);
            $table->string('sku', 100)->unique();
            $table->decimal('unit_price', 12, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['exam_type', 'is_active']);
        });
        Schema::create('epin_inventory', function (Blueprint $table) {
            $table->id();
            $table->foreignId('epin_product_id')
                ->constrained('epin_products')
                ->restrictOnDelete();
            $table->longText('pin');
            $table->string('status', 20)->default('available');
            $table->foreignId('epin_transaction_id')
                ->nullable()
                ->constrained('epin_transactions')
                ->nullOnDelete();
            $table->timestamp('sold_at')->nullable();
            $table->timestamps();
            $table->index(['epin_product_id', 'status']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('epin_inventory');
        Schema::dropIfExists('epin_products');
    }
};
