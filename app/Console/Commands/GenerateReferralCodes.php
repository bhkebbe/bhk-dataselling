<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class GenerateReferralCodes extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'referrals:generate-codes';

    /**
     * The console command description.
     */
    protected $description = 'Generate referral codes for users who do not have one';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $users = User::whereNull('referral_code')->get();

        if ($users->isEmpty()) {
            $this->info('All users already have referral codes.');

            return self::SUCCESS;
        }

        $count = 0;

        foreach ($users as $user) {
            do {
                $namePart = strtoupper(
                    substr(
                        preg_replace('/[^A-Za-z]/', '', $user->name),
                        0,
                        3
                    )
                );

                $referralCode = $namePart . strtoupper(Str::random(6));
            } while (User::where('referral_code', $referralCode)->exists());

            $user->update([
                'referral_code' => $referralCode,
            ]);

            $count++;

            $this->line(
                "Generated referral code for {$user->name}: {$referralCode}"
            );
        }

        $this->newLine();
        $this->info("Successfully generated {$count} referral code(s).");

        return self::SUCCESS;
    }
}