<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treasury_transfer_beneficiaries', function (Blueprint $table) {
            $table->id();

            $table->string('recipient_type', 20);
            // bank, wallet

            $table->string('beneficiary_name', 150);
            $table->string('institution_name', 150)->nullable();

            $table->text('account_number_encrypted')->nullable();
            $table->char('account_number_last4', 4)->nullable();
            $table->string('bank_code', 30)->nullable();

            $table->string('wallet_provider', 100)->nullable();
            $table->text('wallet_identifier_encrypted')->nullable();
            $table->string('wallet_identifier_last4', 20)->nullable();

            $table->string('currency', 3)->default('NGN');
            $table->string('verification_status', 20)->default('pending');
            $table->boolean('is_active')->default(true);

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('verified_at')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(
                ['recipient_type', 'is_active'],
                'treasury_beneficiary_type_active_index'
            );

            $table->index(
                ['verification_status', 'is_active'],
                'treasury_beneficiary_verification_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treasury_transfer_beneficiaries');
    }
};
