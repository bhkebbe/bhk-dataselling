@php
    $isAgent = auth()->user()->role === 'agent';

    $recipientRoute = $isAgent
        ? 'agent.wallet.transfers.recipient'
        : 'wallet.transfers.recipient';

    $storeRoute = $isAgent
        ? 'agent.wallet.transfers.store'
        : 'wallet.transfers.store';
@endphp

<section
    id="walletTransferPanel"
    data-verify-url="{{ route($recipientRoute) }}"
    data-store-url="{{ route($storeRoute) }}"
    data-csrf="{{ csrf_token() }}"
    class="mt-8 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7"
>
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-black text-slate-900">Send Money</h2>
            <p class="mt-1 text-sm text-slate-500">
                Transfer money to any eligible BHK DataSelling customer or agent.
            </p>
        </div>

        <span class="rounded-full bg-blue-50 px-3 py-2 text-xs font-bold text-blue-700">
            <i data-lucide="shield-check" class="mr-1 inline h-4 w-4"></i>
            Secure Transfer
        </span>
    </div>

    <div class="mt-6 grid gap-5 lg:grid-cols-2">
        <div>
            <label class="text-sm font-bold text-slate-700">
                Your Wallet Number
            </label>

            <div class="mt-2 flex gap-2">
                <input
                    type="text"
                    readonly
                    value="{{ $wallet->wallet_number }}"
                    id="ownTransferWallet"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 font-bold text-slate-700"
                >

                <button
                    type="button"
                    id="copyTransferWallet"
                    class="rounded-xl bg-slate-100 px-4 text-slate-700 hover:bg-slate-200"
                    title="Copy wallet number"
                >
                    <i data-lucide="copy" class="h-5 w-5"></i>
                </button>
            </div>
        </div>

        <div>
            <label for="transferWalletNumber" class="text-sm font-bold text-slate-700">
                Recipient Wallet Number
            </label>

            <div class="mt-2 flex gap-2">
                <input
                    type="tel"
                    id="transferWalletNumber"
                    maxlength="20"
                    autocomplete="tel"
                    placeholder="08012345678"
                    class="min-w-0 w-full rounded-xl border border-slate-200 px-4 py-3 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                >

                <button
                    type="button"
                    id="verifyTransferRecipient"
                    class="rounded-xl bg-blue-600 px-5 font-bold text-white transition hover:bg-blue-700"
                >
                    Verify
                </button>
            </div>

            <p class="mt-2 text-xs text-slate-500">
                Enter the recipient's registered Nigerian phone number.
            </p>
        </div>
    </div>

    <div
        id="transferRecipientDetails"
        class="mt-5 hidden rounded-xl border border-emerald-200 bg-emerald-50 p-4"
    >
        <div class="flex items-center gap-3">
            <i data-lucide="user-check" class="h-6 w-6 text-emerald-600"></i>
            <div>
                <p class="text-xs font-semibold text-emerald-700">
                    Verified Recipient
                </p>
                <p id="transferRecipientName" class="font-black text-slate-900"></p>
                <p id="transferRecipientRole" class="text-sm text-slate-600"></p>
                <p id="transferRecipientWallet" class="text-xs text-slate-500"></p>
            </div>
        </div>
    </div>

    <div class="mt-5">
        <label for="transferAmount" class="text-sm font-bold text-slate-700">
            Amount (NGN)
        </label>

        <input
            type="number"
            id="transferAmount"
            min="1"
            max="1000000"
            step="0.01"
            inputmode="decimal"
            placeholder="Enter amount"
            class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
        >
    </div>

    <div
        id="transferMessage"
        class="mt-4 hidden rounded-xl p-4 text-sm font-semibold"
        role="alert"
        aria-live="polite"
    ></div>

    <button
        type="button"
        id="submitWalletTransfer"
        disabled
        class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-4 font-black text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto"
    >
        <i data-lucide="send" class="h-5 w-5"></i>
        <span id="transferSubmitText">Continue Transfer</span>
    </button>

    <div
        id="transferResult"
        class="mt-5 hidden rounded-xl border border-emerald-200 bg-emerald-50 p-5"
    >
        <h3 class="font-black text-emerald-800">
            Transfer Successful
        </h3>

        <p id="transferResultDetails" class="mt-2 text-sm text-slate-700"></p>

        <a
            id="transferReceiptLink"
            href="#"
            class="mt-4 inline-flex font-bold text-blue-700 underline"
        >
            View Transfer Receipt
        </a>
    </div>
