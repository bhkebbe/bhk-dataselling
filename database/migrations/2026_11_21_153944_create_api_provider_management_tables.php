<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_providers', function (Blueprint $table) {
            $table->id();

            // Provider identity
            $table->string('name', 100);
            $table->string('code', 50)->unique();
            $table->text('description')->nullable();

            // API connection
            $table->text('api_base_url')->nullable();
            $table->string('auth_type', 50)->default('token');

            // Credentials will be encrypted by the Eloquent model
            $table->text('credentials')->nullable();
            $table->text('configuration')->nullable();

            // Provider availability
            $table->boolean('is_enabled')->default(false);

            // Health monitoring
            $table->enum('health_status', [
                'unknown',
                'healthy',
                'degraded',
                'unavailable',
            ])->default('unknown');

            $table->timestamp('last_health_check_at')->nullable();
            $table->unsignedInteger('consecutive_failures')->default(0);
            $table->unsignedInteger('average_response_ms')->nullable();
            $table->text('last_error')->nullable();

            $table->timestamps();

            $table->index(['is_enabled', 'health_status']);
        });

        Schema::create('api_provider_services', function (Blueprint $table) {
            $table->id();

            $table->foreignId('provider_id')
                ->constrained('api_providers')
                ->restrictOnDelete();

            // airtime, data, electricity, cable, epin, etc.
            $table->string('service_code', 50);

            // Optional network restriction
            $table->string('network_code', 50)->default('');

            $table->boolean('is_enabled')->default(false);

            // Smaller priority number means higher priority
            $table->unsignedInteger('priority')->default(100);

            $table->timestamps();

            $table->unique(
                ['provider_id', 'service_code', 'network_code'],
                'api_provider_service_network_unique'
            );

            $table->index(
                ['service_code', 'is_enabled', 'priority'],
                'api_provider_service_priority_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_provider_services');
        Schema::dropIfExists('api_providers');
    }
};
