<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_fund_reservations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('api_provider_id')
                ->constrained('api_providers')
                ->restrictOnDelete();

            $table->foreignId('data_transaction_id')
                ->constrained('data_transactions')
                ->restrictOnDelete();

            $table->foreignId('balance_snapshot_id')
                ->constrained('provider_balance_snapshots')
                ->restrictOnDelete();

            $table->decimal('reserved_amount', 20, 2);
            $table->string('currency', 3)->default('NGN');

            // active: funds held; uncertain: provider outcome unresolved.
            // consumed: cost confirmed; released: failure confirmed.
            $table->string('status', 20)->default('active');

            $table->string('provider_reference', 150)->nullable();
            $table->dateTime('reserved_at');
            $table->dateTime('released_at')->nullable();
            $table->dateTime('consumed_at')->nullable();
            $table->text('resolution_note')->nullable();

            $table->timestamps();

            $table->unique(
                'data_transaction_id',
                'provider_reservation_transaction_unique'
            );

            $table->index(
                ['api_provider_id', 'status'],
                'provider_reservation_provider_status_index'
            );

            $table->index(
                ['status', 'reserved_at'],
                'provider_reservation_status_date_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_fund_reservations');
    }
};
