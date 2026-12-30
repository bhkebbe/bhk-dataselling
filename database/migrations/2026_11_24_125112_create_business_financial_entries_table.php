<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_financial_entries', function (Blueprint $table) {
            $table->id();

            // Original service transaction
            $table->string('source_type', 60);
            $table->unsignedBigInteger('source_id');
            $table->string('source_reference')->unique();

            // Customer or agent responsible for the purchase
            $table->foreignId('user_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->string('actor_role', 30)->nullable();

            // Service and provider identification
            $table->string('service_code', 60);
            $table->string('provider_code', 100)->nullable();
            $table->string('provider_reference')->nullable();

            // Financial amounts
            $table->decimal('sales_amount', 15, 2);
            $table->decimal('provider_cost', 15, 2)->nullable();
            $table->decimal('agent_commission', 15, 2)->default(0);
            $table->decimal('gross_profit', 15, 2)->nullable();
            $table->decimal('net_profit', 15, 2)->nullable();

            // Cost audit information
            $table->string('cost_source', 50)->nullable();
            $table->string('currency', 3)->default('NGN');

            // Only confirmed transactions are initially recorded.
            // Reversals and adjustments can be recorded later.
            $table->string('status', 30)->default('successful');
            $table->timestamp('occurred_at');
            $table->timestamp('reversed_at')->nullable();

            // Additional source and reconciliation information
            $table->json('metadata')->nullable();

            $table->timestamps();

            // Prevent duplicate accounting for one source transaction
            $table->unique(
                ['source_type', 'source_id'],
                'business_financial_source_unique'
            );

            $table->index('user_id');
            $table->index('service_code');
            $table->index('provider_code');
            $table->index('status');
            $table->index('occurred_at');
            $table->index(['service_code', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_financial_entries');
    }
};
