<?php

namespace Database\Seeders;

use App\Models\ChartOfAccount;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ChartOfAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['1000', 'Assets', 'asset', 'debit', null, 'Asset accounts'],
            ['1100', 'Cash and Bank', 'asset', 'debit', '1000', 'Cash and bank balances'],
            ['1110', 'Company Bank', 'asset', 'debit', '1100', 'Company bank accounts'],
            ['1120', 'Paystack Settlement Receivable', 'asset', 'debit', '1000', 'Funds receivable from Paystack'],
            ['1130', 'Provider Wallet Assets', 'asset', 'debit', '1000', 'Prepaid balances held with service providers'],
            ['1140', 'Airtime-to-Cash Settlement Receivable', 'asset', 'debit', '1000', 'Individual Airtime-to-Cash conversion proceeds receivable from providers'],
            ['1150', 'Data Voucher Inventory', 'asset', 'debit', '1000', 'Cost of genuine data voucher PINs held in stock'],
            ['1160', 'POS Settlement Receivable', 'asset', 'debit', '1000', 'POS collections awaiting settlement'],
            ['1170', 'Cash on Hand', 'asset', 'debit', '1100', 'Physical cash held by the business'],




            ['2000', 'Liabilities', 'liability', 'credit', null, 'Liability accounts'],
            ['2100', 'Customer Wallet Liability', 'liability', 'credit', '2000', 'Funds owed to customers'],
            ['2110', 'Agent Wallet Liability', 'liability', 'credit', '2000', 'Funds owed to agents'],
            ['2120', 'Pending Service Fulfilment Liability', 'liability', 'credit', '2000', 'Customer funds awaiting confirmed service fulfilment'],
            ['2130', 'Provider Payables', 'liability', 'credit', '2000', 'Amounts payable to service providers'],
            ['2140', 'Owner Loan Payable', 'liability', 'credit', '2000', 'Loans advanced to the business by its owner'],
            ['2150', 'Voucher Supplier Payables', 'liability', 'credit', '2000', 'Amounts owed to data voucher stock suppliers'],


            ['3000', 'Equity', 'equity', 'credit', null, 'Owner equity and accumulated results'],
            ['3100', 'Owner Capital', 'equity', 'credit', '3000', 'Owner capital contributions'],
            ['3200', 'Retained Earnings', 'equity', 'credit', '3000', 'Accumulated retained earnings'],

            ['4000', 'Revenue', 'revenue', 'credit', null, 'Recognized business revenue'],
            ['4100', 'Airtime Revenue', 'revenue', 'credit', '4000', 'Revenue from successfully delivered airtime'],
            ['4200', 'Data Revenue', 'revenue', 'credit', '4000', 'Revenue from successfully delivered data'],
            ['4300', 'Other Service Revenue', 'revenue', 'credit', '4000', 'Revenue from other successfully delivered services'],
            ['4400', 'Transaction Fees', 'revenue', 'credit', '4000', 'Recognized transaction fees'],
            ['4500', 'Data Voucher Sales Revenue', 'revenue', 'credit', '4000', 'Revenue from confirmed sales of printed data vouchers'],


            ['5000', 'Cost of Services', 'expense', 'debit', null, 'Direct costs of delivering services'],
            ['5100', 'Provider Costs', 'expense', 'debit', '5000', 'Verified costs charged by service providers'],
            ['5200', 'Agent Commissions', 'expense', 'debit', '5000', 'Agent commissions'],
            ['5300', 'Data Voucher Cost of Goods Sold', 'expense', 'debit', '5000', 'Acquisition cost of data vouchers sold'],


            ['6000', 'Operating Expenses', 'expense', 'debit', null, 'Business operating expenses'],
            ['6100', 'Bank Charges', 'expense', 'debit', '6000', 'Bank and payment processing charges'],
            ['6200', 'General Operating Expenses', 'expense', 'debit', '6000', 'General business operating expenses'],
        ];

        DB::transaction(function () use ($accounts): void {
            foreach ($accounts as [$code, $name, $type, $normal, $parentCode, $description]) {
                $parentId = $parentCode
                    ? ChartOfAccount::where('account_code', $parentCode)->value('id')
                    : null;

                if ($parentCode && !$parentId) {
                    throw new \RuntimeException("Parent account {$parentCode} must be created before {$code}.");
                }

                ChartOfAccount::firstOrCreate(
                    ['account_code' => $code],
                    [
                        'account_name' => $name,
                        'account_type' => $type,
                        'normal_balance' => $normal,
                        'parent_id' => $parentId,
                        'description' => $description,
                        'is_system' => true,
                        'is_active' => true,
                    ]
                );
            }
        });
    }
}
