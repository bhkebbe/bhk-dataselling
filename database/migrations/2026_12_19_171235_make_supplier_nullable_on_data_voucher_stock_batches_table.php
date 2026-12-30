<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_voucher_stock_batches', function (Blueprint $table) {
            $table->unsignedBigInteger('supplier_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        $internalBatchesExist = DB::table('data_voucher_stock_batches')
            ->whereNull('supplier_id')
            ->exists();

        if ($internalBatchesExist) {
            throw new RuntimeException(
                'Cannot reverse this migration: internal voucher batches have no supplier.'
            );
        }

        Schema::table('data_voucher_stock_batches', function (Blueprint $table) {
            $table->unsignedBigInteger('supplier_id')->nullable(false)->change();
        });
    }
};
