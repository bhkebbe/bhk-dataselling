<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_lines', function (Blueprint $table) {
            $table->id();

            $table->foreignId('journal_entry_id')
                ->constrained('journal_entries')
                ->restrictOnDelete();

            $table->foreignId('chart_of_account_id')
                ->constrained('chart_of_accounts')
                ->restrictOnDelete();

            $table->decimal('debit', 20, 2)->default(0);
            $table->decimal('credit', 20, 2)->default(0);

            $table->string('description', 255)->nullable();

            $table->timestamps();

            $table->index(
                ['journal_entry_id', 'chart_of_account_id'],
                'journal_lines_entry_account_index'
            );

            $table->index(
                ['chart_of_account_id', 'created_at'],
                'journal_lines_account_date_index'
            );
        });

        \Illuminate\Support\Facades\DB::statement(
            "ALTER TABLE journal_lines
             ADD CONSTRAINT journal_lines_valid_amounts_check
             CHECK (
                debit >= 0
                AND credit >= 0
                AND (
                    (debit > 0 AND credit = 0)
                    OR
                    (credit > 0 AND debit = 0)
                )
             )"
        );
    }

    public function down(): void
    {
        \Illuminate\Support\Facades\DB::statement(
            'ALTER TABLE journal_lines DROP CONSTRAINT journal_lines_valid_amounts_check'
        );

        Schema::dropIfExists('journal_lines');
    }
};
