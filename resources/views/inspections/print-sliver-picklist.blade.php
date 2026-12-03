@php
    $isPdf = $isPdf ?? false;
    $items = $picklist?->items ?? collect();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>PICKLIST - SLIVER ALLOCATION - {{ $shipment->packing_list_no ?: $shipment->id }}</title>
    <style>
        @page { size: A4 portrait; margin: 8mm 10mm; }
        * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 8pt; color: #111827; margin: 0; padding: 0; background: {{ $isPdf ? '#fff' : '#e2e8f0' }}; line-height: 1.15; }
        .sheet { width: 100%; margin: 0; padding: 0; background: #fff; }
        @if(!($isPdf ?? false))
        @media screen { .sheet { width: 210mm; min-height: 297mm; margin: 16px auto; padding: 8mm 10mm; box-shadow: 0 4px 20px rgba(0,0,0,0.12); } }
        @endif
        .frame { border: 1.4px solid #111827; padding: 8px 10px; }
        .title { font-size: 11pt; font-weight: bold; margin-bottom: 6px; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        .meta td { padding: 2px 4px; font-size: 8pt; word-wrap: break-word; }
        .line { border-bottom: 1px solid #111827; font-weight: bold; }
        .tbl { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .tbl th, .tbl td { border: 1px solid #111827; padding: 2.5px 5px; font-size: 8pt; word-wrap: break-word; }
        .tbl th { background: #f3f4f6; text-align: center; font-weight: bold; }
        .tbl td { height: 15px; }
        @media print { .no-print { display: none !important; } body { background: #fff !important; } .sheet { margin: 0 !important; padding: 0 !important; width: 100% !important; min-height: 0 !important; box-shadow: none !important; } }
    </style>
</head>
<body>
@if(! $isPdf)
    <div class="no-print" style="background:#1e293b;color:#fff;padding:10px 18px;display:flex;justify-content:space-between;align-items:center;">
        <strong>PICKLIST - SLIVER ALLOCATION</strong>
        <div style="display:flex;gap:8px;">
            <a href="{{ route('field-app.sliver-picklist', $shipment->id) }}" style="background:#334155;color:#fff;padding:6px 12px;border-radius:6px;text-decoration:none;font-size:12px;font-weight:bold;">Edit</a>
            <button onclick="window.print()" style="background:#fff;color:#111;padding:6px 12px;border-radius:6px;border:none;font-size:12px;font-weight:bold;cursor:pointer;">Print</button>
            <a href="{{ route('shipments.sliver-picklist.pdf', $shipment->id) }}" style="background:#dc2626;color:#fff;padding:6px 12px;border-radius:6px;text-decoration:none;font-size:12px;font-weight:bold;">Download PDF</a>
        </div>
    </div>
@endif

<div class="sheet">
    <div class="frame">
        <div class="title">PICKLIST - SLIVER ALLOCATION</div>

        <table class="meta">
            <tr>
                <td style="width: 24%;">Customer Name</td><td style="width: 2%;">:</td>
                <td class="line" style="width: 74%;">{{ $picklist?->customer_name ?: $shipment->tujuan_pengiriman }}</td>
            </tr>
            <tr>
                <td>Date Loading</td><td>:</td>
                <td class="line">{{ $picklist?->date_loading?->locale('id')->isoFormat('DD MMMM YYYY') ?: $shipment->tanggal_staging?->format('d/m/Y') }}</td>
            </tr>
        </table>

        <table class="tbl">
            <thead>
                <tr>
                    <th rowspan="3" style="width: 25%;">SLIVER TYPE</th>
                    <th colspan="3">Dispatch</th>
                </tr>
                <tr>
                    <th colspan="2">Quantity</th>
                    <th rowspan="2" style="width: 47%;">Remark</th>
                </tr>
                <tr>
                    <th style="width: 12%;">Bags</th>
                    <th style="width: 16%;">Kgs</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="font-weight: bold;">{{ $picklist?->sliver_type ?: '-' }}</td>
                    <td style="text-align: right; font-weight: bold;">{{ $picklist?->total_bags ?? 0 }}</td>
                    <td style="text-align: right; font-weight: bold;">{{ $picklist ? number_format((float)$picklist->total_kgs, 3) : '0.000' }}</td>
                    <td>{{ $picklist?->remark ?? '' }}</td>
                </tr>
                @for($i = 0; $i < 9; $i++)
                    <tr><td></td><td></td><td></td><td></td></tr>
                @endfor
                <tr style="font-weight: bold; background: #f9fafb;">
                    <td>Total</td>
                    <td style="text-align: right;">{{ $picklist?->total_bags ?? 0 }}</td>
                    <td style="text-align: right;">{{ $picklist ? number_format((float)$picklist->total_kgs, 3) : '0.000' }}</td>
                    <td></td>
                </tr>
            </tbody>
        </table>

        <table style="width: 100%; border-collapse: collapse; text-align: center; font-size: 8.5pt; margin-top: 24px;">
            <tr>
                <td style="width: 33%;">Data Entry Check By,</td>
                <td style="width: 34%;">Loading Supervisi By,</td>
                <td style="width: 33%;">Loading Operator By,</td>
            </tr>
            <tr>
                <td style="padding-top: 48px;">
                    <div style="border-top: 1px solid #111827; width: 75%; margin: 0 auto; padding-top: 3px; font-weight: bold;">
                        {{ $picklist?->data_entry_check_by ?: '' }}
                    </div>
                </td>
                <td style="padding-top: 48px;">
                    <div style="border-top: 1px solid #111827; width: 75%; margin: 0 auto; padding-top: 3px; font-weight: bold;">
                        {{ $picklist?->loading_supervisi_by ?: '' }}
                    </div>
                </td>
                <td style="padding-top: 48px;">
                    <div style="border-top: 1px solid #111827; width: 75%; margin: 0 auto; padding-top: 3px; font-weight: bold;">
                        {{ $picklist?->loading_operator_by ?: '' }}
                    </div>
                </td>
            </tr>
        </table>
    </div>

    @if($items->isNotEmpty())
        <div style="page-break-before: always;"></div>
        <div class="frame">
            <div class="title">DETAIL PRODUCTION BAGS - SLIVER</div>
            <table class="tbl">
                <thead>
                    <tr>
                        <th style="width: 10%;">No</th>
                        <th style="width: 28%;">Production Date</th>
                        <th style="width: 34%;">Production Bags No</th>
                        <th style="width: 28%;">Weight (Kgs)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($items as $idx => $bag)
                        <tr>
                            <td style="text-align: center;">{{ $idx + 1 }}</td>
                            <td style="text-align: center;">{{ $bag->production_date?->format('d-M-y') ?? '-' }}</td>
                            <td style="text-align: center; font-weight: bold;">{{ $bag->bag_no }}</td>
                            <td style="text-align: right;">{{ number_format((float)$bag->weight_kgs, 2) }}</td>
                        </tr>
                    @endforeach
                    <tr style="font-weight: bold; background: #f9fafb;">
                        <td colspan="3" style="text-align: right;">Total</td>
                        <td style="text-align: right;">{{ number_format((float)$items->sum('weight_kgs'), 2) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    @endif
</div>
</body>
</html>
