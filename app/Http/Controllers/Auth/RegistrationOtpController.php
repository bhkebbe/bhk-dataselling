<?php
namespace App\Http\Controllers\Auth;
use App\Http\Controllers\Controller;
use App\Models\PendingRegistration;
use App\Models\User;
use App\Services\PaystackDedicatedAccountService;
use App\Services\RegistrationOtpService;
use App\Services\WalletService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
class RegistrationOtpController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $pendingRegistration = $this->getPendingRegistration($request);
        if (!$pendingRegistration) {
            return redirect()
                ->route('register')
                ->with(
                    'error',
                    'Your registration session has expired. Please register again.'
                );
        }
        return view('auth.verify-registration-otp', [
            'pendingRegistration' => $pendingRegistration,
        ]);
    }
    public function verify(
        Request $request,
        RegistrationOtpService $otpService,
        WalletService $walletService,
        PaystackDedicatedAccountService $dedicatedAccountService
    ): RedirectResponse {
        $pendingRegistration = $this->getPendingRegistration($request);
        if (!$pendingRegistration) {
            return redirect()
                ->route('register')
                ->with(
                    'error',
                    'Your registration session has expired. Please register again.'
                );
        }

        if (!in_array($pendingRegistration->role, ['customer', 'agent'], true)) {
            Log::critical(
                'Registration OTP verification rejected an invalid pending role.',
                [
                    'pending_registration_id' => $pendingRegistration->id,
                    'role' => $pendingRegistration->role,
                ]
            );

            $this->clearRegistrationSession($request);

            return redirect()
                ->route('register')
                ->with('error', 'This registration cannot be completed. Please contact support.');
        }

        $request->validate([
            'otp' => ['required', 'digits:6'],
        ]);
        if (!$otpService->verifyOtp(
            $pendingRegistration,
            $request->input('otp')
        )) {
            $freshRegistration = $pendingRegistration->fresh();
            if (!$freshRegistration) {
                return redirect()
                    ->route('register')
                    ->with(
                        'error',
                        'Your registration session has expired. Please register again.'
                    );
            }
            if ($freshRegistration->otp_attempts >= 5) {
                return back()->withErrors([
                    'otp' => 'Too many incorrect attempts. Please request a new code.',
                ]);
            }
            if ($freshRegistration->otp_expires_at->isPast()) {
                return back()->withErrors([
                    'otp' => 'This verification code has expired. Please request a new code.',
                ]);
            }
            return back()->withErrors([
                'otp' => 'The verification code is incorrect.',
            ]);
        }
        if (User::where('email', $pendingRegistration->email)->exists()) {
            $this->clearRegistrationSession($request);
            $pendingRegistration->delete();
            return redirect()
                ->route('login')
                ->with(
                    'error',
                    'An account with this email address already exists. Please log in.'
                );
        }
        if (
            !empty($pendingRegistration->phone) &&
            User::where('phone', $pendingRegistration->phone)->exists()
        ) {
            return back()->withErrors([
                'otp' => 'This phone number is already associated with an account.',
            ]);
        }
        $referralCode = $request->session()->get(
            'pending_registration_referral_code'
        );
        $referrer = null;
        if ($referralCode) {
            $referrer = User::where(
                'referral_code',
                strtoupper(trim($referralCode))
            )->first();
        }
        /*
         * Create the user account after successful OTP verification.
         */
        $user = User::create([
            'name' => $pendingRegistration->name,
            'email' => $pendingRegistration->email,
            'phone' => $pendingRegistration->phone,
            'password' => $pendingRegistration->password,
            'role' => $pendingRegistration->role,
            'referral_code' => $this->generateReferralCode(
                $pendingRegistration->role,
                $pendingRegistration->name
            ),
            'referred_by' => $referrer?->id,
        ]);

        // The email has already been verified through the registration OTP.
        $user->forceFill([
            'email_verified_at' => now(),
        ])->save();
        /*
         * Create the user's wallet immediately after registration.
         *
         * Every customer and agent receives their own wallet.
         */
        if (in_array(
            $pendingRegistration->role,
            ['customer', 'agent'],
            true
        )) {
            $walletService->createWallet($user);
            /*
             * Request a dedicated Paystack virtual account for this
             * newly registered user.
             *
             * Paystack may process the assignment asynchronously.
             * Therefore, registration must not fail simply because
             * the DVA is still pending.
             */
            try {
                $dedicatedAccountService->requestDedicatedAccount($user);
            } catch (\Throwable $exception) {
                /*
                 * The wallet and user account are already valid.
                 * Log the DVA problem so it can be investigated or
                 * retried from the wallet page.
                 */
                Log::warning(
                    'Paystack DVA request could not be completed during registration.',
                    [
                        'user_id' => $user->id,
                        'email' => $user->email,
                        'role' => $user->role,
                        'exception' => $exception->getMessage(),
                    ]
                );
            }
        }
        Auth::login($user);
        $request->session()->regenerate();
        $this->clearRegistrationSession($request);
        $pendingRegistration->delete();
        if ($user->role === 'agent') {
            return redirect()
                ->route('agent.dashboard')
                ->with(
                    'success',
                    'Agent account created successfully. Your wallet is ready for funding.'
                );
        }
        return redirect()
            ->route('dashboard')
            ->with(
                'success',
                'Account created successfully. Your wallet is ready to use.'
            );
    }
    public function resend(
        Request $request,
        RegistrationOtpService $otpService
    ): RedirectResponse {
        $pendingRegistration = $this->getPendingRegistration($request);
        if (!$pendingRegistration) {
            return redirect()
                ->route('register')
                ->with(
                    'error',
                    'Your registration session has expired. Please register again.'
                );
        }
        if (
            $pendingRegistration->otp_sent_at &&
            $pendingRegistration->otp_sent_at->gt(
                now()->subSeconds(60)
            )
        ) {
            return back()->withErrors([
                'otp' => 'Please wait before requesting another verification code.',
            ]);
        }
        $otpService->resendOtp($pendingRegistration);
        return back()->with(
            'success',
            'A new verification code has been sent to your email address.'
        );
    }
    private function getPendingRegistration(
        Request $request
    ): ?PendingRegistration {
        $id = $request->session()->get(
            'pending_registration_id'
        );
        if (!$id) {
            return null;
        }
        return PendingRegistration::find($id);
    }
    private function clearRegistrationSession(
        Request $request
    ): void {
        $request->session()->forget([
            'pending_registration_id',
            'pending_registration_referral_code',
        ]);
    }
    private function generateReferralCode(
        string $role,
        string $name
    ): string {
        do {
            if ($role === 'agent') {
                $code = 'AGT-' . strtoupper(
                    Str::random(8)
                );
            } else {
                $namePart = strtoupper(
                    substr(
                        preg_replace(
                            '/[^A-Za-z]/',
                            '',
                            $name
                        ),
                        0,
                        3
                    )
                );
                $namePart = str_pad(
                    $namePart,
                    3,
                    'X'
                );
                $code = $namePart . strtoupper(
                    Str::random(6)
                );
            }
        } while (
            User::where(
                'referral_code',
                $code
            )->exists()
        );
        return $code;
    }
}