<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treasury_bank_accounts', function (Blueprint $table) {
            $table->id();

            $table->string('bank_name', 150);
            $table->string('account_name', 150);

            // Store encrypted account number through an encrypted model cast.
            $table->text('account_number_encrypted')->nullable();
            $table->char('account_number_last4', 4)->nullable();

            $table->string('account_type', 30)->nullable();
            $table->string('currency', 3)->default('NGN');

            $table->foreignId('chart_of_account_id')
                ->unique()
                ->constrained('chart_of_accounts')
                ->restrictOnDelete();


            $table->boolean('is_primary')->default(false);
            $table->boolean('is_active')->default(true);

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(
                ['is_active', 'currency'],
                'treasury_bank_active_currency_index'
            );
});
    }

    public function down(): void
    {
        Schema::dropIfExists('treasury_bank_accounts');
    }
};
