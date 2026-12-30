<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historical_reconciliation_approvals', function (Blueprint $table) {
            $table->id();

            $table->foreignId('batch_id')
                ->constrained('historical_reconciliation_batches')
                ->restrictOnDelete();

            $table->foreignId('item_id')
                ->constrained('historical_reconciliation_items')
                ->restrictOnDelete();

            $table->foreignId('approver_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->unsignedTinyInteger('approval_level')->default(1);
            $table->string('decision', 20);
            $table->text('comments')->nullable();

            $table->char('approved_snapshot_hash', 64);
            $table->timestamp('decided_at');

            $table->timestamps();

            $table->unique(
                ['item_id', 'approver_id', 'approval_level', 'approved_snapshot_hash'],
                'hist_recon_approval_version_unique'
            );

            $table->index(['batch_id', 'decision']);
            $table->index(['approver_id', 'decided_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historical_reconciliation_approvals');
    }
};
