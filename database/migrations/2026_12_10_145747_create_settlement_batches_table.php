<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settlement_batches', function (Blueprint $table) {
            $table->id();

            $table->string('provider', 50);
            $table->string('original_filename', 255);
            $table->char('file_sha256', 64);
            $table->char('currency', 3)->default('NGN');

            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();

            $table->unsignedInteger('row_count')->default(0);

            $table->decimal('gross_total', 20, 2)->default(0);
            $table->decimal('fees_total', 20, 2)->default(0);
            $table->decimal('net_total', 20, 2)->default(0);

            $table->string('status', 30)->default('imported');

            $table->foreignId('imported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('imported_at')->nullable();

            $table->json('metadata')->nullable();

            $table->timestamps();

            $table->unique(
                ['provider', 'file_sha256'],
                'settlement_batches_provider_file_unique'
            );

            $table->index(['provider', 'status']);
            $table->index(['period_start', 'period_end']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settlement_batches');
    }
};
