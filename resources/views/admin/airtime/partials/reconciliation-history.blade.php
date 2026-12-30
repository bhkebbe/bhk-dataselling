@php
    $responseData = $transaction->provider_response;

    if (is_string($responseData)) {
        $decoded = json_decode($responseData, true);
        $responseData = is_array($decoded) ? $decoded : [];
    }

    if (!is_array($responseData)) {
        $responseData = [];
    }

    $statusChecks = $responseData['status_check_history'] ?? [];

    if (!is_array($statusChecks)) {
        $statusChecks = [];
    }

    $purchaseResponse = json_encode(
        $responseData,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
    );
@endphp

<div class="mt-4 rounded-xl border border-slate-200 bg-white p-4">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
        <div>
            <h4 class="font-bold text-slate-900">
                Reconciliation History
            </h4>
            <p class="text-xs text-slate-500 mt-1">
                Transaction: {{ $transaction->reference }}
            </p>
        </div>

        <span class="inline-flex rounded-full bg-indigo-50 text-indigo-700 px-3 py-1 text-xs font-semibold">
            {{ count($statusChecks) }} status check(s)
        </span>
    </div>

    @if(count($statusChecks))
        <div class="space-y-4">

            @foreach($statusChecks as $index => $check)
                @if(is_array($check))
                    <div class="relative border-l-2 border-indigo-200 pl-4 pb-3">

                        <div class="absolute -left-[7px] top-1 h-3 w-3 rounded-full bg-indigo-500"></div>

                        <div class="flex flex-col sm:flex-row sm:justify-between gap-2">
                            <div>
                                <p class="font-semibold text-slate-800 text-sm">
                                    Status Check #{{ $index + 1 }}
                                </p>

                                <p class="text-xs text-slate-500 mt-1">
                                    {{ $check['checked_at'] ?? 'Time not recorded' }}
                                </p>
                            </div>

                            <span class="inline-flex self-start rounded-full bg-amber-100 text-amber-800 px-2.5 py-1 text-xs font-semibold">
                                Provider classification:
                                {{ $check['adapter_classification'] ?? $check['adapter_classification_unverified'] ?? 'unknown' }}
                            </span>
                        </div>

                        <p class="text-xs text-slate-600 mt-2">
                            Provider:
                            <strong>{{ strtoupper($check['provider'] ?? 'N/A') }}</strong>
                        </p>

                        <p class="text-xs text-slate-600 mt-1 break-all">
                            Provider reference:
                            {{ $check['provider_reference'] ?? 'N/A' }}
                        </p>

                        @if(!empty($check['check_error']))
                            <div class="mt-3 rounded-lg bg-red-50 border border-red-200 p-3">
                                <p class="text-xs font-bold text-red-700">
                                    Status check error
                                </p>
                                <p class="text-xs text-red-600 mt-1">
                                    {{ $check['check_error'] }}
                                </p>
                            </div>
                        @endif

                        @if(isset($check['response']))
                            <details class="mt-3">
                                <summary class="cursor-pointer text-xs font-semibold text-indigo-600">
                                    View status-check response
                                </summary>

                                <pre class="mt-2 rounded-lg bg-slate-900 text-green-300 p-3 text-xs whitespace-pre-wrap break-all overflow-x-auto">{{ json_encode($check['response'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                            </details>
                        @endif

                    </div>
                @endif
            @endforeach

        </div>
    @else
        <div class="rounded-lg bg-slate-50 border border-slate-200 p-4">
            <p class="text-sm text-slate-600">
                No reconciliation status checks have been recorded for this transaction.
            </p>
        </div>
    @endif

    <details class="mt-5 border-t border-slate-200 pt-4">
        <summary class="cursor-pointer text-sm font-semibold text-indigo-600">
            View complete stored provider response
        </summary>

        <pre class="mt-3 rounded-lg bg-slate-900 text-green-300 p-3 text-xs whitespace-pre-wrap break-all overflow-x-auto">{{ $purchaseResponse }}</pre>
    </details>

</div>
