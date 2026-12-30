<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treasury_settings', function (Blueprint $table) {
            $table->id();

            $table->string('setting_key', 100)->unique();
            $table->longText('setting_value')->nullable();

            $table->string('value_type', 30)->default('string');
            $table->string('description', 255)->nullable();

            $table->boolean('is_sensitive')->default(false);

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treasury_settings');
    }
};