</section>

<script>
(function () {
    const panel = document.getElementById('walletTransferPanel');

    if (!panel || panel.dataset.initialized === 'true') {
        return;
    }

    panel.dataset.initialized = 'true';

    const verifyUrl = panel.dataset.verifyUrl;
    const storeUrl = panel.dataset.storeUrl;
    const csrfToken = panel.dataset.csrf;

    const walletInput = document.getElementById('transferWalletNumber');
    const amountInput = document.getElementById('transferAmount');
    const verifyButton = document.getElementById('verifyTransferRecipient');
    const submitButton = document.getElementById('submitWalletTransfer');

    const recipientDetails = document.getElementById('transferRecipientDetails');
    const recipientName = document.getElementById('transferRecipientName');
    const recipientRole = document.getElementById('transferRecipientRole');
    const recipientWallet = document.getElementById('transferRecipientWallet');

    const message = document.getElementById('transferMessage');
    const result = document.getElementById('transferResult');
    const resultDetails = document.getElementById('transferResultDetails');
    const receiptLink = document.getElementById('transferReceiptLink');
    const submitText = document.getElementById('transferSubmitText');

    let verifiedRecipient = null;
    let idempotencyKey = null;
    let processing = false;

    function showMessage(text, type = 'error') {
        message.textContent = text;
        message.classList.remove(
            'hidden',
            'bg-red-50',
            'text-red-700',
            'bg-green-50',
            'text-green-700',
            'bg-blue-50',
            'text-blue-700'
        );

        if (type === 'success') {
            message.classList.add('bg-green-50', 'text-green-700');
        } else if (type === 'info') {
            message.classList.add('bg-blue-50', 'text-blue-700');
        } else {
            message.classList.add('bg-red-50', 'text-red-700');
        }
    }

    function hideMessage() {
        message.classList.add('hidden');
        message.textContent = '';
    }

    function generateIdempotencyKey() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }

        const bytes = new Uint8Array(24);
        window.crypto.getRandomValues(bytes);

        return Array.from(bytes)
            .map(byte => byte.toString(16).padStart(2, '0'))
            .join('');
    }

    function updateSubmitButton() {
        const amount = Number(amountInput.value);

        submitButton.disabled = !verifiedRecipient ||
            !Number.isFinite(amount) ||
            amount < 1 ||
            amount > 1000000 ||
            processing;
    }

    function invalidateRecipient() {
        verifiedRecipient = null;
        idempotencyKey = null;

        recipientDetails.classList.add('hidden');
        result.classList.add('hidden');

        updateSubmitButton();
    }

    async function readResponse(response) {
        const data = await response.json().catch(() => ({}));

        if (!response.ok) {
            let error = data.message || 'The request could not be completed.';

            if (data.errors) {
                const firstError = Object.values(data.errors).flat()[0];

                if (firstError) {
                    error = firstError;
                }
            }

            throw new Error(error);
        }

        return data;
    }

    walletInput.addEventListener('input', function () {
        invalidateRecipient();
        hideMessage();
    });

    amountInput.addEventListener('input', function () {
        idempotencyKey = null;
        updateSubmitButton();
        hideMessage();
    });

    document.getElementById('copyTransferWallet').addEventListener('click', async function () {
        const ownWallet = document.getElementById('ownTransferWallet');

        try {
            await navigator.clipboard.writeText(ownWallet.value);
            showMessage('Your wallet number has been copied.', 'success');
        } catch (error) {
            ownWallet.select();
            const copied = document.execCommand('copy');

            showMessage(
                copied ? 'Your wallet number has been copied.' : 'Unable to copy wallet number.',
                copied ? 'success' : 'error'
            );
        }
    });

    verifyButton.addEventListener('click', async function () {
        const walletNumber = walletInput.value.trim();

        invalidateRecipient();
        hideMessage();

        if (!walletNumber) {
            showMessage('Enter the recipient wallet number first.');
            return;
        }

        verifyButton.disabled = true;
        verifyButton.textContent = 'Verifying...';

        try {
            const response = await fetch(verifyUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    wallet_number: walletNumber
                })
            });

