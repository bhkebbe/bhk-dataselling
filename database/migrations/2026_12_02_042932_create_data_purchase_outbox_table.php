<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_purchase_outbox', function (Blueprint $table) {
            $table->id();

            // Original financial transaction.
            $table->foreignId('data_transaction_id')
                ->unique()
                ->constrained('data_transactions')
                ->restrictOnDelete();

            $table->string('reference', 100)->unique();
            $table->string('provider', 50);

            // Immutable snapshot of the original purchase instruction.
            $table->string('phone_number', 20);
            $table->string('network', 100);
            $table->string('plan_name', 255);
            $table->string('variation_id', 150);
            $table->string('network_code', 100)->nullable();
            $table->decimal('provider_cost', 20, 2)->nullable();

            // Exact provider submission data.
            $table->json('request_payload');

            // Outbox lifecycle.
            $table->string('status', 40)->default('ready');
            $table->unsignedInteger('attempt_count')->default(0);

            $table->timestamp('claimed_at')->nullable();
            $table->timestamp('submission_started_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('last_reconciled_at')->nullable();
            $table->timestamp('next_reconcile_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            // Provider response and diagnostic information.
            $table->string('provider_reference', 150)->nullable();
            $table->json('provider_response')->nullable();
            $table->text('last_error')->nullable();

            $table->timestamps();

            $table->index(
                ['status', 'next_reconcile_at'],
                'data_outbox_status_reconcile_idx'
            );

            $table->index(
                ['status', 'claimed_at'],
                'data_outbox_status_claimed_idx'
            );

            $table->index(
                ['provider', 'status'],
                'data_outbox_provider_status_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_purchase_outbox');
    }
};
