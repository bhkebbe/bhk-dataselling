<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treasury_bank_transactions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('bank_account_id')
                ->constrained('treasury_bank_accounts')
                ->restrictOnDelete();

            $table->string('external_reference', 150)->nullable();

            $table->dateTime('transaction_date');
            $table->string('description', 500)->nullable();

            $table->string('transaction_type', 10);
            $table->decimal('amount', 20, 2);

            $table->decimal('statement_balance', 20, 2)->nullable();

            $table->string('currency', 3)->default('NGN');

            $table->string('source', 20)->default('manual');
            $table->string('reconciliation_status', 20)
                ->default('unmatched');

            $table->foreignId('matched_journal_entry_id')
                ->nullable()
                ->constrained('journal_entries')
                ->restrictOnDelete();

            $table->dateTime('matched_at')->nullable();

            $table->foreignId('imported_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('import_batch_reference', 100)->nullable();

            $table->timestamps();

            $table->unique(
                ['bank_account_id', 'external_reference'],
                'bank_transaction_external_reference_unique'
            );

            $table->index(
                ['bank_account_id', 'transaction_date'],
                'bank_transaction_account_date_index'
            );

            $table->index(
                ['reconciliation_status', 'transaction_date'],
                'bank_transaction_reconciliation_index'
            );

            $table->index('import_batch_reference');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treasury_bank_transactions');
    }
};
