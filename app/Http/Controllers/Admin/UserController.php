<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Display all users.
     */
    public function index(Request $request): View
    {
        $search = $request->input('search');
        $role = $request->input('role');

        $users = User::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($role, function ($query, $role) {
                $query->where('role', $role);
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', compact(
            'users',
            'search',
            'role'
        ));
    }


    /**
     * Show the create-user form.
     */
    public function create(): View
    {
        return view('admin.users.create');
    }


    /**
     * Store a newly created user.
     *
     * Only customer and agent accounts can be created
     * from the Users CRUD.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email',
            ],

            'role' => [
                'required',
                'in:customer,agent',
            ],

            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with(
                'success',
                'User has been created successfully.'
            );
    }


    /**
     * Display a specific user.
     */
    public function show(User $user): View
    {
        return view('admin.users.show', compact('user'));
    }


    /**
     * Show the edit-user form.
     */
    public function edit(User $user): View
    {
        return view('admin.users.edit', compact('user'));
    }


    /**
     * Update a user.
     *
     * The administrator account is protected and
     * cannot be changed into another role.
     */
    public function update(
        Request $request,
        User $user
    ): RedirectResponse {
        /*
         * If this is the administrator account,
         * it must remain administrator.
         */
        if ($user->role === 'admin') {

            $validated = $request->validate([
                'name' => [
                    'required',
                    'string',
                    'max:255',
                ],

                'email' => [
                    'required',
                    'email',
                    'max:255',
                    'unique:users,email,' . $user->id,
                ],

                'password' => [
                    'nullable',
                    'string',
                    'min:8',
                    'confirmed',
                ],
            ]);

            $user->name = $validated['name'];

            $emailChanged = $user->email !== $validated['email'];
            $user->email = $validated['email'];

            if ($emailChanged) {
                $user->email_verified_at = null;
            }

            if (!empty($validated['password'])) {
                $user->password = Hash::make(
                    $validated['password']
                );
            }

            $user->save();

            return redirect()
                ->route('admin.users.index')
                ->with(
                    'success',
                    'Administrator account has been updated successfully.'
                );
        }


        /*
         * Customer and agent accounts.
         */
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email,' . $user->id,
            ],

            'role' => [
                'required',
                'in:customer,agent',
            ],

            'password' => [
                'nullable',
                'string',
                'min:8',
                'confirmed',
            ],
        ]);


        $user->name = $validated['name'];

        $emailChanged = $user->email !== $validated['email'];
        $user->email = $validated['email'];

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->role = $validated['role'];


        /*
         * Only change the password when a new
         * password was entered.
         */
        if (!empty($validated['password'])) {
            $user->password = Hash::make(
                $validated['password']
            );
        }

        $user->save();

        return redirect()
            ->route('admin.users.index')
            ->with(
                'success',
                'User has been updated successfully.'
            );
    }


    /**
     * Update a user's role.
     *
     * Only customer and agent roles can be changed
     * from the role-management control.
     */
    public function updateRole(
        Request $request,
        User $user
    ): RedirectResponse {
        /*
         * Never allow the administrator account
         * to have its role changed.
         */
        if ($user->role === 'admin') {
            return back()->with(
                'error',
                'The administrator account cannot have its role changed.'
            );
        }


        $validated = $request->validate([
            'role' => [
                'required',
                'in:customer,agent',
            ],
        ]);


        $user->role = $validated['role'];
        $user->save();

        return back()->with(
            'success',
            "The role for {$user->name} has been updated to {$user->role}."
        );
    }


    /**
     * Delete a user.
     *
     * The administrator account cannot be deleted
     * from the Users management screen.
     */
    public function destroy(
        Request $request,
        User $user
    ): RedirectResponse {
        /*
         * Never allow deletion of any administrator account.
         */
        if ($user->role === 'admin') {
            return back()->with(
                'error',
                'The administrator account cannot be deleted.'
            );
        }


        /*
         * Extra protection against deleting
         * the currently logged-in account.
         */
        if ($user->id === $request->user()->id) {
            return back()->with(
                'error',
                'You cannot delete your own account.'
            );
        }


        /*
         * Financial and service history must never be removed by
         * deleting a customer or agent account.
         */
        $protectedRelations = [
            ['wallets', 'user_id'],
            ['wallet_transactions', 'user_id'],
            ['wallet_fundings', 'user_id'],
            ['airtime_transactions', 'user_id'],
            ['data_transactions', 'user_id'],
            ['cable_transactions', 'user_id'],
            ['electricity_transactions', 'user_id'],
            ['epin_transactions', 'user_id'],
            ['airtime_to_cash_transactions', 'user_id'],
            ['earnings', 'user_id'],
            ['referral_rewards', 'referrer_id'],
            ['referral_rewards', 'referred_user_id'],
            ['wallet_transfers', 'sender_user_id'],
            ['wallet_transfers', 'recipient_user_id'],
            ['business_financial_entries', 'user_id'],
            ['treasury_owner_transactions', 'recorded_by'],
            ['treasury_owner_transactions', 'verified_by'],
            ['treasury_audit_logs', 'user_id'],
            ['treasury_expenses', 'recorded_by'],
            ['treasury_expenses', 'approved_by'],
            ['treasury_bank_deposits', 'recorded_by'],
            ['treasury_bank_deposits', 'verified_by'],
            ['treasury_bank_transactions', 'imported_by'],
            ['provider_fundings', 'recorded_by'],
            ['provider_fundings', 'verified_by'],
            ['provider_reconciliations', 'reconciled_by'],
            ['provider_reconciliations', 'reviewed_by'],
            ['treasury_bank_deposit_investigations', 'opened_by'],
            ['treasury_bank_deposit_investigations', 'reviewed_by'],
            ['treasury_bank_deposit_investigation_entries', 'created_by'],
        ];

        foreach ($protectedRelations as [$table, $column]) {
            if (
                \Illuminate\Support\Facades\Schema::hasTable($table)
                && \Illuminate\Support\Facades\Schema::hasColumn($table, $column)
                && DB::table($table)->where($column, $user->id)->exists()
            ) {
                return back()->with(
                    'error',
                    'This account has financial or service history and cannot be permanently deleted. Preserve the account and deactivate it instead.'
                );
            }
        }

        $userName = $user->name;

        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with(
                'success',
                "User {$userName} has been deleted successfully."
            );
    }
    /**
     * Manually verify a customer's or agent's email address.
     */
    public function verifyEmail(User $user): RedirectResponse
    {
        abort_unless(in_array($user->role, ['customer', 'agent'], true), 404);

        if ($user->hasVerifiedEmail()) {
            return back()->with('info', 'This email address is already verified.');
        }

        DB::transaction(function () use ($user): void {
            $oldValues = [
                'email_verified_at' => $user->email_verified_at,
            ];

            $user->forceFill([
                'email_verified_at' => now(),
            ])->save();

            DB::table('treasury_audit_logs')->insert([
                'user_id' => auth()->id(),
                'action' => 'user.email_manually_verified',
                'auditable_type' => User::class,
                'auditable_id' => $user->id,
                'reference' => 'USER-EMAIL-VERIFY-' . $user->id,
                'old_values' => json_encode($oldValues),
                'new_values' => json_encode([
                    'email_verified_at' => $user->email_verified_at,
                ]),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'created_at' => now(),
            ]);
        });

        event(new Verified($user));

        return back()->with('success', 'User email verified successfully.');
    }

    /**
     * Resend the standard Laravel email verification notification.
     */
    public function resendVerification(User $user): RedirectResponse
    {
        abort_unless(in_array($user->role, ['customer', 'agent'], true), 404);

        if ($user->hasVerifiedEmail()) {
            return back()->with('info', 'This email address is already verified.');
        }

        $user->sendEmailVerificationNotification();

        return back()->with('success', 'Verification notification requested successfully.');
    }

}