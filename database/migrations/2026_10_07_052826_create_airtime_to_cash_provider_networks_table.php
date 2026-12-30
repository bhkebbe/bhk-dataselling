<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('airtime_to_cash_provider_networks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')
                ->constrained('airtime_to_cash_providers')
                ->cascadeOnDelete();

            $table->string('network', 20);
            $table->boolean('is_enabled')->default(true);
            $table->decimal('provider_rate', 8, 4)->nullable();
            $table->decimal('provider_fee', 15, 2)->default(0);
            $table->decimal('minimum_amount', 15, 2)->nullable();
            $table->decimal('maximum_amount', 15, 2)->nullable();
            $table->json('configuration')->nullable();
            $table->timestamps();

            $table->unique(['provider_id', 'network']);
            $table->index(['network', 'is_enabled']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('airtime_to_cash_provider_networks');
    }
};