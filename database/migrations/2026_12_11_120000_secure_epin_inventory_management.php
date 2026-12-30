<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('epin_inventory_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('epin_product_id')
                ->constrained('epin_products')
                ->restrictOnDelete();

            $table->string('batch_reference')->unique();
            $table->string('source_format', 20)->nullable();
            $table->string('original_filename')->nullable();
            $table->unsignedInteger('quantity_received')->default(0);
            $table->unsignedInteger('quantity_imported')->default(0);
            $table->unsignedInteger('quantity_rejected')->default(0);
            $table->string('status', 30)->default('processing');
            $table->text('notes')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
        });

        Schema::table('epin_inventory', function (Blueprint $table) {
            $table->foreignId('batch_id')
                ->nullable()
                ->constrained('epin_inventory_batches')
                ->nullOnDelete();

            $table->char('pin_fingerprint', 64)->nullable()->unique();

            $table->foreignId('reserved_by_transaction_id')
                ->nullable()
                ->constrained('epin_transactions')
                ->nullOnDelete();

            $table->timestamp('reserved_at')->nullable();
            $table->timestamp('reserved_until')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->index(
                ['batch_id', 'status'],
                'epin_inventory_batch_status_index'
            );

            $table->index(
                ['status', 'reserved_until'],
                'epin_inventory_status_reservation_expiry_index'
            );
        });

        Schema::create('epin_inventory_movements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('inventory_id')
                ->constrained('epin_inventory')
                ->restrictOnDelete();

            $table->foreignId('batch_id')
                ->nullable()
                ->constrained('epin_inventory_batches')
                ->nullOnDelete();

            $table->foreignId('epin_transaction_id')
                ->nullable()
                ->constrained('epin_transactions')
                ->nullOnDelete();

            $table->foreignId('actor_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('movement_type', 40);
            $table->string('previous_status', 20)->nullable();
            $table->string('new_status', 20)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(
                ['inventory_id', 'created_at'],
                'epin_movements_inventory_created_index'
            );
        });

        Schema::create('epin_import_errors', function (Blueprint $table) {
            $table->id();

            $table->foreignId('batch_id')
                ->constrained('epin_inventory_batches')
                ->restrictOnDelete();

            $table->unsignedInteger('row_number');
            $table->string('error_code', 60);
            $table->text('message');
            $table->timestamps();

            $table->index(
                ['batch_id', 'row_number'],
                'epin_import_errors_batch_row_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('epin_import_errors');
        Schema::dropIfExists('epin_inventory_movements');

        Schema::table('epin_inventory', function (Blueprint $table) {
            $table->dropUnique('epin_inventory_pin_fingerprint_unique');
            $table->dropIndex('epin_inventory_batch_status_index');
            $table->dropIndex('epin_inventory_status_reservation_expiry_index');

            $table->dropForeign(['batch_id']);
            $table->dropForeign(['reserved_by_transaction_id']);
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);

            $table->dropColumn([
                'batch_id',
                'pin_fingerprint',
                'reserved_by_transaction_id',
                'reserved_at',
                'reserved_until',
                'created_by',
                'updated_by',
            ]);
        });

        Schema::dropIfExists('epin_inventory_batches');
    }
};
