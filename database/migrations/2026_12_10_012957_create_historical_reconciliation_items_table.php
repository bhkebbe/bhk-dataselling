<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historical_reconciliation_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('batch_id')
                ->constrained('historical_reconciliation_batches')
                ->restrictOnDelete();

            $table->string('correction_reference', 100)->unique();

            $table->string('source_type', 191);
            $table->unsignedBigInteger('source_id');
            $table->string('correction_type', 64);
            $table->string('original_reference', 191)->nullable();

            $table->decimal('original_amount', 20, 2);
            $table->decimal('proposed_amount', 20, 2);
            $table->char('currency', 3)->default('NGN');

            $table->string('status', 40)->default('pending');
            $table->string('validation_status', 40)->default('not_checked');

            $table->json('validation_result')->nullable();
            $table->json('proposed_snapshot')->nullable();
            $table->char('snapshot_hash', 64)->nullable();

            $table->foreignId('journal_entry_id')
                ->nullable()
                ->constrained('journal_entries')
                ->restrictOnDelete();

            $table->string('financial_event_type', 100)->nullable();
            $table->string('financial_event_reference', 191)->nullable();

            $table->timestamp('validated_at')->nullable();
            $table->timestamp('executed_at')->nullable();

            $table->timestamps();

            $table->unique(
                ['source_type', 'source_id', 'correction_type'],
                'hist_recon_source_correction_unique'
            );

            $table->unique(
                ['financial_event_type', 'financial_event_reference'],
                'hist_recon_financial_event_unique'
            );

            $table->index(['batch_id', 'status']);
            $table->index(['source_type', 'source_id']);
            $table->index(['validation_status', 'status']);
            $table->index('journal_entry_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historical_reconciliation_items');
    }
};
