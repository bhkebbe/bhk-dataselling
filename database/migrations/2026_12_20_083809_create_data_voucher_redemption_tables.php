<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('data_voucher_redemptions')) {
        Schema::create('data_voucher_redemptions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('sale_id')
                ->constrained('data_voucher_sales');

            $table->foreignId('sale_item_id')
                ->constrained('data_voucher_sale_items');

            $table->foreignId('voucher_id')
                ->unique()
                ->constrained('data_vouchers');

            $table->foreignId('product_id')
                ->constrained('data_voucher_products');

            $table->string('reference', 64)->unique();

            $table->string('sender_wa_id', 64);
            $table->string('sender_phone', 30)->nullable();
            $table->string('recipient_phone', 30)->nullable();

            // Immutable product and provider snapshots.
            $table->string('network', 30);
            $table->string('plan_name', 120);
            $table->string('validity', 120)->nullable();
            $table->unsignedInteger('provider_variation_id')->nullable();
            $table->decimal('selling_price', 15, 2);
            $table->decimal('provider_cost', 15, 2)->nullable();
            $table->char('currency', 3)->default('NGN');

            $table->string('status', 40)->default('awaiting_recipient')->index();

            $table->string('provider_reference', 255)->nullable()->index();
            $table->string('provider_outcome', 40)->nullable();

            $table->json('provider_response')->nullable();
            $table->text('last_error')->nullable();

            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('failed_at')->nullable();

            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['sender_wa_id', 'created_at']);
        });
        }

        if (!Schema::hasTable('data_voucher_redemption_attempts')) {
        Schema::create('data_voucher_redemption_attempts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('redemption_id')
                ->constrained('data_voucher_redemptions');

            $table->unsignedInteger('attempt_number')->default(1);
            $table->string('action', 40);
            $table->string('outcome', 40)->default('pending');

            $table->string('provider_reference', 255)->nullable();
            $table->json('request_data')->nullable();
            $table->json('response_data')->nullable();
            $table->text('error_message')->nullable();

            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();

            $table->timestamps();

            $table->index(['redemption_id', 'attempt_number'], 'dvra_redemption_attempt_idx');
            $table->index(['action', 'outcome'], 'dvra_action_outcome_idx');
        });
        }

        $existingAttemptIndexes = collect(DB::select('SHOW INDEX FROM data_voucher_redemption_attempts'))
            ->pluck('Key_name')->unique()->all();

        if (!in_array('dvra_redemption_attempt_idx', $existingAttemptIndexes, true)) {
            Schema::table('data_voucher_redemption_attempts', function (Blueprint $table) {
                $table->index(['redemption_id', 'attempt_number'], 'dvra_redemption_attempt_idx');
            });
        }

        if (!in_array('dvra_action_outcome_idx', $existingAttemptIndexes, true)) {
            Schema::table('data_voucher_redemption_attempts', function (Blueprint $table) {
                $table->index(['action', 'outcome'], 'dvra_action_outcome_idx');
            });
        }

        if (!Schema::hasTable('whatsapp_conversations')) {
        Schema::create('whatsapp_conversations', function (Blueprint $table) {
            $table->id();

            $table->string('wa_id', 64)->unique();
            $table->string('phone_number', 30)->nullable();

            $table->string('state', 40)->default('awaiting_pin')->index();

            $table->foreignId('current_voucher_id')
                ->nullable()
                ->constrained('data_vouchers')
                ->nullOnDelete();

            $table->string('recipient_phone', 30)->nullable();

            // Store conversation state only; never store a raw voucher PIN here.
            $table->json('context')->nullable();

            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();

            $table->timestamps();
        });
        }

        if (!Schema::hasTable('whatsapp_webhook_events')) {
        Schema::create('whatsapp_webhook_events', function (Blueprint $table) {
            $table->id();

            $table->string('event_key', 191)->unique();
            $table->string('message_id', 191)->nullable()->unique();
            $table->string('event_name', 100)->index();
            $table->string('wa_id', 64)->nullable()->index();

            $table->string('status', 30)->default('received')->index();
            $table->unsignedSmallInteger('attempts')->default(0);

            // Incoming message text must be redacted before payload is stored.
            $table->json('payload')->nullable();

            $table->text('last_error')->nullable();

            $table->timestamp('received_at')->nullable();
            $table->timestamp('last_attempt_at')->nullable();
            $table->timestamp('processed_at')->nullable();

            $table->timestamps();
        });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_webhook_events');
        Schema::dropIfExists('whatsapp_conversations');
        Schema::dropIfExists('data_voucher_redemption_attempts');
        Schema::dropIfExists('data_voucher_redemptions');
    }
};
