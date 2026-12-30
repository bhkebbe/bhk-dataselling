<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_transactions', function (Blueprint $table) {
            $table->decimal('provider_cost', 20, 2)->nullable()->after('amount');
        });
    }

    public function down(): void
    {
        Schema::table('data_transactions', function (Blueprint $table) {
            $table->dropColumn('provider_cost');
        });
    }
};
