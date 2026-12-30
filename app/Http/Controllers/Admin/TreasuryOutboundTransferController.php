<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChartOfAccount;
use App\Models\TreasuryBankAccount;
use App\Models\TreasuryOutboundTransfer;
use App\Models\TreasuryTransferBeneficiary;
use App\Services\Treasury\OutboundTransferService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class TreasuryOutboundTransferController extends Controller
{
    public function __construct(
        private OutboundTransferService $transferService
    ) {
    }

    public function index(Request $request)
    {
        $query = TreasuryOutboundTransfer::query()
            ->with([
                'sourceBankAccount',
                'beneficiary',
                'counterpartChartAccount',
                'creator',
                'approver',
            ]);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());

            $query->where(function ($builder) use ($search) {
                $builder->where('reference', 'like', "%{$search}%")
                    ->orWhere('payment_reference', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $transfers = $query->latest('id')->paginate(20)->withQueryString();

        $statuses = [
            TreasuryOutboundTransfer::STATUS_DRAFT,
            TreasuryOutboundTransfer::STATUS_PENDING_APPROVAL,
            TreasuryOutboundTransfer::STATUS_APPROVED,
            TreasuryOutboundTransfer::STATUS_AWAITING_CONFIRMATION,
            TreasuryOutboundTransfer::STATUS_SUCCESSFUL,
            TreasuryOutboundTransfer::STATUS_FAILED,
            TreasuryOutboundTransfer::STATUS_UNCERTAIN,
            TreasuryOutboundTransfer::STATUS_CANCELLED,
            TreasuryOutboundTransfer::STATUS_RECONCILED,
        ];

        $statistics = [
            'total' => TreasuryOutboundTransfer::count(),
            'draft' => TreasuryOutboundTransfer::where('status', 'draft')->count(),
            'pending' => TreasuryOutboundTransfer::where('status', 'pending_approval')->count(),
            'awaiting' => TreasuryOutboundTransfer::where('status', 'awaiting_confirmation')->count(),
            'successful' => TreasuryOutboundTransfer::whereIn('status', ['successful', 'reconciled'])->count(),
            'uncertain' => TreasuryOutboundTransfer::where('status', 'uncertain')->count(),
        ];

        return view('admin.treasury.outbound-transfers.index', compact(
            'transfers',
            'statuses',
            'statistics'
        ));
    }

    public function create()
    {
        $bankAccounts = TreasuryBankAccount::query()
            ->where('is_active', true)
            ->where('currency', 'NGN')
            ->with('chartOfAccount')
            ->orderByDesc('is_primary')
            ->orderBy('bank_name')
            ->get();

        $beneficiaries = TreasuryTransferBeneficiary::query()
            ->where('is_active', true)
            ->where('verification_status', 'verified')
            ->where('currency', 'NGN')
            ->orderBy('beneficiary_name')
            ->get();

        $chartAccounts = ChartOfAccount::query()
            ->where('is_active', true)
            ->whereDoesntHave('children')
            ->orderBy('account_code')
            ->get();

        return view('admin.treasury.outbound-transfers.create', compact(
            'bankAccounts',
            'beneficiaries',
            'chartAccounts'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'source_bank_account_id' => ['required', 'integer', 'exists:treasury_bank_accounts,id'],
            'beneficiary_id' => ['required', 'integer', 'exists:treasury_transfer_beneficiaries,id'],
            'counterpart_chart_account_id' => ['required', 'integer', 'exists:chart_of_accounts,id'],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'fee_amount' => ['nullable', 'numeric', 'gte:0', 'decimal:0,2'],
            'purpose_category' => ['required', 'string', 'max:60'],
            'description' => ['required', 'string', 'max:5000'],
            'execution_method' => ['required', 'in:manual'],
        ]);

        $validated['fee_amount'] = $validated['fee_amount'] ?? '0';

        $transfer = $this->transferService->createDraft(
            $validated,
            (int) $request->user()->id
        );

        return redirect()
            ->route('admin.treasury.outbound-transfers.show', $transfer)
            ->with('success', 'Transfer draft created. No payment has been made.');
    }

    public function show(TreasuryOutboundTransfer $transfer)
    {
        $transfer->load([
            'sourceBankAccount',
            'beneficiary',
            'counterpartChartAccount',
            'creator',
            'approver',
            'initiator',
            'verifier',
            'journalEntry.lines.account',
            'events.actor',
        ]);

        return view('admin.treasury.outbound-transfers.show', compact('transfer'));
    }

    public function submit(Request $request, TreasuryOutboundTransfer $transfer)
    {
        $this->transferService->submitForApproval(
            (int) $transfer->id,
            (int) $request->user()->id
        );

        return back()->with('success', 'Transfer submitted for approval.');
    }

    public function approve(Request $request, TreasuryOutboundTransfer $transfer)
    {
        $this->transferService->approve(
            (int) $transfer->id,
            (int) $request->user()->id
        );

        return back()->with('success', 'Transfer approved. No payment has been made.');
    }

    public function initiate(Request $request, TreasuryOutboundTransfer $transfer)
    {
        $validated = $request->validate([
            'payment_reference' => ['required', 'string', 'max:150'],
            'evidence' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $evidencePath = $request->file('evidence')->store(
            'treasury/outbound-transfers',
            'local'
        );

        try {
            $this->transferService->recordManualInitiation(
                (int) $transfer->id,
                (int) $request->user()->id,
                $validated['payment_reference'],
                $evidencePath
            );
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($evidencePath);
            throw $exception;
        }

        return back()->with(
            'success',
            'Manual payment details recorded. The transfer is awaiting verification.'
        );
    }

    public function verify(Request $request, TreasuryOutboundTransfer $transfer)
    {
        $validated = $request->validate([
            'verification_note' => ['nullable', 'string', 'max:1000'],
            'confirm_accounting_posting' => ['required', 'accepted'],
        ]);

        $journal = $this->transferService->verifyManualTransfer(
            (int) $transfer->id,
            (int) $request->user()->id,
            $validated['verification_note'] ?? null
        );

        return back()->with(
            'success',
            'Manual transfer verified and accounting journal ' .
            $journal->entry_number . ' posted.'
        );
    }

    public function cancel(Request $request, TreasuryOutboundTransfer $transfer)
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $this->transferService->cancel(
            (int) $transfer->id,
            (int) $request->user()->id,
            $validated['reason']
        );

        return back()->with('success', 'Transfer cancelled.');
    }
}
