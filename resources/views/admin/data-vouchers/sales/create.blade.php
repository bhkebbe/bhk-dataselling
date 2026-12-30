@extends('layouts.admin')

@section('title', 'New Voucher Sale | BHK DataSelling')
@section('page-title', 'New Voucher Sale')
@section('description', 'Sell genuine printed data voucher cards and record payment.')

@section('content')
<div class="min-h-screen bg-slate-50">
    <main class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Create Voucher Sale</h1>
                <p class="mt-1 text-sm text-slate-500">Select the customer, voucher product, quantity and payment method.</p>
            </div>
            <a href="{{ route('admin.data-vouchers.sales.index') }}"
               class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                <i data-lucide="arrow-left" class="h-4 w-4"></i> Back to sales
            </a>
        </div>

        @if($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                <p class="mb-2 font-semibold">Please correct the following:</p>
                @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        @if($products->isEmpty())
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
                No active voucher products with available stock and a selling price are currently available.
            </div>
        @else
        <form method="POST" action="{{ route('admin.data-vouchers.sales.store') }}" id="voucherSaleForm" class="space-y-6">
            @csrf

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-bold text-slate-900">1. Customer information</h2>
                <div class="mt-4 flex flex-wrap gap-5">
                    <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700">
                        <input type="radio" name="customer_type" value="registered" checked class="text-indigo-600">
                        Registered BHK DataSelling customer
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700">
                        <input type="radio" name="customer_type" value="walk_in" @checked(old('customer_type') === 'walk_in') class="text-indigo-600">
                        Walk-in customer
                    </label>
                </div>

                <div id="registeredCustomerFields" class="mt-5 space-y-3">
                    <label for="customerSearch" class="block text-sm font-semibold text-slate-700">Search customer by name, phone or email</label>
                    <input id="customerSearch" type="search" autocomplete="off" minlength="2"
                           placeholder="Enter at least 2 characters..."
                           class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                    <div id="customerResults" class="hidden overflow-hidden rounded-xl border border-slate-200 bg-white"></div>
                    <div id="selectedCustomer" class="hidden rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800"></div>
                    <input type="hidden" name="user_id" id="selectedUserId" value="{{ old('user_id') }}">
                    <p class="text-xs text-slate-500">Select a result to attach the sale to the customer's BHK DataSelling account. Wallet payment is available only for registered customers.</p>
                </div>

                <div id="walkInCustomerFields" class="mt-5 hidden grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="walkInName" class="mb-1.5 block text-sm font-semibold text-slate-700">Customer name *</label>
                        <input id="walkInName" name="walk_in_customer_name" value="{{ old('walk_in_customer_name') }}"
                               maxlength="150" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                    </div>
                    <div>
                        <label for="walkInPhone" class="mb-1.5 block text-sm font-semibold text-slate-700">Phone number *</label>
                        <input id="walkInPhone" name="walk_in_customer_phone" value="{{ old('walk_in_customer_phone') }}"
                               maxlength="30" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-bold text-slate-900">2. Voucher product</h2>
                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="productId" class="mb-1.5 block text-sm font-semibold text-slate-700">Network and data bundle *</label>
                        <select name="product_id" id="productId" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm">
                            <option value="">Choose a voucher product</option>
                            @foreach($products as $product)
                                <option value="{{ $product->id }}"
                                        data-price="{{ $product->selling_price }}"
                                        data-stock="{{ $product->available_stock }}"
                                        @selected(old('product_id') == $product->id)>
                                    {{ $product->network }} — {{ $product->plan_name }}{{ $product->validity ? ' — '.$product->validity : '' }}
                                    ({{ number_format($product->available_stock) }} available)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="quantity" class="mb-1.5 block text-sm font-semibold text-slate-700">Quantity *</label>
                        <input type="number" name="quantity" id="quantity" min="1" max="10000"
                               value="{{ old('quantity', 1) }}" required
                               class="w-full rounded-xl border border-slate-300 px-3 py-3 text-sm">
                        <p id="stockMessage" class="mt-1 text-xs text-slate-500">Choose a product to see available stock.</p>
                    </div>
                </div>

                <div class="mt-5 rounded-xl border border-indigo-100 bg-indigo-50 p-4">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-sm font-medium text-slate-600">Price per card</span>
                        <strong id="unitPrice" class="text-sm text-slate-900">₦0.00</strong>
                    </div>
                    <div class="mt-2 flex items-center justify-between gap-3">
                        <span class="text-sm font-semibold text-slate-700">Total sale amount</span>
                        <strong id="saleTotal" class="text-xl font-bold text-indigo-700">₦0.00</strong>
                    </div>
                    <p class="mt-2 text-xs text-slate-500">The server recalculates the final amount using the current product price and available stock.</p>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-bold text-slate-900">3. Payment information</h2>
                <div class="mt-4">
                    <label for="paymentMethod" class="mb-1.5 block text-sm font-semibold text-slate-700">Payment method *</label>
                    <select name="payment_method" id="paymentMethod" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm sm:max-w-md">
                        <option value="cash" @selected(old('payment_method', 'cash') === 'cash')>Cash</option>
                        <option value="pos" @selected(old('payment_method') === 'pos')>POS</option>
                        <option value="bank_transfer" @selected(old('payment_method') === 'bank_transfer')>Bank transfer</option>
                        <option value="wallet" @selected(old('payment_method') === 'wallet')>BHK DataSelling customer wallet</option>
                    </select>
                </div>

                <div id="bankTransferFields" class="mt-5 hidden space-y-4 rounded-xl border border-amber-200 bg-amber-50 p-4">
                    <div>
                        <h3 class="font-semibold text-amber-900">Bank transfer details</h3>
                        <p class="mt-1 text-xs text-amber-800">The sale remains pending until an administrator confirms that the funds have been received.</p>
                    </div>
                    <div>
                        <label for="bankAccountId" class="mb-1.5 block text-sm font-semibold text-slate-700">Company receiving bank account *</label>
                        <select name="bank_account_id" id="bankAccountId" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm">
                            <option value="">Choose receiving account</option>
                            @foreach($bankAccounts as $account)
                                <option value="{{ $account->id }}" @selected(old('bank_account_id') == $account->id)>
                                    {{ $account->bank_name }} — {{ $account->account_name }}
                                    @if($account->account_number_encrypted)
                                        (••••{{ substr($account->account_number_encrypted, -4) }})
                                    @endif
                                </option>
                            @endforeach
                        </select>
                        @if($bankAccounts->isEmpty())
                            <p class="mt-1 text-xs text-red-600">No active NGN company bank accounts are configured.</p>
                        @endif
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="transferBankName" class="mb-1.5 block text-sm font-semibold text-slate-700">Sender's bank name *</label>
                            <input name="transfer_bank_name" id="transferBankName" value="{{ old('transfer_bank_name') }}" maxlength="150"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                        </div>
                        <div>
                            <label for="transferAccountName" class="mb-1.5 block text-sm font-semibold text-slate-700">Sender's account name *</label>
                            <input name="transfer_account_name" id="transferAccountName" value="{{ old('transfer_account_name') }}" maxlength="150"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                        </div>
                    </div>
                    <div>
                        <label for="transferReference" class="mb-1.5 block text-sm font-semibold text-slate-700">Transfer reference *</label>
                        <input name="transfer_reference" id="transferReference" value="{{ old('transfer_reference') }}" maxlength="150"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                    </div>
                </div>

                <div class="mt-5">
                    <label for="saleNotes" class="mb-1.5 block text-sm font-semibold text-slate-700">Internal notes (optional)</label>
                    <textarea name="notes" id="saleNotes" rows="3" maxlength="2000"
                              class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">{{ old('notes') }}</textarea>
                </div>
            </section>

            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.data-vouchers.sales.index') }}"
                   class="rounded-xl border border-slate-300 bg-white px-5 py-3 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
                <button type="submit" id="submitSale"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-6 py-3 text-sm font-semibold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50">
                    <i data-lucide="check-circle" class="h-4 w-4"></i>
                    Record voucher sale
                </button>
            </div>
        </form>
        @endif
    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('voucherSaleForm');
    if (!form) return;

    const customerRadios = document.querySelectorAll('input[name="customer_type"]');
    const registeredFields = document.getElementById('registeredCustomerFields');
    const walkInFields = document.getElementById('walkInCustomerFields');
    const customerSearch = document.getElementById('customerSearch');
    const customerResults = document.getElementById('customerResults');
    const selectedCustomer = document.getElementById('selectedCustomer');
    const selectedUserId = document.getElementById('selectedUserId');
    const paymentMethod = document.getElementById('paymentMethod');
    const bankFields = document.getElementById('bankTransferFields');
    const bankAccount = document.getElementById('bankAccountId');
    const product = document.getElementById('productId');
    const quantity = document.getElementById('quantity');
    const submitButton = document.getElementById('submitSale');
    let searchTimer = null;

    function customerType() {
        return document.querySelector('input[name="customer_type"]:checked')?.value || 'registered';
    }

    function updateCustomerFields() {
        const registered = customerType() === 'registered';
        registeredFields.classList.toggle('hidden', !registered);
        walkInFields.classList.toggle('hidden', registered);
        walkInFields.classList.toggle('grid', !registered);
        if (!registered) {
            selectedUserId.value = '';
            selectedCustomer.classList.add('hidden');
            customerResults.classList.add('hidden');
        }
        updateWalletOption();
    }

    function updateWalletOption() {
        const wallet = paymentMethod.querySelector('option[value="wallet"]');
        const allowed = customerType() === 'registered';
        wallet.disabled = !allowed;
        if (!allowed && paymentMethod.value === 'wallet') paymentMethod.value = 'cash';
    }

    function updatePaymentFields() {
        const transfer = paymentMethod.value === 'bank_transfer';
        bankFields.classList.toggle('hidden', !transfer);
        bankAccount.required = transfer;
        ['transferBankName', 'transferAccountName', 'transferReference'].forEach(id => {
            document.getElementById(id).required = transfer;
        });
    }

    function updateTotal() {
        const option = product.selectedOptions[0];
        const price = option?.dataset.price ? Number(option.dataset.price) : 0;
        const stock = option?.dataset.stock ? Number(option.dataset.stock) : 0;
        const count = Math.max(0, Number(quantity.value) || 0);
        document.getElementById('unitPrice').textContent = '₦' + price.toLocaleString('en-NG', {minimumFractionDigits: 2});
        document.getElementById('saleTotal').textContent = '₦' + (price * count).toLocaleString('en-NG', {minimumFractionDigits: 2});
        document.getElementById('stockMessage').textContent = option?.value
            ? stock.toLocaleString() + ' cards available for this product.'
            : 'Choose a product to see available stock.';
        quantity.max = option?.value ? Math.min(10000, stock) : 10000;
        submitButton.disabled = !option?.value || count < 1 || count > stock || price <= 0;
    }

    customerRadios.forEach(radio => radio.addEventListener('change', updateCustomerFields));
    paymentMethod.addEventListener('change', updatePaymentFields);
    product.addEventListener('change', updateTotal);
    quantity.addEventListener('input', updateTotal);

    customerSearch.addEventListener('input', function () {
        clearTimeout(searchTimer);
        selectedUserId.value = '';
        selectedCustomer.classList.add('hidden');
        const term = customerSearch.value.trim();

        if (term.length < 2) {
            customerResults.classList.add('hidden');
            customerResults.replaceChildren();
            return;
        }

        searchTimer = setTimeout(async function () {
            customerResults.classList.remove('hidden');
            customerResults.textContent = 'Searching customers...';

            try {
                const url = new URL(@json(route('admin.data-vouchers.customers.search')), window.location.origin);
                url.searchParams.set('q', term);
                const response = await fetch(url, {
                    headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}
                });
                if (!response.ok) throw new Error('Search failed');
                const data = await response.json();
                customerResults.replaceChildren();

                if (!data.customers.length) {
                    customerResults.textContent = 'No matching registered customers found.';
                    return;
                }

                data.customers.forEach(customer => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'block w-full border-b border-slate-100 px-4 py-3 text-left hover:bg-indigo-50';
                    const name = document.createElement('span');
                    name.className = 'block text-sm font-semibold text-slate-800';
                    name.textContent = customer.name;
                    const details = document.createElement('span');
                    details.className = 'block text-xs text-slate-500';
                    details.textContent = [customer.phone, customer.email].filter(Boolean).join(' · ');
                    button.append(name, details);

                    button.addEventListener('click', function () {
                        selectedUserId.value = customer.id;
                        selectedCustomer.textContent = 'Selected: ' + customer.name + (customer.phone ? ' — ' + customer.phone : '');
                        selectedCustomer.classList.remove('hidden');
                        customerResults.classList.add('hidden');
                        customerResults.replaceChildren();
                        customerSearch.value = customer.name;
                    });
                    customerResults.appendChild(button);
                });
            } catch (error) {
                customerResults.textContent = 'Unable to search customers. Please try again.';
            }
        }, 300);
    });

    form.addEventListener('submit', function (event) {
        if (customerType() === 'registered' && !selectedUserId.value) {
            event.preventDefault();
            alert('Please search for and select a registered BHK DataSelling customer.');
            customerSearch.focus();
            return;
        }
        if (customerType() === 'walk_in' && paymentMethod.value === 'wallet') {
            event.preventDefault();
            alert('Wallet payment is available only for registered BHK DataSelling customers.');
            paymentMethod.value = 'cash';
            updatePaymentFields();
        }
    });

    updateCustomerFields();
    updatePaymentFields();
    updateTotal();
});
</script>
@endsection
