<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treasury_reconciliations', function (Blueprint $table) {
            $table->id();

            $table->string('reconciliation_reference', 150)->unique();

            $table->string('reconciliation_type', 40);
            // bank, provider, customer_wallets, agent_wallets, service_clearing

            $table->string('source_type', 100)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();

            $table->date('period_start');
            $table->date('period_end');

            $table->decimal('ledger_balance', 20, 2);
            $table->decimal('external_balance', 20, 2);
            $table->decimal('difference', 20, 2);

            $table->string('currency', 3)->default('NGN');

            $table->string('status', 30)->default('pending');
            // pending, matched, discrepancy, resolved, approved

            $table->text('discrepancy_notes')->nullable();
            $table->text('resolution_notes')->nullable();

            $table->string('evidence_path', 500)->nullable();

            $table->foreignId('reconciled_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('reconciled_at')->nullable();

            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('approved_at')->nullable();

            $table->timestamps();

            $table->index(['reconciliation_type', 'period_end']);
            $table->index(['status', 'period_end']);
            $table->index(['source_type', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treasury_reconciliations');
    }
};
