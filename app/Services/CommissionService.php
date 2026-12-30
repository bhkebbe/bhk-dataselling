<?php

namespace App\Services;

use App\Models\Earning;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CommissionService
{
    /**
     * Create commission for a successful wallet transaction.
     *
     * Commission is calculated based on the transaction amount.
     */
    public function createCommission(
        WalletTransaction $transaction,
        User $agent
    ): ?Earning {

        /*
        |--------------------------------------------------------------------------
        | Only successful transactions can earn commission
        |--------------------------------------------------------------------------
        */

        if ($transaction->status !== 'successful') {
            return null;
        }

        /*
        |--------------------------------------------------------------------------
        | Prevent duplicate commission
        |--------------------------------------------------------------------------
        */

        $existing = Earning::where(
            'wallet_transaction_id',
            $transaction->id
        )->first();

        if ($existing) {
            return $existing;
        }

        /*
        |--------------------------------------------------------------------------
        | Get commission setting
        |--------------------------------------------------------------------------
        */

        $setting = DB::table('commission_settings')
            ->where('category', $transaction->category)
            ->where('is_active', true)
            ->first();

        /*
        |--------------------------------------------------------------------------
        | No commission configured
        |--------------------------------------------------------------------------
        */

        if (!$setting) {
            return null;
        }

        /*
        |--------------------------------------------------------------------------
        | Calculate commission
        |--------------------------------------------------------------------------
        */

        $transactionAmount = (float) $transaction->amount;
        $commissionRate = (float) $setting->commission_rate;

        $commissionAmount = round(
            ($transactionAmount * $commissionRate) / 100,
            2
        );

        /*
        |--------------------------------------------------------------------------
        | Don't create zero-value earnings
        |--------------------------------------------------------------------------
        */

        if ($commissionAmount <= 0) {
            return null;
        }

        /*
        |--------------------------------------------------------------------------
        | Create earning
        |--------------------------------------------------------------------------
        */

        return Earning::create([
            'agent_id' => $agent->id,

            'wallet_transaction_id' => $transaction->id,

            'reference' => 'ERN-' . strtoupper(
                Str::random(12)
            ),

            'category' => $transaction->category,

            'transaction_amount' => $transactionAmount,

            'commission_rate' => $commissionRate,

            'commission_amount' => $commissionAmount,

            'status' => 'successful',

            'description' =>
                'Commission earned from ' .
                $transaction->category .
                ' transaction.',
        ]);
    }
}