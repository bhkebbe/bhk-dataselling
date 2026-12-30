<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('commission_settings', function (Blueprint $table) {

            $table->id();

            /*
            |--------------------------------------------------------------------------
            | Service Category
            |--------------------------------------------------------------------------
            |
            | Examples:
            | airtime
            | data
            | cable
            | electricity
            | epin
            |
            */

            $table->string('category')->unique();

            /*
            |--------------------------------------------------------------------------
            | Commission Rate
            |--------------------------------------------------------------------------
            |
            | Percentage commission.
            |
            | Example:
            | 3.00 = 3%
            | 2.50 = 2.5%
            |
            */

            $table->decimal('commission_rate', 5, 2)->default(0);

            /*
            |--------------------------------------------------------------------------
            | Status
            |--------------------------------------------------------------------------
            */

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            /*
            |--------------------------------------------------------------------------
            | Index
            |--------------------------------------------------------------------------
            */

            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('commission_settings');
    }
};