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
        Schema::create('epin_transactions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('reference')->unique();

            $table->string('exam_type');
            $table->string('product');

            $table->decimal('amount', 12, 2);
            $table->unsignedInteger('quantity')->default(1);

            $table->decimal('commission', 12, 2)->default(0);
            $table->decimal('platform_profit', 12, 2)->default(0);

            $table->string('provider')->nullable();
            $table->string('provider_reference')->nullable();

            $table->string('status')->default('pending');

            $table->text('pin')->nullable();
            $table->text('provider_response')->nullable();

            $table->timestamps();

            $table->index('status');
            $table->index('exam_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('epin_transactions');
    }
};