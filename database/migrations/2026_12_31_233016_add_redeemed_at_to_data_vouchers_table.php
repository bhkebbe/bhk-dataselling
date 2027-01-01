<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('data_vouchers', 'redeemed_at')) {
            Schema::table('data_vouchers', function (Blueprint $table) {
                $table->timestamp('redeemed_at')
                    ->nullable()
                    ->after('sold_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('data_vouchers', 'redeemed_at')) {
            Schema::table('data_vouchers', function (Blueprint $table) {
                $table->dropColumn('redeemed_at');
            });
        }
    }
};
