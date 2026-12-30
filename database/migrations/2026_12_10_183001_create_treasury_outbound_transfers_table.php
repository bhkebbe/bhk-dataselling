<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treasury_outbound_transfers', function (Blueprint $table) {
            $table->id();

            $table->string('reference', 100)->unique();

            $table->foreignId('source_bank_account_id')
                ->constrained('treasury_bank_accounts')
                ->restrictOnDelete();

            $table->foreignId('beneficiary_id')
                ->nullable()
                ->constrained('treasury_transfer_beneficiaries')
                ->restrictOnDelete();

            // Encrypted snapshot preserves the recipient details used for this transfer.
            $table->text('beneficiary_snapshot')->nullable();

            $table->decimal('amount', 20, 2);
            $table->decimal('fee_amount', 20, 2)->default(0);
            $table->string('currency', 3)->default('NGN');

            $table->string('purpose_category', 60);
            $table->text('description')->nullable();

            // The account debited for the purpose of the transfer.
            // It is selected according to the actual business transaction.
            $table->foreignId('counterpart_chart_account_id')
                ->nullable()
                ->constrained('chart_of_accounts')
                ->restrictOnDelete();

            $table->string('execution_method', 20)->default('manual');
            // manual, paystack

            $table->string('status', 30)->default('draft');
            // draft, pending_approval, approved, processing,
            // awaiting_confirmation, successful, failed,
            // uncertain, cancelled, reconciled

            $table->string('provider', 50)->nullable();
            $table->string('external_reference', 150)->nullable();
            $table->string('provider_reference', 150)->nullable();
            $table->string('idempotency_key', 100)->unique();

            $table->string('payment_reference', 150)->nullable();
            $table->dateTime('transfer_date')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('approved_at')->nullable();

            $table->foreignId('initiated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('initiated_at')->nullable();

            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('verified_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->text('failure_reason')->nullable();
            $table->text('evidence_path')->nullable();

            $table->foreignId('journal_entry_id')
                ->nullable()
                ->unique()
                ->constrained('journal_entries')
                ->restrictOnDelete();

            $table->foreignId('bank_transaction_id')
                ->nullable()
                ->unique()
                ->constrained('treasury_bank_transactions')
                ->restrictOnDelete();

            $table->timestamps();

            $table->unique(
                ['provider', 'provider_reference'],
                'treasury_transfer_provider_reference_unique'
            );

            $table->index(
                ['status', 'created_at'],
                'treasury_outbound_status_created_index'
            );

            $table->index(
                ['source_bank_account_id', 'transfer_date'],
                'treasury_outbound_source_date_index'
            );

            $table->index(
                ['execution_method', 'status'],
                'treasury_outbound_method_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treasury_outbound_transfers');
    }
};
