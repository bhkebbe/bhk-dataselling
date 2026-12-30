<?php

namespace App\Console\Commands;

use App\Models\WalletFunding;
use App\Services\PaymentService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ReconcileWalletFundings extends Command
{
   protected $signature = 'wallet:reconcile-fundings
                        {--limit=100 : Maximum number of unresolved payments to check}
                        {--minutes=2 : Minimum age of an unresolved payment before checking}';
                        
    protected $description = 'Verify pending wallet fundings with Paystack and credit successful payments safely';

    public function handle(
        PaymentService $paymentService
    ): int {
        $limit = max(
            1,
            min(
                (int) $this->option('limit'),
                500
            )
        );

        $minutes = max(
            1,
            (int) $this->option('minutes')
        );

        $cutoff = now()->subMinutes($minutes);

        $fundings = WalletFunding::query()
            ->whereIn('status', ['pending', 'abandoned'])
            ->where('provider', 'paystack')
            ->where('created_at', '<=', $cutoff)
            ->orderBy('updated_at')
            ->limit($limit)
            ->get();

        if ($fundings->isEmpty()) {
            $this->info('No pending wallet fundings require reconciliation.');

            return self::SUCCESS;
        }

        $this->info(
            "Checking {$fundings->count()} pending wallet funding(s)..."
        );

        $successful = 0;
        $stillPending = 0;
        $failed = 0;
        $errors = 0;

        foreach ($fundings as $funding) {
            try {
                $result = $paymentService
                    ->verifyAndFulfillWalletFunding($funding->reference);

                if ($result->isSuccessful()) {
                    $successful++;

                    $this->info(
                        "SUCCESS: {$funding->reference} "
                        . "₦" . number_format((float) $funding->amount, 2)
                    );

                    continue;
                }

                if ($result->isPending()) {
                    $stillPending++;

                    $this->line(
                        "PENDING: {$funding->reference}"
                    );

                    continue;
                }

                $failed++;

                $this->warn(
                    "NOT SUCCESSFUL: {$funding->reference} "
                    . "({$result->status})"
                );
            } catch (\Throwable $exception) {
                $errors++;

                Log::error(
                    'Wallet funding reconciliation failed.',
                    [
                        'funding_id' => $funding->id,
                        'reference' => $funding->reference,
                        'user_id' => $funding->user_id,
                        'error' => $exception->getMessage(),
                        'exception' => get_class($exception),
                    ]
                );

                $this->error(
                    "ERROR: {$funding->reference} "
                    . "- verification will be retried later."
                );
            }
        }

        $this->newLine();

        $this->info('Reconciliation completed.');

        $this->table(
            [
                'Result',
                'Count',
            ],
            [
                ['Successful', $successful],
                ['Still pending', $stillPending],
                ['Failed/abandoned', $failed],
                ['Errors/retry later', $errors],
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Important:
        |--------------------------------------------------------------------------
        | Even if one payment fails, the command itself should finish
        | successfully. The individual payment remains available for the
        | next reconciliation cycle.
        |
        */
        return self::SUCCESS;
    }
}