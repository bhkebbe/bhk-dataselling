<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_plans', function (Blueprint $table) {
            $table->string('validity', 100)->nullable()->after('plan_name');
        });

        Schema::table('data_transactions', function (Blueprint $table) {
            $table->string('plan_validity', 100)->nullable()->after('plan');
        });
    }

    public function down(): void
    {
        Schema::table('data_transactions', function (Blueprint $table) {
            $table->dropColumn('plan_validity');
        });

        Schema::table('data_plans', function (Blueprint $table) {
            $table->dropColumn('validity');
        });
    }
};
