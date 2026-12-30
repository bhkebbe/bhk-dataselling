<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_settlements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('settlement_batch_id')
                ->constrained('settlement_batches')
                ->restrictOnDelete();

            $table->string('provider', 50);
            $table->string('provider_reference', 150)->nullable();
            $table->dateTime('payout_date')->nullable();
            $table->string('recipient', 255)->nullable();

            $table->char('currency', 3)->default('NGN');

            $table->decimal('gross_amount', 20, 2)->default(0);
            $table->decimal('transaction_fee', 20, 2)->default(0);
            $table->decimal('payable_amount', 20, 2)->default(0);
            $table->decimal('deducted_amount', 20, 2)->default(0);
            $table->decimal('added_amount', 20, 2)->default(0);
            $table->decimal('settled_amount', 20, 2)->default(0);

            $table->string('provider_status', 50)->nullable();

            $table->char('row_fingerprint', 64);

            $table->json('raw_data')->nullable();

            $table->string('reconciliation_status', 30)->default('unmatched');
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique(
                ['provider', 'row_fingerprint'],
                'provider_settlements_provider_fingerprint_unique'
            );

            $table->index(['provider', 'provider_reference']);
            $table->index(['provider', 'payout_date']);
            $table->index(['reconciliation_status', 'provider_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_settlements');
    }
};
