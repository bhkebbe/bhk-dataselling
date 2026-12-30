<?php

namespace App\Console\Commands;

use Database\Seeders\ChartOfAccountsSeeder;
use Illuminate\Console\Command;

class InitializeChartOfAccounts extends Command
{
    protected $signature = 'treasury:initialize-chart-of-accounts';

    protected $description = 'Initialize the BHK Treasury chart of accounts without changing existing accounts';

    public function handle(): int
    {
        app(ChartOfAccountsSeeder::class)->run();

        $this->info('Chart of Accounts initialized successfully.');

        return self::SUCCESS;
    }
}
