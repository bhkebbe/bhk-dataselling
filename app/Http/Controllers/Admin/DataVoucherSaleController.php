<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DataVoucherPayment;
use App\Models\DataVoucherProduct;
use App\Models\DataVoucherSale;
use App\Models\TreasuryBankAccount;
use App\Models\User;
use App\Services\Data\DataVoucherSaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DataVoucherSaleController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'in:pending_payment,completed,cancelled'],
            'payment_status' => ['nullable', 'in:pending,paid,expired,failed'],
        ]);

        $sales = DataVoucherSale::query()
            ->with(['user:id,name,phone,email', 'seller:id,name', 'payments'])
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('reference', 'like', "%{$search}%")
                        ->orWhere('walk_in_customer_name', 'like', "%{$search}%")
                        ->orWhere('walk_in_customer_phone', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($customer) use ($search) {
                            $customer->where('name', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['payment_status'] ?? null, fn ($q, $status) => $q->where('payment_status', $status))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $summary = [
            'total' => DataVoucherSale::count(),
            'completed' => DataVoucherSale::where('status', 'completed')->count(),
            'pending' => DataVoucherSale::where('payment_status', 'pending')->count(),
            'revenue' => DataVoucherSale::where('payment_status', 'paid')->sum('total_amount'),
        ];

        return view('admin.data-vouchers.sales.index', compact('sales', 'summary', 'filters'));
    }

    public function create(): View
    {
        $products = DataVoucherProduct::query()
            ->where('is_active', true)
            ->where('selling_price', '>', 0)
            ->whereHas('vouchers', function ($query) {
                $query->where('status', 'in_stock')
                    ->whereHas('batch', fn ($batch) => $batch->where('status', 'received'));
            })
            ->withCount([
                'vouchers as available_stock' => function ($query) {
                    $query->where('status', 'in_stock')
                        ->whereHas('batch', fn ($batch) => $batch->where('status', 'received'));
                },
            ])
            ->orderBy('network')
            ->orderBy('plan_name')
            ->get();

        $bankAccounts = TreasuryBankAccount::query()
            ->where('is_active', true)
            ->where('currency', 'NGN')
            ->orderBy('bank_name')
            ->orderBy('account_name')
            ->get([
                'id',
                'bank_name',
                'account_name',
                'account_number_encrypted',
                'currency',
            ]);

        return view('admin.data-vouchers.sales.create', compact('products', 'bankAccounts'));
    }

    public function searchCustomers(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $term = trim($validated['q']);

        $customers = User::query()
            ->where('role', 'customer')
            ->where(function ($query) use ($term) {
                $query->where('name', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%");
            })
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'phone', 'email']);

        return response()->json([
            'customers' => $customers,
        ]);
    }

    public function store(
        Request $request,
        DataVoucherSaleService $saleService
    ): RedirectResponse {
        $validated = $request->validate([
            'customer_type' => ['required', 'in:registered,walk_in'],
            'user_id' => ['required_if:customer_type,registered', 'nullable', 'integer', 'exists:users,id'],
            'walk_in_customer_name' => ['required_if:customer_type,walk_in', 'nullable', 'string', 'max:150'],
            'walk_in_customer_phone' => ['required_if:customer_type,walk_in', 'nullable', 'string', 'max:30'],
            'product_id' => ['required', 'integer', 'exists:data_voucher_products,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'payment_method' => ['required', 'in:cash,pos,bank_transfer,wallet'],
            'bank_account_id' => ['required_if:payment_method,bank_transfer', 'nullable', 'integer', 'exists:treasury_bank_accounts,id'],
            'transfer_reference' => ['required_if:payment_method,bank_transfer', 'nullable', 'string', 'max:150'],
            'transfer_bank_name' => ['required_if:payment_method,bank_transfer', 'nullable', 'string', 'max:150'],
            'transfer_account_name' => ['required_if:payment_method,bank_transfer', 'nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $saleData = [
            'user_id' => $validated['customer_type'] === 'registered'
                ? ($validated['user_id'] ?? null)
                : null,
            'walk_in_customer_name' => $validated['customer_type'] === 'walk_in'
                ? ($validated['walk_in_customer_name'] ?? null)
                : null,
            'walk_in_customer_phone' => $validated['customer_type'] === 'walk_in'
                ? ($validated['walk_in_customer_phone'] ?? null)
                : null,
            'product_id' => $validated['product_id'],
            'quantity' => $validated['quantity'],
            'payment_method' => $validated['payment_method'],
            'bank_account_id' => $validated['bank_account_id'] ?? null,
            'transfer_reference' => $validated['transfer_reference'] ?? null,
            'transfer_bank_name' => $validated['transfer_bank_name'] ?? null,
            'transfer_account_name' => $validated['transfer_account_name'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ];

        $sale = $saleService->createSale($saleData, (int) $request->user()->id);

        $message = $sale->payment_status === 'paid'
            ? 'Voucher sale completed and payment recorded.'
            : 'Sale recorded. Stock is reserved pending bank transfer verification.';

        return redirect()
            ->route('admin.data-vouchers.sales.show', $sale)
            ->with('success', $message);
    }

    public function show(DataVoucherSale $sale): View
    {
        $sale->load([
            'user:id,name,phone,email',
            'seller:id,name',
            'items.product',
            'items.voucher',
            'payments.bankAccount',
            'payments.recorder:id,name',
            'payments.verifier:id,name',
        ]);

        return view('admin.data-vouchers.sales.show', compact('sale'));
    }

    public function verifyBankTransfer(
        Request $request,
        DataVoucherPayment $payment,
        DataVoucherSaleService $saleService
    ): RedirectResponse {
        $validated = $request->validate([
            'verification_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $sale = $saleService->verifyBankTransfer(
            (int) $payment->id,
            (int) $request->user()->id,
            $validated['verification_notes'] ?? null
        );

        return redirect()
            ->route('admin.data-vouchers.sales.show', $sale)
            ->with('success', 'Bank transfer verified and voucher sale completed.');
    }
}
