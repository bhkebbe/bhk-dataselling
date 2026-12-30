<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Customer login page.
     */
    public function customerCreate(): View
{
    return view('auth.login');
}

    /**
     * Agent login page.
     */
    public function agentCreate(): View
    {
        return view('auth.agent-login');
    }

    /**
     * Admin login page.
     */
    public function adminCreate(): View
    {
        return view('auth.admin-login');
    }

    /**
     * Customer login.
     */
    public function customerStore(LoginRequest $request): RedirectResponse
    {
        return $this->authenticateForRole($request, 'customer');
    }

    /**
     * Agent login.
     */
    public function agentStore(LoginRequest $request): RedirectResponse
    {
        return $this->authenticateForRole($request, 'agent');
    }

    /**
     * Admin login.
     */
    public function adminStore(LoginRequest $request): RedirectResponse
    {
        return $this->authenticateForRole($request, 'admin');
    }

    /**
     * Authenticate the user and make sure the account
     * belongs to the portal being used.
     */
    private function authenticateForRole(
        LoginRequest $request,
        string $expectedRole
    ): RedirectResponse {
        $request->authenticate();

        $request->session()->regenerate();

        $user = Auth::user();

        /*
        |--------------------------------------------------------------------------
        | Make sure the user belongs to this portal
        |--------------------------------------------------------------------------
        */

        if ($user->role !== $expectedRole) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'These login details do not belong to this portal.',
                ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Redirect to the correct dashboard
        |--------------------------------------------------------------------------
        */

        if ($expectedRole === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        if ($expectedRole === 'agent') {
            return redirect()->route('agent.dashboard');
        }

        return redirect()->route('dashboard');
    }

    /**
     * Destroy authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
