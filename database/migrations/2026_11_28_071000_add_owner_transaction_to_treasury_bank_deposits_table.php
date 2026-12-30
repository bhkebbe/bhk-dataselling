<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('treasury_bank_deposits', function (Blueprint $table) {
            $table->foreignId('owner_transaction_id')
                ->after('bank_transaction_id')
                ->unique()
                ->constrained('treasury_owner_transactions')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('treasury_bank_deposits', function (Blueprint $table) {
            $table->dropForeign(['owner_transaction_id']);
            $table->dropUnique(
                'treasury_bank_deposits_owner_transaction_id_unique'
            );
            $table->dropColumn('owner_transaction_id');
        });
    }
};
