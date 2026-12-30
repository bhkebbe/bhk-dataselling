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
        Schema::create('wallets', function (Blueprint $table) {

            $table->id();

            /*
            |--------------------------------------------------------------------------
            | Wallet Owner
            |--------------------------------------------------------------------------
            */

            $table->foreignId('user_id')
                ->unique()
                ->constrained()
                ->cascadeOnDelete();


            /*
            |--------------------------------------------------------------------------
            | Balance
            |--------------------------------------------------------------------------
            |
            | DECIMAL is used instead of FLOAT because this is money.
            |
            */

            $table->decimal('balance', 15, 2)
                ->default(0);


            /*
            |--------------------------------------------------------------------------
            | Wallet Status
            |--------------------------------------------------------------------------
            */

            $table->enum('status', [
                'active',
                'suspended',
                'locked',
            ])->default('active');


            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wallets');
    }
};