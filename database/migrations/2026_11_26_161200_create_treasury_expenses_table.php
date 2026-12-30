<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treasury_expenses', function (Blueprint $table) {
            $table->id();

            $table->string('expense_reference', 150)->unique();
            $table->string('category', 100);
            $table->string('description', 255);

            $table->decimal('amount', 20, 2);
            $table->string('currency', 3)->default('NGN');

            $table->date('expense_date');
            $table->string('payment_method', 30);
            $table->string('payment_reference', 150)->nullable();

            $table->foreignId('bank_account_id')
                ->nullable()
                ->constrained('treasury_bank_accounts')
                ->restrictOnDelete();

            $table->string('payee_name', 150)->nullable();
            $table->string('evidence_path', 500)->nullable();

            $table->string('status', 20)->default('pending');

            $table->foreignId('journal_entry_id')
                ->nullable()
                ->unique()
                ->constrained('journal_entries')
                ->restrictOnDelete();

            $table->foreignId('recorded_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('approved_at')->nullable();
            $table->text('approval_note')->nullable();

            $table->foreignId('reversal_of_id')
                ->nullable()
                ->constrained('treasury_expenses')
                ->restrictOnDelete();

            $table->unique(
                'reversal_of_id',
                'treasury_expenses_reversal_once_unique'
            );

            $table->timestamps();

            $table->index(['category', 'expense_date']);
            $table->index(['status', 'expense_date']);
            $table->index(['bank_account_id', 'expense_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treasury_expenses');
    }
};
