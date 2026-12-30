<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChartOfAccount;
use App\Models\TreasuryBankAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class TreasuryBankAccountController extends Controller
{
    public function index(): View
    {
        $accounts = TreasuryBankAccount::query()
            ->with('chartOfAccount')
            ->withCount('transactions')
            ->orderByDesc('is_primary')
            ->orderBy('bank_name')
            ->paginate(20);

        return view('admin.treasury.bank-accounts.index', compact('accounts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'bank_name' => ['required', 'string', 'max:150'],
            'account_name' => ['required', 'string', 'max:150'],
            'account_number' => ['required', 'regex:/^\d{10}$/'],
            'account_type' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_primary' => ['nullable', 'boolean'],
        ], [
            'account_number.regex' => 'Enter a valid 10-digit bank account number.',
        ]);

        try {
            DB::transaction(function () use ($validated, $request) {
                $parent = ChartOfAccount::query()
                    ->where('account_code', '1110')
                    ->lockForUpdate()
                    ->first();

                if (
                    !$parent ||
                    $parent->account_type !== 'asset' ||
                    $parent->normal_balance !== 'debit' ||
                    !$parent->is_active
                ) {
                    throw new RuntimeException(
                        'Company Bank parent account 1110 is missing or incorrectly configured.'
                    );
                }

                $lastChild = ChartOfAccount::query()
                    ->where('parent_id', $parent->id)
                    ->where('account_code', 'like', '111%')
                    ->orderByDesc('account_code')
                    ->lockForUpdate()
                    ->value('account_code');

                $nextNumber = $lastChild
                    ? ((int) substr($lastChild, 3)) + 1
                    : 1;

                $accountCode = '111' . str_pad(
                    (string) $nextNumber,
                    3,
                    '0',
                    STR_PAD_LEFT
                );

                while (ChartOfAccount::where('account_code', $accountCode)->exists()) {
                    $nextNumber++;
                    $accountCode = '111' . str_pad(
                        (string) $nextNumber,
                        3,
                        '0',
                        STR_PAD_LEFT
                    );
                }

                $last4 = substr($validated['account_number'], -4);

                $ledger = ChartOfAccount::create([
                    'parent_id' => $parent->id,
                    'account_code' => $accountCode,
                    'account_name' => $validated['bank_name']
                        . ' - ' . $validated['account_name']
                        . ' (' . $last4 . ')',
                    'account_type' => 'asset',
                    'normal_balance' => 'debit',
                    'description' => 'Individual company bank account ledger.',
                    'is_system' => true,
                    'is_active' => true,
                ]);

                $isPrimary = $request->boolean('is_primary');

                if ($isPrimary) {
                    TreasuryBankAccount::query()
                        ->where('currency', 'NGN')
                        ->lockForUpdate()
                        ->update(['is_primary' => false]);
                }

                $bankAccount = TreasuryBankAccount::create([
                    'bank_name' => $validated['bank_name'],
                    'account_name' => $validated['account_name'],
                    'account_number_encrypted' => $validated['account_number'],
                    'account_number_last4' => $last4,
                    'account_type' => $validated['account_type'] ?? null,
                    'currency' => 'NGN',
                    'chart_of_account_id' => $ledger->id,
                    'is_primary' => $isPrimary,
                    'is_active' => true,
                    'notes' => $validated['notes'] ?? null,
                ]);

                $this->audit(
                    'treasury.bank_account.created',
                    $bankAccount,
                    null,
                    [
                        'bank_name' => $bankAccount->bank_name,
                        'account_name' => $bankAccount->account_name,
                        'account_number_last4' => $last4,
                        'chart_account_code' => $accountCode,
                        'is_primary' => $isPrimary,
                    ],
                    (int) $request->user()->id
                );
            });

            return back()->with('success', 'Bank account registered successfully.');
        } catch (Throwable $exception) {
            report($exception);

            return back()->withInput()->with(
                'error',
                'Bank account could not be registered. Check the application logs.'
            );
        }
    }

    public function update(
        Request $request,
        TreasuryBankAccount $bankAccount
    ): RedirectResponse {
        $validated = $request->validate([
            'bank_name' => ['required', 'string', 'max:150'],
            'account_name' => ['required', 'string', 'max:150'],
            'account_number' => ['nullable', 'regex:/^\d{10}$/'],
            'account_type' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'account_number.regex' => 'Enter a valid 10-digit bank account number.',
        ]);

        try {
            DB::transaction(function () use ($validated, $bankAccount, $request) {
                $locked = TreasuryBankAccount::query()
                    ->lockForUpdate()
                    ->findOrFail($bankAccount->id);

                $oldValues = [
                    'bank_name' => $locked->bank_name,
                    'account_name' => $locked->account_name,
                    'account_number_last4' => $locked->account_number_last4,
                    'account_type' => $locked->account_type,
                ];

                $locked->bank_name = $validated['bank_name'];
                $locked->account_name = $validated['account_name'];
                $locked->account_type = $validated['account_type'] ?? null;
                $locked->notes = $validated['notes'] ?? null;

                if (!empty($validated['account_number'])) {
                    $locked->account_number_encrypted = $validated['account_number'];
                    $locked->account_number_last4 = substr(
                        $validated['account_number'],
                        -4
                    );
                }

                $locked->save();

                $ledger = ChartOfAccount::query()
                    ->lockForUpdate()
                    ->findOrFail($locked->chart_of_account_id);

                $ledger->account_name = $locked->bank_name
                    . ' - ' . $locked->account_name
                    . ' (' . $locked->account_number_last4 . ')';

                $ledger->save();

                $this->audit(
                    'treasury.bank_account.updated',
                    $locked,
                    $oldValues,
                    [
                        'bank_name' => $locked->bank_name,
                        'account_name' => $locked->account_name,
                        'account_number_last4' => $locked->account_number_last4,
                        'account_type' => $locked->account_type,
                    ],
                    (int) $request->user()->id
                );
            });

            return back()->with('success', 'Bank account updated successfully.');
        } catch (Throwable $exception) {
            report($exception);

            return back()->with(
                'error',
                'Bank account could not be updated. Check the application logs.'
            );
        }
    }

    public function toggle(
        Request $request,
        TreasuryBankAccount $bankAccount
    ): RedirectResponse {
        try {
            DB::transaction(function () use ($request, $bankAccount) {
                $locked = TreasuryBankAccount::query()
                    ->lockForUpdate()
                    ->findOrFail($bankAccount->id);

                $oldStatus = $locked->is_active;
                $locked->is_active = !$locked->is_active;

                if (!$locked->is_active) {
                    $locked->is_primary = false;
                }

                $locked->save();

                $this->audit(
                    'treasury.bank_account.status_changed',
                    $locked,
                    ['is_active' => $oldStatus],
                    ['is_active' => $locked->is_active],
                    (int) $request->user()->id
                );
            });

            return back()->with('success', 'Bank account status updated.');
        } catch (Throwable $exception) {
            report($exception);

            return back()->with(
                'error',
                'Bank account status could not be changed.'
            );
        }
    }

    private function audit(
        string $action,
        TreasuryBankAccount $bankAccount,
        ?array $oldValues,
        array $newValues,
        int $userId
    ): void {
        DB::table('treasury_audit_logs')->insert([
            'user_id' => $userId,
            'action' => $action,
            'auditable_type' => TreasuryBankAccount::class,
            'auditable_id' => $bankAccount->id,
            'reference' => 'BANK-ACCOUNT-' . $bankAccount->id,
            'old_values' => $oldValues ? json_encode($oldValues) : null,
            'new_values' => json_encode($newValues),
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'created_at' => now(),
        ]);
    }
}
