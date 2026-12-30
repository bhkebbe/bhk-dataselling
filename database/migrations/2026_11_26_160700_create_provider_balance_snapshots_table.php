<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_balance_snapshots', function (Blueprint $table) {
            $table->id();

            $table->foreignId('api_provider_id')
                ->constrained('api_providers')
                ->restrictOnDelete();

            $table->decimal('wallet_balance', 20, 2)->nullable();
            $table->decimal('bonus_balance', 20, 2)->nullable();

            $table->string('currency', 3)->default('NGN');

            $table->string('balance_source', 20);
            $table->string('verification_status', 20)
                ->default('unverified');

            $table->boolean('is_opening_snapshot')->default(false);

            $table->string('evidence_path', 500)->nullable();
            $table->text('verification_note')->nullable();
            $table->text('error_message')->nullable();

            $table->foreignId('recorded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->dateTime('recorded_at');

            $table->timestamps();

            $table->index(
                ['api_provider_id', 'recorded_at'],
                'provider_snapshot_provider_date_index'
            );

            $table->index(
                ['verification_status', 'recorded_at'],
                'provider_snapshot_status_date_index'
            );

            $table->index('is_opening_snapshot');

            // Supports a composite foreign key that enforces provider consistency.
            $table->unique(
                ['id', 'api_provider_id'],
                'provider_snapshot_id_provider_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_balance_snapshots');
    }
};
