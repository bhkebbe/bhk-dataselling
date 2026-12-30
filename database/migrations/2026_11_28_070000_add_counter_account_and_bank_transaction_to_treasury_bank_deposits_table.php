<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('treasury_bank_deposits', function (Blueprint $table) {
            $table->foreignId('counter_account_id')
                ->after('bank_account_id')
                ->constrained('chart_of_accounts')
                ->restrictOnDelete();

            $table->foreignId('bank_transaction_id')
                ->nullable()
                ->after('counter_account_id')
                ->unique()
                ->constrained('treasury_bank_transactions')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('treasury_bank_deposits', function (Blueprint $table) {
            $table->dropForeign(['bank_transaction_id']);
            $table->dropUnique(
                'treasury_bank_deposits_bank_transaction_id_unique'
            );
            $table->dropForeign(['counter_account_id']);

            $table->dropColumn([
                'bank_transaction_id',
                'counter_account_id',
            ]);
        });
    }
};
