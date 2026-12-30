<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('airtime_to_cash_providers', function (Blueprint $table) {
            $table->json('configuration')->nullable();
            $table->unsignedSmallInteger('timeout_seconds')->default(30);
            $table->boolean('verify_ssl')->default(true);
            $table->boolean('webhook_enabled')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('airtime_to_cash_providers', function (Blueprint $table) {
            $table->dropColumn([
                'configuration',
                'timeout_seconds',
                'verify_ssl',
                'webhook_enabled',
            ]);
        });
    }
};
