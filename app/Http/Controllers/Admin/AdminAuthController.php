<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminAuthController extends Controller
{
    /**
     * Display the admin login page.
     */
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return match (Auth::user()->role) {
                'admin' => redirect()->route('admin.dashboard'),
                'agent' => redirect()->route('agent.dashboard'),
                default => redirect()->route('dashboard'),
            };
        }

        return view('admin.auth.admin-login');
    }


    /**
     * Authenticate administrator.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
            ],

            'password' => [
                'required',
                'string',
                'max:255',
            ],
        ]);


        /*
        |--------------------------------------------------------------------------
        | Administrator Login Rate Limiting
        |--------------------------------------------------------------------------
        */

        $throttleKey = Str::transliterate(
            Str::lower(trim($credentials['email'])) . '|' . $request->ip()
        );

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
                ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Admin-only authentication
        |--------------------------------------------------------------------------
        |
        | Customer credentials → rejected
        | Agent credentials    → rejected
        | Admin credentials    → accepted
        |
        */

        if (!Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            'role' => 'admin',
        ], $request->boolean('remember'))) {

            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'The administrator email or password is incorrect.',
                ]);
        }

        RateLimiter::clear($throttleKey);


        /*
        |--------------------------------------------------------------------------
        | Prevent session fixation
        |--------------------------------------------------------------------------
        */

        $request->session()->regenerate();


        /*
        |--------------------------------------------------------------------------
        | Final role verification
        |--------------------------------------------------------------------------
        */

        $user = $request->user();

        if (!$user || $user->role !== 'admin') {

            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'You are not authorized to access the administrator portal.',
                ]);
        }


        /*
        |--------------------------------------------------------------------------
        | Admin dashboard
        |--------------------------------------------------------------------------
        */

        return redirect()
            ->intended(route('admin.dashboard'))
            ->with('success', 'Welcome to the Admin Portal.');
    }


    /**
     * Log the administrator out.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('admin.login')
            ->with('success', 'You have been logged out successfully.');
    }
}