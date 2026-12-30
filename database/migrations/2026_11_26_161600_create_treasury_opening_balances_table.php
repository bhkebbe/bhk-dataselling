<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treasury_opening_balances', function (Blueprint $table) {
            $table->id();

            $table->foreignId('chart_of_account_id')
                ->constrained('chart_of_accounts')
                ->restrictOnDelete();

            $table->foreignId('bank_account_id')
                ->nullable()
                ->constrained('treasury_bank_accounts')
                ->restrictOnDelete();

            $table->foreignId('api_provider_id')
                ->nullable()
                ->constrained('api_providers')
                ->restrictOnDelete();

            $table->decimal('amount', 20, 2);
            $table->string('currency', 3)->default('NGN');

            $table->date('balance_date');
            $table->string('balance_source', 50);
            // bank_statement, provider_dashboard, verified_record, approved_adjustment

            $table->string('verification_status', 20)->default('pending');
            // pending, verified, rejected

            $table->string('evidence_path', 500)->nullable();
            $table->text('verification_note')->nullable();

            $table->foreignId('recorded_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('verified_at')->nullable();

            $table->foreignId('journal_entry_id')
                ->nullable()
                ->unique()
                ->constrained('journal_entries')
                ->restrictOnDelete();

            $table->timestamps();

            $table->index(['verification_status', 'balance_date']);
            $table->index(['chart_of_account_id', 'balance_date']);
        });

        \Illuminate\Support\Facades\DB::statement(
            "ALTER TABLE treasury_opening_balances
             ADD CONSTRAINT treasury_opening_target_exclusive_check
             CHECK (
                bank_account_id IS NULL
                OR api_provider_id IS NULL
             )"
        );
    }

    public function down(): void
    {
        \Illuminate\Support\Facades\DB::statement(
            'ALTER TABLE treasury_opening_balances DROP CONSTRAINT treasury_opening_target_exclusive_check'
        );

        Schema::dropIfExists('treasury_opening_balances');
    }
};
