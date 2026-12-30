<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('airtime_to_cash_providers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->boolean('is_enabled')->default(false);
            $table->unsignedInteger('priority')->default(100);
            $table->text('api_base_url')->nullable();
            $table->text('api_key')->nullable();
            $table->text('api_secret')->nullable();
            $table->text('webhook_secret')->nullable();
            $table->enum('health_status', [
                'unknown',
                'healthy',
                'degraded',
                'unavailable',
            ])->default('unknown');
            $table->timestamp('last_health_check_at')->nullable();
            $table->unsignedInteger('consecutive_failures')->default(0);
            $table->unsignedInteger('average_response_ms')->nullable();
            $table->timestamps();

            $table->index(['is_enabled', 'priority']);
            $table->index('health_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('airtime_to_cash_providers');
    }
};