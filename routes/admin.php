<?php

use App\Http\Controllers\Admin\ApiProviderController;
use App\Http\Controllers\AirtimeController;
use App\Http\Controllers\AirtimeToCashController;
use App\Http\Controllers\CableController;
use App\Http\Controllers\ElectricityController;
use App\Http\Controllers\EpinController;
use App\Http\Controllers\Admin\EpinDashboardController;
use App\Http\Controllers\Admin\EpinInventoryController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\DataPlanController;
use App\Http\Controllers\Admin\DataVoucherPrintingController;
use App\Http\Controllers\Admin\DataVoucherSaleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WalletManagementController;
use App\Http\Controllers\Admin\AirtimeToCashProviderController;
use App\Http\Controllers\Admin\TreasuryOwnerAccountController;
use App\Http\Controllers\Admin\TreasuryOwnerTransactionController;
use App\Http\Controllers\Admin\TreasuryBankAccountController;
use App\Http\Controllers\Admin\TreasuryBankTransactionController;
use App\Http\Controllers\Admin\TreasuryProviderSettlementController;
use App\Http\Controllers\Admin\TreasuryBankDepositController;
use App\Http\Controllers\Admin\TreasuryOwnerCapitalContributionController;
use App\Http\Controllers\Admin\TreasuryBankDepositInvestigationController;
use App\Http\Controllers\Admin\TreasuryAirtimeToCashSettlementController;
use App\Http\Controllers\Admin\TreasuryGeneralLedgerController;
use App\Http\Controllers\Admin\TreasuryTransferBeneficiaryController;
use App\Http\Controllers\Admin\TreasuryOutboundTransferController;
use App\Http\Controllers\Admin\EpinProductController;
use App\Http\Controllers\Admin\EpinExamTypeController;
use App\Http\Controllers\Admin\EpinProductTypeController;
use App\Http\Controllers\Admin\EpinSupplierController;
use App\Http\Controllers\Admin\DataReconciliationController;
use App\Http\Controllers\Admin\AirtimePricingController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin Entry
|--------------------------------------------------------------------------
*/

Route::get('/admin', function () {
    if (!auth()->check()) {
        return redirect()->route('admin.login');
    }

    $role = auth()->user()->role;

    if ($role === 'admin') {
        return redirect()->route('admin.dashboard');
    }

    if ($role === 'agent') {
        return redirect()->route('agent.dashboard');
    }

    return redirect()->route('dashboard');
})->name('entry');

/*
|--------------------------------------------------------------------------
| Admin Authentication
|--------------------------------------------------------------------------
*/

Route::get('/admin/login', [
    AdminAuthController::class,
    'showLogin',
])->name('admin.login');

Route::post('/admin/login', [
    AdminAuthController::class,
    'login',
])->name('admin.login.submit');

