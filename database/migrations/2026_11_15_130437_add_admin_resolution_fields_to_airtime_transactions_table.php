<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('airtime_transactions', function (Blueprint $table) {
            $table->foreignId('resolved_by')
                ->nullable()
                ->after('status')
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('resolved_at')->nullable();

            $table->text('resolution_note')->nullable();

            $table->string('refund_reference')
                ->nullable()
                ->unique();
        });
    }

    public function down(): void
    {
        Schema::table('airtime_transactions', function (Blueprint $table) {
            $table->dropForeign(['resolved_by']);
            $table->dropUnique(['refund_reference']);

            $table->dropColumn([
                'resolved_by',
                'resolved_at',
                'resolution_note',
                'refund_reference',
            ]);
        });
    }
};