<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();

            $table->string('entry_number', 50)->unique();
            $table->string('event_type', 50);

            // Polymorphic source reference to existing BHK records.
            $table->string('source_type', 100)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();

            $table->string('reference', 100)->unique();
            $table->text('description');

            $table->dateTime('transaction_date');
            $table->string('currency', 3)->default('NGN');

            $table->string('status', 20)->default('draft');

            $table->foreignId('posted_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->dateTime('posted_at')->nullable();

            // Links reversal entries to their original journal.
            $table->unsignedBigInteger('reversal_of_id')->nullable();

            $table->timestamps();

            $table->foreign('reversal_of_id')
                ->references('id')
                ->on('journal_entries')
                ->restrictOnDelete();

            // Allow at most one full reversal for each original journal.
            $table->unique('reversal_of_id', 'journal_reversal_once_unique');

            $table->index(
                ['source_type', 'source_id'],
                'journal_source_index'
            );

            $table->index(
                ['event_type', 'status'],
                'journal_event_status_index'
            );

            $table->index(
                ['transaction_date', 'status'],
                'journal_date_status_index'
            );

            $table->index('posted_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_entries');
    }
};
