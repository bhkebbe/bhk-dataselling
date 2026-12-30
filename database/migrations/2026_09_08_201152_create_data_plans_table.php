<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_plans', function (Blueprint $table) {
            $table->id();

            $table->string('provider')->default('vtu.ng');

            $table->string('variation_id');

            $table->string('network');

            $table->string('network_code');

            $table->string('plan_name');

            $table->decimal('provider_price', 15, 2);

$table->decimal('selling_price', 15, 2)->default(0);

            $table->decimal('commission_rate', 5, 2)->default(0);

            $table->decimal('commission_amount', 15, 2)->default(0);

            $table->enum('status', [
                'active',
                'inactive',
            ])->default('active');

            $table->string('availability')->nullable();

            $table->timestamps();

            $table->unique([
                'provider',
                'variation_id',
            ]);

            $table->index('network_code');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_plans');
    }
};