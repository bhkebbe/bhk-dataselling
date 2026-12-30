<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AirtimeToCashTransaction;
use App\Models\TreasuryAirtimeToCashSettlement;
use App\Models\TreasuryBankTransaction;
use App\Services\Treasury\AirtimeToCashSettlementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class TreasuryAirtimeToCashSettlementController extends Controller
{
    public function __construct(
        private AirtimeToCashSettlementService $settlementService
    ) {
    }

    public function index()
    {
        $eligibleTransactions = AirtimeToCashTransaction::query()
            ->with(['user', 'walletTransaction'])
            ->where('status', 'successful')
            ->whereNotNull('wallet_transaction_id')
            ->whereDoesntHave('treasurySettlement')
            ->latest('id')
            ->limit(100)
            ->get();

        $eligibleBankTransactions = TreasuryBankTransaction::query()
            ->with('bankAccount')
            ->where('transaction_type', 'credit')
            ->where('currency', 'NGN')
            ->where('reconciliation_status', 'unmatched')
            ->whereDoesntHave('airtimeToCashSettlement')
            ->whereHas('bankAccount', function ($query) {
                $query->where('is_active', true)
                    ->where('currency', 'NGN');
            })
            ->orderByDesc('transaction_date')
            ->limit(100)
            ->get();

        $settlements = TreasuryAirtimeToCashSettlement::query()
            ->with([
                'airtimeToCashTransaction.user',
                'bankTransaction.bankAccount',
                'recorder',
                'verifier',
                'journalEntry',
            ])
            ->latest('id')
            ->paginate(20);

        return view('admin.treasury.airtime-to-cash-settlements.index', [
            'eligibleTransactions' => $eligibleTransactions,
            'eligibleBankTransactions' => $eligibleBankTransactions,
            'settlements' => $settlements,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'airtime_to_cash_transaction_id' => [
                'required', 'integer', 'min:1',
                'exists:airtime_to_cash_transactions,id',
            ],
            'bank_transaction_id' => [
                'required', 'integer', 'min:1',
                'exists:treasury_bank_transactions,id',
            ],
            'evidence' => [
                'required', 'file', 'max:5120',
                'mimes:pdf,jpg,jpeg,png',
            ],
        ]);

        $path = $request->file('evidence')->store(
            'treasury/airtime-to-cash-settlements',
            'local'
        );

        if (!$path) {
            throw ValidationException::withMessages([
                'evidence' => 'The evidence file could not be stored. Please try again.',
            ]);
        }

        try {
            $this->settlementService->registerBankTransfer(
                (int) $validated['airtime_to_cash_transaction_id'],
                (int) $validated['bank_transaction_id'],
                (int) $request->user()->id,
                $path,
                null
            );
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return redirect()
            ->route('admin.treasury.airtime-to-cash-settlements.index')
            ->with('success', 'Bank transfer recorded. It is awaiting independent verification.');
    }

    public function verify(Request $request, TreasuryAirtimeToCashSettlement $settlement)
    {
        $validated = $request->validate([
            'verification_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->settlementService->verifyAndPost(
            (int) $settlement->id,
            (int) $request->user()->id,
            $validated['verification_note'] ?? null
        );

        return redirect()
            ->route('admin.treasury.airtime-to-cash-settlements.index')
            ->with('success', 'Settlement independently verified and journal posted.');
    }

    public function evidence(TreasuryAirtimeToCashSettlement $settlement)
    {
        $path = (string) $settlement->evidence_path;
        $prefix = 'treasury/airtime-to-cash-settlements/';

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
            'ATC-settlement-evidence-' . $settlement->id . '.' . $extension
        );
    }
}
