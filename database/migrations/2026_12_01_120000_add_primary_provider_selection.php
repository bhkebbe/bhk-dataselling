<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('api_provider_services', function (Blueprint $table) {
            $table->boolean('is_primary')
                ->default(false)
                ->after('priority');

            $table->string('primary_scope', 110)
                ->nullable()
                ->unique('api_provider_services_primary_scope_unique')
                ->after('is_primary');
        });
    }

    public function down(): void
    {
        Schema::table('api_provider_services', function (Blueprint $table) {
            $table->dropUnique('api_provider_services_primary_scope_unique');
            $table->dropColumn(['primary_scope', 'is_primary']);
        });
    }
};
