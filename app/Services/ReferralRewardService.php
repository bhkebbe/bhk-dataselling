<?php

namespace App\Services;

use App\Models\ReferralReward;
use App\Models\User;
use App\Services\WalletService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReferralRewardService
{
    /**
     * Referral reward percentage.
     *
     * Example:
     * ₦2,000 transaction × 1% = ₦20 referral reward.
     */
    private const REWARD_RATE = 1.00;

    /**
     * Pay a referral reward for a successful transaction.
     *
     * The referred customer is the person who made the transaction.
     * Their referrer receives the reward.
     */
    public function reward(
        User $referredUser,
        float $transactionAmount,
        string $category,
        ?string $transactionReference = null
    ): ?ReferralReward {
        // No reward if the transaction amount is zero or negative.
        if ($transactionAmount <= 0) {
            return null;
        }

        // A user without a referrer cannot generate a referral reward.
        if (!$referredUser->referred_by) {
            return null;
        }

        // Prevent a user from receiving a reward from their own account.
        if ($referredUser->referred_by == $referredUser->id) {
            return null;
        }

        $referrer = $referredUser->referrer;

        // The referrer must still exist.
        if (!$referrer) {
            return null;
        }

        return DB::transaction(function () use (
            $referredUser,
            $referrer,
            $transactionAmount,
            $category,
            $transactionReference
        ) {
            /*
             * Prevent duplicate rewards.
             *
             * If this exact transaction has already generated a reward,
             * don't credit the referrer again.
             */
            if ($transactionReference) {
                $existingReward = ReferralReward::query()
                    ->where('transaction_reference', $transactionReference)
                    ->first();

                if ($existingReward) {
                    return $existingReward;
                }
            }

            // Calculate the 1% reward.
            $rewardAmount = round(
                $transactionAmount * (self::REWARD_RATE / 100),
                2
            );

            // Do not create a zero-value reward.
            if ($rewardAmount <= 0) {
                return null;
            }

            /*
             * Credit the referrer's wallet.
             */
            $walletTransaction = app(WalletService::class)->credit(
                $referrer,
                $rewardAmount,
                'referral_reward',
                'Referral reward from ' . $referredUser->name,
                $transactionReference
            );

            /*
             * Create the referral reward history record.
             */
            return ReferralReward::create([
                'referrer_id' => $referrer->id,
                'referred_user_id' => $referredUser->id,
                'transaction_reference' => $transactionReference,
                'category' => $category,
                'transaction_amount' => $transactionAmount,
                'reward_rate' => self::REWARD_RATE,
                'reward_amount' => $rewardAmount,
                'wallet_transaction_id' => $walletTransaction->id,
                'reference' => $this->generateReference(),
                'status' => 'successful',
                'description' =>
                    '1% referral reward from ' . $referredUser->name,
            ]);
        });
    }

    /**
     * Generate a unique referral reward reference.
     */
    private function generateReference(): string
    {
        do {
            $reference = 'REF-' . strtoupper(Str::random(16));
        } while (
            ReferralReward::where('reference', $reference)->exists()
        );

        return $reference;
    }
}