<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treasury_owner_accounts', function (Blueprint $table) {
            $table->id();

            $table->string('owner_name', 150);
            $table->string('email', 150)->nullable();
            $table->string('phone', 30)->nullable();

            $table->string('currency', 3)->default('NGN');
            $table->string('status', 20)->default('active');

            $table->text('notes')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['status', 'owner_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treasury_owner_accounts');
    }
};
