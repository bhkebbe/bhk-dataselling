<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\RegistrationOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function customerCreate(): View
    {
        return view('auth.register');
    }

    public function agentCreate(): View
    {
        return view('auth.agent-register');
    }

    public function customerStore(
        Request $request,
        RegistrationOtpService $otpService
    ): RedirectResponse {
        return $this->startRegistration(
            $request,
            'customer',
            $otpService
        );
    }

    public function agentStore(
        Request $request,
        RegistrationOtpService $otpService
    ): RedirectResponse {
        return $this->startRegistration(
            $request,
            'agent',
            $otpService
        );
    }

    private function startRegistration(
        Request $request,
        string $role,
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

            'referral_code' => [
                'nullable',
                'string',
                'max:50',
                'exists:users,referral_code',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Normalize Referral Code
        |--------------------------------------------------------------------------
        */

        if (!empty($validated['referral_code'])) {
            $validated['referral_code'] = strtoupper(
                trim($validated['referral_code'])
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Start Pending Registration
        |--------------------------------------------------------------------------
        */

        $pendingRegistration = $otpService->createPendingRegistration([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'role' => $role,
            'password' => Hash::make($validated['password']),
        ]);

        /*
        |--------------------------------------------------------------------------
        | Save Registration Session
        |--------------------------------------------------------------------------
        */

        $request->session()->put(
            'pending_registration_id',
            $pendingRegistration->id
        );

        $request->session()->put(
            'pending_registration_referral_code',
            $validated['referral_code'] ?? null
        );

        /*
        |--------------------------------------------------------------------------
        | Go To Email OTP Verification
        |--------------------------------------------------------------------------
        */

        return redirect()
            ->route('registration.otp.show')
            ->with(
                'success',
                'A verification code has been sent to your email address.'
            );
    }
}