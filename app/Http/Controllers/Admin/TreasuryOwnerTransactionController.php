<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TreasuryOwnerAccount;
use App\Models\TreasuryOwnerTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class TreasuryOwnerTransactionController extends Controller
{
    public function index(Request $request): View
    {
        $query = TreasuryOwnerTransaction::query()
            ->with(['ownerAccount', 'recorder', 'verifier', 'journalEntry'])
            ->with('bankDeposit')
            ->orderByDesc('transaction_date')
            ->orderByDesc('id');

        if (in_array($request->input('status'), [
            'pending', 'verified', 'rejected', 'reversed',
        ], true)) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));

            $query->where(function ($builder) use ($search) {
                $builder->where('reference', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('ownerAccount', function ($ownerQuery) use ($search) {
                        $ownerQuery->where('owner_name', 'like', "%{$search}%");
                    });
            });
        }

        $transactions = $query->paginate(20)->withQueryString();

        $transactions->getCollection()->transform(function ($transaction) {
            $transaction->display_amount = $this->formatMoney((string) $transaction->amount);
            return $transaction;
        });

        $ownerAccounts = TreasuryOwnerAccount::query()
            ->where('status', 'active')
            ->where('currency', 'NGN')
            ->orderBy('owner_name')
            ->get(['id', 'owner_name']);

        return view(
            'admin.treasury.owner-transactions.index',
            compact('transactions', 'ownerAccounts')
        );
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'reference' => trim((string) $request->input('reference')),
            'amount' => trim((string) $request->input('amount')),
        ]);

        $validated = $request->validate([
            'owner_account_id' => [
                'required',
                'integer',
                'exists:treasury_owner_accounts,id',
            ],
            'amount' => [
                'required',
                'string',
                'regex:/^\d{1,15}(?:\.\d{1,2})?$/',
            ],
            'transaction_date' => [
                'required',
                'date',
                'before_or_equal:today',
            ],
            'reference' => [
                'required',
                'string',
                'max:150',
                'unique:treasury_owner_transactions,reference',
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'evidence' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],
        ]);

        if ($this->amountInMinorUnits($validated['amount']) <= 0) {
            return back()
                ->withErrors(['amount' => 'The advance amount must be greater than zero.'])
                ->withInput();
        }

        $file = $request->file('evidence');
        $extension = strtolower($file->guessExtension() ?: '');

        if (!in_array($extension, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
            return back()
                ->withErrors(['evidence' => 'The uploaded evidence file type is not supported.'])
                ->withInput();
        }

        $storedPath = null;

        try {
            $filename = Str::uuid()->toString() . '.' . $extension;

            $storedPath = Storage::disk('local')->putFileAs(
                'treasury/owner-transactions',
                $file,
                $filename
            );

            if (!$storedPath) {
                throw new RuntimeException('The owner advance evidence could not be stored.');
            }

            $fileHash = hash_file('sha256', $file->getRealPath());

            DB::transaction(function () use (
                $validated,
                $request,
                $storedPath,
                $file,
                $fileHash
            ) {
                $owner = TreasuryOwnerAccount::query()
                    ->lockForUpdate()
                    ->findOrFail($validated['owner_account_id']);

                if ($owner->status !== 'active' || $owner->currency !== 'NGN') {
                    throw new RuntimeException(
                        'Select an active NGN owner account before recording an advance.'
                    );
                }

                $transaction = TreasuryOwnerTransaction::create([
                    'owner_account_id' => $owner->id,
                    'transaction_type' => 'advance',
                    'amount' => $validated['amount'],
                    'currency' => 'NGN',
                    'transaction_date' => $validated['transaction_date'],
                    'reference' => $validated['reference'],
                    'description' => $validated['description'] ?? null,
                    'evidence_path' => $storedPath,
                    'status' => 'pending',
                    'recorded_by' => (int) $request->user()->id,
                ]);

                DB::table('treasury_audit_logs')->insert([
                    'user_id' => (int) $request->user()->id,
                    'action' => 'treasury.owner_transaction.advance_recorded',
                    'auditable_type' => TreasuryOwnerTransaction::class,
                    'auditable_id' => $transaction->id,
                    'reference' => 'OWNER-TXN-' . $transaction->id,
                    'old_values' => null,
                    'new_values' => json_encode([
                        'owner_account_id' => $owner->id,
                        'owner_name' => $owner->owner_name,
                        'transaction_type' => 'advance',
                        'amount' => $validated['amount'],
                        'currency' => 'NGN',
                        'transaction_date' => $validated['transaction_date'],
                        'reference' => $validated['reference'],
                        'evidence_path' => $storedPath,
                        'evidence_sha256' => $fileHash,
                        'evidence_original_name' => $file->getClientOriginalName(),
                        'evidence_bytes' => $file->getSize(),
                        'status' => 'pending',
                    ]),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'created_at' => now(),
                ]);
            });

            return back()->with(
                'success',
                'Owner advance recorded as pending. Verify the matching bank receipt through Bank Deposits before it is posted.'
            );
        } catch (Throwable $exception) {
            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }

            report($exception);

            return back()->withInput()->with(
                'error',
                $exception instanceof RuntimeException
                    ? $exception->getMessage()
                    : 'Owner advance could not be recorded. Check the application logs.'
            );
        }
    }

    public function evidence(TreasuryOwnerTransaction $ownerTransaction)
    {
        $path = (string) $ownerTransaction->evidence_path;

        if (
            !str_starts_with($path, 'treasury/owner-transactions/') ||
            str_contains($path, '..') ||
            !in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), [
                'pdf', 'jpg', 'jpeg', 'png',
            ], true) ||
            !Storage::disk('local')->exists($path)
        ) {
            abort(404);
        }

        return Storage::disk('local')->download(
            $path,
            'owner-advance-' . $ownerTransaction->id . '.' .
                strtolower(pathinfo($path, PATHINFO_EXTENSION))
        );
    }

    private function formatMoney(string $amount): string
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '00');

        return number_format((int) $whole) . '.' . str_pad(substr($fraction, 0, 2), 2, '0');
    }
    private function amountInMinorUnits(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }
}
