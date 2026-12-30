<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('airtime_transactions', function (Blueprint $table) {
            $table->decimal('discount_rate', 5, 2)
                ->default(0)
                ->after('amount');

            $table->decimal('discount_amount', 15, 2)
                ->default(0)
                ->after('discount_rate');

            $table->decimal('charged_amount', 15, 2)
                ->default(0)
                ->after('discount_amount');
        });
    }

    public function down(): void
    {
        Schema::table('airtime_transactions', function (Blueprint $table) {
            $table->dropColumn([
                'discount_rate',
                'discount_amount',
                'charged_amount',
            ]);
        });
    }
};