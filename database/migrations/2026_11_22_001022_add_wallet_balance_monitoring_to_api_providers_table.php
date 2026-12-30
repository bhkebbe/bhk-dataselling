<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('api_providers', function (Blueprint $table) {
            $table->decimal('wallet_balance', 15, 2)
                ->nullable()
                ->after('last_error');

            $table->string('balance_currency', 3)
                ->default('NGN')
                ->after('wallet_balance');

            $table->string('balance_status', 30)
                ->default('unknown')
                ->after('balance_currency');

            $table->timestamp('last_balance_check_at')
                ->nullable()
                ->after('balance_status');

            $table->text('balance_error')
                ->nullable()
                ->after('last_balance_check_at');

            $table->index('balance_status');
        });
    }

    public function down(): void
    {
        Schema::table('api_providers', function (Blueprint $table) {
            $table->dropIndex(['balance_status']);

            $table->dropColumn([
                'wallet_balance',
                'balance_currency',
                'balance_status',
                'last_balance_check_at',
                'balance_error',
            ]);
        });
    }
};
