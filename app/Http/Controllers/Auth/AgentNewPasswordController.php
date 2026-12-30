<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class AgentNewPasswordController extends Controller
{
    public function create(Request $request): View
    {
        return view('agent.auth.reset-password', [
            'request' => $request,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => [
                'required',
                'confirmed',
                Rules\Password::defaults(),
            ],
        ]);

        // Verify that the email belongs to an agent.
        $agent = User::where('email', $validated['email'])
            ->where('role', 'agent')
            ->first();

        if (!$agent) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'This password reset is only available for agent accounts.',
                ]);
        }

        $status = Password::broker('users')->reset(
            $request->only(
                'email',
                'password',
                'password_confirmation',
                'token'
            ),
            function (User $user) use ($request) {
                // Additional role protection.
                if ($user->role !== 'agent') {
                    return;
                }

                $user->forceFill([
                    'password' => Hash::make($request->password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()
                ->route('agent.register')
                ->with('status', 'Your agent password has been reset successfully. You can now log in.')
            : back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => __($status)]);
    }
}