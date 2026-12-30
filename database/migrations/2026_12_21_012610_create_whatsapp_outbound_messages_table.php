<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_outbound_messages', function (Blueprint $table) {
            $table->id();

            $table->string('recipient_wa_id', 64);
            $table->string('message_type', 30)->default('text');
            $table->json('content');

            $table->foreignId('webhook_event_id')
                ->nullable()
                ->constrained('whatsapp_webhook_events')
                ->nullOnDelete();

            $table->string('status', 30)->default('pending');
            $table->unsignedSmallInteger('retry_count')->default(0);

            $table->string('provider_message_id', 191)->nullable()->unique();

            $table->text('last_error')->nullable();

            $table->timestamp('next_attempt_at')->nullable();
            $table->timestamp('last_attempt_at')->nullable();
            $table->timestamp('sent_at')->nullable();

            $table->timestamps();

            $table->index(['status', 'next_attempt_at'], 'wa_outbound_status_next_idx');
            $table->index('recipient_wa_id', 'wa_outbound_recipient_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_outbound_messages');
    }
};
