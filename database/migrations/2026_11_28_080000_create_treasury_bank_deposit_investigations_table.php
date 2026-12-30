<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('treasury_bank_deposit_investigations')) {
            Schema::create('treasury_bank_deposit_investigations', function (Blueprint $table) {
                $table->id();

                $table->foreignId('bank_deposit_id')
                    ->unique('tbdi_deposit_uq')
                    ->constrained('treasury_bank_deposits', 'id', 'tbdi_deposit_fk')
                    ->restrictOnDelete();

                $table->string('status', 20)->default('open');
                $table->text('decision')->nullable();

                $table->foreignId('opened_by')
                    ->constrained('users', 'id', 'tbdi_opened_by_fk')
                    ->restrictOnDelete();

                $table->foreignId('reviewed_by')
                    ->nullable()
                    ->constrained('users', 'id', 'tbdi_reviewed_by_fk')
                    ->nullOnDelete();

                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();

                $table->index(['status', 'created_at'], 'tbdi_status_created_idx');
            });
        }

        if (!Schema::hasTable('treasury_bank_deposit_investigation_entries')) {
            Schema::create('treasury_bank_deposit_investigation_entries', function (Blueprint $table) {
                $table->id();

                $table->unsignedBigInteger('investigation_id');
                $table->string('action', 40);
                $table->text('note')->nullable();
                $table->string('evidence_path', 500)->nullable();
                $table->string('evidence_sha256', 64)->nullable();
                $table->json('metadata')->nullable();
                $table->unsignedBigInteger('created_by');
                $table->timestamp('created_at')->useCurrent();

                $table->index(['investigation_id', 'created_at'], 'tbdie_inv_created_idx');
                $table->index('created_by', 'tbdie_created_by_idx');

                $table->foreign('investigation_id', 'tbdie_investigation_fk')
                    ->references('id')
                    ->on('treasury_bank_deposit_investigations')
                    ->restrictOnDelete();

                $table->foreign('created_by', 'tbdie_created_by_fk')
                    ->references('id')
                    ->on('users')
                    ->restrictOnDelete();
            });
        } else {
            $foreignKeys = \Illuminate\Support\Facades\DB::select(
                'SELECT COLUMN_NAME
                 FROM information_schema.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = DATABASE()
                 AND TABLE_NAME = ?
                 AND REFERENCED_TABLE_NAME IS NOT NULL',
                ['treasury_bank_deposit_investigation_entries']
            );

            $foreignKeyColumns = array_map(
                fn ($row) => $row->COLUMN_NAME,
                $foreignKeys
            );

            $indexes = \Illuminate\Support\Facades\DB::select(
                'SHOW INDEX FROM treasury_bank_deposit_investigation_entries'
            );

            $indexNames = array_unique(array_map(
                fn ($row) => $row->Key_name,
                $indexes
            ));

            Schema::table('treasury_bank_deposit_investigation_entries', function (Blueprint $table) use ($foreignKeyColumns, $indexNames) {
                if (!in_array('investigation_id', $foreignKeyColumns, true)) {
                    $table->foreign('investigation_id', 'tbdie_investigation_fk')
                        ->references('id')
                        ->on('treasury_bank_deposit_investigations')
                        ->restrictOnDelete();
                }

                if (!in_array('created_by', $foreignKeyColumns, true)) {
                    $table->foreign('created_by', 'tbdie_created_by_fk')
                        ->references('id')
                        ->on('users')
                        ->restrictOnDelete();
                }

                if (!in_array('tbdie_inv_created_idx', $indexNames, true)) {
                    $table->index(['investigation_id', 'created_at'], 'tbdie_inv_created_idx');
                }

                if (!in_array('tbdie_created_by_idx', $indexNames, true)) {
                    $table->index('created_by', 'tbdie_created_by_idx');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('treasury_bank_deposit_investigation_entries');
        Schema::dropIfExists('treasury_bank_deposit_investigations');
    }
};
