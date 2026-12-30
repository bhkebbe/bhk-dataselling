<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiProvider;
use App\Models\ApiProviderService;
use App\Services\Providers\ProviderBalanceService;
use App\Services\Providers\ProviderAccountMonitor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ApiProviderController extends Controller
{
    /**
     * Display all registered providers.
     */
    public function index(): View
    {
        $providers = ApiProvider::query()
            ->with('services')
            ->withCount('services')
            ->orderBy('name')
            ->get();

        $serviceOptions = [
            'airtime' => 'Airtime',
            'data' => 'Data',
            'airtime_to_cash' => 'Airtime to Cash',
            'electricity' => 'Electricity',
            'cable' => 'Cable TV',
            'epin' => 'E-PIN',
        ];

        return view('admin.providers.index', compact(
            'providers',
            'serviceOptions'
        ));
    }

    /**
     * Register a new provider.
     *
     * Providers are disabled until explicitly configured and enabled.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],

            'code' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                'unique:api_providers,code',
            ],

            'description' => ['nullable', 'string', 'max:1000'],

            'api_base_url' => [
                'nullable',
                'url',
                'max:1000',
                'starts_with:https://',
            ],

            'auth_type' => [
                'required',
                Rule::in(['token', 'bearer', 'basic', 'custom', 'none']),
            ],

            'credentials' => ['nullable', 'array'],
            'credentials.*' => ['nullable', 'string', 'max:5000'],
            'credentials.epin_phone' => [
                'nullable',
                'string',
                'regex:/^\+?[0-9]{10,15}$/',
            ],

            'configuration' => ['nullable', 'array'],
        ]);

        ApiProvider::create([
            'name' => $validated['name'],
            'code' => strtolower($validated['code']),
            'description' => $validated['description'] ?? null,
            'api_base_url' => $validated['api_base_url'] ?? null,
            'auth_type' => $validated['auth_type'],
            'credentials' => $validated['credentials'] ?? [],
            'configuration' => $validated['configuration'] ?? [],
            'is_enabled' => false,
            'health_status' => 'unknown',
        ]);

        return back()->with(
            'success',
            'Provider registered successfully. Configure and verify it before enabling.'
        );
    }

    /**
     * Update provider information.
     *
     * Blank credential fields never overwrite existing credentials.
     */
    public function update(
        Request $request,
        ApiProvider $provider
    ): RedirectResponse {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],

            'code' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('api_providers', 'code')->ignore($provider->id),
            ],

            'description' => ['nullable', 'string', 'max:1000'],

            'api_base_url' => [
                'nullable',
                'url',
                'max:1000',
                'starts_with:https://',
            ],

            'auth_type' => [
                'required',
                Rule::in(['token', 'bearer', 'basic', 'custom', 'none']),
            ],

            'credentials' => ['nullable', 'array'],
            'credentials.*' => ['nullable', 'string', 'max:5000'],
            'credentials.epin_phone' => [
                'nullable',
                'string',
                'regex:/^\+?[0-9]{10,15}$/',
            ],

            'configuration' => ['nullable', 'array'],
        ]);

        $updates = [
            'name' => $validated['name'],
            'code' => strtolower($validated['code']),
            'description' => $validated['description'] ?? null,
            'api_base_url' => $validated['api_base_url'] ?? null,
            'auth_type' => $validated['auth_type'],
            'configuration' => $validated['configuration'] ?? [],
        ];

        $newCredentials = $validated['credentials'] ?? [];

        DB::transaction(function () use (
            $provider,
            $updates,
            $newCredentials
        ): void {
            ApiProvider::query()
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id']);

            $provider->refresh();

            $existingCredentials = $provider->credentials ?? [];

            foreach ($newCredentials as $key => $value) {
                if ($value !== null && trim($value) !== '') {
                    $existingCredentials[$key] = $value;
                }
            }

            $connectionChanged =
                $provider->api_base_url !== $updates['api_base_url']
                || $provider->auth_type !== $updates['auth_type']
                || ($provider->credentials ?? []) !== $existingCredentials
                || ($provider->configuration ?? []) !== $updates['configuration'];

            $updates['credentials'] = $existingCredentials;

            if ($connectionChanged) {
                $updates['health_status'] = 'unknown';
                $updates['last_health_check_at'] = null;
                $updates['consecutive_failures'] = 0;
                $updates['last_error'] = null;
            }

            $provider->update($updates);
        });

        return back()->with(
            'success',
            'Provider details updated successfully.'
        );
    }

    /**
     * Enable or disable a provider.
     */
    public function toggle(ApiProvider $provider): RedirectResponse
    {
        if (!$provider->is_enabled && !$provider->isConfigured()) {
            return back()->with(
                'error',
                'Configure the provider URL and credentials before enabling it.'
            );
        }

        DB::transaction(function () use ($provider): void {
            $providers = ApiProvider::query()
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id']);

            $provider->refresh();
            $willEnable = !$provider->is_enabled;

            $provider->update(['is_enabled' => $willEnable]);

            if (!$willEnable) {
                $provider->services()
                    ->where('is_primary', true)
                    ->update([
                        'is_primary' => false,
                        'primary_scope' => null,
                    ]);
            }
        });

        return back()->with(
            'success',
            $provider->is_enabled
                ? 'Provider enabled successfully.'
                : 'Provider disabled successfully.'
        );
    }

    /**
     * Delete a provider only when it has no service assignments.
     */

    /**
     * Check AccessVTU API connectivity using the approved read-only monitor.
     */
    public function checkAccessVtuConnection(
        ApiProvider $provider,
        ProviderAccountMonitor $monitor
    ): RedirectResponse {
        if (strtolower((string) $provider->code) !== 'accessvtu') {
            return back()->with('error', 'This action is only available for AccessVTU.');
        }

        $result = $monitor->check($provider);

        if (($result['health'] ?? null) === 'healthy') {
            return back()->with(
                'success',
                'AccessVTU connection successful. Data catalogue is reachable and valid.'
            );
        }

        return back()->with(
            'error',
            'AccessVTU connection check failed: '
            . ($result['message'] ?? 'Unable to verify provider connection.')
        );
    }

    /**
     * Refresh and persist the verified AccessVTU wallet balance.
     */
    public function refreshAccessVtuBalance(
        ApiProvider $provider,
        ProviderBalanceService $balanceService
    ): RedirectResponse {
        if (strtolower((string) $provider->code) !== 'accessvtu') {
            return back()->with('error', 'This action is only available for AccessVTU.');
        }

        $result = $balanceService->refreshAccessVtuBalance();

        if (($result['verified'] ?? false) !== true) {
            return back()->with(
                'error',
                'AccessVTU wallet balance could not be verified. '
                . 'The previous balance has not been treated as current.'
            );
        }

        $message = 'AccessVTU wallet balance verified: ₦'
            . number_format((float) $result['balance'], 2);

        if (($result['cashback_verified'] ?? false) === true) {
            $message .= ' | Cashback: ₦'
                . number_format((float) $result['cashback_balance'], 2);
        }

        return back()->with('success', $message);
    }

    public function destroy(ApiProvider $provider): RedirectResponse
    {
        if ($provider->services()->exists()) {
            return back()->with(
                'error',
                'This provider has service assignments. Disable it instead of deleting it.'
            );
        }

        $provider->delete();

        return back()->with(
            'success',
            'Provider deleted successfully.'
        );
    }

    /**
     * Create or update a service assignment.
     */
    public function saveService(
        Request $request,
        ApiProvider $provider
    ): RedirectResponse {
        $validated = $request->validate([
            'service_code' => [
                'required',
                Rule::in([
                    'airtime',
                    'data',
                    'airtime_to_cash',
                    'electricity',
                    'cable',
                    'epin',
                ]),
            ],

            'network_code' => [
                'nullable',
                'string',
                'max:50',
            ],

            'priority' => [
                'required',
                'integer',
                'min:1',
                'max:100000',
            ],

            'is_enabled' => [
                'nullable',
                'boolean',
            ],
        ]);

        $networkCode = trim(
            (string) ($validated['network_code'] ?? '')
        );

        DB::transaction(function () use (
            $provider,
            $validated,
            $networkCode
        ): void {
            ApiProvider::query()
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id']);

            $provider->refresh();

            $assignment = ApiProviderService::query()
                ->where('provider_id', $provider->id)
                ->where('service_code', $validated['service_code'])
                ->where('network_code', $networkCode)
                ->lockForUpdate()
                ->first();

            $isEnabled = (bool) ($validated['is_enabled'] ?? false);

            $values = [
                'priority' => $validated['priority'],
                'is_enabled' => $isEnabled,
            ];

            if (!$isEnabled) {
                $values['is_primary'] = false;
                $values['primary_scope'] = null;
            }

            if ($assignment) {
                $assignment->update($values);
            } else {
                ApiProviderService::create([
                    'provider_id' => $provider->id,
                    'service_code' => $validated['service_code'],
                    'network_code' => $networkCode,
                    ...$values,
                ]);
            }
        });

        return back()->with(
            'success',
            'Provider service assignment saved successfully.'
        );
    }

    /**
     * Toggle an individual service assignment.
     */
    public function toggleService(
        ApiProviderService $service
    ): RedirectResponse {
        DB::transaction(function () use ($service): void {
            ApiProvider::query()
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id']);

            $service->refresh();
            $willEnable = !$service->is_enabled;

            $service->update([
                'is_enabled' => $willEnable,
                ...(!$willEnable ? [
                    'is_primary' => false,
                    'primary_scope' => null,
                ] : []),
            ]);
        });

        return back()->with(
            'success',
            $service->is_enabled
                ? 'Provider service enabled successfully.'
                : 'Provider service disabled successfully.'
        );
    }

    /**
     * Set an eligible provider assignment as primary for its service/network scope.
     */
    public function setPrimary(ApiProviderService $service): RedirectResponse
    {
        $message = DB::transaction(function () use ($service): array {
            ApiProvider::query()
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id']);

            $service->refresh();
            $provider = $service->provider()->first();

            if (!$service->is_enabled || !$provider || !$provider->is_enabled) {
                return ['error', 'Enable the provider and its service assignment first.'];
            }

            if (!$provider->isConfigured()) {
                return ['error', 'Configure the provider before selecting it as primary.'];
            }

            if (
                $provider->health_status !== 'healthy'
                || !$provider->last_health_check_at
                || $provider->last_health_check_at->lt(now()->subMinutes(20))
                || (int) $provider->consecutive_failures !== 0
            ) {
                return ['error', 'A recent successful provider health check is required before selecting it as primary.'];
            }

            $networkCode = trim((string) $service->network_code);
            $scope = $service->service_code . ':' . $networkCode;

            ApiProviderService::query()
                ->where('service_code', $service->service_code)
                ->where('network_code', $networkCode)
                ->where('is_primary', true)
                ->where('id', '!=', $service->getKey())
                ->update([
                    'is_primary' => false,
                    'primary_scope' => null,
                ]);

            $service->update([
                'is_primary' => true,
                'primary_scope' => $scope,
            ]);

            return ['success', 'Primary provider updated successfully for this service and network.'];
        });

        return back()->with($message[0], $message[1]);
    }

    /**
     * Remove a service assignment.
     */
    public function destroyService(
        ApiProviderService $service
    ): RedirectResponse {
        DB::transaction(function () use ($service): void {
            ApiProvider::query()
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id']);

            $service->refresh();
            $service->delete();
        });

        return back()->with(
            'success',
            'Provider service assignment removed successfully.'
        );
    }
}
