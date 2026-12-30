<!DOCTYPE html>
<html lang="en">
<head>
    @include('components.brand-meta')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>Voucher Print - {{ $job->reference }}</title>
    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; font-family: Arial, Helvetica, sans-serif; color: #111827; }
        body { padding: 22px; background: #e5e7eb; }
        .toolbar { max-width: 1100px; margin: 0 auto 16px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
        .toolbar a { color: #1d4ed8; text-decoration: none; font-weight: 700; }
        .toolbar button { border: 0; border-radius: 8px; padding: 11px 18px; background: #1d4ed8; color: #fff; font-weight: 700; cursor: pointer; }
        .job-info { max-width: 1100px; margin: 0 auto 18px; padding: 12px 16px; border: 1px solid #d1d5db; border-radius: 9px; background: #fff; font-size: 12px; line-height: 1.7; }
        .sheet {
            width: 200mm; height: 287mm; margin: 0 auto 22px; padding: 0;
            background: #fff; display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            grid-template-rows: repeat(10, minmax(0, 1fr));
            gap: 1mm; break-after: page; page-break-after: always;
        }
        .sheet:last-child { break-after: auto; page-break-after: auto; }
        .voucher-card {
            min-width: 0; min-height: 0; overflow: hidden; padding: 2mm;
            border: .35mm dashed var(--accent-color, rgba(0,0,0,.62));
            display: flex; flex-direction: column; justify-content: space-between;
            print-color-adjust: exact; -webkit-print-color-adjust: exact;
        }
        .card-top { display: flex; justify-content: space-between; align-items: center; gap: 1mm; }
        .brand { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 7pt; font-weight: 800; }
        .network { flex: 0 0 auto; font-size: 7pt; font-weight: 900; text-transform: uppercase; }
        .plan { margin-top: 1.2mm; font-size: 11pt; line-height: 1.05; font-weight: 900; overflow-wrap: anywhere; }
        .pin-label, .serial-label { margin-top: 1.4mm; font-size: 5.5pt; font-weight: 800; letter-spacing: .5px; text-transform: uppercase; }
        .pin { margin-top: .4mm; font-family: 'Courier New', monospace; font-size: 10pt; line-height: 1.05; font-weight: 900; overflow-wrap: anywhere; }
        .serial { margin-top: .3mm; font-family: 'Courier New', monospace; font-size: 6.5pt; line-height: 1.05; overflow-wrap: anywhere; }
        .card-footer { margin-top: 1mm; padding-top: .8mm; border-top: .2mm solid var(--accent-color, rgba(0,0,0,.25)); display: flex; justify-content: space-between; flex-wrap: wrap; gap: 1mm; font-size: 5pt; line-height: 1.1; }
        .card-footer span { min-width: 0; overflow-wrap: anywhere; }
        .footer-message { flex-basis: 100%; font-size: 4.5pt; font-weight: 700; }
        @page { size: A4 portrait; margin: 5mm; }
        @media print {
            html, body { width: 200mm; margin: 0; padding: 0; background: #fff; }
            .toolbar, .job-info { display: none !important; }
            .sheet { margin: 0; width: 200mm; height: 287mm; }
        }
    </style>
</head>
<body>
    @php
        $templateSnapshot = data_get($job->metadata, 'template_snapshot', []);
        $templateSettings = data_get($templateSnapshot, 'layout_settings', []);
        $brandName = data_get($templateSettings, 'brand_name') ?: config('app.name', 'BHK DataSelling');
        $footerText = trim((string) data_get($templateSettings, 'footer_text', ''));
        $showSerial = (bool) data_get($templateSettings, 'show_serial', true);
        $showSellingPrice = (bool) data_get($templateSettings, 'show_selling_price', false);
        $whatsappNumber = trim((string) data_get($templateSettings, 'whatsapp_number', ''));
        $redemptionInstructions = trim((string) data_get($templateSettings, 'redemption_instructions', ''));
        $accentColor = (string) data_get($templateSettings, 'accent_color', '#ffffff');

        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $accentColor)) {
            $accentColor = '#ffffff';
        }

        $printedAt = optional($job->generated_at)->format('d M Y');
    @endphp

    <div class="toolbar">
        <a href="{{ route('admin.data-vouchers.inventory.index') }}">← Back to voucher inventory</a>
        <button type="button" onclick="window.print()">Print voucher cards</button>
    </div>

    <div class="job-info">
        <strong>Print reference:</strong> {{ $job->reference }}
        &nbsp; | &nbsp; <strong>Type:</strong> {{ ucfirst($job->print_type) }}
        &nbsp; | &nbsp; <strong>Cards:</strong> {{ $job->items->count() }}
        &nbsp; | &nbsp; <strong>A4 sheets:</strong> {{ (int) ceil($job->items->count() / 40) }}
        &nbsp; | &nbsp; <strong>Generated:</strong> {{ optional($job->generated_at)->format('d M Y, h:i A') }}
        <br><strong>Administrator:</strong> {{ $job->generator->name ?? 'Administrator' }}
        @if($job->print_type === 'reprint' && $job->reason)
            &nbsp; | &nbsp; <strong>Reprint reason:</strong> {{ $job->reason }}
        @endif
    </div>

    @foreach($job->items->chunk(40) as $pageItems)
        <main class="sheet">
            @foreach($pageItems as $item)
                @php
                    $voucher = $item->voucher;
                    $product = $voucher->product;
                    $batch = $voucher->batch;

                    $voucherTemplateSnapshots = data_get($job->metadata, 'voucher_template_snapshots');
                    $hasVoucherTemplateSnapshots = is_array($voucherTemplateSnapshots);

                    if ($hasVoucherTemplateSnapshots) {
                        if (
                            !array_key_exists((string) $voucher->id, $voucherTemplateSnapshots)
                            || !is_array($voucherTemplateSnapshots[(string) $voucher->id])
                            || !isset($voucherTemplateSnapshots[(string) $voucher->id]['layout_settings'])
                            || !is_array($voucherTemplateSnapshots[(string) $voucher->id]['layout_settings'])
                        ) {
                            throw new \RuntimeException(
                                "Missing or invalid template snapshot for voucher #{$voucher->id}."
                            );
                        }

                        $voucherTemplateSnapshot = $voucherTemplateSnapshots[(string) $voucher->id];
                    } else {
                        $voucherTemplateSnapshot = $templateSnapshot;
                    }

                    $voucherTemplateSettings = data_get($voucherTemplateSnapshot, 'layout_settings', []);

                    $brandName = data_get($voucherTemplateSettings, 'brand_name')
                        ?: config('app.name', 'BHK DataSelling');
                    $footerText = trim((string) data_get($voucherTemplateSettings, 'footer_text', ''));
                    $showSerial = (bool) data_get($voucherTemplateSettings, 'show_serial', true);
                    $showSellingPrice = (bool) data_get($voucherTemplateSettings, 'show_selling_price', false);
                    $whatsappNumber = trim((string) data_get($voucherTemplateSettings, 'whatsapp_number', ''));
                    $redemptionInstructions = trim((string) data_get($voucherTemplateSettings, 'redemption_instructions', ''));
                    $accentColor = (string) data_get($voucherTemplateSettings, 'accent_color', '#ffffff');

                    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $accentColor)) {
                        $accentColor = '#ffffff';
                    }

                    $voucherSellingPrices = data_get($job->metadata, 'voucher_selling_prices', []);
                    $voucherSellingPrice = is_array($voucherSellingPrices)
                        && array_key_exists((string) $voucher->id, $voucherSellingPrices)
                            ? $voucherSellingPrices[(string) $voucher->id]
                            : ($voucher->selling_price ?? $product->selling_price);

                    $isInternalVoucher = ($batch->source_format ?? '') === 'internal'
                        && $batch->supplier_id === null;
                    $network = strtolower(trim((string) ($product->network ?? '')));

                    if (str_contains($network, 'mtn')) {
                        $cardBackground = '#ffcc00';
                        $cardText = '#171717';
                    } elseif (str_contains($network, 'glo')) {
                        $cardBackground = '#00a651';
                        $cardText = '#071b0d';
                    } elseif (str_contains($network, 'airtel')) {
                        $cardBackground = '#ed1c24';
                        $cardText = '#ffffff';
                    } elseif (str_contains($network, '9mobile') || str_contains($network, '9 mobile') || str_contains($network, 'etisalat')) {
                        $cardBackground = '#111111';
                        $cardText = '#ffffff';
                    } else {
                        $cardBackground = '#334155';
                        $cardText = '#ffffff';
                    }
                @endphp

                <article class="voucher-card"
                         style="background: {{ $cardBackground }}; color: {{ $cardText }}; --accent-color: {{ $accentColor }};">
                    <div>
                        <div class="card-top">
                            <div class="brand">{{ $brandName }}</div>
                            <div class="network">{{ $product->network ?? 'DATA' }}</div>
                        </div>

                        <div class="plan">{{ $product->plan_name ?? 'Data Bundle' }}</div>

                        <div class="pin-label">{{ $isInternalVoucher ? "BHK DataSelling REDEMPTION PIN" : "Data PIN" }}</div>
                        <div class="pin">{{ $voucher->pin_encrypted }}</div>

                        @if($showSerial && $voucher->serial_encrypted)
                            <div class="serial-label">Serial number</div>
                            <div class="serial">{{ $voucher->serial_encrypted }}</div>
                        @endif

                        @if($isInternalVoucher && $showSellingPrice)
                            <div class="serial-label">Selling price</div>
                            <div class="serial">₦{{ number_format((float) $voucherSellingPrice, 2) }}</div>
                        @endif

                        @if($isInternalVoucher && $whatsappNumber !== '')
                            <div class="serial-label">WhatsApp: {{ $whatsappNumber }}</div>
                        @endif

                        @if($isInternalVoucher && $redemptionInstructions !== '')
                            <div class="serial-label">{{ $redemptionInstructions }}</div>
                        @endif
                    </div>

                    <div class="card-footer">
                        <span>{{ $printedAt }}</span>
                        <span>{{ $job->reference }}</span>

                        @if($footerText !== '')
                            <span class="footer-message">{{ $footerText }}</span>
                        @endif
                    </div>
                </article>
            @endforeach
        </main>
    @endforeach
</body>
</html>
