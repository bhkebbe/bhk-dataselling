<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\TreasuryServiceTransaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TreasuryGeneralLedgerController extends Controller
{
    /**
     * Display posted general-ledger movements.
     * READ ONLY: this page never creates, edits, reverses, or deletes journals.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'account_id' => ['nullable', 'integer', 'exists:chart_of_accounts,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;
        $search = trim($filters['search'] ?? '');

        $accounts = ChartOfAccount::query()
            ->where('is_active', true)
            ->orderBy('account_code')
            ->get();

        $postedLines = function (Builder $query) use ($dateFrom, $dateTo): void {
            $query->whereHas('journalEntry', function (Builder $entry) use ($dateFrom, $dateTo) {
                $entry->where('status', 'posted')
                    ->when($dateFrom, fn (Builder $q) => $q->whereDate('transaction_date', '>=', $dateFrom))
                    ->when($dateTo, fn (Builder $q) => $q->whereDate('transaction_date', '<=', $dateTo));
            });
        };

        $accountSummaries = ChartOfAccount::query()
            ->where('is_active', true)
            ->withSum([
                'journalLines as total_debits' => function (Builder $query) use ($postedLines) {
                    $postedLines($query);
                },
            ], 'debit')
            ->withSum([
                'journalLines as total_credits' => function (Builder $query) use ($postedLines) {
                    $postedLines($query);
                },
            ], 'credit')
            ->orderBy('account_code')
            ->get()
            ->map(function (ChartOfAccount $account) {
                $debits = (float) ($account->total_debits ?? 0);
                $credits = (float) ($account->total_credits ?? 0);

                $account->total_debits = $debits;
                $account->total_credits = $credits;
                $account->ledger_balance = strtolower($account->normal_balance) === 'debit'
                    ? $debits - $credits
                    : $credits - $debits;

                return $account;
            });

        // GENERAL LEDGER KPI SUMMARY START
        $summaryJournalFilter = function (Builder $entry) use ($dateFrom, $dateTo, $search) {
            $entry->where('status', 'posted')
                ->when($dateFrom, fn (Builder $q) => $q->whereDate('transaction_date', '>=', $dateFrom))
                ->when($dateTo, fn (Builder $q) => $q->whereDate('transaction_date', '<=', $dateTo))
                ->when($search !== '', function (Builder $q) use ($search) {
                    $q->where(function (Builder $searchQuery) use ($search) {
                        $searchQuery
                            ->where('entry_number', 'like', "%{$search}%")
                            ->orWhere('reference', 'like', "%{$search}%")
                            ->orWhere('description', 'like', "%{$search}%")
                            ->orWhere('event_type', 'like', "%{$search}%");
                    });
                });
        };

        $summaryLines = JournalLine::query()
            ->whereHas('journalEntry', $summaryJournalFilter)
            ->when(
                !empty($filters['account_id']),
                fn (Builder $query) => $query->where('chart_of_account_id', $filters['account_id'])
            );

        $ledgerTotals = [
            'debits' => (float) (clone $summaryLines)->sum('debit'),
            'credits' => (float) (clone $summaryLines)->sum('credit'),
        ];

        $pendingQuery = TreasuryServiceTransaction::query()
            ->where('delivery_status', 'pending')
            ->when($dateFrom, fn (Builder $q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo, fn (Builder $q) => $q->whereDate('created_at', '<=', $dateTo));

        $pendingFulfilment = (float) (clone $pendingQuery)->sum('service_amount');
        $pendingFulfilmentCount = (clone $pendingQuery)->count();

        $draftQuery = JournalEntry::query()
            ->where('status', 'draft')
            ->when($dateFrom, fn (Builder $q) => $q->whereDate('transaction_date', '>=', $dateFrom))
            ->when($dateTo, fn (Builder $q) => $q->whereDate('transaction_date', '<=', $dateTo));

        $draftJournalCount = (clone $draftQuery)->count();
        // GENERAL LEDGER KPI SUMMARY END

        $lines = JournalLine::query()
            ->with([
                'account',
                'journalEntry',
                'journalEntry.reversedEntry',
            ])
            ->whereHas('journalEntry', function (Builder $entry) use ($dateFrom, $dateTo, $search) {
                $entry->where('status', 'posted')
                    ->when($dateFrom, fn (Builder $q) => $q->whereDate('transaction_date', '>=', $dateFrom))
                    ->when($dateTo, fn (Builder $q) => $q->whereDate('transaction_date', '<=', $dateTo))
                    ->when($search !== '', function (Builder $q) use ($search) {
                        $q->where(function (Builder $searchQuery) use ($search) {
                            $searchQuery
                                ->where('entry_number', 'like', "%{$search}%")
                                ->orWhere('reference', 'like', "%{$search}%")
                                ->orWhere('description', 'like', "%{$search}%")
                                ->orWhere('event_type', 'like', "%{$search}%");
                        });
                    });
            })
            ->when(
                !empty($filters['account_id']),
                fn (Builder $query) => $query->where('chart_of_account_id', $filters['account_id'])
            )
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->orderByDesc('journal_entries.transaction_date')
            ->orderByDesc('journal_lines.id')
            ->select('journal_lines.*')
            ->paginate(30)
            ->withQueryString();

        return view('admin.treasury.general-ledger.index', [
            'accounts' => $accounts,
            'accountSummaries' => $accountSummaries,
            'lines' => $lines,
            'filters' => $filters,
            'ledgerTotals' => $ledgerTotals,
            'pendingFulfilment' => $pendingFulfilment,
            'pendingFulfilmentCount' => $pendingFulfilmentCount,
            'draftJournalCount' => $draftJournalCount,
        ]);
    }
}
