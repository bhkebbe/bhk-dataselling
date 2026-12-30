<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treasury_outbound_transfer_events', function (Blueprint $table) {
            $table->id();

            $table->foreignId('outbound_transfer_id')
                ->constrained('treasury_outbound_transfers')
                ->restrictOnDelete();

            $table->string('event_type', 60);
            $table->string('previous_status', 30)->nullable();
            $table->string('new_status', 30)->nullable();

            $table->text('description')->nullable();

            // Provider responses and event metadata must be redacted
            // before being stored here.
            $table->json('metadata')->nullable();

            $table->foreignId('actor_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('occurred_at');

            // Immutable event timeline: intentionally no updated_at.
            $table->timestamp('created_at')->useCurrent();

            $table->index(
                ['outbound_transfer_id', 'occurred_at'],
                'treasury_transfer_events_timeline_index'
            );

            $table->index(
                ['event_type', 'occurred_at'],
                'treasury_transfer_events_type_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treasury_outbound_transfer_events');
    }
};
