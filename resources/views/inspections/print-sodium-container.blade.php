@php
    $isPdf = $isPdf ?? false;
    $bp = (isset($shipment) && $shipment) ? $shipment->branding : ($brandingProfile ?? \App\Services\BrandingService::active());
    $lenzingLogoBase64 = $bp->logo_base64;
    $bpMotherName = $bp->mother_company_name;
    $bpLogoPdfH = (int) ($bp->logo_max_height_pdf ?: 36);
    $externalItems = [
        'ext_clean' => ['External container including under structure should be clean', 'Bagian luar kontainer termasuk bagian bawah harus dalam keadaan bersih'],
        'ext_doors_operational' => ['Left and right side doors should be a good operational', 'Sebelah kanan dan kiri pintu kontainer harus berfungsi baik'],
        'ext_doors_accessories' => ['Left and right doors accessories should be complited and workable', 'Seluruh perlengkapan kedua belah pintu kiri dan kanan harus lengkap dan berfungsi baik'],
        'ext_ventilator' => ['Left and right ventilator should be a good and completed', 'Ventilator sebelah kiri dan kanan harus dalam keadaan baik dan lengkap'],
        'ext_no_old_label' => ['External container should be free from any old cargo label', 'Bagian luar kontainer harus terbebas dari segala cargo label'],
        'ext_no_damage_corrosion' => ['Free from handling damages and corrosions which can be endanger of the Cargo', 'Terbebas dari segala kerusakan akibat benturan maupun karat berat yang dapat membahayakan kargo'],
    ];
    $internalItems = [
        'int_clean_no_odor' => ['Floor board and interior panels should be clean and free from odor and transferrable stained', 'Lantai dan bagian dalam kontainer harus bersih tidak bau dan terbebas dari kotor yang dapat menempel'],
        'int_no_damage_rust' => ['Floor board and interior panel should be free from any handling damages, rust which can be endanger of the cargo', 'Lantai dan bagian dalam kargo harus terbebas dari segala kerusakan akibat benturan, karat ringan dan berat yang dapat membahayakan kargo'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Container Check List (Sodium) - {{ $shipment->packing_list_no ?: $shipment->id }}</title>
    <style>
        @page { size: A4 portrait; margin: 7mm 9mm; }
        * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 7.6pt; color: #111827; margin: 0; padding: 0; background: {{ $isPdf ? '#fff' : '#e2e8f0' }}; line-height: 1.15; }
        .sheet { width: 100%; margin: 0; padding: 0; background: #fff; }
        @if(!($isPdf ?? false))
        @media screen { .sheet { width: 210mm; min-height: 297mm; margin: 16px auto; padding: 7mm 9mm; box-shadow: 0 4px 20px rgba(0,0,0,0.12); } }
        @endif
        .box-wrap { border: 1.2px solid #111827; padding: 7px 9px; }
        .hdr { width: 100%; border-collapse: collapse; margin-bottom: 5px; }
        .hdr td { vertical-align: middle; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 5px; font-size: 7.6pt; }
        .meta td { padding: 1.5px 3px; word-wrap: break-word; }
        .line-val { border-bottom: 1px solid #374151; font-weight: bold; }
        .sec-title { font-weight: bold; text-decoration: underline; margin: 5px 0 3px; font-size: 7.8pt; }
        .chk-row { width: 100%; border-collapse: collapse; margin-bottom: 2px; }
        .chk-box { width: 14px; height: 14px; border: 1px solid #111827; text-align: center; font-weight: bold; font-size: 8.5pt; vertical-align: middle; }
        .pkg-box { display: inline-block; width: 12px; height: 12px; border: 1px solid #111827; text-align: center; line-height: 10px; font-weight: bold; margin-right: 3px; }
        .sig-tbl { width: 100%; border-collapse: collapse; margin-top: 6px; font-size: 7.2pt; }
        .sig-tbl td { padding: 2px 2px; vertical-align: bottom; }
        .loading-box { width: 100%; border-collapse: collapse; font-size: 7.2pt; }
        .loading-box th, .loading-box td { border: 1px solid #111827; padding: 2px 5px; }
        @media print { .no-print { display: none !important; } body { background: #fff; } .sheet { margin: 0; padding: 0; width: 100%; } }
    </style>
</head>
<body>
@if(! $isPdf)
    <div class="no-print" style="background:#1e293b;color:#fff;padding:10px 18px;display:flex;justify-content:space-between;align-items:center;">
        <strong>CONTAINER CHECK LIST (SODIUM)</strong>
        <div style="display:flex;gap:8px;">
            <a href="{{ route('field-app.sodium-container-inspection', $shipment->id) }}" style="background:#334155;color:#fff;padding:6px 12px;border-radius:6px;text-decoration:none;font-size:12px;font-weight:bold;">Edit</a>
            <button onclick="window.print()" style="background:#fff;color:#111;padding:6px 12px;border-radius:6px;border:none;font-size:12px;font-weight:bold;cursor:pointer;">Print</button>
            <a href="{{ route('shipments.sodium-container-inspection.pdf', $shipment->id) }}" style="background:#dc2626;color:#fff;padding:6px 12px;border-radius:6px;text-decoration:none;font-size:12px;font-weight:bold;">PDF</a>
        </div>
    </div>
@endif

<div class="sheet">
    <div class="box-wrap">
        <table class="hdr">
            <tr>
                <td style="width: 30%;">
                    @if($lenzingLogoBase64)
                        <img src="{{ $lenzingLogoBase64 }}" style="max-height: {{ $bpLogoPdfH }}px; max-width: 135px; width: auto; height: auto; display: inline-block;" alt="{{ $bpMotherName }}">
                    @else
                        <strong style="font-size:13pt; word-wrap:break-word;">{{ $bpMotherName }}</strong>
                    @endif
                </td>
                <td style="width: 45%; text-align: center; font-size: 11.5pt; font-weight: bold; text-decoration: underline;">
                    CONTAINER CHECK LIST
                </td>
                <td style="width: 25%; text-align: right; font-size: 7pt;">
                    Certificate No.401178
                </td>
            </tr>
        </table>

        <table class="meta">
            <tr>
                <td style="width: 14%;">Truck ID.</td><td style="width: 2%;">:</td><td class="line-val" style="width: 32%;">{{ $inspection?->truck_id ?: $shipment->plat_nomor }}</td>
                <td style="width: 4%;"></td>
                <td style="width: 16%;">Loading Date</td><td style="width: 2%;">:</td><td class="line-val" style="width: 30%;">{{ $inspection?->loading_date?->format('d.m.y') }}</td>
            </tr>
            <tr>
                <td>Transporter</td><td>:</td><td class="line-val">{{ $inspection?->transporter ?: $shipment->agen_forwarding }}</td>
                <td></td>
                <td>Packing List</td><td>:</td><td class="line-val">{{ $inspection?->packing_list_no ?: $shipment->packing_list_no }}</td>
            </tr>
            <tr>
                <td>Customer</td><td>:</td><td class="line-val">{{ $inspection?->customer ?: $shipment->tujuan_pengiriman }}</td>
                <td></td>
                <td>Production Date</td><td>:</td><td class="line-val">{{ $inspection?->production_date?->format('d/m/Y') }}</td>
            </tr>
            <tr>
                <td>Container</td><td>:</td><td class="line-val">{{ $inspection?->container_no ?: $shipment->nomor_container_atau_plat }}</td>
                <td></td>
                <td>Quantity</td><td>:</td><td class="line-val">{{ $inspection?->quantity_bags ? $inspection->quantity_bags . ' Bags' : '' }}</td>
            </tr>
        </table>

        <div class="sec-title">EXTERNAL OF THE CONTAINER (Bagian luar kontainer) (Fill in by Transporter)</div>
        @foreach($externalItems as $field => [$en, $idText])
            <table class="chk-row">
                <tr>
                    <td class="chk-box">{!! ($inspection?->$field ?? true) ? '&#10003;' : 'x' !!}</td>
                    <td style="padding-left: 8px;">
                        <div>{{ $en }}</div>
                        <div style="font-style: italic; font-size: 7.8pt; color: #374151;">{{ $idText }}</div>
                    </td>
                </tr>
            </table>
        @endforeach

        <div class="sec-title">INTERNAL OF THE CONTAINER (Bagian dalam kontainer)</div>
        @foreach($internalItems as $field => [$en, $idText])
            <table class="chk-row">
                <tr>
                    <td class="chk-box">{!! ($inspection?->$field ?? true) ? '&#10003;' : 'x' !!}</td>
                    <td style="padding-left: 8px;">
                        <div>{{ $en }}</div>
                        <div style="font-style: italic; font-size: 7.8pt; color: #374151;">{{ $idText }}</div>
                    </td>
                </tr>
            </table>
        @endforeach

        <div class="sec-title">SODIUM LOADING CHECK LIST</div>
        <table class="chk-row">
            <tr>
                <td class="chk-box">{!! ($inspection?->taking_pictures ?? true) ? '&#10003;' : 'x' !!}</td>
                <td style="padding-left: 8px;">Taking some Pictures ( Mengambil beberapa photo )</td>
            </tr>
        </table>
        <table class="chk-row">
            <tr>
                <td class="chk-box">{!! ($inspection?->weighing_truck ?? true) ? '&#10003;' : 'x' !!}</td>
                <td style="padding-left: 8px;">Taking weighing the truck (empty &amp; full) (penimbangan kosong dan isi)</td>
            </tr>
        </table>
        <div style="margin-top: 6px; font-size: 8.3pt;">
            @foreach([25, 50, 1000, 2000] as $pkg)
                <span style="margin-right: 14px;">
                    <span class="pkg-box">{!! ((int) ($inspection?->packaging_kg ?? 0) === $pkg) ? '&#10003;' : '&nbsp;' !!}</span>Packaging {{ $pkg }} kgs
                </span>
            @endforeach
        </div>

        <table class="sig-tbl">
            <tr>
                <td style="width: 68%; padding-right: 12px;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="width: 38%;">TRANSPORTER / ANGKUTAN</td>
                            <td style="width: 36%; border-bottom: 1px solid #111827;">{{ $inspection?->transporter_checker }}</td>
                            <td style="width: 26%; text-align: right;">(NAME &amp; SIGN)</td>
                        </tr>
                        <tr>
                            <td>DRIVER / SOPIR</td>
                            <td style="border-bottom: 1px solid #111827;">{{ $inspection?->driver_name }}</td>
                            <td style="text-align: right;">(NAME &amp; SIGN)</td>
                        </tr>
                        <tr>
                            <td>SPV SUPERVISOR</td>
                            <td style="border-bottom: 1px solid #111827;">{{ $inspection?->supervisor_name }}</td>
                            <td style="text-align: right;">(NAME &amp; SIGN)</td>
                        </tr>
                        <tr>
                            <td>LOADING CHECKER/OPERATOR</td>
                            <td style="border-bottom: 1px solid #111827;">{{ $inspection?->loading_checker_name }}</td>
                            <td style="text-align: right;">(NAME &amp; SIGN)</td>
                        </tr>
                    </table>
                </td>
                <td style="width: 32%;">
                    <table class="loading-box">
                        <tr><th colspan="2">LOADING</th></tr>
                        <tr><td style="width:36%;">Date</td><td>{{ $inspection?->loading_date?->format('d/m/Y') }}</td></tr>
                        <tr><th colspan="2">Time</th></tr>
                        <tr><td>Start</td><td>{{ $inspection?->loading_start_time }}</td></tr>
                        <tr><td>Finish</td><td>{{ $inspection?->loading_finish_time }}</td></tr>
                        <tr><td>Name</td><td>{{ $inspection?->loading_checker_name }}</td></tr>
                    </table>
                </td>
            </tr>
        </table>

        <div style="margin-top: 8px; font-size: 7.8pt;">
            <u>Please keep the Check List along with Surat Jalan</u><br>
            Check List ini disimpan bersama dengan surat jalan
        </div>
    </div>
</div>
</body>
</html>
