<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historical_reconciliation_batches', function (Blueprint $table) {
            $table->id();
            $table->string('batch_reference', 100);
            $table->unique('batch_reference', 'hrb_batch_reference_unique');
            $table->string('title', 191);
            $table->text('description')->nullable();
            $table->string('correction_category', 50);
            $table->string('status', 40)->default('draft');
            $table->char('currency', 3)->default('NGN');
            $table->unsignedInteger('item_count')->default(0);

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('reconciled_at')->nullable();

            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['correction_category', 'status'], 'hrb_category_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historical_reconciliation_batches');
    }
};
