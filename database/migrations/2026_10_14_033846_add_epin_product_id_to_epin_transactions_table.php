<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('epin_transactions', function (Blueprint $table) {
            $table->foreignId('epin_product_id')
                ->nullable()
                ->after('user_id')
                ->constrained('epin_products')
                ->nullOnDelete();
        });
    }
    public function down(): void
    {
        Schema::table('epin_transactions', function (Blueprint $table) {
            $table->dropForeign(['epin_product_id']);
            $table->dropColumn('epin_product_id');
        });
    }
};
