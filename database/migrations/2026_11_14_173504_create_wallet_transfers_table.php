<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallet_transfers', function (Blueprint $table) {
            $table->id();

            $table->string('reference')->unique();
            $table->string('idempotency_key', 100)->unique();

            $table->foreignId('sender_user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('recipient_user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('sender_wallet_id')
                ->constrained('wallets')
                ->restrictOnDelete();

            $table->foreignId('recipient_wallet_id')
                ->constrained('wallets')
                ->restrictOnDelete();

            $table->decimal('amount', 15, 2);

            $table->enum('status', [
                'processing',
                'completed',
                'failed',
            ])->default('processing');

            $table->string('description')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->timestamps();

            $table->index(['sender_user_id', 'created_at']);
            $table->index(['recipient_user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_transfers');
    }
};