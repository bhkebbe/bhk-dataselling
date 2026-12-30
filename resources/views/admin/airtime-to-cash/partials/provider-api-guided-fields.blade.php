<div class="rounded-2xl border border-indigo-200 bg-indigo-50/40 p-5"
     data-atc-guided-config>
    <h5 class="font-bold text-slate-900">Guided Generic REST API Configuration</h5>
    <p class="mb-4 mt-1 text-xs text-slate-600">
        Configure a standard REST/JSON provider using these fields. Advanced headers, query parameters
        and request bodies remain available in the JSON editor.
    </p>

    <label class="mb-4 flex items-start gap-3 rounded-xl border border-slate-200 bg-white p-3">
        <input type="checkbox" data-atc-path="api.enabled"
               class="mt-1 rounded border-slate-300 text-indigo-600">
        <span>
            <strong class="block text-sm">Enable Generic REST adapter configuration</strong>
            <span class="text-xs text-slate-500">This does not activate the provider or make API requests.</span>
        </span>
    </label>

    <div class="space-y-4">
        <section class="rounded-xl border border-slate-200 bg-white p-4">
            <h6 class="mb-3 text-sm font-bold">1. Authentication</h6>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-semibold">Authentication type</label>
                    <select data-atc-path="api.auth.type" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm">
                        <option value="bearer">Bearer</option>
                        <option value="token">Token</option>
                        <option value="api_key">API Key Header</option>
                        <option value="basic">Basic Authentication</option>
                        <option value="none">None</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold">Authentication header</label>
                    <input data-atc-path="api.auth.header" placeholder="Authorization or X-API-Key"
                           class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-xs font-semibold">Token prefix (Token type only)</label>
                    <input data-atc-path="api.auth.prefix" placeholder="Token "
                           class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm">
                    <p class="mt-1 text-xs text-slate-500">API key and secret are entered in the provider credential fields.</p>
                </div>
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-4">
            <h6 class="mb-3 text-sm font-bold">2. API Endpoints</h6>
            <div class="space-y-3">
                <div class="rounded-lg bg-slate-50 p-3">
                    <strong class="text-xs">Network Details (GET)</strong>
                    <input type="hidden" data-atc-path="api.endpoints.details.method" value="GET">
                    <label class="mb-1 mt-2 block text-xs font-semibold">Endpoint path</label>
                    <input data-atc-path="api.endpoints.details.path" placeholder="/api/airtime-swap/details"
                           class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm">
                </div>

                <div class="rounded-lg bg-slate-50 p-3">
                    <strong class="text-xs">Submit Airtime Swap</strong>
                    <div class="mt-2 grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold">Endpoint path</label>
                            <input data-atc-path="api.endpoints.submit.path" placeholder="/api/airtime-swap"
                                   class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold">HTTP method</label>
                            <select data-atc-path="api.endpoints.submit.method" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm">
                                <option>POST</option><option>PUT</option><option>PATCH</option>
                                <option>GET</option><option>DELETE</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold">Body format</label>
                            <select data-atc-path="api.endpoints.submit.body_format" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm">
                                <option value="json">JSON</option><option value="form">Form URL Encoded</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="rounded-lg bg-slate-50 p-3">
                    <strong class="text-xs">Transaction Status</strong>
                    <div class="mt-2 grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold">Endpoint path</label>
                            <input data-atc-path="api.endpoints.status.path"
                                   placeholder="/api/transactions/&#123;&#123;reference&#125;&#125;"
                                   class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold">HTTP method</label>
                            <select data-atc-path="api.endpoints.status.method" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm">
                                <option>GET</option><option>POST</option><option>PUT</option>
                                <option>PATCH</option><option>DELETE</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold">Body format</label>
                            <select data-atc-path="api.endpoints.status.body_format" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm">
                                <option value="json">JSON</option><option value="form">Form URL Encoded</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="rounded-lg bg-slate-50 p-3">
                    <strong class="text-xs">Provider Balance (Optional GET)</strong>
                    <input type="hidden" data-atc-path="api.endpoints.balance.method" value="GET">
                    <label class="mb-1 mt-2 block text-xs font-semibold">Endpoint path</label>
                    <input data-atc-path="api.endpoints.balance.path" placeholder="/api/user/balance"
                           class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm">
                </div>
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-4">
            <h6 class="mb-2 text-sm font-bold">3. Response Field Mappings</h6>
            <p class="mb-3 text-xs text-slate-500">Use exact JSON paths from the provider's official response documentation.</p>
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="mb-1 block text-xs font-semibold">Receiving number path (required)</label><input data-atc-path="api.response.details.receiving_number_path" placeholder="data.receiving_number" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm"></div>
                <div><label class="mb-1 block text-xs font-semibold">Receiving name path</label><input data-atc-path="api.response.details.receiving_name_path" placeholder="data.account_name" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm"></div>
                <div><label class="mb-1 block text-xs font-semibold">Receiving account path</label><input data-atc-path="api.response.details.receiving_account_path" placeholder="data.account_number" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm"></div>
                <div><label class="mb-1 block text-xs font-semibold">Conversion rate path</label><input data-atc-path="api.response.details.conversion_rate_path" placeholder="data.rate" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm"></div>
                <div><label class="mb-1 block text-xs font-semibold">Minimum amount path</label><input data-atc-path="api.response.details.minimum_amount_path" placeholder="data.minimum" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm"></div>
                <div><label class="mb-1 block text-xs font-semibold">Maximum amount path</label><input data-atc-path="api.response.details.maximum_amount_path" placeholder="data.maximum" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm"></div>
                <div><label class="mb-1 block text-xs font-semibold">Instructions path</label><input data-atc-path="api.response.details.instructions_path" placeholder="data.instructions" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm"></div>
                <div><label class="mb-1 block text-xs font-semibold">Submission reference path</label><input data-atc-path="api.response.submit_reference_path" placeholder="data.reference" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm"></div>
                <div><label class="mb-1 block text-xs font-semibold">Submission status path</label><input data-atc-path="api.response.submit_status_path" placeholder="data.status" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm"></div>
                <div><label class="mb-1 block text-xs font-semibold">Final status path</label><input data-atc-path="api.response.status_path" placeholder="data.status" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm"></div>
                <div><label class="mb-1 block text-xs font-semibold">Final response transaction-reference path (required)</label><input data-atc-path="api.response.status_reference_path" placeholder="data.reference" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm"></div>
                <div><label class="mb-1 block text-xs font-semibold">Received amount path</label><input data-atc-path="api.response.received_amount_path" placeholder="data.received_amount" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm"></div>
                <div><label class="mb-1 block text-xs font-semibold">Balance path</label><input data-atc-path="api.response.balance.balance_path" placeholder="data.balance" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm"></div>
                <div><label class="mb-1 block text-xs font-semibold">Balance currency path</label><input data-atc-path="api.response.balance.currency_path" placeholder="data.currency" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm"></div>
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-4">
            <h6 class="mb-3 text-sm font-bold">4. Final Transaction Status Values</h6>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-semibold">Successful final statuses</label>
                    <input data-atc-path="api.statuses.successful" data-atc-list="true"
                           placeholder="successful, completed"
                           class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold">Failed final statuses</label>
                    <input data-atc-path="api.statuses.failed" data-atc-list="true"
                           placeholder="failed, rejected"
                           class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm">
                </div>
            </div>
            <p class="mt-2 text-xs text-amber-700">Only enter confirmed final statuses. Do not classify pending or processing as final.</p>
        </section>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-slate-500">Blank fields preserve existing advanced values. Use the JSON editor to remove a setting.</p>
            <button type="button" class="atc-apply-guided-config rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white">
                Apply Guided Settings to JSON
            </button>
        </div>
        <p class="atc-config-message hidden rounded-lg border p-3 text-xs" role="status"></p>
    </div>
</div>