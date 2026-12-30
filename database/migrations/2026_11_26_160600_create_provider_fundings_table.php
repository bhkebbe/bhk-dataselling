<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_fundings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('api_provider_id')
                ->constrained('api_providers')
                ->restrictOnDelete();

            $table->foreignId('bank_account_id')
                ->constrained('treasury_bank_accounts')
                ->restrictOnDelete();

            $table->decimal('transferred_amount', 20, 2);
            $table->decimal('credited_amount', 20, 2)->nullable();

            $table->string('currency', 3)->default('NGN');

            $table->dateTime('funding_date');

            $table->string('transfer_reference', 150);
            $table->string('provider_reference', 150)->nullable();

            $table->string('evidence_path', 500)->nullable();

            $table->string('verification_status', 20)
                ->default('pending');

            $table->text('verification_note')->nullable();

            $table->foreignId('recorded_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->dateTime('verified_at')->nullable();

            $table->foreignId('journal_entry_id')
                ->nullable()
                ->unique()
                ->constrained('journal_entries')
                ->restrictOnDelete();

            $table->timestamps();

            $table->unique(
                ['bank_account_id', 'transfer_reference'],
                'provider_funding_bank_reference_unique'
            );

            $table->unique(
                ['api_provider_id', 'provider_reference'],
                'provider_funding_provider_reference_unique'
            );

            $table->index(
                ['api_provider_id', 'verification_status'],
                'provider_funding_status_index'
            );

            $table->index(
                ['funding_date', 'verification_status'],
                'provider_funding_date_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_fundings');
    }
};
