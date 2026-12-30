<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SettlementBatch;
use App\Models\ProviderSettlement;
use App\Services\Treasury\Settlements\PaystackSettlementCsvParser;
use App\Services\Treasury\Settlements\SettlementImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TreasuryProviderSettlementController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'provider' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'string', 'max:30'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]);

        $query = SettlementBatch::query()
            ->withCount('settlements')
            ->latest('imported_at')
            ->latest('id');

        if ($request->filled('provider')) {
            $query->where('provider', strtolower(trim($request->provider)));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('period_start', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('period_end', '<=', $request->date_to);
        }

        $batches = $query->paginate(20)->withQueryString();

        return view('admin.treasury.provider-settlements.index', compact('batches'));
    }

    public function store(
        Request $request,
        PaystackSettlementCsvParser $parser,
        SettlementImportService $importService
    ): RedirectResponse {
        $validated = $request->validate([
            'file' => ['required', 'file', 'max:5120', 'extensions:csv'],
        ]);

        $file = $validated['file'];
        $realPath = $file->getRealPath();

        if ($realPath === false || !is_readable($realPath)) {
            throw ValidationException::withMessages([
                'file' => 'The uploaded CSV file cannot be read.',
            ]);
        }

        // Parse and validate the complete file before creating any records.
        $parsed = $parser->parse($realPath);

        $batch = $importService->import(
            'paystack',
            $file,
            $parsed,
            (int) $request->user()->id
        );

        return redirect()
            ->route('admin.treasury.provider-settlements.show', $batch)
            ->with(
                'success',
                'Paystack settlement statement imported. No bank transaction was matched and no accounting journal was posted.'
            );
    }

    public function show(SettlementBatch $batch): View
    {
        $settlements = ProviderSettlement::query()
            ->where('settlement_batch_id', $batch->id)
            ->orderBy('payout_date')
            ->orderBy('id')
            ->paginate(50);

        return view('admin.treasury.provider-settlements.show', compact(
            'batch',
            'settlements'
        ));
    }

    public function evidence(SettlementBatch $batch): StreamedResponse
    {
        $metadata = $batch->metadata ?? [];
        $path = $metadata['evidence_path'] ?? null;
        $disk = $metadata['storage_disk'] ?? null;

        abort_unless(
            $disk === 'local'
            && is_string($path)
            && str_starts_with($path, 'treasury/provider-settlements/')
            && !str_contains($path, '..')
            && Storage::disk('local')->exists($path),
            404
        );

        $filename = basename($batch->original_filename ?: 'provider-settlement.csv');

        return Storage::disk('local')->download($path, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
