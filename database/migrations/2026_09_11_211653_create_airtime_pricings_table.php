<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('airtime_pricings', function (Blueprint $table) {
            $table->id();

            $table->string('network');
            $table->string('network_code');

            $table->decimal('discount_rate', 5, 2)->default(0);

            $table->boolean('status')->default(true);

            $table->timestamps();

            $table->unique('network_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('airtime_pricings');
    }
};