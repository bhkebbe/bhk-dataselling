<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DataTransaction;
use App\Services\Providers\SmeApiService;
use App\Services\Data\DataTransactionProcessor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Throwable;

class DataReconciliationController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', 'pending');

        $allowedStatuses = [
            'pending',
            'successful',
            'failed',
            'reversed',
            'all',
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            $status = 'pending';
        }

        $baseQuery = DataTransaction::query()
            ->where('provider', 'smeapi');

        $pendingCount = (clone $baseQuery)
            ->where('status', 'pending')
            ->count();

        $successfulCount = (clone $baseQuery)
            ->where('status', 'successful')
            ->count();

        $failedCount = (clone $baseQuery)
            ->where('status', 'failed')
            ->count();

        $transactions = (clone $baseQuery)
            ->with('user')
            ->when($status !== 'all', function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('reference', 'like', "%{$search}%")
                        ->orWhere('provider_reference', 'like', "%{$search}%")
                        ->orWhere('phone_number', 'like', "%{$search}%")
                        ->orWhere('network', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.data-reconciliation.index', compact(
            'transactions',
            'search',
            'status',
            'pendingCount',
            'successfulCount',
            'failedCount'
        ));
    }

    public function checkStatus(
        Request $request,
        DataTransaction $transaction,
        SmeApiService $provider
    ): RedirectResponse {
        abort_unless($transaction->provider === 'smeapi', 404);

        if ($transaction->status !== 'pending') {
            return back()->with(
                'error',
                'Only pending transactions can be checked from this page.'
            );
        }

        try {
            // Uses the original reference. This does not submit a purchase.
            $result = $provider->checkTransactionStatus(
                $transaction->reference
            );

            // Append the check without destroying previous provider responses
            // or verification history. This action never resolves the transaction.
            $this->appendStatusCheck($transaction->id, [
                'provider' => 'smeapi',
                'checked_at' => now()->toIso8601String(),
                'result' => $result,
            ]);

            $httpStatus = $result['http_status'] ?? 'unknown';
            $providerStatus = is_array($result['body'] ?? null)
                ? ($result['body']['status'] ?? 'unknown')
                : 'unknown';

            return back()->with(
                'success',
                "Status response received for {$transaction->reference}. "
                . "HTTP: {$httpStatus}; provider status: {$providerStatus}. "
                . 'The local transaction remains pending until the provider '
                . 'response is verified.'
            );
        } catch (Throwable $exception) {
            report($exception);

            return back()->with(
                'error',
                'The status check could not be completed. The transaction '
                . 'remains pending. Check the application logs before trying again.'
            );
        }
    }

    public function approve(
        Request $request,
        DataTransaction $transaction,
        DataTransactionProcessor $processor
    ): RedirectResponse {
        abort_unless($transaction->provider === 'smeapi', 404);

        $validated = $request->validate([
            'resolution_note' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        try {
            $processed = $processor->processVerifiedOutcome(
                $transaction,
                'delivered',
                [
                    'verification_source' => 'manual_admin_resolution',
                    'resolution_note' => $validated['resolution_note'],
                    'resolved_by' => $request->user()->id,
                    'admin_confirmation' => true,
                ]
            );

            if ($processed->status !== 'successful') {
                return back()->with(
                    'error',
                    'This Data transaction has already been resolved or could not be approved.'
                );
            }

            return back()->with(
                'success',
                'Data delivery approved and recorded in the Central Ledger.'
            );
        } catch (Throwable $exception) {
            report($exception);

            return back()->with(
                'error',
                'Data approval could not be completed. Check the transaction and application logs.'
            );
        }
    }

    public function reject(
        Request $request,
        DataTransaction $transaction,
        DataTransactionProcessor $processor
    ): RedirectResponse {
        abort_unless($transaction->provider === 'smeapi', 404);

        $validated = $request->validate([
            'resolution_note' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        try {
            $processed = $processor->processVerifiedOutcome(
                $transaction,
                'failed',
                [
                    'verification_source' => 'manual_admin_resolution',
                    'resolution_note' => $validated['resolution_note'],
                    'resolved_by' => $request->user()->id,
                    'admin_confirmation' => true,
                ]
            );

            if ($processed->status !== 'reversed') {
                return back()->with(
                    'error',
                    'This Data transaction has already been resolved or could not be rejected.'
                );
            }

            return back()->with(
                'success',
                'Data transaction reversed, customer refunded, and Central Ledger updated.'
            );
        } catch (Throwable $exception) {
            report($exception);

            return back()->with(
                'error',
                'Data rejection or refund could not be completed. Check the transaction and application logs.'
            );
        }
    }

    private function appendStatusCheck(int $transactionId, array $check): void
    {
        DB::transaction(function () use ($transactionId, $check): void {
            $transaction = DataTransaction::query()
                ->whereKey($transactionId)
                ->lockForUpdate()
                ->first();

            if (!$transaction || $transaction->status !== 'pending') {
                return;
            }

            $existing = $transaction->provider_response;

            if (is_array($existing)) {
                $data = $existing;
            } elseif (is_string($existing) && $existing !== '') {
                $decoded = json_decode($existing, true);
                $data = is_array($decoded)
                    ? $decoded
                    : ['original_provider_response' => $existing];
            } else {
                $data = [];
            }

            $history = $data['status_check_history'] ?? [];
            if (!is_array($history)) {
                $history = [];
            }

            $history[] = $check;
            $data['status_check_history'] = $history;
            $data['last_status_check'] = $check;

            $transaction->update([
                'provider_response' => json_encode(
                    $data,
                    JSON_UNESCAPED_UNICODE
                    | JSON_UNESCAPED_SLASHES
                    | JSON_INVALID_UTF8_SUBSTITUTE
                    | JSON_THROW_ON_ERROR
                ),
            ]);
        }, 5);
    }

}
