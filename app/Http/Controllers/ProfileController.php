<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\EmailChangeVerification;
use App\Models\User;
use App\Services\EmailChangeOtpService;
use App\Services\WalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;
use RuntimeException;

class ProfileController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | CUSTOMER PROFILE
    |--------------------------------------------------------------------------
    */

    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('profile.edit', [
            'user' => $user,
            'pendingEmailChange' => EmailChangeVerification::where('user_id', $user->getKey())
                ->whereNull('verified_at')
                ->first(),
        ]);
    }

    public function update(
        ProfileUpdateRequest $request,
        EmailChangeOtpService $emailService
    ): RedirectResponse {
        return $this->updateProfile(
            $request,
            $emailService,
            true
        );
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    /*
    |--------------------------------------------------------------------------
    | ADMIN PROFILE
    |--------------------------------------------------------------------------
    */

    public function adminEdit(Request $request): View
    {
        $user = $request->user();

        return view('admin.profile.edit', [
            'user' => $user,
            'pendingEmailChange' => EmailChangeVerification::where('user_id', $user->getKey())
                ->whereNull('verified_at')
                ->first(),
        ]);
    }

    public function adminUpdate(
        ProfileUpdateRequest $request,
        EmailChangeOtpService $emailService
    ): RedirectResponse {
        return $this->updateProfile(
            $request,
            $emailService,
            false
        );
    }

    public function adminDestroy(Request $request): RedirectResponse
    {
        return back()->with(
            'error',
            'The administrator account cannot be deleted.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | AGENT PROFILE
    |--------------------------------------------------------------------------
    */

    public function agentEdit(Request $request): View
    {
        $user = $request->user();

        return view('agent.profile.edit', [
            'user' => $user,
            'pendingEmailChange' => EmailChangeVerification::where('user_id', $user->getKey())
                ->whereNull('verified_at')
                ->first(),
        ]);
    }

    public function agentUpdate(
        ProfileUpdateRequest $request,
        EmailChangeOtpService $emailService
    ): RedirectResponse {
        return $this->updateProfile(
            $request,
            $emailService,
            true
        );
    }

    public function agentDestroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    /*
    |--------------------------------------------------------------------------
    | SHARED PROFILE UPDATE
    |--------------------------------------------------------------------------
    */

    private function updateProfile(
        ProfileUpdateRequest $request,
        EmailChangeOtpService $emailService,
        bool $initializeWallet
    ): RedirectResponse {
        $user = $request->user();
        $phoneWasMissing = blank($user->phone);

        $validated = $request->validated();
        $newEmail = strtolower(trim($validated['email']));

        // Never save the new email before OTP verification.
        unset($validated['email']);

        $emailChanged = $newEmail !== strtolower($user->email);

        // Complete the OTP request before saving other profile changes.
        if ($emailChanged) {
            try {
                $emailService->requestChange($user, $newEmail);
            } catch (RuntimeException $exception) {
                report($exception);

                return Redirect::route($this->profileRoute($user))
                    ->with('error', $exception->getMessage());
            }
        }

        $user->fill($validated);
        $user->save();

        if ($initializeWallet) {
            app(WalletService::class)->createWallet($user);
        }

        if ($emailChanged) {
            return Redirect::route($this->emailVerificationRoute($user))
                ->with(
                    'status',
                    'A verification code has been sent to your new email address.'
                );
        }

        if ($phoneWasMissing && filled($user->phone)) {
            return Redirect::route(
                $user->role === 'agent'
                    ? 'agent.dashboard'
                    : 'dashboard'
            )->with('status', 'profile-updated');
        }

        return Redirect::route($this->profileRoute($user))
            ->with('status', 'profile-updated');
    }

    /*
    |--------------------------------------------------------------------------
    | EMAIL CHANGE OTP
    |--------------------------------------------------------------------------
    */

    public function showEmailChangeVerification(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        $verification = EmailChangeVerification::where(
            'user_id',
            $user->getKey()
        )->whereNull('verified_at')->first();

        if (!$verification) {
            return Redirect::route($this->profileRoute($user))
                ->with('error', 'There is no pending email change.');
        }

        return view('profile.email-change-verify', [
            'user' => $user,
            'verification' => $verification,
            'profileRoute' => $this->profileRoute($user),
            'verifyRoute' => $this->emailVerificationSubmitRoute($user),
            'resendRoute' => $this->emailResendRoute($user),
        ]);
    }

    public function verifyEmailChange(
        Request $request,
        EmailChangeOtpService $emailService
    ): RedirectResponse {
        $validated = $request->validate([
            'otp' => ['required', 'digits:6'],
        ]);

        $user = $request->user();

        $emailService->verifyChange($user, $validated['otp']);

        return Redirect::route($this->profileRoute($user))
            ->with('status', 'Your email address has been verified and updated successfully.');
    }

    public function resendEmailChangeOtp(
        Request $request,
        EmailChangeOtpService $emailService
    ): RedirectResponse {
        $user = $request->user();

        $verification = EmailChangeVerification::where(
            'user_id',
            $user->getKey()
        )->whereNull('verified_at')->first();

        if (!$verification) {
            return Redirect::route($this->profileRoute($user))
                ->with('error', 'There is no pending email change.');
        }

        try {
            $emailService->requestChange(
                $user,
                $verification->new_email
            );
        } catch (RuntimeException $exception) {
            report($exception);

            return back()->with('error', $exception->getMessage());
        }

        return back()->with(
            'status',
            'A new verification code has been sent.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | PORTAL ROUTE HELPERS
    |--------------------------------------------------------------------------
    */

    private function profileRoute(User $user): string
    {
        return match ($user->role) {
            'admin' => 'admin.profile.edit',
            'agent' => 'agent.profile.edit',
            default => 'profile.edit',
        };
    }

    private function emailVerificationRoute(User $user): string
    {
        return match ($user->role) {
            'admin' => 'admin.profile.email.verify',
            'agent' => 'agent.profile.email.verify',
            default => 'profile.email.verify',
        };
    }

    private function emailVerificationSubmitRoute(User $user): string
    {
        return match ($user->role) {
            'admin' => 'admin.profile.email.verify.submit',
            'agent' => 'agent.profile.email.verify.submit',
            default => 'profile.email.verify.submit',
        };
    }

    private function emailResendRoute(User $user): string
    {
        return match ($user->role) {
            'admin' => 'admin.profile.email.resend',
            'agent' => 'agent.profile.email.resend',
            default => 'profile.email.resend',
        };
    }
}
