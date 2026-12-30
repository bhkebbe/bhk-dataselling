<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AirtimeToCashProvider;
use App\Models\AirtimeToCashProviderNetwork;
use App\Models\AirtimeToCashSetting;
use App\Services\AirtimeToCash\AirtimeToCashBalanceMonitor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use JsonException;

class AirtimeToCashProviderController extends Controller
{
    public function index(): View
    {
        $providers = AirtimeToCashProvider::query()
            ->with([
                'networks',
                'balanceHistories' => fn ($query) => $query->limit(10),
            ])
            ->orderBy('priority')
            ->orderBy('name')
            ->get();

        $settings = AirtimeToCashSetting::query()
            ->orderByRaw("FIELD(network, 'MTN', 'Airtel', 'Glo', '9mobile')")
            ->get();

        $networks = ['MTN', 'Airtel', 'Glo', '9mobile'];

        return view(
            'admin.airtime-to-cash.providers',
            compact('providers', 'settings', 'networks')
        );
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => [
                'required', 'string', 'max:50', 'alpha_dash',
                'unique:airtime_to_cash_providers,code',
            ],
            'priority' => ['required', 'integer', 'min:1', 'max:100000'],
            'low_balance_threshold' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999.99'],
            'api_base_url' => ['nullable', 'url', 'max:1000'],
            'api_key' => ['nullable', 'string', 'max:5000'],
            'api_secret' => ['nullable', 'string', 'max:5000'],
            'webhook_secret' => ['nullable', 'string', 'max:5000'],
            'configuration_json' => ['nullable', 'string', 'max:20000'],
            'timeout_seconds' => ['nullable', 'integer', 'min:5', 'max:120'],
            'webhook_enabled' => ['nullable', 'boolean'],
        ]);

        AirtimeToCashProvider::create([
            'name' => $validated['name'],
            'code' => strtolower($validated['code']),
            'priority' => $validated['priority'],
            'low_balance_threshold' => $validated['low_balance_threshold'] ?? null,
            'api_base_url' => $validated['api_base_url'] ?? null,
            'api_key' => $validated['api_key'] ?? null,
            'api_secret' => $validated['api_secret'] ?? null,
            'webhook_secret' => $validated['webhook_secret'] ?? null,
            'configuration' => $this->decodeJsonObject(
                $validated['configuration_json'] ?? null,
                'configuration_json'
            ),
            'timeout_seconds' => $validated['timeout_seconds'] ?? 30,
            'verify_ssl' => true,
            'webhook_enabled' => $request->boolean('webhook_enabled'),
            'is_enabled' => false,
            'health_status' => 'unknown',
        ]);

        return back()->with(
            'success',
            'Airtime-to-Cash provider added successfully.'
        );
    }

    public function update(
        Request $request,
        AirtimeToCashProvider $provider
    ): RedirectResponse {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => [
                'required', 'string', 'max:50', 'alpha_dash',
                Rule::unique('airtime_to_cash_providers', 'code')
                    ->ignore($provider->id),
            ],
            'priority' => ['required', 'integer', 'min:1', 'max:100000'],
            'low_balance_threshold' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999.99'],
            'api_base_url' => ['nullable', 'url', 'max:1000'],
            'api_key' => ['nullable', 'string', 'max:5000'],
            'api_secret' => ['nullable', 'string', 'max:5000'],
            'webhook_secret' => ['nullable', 'string', 'max:5000'],
            'configuration_json' => ['nullable', 'string', 'max:20000'],
            'timeout_seconds' => ['sometimes', 'nullable', 'integer', 'min:5', 'max:120'],
            'webhook_enabled' => ['sometimes', 'nullable', 'boolean'],
        ]);

        $updates = [
            'name' => $validated['name'],
            'code' => strtolower($validated['code']),
            'priority' => $validated['priority'],
            'low_balance_threshold' => $validated['low_balance_threshold'] ?? null,
            'verify_ssl' => true,
        ];

        // Preserve the saved URL when an update request omits this field.
        // An explicitly submitted empty value still clears the URL.
        if (array_key_exists('api_base_url', $validated)) {
            $updates['api_base_url'] = $validated['api_base_url'] ?: null;
        }

        foreach (['api_key', 'api_secret', 'webhook_secret'] as $credential) {
            if (! blank($validated[$credential] ?? null)) {
                $updates[$credential] = $validated[$credential];
            }
        }

        if ($request->exists('configuration_json')) {
            $updates['configuration'] = $this->decodeJsonObject(
                $validated['configuration_json'] ?? null,
                'configuration_json'
            );
        }

        if (array_key_exists('timeout_seconds', $validated)) {
            $updates['timeout_seconds'] = $validated['timeout_seconds'] ?? 30;
        }

        if ($request->exists('webhook_enabled')) {
            $updates['webhook_enabled'] = $request->boolean('webhook_enabled');
        }

        $provider->update($updates);

        return back()->with('success', 'Provider updated successfully.');
    }

    public function checkBalance(
        AirtimeToCashProvider $provider,
        AirtimeToCashBalanceMonitor $monitor
    ): RedirectResponse {
        $result = $monitor->checkProvider($provider);
        $status = $result['status'] ?? 'unavailable';

        if (in_array($status, ['unavailable', 'unsupported'], true)) {
            $fallback = $status === 'unsupported'
                ? 'Balance monitoring is not configured or supported for this provider.'
                : 'The provider balance could not be checked.';

            return back()->with('error', $result['error'] ?? $fallback);
        }

        if (! in_array($status, ['healthy', 'low'], true)) {
            return back()->with(
                'error',
                'The provider returned an unrecognized balance-monitoring status.'
            );
        }

        $message = match ($status) {
            'healthy' => 'Provider balance checked successfully.',
            'low' => 'Provider balance is at or below its configured low-balance threshold.',
        };

        return back()->with('success', $message);
    }

    public function toggle(AirtimeToCashProvider $provider): RedirectResponse
    {
        // Disabling must always remain possible, even when configuration is incomplete.
        if ($provider->is_enabled) {
            $provider->update(['is_enabled' => false]);

            return back()->with('success', 'Provider disabled successfully.');
        }

        $this->validateProviderActivationReadiness($provider);

        $provider->update(['is_enabled' => true]);

        return back()->with(
            'success',
            'Provider enabled. It will only receive transactions after its health check confirms availability.'
        );
    }

    private function validateProviderActivationReadiness(
        AirtimeToCashProvider $provider
    ): void {
        $errors = [];

        if (strtolower(trim((string) $provider->code)) === 'accessvtu') {
            $errors[] = 'AccessVTU Airtime-to-Cash cannot be enabled until its official service and API contract are available.';
        }

        $baseUrl = trim((string) $provider->api_base_url);
        $parts = $baseUrl !== '' ? parse_url($baseUrl) : false;

        if (
            ! filter_var($baseUrl, FILTER_VALIDATE_URL)
            || ! is_array($parts)
            || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || blank($parts['host'] ?? null)
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])
        ) {
            $errors[] = 'A valid HTTPS API base URL without credentials, query parameters or fragments is required.';
        }

        $configuration = is_array($provider->configuration)
            ? $provider->configuration
            : [];

        $api = $configuration['api'] ?? [];

        if (! is_array($api) || ($api['enabled'] ?? false) !== true) {
            $errors[] = 'Generic REST API integration must be explicitly enabled in the provider configuration.';
            $api = [];
        }

        $auth = is_array($api['auth'] ?? null) ? $api['auth'] : [];
        $authType = strtolower(trim((string) ($auth['type'] ?? 'bearer')));

        if (! in_array($authType, ['bearer', 'token', 'api_key', 'basic', 'none'], true)) {
            $errors[] = 'The configured API authentication type is not supported.';
        } elseif ($authType !== 'none' && blank($provider->api_key)) {
            $errors[] = 'An API key or username is required for the selected authentication type.';
        } elseif ($authType === 'basic' && blank($provider->api_secret)) {
            $errors[] = 'An API secret or password is required for Basic authentication.';
        }

        if (in_array($authType, ['token', 'api_key'], true)) {
            $authHeader = $auth['header'] ?? ($authType === 'token' ? 'Authorization' : 'X-API-Key');

            if (! is_string($authHeader) || ! $this->isSafeActivationHeaderName($authHeader)) {
                $errors[] = 'The configured authentication header name is invalid or restricted.';
            }
        }

        if (isset($auth['prefix']) && (
            ! is_scalar($auth['prefix'])
            || preg_match('/[\\r\\n\\x00]/', (string) $auth['prefix'])
        )) {
            $errors[] = 'The configured authentication header prefix contains invalid characters.';
        }

        $endpoints = is_array($api['endpoints'] ?? null)
            ? $api['endpoints']
            : [];

        foreach (['details', 'submit', 'status'] as $endpointName) {
            $endpoint = $endpoints[$endpointName] ?? null;

            if (! is_array($endpoint) || blank($endpoint['path'] ?? null)) {
                $errors[] = "The {$endpointName} endpoint path is required.";
                continue;
            }

            if (! $this->isSafeActivationEndpointPath((string) $endpoint['path'])) {
                $errors[] = "The {$endpointName} endpoint path contains unsafe URL characters or path segments.";
            }

            $endpointHeaders = $endpoint['headers'] ?? [];

            if (! is_array($endpointHeaders)) {
                $errors[] = "The {$endpointName} endpoint headers must be configured as a key-value object.";
            } else {
                foreach ($endpointHeaders as $headerName => $headerValue) {
                    if (
                        ! is_string($headerName)
                        || ! $this->isSafeActivationHeaderName($headerName)
                        || ! is_scalar($headerValue)
                        || preg_match('/[\\r\\n\\x00]/', (string) $headerValue)
                    ) {
                        $errors[] = "The {$endpointName} endpoint contains an invalid or restricted HTTP header.";
                        break;
                    }
                }
            }

            $method = strtoupper(trim((string) ($endpoint['method'] ?? 'GET')));

            if (! in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                $errors[] = "The {$endpointName} endpoint has an unsupported HTTP method.";
            }

            $bodyFormat = strtolower(trim((string) ($endpoint['body_format'] ?? 'json')));

            if (! in_array($bodyFormat, ['json', 'form'], true)) {
                $errors[] = "The {$endpointName} endpoint body format must be json or form.";
            }

            if ($endpointName === 'details' && $method !== 'GET') {
                $errors[] = 'The details endpoint must use GET so provider health checks can safely verify receiving details.';
            }
        }

        $response = is_array($api['response'] ?? null)
            ? $api['response']
            : [];
        $detailsResponse = is_array($response['details'] ?? null)
            ? $response['details']
            : [];

        if (blank($detailsResponse['receiving_number_path'] ?? null)) {
            $errors[] = 'The receiving number response mapping is required.';
        }

        if (blank($response['submit_reference_path'] ?? null)) {
            $errors[] = 'The submission response provider-reference mapping is required.';
        }

        if (blank($response['status_path'] ?? null)) {
            $errors[] = 'The transaction status response mapping is required.';
        }

        $statusReferencePath = $response['status_reference_path'] ?? null;

        if (! is_string($statusReferencePath) || trim($statusReferencePath) === '') {
            $errors[] = 'The provider transaction-reference response mapping is required to verify final status.';
        }

        $statuses = is_array($api['statuses'] ?? null)
            ? $api['statuses']
            : [];

        $successful = $this->normalizeActivationStatuses($statuses['successful'] ?? []);
        $failed = $this->normalizeActivationStatuses($statuses['failed'] ?? []);

        if ($successful === []) {
            $errors[] = 'At least one official successful final status must be configured.';
        }

        if ($failed === []) {
            $errors[] = 'At least one official failed final status must be configured.';
        }

        if (array_intersect($successful, $failed) !== []) {
            $errors[] = 'A provider status cannot be mapped as both successful and failed.';
        }

        $enabledNetworks = $provider->networks()
            ->where('is_enabled', true)
            ->get();

        if ($enabledNetworks->isEmpty()) {
            $errors[] = 'At least one provider network must be configured and enabled.';
        } elseif (($api['enabled'] ?? false) === true) {
            foreach ($enabledNetworks as $network) {
                $networkConfiguration = is_array($network->configuration)
                    ? $network->configuration
                    : [];

                $requiredVariables = [];

                foreach (['details', 'submit'] as $endpointName) {
                    $endpoint = $api['endpoints'][$endpointName] ?? [];

                    if (is_array($endpoint)) {
                        $requiredVariables = array_merge(
                            $requiredVariables,
                            $this->networkVariablesRequiredByEndpoint(
                                $endpoint,
                                $endpointName
                            )
                        );
                    }
                }

                foreach (array_unique($requiredVariables) as $variable) {
                    $value = $variable === 'network'
                        ? $network->network
                        : ($networkConfiguration[$variable] ?? null);

                    if (! is_scalar($value) || trim((string) $value) === '') {
                        $errors[] = "The {$network->network} network is missing its required provider mapping: {$variable}.";
                    }
                }
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages([
                'provider_activation' => $errors,
            ]);
        }
    }

    private function networkVariablesRequiredByEndpoint(
        array $endpoint,
        string $endpointName
    ): array {
        $builtInVariables = $endpointName === 'details'
            ? ['network']
            : [
                'network',
                'phone_number',
                'phone',
                'amount',
                'airtime_amount',
                'reference',
                'customer_reference',
                'receiving_number',
                'receiving_phone',
                'receiving_name',
                'receiving_account',
            ];

        $variables = [];

        $collect = function (mixed $value) use (&$collect, &$variables, $builtInVariables): void {
            if (is_array($value)) {
                foreach ($value as $item) {
                    $collect($item);
                }

                return;
            }

            if (! is_string($value)) {
                return;
            }

            if (preg_match_all(
                '/\{\{\s*([a-zA-Z0-9_.-]+)\s*\}\}/',
                $value,
                $matches
            )) {
                foreach ($matches[1] as $variable) {
                    if (! in_array($variable, $builtInVariables, true)) {
                        $variables[] = $variable;
                    }
                }
            }
        };

        foreach (['path', 'headers', 'query', 'body'] as $field) {
            $collect($endpoint[$field] ?? null);
        }

        return array_values(array_unique($variables));
    }

    private function isSafeActivationEndpointPath(string $path): bool
    {
        $path = trim($path);

        if (
            $path === ''
            || str_starts_with($path, '//')
            || preg_match('/^[a-z][a-z0-9+.-]*:/i', $path)
            || preg_match('~[?#\\\\\x00-\x1F\x7F]~', $path)
        ) {
            return false;
        }

        foreach (explode('/', ltrim($path, '/')) as $segment) {
            $decoded = $segment;

            for ($i = 0; $i < 3; $i++) {
                $next = rawurldecode($decoded);

                if ($next === $decoded) {
                    break;
                }

                $decoded = $next;
            }

            if (
                $decoded === '.' || $decoded === '..'
                || str_contains($decoded, '/') || str_contains($decoded, '\\')
                || preg_match('~[\x00-\x1F\x7F?#]~', $decoded)
            ) {
                return false;
            }
        }

        return true;
    }

    private function isSafeActivationHeaderName(string $name): bool
    {
        $lower = strtolower($name);

        return preg_match("/^[!#$%&'*+.^_`|~0-9A-Za-z-]+$/D", $name) === 1
            && ! in_array($lower, [
                'host', 'content-length', 'transfer-encoding',
                'connection', 'proxy-authorization', 'proxy-connection',
            ], true)
            && ! str_starts_with($lower, 'proxy-');
    }

    private function normalizeActivationStatuses(mixed $statuses): array
    {
        if (is_string($statuses)) {
            $statuses = explode(',', $statuses);
        }

        if (! is_array($statuses)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map(
            fn ($status) => strtolower(trim((string) $status)),
            $statuses
        ))));
    }

    public function destroy(AirtimeToCashProvider $provider): RedirectResponse
    {
        if ($provider->transactions()->exists()) {
            return back()->with(
                'error',
                'This provider cannot be deleted because it has transaction history. Disable it instead.'
            );
        }

        if ($provider->balanceHistories()->exists()) {
            return back()->with(
                'error',
                'This provider cannot be deleted because it has balance history. Disable it instead to preserve financial records.'
            );
        }

        $provider->delete();

        return back()->with('success', 'Provider deleted successfully.');
    }

    public function saveNetwork(
        Request $request,
        AirtimeToCashProvider $provider
    ): RedirectResponse {
        $validated = $request->validate([
            'network' => [
                'required',
                Rule::in(['MTN', 'Airtel', 'Glo', '9mobile']),
            ],
            'provider_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'provider_fee' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'minimum_amount' => ['nullable', 'numeric', 'min:0'],
            'maximum_amount' => ['nullable', 'numeric', 'min:0'],
            'network_configuration_json' => ['nullable', 'string', 'max:10000'],
        ]);

        if (
            isset($validated['minimum_amount'], $validated['maximum_amount']) &&
            (float) $validated['maximum_amount'] < (float) $validated['minimum_amount']
        ) {
            return back()->with(
                'error',
                'Maximum amount cannot be lower than minimum amount.'
            );
        }

        $network = AirtimeToCashProviderNetwork::firstOrNew([
            'provider_id' => $provider->id,
            'network' => $validated['network'],
        ]);

        $network->is_enabled = true;
        $network->provider_rate = $validated['provider_rate'] ?? null;
        $network->provider_fee = $validated['provider_fee'] ?? 0;
        $network->minimum_amount = $validated['minimum_amount'] ?? null;
        $network->maximum_amount = $validated['maximum_amount'] ?? null;

        if ($request->exists('network_configuration_json')) {
            $network->configuration = $this->decodeJsonObject(
                $validated['network_configuration_json'] ?? null,
                'network_configuration_json'
            );
        }

        $network->save();

        return back()->with(
            'success',
            'Provider network configuration saved successfully.'
        );
    }

    public function toggleNetwork(
        AirtimeToCashProviderNetwork $network
    ): RedirectResponse {
        $network->update([
            'is_enabled' => ! $network->is_enabled,
        ]);

        return back()->with(
            'success',
            $network->is_enabled
                ? 'Provider network enabled.'
                : 'Provider network disabled.'
        );
    }

    public function saveCustomerRate(
        Request $request,
        string $network
    ): RedirectResponse {
        if (! in_array($network, ['MTN', 'Airtel', 'Glo', '9mobile'], true)) {
            abort(404);
        }

        $validated = $request->validate([
            'is_enabled' => ['nullable', 'boolean'],
            'customer_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'minimum_amount' => ['required', 'numeric', 'min:0'],
            'maximum_amount' => [
                'required', 'numeric', 'min:0', 'gte:minimum_amount',
            ],
        ]);

        AirtimeToCashSetting::updateOrCreate(
            ['network' => $network],
            [
                'is_enabled' => $request->boolean('is_enabled'),
                'customer_rate' => $validated['customer_rate'],
                'minimum_amount' => $validated['minimum_amount'],
                'maximum_amount' => $validated['maximum_amount'],
            ]
        );

        return back()->with(
            'success',
            $network . ' Airtime-to-Cash rate updated successfully.'
        );
    }

    private function decodeJsonObject(
        ?string $json,
        string $field
    ): ?array {
        if (blank($json)) {
            return null;
        }

        try {
            $decoded = json_decode($json, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw ValidationException::withMessages([
                $field => 'Please enter valid JSON configuration.',
            ]);
        }

        if (! is_object($decoded)) {
            throw ValidationException::withMessages([
                $field => 'Configuration must be a JSON object, for example {"key":"value"}.',
            ]);
        }

        return json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    }
}
