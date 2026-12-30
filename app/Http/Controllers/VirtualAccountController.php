<?php

namespace App\Http\Controllers;

use App\Services\PaystackDedicatedAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class VirtualAccountController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        return redirect()->route(
            $this->walletRoute($request->user()->role)
        );
    }

    public function create(Request $request): RedirectResponse
    {
        $user = $request->user();

        try {
            $virtualAccount = $this->dedicatedAccountService
                ->requestDedicatedAccount($user);

            if ($virtualAccount->isActive()) {
                return redirect()
                    ->route($this->walletRoute($user->role))
                    ->with(
                        'success',
                        'Your dedicated virtual account is ready.'
                    )
                    ->with('open_virtual_account', true);
            }

            return redirect()
                ->route($this->walletRoute($user->role))
                ->with(
                    'success',
                    'Your virtual account request has been submitted. Paystack is processing the account assignment.'
                )
                ->with('open_virtual_account', true);
        } catch (RuntimeException $exception) {
            return redirect()
                ->route($this->walletRoute($user->role))
                ->with('error', $exception->getMessage())
                ->with('open_virtual_account', true);
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route($this->walletRoute($user->role))
                ->with(
                    'error',
                    'We could not process your virtual account request right now. Please try again.'
                )
                ->with('open_virtual_account', true);
        }
    }

    public function refresh(Request $request): RedirectResponse
    {
        $user = $request->user();
        $virtualAccount = $user->virtualAccount;

        if (!$virtualAccount) {
            return redirect()
                ->route($this->walletRoute($user->role))
                ->with(
                    'error',
                    'You do not have a virtual account request yet.'
                )
                ->with('open_virtual_account', true);
        }

        try {
            $this->dedicatedAccountService
                ->syncDedicatedAccountFromCustomer($virtualAccount);

            return redirect()
                ->route($this->walletRoute($user->role))
                ->with(
                    'success',
                    'Virtual account details have been refreshed.'
                )
                ->with('open_virtual_account', true);
        } catch (RuntimeException $exception) {
            return redirect()
                ->route($this->walletRoute($user->role))
                ->with('error', $exception->getMessage())
                ->with('open_virtual_account', true);
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route($this->walletRoute($user->role))
                ->with(
                    'error',
                    'We could not refresh the virtual account details right now.'
                )
                ->with('open_virtual_account', true);
        }
    }

    private function walletRoute(string $role): string
    {
        return $role === 'agent'
            ? 'agent.wallet'
            : 'wallet';
    }

    public function __construct(
        private readonly PaystackDedicatedAccountService $dedicatedAccountService
    ) {
    }
}