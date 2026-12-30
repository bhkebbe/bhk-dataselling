<?php

use App\Http\Controllers\Agent\AgentDashboardController;
use App\Http\Controllers\AirtimeController;
use App\Http\Controllers\AirtimeToCashController;
use App\Http\Controllers\Auth\AgentAuthenticatedSessionController;
use App\Http\Controllers\Auth\AgentRegisteredUserController;
use App\Http\Controllers\CableController;
use App\Http\Controllers\DataController;
use App\Http\Controllers\ElectricityController;
use App\Http\Controllers\EpinController;
use App\Http\Controllers\EarningController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReferralController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\VirtualAccountController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WalletTransferController;
use App\Http\Controllers\Auth\AgentPasswordResetLinkController;
use App\Http\Controllers\Auth\AgentNewPasswordController;



/*
|--------------------------------------------------------------------------
| Agent Entry
|--------------------------------------------------------------------------
*/

Route::get('/agent', function () {
    if (!auth()->check()) {
        return redirect()->route('agent.register');
    }

    $role = auth()->user()->role;

    if ($role === 'agent') {
        return redirect()->route('agent.dashboard');
    }

    if ($role === 'admin') {
        return redirect()->route('admin.dashboard');
    }

    return redirect()->route('dashboard');
})->name('agent.entry');

/*
|--------------------------------------------------------------------------
| Agent Authentication
|--------------------------------------------------------------------------
*/

// Login form is displayed on the combined registration page.


Route::get('/agent/login', [
    AgentAuthenticatedSessionController::class,
    'create',
])->name('agent.login');

Route::post('/agent/login', [
    AgentAuthenticatedSessionController::class,
    'store',
])->name('agent.login.store');

// Combined login and registration page.
Route::get('/agent/register', [
    AgentRegisteredUserController::class,
    'create',
])->name('agent.register');

Route::post('/agent/register', [
    AgentRegisteredUserController::class,
    'store',
])->name('agent.register.store');



/*
|--------------------------------------------------------------------------
| Agent Registration
|--------------------------------------------------------------------------
*/

Route::get('/agent/register', [
    AgentRegisteredUserController::class,
    'create',
])->name('agent.register');

Route::post('/agent/register', [
    AgentRegisteredUserController::class,
    'store',
])->name('agent.register.store');





/*
|--------------------------------------------------------------------------
| Agent Password Reset
|--------------------------------------------------------------------------
*/

Route::get('/agent/forgot-password', [
    AgentPasswordResetLinkController::class,
    'create',
])->name('agent.password.request');

Route::post('/agent/forgot-password', [
    AgentPasswordResetLinkController::class,
    'store',
])->name('agent.password.email');

Route::get('/agent/reset-password/{token}', [
    AgentNewPasswordController::class,
    'create',
])->name('agent.password.reset');

Route::post('/agent/reset-password', [
    AgentNewPasswordController::class,
    'store',
])->name('agent.password.update');


/*
|--------------------------------------------------------------------------
| Agent Logout
|--------------------------------------------------------------------------
*/

Route::post('/agent/logout', [
    AgentAuthenticatedSessionController::class,
    'destroy',
])->name('agent.logout');

/*
|--------------------------------------------------------------------------
| Protected Agent Portal
|--------------------------------------------------------------------------
*/

