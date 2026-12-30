<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('airtime_to_cash_transactions', function (Blueprint $table) {
            $table->foreignId('provider_id')
                ->nullable()
                ->after('status')
                ->constrained('airtime_to_cash_providers')
                ->nullOnDelete();

            $table->decimal('customer_rate', 8, 4)
                ->nullable()
                ->after('cash_amount');

            $table->decimal('customer_fee', 15, 2)
                ->nullable()
                ->after('customer_rate');

            $table->decimal('provider_rate', 8, 4)
                ->nullable()
                ->after('customer_fee');

            $table->decimal('provider_fee', 15, 2)
                ->nullable()
                ->after('provider_rate');

            $table->index('provider_id');
        });
    }

    public function down(): void
    {
        Schema::table('airtime_to_cash_transactions', function (Blueprint $table) {
            $table->dropForeign(['provider_id']);
            $table->dropIndex(['provider_id']);
            $table->dropColumn([
                'provider_id',
                'customer_rate',
                'customer_fee',
                'provider_rate',
                'provider_fee',
            ]);
        });
    }
};