<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChartOfAccount;
use App\Models\TreasuryBankAccount;
use App\Models\TreasuryBankDeposit;
use App\Models\TreasuryBankTransaction;
use App\Models\TreasuryOwnerTransaction;
use App\Services\Treasury\BankDepositService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class TreasuryBankDepositController extends Controller
{
    public function __construct(
        private BankDepositService $depositService
    ) {
    }

    public function index(Request $request): View
    {
        $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'mismatch', 'verified'])],
            'bank_account_id' => [
                'nullable',
                'integer',
                'min:1',
                'exists:treasury_bank_accounts,id',
            ],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'search' => ['nullable', 'string', 'max:150'],
        ]);

        $query = TreasuryBankDeposit::query()
            ->with([
                'bankAccount',
                'bankTransaction',
                'ownerTransaction.ownerAccount',
                'counterAccount',
                'recorder',
                'verifier',
                'journalEntry',
                'investigation.opener',
                'investigation.reviewer',
                'investigation.entries.creator',
            ])
            ->latest('deposit_date')
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('verification_status', $request->string('status')->toString());
        }

        if ($request->filled('bank_account_id')) {
            $query->where('bank_account_id', $request->integer('bank_account_id'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('deposit_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('deposit_date', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);

            $query->where(function ($builder) use ($search) {
                $builder->where('bank_reference', 'like', '%' . $search . '%')
                    ->orWhere('depositor_name', 'like', '%' . $search . '%')
                    ->orWhereHas('ownerTransaction', function ($ownerQuery) use ($search) {
                        $ownerQuery->where('reference', 'like', '%' . $search . '%')
                            ->orWhereHas('ownerAccount', function ($accountQuery) use ($search) {
                                $accountQuery->where('owner_name', 'like', '%' . $search . '%');
                            });
                    })
                    ->orWhereHas('bankTransaction', function ($bankQuery) use ($search) {
                        $bankQuery->where('external_reference', 'like', '%' . $search . '%');
                    });
            });
        }

        $deposits = $query->paginate(20)->withQueryString();

        $activeBankAccounts = TreasuryBankAccount::query()
            ->where('is_active', true)
            ->where('currency', 'NGN')
            ->orderBy('bank_name')
            ->orderBy('account_name')
            ->get();

        $eligibleBankTransactions = TreasuryBankTransaction::query()
            ->with('bankAccount')
            ->where('transaction_type', 'credit')
            ->where('currency', 'NGN')
            ->where('reconciliation_status', 'unmatched')
            ->whereNull('matched_journal_entry_id')
            ->whereDoesntHave('airtimeToCashSettlement')
            ->whereDoesntHave('bankDeposit')
            ->whereHas('bankAccount', function ($builder) {
                $builder->where('is_active', true)
                    ->where('currency', 'NGN');
            })
            ->orderByDesc('transaction_date')
            ->limit(100)
            ->get();

        $eligibleOwnerTransactions = TreasuryOwnerTransaction::query()
            ->with(['ownerAccount', 'bankAccount'])
            ->where('transaction_type', 'advance')
            ->where('status', 'pending')
            ->where('currency', 'NGN')
            ->whereNull('journal_entry_id')
            ->whereDoesntHave('bankDeposit')
            ->whereHas('ownerAccount', function ($builder) {
                $builder->where('status', 'active')
                    ->where('currency', 'NGN');
            })
            ->latest('transaction_date')
            ->limit(100)
            ->get();

        $ownerLoanAccount = ChartOfAccount::query()
            ->where('account_code', '2140')
            ->where('account_type', 'liability')
            ->where('normal_balance', 'credit')
            ->where('is_active', true)
            ->first();

        return view('admin.treasury.bank-deposits.index', compact(
            'deposits',
            'activeBankAccounts',
            'eligibleBankTransactions',
            'eligibleOwnerTransactions',
            'ownerLoanAccount'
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
            'bank_transaction_id' => [
                'required',
                'integer',
                'min:1',
                'exists:treasury_bank_transactions,id',
            ],
            'owner_transaction_id' => [
                'required',
                'integer',
                'min:1',
                'exists:treasury_owner_transactions,id',
            ],
            'amount' => [
                'required',
                'string',
                'regex:/\A(?:0|[1-9][0-9]{0,14})(?:\.[0-9]{1,2})?\z/',
                'not_regex:/\A0(?:\.0{1,2})?\z/',
            ],
            'deposit_date' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:today',
            ],
            'depositor_name' => ['nullable', 'string', 'max:150'],
            'bank_reference' => ['nullable', 'string', 'max:150'],
            'verification_note' => ['nullable', 'string', 'max:2000'],
            'evidence' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],
        ]);

        $counterAccount = ChartOfAccount::query()
            ->where('account_code', '2140')
            ->where('account_type', 'liability')
            ->where('normal_balance', 'credit')
            ->where('is_active', true)
            ->first();

        if (!$counterAccount) {
            throw ValidationException::withMessages([
                'owner_transaction_id' => 'Owner Loan Payable account 2140 is unavailable or incorrectly configured.',
            ]);
        }

        $file = $request->file('evidence');
        $realPath = $file?->getRealPath();
        $sha256 = $realPath ? hash_file('sha256', $realPath) : false;

        if (!is_string($sha256)) {
            throw ValidationException::withMessages([
                'evidence' => 'The evidence file could not be verified. Please upload it again.',
            ]);
        }

        $path = $file->store('treasury/bank-deposits', 'local');

        if (!is_string($path) || $path === '') {
            throw ValidationException::withMessages([
                'evidence' => 'The evidence file could not be stored privately.',
            ]);
        }

        try {
            DB::transaction(function () use (
                $validated,
                $request,
                $counterAccount,
                $path,
                $file,
                $sha256
            ) {
                $deposit = $this->depositService->register([
                    'bank_account_id' => (int) $validated['bank_account_id'],
                    'bank_transaction_id' => (int) $validated['bank_transaction_id'],
                    'owner_transaction_id' => (int) $validated['owner_transaction_id'],
                    'counter_account_id' => (int) $counterAccount->id,
                    'source_type' => 'owner_loan',
                    'amount' => $validated['amount'],
                    'deposit_date' => $validated['deposit_date'],
                    'depositor_name' => $validated['depositor_name'] ?? null,
                    'bank_reference' => $validated['bank_reference'] ?? null,
                    'verification_note' => $validated['verification_note'] ?? null,
                ], (int) $request->user()->id, $path);

                DB::table('treasury_audit_logs')->insert([
                    'user_id' => $request->user()->id,
                    'action' => 'treasury.bank_deposit.evidence_attached',
                    'auditable_type' => TreasuryBankDeposit::class,
                    'auditable_id' => $deposit->id,
                    'reference' => 'BANK-DEPOSIT-' . $deposit->id,
                    'old_values' => null,
                    'new_values' => json_encode([
                        'evidence_path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type' => (string) $file->getMimeType(),
                        'size_bytes' => (int) $file->getSize(),
                        'sha256' => $sha256,
                    ]),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'created_at' => now(),
                ]);
            }, 3);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return redirect()
            ->route('admin.treasury.bank-deposits.index')
            ->with('success', 'Owner-loan deposit recorded. It is awaiting independent verification.');
    }

    public function verify(
        Request $request,
        TreasuryBankDeposit $deposit
    ): RedirectResponse {
        $validated = $request->validate([
            'verification_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->depositService->verifyAndPost(
            (int) $deposit->id,
            (int) $request->user()->id,
            $validated['verification_note'] ?? null
        );

        return redirect()
            ->route('admin.treasury.bank-deposits.index')
            ->with('success', 'Bank deposit independently verified and journal posted.');
    }

    public function evidence(TreasuryBankDeposit $deposit)
    {
        $path = (string) $deposit->evidence_path;
        $prefix = 'treasury/bank-deposits/';

        abort_unless(
            $path !== '' &&
            str_starts_with($path, $prefix) &&
            !str_contains($path, '..') &&
            Storage::disk('local')->exists($path),
            404
        );

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        abort_unless(
            in_array($extension, ['pdf', 'jpg', 'jpeg', 'png'], true),
            404
        );

        return Storage::disk('local')->download(
            $path,
            'bank-deposit-evidence-' . $deposit->id . '.' . $extension
        );
    }
}
