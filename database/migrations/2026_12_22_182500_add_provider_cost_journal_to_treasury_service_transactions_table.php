<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('treasury_service_transactions', function (Blueprint $table) {
            $table->string('provider_cost_source', 50)
                ->nullable()
                ->after('provider_cost_status');

            $table->foreignId('provider_cost_journal_id')
                ->nullable()
                ->unique()
                ->after('provider_cost_source')
                ->constrained('journal_entries')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('treasury_service_transactions', function (Blueprint $table) {
            $table->dropForeign(['provider_cost_journal_id']);
            $table->dropUnique(['provider_cost_journal_id']);
            $table->dropColumn([
                'provider_cost_journal_id',
                'provider_cost_source',
            ]);
        });
    }
};
