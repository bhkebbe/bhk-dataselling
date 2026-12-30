<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DataPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DataPlanController extends Controller
{
    /**
     * Display all data plans.
     */
    public function index(Request $request): View
    {
        $search = $request->input('search');
        $network = $request->input('network');
        $status = $request->input('status');
        $provider = $request->input('provider');

        $plans = DataPlan::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('plan_name', 'like', "%{$search}%")
                        ->orWhere('network', 'like', "%{$search}%")
                        ->orWhere('variation_id', 'like', "%{$search}%");
                });
            })
            ->when($network, function ($query, $network) {
                $query->where('network_code', $network);
            })
            ->when($status, function ($query, $status) {
                $query->where('status', $status);
            })
            ->when($provider, function ($query, $provider) {
                $query->where('provider', $provider);
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $networks = DataPlan::query()
            ->select('network_code', 'network')
            ->distinct()
            ->orderBy('network')
            ->get();

        $providers = DataPlan::query()
            ->select('provider')
            ->distinct()
            ->orderBy('provider')
            ->pluck('provider');

        $totalPlans = DataPlan::count();

        $activePlans = DataPlan::where('status', 'active')->count();

        $inactivePlans = DataPlan::where('status', 'inactive')->count();

        return view('admin.data-plans.index', compact(
            'plans',
            'networks',
            'search',
            'network',
            'status',
            'provider',
            'providers',
            'totalPlans',
            'activePlans',
            'inactivePlans'
        ));
    }

    /**
     * Show the create-data-plan form.
     */
    public function create(): View
    {
        return view('admin.data-plans.create');
    }

    /**
     * Store a new data plan.
     *
     * New plans support configured providers and are always created inactive.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'provider' => [
                'required',
                'string',
                Rule::in(['smeapi', 'vtpass', 'accessvtu']),
            ],

            'variation_id' => [
                'required',
                'string',
                'max:255',
                Rule::unique('data_plans', 'variation_id')
                    ->where(fn ($query) => $query->where(
                        'provider',
                        $request->input('provider')
                    )),
            ],

            'network' => [
                'required',
                'string',
                'max:255',
                Rule::in(['MTN', 'Airtel', 'Glo', '9mobile']),
            ],

            'network_code' => [
                'required',
                'string',
                'max:255',
            ],

            'plan_name' => [
                'required',
                'string',
                'max:255',
            ],

            'validity' => [
                'nullable',
                'string',
                'max:100',
            ],

            'provider_price' => [
                'required',
                'numeric',
                'gt:0',
            ],

            'selling_price' => [
                'required',
                'numeric',
                'gt:0',
            ],

            'commission_rate' => [
                'required',
                'numeric',
                'min:0',
                'max:100',
            ],

            'status' => [
                'required',
                Rule::in(['active', 'inactive']),
            ],

            'availability' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        // New plans remain inactive until provider purchase handling
        // and network/plan mappings have been verified.
        $sellingPrice = (float) $validated['selling_price'];
        $commissionRate = (float) $validated['commission_rate'];

        DataPlan::create([
            'provider' => $validated['provider'],
            'variation_id' => $validated['variation_id'],
            'network' => $validated['network'],
            'network_code' => $validated['network_code'],
            'plan_name' => $validated['plan_name'],
            'validity' => $validated['validity'] ?? null,
            'provider_price' => $validated['provider_price'],
            'selling_price' => $sellingPrice,
            'commission_rate' => $commissionRate,
            'commission_amount' => round(
                $sellingPrice * ($commissionRate / 100),
                2
            ),
            'status' => 'inactive',
            'availability' => $validated['availability'] ?? null,
        ]);

        return redirect()
            ->route('admin.data-plans.index')
            ->with(
                'success',
                'Data plan created successfully and kept inactive pending verification.'
            );
    }

    /**
     * Preview bulk selling prices without changing any plans.
     */
    public function bulkPricing(Request $request): View
    {
        $validated = $request->validate([
            'provider' => ['nullable', Rule::in(['smeapi', 'vtpass', 'accessvtu'])],
            'network' => ['nullable', Rule::in(['MTN', 'Airtel', 'Glo', '9mobile'])],
            'pricing_mode' => ['nullable', Rule::in(['percentage', 'fixed'])],
            'pricing_value' => ['nullable', 'numeric', 'gt:0', 'max:100000'],
        ]);

        $plans = collect();

        if (
            !empty($validated['provider']) &&
            !empty($validated['pricing_mode']) &&
            isset($validated['pricing_value'])
        ) {
            $query = DataPlan::query()
                ->where('provider', $validated['provider'])
                ->where('provider_price', '>', 0);

            if (!empty($validated['network'])) {
                $query->where('network', $validated['network']);
            }

            $plans = $query->orderBy('network')
                ->orderBy('provider_price')
                ->get()
                ->map(function (DataPlan $plan) use ($validated) {
                    $cost = (float) $plan->provider_price;
                    $value = (float) $validated['pricing_value'];

                    $sellingPrice = $validated['pricing_mode'] === 'percentage'
                        ? round($cost * (1 + ($value / 100)), 2)
                        : round($cost + $value, 2);

                    return [
                        'id' => $plan->id,
                        'network' => $plan->network,
                        'plan_name' => $plan->plan_name,
                        'provider_price' => $cost,
                        'current_selling_price' => (float) $plan->selling_price,
                        'new_selling_price' => $sellingPrice,
                        'expected_gross_profit' => round($sellingPrice - $cost, 2),
                        'status' => $plan->status,
                    ];
                });
        }

        $providers = DataPlan::query()
            ->select('provider')
            ->distinct()
            ->orderBy('provider')
            ->pluck('provider');

        $networks = DataPlan::query()
            ->select('network')
            ->distinct()
            ->orderBy('network')
            ->pluck('network');

        return view('admin.data-plans.bulk-pricing', compact(
            'plans',
            'providers',
            'networks',
            'validated'
        ));
    }

    /**
     * Apply confirmed bulk selling prices.
     *
     * Provider prices and plan statuses are never changed.
     */
    public function applyBulkPricing(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'provider' => ['required', Rule::in(['smeapi', 'vtpass', 'accessvtu'])],
            'network' => ['nullable', Rule::in(['MTN', 'Airtel', 'Glo', '9mobile'])],
            'pricing_mode' => ['required', Rule::in(['percentage', 'fixed'])],
            'pricing_value' => [
                'required',
                'numeric',
                'gt:0',
                'max:100000',
            ],
            'confirm' => ['accepted'],
        ]);

        $updated = 0;

        \Illuminate\Support\Facades\DB::transaction(function () use ($validated, &$updated) {
            $query = DataPlan::query()
                ->where('provider', $validated['provider'])
                ->where('provider_price', '>', 0)
                ->lockForUpdate();

            if (!empty($validated['network'])) {
                $query->where('network', $validated['network']);
            }

            $query->chunkById(100, function ($plans) use ($validated, &$updated) {
                foreach ($plans as $plan) {
                    $cost = (float) $plan->provider_price;
                    $value = (float) $validated['pricing_value'];

                    $sellingPrice = $validated['pricing_mode'] === 'percentage'
                        ? round($cost * (1 + ($value / 100)), 2)
                        : round($cost + $value, 2);

                    if ($sellingPrice <= 0 || $sellingPrice < $cost) {
                        continue;
                    }

                    $commissionRate = (float) $plan->commission_rate;

                    $plan->update([
                        'selling_price' => $sellingPrice,
                        'commission_amount' => round(
                            $sellingPrice * ($commissionRate / 100),
                            2
                        ),
                    ]);

                    $updated++;
                }
            });
        }, 3);

        return redirect()
            ->route('admin.data-plans.bulk-pricing')
            ->with('success', "{$updated} data plan selling prices updated successfully. Provider prices and plan statuses were preserved.");
    }

    /**
     * Safely activate or deactivate selected data plans.
     */
    public function bulkUpdateStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'plan_ids' => ['required', 'array', 'min:1', 'max:100'],
            'plan_ids.*' => [
                'required',
                'integer',
                'distinct',
                'exists:data_plans,id',
            ],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $ids = array_values(array_unique(array_map(
            'intval',
            $validated['plan_ids']
        )));

        $result = \Illuminate\Support\Facades\DB::transaction(
            function () use ($ids, $validated) {
                $plans = DataPlan::query()
                    ->whereIn('id', $ids)
                    ->lockForUpdate()
                    ->get();

                if ($plans->count() !== count($ids)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'plan_ids' => 'One or more selected plans no longer exist. Nothing was changed.',
                    ]);
                }

                $updated = 0;
                $rejected = [];

                foreach ($plans as $plan) {
                    if ($validated['status'] === 'inactive') {
                        if ($plan->status !== 'inactive') {
                            $plan->update(['status' => 'inactive']);
                            $updated++;
                        }

                        continue;
                    }

                    $problems = [];

                    if (!in_array($plan->provider, ['smeapi', 'vtpass', 'accessvtu'], true)) {
                        $problems[] = 'This provider is not supported for plan activation.';
                    }

                    if ((float) $plan->provider_price <= 0) {
                        $problems[] = 'Provider price must be greater than zero.';
                    }

                    if ((float) $plan->selling_price <= 0) {
                        $problems[] = 'Selling price must be greater than zero.';
                    }

                    if ((float) $plan->selling_price < (float) $plan->provider_price) {
                        $problems[] = 'Selling price cannot be lower than provider price.';
                    }

                    if ($plan->availability !== 'Available') {
                        $problems[] = 'Availability must be Available before activation.';
                    }

                    if ($problems !== []) {
                        $rejected[] = [
                            'plan' => $plan->plan_name,
                            'reasons' => $problems,
                        ];

                        continue;
                    }

                    if ($plan->status !== 'active') {
                        $plan->update(['status' => 'active']);
                        $updated++;
                    }
                }

                return [
                    'updated' => $updated,
                    'rejected' => $rejected,
                ];
            },
            3
        );

        $redirect = redirect()->route('admin.data-plans.index');

        if ($result['updated'] > 0) {
            $redirect->with(
                'success',
                "{$result['updated']} data plan(s) updated successfully."
            );
        } else {
            $redirect->with(
                'warning',
                'No selected plans were changed.'
            );
        }

        if ($result['rejected'] !== []) {
            $redirect->with('bulk_status_rejections', $result['rejected']);
        }

        return $redirect;
    }
    /**
     * Display a specific data plan.
     */
    public function show(DataPlan $dataPlan): View
    {
        return view('admin.data-plans.show', compact('dataPlan'));
    }

    /**
     * Show the edit-data-plan form.
     */
    public function edit(DataPlan $dataPlan): View
    {
        return view('admin.data-plans.edit', compact('dataPlan'));
    }

    /**
     * Update an existing data plan.
     *
     * Supports both full edit forms and partial quick-edit forms.
     */
    public function update(
        Request $request,
        DataPlan $dataPlan
    ): RedirectResponse {
        $validated = $request->validate([
            'provider' => [
                'sometimes',
                'required',
                'string',
                Rule::in(['smeapi', 'vtpass', 'accessvtu']),
            ],

            'variation_id' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('data_plans', 'variation_id')
                    ->where(fn ($query) => $query->where(
                        'provider',
                        $request->input('provider', $dataPlan->provider)
                    ))
                    ->ignore($dataPlan->id),
            ],

            'network' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::in(['MTN', 'Airtel', 'Glo', '9mobile']),
            ],

            'network_code' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            'plan_name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            'validity' => [
                'sometimes',
                'nullable',
                'string',
                'max:100',
            ],

            'provider_price' => [
                'sometimes',
                'required',
                'numeric',
                'gt:0',
            ],

            'selling_price' => [
                'sometimes',
                'required',
                'numeric',
                'gt:0',
            ],

            'commission_rate' => [
                'sometimes',
                'required',
                'numeric',
                'min:0',
                'max:100',
            ],

            'status' => [
                'sometimes',
                'required',
                Rule::in(['active', 'inactive']),
            ],

            'availability' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        // Merge submitted values with saved values so quick-edit requests
        // can be validated without requiring every field in the form.
        $currentValues = $dataPlan->only([
            'provider',
            'variation_id',
            'network',
            'network_code',
            'plan_name',
            'validity',
            'provider_price',
            'selling_price',
            'commission_rate',
            'status',
            'availability',
        ]);

        $newValues = array_merge($currentValues, $validated);

        $sellingPrice = (float) $newValues['selling_price'];
        $providerPrice = (float) $newValues['provider_price'];
        $commissionRate = (float) $newValues['commission_rate'];

        if ($newValues['status'] === 'active') {
            $problems = [];

            if (!in_array($newValues['provider'], ['smeapi', 'vtpass', 'accessvtu'], true)) {
                $problems[] = 'This provider is not supported for plan activation.';
            }

            if ($providerPrice <= 0) {
                $problems[] = 'Provider price must be greater than zero.';
            }

            if ($sellingPrice <= 0) {
                $problems[] = 'Selling price must be greater than zero.';
            }

            if ($sellingPrice < $providerPrice) {
                $problems[] = 'Selling price cannot be lower than provider price.';
            }

            if ($newValues['availability'] !== 'Available') {
                $problems[] = 'Availability must be Available before activation.';
            }

            if ($problems !== []) {
                return back()
                    ->withErrors(['status' => $problems])
                    ->withInput();
            }
        }

        $dataPlan->update([
            ...$validated,
            'selling_price' => $sellingPrice,
            'commission_rate' => $commissionRate,
            'commission_amount' => round(
                $sellingPrice * ($commissionRate / 100),
                2
            ),
        ]);

        return redirect()
            ->route('admin.data-plans.index')
            ->with(
                'success',
                "The {$dataPlan->plan_name} plan has been updated successfully."
            );
    }

    /**
     * Delete a data plan.
     */
    public function destroy(DataPlan $dataPlan): RedirectResponse
    {
        $planName = $dataPlan->plan_name;

        $dataPlan->delete();

        return redirect()
            ->route('admin.data-plans.index')
            ->with(
                'success',
                "The {$planName} plan has been deleted successfully."
            );
    }
}
