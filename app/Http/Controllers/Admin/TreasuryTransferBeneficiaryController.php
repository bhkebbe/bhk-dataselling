<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TreasuryTransferBeneficiary;
use App\Services\Treasury\TransferBeneficiaryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class TreasuryTransferBeneficiaryController extends Controller
{
    public function __construct(
        private readonly TransferBeneficiaryService $beneficiaryService
    ) {}

    public function index(): View
    {
        $beneficiaries = TreasuryTransferBeneficiary::query()
            ->with(['creator', 'verifier'])
            ->withCount('outboundTransfers')
            ->orderByDesc('created_at')
            ->paginate(20);

        return view(
            'admin.treasury.transfer-beneficiaries.index',
            compact('beneficiaries')
        );
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'recipient_type' => ['required', 'in:bank,wallet'],
            'beneficiary_name' => ['required', 'string', 'max:150'],
            'institution_name' => [
                'required_if:recipient_type,bank',
                'nullable',
                'string',
                'max:150',
            ],
            'account_number' => [
                'required_if:recipient_type,bank',
                'nullable',
                'regex:/^\d{10}$/',
            ],
            'bank_code' => ['nullable', 'string', 'max:30'],
            'wallet_provider' => [
                'required_if:recipient_type,wallet',
                'nullable',
                'string',
                'max:100',
            ],
            'wallet_identifier' => [
                'required_if:recipient_type,wallet',
                'nullable',
                'string',
                'max:150',
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'account_number.regex' => 'Enter a valid 10-digit bank account number.',
        ]);

        try {
            $this->beneficiaryService->create(
                $validated,
                (int) $request->user()->id
            );

            return back()->with(
                'success',
                'Beneficiary registered. Verify the recipient details before using it.'
            );
        } catch (Throwable $exception) {
            report($exception);

            return back()->withInput()->with(
                'error',
                'Beneficiary could not be registered. Check the application logs.'
            );
        }
    }

    public function verify(
        Request $request,
        TreasuryTransferBeneficiary $beneficiary
    ): RedirectResponse {
        try {
            $this->beneficiaryService->verify(
                (int) $beneficiary->id,
                (int) $request->user()->id
            );

            return back()->with(
                'success',
                'Beneficiary marked as verified. Confirm that the recipient details were checked.'
            );
        } catch (Throwable $exception) {
            report($exception);

            return back()->with(
                'error',
                $exception->getMessage() ?: 'Beneficiary verification failed.'
            );
        }
    }

    public function toggle(
        Request $request,
        TreasuryTransferBeneficiary $beneficiary
    ): RedirectResponse {
        try {
            $updated = $this->beneficiaryService->toggleActive(
                (int) $beneficiary->id,
                (int) $request->user()->id
            );

            return back()->with(
                'success',
                $updated->is_active
                    ? 'Beneficiary activated.'
                    : 'Beneficiary deactivated.'
            );
        } catch (Throwable $exception) {
            report($exception);

            return back()->with(
                'error',
                'Beneficiary status could not be changed. Check the application logs.'
            );
        }
    }
}
