<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chart_of_accounts', function (Blueprint $table) {
            $table->id();

            // Supports parent accounts and nested subaccounts.
            $table->unsignedBigInteger('parent_id')->nullable();

            $table->string('account_code', 20)->unique();
            $table->string('account_name', 150);
            $table->string('account_type', 30);
            $table->string('normal_balance', 10);

            $table->text('description')->nullable();

            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->foreign('parent_id')
                ->references('id')
                ->on('chart_of_accounts')
                ->restrictOnDelete();

            $table->index(
                ['account_type', 'is_active'],
                'coa_type_active_index'
            );

            $table->index(
                ['parent_id', 'is_active'],
                'coa_parent_active_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chart_of_accounts');
    }
};