const responseData = await readResponse(response);
const recipient = responseData.data;


            const name = recipient.name || recipient.recipient_name;
            const role = recipient.role || recipient.account_type;
            const number = recipient.wallet_number || walletNumber;

            if (!name || !role) {
                throw new Error('Recipient verification returned incomplete account information.');
            }

            verifiedRecipient = {
                name: name,
                role: role,
                wallet_number: number
            };

            recipientName.textContent = name;
            recipientRole.textContent = 'Account type: ' + role;
            recipientWallet.textContent = 'Wallet number: ' + number;

            recipientDetails.classList.remove('hidden');

            showMessage('Recipient verified successfully. Check the account details before continuing.', 'success');

            updateSubmitButton();

        } catch (error) {
            invalidateRecipient();
            showMessage(error.message);
        } finally {
            verifyButton.disabled = false;
            verifyButton.textContent = 'Verify';
        }
    });

    submitButton.addEventListener('click', async function () {
        if (processing || !verifiedRecipient) {
            return;
        }

        const amount = Number(amountInput.value);

        if (!Number.isFinite(amount) || amount < 1 || amount > 1000000) {
            showMessage('Enter a valid transfer amount between NGN 1 and NGN 1,000,000.');
            return;
        }

        const formattedAmount = amount.toLocaleString('en-NG', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });

        const confirmed = window.confirm(
            'Confirm this transfer?\n\n' +
            'Recipient: ' + verifiedRecipient.name + '\n' +
            'Account: ' + verifiedRecipient.role + '\n' +
            'Wallet: ' + verifiedRecipient.wallet_number + '\n' +
            'Amount: NGN ' + formattedAmount + '\n\n' +
            'Please verify these details before proceeding.'
        );

        if (!confirmed) {
            return;
        }

        if (!idempotencyKey) {
            idempotencyKey = generateIdempotencyKey();
        }

        processing = true;
        updateSubmitButton();

        submitText.textContent = 'Processing...';
        hideMessage();
        result.classList.add('hidden');

        try {
            const response = await fetch(storeUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    wallet_number: verifiedRecipient.wallet_number,
                    amount: amount.toFixed(2),
                    idempotency_key: idempotencyKey
                })
            });

const responseData = await readResponse(response);
const data = responseData.data;

const reference = data.reference;


            if (!reference) {
                throw new Error('Transfer response did not include a transaction reference.');
            }

            resultDetails.textContent =
                'Reference: ' + reference +
                ' | Amount: NGN ' + formattedAmount +
                ' | Recipient: ' + verifiedRecipient.name;

            if (data.receipt_url) {
                receiptLink.href = data.receipt_url;
                receiptLink.classList.remove('hidden');
            } else {
                receiptLink.classList.add('hidden');
            }

            result.classList.remove('hidden');



if (data.sender_balance !== undefined) {
    const balanceElement = document.getElementById('walletBalanceValue');

    const formattedBalance = '₦' + Number(data.sender_balance).toLocaleString('en-NG', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });

    const isHidden = balanceElement?.dataset.visible === 'false';

    document.querySelectorAll('[data-wallet-balance]').forEach(element => {
        element.dataset.balance = formattedBalance;

        element.textContent = isHidden
            ? '₦ ••••••'
            : formattedBalance;
    });
}
            showMessage('Your transfer was completed successfully.', 'success');

            idempotencyKey = null;
            amountInput.value = '';
            updateSubmitButton();

        } catch (error) {
            showMessage(error.message + ' If you are unsure whether the transfer completed, check your transaction history before trying again.');
        } finally {
            processing = false;
            submitText.textContent = 'Continue Transfer';
            updateSubmitButton();
        }
    });

    updateSubmitButton();
})();
</script>
