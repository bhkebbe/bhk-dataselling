<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('treasury_owner_transactions')) {
            Schema::table('treasury_owner_transactions', function (Blueprint $table) {
                $table->unique('reference', 'tot_reference_unique');
                $table->unique('journal_entry_id', 'tot_journal_unique');

                $table->index(
                    ['owner_account_id', 'transaction_date'],
                    'tot_owner_date_idx'
                );

                $table->index(
                    ['transaction_type', 'status'],
                    'tot_type_status_idx'
                );

                $table->index(
                    ['status', 'transaction_date'],
                    'tot_status_date_idx'
                );
            });

            return;
        }

        Schema::create('treasury_owner_transactions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('owner_account_id')
                ->constrained('treasury_owner_accounts')
                ->restrictOnDelete();

            $table->string('transaction_type', 30);
            $table->decimal('amount', 20, 2);
            $table->string('currency', 3)->default('NGN');
            $table->date('transaction_date');

            $table->string('reference', 150)->unique('tot_reference_unique');

            $table->string('description', 255)->nullable();
            $table->string('evidence_path', 500)->nullable();
            $table->string('status', 20)->default('pending');

            $table->foreignId('bank_account_id')
                ->nullable()
                ->constrained('treasury_bank_accounts')
                ->restrictOnDelete();

            $table->foreignId('journal_entry_id')
                ->nullable()
                ->unique('tot_journal_unique')
                ->constrained('journal_entries')
                ->restrictOnDelete();

            $table->foreignId('recorded_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('verified_at')->nullable();
            $table->text('verification_note')->nullable();

            $table->foreignId('reversal_of_id')
                ->nullable()
                ->constrained('treasury_owner_transactions')
                ->restrictOnDelete();

            $table->unique(
                'reversal_of_id',
                'treasury_owner_transactions_reversal_once_unique'
            );

            $table->index(
                ['owner_account_id', 'transaction_date'],
                'tot_owner_date_idx'
            );

            $table->index(
                ['transaction_type', 'status'],
                'tot_type_status_idx'
            );

            $table->index(
                ['status', 'transaction_date'],
                'tot_status_date_idx'
            );

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treasury_owner_transactions');
    }
};
