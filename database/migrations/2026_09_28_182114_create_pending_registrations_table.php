<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pending_registrations', function (Blueprint $table) {
            $table->id();

            // Registration information
            $table->string('name');
            $table->string('email');
            $table->string('phone', 20);

            // Customer or agent
            $table->enum('role', ['customer', 'agent'])->default('customer');

            // Password is already hashed before being stored here
            $table->string('password');

            // OTP information
            $table->string('otp_hash');
            $table->enum('otp_channel', ['sms', 'email']);
            $table->timestamp('otp_expires_at');
            $table->unsignedTinyInteger('otp_attempts')->default(0);

            // Prevent repeatedly requesting OTP too quickly
            $table->timestamp('otp_sent_at')->nullable();

            $table->timestamps();

            // A pending email/phone should not have multiple
            // active registration records.
            $table->unique('email');
            $table->unique('phone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pending_registrations');
    }
};