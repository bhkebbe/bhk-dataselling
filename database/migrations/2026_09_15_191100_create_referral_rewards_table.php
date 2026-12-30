<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referral_rewards', function (Blueprint $table) {
            $table->id();

            // The user who receives the referral reward.
            $table->foreignId('referrer_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // The customer who was referred.
            $table->foreignId('referred_user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // The transaction that generated the reward.
            $table->string('transaction_reference')->nullable();

            // Type of transaction that generated the reward.
            $table->string('category');

            // Original transaction amount.
            $table->decimal('transaction_amount', 15, 2);

            // Referral percentage used.
            $table->decimal('reward_rate', 5, 2)->default(1.00);

            // Actual reward paid to the referrer.
            $table->decimal('reward_amount', 15, 2);

            // Wallet transaction created when the reward is paid.
            $table->foreignId('wallet_transaction_id')
                ->nullable()
                ->constrained('wallet_transactions')
                ->nullOnDelete();

            // Prevent paying the same transaction twice.
            $table->string('reference')->unique();

            $table->enum('status', [
                'pending',
                'successful',
                'reversed',
            ])->default('successful');

            $table->text('description')->nullable();

            $table->timestamps();

            $table->index('referrer_id');
            $table->index('referred_user_id');
            $table->index('transaction_reference');
            $table->index('category');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_rewards');
    }
};