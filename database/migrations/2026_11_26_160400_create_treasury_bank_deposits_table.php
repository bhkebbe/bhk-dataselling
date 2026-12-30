<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treasury_bank_deposits', function (Blueprint $table) {
            $table->id();

            $table->foreignId('bank_account_id')
                ->constrained('treasury_bank_accounts')
                ->restrictOnDelete();

            $table->decimal('amount', 20, 2);
            $table->dateTime('deposit_date');

            $table->string('source_type', 50)->nullable();
            $table->string('depositor_name', 150)->nullable();

            $table->string('bank_reference', 150)->nullable();

            $table->string('evidence_path', 500)->nullable();

            $table->string('verification_status', 20)
                ->default('pending');

            $table->text('verification_note')->nullable();

            $table->foreignId('recorded_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->dateTime('verified_at')->nullable();

            // One verified deposit can produce only one journal entry.
            $table->foreignId('journal_entry_id')
                ->nullable()
                ->unique()
                ->constrained('journal_entries')
                ->restrictOnDelete();

            $table->timestamps();

            $table->unique(
                ['bank_account_id', 'bank_reference'],
                'treasury_deposit_bank_reference_unique'
            );

            $table->index(
                ['verification_status', 'deposit_date'],
                'treasury_deposit_status_date_index'
            );

            $table->index(
                ['recorded_by', 'created_at'],
                'treasury_deposit_recorder_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treasury_bank_deposits');
    }
};
