<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('data_voucher_provider_fund_reservations')) {
            Schema::create('data_voucher_provider_fund_reservations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('api_provider_id');
                $table->unsignedBigInteger('data_voucher_redemption_id');
                $table->unsignedBigInteger('balance_snapshot_id');
                $table->decimal('reserved_amount', 20, 2);
                $table->char('currency', 3)->default('NGN');
                $table->string('status', 20)->default('active');
                $table->string('provider_reference', 255)->nullable();
                $table->timestamp('reserved_at')->nullable();
                $table->timestamp('released_at')->nullable();
                $table->timestamp('consumed_at')->nullable();
                $table->text('resolution_note')->nullable();
                $table->timestamps();
            });
        }

        $tableName = 'data_voucher_provider_fund_reservations';

        $hasForeignKey = function (string $column) use ($tableName): bool {
            return DB::table('information_schema.KEY_COLUMN_USAGE')
                ->where('TABLE_SCHEMA', DB::getDatabaseName())
                ->where('TABLE_NAME', $tableName)
                ->where('COLUMN_NAME', $column)
                ->whereNotNull('REFERENCED_TABLE_NAME')
                ->exists();
        };

        $hasIndex = function (string $name) use ($tableName): bool {
            return collect(DB::select("SHOW INDEX FROM `{$tableName}`"))
                ->contains(fn ($index) => $index->Key_name === $name);
        };

        $hasUniqueIndex = function (string $column) use ($tableName): bool {
            return collect(DB::select("SHOW INDEX FROM `{$tableName}`"))
                ->contains(fn ($index) =>
                    $index->Column_name === $column &&
                    (int) $index->Non_unique === 0
                );
        };

        Schema::table($tableName, function (Blueprint $table) use (
            $hasForeignKey,
            $hasIndex,
            $hasUniqueIndex
        ) {
            if (!$hasForeignKey('api_provider_id')) {
                $table->foreign('api_provider_id', 'dvpfr_provider_fk')
                    ->references('id')->on('api_providers')->restrictOnDelete();
            }

            if (!$hasForeignKey('data_voucher_redemption_id')) {
                $table->foreign('data_voucher_redemption_id', 'dvpfr_redemption_fk')
                    ->references('id')->on('data_voucher_redemptions')->restrictOnDelete();
            }

            if (!$hasForeignKey('balance_snapshot_id')) {
                $table->foreign('balance_snapshot_id', 'dvpfr_snapshot_fk')
                    ->references('id')->on('provider_balance_snapshots')->restrictOnDelete();
            }

            if (!$hasUniqueIndex('data_voucher_redemption_id')) {
                $table->unique('data_voucher_redemption_id', 'dvpfr_redemption_unique');
            }

            if (!$hasIndex('dvpfr_provider_status_idx')) {
                $table->index(
                    ['api_provider_id', 'status'],
                    'dvpfr_provider_status_idx'
                );
            }

            if (!$hasIndex('dvpfr_status_reserved_idx')) {
                $table->index(
                    ['status', 'reserved_at'],
                    'dvpfr_status_reserved_idx'
                );
            }
        });
    }

    public function down(): void
    {
        // Intentionally non-destructive: preserve provider reservation records.
    }
};
