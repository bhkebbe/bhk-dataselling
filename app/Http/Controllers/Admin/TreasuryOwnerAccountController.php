<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TreasuryOwnerAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class TreasuryOwnerAccountController extends Controller
{
    public function index(Request $request): View
    {
        $query = TreasuryOwnerAccount::query()
            ->with('creator')
            ->withCount('transactions')
            ->orderByDesc('created_at');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));

            $query->where(function ($builder) use ($search) {
                $builder->where('owner_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if (in_array($request->input('status'), ['active', 'inactive'], true)) {
            $query->where('status', $request->input('status'));
        }

        $accounts = $query->paginate(20)->withQueryString();

        return view('admin.treasury.owner-accounts.index', compact('accounts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'owner_name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            DB::transaction(function () use ($validated, $request) {
                $owner = TreasuryOwnerAccount::create([
                    'owner_name' => trim($validated['owner_name']),
                    'email' => $validated['email'] ?? null,
                    'phone' => $validated['phone'] ?? null,
                    'currency' => 'NGN',
                    'status' => 'active',
                    'notes' => $validated['notes'] ?? null,
                    'created_by' => (int) $request->user()->id,
                ]);

                $this->audit(
                    'treasury.owner_account.created',
                    $owner,
                    null,
                    [
                        'owner_name' => $owner->owner_name,
                        'email' => $owner->email,
                        'phone' => $owner->phone,
                        'currency' => $owner->currency,
                        'status' => $owner->status,
                    ],
                    (int) $request->user()->id
                );
            });

            return back()->with('success', 'Owner account registered successfully.');
        } catch (Throwable $exception) {
            report($exception);

            return back()->withInput()->with(
                'error',
                'Owner account could not be registered. Check the application logs.'
            );
        }
    }

    public function update(
        Request $request,
        TreasuryOwnerAccount $ownerAccount
    ): RedirectResponse {
        $validated = $request->validate([
            'owner_name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            DB::transaction(function () use ($validated, $ownerAccount, $request) {
                $owner = TreasuryOwnerAccount::query()
                    ->lockForUpdate()
                    ->findOrFail($ownerAccount->id);

                $oldValues = [
                    'owner_name' => $owner->owner_name,
                    'email' => $owner->email,
                    'phone' => $owner->phone,
                    'notes' => $owner->notes,
                ];

                $owner->owner_name = trim($validated['owner_name']);
                $owner->email = $validated['email'] ?? null;
                $owner->phone = $validated['phone'] ?? null;
                $owner->notes = $validated['notes'] ?? null;
                $owner->save();

                $this->audit(
                    'treasury.owner_account.updated',
                    $owner,
                    $oldValues,
                    [
                        'owner_name' => $owner->owner_name,
                        'email' => $owner->email,
                        'phone' => $owner->phone,
                        'notes' => $owner->notes,
                    ],
                    (int) $request->user()->id
                );
            });

            return back()->with('success', 'Owner account updated successfully.');
        } catch (Throwable $exception) {
            report($exception);

            return back()->withInput()->with(
                'error',
                'Owner account could not be updated. Check the application logs.'
            );
        }
    }

    public function toggle(
        Request $request,
        TreasuryOwnerAccount $ownerAccount
    ): RedirectResponse {
        try {
            DB::transaction(function () use ($request, $ownerAccount) {
                $owner = TreasuryOwnerAccount::query()
                    ->lockForUpdate()
                    ->findOrFail($ownerAccount->id);

                if ($owner->status === 'active') {
                    $hasPendingTransactions = $owner->transactions()
                        ->where('status', 'pending')
                        ->exists();

                    if ($hasPendingTransactions) {
                        throw new RuntimeException(
                            'This owner has pending transactions. Resolve them before deactivation.'
                        );
                    }
                }

                $oldStatus = $owner->status;
                $owner->status = $owner->status === 'active' ? 'inactive' : 'active';
                $owner->save();

                $this->audit(
                    'treasury.owner_account.status_changed',
                    $owner,
                    ['status' => $oldStatus],
                    ['status' => $owner->status],
                    (int) $request->user()->id
                );
            });

            return back()->with('success', 'Owner account status updated.');
        } catch (Throwable $exception) {
            report($exception);

            return back()->with(
                'error',
                $exception instanceof RuntimeException
                    ? $exception->getMessage()
                    : 'Owner account status could not be changed.'
            );
        }
    }

    private function audit(
        string $action,
        TreasuryOwnerAccount $owner,
        ?array $oldValues,
        array $newValues,
        int $userId
    ): void {
        DB::table('treasury_audit_logs')->insert([
            'user_id' => $userId,
            'action' => $action,
            'auditable_type' => TreasuryOwnerAccount::class,
            'auditable_id' => $owner->id,
            'reference' => 'OWNER-ACCOUNT-' . $owner->id,
            'old_values' => $oldValues ? json_encode($oldValues) : null,
            'new_values' => json_encode($newValues),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }
}
