<?php
namespace App\Http\Controllers;
use App\Models\Earning;
use App\Models\EpinProduct;
use App\Models\EpinTransaction;
use App\Services\WalletService;
use App\Services\Treasury\ServiceTransactionAccountingService;
use App\Services\Epin\EpinInventoryFulfilmentService;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;
class EpinController extends Controller
{
    /**
     * Show EPIN purchase page.
     */
    public function index(
        Request $request,
        WalletService $walletService
    ): View {
        $user = $request->user();
        $wallet = $walletService->createWallet($user);
        /*
        |--------------------------------------------------------------------------
        | Get active EPIN products
        |--------------------------------------------------------------------------
        */
        $products = EpinProduct::query()
            ->where('is_active', true)
            ->orderBy('exam_type')
            ->orderBy('name')
            ->get();

        $transactions = EpinTransaction::query()
            ->where('user_id', $user->id)
            ->latest()
            ->select([
                'id',
                'user_id',
                'reference',
                'exam_type',
                'product',
                'amount',
                'quantity',
                'status',
                'created_at',
            ])
            ->paginate(10);
        /*
        |--------------------------------------------------------------------------
        | Return the correct portal view
        |--------------------------------------------------------------------------
        */
        if ($user->role === 'agent') {
            return view(
                'agent.epins.index',
                compact(
                    'user',
                    'wallet',
                    'products'
                )
            );
        }
        return view(
            'epins.index',
            compact(
                'user',
                'wallet',
                'products'
            )
        );
    }
    /**
     * Display the authenticated user's E-PIN purchase history.
     */
    public function history(Request $request): View
    {
        $transactions = EpinTransaction::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->select([
                'id',
                'user_id',
                'reference',
                'exam_type',
                'product',
                'amount',
                'quantity',
                'status',
                'created_at',
            ])
            ->paginate(20);

        $view = $request->user()->role === 'agent'
            ? 'agent.epins.history'
            : 'epins.history';

        return view($view, compact('transactions'));
    }

