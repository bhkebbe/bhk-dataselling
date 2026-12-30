<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paystack_webhook_events', function (Blueprint $table) {
            $table->id();

            $table->char('event_key', 64)->unique();

            $table->string('event_name', 100);

            $table->string('reference', 100)->nullable();

            $table->string('provider_transaction_id', 100)->nullable();

            $table->string('status', 30)->default('pending');

            $table->json('payload');

            $table->unsignedInteger('attempts')->default(0);

            $table->text('error_message')->nullable();

            $table->timestamp('received_at');

            $table->timestamp('last_attempt_at')->nullable();

            $table->timestamp('processed_at')->nullable();

            $table->timestamps();

            $table->index('reference', 'paystack_events_reference_index');

            $table->index(
                'provider_transaction_id',
                'paystack_events_transaction_id_index'
            );

            $table->index(
                ['status', 'received_at'],
                'paystack_events_status_received_index'
            );

            $table->index(
                ['event_name', 'status'],
                'paystack_events_name_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paystack_webhook_events');
    }
};
