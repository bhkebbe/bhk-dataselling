<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treasury_owner_capital_contributions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('owner_account_id')
                ->constrained('treasury_owner_accounts')
                ->restrictOnDelete();

            $table->string('destination_type', 20);

            $table->foreignId('bank_account_id')
                ->nullable()
                ->constrained('treasury_bank_accounts')
                ->restrictOnDelete();

            $table->foreignId('api_provider_id')
                ->nullable()
                ->constrained('api_providers')
                ->restrictOnDelete();

            $table->string('provider_transaction_reference', 150)->nullable();

            $table->foreignId('bank_transaction_id')
                ->nullable()
                ->unique('owner_capital_bank_transaction_unique')
                ->constrained('treasury_bank_transactions')
                ->restrictOnDelete();

            $table->unsignedBigInteger('provider_balance_before_snapshot_id')
                ->nullable()
                ->unique('owner_capital_provider_before_unique');

            $table->unsignedBigInteger('provider_balance_after_snapshot_id')
                ->nullable()
                ->unique('owner_capital_provider_after_unique');

            $table->foreign(
                ['provider_balance_before_snapshot_id', 'api_provider_id'],
                'owner_capital_provider_before_fk'
            )->references(['id', 'api_provider_id'])
                ->on('provider_balance_snapshots')
                ->restrictOnDelete();

            $table->foreign(
                ['provider_balance_after_snapshot_id', 'api_provider_id'],
                'owner_capital_provider_after_fk'
            )->references(['id', 'api_provider_id'])
                ->on('provider_balance_snapshots')
                ->restrictOnDelete();

            $table->decimal('amount', 20, 2);
            $table->string('currency', 3)->default('NGN');
            $table->dateTime('contribution_date');

            $table->string('reference', 150)->unique();
            $table->text('description')->nullable();

            $table->string('evidence_path', 500);
            $table->char('evidence_sha256', 64);

            $table->string('status', 20)->default('pending');

            $table->foreignId('recorded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->dateTime('verified_at')->nullable();
            $table->text('verification_note')->nullable();

            $table->foreignId('journal_entry_id')
                ->nullable()
                ->unique()
                ->constrained('journal_entries')
                ->restrictOnDelete();

            $table->timestamps();

            $table->unique(
                ['api_provider_id', 'provider_transaction_reference'],
                'owner_capital_provider_transaction_reference_unique'
            );

            $table->index(
                ['destination_type', 'status', 'contribution_date'],
                'owner_capital_destination_status_date_index'
            );

            $table->index(
                ['owner_account_id', 'contribution_date'],
                'owner_capital_owner_date_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treasury_owner_capital_contributions');
    }
};
