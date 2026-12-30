<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AgentAuthenticatedSessionController extends Controller
{
    /**
     * Show Agent login page.
     */
    public function create(): View|RedirectResponse
    {
        if (Auth::check()) {
            if (Auth::user()->role === 'agent') {
                return redirect()->route('agent.dashboard');
            }

            return redirect()->route('dashboard');
        }

        return view('agent.auth.login');
    }

    /**
     * Authenticate Agent.
     */
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => [
                'required',
                'email',
            ],

            'password' => [
                'required',
                'string',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Agent Portal Role Restriction
        |--------------------------------------------------------------------------
        | Only users whose role is "agent" can authenticate through
        | the Agent login portal.
        */

        $credentials['role'] = 'agent';

        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'The email or password is incorrect, or this account is not an Agent account.',
                ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Regenerate Session
        |--------------------------------------------------------------------------
        */

        $request->session()->regenerate();

        /*
        |--------------------------------------------------------------------------
        | Agent Dashboard
        |--------------------------------------------------------------------------
        | Do NOT use redirect()->intended() here.
        | Agent login must always enter the Agent portal.
        */

        return redirect()
            ->route('agent.dashboard')
            ->with(
                'success',
                'Welcome back to your Agent account.'
            );
    }

    /**
     * Logout Agent.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()
            ->to('/agent/register')
            ->with(
                'success',
                'You have been logged out successfully.'
            );
    }
}