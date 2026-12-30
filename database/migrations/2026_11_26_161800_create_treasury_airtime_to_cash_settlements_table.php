<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('treasury_airtime_to_cash_settlements')) {
            Schema::table('treasury_airtime_to_cash_settlements', function (Blueprint $table) {
                $table->unique('settlement_reference', 'atcs_settlement_ref_uq');
                $table->unique('airtime_to_cash_transaction_id', 'atcs_atc_tx_uq');
                $table->unique('bank_transaction_id', 'atcs_bank_tx_uq');
                $table->unique('journal_entry_id', 'atcs_journal_uq');

                $table->foreign('airtime_to_cash_transaction_id', 'atcs_atc_tx_fk')
                    ->references('id')->on('airtime_to_cash_transactions')
                    ->restrictOnDelete();

                $table->foreign('bank_transaction_id', 'atcs_bank_tx_fk')
                    ->references('id')->on('treasury_bank_transactions')
                    ->restrictOnDelete();

                $table->foreign('recorded_by', 'atcs_recorded_by_fk')
                    ->references('id')->on('users')
                    ->restrictOnDelete();

                $table->foreign('verified_by', 'atcs_verified_by_fk')
                    ->references('id')->on('users')
                    ->nullOnDelete();

                $table->foreign('journal_entry_id', 'atcs_journal_fk')
                    ->references('id')->on('journal_entries')
                    ->restrictOnDelete();

                $table->index(
                    ['status', 'created_at'],
                    'atcs_status_created_idx'
                );

                $table->index(
                    ['recorded_by', 'created_at'],
                    'atcs_recorder_created_idx'
                );
            });

            return;
        }

        Schema::create('treasury_airtime_to_cash_settlements', function (Blueprint $table) {
            $table->id();

            $table->string('settlement_reference', 100);
            $table->unsignedBigInteger('airtime_to_cash_transaction_id');
            $table->unsignedBigInteger('bank_transaction_id')->nullable();

            $table->decimal('expected_amount', 20, 2);
            $table->decimal('received_amount', 20, 2)->nullable();
            $table->string('currency', 3)->default('NGN');
            $table->string('status', 20)->default('pending');

            $table->string('evidence_path', 500)->nullable();
            $table->text('verification_note')->nullable();

            $table->unsignedBigInteger('recorded_by');
            $table->unsignedBigInteger('verified_by')->nullable();
            $table->dateTime('verified_at')->nullable();
            $table->unsignedBigInteger('journal_entry_id')->nullable();

            $table->timestamps();

            $table->unique('settlement_reference', 'atcs_settlement_ref_uq');
            $table->unique('airtime_to_cash_transaction_id', 'atcs_atc_tx_uq');
            $table->unique('bank_transaction_id', 'atcs_bank_tx_uq');
            $table->unique('journal_entry_id', 'atcs_journal_uq');

            $table->foreign('airtime_to_cash_transaction_id', 'atcs_atc_tx_fk')
                ->references('id')->on('airtime_to_cash_transactions')
                ->restrictOnDelete();

            $table->foreign('bank_transaction_id', 'atcs_bank_tx_fk')
                ->references('id')->on('treasury_bank_transactions')
                ->restrictOnDelete();

            $table->foreign('recorded_by', 'atcs_recorded_by_fk')
                ->references('id')->on('users')
                ->restrictOnDelete();

            $table->foreign('verified_by', 'atcs_verified_by_fk')
                ->references('id')->on('users')
                ->nullOnDelete();

            $table->foreign('journal_entry_id', 'atcs_journal_fk')
                ->references('id')->on('journal_entries')
                ->restrictOnDelete();

            $table->index(
                ['status', 'created_at'],
                'atcs_status_created_idx'
            );

            $table->index(
                ['recorded_by', 'created_at'],
                'atcs_recorder_created_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treasury_airtime_to_cash_settlements');
    }
};
