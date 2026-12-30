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
        Schema::create('electricity_transactions', function (Blueprint $table) {

            /*
            |--------------------------------------------------------------------------
            | Primary Key
            |--------------------------------------------------------------------------
            */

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

            $table->string('disco');

            $table->string('meter_number');

            $table->enum('meter_type', [
                'prepaid',
                'postpaid',
            ]);

            $table->decimal('amount', 15, 2);


            /*
            |--------------------------------------------------------------------------
            | Customer Information
            |--------------------------------------------------------------------------
            */

            $table->string('customer_name')
                ->nullable();

            $table->string('customer_address')
                ->nullable();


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

            $table->string('provider')
                ->nullable();

            $table->string('provider_reference')
                ->nullable();

            $table->text('token')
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
            | Provider Response
            |--------------------------------------------------------------------------
            */

            $table->text('provider_response')
                ->nullable();


            /*
            |--------------------------------------------------------------------------
            | Timestamps
            |--------------------------------------------------------------------------
            */

            $table->timestamps();


            /*
            |--------------------------------------------------------------------------
            | Indexes
            |--------------------------------------------------------------------------
            */

            $table->index('user_id');

            $table->index('status');

            $table->index('disco');

            $table->index('meter_number');

            $table->index('meter_type');

        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('electricity_transactions');
    }
};
