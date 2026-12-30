<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\RegistrationOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class AgentRegisteredUserController extends Controller
{
    /**
     * Show Agent registration page.
     */
    public function create(): View|RedirectResponse
    {
        if (Auth::check()) {
            if (Auth::user()->role === 'agent') {
                return redirect()->route('agent.dashboard');
            }

            return redirect()->route('dashboard');
        }

        return view('agent.auth.register');
    }

    /**
     * Start Agent registration.
     *
     * The real User account is not created yet.
     * The registration is stored temporarily until
     * the email OTP is successfully verified.
     */
    public function store(
        Request $request,
        RegistrationOtpService $otpService
    ): RedirectResponse {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                'unique:users,email',
            ],

            'phone' => [
                'required',
                'string',
                'max:20',
                'unique:users,phone',
            ],

            'password' => [
                'required',
                'confirmed',
                Rules\Password::defaults(),
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Generate Agent Referral Code
        |--------------------------------------------------------------------------
        */

        $referralCode = $this->generateReferralCode();

        /*
        |--------------------------------------------------------------------------
        | Create Pending Registration
        |--------------------------------------------------------------------------
        |
        | The User record is NOT created yet.
        | Email OTP verification must happen first.
        |
        */

        $pendingRegistration = $otpService->createPendingRegistration([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'role' => 'agent',
            'password' => Hash::make($validated['password']),
        ]);

        /*
        |--------------------------------------------------------------------------
        | Store information needed after OTP verification
        |--------------------------------------------------------------------------
        */

        $request->session()->put(
            'pending_registration_id',
            $pendingRegistration->id
        );

        $request->session()->put(
            'pending_registration_referral_code',
            $referralCode
        );

        /*
        |--------------------------------------------------------------------------
        | Redirect to OTP verification
        |--------------------------------------------------------------------------
        */

        return redirect()
            ->route('registration.otp.show')
            ->with(
                'success',
                'A verification code has been sent to your email address.'
            );
    }

    /**
     * Generate a unique Agent referral code.
     */
    private function generateReferralCode(): string
    {
        do {
            $code = 'AGT-' . strtoupper(
                \Illuminate\Support\Str::random(8)
            );
        } while (
            \App\Models\User::where(
                'referral_code',
                $code
            )->exists()
        );

        return $code;
    }
}
