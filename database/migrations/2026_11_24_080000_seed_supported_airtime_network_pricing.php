<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('airtime_pricings')->insertOrIgnore([
            [
                'network' => 'MTN',
                'network_code' => '1',
                'discount_rate' => '0.00',
                'status' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'network' => 'Airtel',
                'network_code' => '2',
                'discount_rate' => '0.00',
                'status' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'network' => 'Glo',
                'network_code' => '3',
                'discount_rate' => '0.00',
                'status' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'network' => '9mobile',
                'network_code' => '4',
                'discount_rate' => '0.00',
                'status' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        // Preserve live admin pricing and availability settings on rollback.
    }
};
