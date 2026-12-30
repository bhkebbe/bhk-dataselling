<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treasury_audit_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('action', 100);
            $table->string('auditable_type', 150);
            $table->unsignedBigInteger('auditable_id');

            $table->string('reference', 150)->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();

            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(['auditable_type', 'auditable_id'], 'treasury_audit_subject_index');
            $table->index(['user_id', 'created_at'], 'treasury_audit_user_index');
            $table->index(['action', 'created_at'], 'treasury_audit_action_index');
            $table->index('reference');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treasury_audit_logs');
    }
};
