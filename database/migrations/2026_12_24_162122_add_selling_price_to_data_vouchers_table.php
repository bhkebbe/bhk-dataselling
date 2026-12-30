<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_vouchers', function (Blueprint $table) {
            $table->decimal('selling_price', 15, 2)
                ->nullable()
                ->after('product_id');
        });
    }

    public function down(): void
    {
        Schema::table('data_vouchers', function (Blueprint $table) {
            $table->dropColumn('selling_price');
        });
    }
};
