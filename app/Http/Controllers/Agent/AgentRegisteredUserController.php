<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AgentRegisteredUserController extends Controller
{
    /**
     * Display the agent registration page.
     */
    public function create(): View
    {
        return view('agent.auth.register');
    }

    /**
     * Handle agent registration.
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
                'string',
                'email',
                'max:255',
                'unique:users,email',
            ],

            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                'regex:/[A-Za-z]/',
                'regex:/[0-9]/',
                'regex:/[^A-Za-z0-9]/',
            ],
        ], [
            'password.min' =>
                'Password must be at least 8 characters.',

            'password.regex' =>
                'Password must contain at least one letter, one number, and one special character.',

            'password.confirmed' =>
                'Passwords do not match.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => 'agent',
            'referral_code' => strtoupper(Str::random(10)),
        ]);

        event(new Registered($user));

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()
            ->route('agent.dashboard')
            ->with(
                'success',
                'Agent account created successfully. Welcome to SSAHMA.'
            );
    }
}
