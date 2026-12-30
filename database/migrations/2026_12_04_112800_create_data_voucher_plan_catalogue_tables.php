<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_voucher_plans', function (Blueprint $table) {
            $table->id();
            $table->string('network', 80);
            $table->string('plan_name', 150);
            $table->string('validity', 100);
            $table->text('description')->nullable();
            $table->char('plan_key', 64)->unique();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['network', 'is_active']);
        });

        Schema::create('data_voucher_supplier_plan_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')
                ->constrained('data_voucher_suppliers')->restrictOnDelete();
            $table->foreignId('plan_id')
                ->constrained('data_voucher_plans')->restrictOnDelete();
            $table->string('supplier_code', 80);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(
                ['supplier_id', 'plan_id'],
                'dv_supplier_plan_unique'
            );
            $table->index(['supplier_id', 'is_active']);
        });

        Schema::table('data_voucher_products', function (Blueprint $table) {
            $table->foreignId('plan_id')->nullable()
                ->after('id')
                ->constrained('data_voucher_plans')->nullOnDelete();
        });

        // Preserve existing products and link each to its reusable plan.
        DB::table('data_voucher_products')
            ->select(['id', 'network', 'plan_name', 'validity', 'description', 'created_by'])
            ->orderBy('id')
            ->chunk(200, function ($products) {
                foreach ($products as $product) {
                    $network = trim($product->network);
                    $planName = trim($product->plan_name);
                    $validity = trim((string) ($product->validity ?? ''));

                    $key = hash('sha256', mb_strtolower(
                        $network . '|' . $planName . '|' . $validity
                    ));

                    $planId = DB::table('data_voucher_plans')
                        ->where('plan_key', $key)
                        ->value('id');

                    if (!$planId) {
                        $planId = DB::table('data_voucher_plans')->insertGetId([
                            'network' => $network,
                            'plan_name' => $planName,
                            'validity' => $validity !== '' ? $validity : 'Not specified',
                            'description' => $product->description,
                            'plan_key' => $key,
                            'is_active' => true,
                            'created_by' => $product->created_by,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }

                    DB::table('data_voucher_products')
                        ->where('id', $product->id)
                        ->update(['plan_id' => $planId]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('data_voucher_products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('plan_id');
        });

        Schema::dropIfExists('data_voucher_supplier_plan_codes');
        Schema::dropIfExists('data_voucher_plans');
    }
};
