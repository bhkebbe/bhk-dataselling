<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TreasuryBankDeposit;
use App\Models\TreasuryBankDepositInvestigation;
use App\Models\TreasuryBankDepositInvestigationEntry;
use App\Services\Treasury\BankDepositInvestigationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class TreasuryBankDepositInvestigationController extends Controller
{
    public function __construct(
        private BankDepositInvestigationService $investigationService
    ) {
    }

    public function open(
        Request $request,
        TreasuryBankDeposit $deposit
    ): RedirectResponse {
        $validated = $request->validate([
            'note' => ['required', 'string', 'min:10', 'max:5000'],
            'evidence' => [
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],
        ]);

        $file = $request->file('evidence');
        $path = null;
        $sha256 = null;

        if ($file) {
            $realPath = $file->getRealPath();
            $sha256 = $realPath ? hash_file('sha256', $realPath) : false;

            if (!is_string($sha256)) {
                throw ValidationException::withMessages([
                    'evidence' => 'The evidence file could not be verified.',
                ]);
            }

            $path = $file->store(
                'treasury/bank-deposit-investigations',
                'local'
            );

            if (!is_string($path) || $path === '') {
                throw ValidationException::withMessages([
                    'evidence' => 'The evidence file could not be stored privately.',
                ]);
            }
        }

        try {
            $this->investigationService->open(
                (int) $deposit->id,
                (int) $request->user()->id,
                $validated['note'],
                $path,
                $sha256 ?: null,
                $file ? [
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => (string) $file->getMimeType(),
                    'size_bytes' => (int) $file->getSize(),
                ] : []
            );
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }

        return redirect()
            ->route('admin.treasury.bank-deposits.index')
            ->with('success', 'Investigation entry recorded. The original deposit remains unchanged.');
    }

    public function submit(
        Request $request,
        TreasuryBankDepositInvestigation $investigation
    ): RedirectResponse {
        $validated = $request->validate([
            'note' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        $this->investigationService->submitForReview(
            (int) $investigation->id,
            (int) $request->user()->id,
            $validated['note']
        );

        return redirect()
            ->route('admin.treasury.bank-deposits.index')
            ->with('success', 'Investigation submitted for independent review.');
    }

    public function decide(
        Request $request,
        TreasuryBankDepositInvestigation $investigation
    ): RedirectResponse {
        $validated = $request->validate([
            'decision' => ['required', 'in:resolved,rejected'],
            'note' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        $this->investigationService->decide(
            (int) $investigation->id,
            (int) $request->user()->id,
            $validated['decision'],
            $validated['note']
        );

        return redirect()
            ->route('admin.treasury.bank-deposits.index')
            ->with(
                'success',
                'Investigation decision recorded. No accounting journal was posted.'
            );
    }

    public function evidence(
        TreasuryBankDepositInvestigation $investigation,
        TreasuryBankDepositInvestigationEntry $entry
    ): StreamedResponse {
        abort_unless(
            (int) $entry->investigation_id === (int) $investigation->id,
            404
        );

        $path = (string) $entry->evidence_path;
        $prefix = 'treasury/bank-deposit-investigations/';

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
            'deposit-investigation-' . $investigation->id .
            '-entry-' . $entry->id . '.' . $extension
        );
    }
}
