<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('airtime_to_cash_transactions', function (Blueprint $table) {
            $table->string('provider_status', 100)->nullable();
            $table->decimal('received_amount', 15, 2)->nullable();

            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('last_status_checked_at')->nullable();

            $table->unsignedInteger('status_check_attempts')->default(0);

            $table->json('status_history')->nullable();

            $table->text('resolution_note')->nullable();

            $table->foreignId('wallet_transaction_id')
                ->nullable()
                ->unique()
                ->constrained('wallet_transactions')
                ->nullOnDelete();

            $table->index(
                ['provider_id', 'status'],
                'atc_provider_status_index'
            );

            $table->index(
                ['provider', 'provider_reference'],
                'atc_provider_reference_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('airtime_to_cash_transactions', function (Blueprint $table) {
            $table->dropIndex('atc_provider_status_index');
            $table->dropIndex('atc_provider_reference_index');

            $table->dropForeign(['wallet_transaction_id']);
            $table->dropUnique(['wallet_transaction_id']);

            $table->dropColumn([
                'provider_status',
                'received_amount',
                'resolved_at',
                'last_status_checked_at',
                'status_check_attempts',
                'status_history',
                'resolution_note',
                'wallet_transaction_id',
            ]);
        });
    }
};
