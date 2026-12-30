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
        Schema::create('airtime_transactions', function (Blueprint $table) {

            $table->id();

            /*
            |--------------------------------------------------------------------------
            | Customer
            |--------------------------------------------------------------------------
            */

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();


            /*
            |--------------------------------------------------------------------------
            | Transaction Information
            |--------------------------------------------------------------------------
            */

            $table->string('reference')->unique();

            $table->string('network');

            $table->string('phone_number');

            $table->decimal('amount', 15, 2);


            /*
            |--------------------------------------------------------------------------
            | Commission / Profit
            |--------------------------------------------------------------------------
            */

            $table->decimal('commission', 15, 2)
                ->default(0);

            $table->decimal('platform_profit', 15, 2)
                ->default(0);


            /*
            |--------------------------------------------------------------------------
            | Provider Information
            |--------------------------------------------------------------------------
            */

            $table->string('provider_reference')
                ->nullable();

            $table->string('provider')
                ->nullable();


            /*
            |--------------------------------------------------------------------------
            | Transaction Status
            |--------------------------------------------------------------------------
            */

            $table->enum('status', [
                'pending',
                'successful',
                'failed',
                'reversed',
            ])->default('pending');


            /*
            |--------------------------------------------------------------------------
            | Response
            |--------------------------------------------------------------------------
            */

            $table->text('provider_response')
                ->nullable();


            $table->timestamps();

            $table->index('user_id');
            $table->index('status');
            $table->index('network');
            $table->index('phone_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('airtime_transactions');
    }
};