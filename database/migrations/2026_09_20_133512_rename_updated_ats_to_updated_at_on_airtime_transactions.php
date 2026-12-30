<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasOldColumn = Schema::hasColumn(
            'airtime_transactions',
            'updated_ats'
        );

        $hasNewColumn = Schema::hasColumn(
            'airtime_transactions',
            'updated_at'
        );

        /*
        |--------------------------------------------------------------------------
        | Nothing to do
        |--------------------------------------------------------------------------
        */

        if (!$hasOldColumn && $hasNewColumn) {
            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Rename old column
        |--------------------------------------------------------------------------
        */

        if ($hasOldColumn) {
            DB::statement(
                'ALTER TABLE `airtime_transactions`
                 CHANGE `updated_ats` `updated_at`
                 TIMESTAMP NULL'
            );
        }
    }

    public function down(): void
    {
        $hasOldColumn = Schema::hasColumn(
            'airtime_transactions',
            'updated_ats'
        );

        $hasNewColumn = Schema::hasColumn(
            'airtime_transactions',
            'updated_at'
        );

        if (!$hasOldColumn && $hasNewColumn) {
            DB::statement(
                'ALTER TABLE `airtime_transactions`
                 CHANGE `updated_at` `updated_ats`
                 TIMESTAMP NULL'
            );
        }
    }
};