<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TreasuryBankAccount;
use App\Models\TreasuryBankTransaction;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TreasuryBankTransactionController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'bank_account_id' => ['nullable', 'integer', 'min:1', 'exists:treasury_bank_accounts,id'],
            'transaction_type' => ['nullable', Rule::in(['credit', 'debit'])],
            'reconciliation_status' => ['nullable', Rule::in(['unmatched', 'matched'])],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'search' => ['nullable', 'string', 'max:150'],
        ]);

        $query = TreasuryBankTransaction::query()
            ->with(['bankAccount', 'matchedJournalEntry'])
            ->latest('transaction_date')
            ->latest('id');

        if ($request->filled('bank_account_id')) {
            $query->where('bank_account_id', $request->integer('bank_account_id'));
        }

        if ($request->filled('transaction_type') &&
            in_array($request->transaction_type, ['credit', 'debit'], true)) {
            $query->where('transaction_type', $request->transaction_type);
        }

        if ($request->filled('reconciliation_status') &&
            in_array($request->reconciliation_status, ['unmatched', 'matched'], true)) {
            $query->where('reconciliation_status', $request->reconciliation_status);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('transaction_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('transaction_date', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);

            $query->where(function ($builder) use ($search) {
                $builder->where('external_reference', 'like', '%' . $search . '%')
                    ->orWhere('description', 'like', '%' . $search . '%');
            });
        }

        $transactions = $query->paginate(25)->withQueryString();

        $accounts = TreasuryBankAccount::query()
            ->orderBy('bank_name')
            ->orderBy('account_name')
            ->get();

        $activeAccounts = $accounts->where('is_active', true)
            ->where('currency', 'NGN');

        return view('admin.treasury.bank-transactions.index', compact(
            'transactions',
            'accounts',
            'activeAccounts'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'bank_account_id' => [
                'required',
                'integer',
                Rule::exists('treasury_bank_accounts', 'id')
                    ->where(fn ($query) => $query
                        ->where('is_active', true)
                        ->where('currency', 'NGN')),
            ],
            'external_reference' => [
                'nullable',
                'string',
                'max:150',
            ],
            'transaction_date' => [
                'required',
                'date',
                'before_or_equal:now',
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'transaction_type' => ['required', Rule::in(['credit', 'debit'])],
            // DECIMAL(20,2): at most 18 integer digits and 2 decimal digits.
            // String validation avoids float conversion and scientific notation.
            'amount' => [
                'required',
                'string',
                'regex:/\\A(?:0|[1-9][0-9]{0,17})(?:\\.[0-9]{1,2})?\\z/',
                'not_regex:/\\A0(?:\\.0{1,2})?\\z/',
            ],
            'statement_balance' => [
                'nullable',
                'string',
                'regex:/\\A(?:0|[1-9][0-9]{0,17})(?:\\.[0-9]{1,2})?\\z/',
            ],
        ]);

        $reference = isset($validated['external_reference'])
            ? trim($validated['external_reference'])
            : null;

        if ($reference === '') {
            $reference = null;
        }

        if ($reference !== null && TreasuryBankTransaction::query()
            ->where('bank_account_id', $validated['bank_account_id'])
            ->where('external_reference', $reference)
            ->exists()) {
            return back()->withInput()->withErrors([
                'external_reference' => 'This bank reference already exists for the selected account.',
            ]);
        }

        try {
            DB::transaction(function () use ($validated, $reference, $request) {
                $account = TreasuryBankAccount::query()
                    ->lockForUpdate()
                    ->findOrFail($validated['bank_account_id']);

                if (!$account->is_active || strtoupper((string) $account->currency) !== 'NGN') {
                    abort(422, 'Only active NGN company bank accounts can receive statement entries.');
                }

                if ($reference !== null && TreasuryBankTransaction::query()
                    ->where('bank_account_id', $account->id)
                    ->where('external_reference', $reference)
                    ->exists()) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'external_reference' => 'This bank reference already exists for the selected account.',
                    ]);
                }

                $transaction = TreasuryBankTransaction::create([
                    'bank_account_id' => $account->id,
                    'external_reference' => $reference,
                    'transaction_date' => $validated['transaction_date'],
                    'description' => $validated['description'] ?? null,
                    'transaction_type' => $validated['transaction_type'],
                    'amount' => $validated['amount'],
                    'statement_balance' => $validated['statement_balance'] ?? null,
                    'currency' => 'NGN',
                    'source' => 'manual',
                    'reconciliation_status' => 'unmatched',
                    'matched_journal_entry_id' => null,
                    'matched_at' => null,
                    'imported_by' => $request->user()->id,
                    'import_batch_reference' => null,
                ]);

                DB::table('treasury_audit_logs')->insert([
                    'user_id' => $request->user()->id,
                    'action' => 'treasury.bank_transaction.recorded',
                    'auditable_type' => TreasuryBankTransaction::class,
                    'auditable_id' => $transaction->id,
                    'reference' => $reference ?: 'BANK-TRANSACTION-' . $transaction->id,
                    'old_values' => null,
                    'new_values' => json_encode([
                        'bank_account_id' => $account->id,
                        'transaction_date' => $transaction->transaction_date,
                        'transaction_type' => $transaction->transaction_type,
                        'amount' => $transaction->amount,
                        'currency' => 'NGN',
                        'external_reference' => $reference,
                        'reconciliation_status' => 'unmatched',
                    ]),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'created_at' => now(),
                ]);
            });
        } catch (QueryException $exception) {
            $errorInfo = $exception->errorInfo ?? [];
            $isMySqlDuplicateKey = ($errorInfo[0] ?? null) === '23000'
                && (int) ($errorInfo[1] ?? 0) === 1062;

            if ($reference !== null && $isMySqlDuplicateKey) {
                return back()->withInput()->withErrors([
                    'external_reference' => 'This bank reference already exists for the selected account.',
                ]);
            }

            report($exception);

            return back()->withInput()->with(
                'error',
                'The bank transaction could not be recorded. Check the application logs.'
            );
        }

        return redirect()->route('admin.treasury.bank-transactions.index')
            ->with('success', 'Bank statement transaction recorded as unmatched. No journal was posted.');
    }
}
