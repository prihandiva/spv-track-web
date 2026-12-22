@php
    $isPdf = $isPdf ?? false;
    $gatePass = $gatePass ?? $shipment->resolvedGatePass();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SURAT JALAN / GATE PASS - {{ $gatePass?->gate_pass_no ?: ('Shipment #'.$shipment->id) }}</title>
    <style>
        @include('gate-pass.partials.sheet-styles', ['standalone' => true, 'isPdf' => $isPdf])
    </style>
</head>
<body>

    @if(! $isPdf)
        <div class="toolbar no-print">
            <div>
                <strong>SURAT JALAN / GATE PASS</strong>
                <span style="margin-left:8px; font-family: monospace; background: rgba(16,185,129,0.2); color:#6ee7b7; padding: 2px 8px; border-radius: 6px;">
                    {{ $gatePass?->gate_pass_no ?: 'BELUM DI-APPROVE' }}
                </span>
            </div>
            <div style="display:flex; gap:8px;">
                <a href="{{ route('gate-pass.show', $shipment->id) }}" class="toolbar-btn" style="background:#334155; color:#fff;">Kembali</a>
                <button type="button" onclick="window.print()" class="toolbar-btn" style="background:#ffffff; color:#111827;">Print</button>
                <a href="{{ route('gate-pass.pdf', $shipment->id) }}" class="toolbar-btn" style="background:#dc2626; color:#ffffff;">PDF</a>
            </div>
        </div>
    @endif

    @include('gate-pass.partials.sheet-content', [
        'shipment' => $shipment,
        'gatePass' => $gatePass,
        'defaults' => $defaults ?? [],
        'allStamps' => $allStamps ?? [],
        'stampDataUri' => $stampDataUri ?? null,
    ])

</body>
</html>
