<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add referral fields to the users table.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            /*
             * Unique referral code belonging to each user.
             *
             * Example:
             * BASH1234
             */
            $table->string('referral_code')->unique()->nullable()->after('password');

            /*
             * ID of the user who referred this user.
             *
             * Nullable because existing users may not have
             * been referred by anybody.
             */
            $table->foreignId('referred_by')
                ->nullable()
                ->after('referral_code')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    /**
     * Remove referral fields from the users table.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['referred_by']);
            $table->dropColumn(['referral_code', 'referred_by']);
        });
    }
};