<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_reconciliations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('provider_balance_snapshot_id');

            $table->foreignId('api_provider_id')
                ->constrained('api_providers')
                ->restrictOnDelete();

            // Ensures the snapshot and reconciliation belong to the same provider.
            $table->foreign(
                ['provider_balance_snapshot_id', 'api_provider_id'],
                'provider_reconciliation_snapshot_provider_fk'
            )
                ->references(['id', 'api_provider_id'])
                ->on('provider_balance_snapshots')
                ->restrictOnDelete();

            $table->decimal('ledger_wallet_balance', 20, 2);
            $table->decimal('provider_wallet_balance', 20, 2);

            $table->decimal('wallet_difference', 20, 2);

            $table->decimal('provider_bonus_balance', 20, 2)->nullable();

            $table->string('currency', 3)->default('NGN');

            $table->string('status', 20)->default('pending');

            $table->text('discrepancy_note')->nullable();
            $table->text('resolution_note')->nullable();

            $table->foreignId('reconciled_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->dateTime('reconciled_at');

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->dateTime('reviewed_at')->nullable();

            $table->timestamps();

            $table->unique(
                'provider_balance_snapshot_id',
                'provider_reconciliation_snapshot_unique'
            );

            $table->index(
                ['api_provider_id', 'status', 'reconciled_at'],
                'provider_reconciliation_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_reconciliations');
    }
};
