<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Repair an existing table left behind by a partially failed migration.
        if (Schema::hasTable('provider_settlement_matches')) {
            $existingIndexes = array_unique(array_map(
                fn ($index) => $index->Key_name,
                DB::select('SHOW INDEX FROM provider_settlement_matches')
            ));

            Schema::table('provider_settlement_matches', function (Blueprint $table) use ($existingIndexes) {
                if (!in_array('psm_bank_status_idx', $existingIndexes, true)) {
                    $table->index(
                        ['treasury_bank_transaction_id', 'status'],
                        'psm_bank_status_idx'
                    );
                }

                if (!in_array('psm_settlement_status_idx', $existingIndexes, true)) {
                    $table->index(
                        ['provider_settlement_id', 'status'],
                        'psm_settlement_status_idx'
                    );
                }
            });

            return;
        }

        Schema::create('provider_settlement_matches', function (Blueprint $table) {
            $table->id();

            $table->foreignId('provider_settlement_id')
                ->constrained('provider_settlements')
                ->restrictOnDelete();

            $table->foreignId('treasury_bank_transaction_id')
                ->constrained('treasury_bank_transactions')
                ->restrictOnDelete();

            $table->decimal('matched_amount', 20, 2);

            $table->string('status', 30)->default('proposed');

            $table->foreignId('matched_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('matched_at')->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique(
                ['provider_settlement_id', 'treasury_bank_transaction_id'],
                'provider_settlement_bank_match_unique'
            );

            $table->index(
                ['treasury_bank_transaction_id', 'status'],
                'psm_bank_status_idx'
            );

            $table->index(
                ['provider_settlement_id', 'status'],
                'psm_settlement_status_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_settlement_matches');
    }
};
