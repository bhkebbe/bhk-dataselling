<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('airtime_to_cash_settings', function (Blueprint $table) {
            $table->id();
            $table->string('network', 20)->unique();
            $table->boolean('is_enabled')->default(true);
            $table->decimal('customer_rate', 8, 4)->default(95);
            $table->decimal('minimum_amount', 15, 2)->default(100);
            $table->decimal('maximum_amount', 15, 2)->default(100000);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('airtime_to_cash_settings');
    }
};