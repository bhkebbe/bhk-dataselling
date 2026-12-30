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
        Schema::create('earnings', function (Blueprint $table) {

            $table->id();

            /*
            |--------------------------------------------------------------------------
            | Agent
            |--------------------------------------------------------------------------
            */

            $table->foreignId('agent_id')
                ->constrained('users')
                ->cascadeOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Original Wallet Transaction
            |--------------------------------------------------------------------------
            |
            | Each earning comes from one successful transaction.
            |
            */

            $table->foreignId('wallet_transaction_id')
                ->constrained('wallet_transactions')
                ->cascadeOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Transaction Information
            |--------------------------------------------------------------------------
            */

            $table->string('reference')->unique();

            $table->string('category');

            /*
            |--------------------------------------------------------------------------
            | Original Transaction Amount
            |--------------------------------------------------------------------------
            */

            $table->decimal('transaction_amount', 15, 2);

            /*
            |--------------------------------------------------------------------------
            | Commission Rate Used
            |--------------------------------------------------------------------------
            |
            | We save the rate here so historical earnings don't change
            | when the administrator changes the commission setting later.
            |
            */

            $table->decimal('commission_rate', 5, 2);

            /*
            |--------------------------------------------------------------------------
            | Commission Amount
            |--------------------------------------------------------------------------
            */

            $table->decimal('commission_amount', 15, 2);

            /*
            |--------------------------------------------------------------------------
            | Status
            |--------------------------------------------------------------------------
            */

            $table->enum('status', [
                'pending',
                'successful',
                'reversed',
            ])->default('successful');

            /*
            |--------------------------------------------------------------------------
            | Description
            |--------------------------------------------------------------------------
            */

            $table->text('description')->nullable();

            $table->timestamps();

            /*
            |--------------------------------------------------------------------------
            | Indexes
            |--------------------------------------------------------------------------
            */

            $table->index('agent_id');
            $table->index('wallet_transaction_id');
            $table->index('category');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('earnings');
    }
};