<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('airtime_provider_status_checks', function (Blueprint $table) {
            $table->id();

            // Original Airtime transaction identity.
            // Intentionally no cascading foreign key: preserve archived evidence.
            $table->unsignedBigInteger('airtime_transaction_id');
            $table->string('transaction_reference');
            $table->string('provider', 100);
            $table->string('provider_reference')->nullable();

            // Verification and provider transport details.
            $table->string('verification_source', 100)->nullable();
            $table->string('adapter_classification', 30)->nullable();
            $table->boolean('reference_verified')->nullable();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->boolean('http_successful')->nullable();

            // Full provider response and optional check error.
            $table->longText('provider_response')->nullable();
            $table->text('check_error')->nullable();

            $table->timestamp('checked_at');

            $table->index(
                ['airtime_transaction_id', 'checked_at'],
                'airtime_status_checks_transaction_time_index'
            );
            $table->index('transaction_reference', 'airtime_status_checks_reference_index');
            $table->index(
                ['provider', 'provider_reference'],
                'airtime_status_checks_provider_reference_index'
            );
            $table->index('checked_at', 'airtime_status_checks_checked_at_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('airtime_provider_status_checks');
    }
};