    /**
     * Display PINs only for a successful purchase owned by the user.
     */
    public function showPurchase(
        Request $request,
        EpinTransaction $transaction
    ) {
        $ownedTransaction = EpinTransaction::query()
            ->whereKey($transaction->id)
            ->where('user_id', $request->user()->id)
            ->where('status', 'successful')
            ->firstOrFail();

        $inventory = \App\Models\EpinInventory::query()
            ->where('epin_transaction_id', $ownedTransaction->id)
            ->where('status', 'sold')
            ->orderBy('id')
            ->get(['id', 'pin']);

        $inventoryComplete = $inventory->count()
            === (int) $ownedTransaction->quantity;

        $pins = $inventoryComplete
            ? $inventory->map(fn ($item) => $item->pin)
            : collect();

        $view = $request->user()->role === 'agent'
            ? 'agent.epins.show'
            : 'epins.show';

        $response = response()->view(
            $view,
            compact('ownedTransaction', 'pins', 'inventoryComplete')
        );

        return $response
            ->header('Cache-Control', 'private, no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    /**
     * Process EPIN purchase.
     *
     * The product and price come from the admin-managed catalog.
     * Wallet is debited immediately, then inventory fulfilment is attempted.
     * Insufficient inventory triggers an automatic full refund.
     */
    public function purchase(
        Request $request,
        WalletService $walletService,
        ServiceTransactionAccountingService $treasuryAccounting,
        EpinInventoryFulfilmentService $fulfilmentService
    ): RedirectResponse {
        $validated = $request->validate([
            'epin_product_id' => [
                'required',
                'integer',
                'exists:epin_products,id',
            ],
            'quantity' => [
                'required',
                'integer',
                'min:1',
                'max:20',
            ],
        ]);
        $user = Auth::user();
        /*
        |--------------------------------------------------------------------------
        | Get Selected Product
        |--------------------------------------------------------------------------
        */
        $product = EpinProduct::query()
            ->where('id', $validated['epin_product_id'])
            ->where('is_active', true)
            ->first();
        if (!$product) {
            return back()
                ->withInput()
                ->with(
                    'error',
                    'The selected EPIN product is no longer available.'
                );
        }
        /*
        |--------------------------------------------------------------------------
        | Get Product Price From Database
        |--------------------------------------------------------------------------
        */
        $unitAmount = round(
            (float) $product->unit_price,
            2
        );
        $quantity = (int) $validated['quantity'];
        $totalAmount = round(
            $unitAmount * $quantity,
            2
        );
        /*
        |--------------------------------------------------------------------------
        | Get Authenticated User Wallet
        |--------------------------------------------------------------------------
        */
        $wallet = $walletService->createWallet($user);
        /*
        |--------------------------------------------------------------------------
        | Check Wallet Status
        |--------------------------------------------------------------------------
        */
        if ($wallet->status !== 'active') {
            return back()
                ->withInput()
                ->with(
                    'error',
                    'Your wallet is currently not active.'
                );
        }
        /*
        |--------------------------------------------------------------------------
        | Check Balance
        |--------------------------------------------------------------------------
        */
        if ((float) $wallet->balance < $totalAmount) {
            return back()
                ->withInput()
                ->with(
                    'error',
                    'Insufficient wallet balance.'
                );
        }
        /*
        |--------------------------------------------------------------------------
        | Debit Wallet + Create EPIN Transaction
        |--------------------------------------------------------------------------
        */
        $serviceTransaction = DB::transaction(function () use (
            $product,
            $user,
            $walletService,
            $totalAmount,
            $quantity,
            $treasuryAccounting
        ) {
            /*
            |--------------------------------------------------------------------------
            | Generate EPIN Reference
            |--------------------------------------------------------------------------
            */
            $reference = 'EPIN-'
                . strtoupper(
                    str()->random(12)
                );
            /*
            |--------------------------------------------------------------------------
            | Debit Authenticated User Wallet
            |--------------------------------------------------------------------------
            */
            $walletService->debit(
                $user,
                $totalAmount,
                'epin',
                'EPIN purchase - '
                . $product->exam_type
                . ' - '
                . $product->name
                . ' x'
                . $quantity,
                $reference
            );
            /*
            |--------------------------------------------------------------------------
            | Create EPIN Transaction
            |--------------------------------------------------------------------------
            */
            $serviceTransaction = EpinTransaction::create([
                'user_id' =>
                    $user->id,
                'epin_product_id' =>
                    $product->id,
                'reference' =>
                    $reference,
                'exam_type' =>
                    $product->exam_type,
                'product' =>
                    $product->name,
                'amount' =>
                    $totalAmount,
                'quantity' =>
                    $quantity,
                'commission' =>
                    0,
                'platform_profit' =>
                    0,
                'provider' =>
                    null,
                'provider_reference' =>
                    null,
                'status' =>
                    'pending',
                'pin' =>
                    null,
                'provider_response' =>
                    null,
            ]);
        

            $treasuryAccounting->recordPurchaseDebit(
                $serviceTransaction,
                'epin'
            );

            return $serviceTransaction;
        });

        try {
            $fulfilmentResult = $fulfilmentService->fulfil(
                $serviceTransaction
            );
        } catch (\Throwable $exception) {
            Log::error('E-PIN automatic fulfilment failed.', [
                'transaction_id' => $serviceTransaction->id,
                'reference' => $serviceTransaction->reference,
                'exception_class' => get_class($exception),
            ]);

            $dashboardRoute = $user->role === 'agent'
                ? 'agent.dashboard'
                : 'dashboard';

            return redirect()
                ->route($dashboardRoute)
                ->with(
                    'error',
                    'Your E-PIN payment was recorded, but fulfilment is pending. Please do not submit another purchase. Contact support if the transaction remains pending.'
                );
        }

        $dashboardRoute = $user->role === 'agent'
            ? 'agent.dashboard'
            : 'dashboard';

        if ($fulfilmentResult === 'refunded') {
            return redirect()
                ->route($dashboardRoute)
                ->with(
                    'success',
                    'The requested E-PIN quantity was unavailable. Your purchase was cancelled and the full amount was refunded to your wallet.'
                );
        }

        return redirect()
            ->route($dashboardRoute)
            ->with(
                'success',
                'Your E-PIN purchase has been fulfilled successfully.'
            );
        /*
        |--------------------------------------------------------------------------
        | Redirect To Correct Dashboard
        |--------------------------------------------------------------------------
        */
        if ($user->role === 'agent') {
            return redirect()
                ->route('agent.dashboard')
                ->with(
                    'success',
                    'EPIN purchase submitted successfully. Your wallet has been debited.'
                );
        }
        return redirect()
            ->route('dashboard')
            ->with(
                'success',
                'EPIN purchase submitted successfully. Your wallet has been debited.'
            );
    }
    /**
     * Show EPIN transactions in the admin panel.
     */
    public function adminIndex(
        Request $request
    ): View {
        $status = $request->input(
            'status',
            'all'
        );
        $search = trim(
            $request->input(
                'search',
                ''
            )
        );
        $query = EpinTransaction::query()
            ->with([
                'user',
                'product',
            ])
            ->latest();
        /*
        |--------------------------------------------------------------------------
        | Status Filter
        |--------------------------------------------------------------------------
        */
        if ($status !== 'all') {
            $query->where(
                'status',
                $status
            );
        }
        /*
        |--------------------------------------------------------------------------
        | Search
        |--------------------------------------------------------------------------
        */
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where(
                    'reference',
                    'like',
                    "%{$search}%"
                )
                ->orWhere(
                    'exam_type',
                    'like',
                    "%{$search}%"
                )
                ->orWhere(
                    'product',
                    'like',
                    "%{$search}%"
                )
                ->orWhereHas(
                    'user',
                    function ($userQuery) use ($search) {
                        $userQuery
                            ->where(
                                'name',
                                'like',
                                "%{$search}%"
                            )
                            ->orWhere(
                                'email',
                                'like',
                                "%{$search}%"
                            );
                    }
                );
            });
        }
        /*
        |--------------------------------------------------------------------------
        | Pagination
        |--------------------------------------------------------------------------
        */
        $transactions = $query
            ->paginate(20)
            ->withQueryString();
        return view(
            'admin.epins.index',
            compact(
                'transactions',
                'status',
                'search'
            )
        );
    }
    /**
     * Approve an EPIN transaction.
     *
     * Commission:
     * 3% of the total transaction amount.
     */
    public function approve(
        EpinTransaction $transaction
    ): RedirectResponse {
        return back()->with(
            'error',
            'Manual approval is disabled. This EPIN transaction must be confirmed by the provider before it can be completed.'
        );
    }

    public function reject(
        EpinTransaction $transaction,
        WalletService $walletService,
        ServiceTransactionAccountingService $treasuryAccounting
    ): RedirectResponse {
        try {
            DB::transaction(function () use (
                $transaction,
                $walletService,
                $treasuryAccounting
            ) {
                /*
                |--------------------------------------------------------------------------
                | Lock Transaction
                |--------------------------------------------------------------------------
                */
                $lockedTransaction = EpinTransaction::query()
                    ->where(
                        'id',
                        $transaction->id
                    )
                    ->lockForUpdate()
                    ->firstOrFail();
                /*
                |--------------------------------------------------------------------------
                | Prevent Double Rejection / Processing
                |--------------------------------------------------------------------------
                */
                if (
                    $lockedTransaction->status
                    !==
                    'pending'
                ) {
                    throw new RuntimeException(
                        'This EPIN transaction has already been processed.'
                    );
                }
                /*
                |--------------------------------------------------------------------------
                | Get User
                |--------------------------------------------------------------------------
                */
                $user = $lockedTransaction->user;
                if (!$user) {
                    throw new RuntimeException(
                        'The user associated with this transaction could not be found.'
                    );
                }
                /*
                |--------------------------------------------------------------------------
                | Refund User Wallet
                |--------------------------------------------------------------------------
                */
                $refundReference = 'EPIN-REFUND-'
                    . $lockedTransaction->reference;

                $refundTransaction = $walletService->credit(
                    $user,
                    (float) $lockedTransaction->amount,
                    'epin_refund',
                    'EPIN transaction rejected - wallet refund - '
                    . $lockedTransaction->exam_type
                    . ' - '
                    . $lockedTransaction->product,
                    $refundReference
                );

                $treasuryAccounting->recordFailureRefund(
                    $lockedTransaction,
                    'epin',
                    $refundTransaction,
                    'epin_refund',
                    $refundReference
                );
                /*
                |--------------------------------------------------------------------------
                | Mark Transaction Reversed
                |--------------------------------------------------------------------------
                */
                $lockedTransaction->update([
                    'status' => 'reversed',
                ]);
            });
            return back()->with(
                'success',
                'EPIN transaction rejected and the user wallet has been refunded successfully.'
            );
        } catch (\Throwable $exception) {
            Log::error('E-PIN admin rejection/refund failed.', [
                'transaction_id' => $transaction->id,
                'exception_class' => get_class($exception),
            ]);

            return back()->with(
                'error',
                'The E-PIN transaction could not be reversed. Please check its status and accounting records before retrying.'
            );
        }
    }
}
