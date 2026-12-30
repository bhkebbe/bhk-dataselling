<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_transactions', function (Blueprint $table) {
            $table->string('refund_reference')->nullable();
            $table->unique(
                'refund_reference',
                'data_transactions_refund_reference_unique'
            );

            $table->foreignId('resolved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('resolved_at')->nullable();
            $table->text('resolution_note')->nullable();

            $table->index('resolved_at');
        });
    }

    public function down(): void
    {
        Schema::table('data_transactions', function (Blueprint $table) {
            $table->dropForeign(['resolved_by']);
            $table->dropUnique(
                'data_transactions_refund_reference_unique'
            );
            $table->dropIndex(['resolved_at']);

            $table->dropColumn([
                'refund_reference',
                'resolved_by',
                'resolved_at',
                'resolution_note',
            ]);
        });
    }
};
