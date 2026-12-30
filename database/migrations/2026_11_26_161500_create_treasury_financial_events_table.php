<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treasury_financial_events', function (Blueprint $table) {
            $table->id();

            $table->string('event_type', 100);
            $table->string('event_reference', 150);

            $table->string('source_type', 100);
            $table->unsignedBigInteger('source_id');

            $table->string('processing_status', 30)->default('pending');
            // pending, processing, posted, failed, ignored

            $table->foreignId('journal_entry_id')
                ->nullable()
                ->unique()
                ->constrained('journal_entries')
                ->restrictOnDelete();

            $table->unsignedInteger('attempts')->default(0);
            $table->text('last_error')->nullable();

            $table->timestamp('processed_at')->nullable();

            $table->timestamps();

            $table->unique(
                ['event_type', 'event_reference'],
                'treasury_event_idempotency_unique'
            );

            $table->index(['processing_status', 'created_at']);
            $table->index(['source_type', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treasury_financial_events');
    }
};
