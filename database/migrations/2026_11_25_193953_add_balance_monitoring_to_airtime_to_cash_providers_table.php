<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('airtime_to_cash_providers')) {
            throw new RuntimeException('The airtime_to_cash_providers table does not exist.');
        }

        Schema::table('airtime_to_cash_providers', function (Blueprint $table) {
            if (!Schema::hasColumn('airtime_to_cash_providers', 'wallet_balance')) {
                $table->decimal('wallet_balance', 18, 2)->nullable();
            }

            if (!Schema::hasColumn('airtime_to_cash_providers', 'balance_currency')) {
                $table->string('balance_currency', 10)->nullable();
            }

            if (!Schema::hasColumn('airtime_to_cash_providers', 'balance_status')) {
                $table->enum('balance_status', [
                    'unknown', 'healthy', 'low', 'unavailable', 'unsupported',
                ])->default('unknown');
            }

            if (!Schema::hasColumn('airtime_to_cash_providers', 'low_balance_threshold')) {
                $table->decimal('low_balance_threshold', 18, 2)->nullable();
            }

            if (!Schema::hasColumn('airtime_to_cash_providers', 'last_balance_check_at')) {
                $table->timestamp('last_balance_check_at')->nullable();
            }

            if (!Schema::hasColumn('airtime_to_cash_providers', 'balance_error')) {
                $table->text('balance_error')->nullable();
            }
        });

        $providerIndexes = collect(
            DB::select('SHOW INDEX FROM `airtime_to_cash_providers`')
        )->pluck('Key_name');

        if (
            !$providerIndexes->contains('airtime_to_cash_providers_balance_status_index')
            && !$providerIndexes->contains('atc_providers_balance_status_idx')
        ) {
            Schema::table('airtime_to_cash_providers', function (Blueprint $table) {
                $table->index('balance_status', 'atc_providers_balance_status_idx');
            });
        }

        if (!Schema::hasTable('airtime_to_cash_provider_balance_histories')) {
            Schema::create('airtime_to_cash_provider_balance_histories', function (Blueprint $table) {
                $table->id();

                $table->foreignId('provider_id')
                    ->constrained('airtime_to_cash_providers')
                    ->cascadeOnDelete();

                $table->decimal('balance', 18, 2)->nullable();
                $table->string('currency', 10)->nullable();

                $table->enum('status', [
                    'unknown', 'healthy', 'low', 'unavailable', 'unsupported',
                ])->default('unknown');

                $table->decimal('threshold', 18, 2)->nullable();
                $table->unsignedInteger('response_time_ms')->nullable();
                $table->text('error_message')->nullable();
                $table->timestamp('checked_at');
                $table->timestamps();
            });
        }

        $historyIndexes = collect(
            DB::select('SHOW INDEX FROM `airtime_to_cash_provider_balance_histories`')
        )->pluck('Key_name');

        if (!$historyIndexes->contains('atc_pbh_provider_checked_idx')) {
            Schema::table('airtime_to_cash_provider_balance_histories', function (Blueprint $table) {
                $table->index(
                    ['provider_id', 'checked_at'],
                    'atc_pbh_provider_checked_idx'
                );
            });
        }

        if (!$historyIndexes->contains('atc_pbh_status_idx')) {
            Schema::table('airtime_to_cash_provider_balance_histories', function (Blueprint $table) {
                $table->index('status', 'atc_pbh_status_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('airtime_to_cash_provider_balance_histories');

        if (Schema::hasTable('airtime_to_cash_providers')) {
            $indexes = collect(
                DB::select('SHOW INDEX FROM `airtime_to_cash_providers`')
            )->pluck('Key_name');

            Schema::table('airtime_to_cash_providers', function (Blueprint $table) use ($indexes) {
                if ($indexes->contains('airtime_to_cash_providers_balance_status_index')) {
                    $table->dropIndex('airtime_to_cash_providers_balance_status_index');
                } elseif ($indexes->contains('atc_providers_balance_status_idx')) {
                    $table->dropIndex('atc_providers_balance_status_idx');
                }

                foreach ([
                    'wallet_balance',
                    'balance_currency',
                    'balance_status',
                    'low_balance_threshold',
                    'last_balance_check_at',
                    'balance_error',
                ] as $column) {
                    if (Schema::hasColumn('airtime_to_cash_providers', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
