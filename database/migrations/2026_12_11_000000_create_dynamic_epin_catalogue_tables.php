<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('epin_exam_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('code', 30)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('archived_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('epin_product_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('code', 50)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('archived_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('epin_products', function (Blueprint $table) {
            $table->foreignId('epin_exam_type_id')
                ->nullable()
                ->after('exam_type')
                ->constrained('epin_exam_types')
                ->restrictOnDelete();

            $table->foreignId('epin_product_type_id')
                ->nullable()
                ->after('epin_exam_type_id')
                ->constrained('epin_product_types')
                ->restrictOnDelete();
        });

        $now = now();

        $examTypes = [
            ['name' => 'WAEC', 'code' => 'WAEC', 'sort_order' => 1],
            ['name' => 'NECO', 'code' => 'NECO', 'sort_order' => 2],
            ['name' => 'JAMB', 'code' => 'JAMB', 'sort_order' => 3],
            ['name' => 'NABTEB', 'code' => 'NABTEB', 'sort_order' => 4],
        ];

        foreach ($examTypes as $examType) {
            DB::table('epin_exam_types')->updateOrInsert(
                ['code' => $examType['code']],
                [
                    'name' => $examType['name'],
                    'is_active' => true,
                    'sort_order' => $examType['sort_order'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }

        DB::table('epin_product_types')->updateOrInsert(
            ['code' => 'LEGACY_PRODUCT'],
            [
                'name' => 'Legacy Product',
                'description' => 'Temporary classification for products that existed before dynamic product types.',
                'is_active' => true,
                'sort_order' => 999,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        $legacyProductTypeId = DB::table('epin_product_types')
            ->where('code', 'LEGACY_PRODUCT')
            ->value('id');

        foreach ($examTypes as $examType) {
            $examTypeId = DB::table('epin_exam_types')
                ->where('code', $examType['code'])
                ->value('id');

            DB::table('epin_products')
                ->whereRaw('UPPER(exam_type) = ?', [$examType['code']])
                ->update([
                    'epin_exam_type_id' => $examTypeId,
                    'epin_product_type_id' => $legacyProductTypeId,
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('epin_products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('epin_product_type_id');
            $table->dropConstrainedForeignId('epin_exam_type_id');
        });

        Schema::dropIfExists('epin_product_types');
        Schema::dropIfExists('epin_exam_types');
    }
};
