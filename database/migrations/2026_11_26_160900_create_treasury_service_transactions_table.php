<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treasury_service_transactions', function (Blueprint $table) {
            $table->id();

            $table->string('source_type', 100);
            $table->unsignedBigInteger('source_id');

            $table->string('service_reference', 150)->unique();
            $table->string('service_code', 50);
            $table->string('customer_or_agent_type', 20);

            $table->foreignId('wallet_transaction_id')
                ->nullable()
                ->constrained('wallet_transactions')
                ->restrictOnDelete();

            $table->decimal('service_amount', 20, 2);
            $table->decimal('provider_cost', 20, 2)->nullable();
            $table->string('provider_cost_status', 20)->default('unknown');

            $table->decimal('agent_commission', 20, 2)->default(0);
            $table->string('commission_status', 20)->default('not_applicable');

            $table->string('delivery_status', 20)->default('pending');
            $table->string('accounting_status', 20)->default('pending');

            // Original wallet debit: Dr Wallet Liability / Cr Pending Fulfilment.
            $table->foreignId('pending_journal_id')
                ->nullable()
                ->unique()
                ->constrained('journal_entries')
                ->restrictOnDelete();

            // Confirmed delivery: Dr Pending Fulfilment / Cr Service Revenue.
            $table->foreignId('success_journal_id')
                ->nullable()
                ->unique()
                ->constrained('journal_entries')
                ->restrictOnDelete();

            // Confirmed failure refund: Dr Pending Fulfilment / Cr Wallet Liability.
            $table->foreignId('failure_journal_id')
                ->nullable()
                ->unique()
                ->constrained('journal_entries')
                ->restrictOnDelete();

            // Reserved for a later authorized reversal of a completed service.
            $table->foreignId('reversal_journal_id')
                ->nullable()
                ->unique()
                ->constrained('journal_entries')
                ->restrictOnDelete();

            $table->timestamps();

            $table->unique(
                ['source_type', 'source_id'],
                'treasury_service_source_unique'
            );

            $table->index(
                ['delivery_status', 'accounting_status'],
                'treasury_service_lifecycle_index'
            );

            $table->index(
                ['provider_cost_status', 'created_at'],
                'treasury_service_cost_status_index'
            );

            $table->index(
                ['commission_status', 'created_at'],
                'treasury_service_commission_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treasury_service_transactions');
    }
};
