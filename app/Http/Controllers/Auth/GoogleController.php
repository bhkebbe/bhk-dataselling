<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleController extends Controller
{
    /**
     * Start Google authentication.
     */
    public function redirect(Request $request)
    {
        /*
         * Determine which portal initiated Google authentication.
         *
         * customer = Customer portal
         * agent    = Agent portal
         *
         * Admin registration through Google is not permitted.
         */
        $portal = $request->query('portal', 'customer');

        if (!in_array($portal, ['customer', 'agent'], true)) {
            return redirect()
                ->route('login')
                ->with('error', 'The selected Google login portal is invalid.');
        }

        $loginRole = $portal;

        // Remember the selected portal for the Google callback.
        $request->session()->put('google_login_role', $loginRole);

        return Socialite::driver('google')
            ->with(['prompt' => 'select_account'])
            ->redirect();
    }

    /**
     * Handle Google authentication callback.
     */
    public function callback(Request $request)
    {
        // Retrieve the selected portal.
        $loginRole = $request->session()->pull(
            'google_login_role',
            'customer'
        );

        if (!in_array($loginRole, ['customer', 'agent'], true)) {
            return redirect()
                ->route('login')
                ->with('error', 'The Google login session is invalid. Please try again.');
        }

        try {
            // Retrieve the authenticated Google account.
            $googleUser = Socialite::driver('google')->user();

            $email = $googleUser->getEmail();

            // Ensure Google returned an email address.
            if (!$email) {
                return redirect()
                    ->route($loginRole === 'agent' ? 'agent.login' : 'login')
                    ->with(
                        'error',
                        'Google did not provide an email address.'
                    );
            }

            // Require Google's explicit email verification claim.
            $googleData = $googleUser->getRaw();

            if (($googleData['email_verified'] ?? false) !== true) {
                return redirect()
                    ->route($loginRole === 'agent' ? 'agent.login' : 'login')
                    ->with(
                        'error',
                        'Your Google email address is not verified. Please verify it with Google and try again.'
                    );
            }

            // Find an existing account using the Google email.
            $user = User::where('email', $email)->first();

            if ($user) {

                /*
                 * Existing accounts must match the selected portal.
                 * Public Google authentication cannot authenticate admins.
                 */
                if ($user->role !== $loginRole) {
                    return redirect()
                        ->route($loginRole === 'agent' ? 'agent.login' : 'login')
                        ->with(
                            'error',
                            'This Google account is not registered for the selected portal.'
                        );
                }

                // Google has confirmed ownership of this same email.
                if (is_null($user->email_verified_at)) {
                    $user->email_verified_at = now();
                    $user->save();

                    event(new Verified($user));
                }

                Auth::login($user, true);

            } else {

                /*
                 * Create a new Google account.
                 *
                 * Only customer and agent accounts are permitted.
                 * Google cannot create administrator accounts.
                 */
                $role = $loginRole;

                $user = User::create([
                    'name' => $googleUser->getName()
                        ?? $googleUser->getNickname()
                        ?? 'Google User',

                    'email' => $email,

                    'password' => Hash::make(Str::random(40)),

                    'role' => $role,
                ]);

                $user->email_verified_at = now();
                $user->save();

                event(new Verified($user));

                Auth::login($user, true);
            }

            // Regenerate the session after successful authentication.
            $request->session()->regenerate();

            /*
             * Redirect according to the user's actual database role.
             */
            switch ($user->role) {
                case 'admin':
                    return redirect()->route('admin.dashboard');

                case 'agent':
                    if (blank($user->phone)) {
                        return redirect()
                            ->route('agent.profile.edit')
                            ->with('warning', 'Please add your phone number before making transactions.');
                    }

                    return redirect()->route('agent.dashboard');

                case 'customer':
                default:
                    if (blank($user->phone)) {
                        return redirect()
                            ->route('profile.edit')
                            ->with('warning', 'Please add your phone number before making transactions.');
                    }

                    return redirect()->route('dashboard');
            }

        } catch (Throwable $exception) {

            // Save technical details in Laravel's application log.
            report($exception);

            // Return the user to the portal where login started.
            $loginRoute = $loginRole === 'agent'
                ? 'agent.login'
                : 'login';

            return redirect()
                ->route($loginRoute)
                ->with(
                    'error',
                    'Unable to login with Google. Please try again.'
                );
        }
    }
}
