<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('virtual_accounts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('provider', 50)->default('paystack');

            // Paystack customer information.
            $table->unsignedBigInteger('provider_customer_id')->nullable();
            $table->string('customer_code')->nullable();

            // Dedicated virtual account information.
            $table->unsignedBigInteger('provider_account_id')->nullable();
            $table->string('account_name')->nullable();
            $table->string('account_number', 30)->nullable();
            $table->string('bank_name')->nullable();
            $table->string('bank_code', 20)->nullable();
            $table->string('bank_slug')->nullable();

            $table->string('currency', 10)->default('NGN');

            /*
             * pending:
             *   DVA request has been started.
             *
             * active:
             *   Paystack has successfully assigned the DVA.
             *
             * failed:
             *   Assignment failed.
             *
             * inactive:
             *   Account was previously active but is no longer active.
             */
            $table->string('status', 30)->default('pending');

            $table->string('provider_reference')->nullable();

            $table->json('metadata')->nullable();

            $table->timestamp('assigned_at')->nullable();

            $table->timestamps();

            $table->unique(
                ['user_id', 'provider'],
                'virtual_accounts_user_provider_unique'
            );

            $table->unique(
                'account_number',
                'virtual_accounts_account_number_unique'
            );

            $table->index('customer_code');
            $table->index('provider_account_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('virtual_accounts');
    }
};