/*
|--------------------------------------------------------------------------
| Protected Admin Routes
|--------------------------------------------------------------------------
*/




Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function () {

        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
        
        
        
/*
|--------------------------------------------------------------------------
| Central API Provider Management
|--------------------------------------------------------------------------
*/

Route::get('/providers', [
    ApiProviderController::class,
    'index',
])->name('providers.index');

Route::post('/providers', [
    ApiProviderController::class,
    'store',
])->name('providers.store');

Route::put('/providers/{provider}', [
    ApiProviderController::class,
    'update',
])->name('providers.update');

Route::post('/providers/{provider}/check-connection', [
    ApiProviderController::class,
    'checkAccessVtuConnection',
])->name('providers.check-connection');

Route::post('/providers/{provider}/refresh-balance', [
    ApiProviderController::class,
    'refreshAccessVtuBalance',
])->name('providers.refresh-balance');

Route::patch('/providers/{provider}/toggle', [
    ApiProviderController::class,
    'toggle',
])->name('providers.toggle');

Route::delete('/providers/{provider}', [
    ApiProviderController::class,
    'destroy',
])->name('providers.destroy');

Route::post('/providers/{provider}/services', [
    ApiProviderController::class,
    'saveService',
])->name('providers.services.store');

Route::patch('/provider-services/{service}/toggle', [
    ApiProviderController::class,
    'toggleService',
])->name('provider-services.toggle');

Route::patch('/provider-services/{service}/primary', [
    ApiProviderController::class,
    'setPrimary',
])->name('provider-services.primary');

Route::delete('/provider-services/{service}', [
    ApiProviderController::class,
    'destroyService',
])->name('provider-services.destroy');

        
        

        /*
        |--------------------------------------------------------------------------
        | Dashboard
        |--------------------------------------------------------------------------
        */

        Route::get('/dashboard', [
            AdminDashboardController::class,
            'index',
        ])->name('dashboard');
        // Customer wallet management
        Route::get('/wallets', [WalletManagementController::class, 'wallets'])
            ->name('wallet.index');

        Route::get('/wallet-transactions', [WalletManagementController::class, 'index'])
            ->name('wallet.transactions');

        /*
        |--------------------------------------------------------------------------
        | Profile
        |--------------------------------------------------------------------------
        */

        Route::get('/profile', [
            ProfileController::class,
            'adminEdit',
        ])->name('profile.edit');

        Route::patch('/profile', [
            ProfileController::class,
            'adminUpdate',
        ])->name('profile.update');

        Route::delete('/profile', [
            ProfileController::class,
            'adminDestroy',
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
        | Users
        |--------------------------------------------------------------------------
        */

        Route::get('/users', [
            UserController::class,
            'index',
        ])->name('users.index');

        Route::get('/users/create', [
            UserController::class,
            'create',
        ])->name('users.create');

        Route::post('/users', [
            UserController::class,
            'store',
        ])->name('users.store');

        Route::get('/users/{user}', [
            UserController::class,
            'show',
        ])->name('users.show');

        Route::get('/users/{user}/edit', [
            UserController::class,
            'edit',
        ])->name('users.edit');

        Route::put('/users/{user}', [
            UserController::class,
            'update',
        ])->name('users.update');

        Route::patch('/users/{user}/role', [
            UserController::class,
            'updateRole',
        ])->name('users.update-role');
        Route::post('/users/{user}/verify-email', [
            UserController::class,
            'verifyEmail',
        ])->name('users.verify-email');

        Route::post('/users/{user}/resend-verification', [
            UserController::class,
            'resendVerification',
        ])->name('users.resend-verification');

        Route::delete('/users/{user}', [
            UserController::class,
            'destroy',
        ])->name('users.destroy');

        /*
        |--------------------------------------------------------------------------
        | Data Plans
        |--------------------------------------------------------------------------
        */

        Route::get('/data-plans', [
            DataPlanController::class,
            'index',
        ])->name('data-plans.index');

        Route::get('/data-plans/create', [
            DataPlanController::class,
            'create',
        ])->name('data-plans.create');

        Route::post('/data-plans', [
            DataPlanController::class,
            'store',
        ])->name('data-plans.store');

        Route::get('/data-plans/bulk-pricing', [
            DataPlanController::class,
            'bulkPricing',
        ])->name('data-plans.bulk-pricing');

        Route::post('/data-plans/bulk-pricing', [
            DataPlanController::class,
            'applyBulkPricing',
        ])->name('data-plans.apply-bulk-pricing');

        Route::post('/data-plans/bulk-status', [
            DataPlanController::class,
            'bulkUpdateStatus',
        ])->name('data-plans.bulk-status');
        Route::get('/data-plans/{dataPlan}/edit', [
            DataPlanController::class,
            'edit',
        ])->name('data-plans.edit');

        Route::get('/data-plans/{dataPlan}', [
            DataPlanController::class,
            'show',
        ])->name('data-plans.show');

        Route::put('/data-plans/{dataPlan}', [
            DataPlanController::class,
            'update',
        ])->name('data-plans.update');

        Route::delete('/data-plans/{dataPlan}', [
            DataPlanController::class,
            'destroy',
        ])->name('data-plans.destroy');

        /*
        |--------------------------------------------------------------------------
        | Airtime
        |--------------------------------------------------------------------------
        */

        Route::get('/airtime', [
            AirtimeController::class,
            'adminIndex',
        ])->name('airtime.index');


        // Airtime Pricing
        Route::get('/airtime/pricing', [
            AirtimePricingController::class,
            'index',
        ])->name('airtime.pricing.index');

        Route::put('/airtime/pricing', [
            AirtimePricingController::class,
            'update',
        ])->name('airtime.pricing.update');

        
        Route::post('/airtime/{transaction}/check-status', [
    AirtimeController::class,
    'checkProviderStatus',
])->name('airtime.check-status');
        
        /*
        |--------------------------------------------------------------------------
        | Cable TV
        |--------------------------------------------------------------------------
        */

        Route::get('/cable', [
            CableController::class,
            'adminIndex',
        ])->name('cable.index');

        Route::patch('/cable/{transaction}/approve', [
            CableController::class,
            'approve',
        ])->name('cable.approve');

        Route::patch('/cable/{transaction}/reject', [
            CableController::class,
            'reject',
        ])->name('cable.reject');

        /*
        |--------------------------------------------------------------------------
        | Electricity
        |--------------------------------------------------------------------------
        */

        Route::get('/electricity', [
            ElectricityController::class,
            'adminIndex',
        ])->name('electricity.index');

        Route::patch('/electricity/{transaction}/approve', [
            ElectricityController::class,
            'approve',
        ])->name('electricity.approve');

        Route::patch('/electricity/{transaction}/reject', [
            ElectricityController::class,
            'reject',
        ])->name('electricity.reject');

        /*
        |--------------------------------------------------------------------------
        | E-PIN Dashboard
        |--------------------------------------------------------------------------
        */

        Route::get('/epin-dashboard', [
            EpinDashboardController::class,
            'index',
        ])->name('epin-dashboard.index');

        // E-PIN Inventory Management
        Route::get('/epin-inventory', [EpinInventoryController::class, 'index'])
            ->name('epin-inventory.index');

        Route::get('/epin-inventory/import', [EpinInventoryController::class, 'create'])
            ->name('epin-inventory.create');

        Route::post('/epin-inventory/import', [EpinInventoryController::class, 'store'])
            ->name('epin-inventory.store');

        Route::get('/epin-inventory/{batch}', [EpinInventoryController::class, 'show'])
            ->name('epin-inventory.show');

        // E-PIN supplier management and stock purchasing
        Route::get('/epin-suppliers', [EpinSupplierController::class, 'index'])
            ->name('epin-suppliers.index');
        Route::post('/epin-suppliers/{provider}/catalogue', [EpinSupplierController::class, 'refreshCatalogue'])
            ->name('epin-suppliers.catalogue');
        Route::post('/epin-suppliers/mappings', [EpinSupplierController::class, 'storeMapping'])
            ->name('epin-suppliers.mappings.store');
        Route::put('/epin-suppliers/mappings/{mapping}', [EpinSupplierController::class, 'updateMapping'])
            ->name('epin-suppliers.mappings.update');
        Route::post('/epin-suppliers/mappings/{mapping}/check-price', [EpinSupplierController::class, 'checkPrice'])
            ->name('epin-suppliers.mappings.check-price');
        Route::post('/epin-suppliers/mappings/{mapping}/purchase', [EpinSupplierController::class, 'purchase'])
            ->name('epin-suppliers.purchase');
        Route::get('/epin-supplier-purchases', [EpinSupplierController::class, 'purchases'])
            ->name('epin-suppliers.purchases.index');
        Route::get('/epin-supplier-purchases/{purchase}', [EpinSupplierController::class, 'showPurchase'])
            ->name('epin-suppliers.purchases.show');
        Route::post('/epin-supplier-purchases/{purchase}/reconcile', [EpinSupplierController::class, 'reconcile'])
            ->name('epin-suppliers.purchases.reconcile');



        /*
        |--------------------------------------------------------------------------
        | ePIN Transactions
        |--------------------------------------------------------------------------
        */

        Route::get('/epin', [
            EpinController::class,
            'adminIndex',
        ])->name('epin.index');

        Route::patch('/epin/{transaction}/approve', [
            EpinController::class,
            'approve',
        ])->name('epin.approve');

        Route::patch('/epin/{transaction}/reject', [
            EpinController::class,
            'reject',
        ])->name('epin.reject');

        /*
        |--------------------------------------------------------------------------
        | ePIN Products
        |--------------------------------------------------------------------------
        */

        /*
        |--------------------------------------------------------------------------
        | Dynamic E-PIN Catalogue Types
        |--------------------------------------------------------------------------
        */

        Route::get('/epin-exam-types', [
            EpinExamTypeController::class,
            'index',
        ])->name('epin-exam-types.index');

        Route::get('/epin-exam-types/create', [
            EpinExamTypeController::class,
            'create',
        ])->name('epin-exam-types.create');

        Route::post('/epin-exam-types', [
            EpinExamTypeController::class,
            'store',
        ])->name('epin-exam-types.store');

        Route::get('/epin-exam-types/{examType}/edit', [
            EpinExamTypeController::class,
            'edit',
        ])->name('epin-exam-types.edit');

        Route::put('/epin-exam-types/{examType}', [
            EpinExamTypeController::class,
            'update',
        ])->name('epin-exam-types.update');

        Route::patch('/epin-exam-types/{examType}/toggle', [
            EpinExamTypeController::class,
            'toggle',
        ])->name('epin-exam-types.toggle');

        Route::patch('/epin-exam-types/{examType}/archive', [
            EpinExamTypeController::class,
            'archive',
        ])->name('epin-exam-types.archive');

        Route::get('/epin-product-types', [
            EpinProductTypeController::class,
            'index',
        ])->name('epin-product-types.index');

        Route::get('/epin-product-types/create', [
            EpinProductTypeController::class,
            'create',
        ])->name('epin-product-types.create');

        Route::post('/epin-product-types', [
            EpinProductTypeController::class,
            'store',
        ])->name('epin-product-types.store');

        Route::get('/epin-product-types/{productType}/edit', [
            EpinProductTypeController::class,
            'edit',
        ])->name('epin-product-types.edit');

        Route::put('/epin-product-types/{productType}', [
            EpinProductTypeController::class,
            'update',
        ])->name('epin-product-types.update');

        Route::patch('/epin-product-types/{productType}/toggle', [
            EpinProductTypeController::class,
            'toggle',
        ])->name('epin-product-types.toggle');

        Route::patch('/epin-product-types/{productType}/archive', [
            EpinProductTypeController::class,
            'archive',
        ])->name('epin-product-types.archive');

        Route::get('/epin-products', [
            EpinProductController::class,
            'index',
        ])->name('epin-products.index');

        Route::get('/epin-products/create', [
            EpinProductController::class,
            'create',
        ])->name('epin-products.create');

        Route::post('/epin-products', [
            EpinProductController::class,
            'store',
        ])->name('epin-products.store');

        Route::get('/epin-products/{product}/edit', [
            EpinProductController::class,
            'edit',
        ])->name('epin-products.edit');

        Route::put('/epin-products/{product}', [
            EpinProductController::class,
            'update',
        ])->name('epin-products.update');

        Route::patch('/epin-products/{product}/activate', [
            EpinProductController::class,
            'activate',
        ])->name('epin-products.activate');

        Route::patch('/epin-products/{product}/deactivate', [
            EpinProductController::class,
            'deactivate',
        ])->name('epin-products.deactivate');

        /*
        |--------------------------------------------------------------------------
        | Data Reconciliation
        |--------------------------------------------------------------------------
        */

        Route::get('/data-reconciliation', [
            DataReconciliationController::class,
            'index',
        ])->name('data-reconciliation.index');

        Route::post('/data-reconciliation/{transaction}/check-status', [
            DataReconciliationController::class,
            'checkStatus',
        ])->name('data-reconciliation.check-status');

        Route::patch('/data-reconciliation/{transaction}/approve', [
            DataReconciliationController::class,
            'approve',
        ])->name('data-reconciliation.approve');

        Route::patch('/data-reconciliation/{transaction}/reject', [
            DataReconciliationController::class,
            'reject',
        ])->name('data-reconciliation.reject');

        /*
        |--------------------------------------------------------------------------
        | Airtime To Cash
        |--------------------------------------------------------------------------
        */

        Route::get('/airtime-to-cash', [
            AirtimeToCashController::class,
            'adminIndex',
        ])->name('airtime-to-cash.index');

        Route::get('/airtime-to-cash/{transaction}/evidence/{historyIndex}', [
            AirtimeToCashController::class,
            'downloadAdminEvidence',
        ])->whereNumber('historyIndex')->name('airtime-to-cash.evidence');

        Route::patch('/airtime-to-cash/{transaction}/approve', [
            AirtimeToCashController::class,
            'approve',
        ])->name('airtime-to-cash.approve');

        Route::patch('/airtime-to-cash/{transaction}/reject', [
            AirtimeToCashController::class,
            'reject',
        ])->name('airtime-to-cash.reject');

        /*
        |--------------------------------------------------------------------------
        | Airtime To Cash Providers
        |--------------------------------------------------------------------------
        */

        Route::get('/airtime-to-cash/providers', [
            AirtimeToCashProviderController::class,
            'index',
        ])->name('airtime-to-cash.providers');

        Route::post('/airtime-to-cash/providers', [
            AirtimeToCashProviderController::class,
            'store',
        ])->name('airtime-to-cash.providers.store');

        Route::patch('/airtime-to-cash/providers/{provider}', [
            AirtimeToCashProviderController::class,
            'update',
        ])->name('airtime-to-cash.providers.update');

        Route::post('/airtime-to-cash/providers/{provider}/check-balance', [
            AirtimeToCashProviderController::class,
            'checkBalance',
        ])->name('airtime-to-cash.providers.check-balance');

        Route::patch('/airtime-to-cash/providers/{provider}/toggle', [
            AirtimeToCashProviderController::class,
            'toggle',
        ])->name('airtime-to-cash.providers.toggle');

        Route::delete('/airtime-to-cash/providers/{provider}', [
            AirtimeToCashProviderController::class,
            'destroy',
        ])->name('airtime-to-cash.providers.destroy');

        Route::post('/airtime-to-cash/providers/{provider}/networks', [
            AirtimeToCashProviderController::class,
            'saveNetwork',
        ])->name('airtime-to-cash.providers.networks.store');

        Route::patch('/airtime-to-cash/provider-networks/{network}/toggle', [
            AirtimeToCashProviderController::class,
            'toggleNetwork',
        ])->name('airtime-to-cash.provider-networks.toggle');

        Route::patch('/airtime-to-cash/settings/{network}', [
            AirtimeToCashProviderController::class,
            'saveCustomerRate',
        ])->name('airtime-to-cash.settings.update');
    
        /*
        |--------------------------------------------------------------------------
        | Treasury - General Ledger
        |--------------------------------------------------------------------------
        */
        Route::get('/treasury/transfer-beneficiaries', [
            TreasuryTransferBeneficiaryController::class,
            'index',
        ])->name('treasury.transfer-beneficiaries.index');

        Route::post('/treasury/transfer-beneficiaries', [
            TreasuryTransferBeneficiaryController::class,
            'store',
        ])->name('treasury.transfer-beneficiaries.store');

        Route::patch('/treasury/transfer-beneficiaries/{beneficiary}/verify', [
            TreasuryTransferBeneficiaryController::class,
            'verify',
        ])->whereNumber('beneficiary')
          ->name('treasury.transfer-beneficiaries.verify');

        Route::patch('/treasury/transfer-beneficiaries/{beneficiary}/toggle', [
            TreasuryTransferBeneficiaryController::class,
            'toggle',
        ])->whereNumber('beneficiary')
          ->name('treasury.transfer-beneficiaries.toggle');

        /*
         |--------------------------------------------------------------------------
         | Treasury - Outbound Transfers
         |--------------------------------------------------------------------------
         */
        Route::get('/treasury/outbound-transfers', [
            TreasuryOutboundTransferController::class,
            'index',
        ])->name('treasury.outbound-transfers.index');

        Route::get('/treasury/outbound-transfers/create', [
            TreasuryOutboundTransferController::class,
            'create',
        ])->name('treasury.outbound-transfers.create');

        Route::post('/treasury/outbound-transfers', [
            TreasuryOutboundTransferController::class,
            'store',
        ])->name('treasury.outbound-transfers.store');

        Route::get('/treasury/outbound-transfers/{transfer}', [
            TreasuryOutboundTransferController::class,
            'show',
        ])->whereNumber('transfer')
          ->name('treasury.outbound-transfers.show');

        Route::post('/treasury/outbound-transfers/{transfer}/submit', [
            TreasuryOutboundTransferController::class,
            'submit',
        ])->whereNumber('transfer')
          ->name('treasury.outbound-transfers.submit');

        Route::patch('/treasury/outbound-transfers/{transfer}/approve', [
            TreasuryOutboundTransferController::class,
            'approve',
        ])->whereNumber('transfer')
          ->name('treasury.outbound-transfers.approve');

        Route::post('/treasury/outbound-transfers/{transfer}/initiate', [
            TreasuryOutboundTransferController::class,
            'initiate',
        ])->whereNumber('transfer')
          ->name('treasury.outbound-transfers.initiate');

        Route::post('/treasury/outbound-transfers/{transfer}/verify', [
            TreasuryOutboundTransferController::class,
            'verify',
        ])->whereNumber('transfer')
          ->name('treasury.outbound-transfers.verify');

        Route::patch('/treasury/outbound-transfers/{transfer}/cancel', [
            TreasuryOutboundTransferController::class,
            'cancel',
        ])->whereNumber('transfer')
          ->name('treasury.outbound-transfers.cancel');

        Route::get('/treasury/general-ledger', [
            TreasuryGeneralLedgerController::class,
            'index',
        ])->name('treasury.general-ledger.index');

        /*
        |--------------------------------------------------------------------------
        | Treasury - Owner Accounts
        |--------------------------------------------------------------------------
        */
        Route::get('/treasury/owner-accounts', [
            TreasuryOwnerAccountController::class,
            'index',
        ])->name('treasury.owner-accounts.index');

        Route::post('/treasury/owner-accounts', [
            TreasuryOwnerAccountController::class,
            'store',
        ])->name('treasury.owner-accounts.store');

        Route::put('/treasury/owner-accounts/{ownerAccount}', [
            TreasuryOwnerAccountController::class,
            'update',
        ])->name('treasury.owner-accounts.update');

        Route::patch('/treasury/owner-accounts/{ownerAccount}/toggle', [
            TreasuryOwnerAccountController::class,
            'toggle',
        ])->name('treasury.owner-accounts.toggle');
        /*
        |--------------------------------------------------------------------------
        | Treasury - Owner Transactions
        |--------------------------------------------------------------------------
        */
        Route::get('/treasury/owner-transactions', [
            TreasuryOwnerTransactionController::class,
            'index',
        ])->name('treasury.owner-transactions.index');

        Route::post('/treasury/owner-transactions', [
            TreasuryOwnerTransactionController::class,
            'store',
        ])->name('treasury.owner-transactions.store');

        Route::get('/treasury/owner-transactions/{ownerTransaction}/evidence', [
            TreasuryOwnerTransactionController::class,
            'evidence',
        ])->name('treasury.owner-transactions.evidence');

        /*
        |--------------------------------------------------------------------------         | Treasury - Company Bank Accounts
        |--------------------------------------------------------------------------
        */
        Route::get('/treasury/bank-accounts', [
            TreasuryBankAccountController::class,
            'index',
        ])->name('treasury.bank-accounts.index');

        Route::post('/treasury/bank-accounts', [
            TreasuryBankAccountController::class,
            'store',
        ])->name('treasury.bank-accounts.store');

        Route::put('/treasury/bank-accounts/{bankAccount}', [
            TreasuryBankAccountController::class,
            'update',
        ])->name('treasury.bank-accounts.update');

        Route::patch('/treasury/bank-accounts/{bankAccount}/toggle', [
            TreasuryBankAccountController::class,
            'toggle',
        ])->name('treasury.bank-accounts.toggle');

        /*
        |--------------------------------------------------------------------------
        | Treasury - Bank Statement Transactions
        |--------------------------------------------------------------------------
        */
        Route::get('/treasury/bank-transactions', [
            TreasuryBankTransactionController::class,
            'index',
        ])->name('treasury.bank-transactions.index');

        Route::post('/treasury/bank-transactions', [
            TreasuryBankTransactionController::class,
            'store',
        ])->name('treasury.bank-transactions.store');

        /*
        |--------------------------------------------------------------------------
        | Treasury - Provider Settlement Statements
        |--------------------------------------------------------------------------
        */
        Route::get('/treasury/provider-settlements', [
            TreasuryProviderSettlementController::class,
            'index',
        ])->name('treasury.provider-settlements.index');

        Route::post('/treasury/provider-settlements', [
            TreasuryProviderSettlementController::class,
            'store',
        ])->name('treasury.provider-settlements.store');

        Route::get('/treasury/provider-settlements/{batch}', [
            TreasuryProviderSettlementController::class,
            'show',
        ])->whereNumber('batch')->name('treasury.provider-settlements.show');

        Route::get('/treasury/provider-settlements/{batch}/evidence', [
            TreasuryProviderSettlementController::class,
            'evidence',
        ])->whereNumber('batch')->name('treasury.provider-settlements.evidence');


        /*
         |--------------------------------------------------------------------------
         | Treasury - Airtime-to-Cash Bank Settlements
         |--------------------------------------------------------------------------
         */
        /*
        |--------------------------------------------------------------------------
        | Treasury - Owner Loan Bank Deposits
        |--------------------------------------------------------------------------
        */
        Route::get('/treasury/bank-deposits', [
            TreasuryBankDepositController::class,
            'index',
        ])->name('treasury.bank-deposits.index');

        Route::post('/treasury/bank-deposits', [
            TreasuryBankDepositController::class,
            'store',
        ])->name('treasury.bank-deposits.store');

        Route::patch('/treasury/bank-deposits/{deposit}/verify', [
            TreasuryBankDepositController::class,
            'verify',
        ])->name('treasury.bank-deposits.verify');

        Route::get('/treasury/bank-deposits/{deposit}/evidence', [
            TreasuryBankDepositController::class,
            'evidence',
        ])->name('treasury.bank-deposits.evidence');

        /*
        |--------------------------------------------------------------------------
        | Treasury - Owner Capital Contributions
        |--------------------------------------------------------------------------
        */
        Route::get('/treasury/owner-capital-contributions', [
            TreasuryOwnerCapitalContributionController::class,
            'index',
        ])->name('treasury.owner-capital-contributions.index');

        Route::post('/treasury/owner-capital-contributions', [
            TreasuryOwnerCapitalContributionController::class,
            'store',
        ])->name('treasury.owner-capital-contributions.store');

        Route::patch('/treasury/owner-capital-contributions/{contribution}/verify', [
            TreasuryOwnerCapitalContributionController::class,
            'verify',
        ])->name('treasury.owner-capital-contributions.verify');

        Route::get('/treasury/owner-capital-contributions/{contribution}/evidence', [
            TreasuryOwnerCapitalContributionController::class,
            'evidence',
        ])->name('treasury.owner-capital-contributions.evidence');

        Route::post('/treasury/bank-deposits/{deposit}/investigation', [TreasuryBankDepositInvestigationController::class, 'open'])->name('treasury.bank-deposits.investigation.store');

        Route::patch('/treasury/bank-deposit-investigations/{investigation}/submit', [TreasuryBankDepositInvestigationController::class, 'submit'])->name('treasury.bank-deposit-investigations.submit');

        Route::patch('/treasury/bank-deposit-investigations/{investigation}/decision', [TreasuryBankDepositInvestigationController::class, 'decide'])->name('treasury.bank-deposit-investigations.decision');

        Route::get('/treasury/bank-deposit-investigations/{investigation}/entries/{entry}/evidence', [TreasuryBankDepositInvestigationController::class, 'evidence'])->name('treasury.bank-deposit-investigations.entries.evidence');

        Route::get('/treasury/airtime-to-cash-settlements', [
            TreasuryAirtimeToCashSettlementController::class,
            'index',
        ])->name('treasury.airtime-to-cash-settlements.index');

        Route::post('/treasury/airtime-to-cash-settlements', [
            TreasuryAirtimeToCashSettlementController::class,
            'store',
        ])->name('treasury.airtime-to-cash-settlements.store');

        Route::patch('/treasury/airtime-to-cash-settlements/{settlement}/verify', [
            TreasuryAirtimeToCashSettlementController::class,
            'verify',
        ])->name('treasury.airtime-to-cash-settlements.verify');

        Route::get('/treasury/airtime-to-cash-settlements/{settlement}/evidence', [
            TreasuryAirtimeToCashSettlementController::class,
            'evidence',
        ])->name('treasury.airtime-to-cash-settlements.evidence');


        /*
        |--------------------------------------------------------------------------
        | Data Voucher Printing and Inventory
        |--------------------------------------------------------------------------
        */
        Route::get('/data-vouchers', [
            DataVoucherPrintingController::class,
            'index',
        ])->name('data-vouchers.index');

        /*
         |--------------------------------------------------------------------------
         | Data Voucher Sales
         |--------------------------------------------------------------------------
         */
        Route::get('/data-vouchers/sales', [
            DataVoucherSaleController::class,
            'index',
        ])->name('data-vouchers.sales.index');

        Route::get('/data-vouchers/sales/create', [
            DataVoucherSaleController::class,
            'create',
        ])->name('data-vouchers.sales.create');

        Route::post('/data-vouchers/sales', [
            DataVoucherSaleController::class,
            'store',
        ])->name('data-vouchers.sales.store');

        Route::get('/data-vouchers/sales/{sale}', [
            DataVoucherSaleController::class,
            'show',
        ])->name('data-vouchers.sales.show');

        Route::patch('/data-vouchers/sales/payments/{payment}/verify', [
            DataVoucherSaleController::class,
            'verifyBankTransfer',
        ])->name('data-vouchers.sales.payments.verify');

        Route::get('/data-vouchers/customers/search', [
            DataVoucherSaleController::class,
            'searchCustomers',
        ])->name('data-vouchers.customers.search');

        Route::post('/data-vouchers/import', [
            DataVoucherPrintingController::class,
            'storeImport',
        ])->name('data-vouchers.import.store');

        Route::get('/data-vouchers/import-template', [
            DataVoucherPrintingController::class,
            'downloadTemplate',
        ])->name('data-vouchers.import-template');

        Route::get('/data-vouchers/batches/{batch}', [
            DataVoucherPrintingController::class,
            'showBatch',
        ])->name('data-vouchers.batches.show');

        Route::get('/data-vouchers/inventory', [
            DataVoucherPrintingController::class,
            'inventory',
        ])->name('data-vouchers.inventory.index');

        Route::post('/data-vouchers/internal/generate', [
            DataVoucherPrintingController::class,
            'storeInternalGeneration',
        ])->name('data-vouchers.internal.generate');

        Route::post('/data-vouchers/internal/print', [
            DataVoucherPrintingController::class,
            'storeInternalPrintJob',
        ])->name('data-vouchers.internal.print');

        Route::post('/data-vouchers/print', [
            DataVoucherPrintingController::class,
            'storePrintJob',
        ])->name('data-vouchers.print.store');

        Route::get('/data-vouchers/print-jobs', [
            DataVoucherPrintingController::class,
            'indexPrintJobs',
        ])->name('data-vouchers.print-jobs.index');

        Route::get('/data-vouchers/print-jobs/{job}', [
            DataVoucherPrintingController::class,
            'showPrintJob',
        ])->name('data-vouchers.print.show');

        Route::get('/data-vouchers/print-templates', [
            DataVoucherPrintingController::class,
            'indexPrintTemplates',
        ])->name('data-vouchers.print-templates.index');

        Route::post('/data-vouchers/print-templates', [
            DataVoucherPrintingController::class,
            'storePrintTemplate',
        ])->name('data-vouchers.print-templates.store');

        Route::put('/data-vouchers/print-templates/{template}', [
            DataVoucherPrintingController::class,
            'updatePrintTemplate',
        ])->name('data-vouchers.print-templates.update');

        Route::patch('/data-vouchers/print-templates/{template}/toggle', [
            DataVoucherPrintingController::class,
            'togglePrintTemplate',
        ])->name('data-vouchers.print-templates.toggle');

        Route::patch('/data-vouchers/print-templates/{template}/default', [
            DataVoucherPrintingController::class,
            'setDefaultPrintTemplate',
        ])->name('data-vouchers.print-templates.default');

        Route::get('/data-vouchers/suppliers', [
            DataVoucherPrintingController::class,
            'indexSuppliers',
        ])->name('data-vouchers.suppliers.index');

        Route::post('/data-vouchers/suppliers', [
            DataVoucherPrintingController::class,
            'storeSupplier',
        ])->name('data-vouchers.suppliers.store');

        Route::put('/data-vouchers/suppliers/{supplier}', [
            DataVoucherPrintingController::class,
            'updateSupplier',
        ])->name('data-vouchers.suppliers.update');

        Route::patch('/data-vouchers/suppliers/{supplier}/toggle', [
            DataVoucherPrintingController::class,
            'toggleSupplier',
        ])->name('data-vouchers.suppliers.toggle');

        Route::get('/data-vouchers/suppliers/{supplier}/plan-codes', [
            DataVoucherPrintingController::class,
            'indexSupplierPlans',
        ])->name('data-vouchers.suppliers.plans.index');

        Route::post('/data-vouchers/suppliers/{supplier}/plan-codes', [
            DataVoucherPrintingController::class,
            'storeSupplierPlanCode',
        ])->name('data-vouchers.suppliers.plans.store');

        Route::put('/data-vouchers/suppliers/{supplier}/plan-codes/{planCode}', [
            DataVoucherPrintingController::class,
            'updateSupplierPlanCode',
        ])->name('data-vouchers.suppliers.plans.update');

        Route::patch('/data-vouchers/suppliers/{supplier}/plan-codes/{planCode}/toggle', [
            DataVoucherPrintingController::class,
            'toggleSupplierPlanCode',
        ])->name('data-vouchers.suppliers.plans.toggle');

        Route::get('/data-vouchers/products', [
            DataVoucherPrintingController::class,
            'indexProducts',
        ])->name('data-vouchers.products.index');

        Route::post('/data-vouchers/products', [
            DataVoucherPrintingController::class,
            'storeProduct',
        ])->name('data-vouchers.products.store');

        Route::put('/data-vouchers/products/{product}', [
            DataVoucherPrintingController::class,
            'updateProduct',
        ])->name('data-vouchers.products.update');

        Route::patch('/data-vouchers/products/{product}/toggle', [
            DataVoucherPrintingController::class,
            'toggleProduct',
        ])->name('data-vouchers.products.toggle');



        Route::get('/data-vouchers/plan-catalogue', [DataVoucherPrintingController::class, 'indexPlans'])
            ->name('data-vouchers.plans.index');
        Route::post('/data-vouchers/plan-catalogue', [DataVoucherPrintingController::class, 'storePlan'])
            ->name('data-vouchers.plans.store');
        Route::put('/data-vouchers/plan-catalogue/{plan}', [DataVoucherPrintingController::class, 'updatePlan'])
            ->name('data-vouchers.plans.update');
        Route::patch('/data-vouchers/plan-catalogue/{plan}/toggle', [DataVoucherPrintingController::class, 'togglePlan'])
            ->name('data-vouchers.plans.toggle');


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
