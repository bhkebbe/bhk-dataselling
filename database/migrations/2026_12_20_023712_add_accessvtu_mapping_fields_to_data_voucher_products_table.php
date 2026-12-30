<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_voucher_products', function (Blueprint $table) {
            $table->unsignedInteger('accessvtu_variation_id')
                ->nullable()
                ->after('network_code');

            $table->decimal('accessvtu_provider_cost', 15, 2)
                ->nullable()
                ->after('accessvtu_variation_id');

            $table->unique(
                'accessvtu_variation_id',
                'data_voucher_products_accessvtu_variation_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('data_voucher_products', function (Blueprint $table) {
            $table->dropUnique(
                'data_voucher_products_accessvtu_variation_unique'
            );

            $table->dropColumn([
                'accessvtu_variation_id',
                'accessvtu_provider_cost',
            ]);
        });
    }
};
