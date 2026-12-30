<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AirtimePricing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AirtimePricingController extends Controller
{
    private const NETWORKS = [
        'MTN' => '1',
        'Airtel' => '2',
        'Glo' => '3',
        '9mobile' => '4',
    ];

    public function index(): View
    {
        $saved = AirtimePricing::query()->get()->keyBy('network_code');

        $networkRows = collect(self::NETWORKS)->map(
            function (string $networkCode, string $network) use ($saved): array {
                $pricing = $saved->get($networkCode);

                return [
                    'network' => $network,
                    'network_code' => $networkCode,
                    'discount_rate' => $pricing?->discount_rate ?? '0.00',
                    'status' => (bool) ($pricing?->status ?? true),
                ];
            }
        )->values();

        return view('admin.airtime.pricing', compact('networkRows'));
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = [
            'pricing' => ['required', 'array'],
        ];

        foreach (array_keys(self::NETWORKS) as $network) {
            $rules["pricing.{$network}.discount_rate"] = [
                'required', 'numeric', 'min:0', 'max:99.99',
            ];
            $rules["pricing.{$network}.status"] = [
                'nullable', 'boolean',
            ];
        }

        $validated = $request->validate($rules);

        DB::transaction(function () use ($validated): void {
            foreach (self::NETWORKS as $network => $networkCode) {
                $values = $validated['pricing'][$network];

                AirtimePricing::updateOrCreate(
                    ['network_code' => $networkCode],
                    [
                        'network' => $network,
                        'discount_rate' => $values['discount_rate'],
                        'status' => filter_var(
                            $values['status'] ?? false,
                            FILTER_VALIDATE_BOOLEAN
                        ),
                    ]
                );
            }
        }, 5);

        return redirect()
            ->route('admin.airtime.pricing.index')
            ->with('success', 'Airtime pricing for all four networks has been updated.');
    }
}
