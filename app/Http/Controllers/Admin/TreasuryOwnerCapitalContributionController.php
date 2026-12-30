<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiProvider;
use App\Models\ProviderBalanceSnapshot;
use App\Models\TreasuryBankAccount;
use App\Models\TreasuryBankTransaction;
use App\Models\TreasuryOwnerAccount;
use App\Models\TreasuryOwnerCapitalContribution;
use App\Services\Treasury\OwnerCapitalContributionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class TreasuryOwnerCapitalContributionController extends Controller
{
    public function __construct(
        private readonly OwnerCapitalContributionService $contributionService
    ) {}

    public function index(Request $request): View
    {
        $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'verified'])],
            'destination_type' => ['nullable', Rule::in(['bank', 'provider'])],
            'search' => ['nullable', 'string', 'max:150'],
        ]);

        $query = TreasuryOwnerCapitalContribution::query()
            ->with([
                'ownerAccount', 'bankAccount', 'apiProvider',
                'bankTransaction', 'providerBalanceBeforeSnapshot',
                'providerBalanceAfterSnapshot', 'journalEntry',
                'recorder', 'verifier',
            ])
            ->latest('contribution_date')
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('destination_type')) {
            $query->where('destination_type', $request->string('destination_type')->toString());
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($builder) use ($search) {
                $builder->where('reference', 'like', "%{$search}%")
                    ->orWhere('provider_transaction_reference', 'like', "%{$search}%")
                    ->orWhereHas('ownerAccount', fn ($q) =>
                        $q->where('owner_name', 'like', "%{$search}%")
                    )
                    ->orWhereHas('bankTransaction', fn ($q) =>
                        $q->where('external_reference', 'like', "%{$search}%")
                    );
            });
        }

        $contributions = $query->paginate(20)->withQueryString();

        $ownerAccounts = TreasuryOwnerAccount::query()
            ->where('status', 'active')
            ->where('currency', 'NGN')
            ->orderBy('owner_name')
            ->get();

        $bankAccounts = TreasuryBankAccount::query()
            ->where('is_active', true)
            ->where('currency', 'NGN')
            ->orderBy('bank_name')
            ->orderBy('account_name')
            ->get();

        $usedBankTransactionIds = TreasuryOwnerCapitalContribution::query()
            ->whereNotNull('bank_transaction_id')
            ->select('bank_transaction_id');

        $eligibleBankTransactions = TreasuryBankTransaction::query()
            ->with('bankAccount')
            ->where('transaction_type', 'credit')
            ->where('currency', 'NGN')
            ->where('reconciliation_status', 'unmatched')
            ->whereNull('matched_journal_entry_id')
            ->whereDoesntHave('airtimeToCashSettlement')
            ->whereDoesntHave('bankDeposit')
            ->whereNotIn('id', $usedBankTransactionIds)
            ->whereHas('bankAccount', fn ($q) =>
                $q->where('is_active', true)->where('currency', 'NGN')
            )
            ->orderByDesc('transaction_date')
            ->limit(100)
            ->get();

        $accessVtuProvider = ApiProvider::query()
            ->where('code', 'accessvtu')
            ->where('is_enabled', true)
            ->first();

        $providerSnapshots = ProviderBalanceSnapshot::query()
            ->where('currency', 'NGN')
            ->where('balance_source', 'api')
            ->where('verification_status', 'verified')
            ->where('is_opening_snapshot', false)
            ->when(
                $accessVtuProvider,
                fn ($q) => $q->where('api_provider_id', $accessVtuProvider->id),
                fn ($q) => $q->whereRaw('1 = 0')
            )
            ->orderByDesc('recorded_at')
            ->limit(100)
            ->get();

        return view('admin.treasury.owner-capital-contributions.index', compact(
            'contributions',
            'ownerAccounts',
            'bankAccounts',
            'eligibleBankTransactions',
            'accessVtuProvider',
            'providerSnapshots'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'owner_account_id' => [
                'required', 'integer',
                Rule::exists('treasury_owner_accounts', 'id')
                    ->where(fn ($q) => $q->where('status', 'active')->where('currency', 'NGN')),
            ],
            'destination_type' => ['required', Rule::in(['bank', 'provider'])],
            'amount' => [
                'required', 'string',
                'regex:/\A(?:0|[1-9][0-9]{0,14})(?:\.[0-9]{1,2})?\z/',
                'not_regex:/\A0(?:\.0{1,2})?\z/',
            ],
            'contribution_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'description' => ['nullable', 'string', 'max:1000'],
            'bank_account_id' => ['nullable', 'required_if:destination_type,bank', 'integer', 'exists:treasury_bank_accounts,id'],
            'bank_transaction_id' => ['nullable', 'required_if:destination_type,bank', 'integer', 'exists:treasury_bank_transactions,id'],
            'api_provider_id' => ['nullable', 'required_if:destination_type,provider', 'integer', 'exists:api_providers,id'],
            'provider_transaction_reference' => ['nullable', 'required_if:destination_type,provider', 'string', 'max:150'],
            'provider_balance_before_snapshot_id' => ['nullable', 'required_if:destination_type,provider', 'integer', 'exists:provider_balance_snapshots,id'],
            'provider_balance_after_snapshot_id' => ['nullable', 'required_if:destination_type,provider', 'integer', 'different:provider_balance_before_snapshot_id', 'exists:provider_balance_snapshots,id'],
            'evidence' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $file = $request->file('evidence');
        $path = $file?->store('treasury/owner-capital-contributions', 'local');

        if (!is_string($path) || $path === '') {
            throw ValidationException::withMessages([
                'evidence' => 'The evidence file could not be stored privately.',
            ]);
        }

        try {
            $data = $validated;
            unset($data['evidence']);
            $data['evidence_path'] = $path;

            $contribution = $this->contributionService->register(
                $data,
                (int) $request->user()->id
            );

            return redirect()
                ->route('admin.treasury.owner-capital-contributions.index')
                ->with('success', 'Contribution ' . $contribution->reference . ' recorded and awaiting independent verification.');
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
    }

    public function verify(
        Request $request,
        TreasuryOwnerCapitalContribution $contribution
    ): RedirectResponse {
        $validated = $request->validate([
            'verification_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->contributionService->verifyAndPost(
            (int) $contribution->id,
            (int) $request->user()->id,
            $validated['verification_note'] ?? null
        );

        return redirect()
            ->route('admin.treasury.owner-capital-contributions.index')
            ->with('success', 'Contribution independently verified and journal posted.');
    }

    public function evidence(TreasuryOwnerCapitalContribution $contribution)
    {
        $path = (string) $contribution->evidence_path;
        $prefix = 'treasury/owner-capital-contributions/';

        abort_unless(
            $path !== '' &&
            str_starts_with($path, $prefix) &&
            !str_contains($path, '..') &&
            Storage::disk('local')->exists($path),
            404
        );

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        abort_unless(in_array($extension, ['pdf', 'jpg', 'jpeg', 'png'], true), 404);

        return Storage::disk('local')->download(
            $path,
            'owner-capital-evidence-' . $contribution->id . '.' . $extension
        );
    }
}