Route::prefix('agent')
    ->middleware(['auth', 'role:agent'])
    ->name('agent.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Dashboard
        |--------------------------------------------------------------------------
        */

        Route::get('/dashboard', [
            AgentDashboardController::class,
            'index',
        ])->name('dashboard');

        /*
        |--------------------------------------------------------------------------
        | Profile
        |--------------------------------------------------------------------------
        */

        Route::get('/profile', [
            ProfileController::class,
            'agentEdit',
        ])->name('profile.edit');

        Route::patch('/profile', [
            ProfileController::class,
            'agentUpdate',
        ])->name('profile.update');

        Route::delete('/profile', [
            ProfileController::class,
            'agentDestroy',
        ])->name('profile.destroy');

        // Email change OTP verification
        Route::get('/profile/email/verify', [
            ProfileController::class,
            'showEmailChangeVerification',
        ])->name('profile.email.verify');

        Route::post('/profile/email/verify', [
            ProfileController::class,
            'verifyEmailChange',
        ])->middleware('throttle:6,1')->name('profile.email.verify.submit');

        Route::post('/profile/email/resend', [
            ProfileController::class,
            'resendEmailChangeOtp',
        ])->middleware('throttle:3,1')->name('profile.email.resend');

        /*
        |--------------------------------------------------------------------------
        | Agent Wallet
        |--------------------------------------------------------------------------
        */

        Route::get('/wallet', [
            WalletController::class,
            'index',
        ])->name('wallet');


// Wallet-to-wallet transfers
Route::post('/wallet/transfers/recipient', [
    WalletTransferController::class,
    'verifyRecipient',
])->middleware('phone.required')->name('wallet.transfers.recipient');

Route::post('/wallet/transfers', [
    WalletTransferController::class,
    'store',
])->middleware('phone.required')->name('wallet.transfers.store');

Route::get('/wallet/transfers/{reference}/receipt', [
    WalletTransferController::class,
    'receipt',
])->name('wallet.transfers.receipt');


        Route::get('/wallet/fund', [
            WalletController::class,
            'fund',
        ])->name('wallet.fund');

        Route::post('/wallet/fund/initialize', [
            WalletController::class,
            'initializeFunding',
        ])->middleware('phone.required')->name('wallet.fund.initialize');

        Route::post('/wallet/fund/verify', [
            WalletController::class,
            'verifyFunding',
        ])->name('wallet.fund.verify');

        Route::get('/wallet/fund/callback', [
            WalletController::class,
            'fundingCallback',
        ])->name('wallet.fund.callback');

        /*
        |--------------------------------------------------------------------------
        | Dedicated Virtual Account
        |--------------------------------------------------------------------------
        */

        Route::get('/wallet/virtual-account', [
            VirtualAccountController::class,
            'index',
        ])->name('wallet.virtual-account');

        Route::post('/wallet/virtual-account/create', [
            VirtualAccountController::class,
            'create',
        ])->middleware('phone.required')->name('wallet.virtual-account.create');

        Route::post('/wallet/virtual-account/refresh', [
            VirtualAccountController::class,
            'refresh',
        ])->name('wallet.virtual-account.refresh');

        /*
        |--------------------------------------------------------------------------
        | Airtime
        |--------------------------------------------------------------------------
        */

        Route::get('/airtime', [
            AirtimeController::class,
            'index',
        ])->name('airtime');

        Route::post('/airtime/purchase', [
            AirtimeController::class,
            'purchase',
        ])->middleware('phone.required')->name('airtime.purchase');

        /*
        |--------------------------------------------------------------------------
        | Data
        |--------------------------------------------------------------------------
        */

        Route::get('/data', [
            DataController::class,
            'index',
        ])->name('data');

        Route::post('/data/purchase', [
            DataController::class,
            'purchase',
        ])->middleware('phone.required')->name('data.purchase');

        /*
        |--------------------------------------------------------------------------
        | Cable TV
        |--------------------------------------------------------------------------
        */

        Route::get('/cable', [
            CableController::class,
            'index',
        ])->name('cable');

        Route::post('/cable/purchase', [
            CableController::class,
            'purchase',
        ])->middleware('phone.required')->name('cable.purchase');

        /*
        |--------------------------------------------------------------------------
        | Electricity
        |--------------------------------------------------------------------------
        */

        Route::get('/electricity', [
            ElectricityController::class,
            'index',
        ])->name('electricity');

        Route::post('/electricity/purchase', [
            ElectricityController::class,
            'purchase',
        ])->middleware('phone.required')->name('electricity.purchase');

        /*
        |--------------------------------------------------------------------------
        | ePINs
        |--------------------------------------------------------------------------
        */

        Route::get('/epins', [
            EpinController::class,
            'index',
        ])->name('epins');

        Route::post('/epins/purchase', [
            EpinController::class,
            'purchase',
        ])->middleware('phone.required')->name('epins.purchase');

        Route::get('/epins/history', [
            EpinController::class,
            'history',
        ])->name('epins.history');

        Route::get('/epins/history/{transaction}', [
            EpinController::class,
            'showPurchase',
        ])->name('epins.show');

        /*
        |--------------------------------------------------------------------------
        | Airtime To Cash
        |--------------------------------------------------------------------------
        */

        Route::get('/airtime-to-cash', [
            AirtimeToCashController::class,
            'index',
        ])->name('airtime-to-cash');

        Route::post('/airtime-to-cash/convert', [
            AirtimeToCashController::class,
            'convert',
        ])->middleware('phone.required')->name('airtime-to-cash.convert');

        Route::get('/airtime-to-cash/network-details', [
            AirtimeToCashController::class,
            'networkDetails',
        ])->name('airtime-to-cash.network-details');

        /*
        |--------------------------------------------------------------------------
        | Transactions
        |--------------------------------------------------------------------------
        */

        Route::get('/transactions', [
            TransactionController::class,
            'index',
        ])->name('transactions');

        /*
        |--------------------------------------------------------------------------
        | Earnings
        |--------------------------------------------------------------------------
        */

        Route::get('/earnings', [
            EarningController::class,
            'index',
        ])->name('earnings');

        /*
        |--------------------------------------------------------------------------
        | Referrals
        |--------------------------------------------------------------------------
        */

        Route::get('/referrals', [
            ReferralController::class,
            'index',
        ])->name('referrals');
    
        /*
         * Notifications
         */
        Route::get('/notifications', [NotificationController::class, 'index'])
            ->name('notifications');

        Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])
            ->name('notifications.read');

        Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])
            ->name('notifications.read-all');

        Route::delete('/notifications/{id}', [NotificationController::class, 'destroy'])
            ->name('notifications.destroy');

});



