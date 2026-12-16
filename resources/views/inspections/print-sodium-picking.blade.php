@php
    $isPdf = $isPdf ?? false;
    $bp = (isset($shipment) && $shipment) ? $shipment->branding : ($brandingProfile ?? \App\Services\BrandingService::active());
    $lenzingLogoBase64 = $bp->logo_base64;
    $bpMotherName = $bp->mother_company_name;
    $bpLogoPdfH = (int) ($bp->logo_max_height_pdf ?: 36);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Sodium Picking &amp; Loading Check List - {{ $shipment->packing_list_no ?: $shipment->id }}</title>
    <style>
        @page { size: A4 portrait; margin: 7mm 9mm; }
        * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 7.8pt; color: #111827; margin: 0; padding: 0; background: {{ $isPdf ? '#fff' : '#e2e8f0' }}; line-height: 1.15; }
        .sheet { width: 100%; margin: 0; padding: 0; background: #fff; }
        @if(!($isPdf ?? false))
        @media screen { .sheet { width: 210mm; min-height: 297mm; margin: 16px auto; padding: 7mm 9mm; box-shadow: 0 4px 20px rgba(0,0,0,0.12); } }
        @endif
        .hdr { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 6px; font-size: 7.8pt; }
        .meta td { padding: 1.5px 3px; word-wrap: break-word; }
        .line-val { border-bottom: 1px solid #374151; font-weight: bold; }
        .section-box { border: 1px solid #111827; padding: 6px 8px; margin-bottom: 5px; }
        .section-hdr { font-weight: bold; font-style: italic; text-decoration: underline; margin-bottom: 4px; font-size: 8pt; }
        .tbl-fields { width: 100%; border-collapse: collapse; }
        .tbl-fields td { padding: 2px 3px; font-size: 7.6pt; vertical-align: top; word-wrap: break-word; }
        .pkg-box { display: inline-block; width: 12px; height: 12px; border: 1px solid #111827; text-align: center; line-height: 10px; font-weight: bold; margin-right: 3px; }
        .loading-box { width: 100%; border-collapse: collapse; font-size: 7.4pt; }
        .loading-box th, .loading-box td { border: 1px solid #111827; padding: 2px 5px; }
        @media print { .no-print { display: none !important; } body { background: #fff !important; } .sheet { margin: 0 !important; padding: 0 !important; width: 100% !important; min-height: 0 !important; box-shadow: none !important; } }
    </style>
</head>
<body>
@if(! $isPdf)
    <div class="no-print" style="background:#1e293b;color:#fff;padding:10px 18px;display:flex;justify-content:space-between;align-items:center;">
        <strong>SODIUM PICKING &amp; LOADING CHECK LIST</strong>
        <div style="display:flex;gap:8px;">
            <a href="{{ route('field-app.sodium-picking-inspection', $shipment->id) }}" style="background:#334155;color:#fff;padding:6px 12px;border-radius:6px;text-decoration:none;font-size:12px;font-weight:bold;">Edit</a>
            <button onclick="window.print()" style="background:#fff;color:#111;padding:6px 12px;border-radius:6px;border:none;font-size:12px;font-weight:bold;cursor:pointer;">Print</button>
            <a href="{{ route('shipments.sodium-picking-inspection.pdf', $shipment->id) }}" style="background:#dc2626;color:#fff;padding:6px 12px;border-radius:6px;text-decoration:none;font-size:12px;font-weight:bold;">PDF</a>
        </div>
    </div>
@endif

<div class="sheet">
    <table class="hdr">
        <tr>
            <td style="width: 28%;">
                @if($lenzingLogoBase64)
                    <img src="{{ $lenzingLogoBase64 }}" style="max-height: {{ $bpLogoPdfH }}px; max-width: 135px; width: auto; height: auto; display: inline-block;" alt="{{ $bpMotherName }}">
                @else
                    <strong style="font-size:13pt; word-wrap:break-word;">{{ $bpMotherName }}</strong>
                @endif
            </td>
            <td style="width: 72%; text-align: center; font-size: 11.5pt; font-weight: bold;">
                SODIUM PICKING &amp; LOADING CHECK LIST
            </td>
        </tr>
    </table>

    <table class="meta">
        <tr>
            <td style="width: 14%;">No. Polisi</td><td style="width: 2%;">:</td><td class="line-val" style="width: 34%;">{{ $inspection?->no_polisi ?: $shipment->plat_nomor }}</td>
            <td style="width: 4%;"></td>
            <td style="width: 16%;">Tanggal Muat</td><td style="width: 2%;">:</td><td class="line-val" style="width: 28%;">{{ $inspection?->tanggal_muat?->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <td>Angkutan</td><td>:</td><td class="line-val">{{ $inspection?->angkutan ?: $shipment->agen_forwarding }}</td>
            <td></td>
            <td>Surat Jalan</td><td>:</td><td class="line-val">{{ $inspection?->surat_jalan ?: $shipment->packing_list_no }}</td>
        </tr>
        <tr>
            <td>Pelanggan</td><td>:</td><td class="line-val">{{ $inspection?->pelanggan ?: $shipment->tujuan_pengiriman }}</td>
            <td colspan="4"></td>
        </tr>
    </table>

    <div class="section-box">
        <div class="section-hdr">DIISI OLEH DATA ENTRY :</div>
        <table class="tbl-fields">
            <tr>
                <td style="width: 30%;">JENIS TRUCK</td><td style="width: 2%;">:</td>
                <td><strong>{{ $inspection?->jenis_truck ?: '-' }}</strong></td>
            </tr>
            <tr>
                <td>JUMLAH MUAT</td><td>:</td>
                <td><strong>{{ $inspection?->jumlah_bags ?? '-' }}</strong> Bags &nbsp;&nbsp;&nbsp; <strong>{{ $inspection?->jumlah_ton ?? '-' }}</strong> Ton</td>
            </tr>
            <tr>
                <td>GRADE</td><td>:</td>
                <td><strong>{{ $inspection?->grade ? $inspection->grade . ' GRADE' : '-' }}</strong></td>
            </tr>
            <tr>
                <td>PACKAGING / KARUNG</td><td>:</td>
                <td>
                    @foreach([25, 50, 1000, 2000] as $pkg)
                        <span style="margin-right: 10px;"><span class="pkg-box">{!! ((int) ($inspection?->packaging_kg ?? 0) === $pkg) ? '&#10003;' : '&nbsp;' !!}</span>Bag {{ $pkg }} kg</span>
                    @endforeach
                </td>
            </tr>
            <tr>
                <td>TANGGAL PRODUKSI</td><td>:</td>
                <td><strong>{{ $inspection?->tanggal_produksi?->format('d/m/Y') ?: '-' }}</strong></td>
            </tr>
        </table>
    </div>

    <div class="section-box">
        <div class="section-hdr">DIISI OLEH OPERATOR / CHECKER :</div>
        <table class="tbl-fields">
            <tr><td style="width: 30%;">KONDISI TRUCK</td><td style="width: 2%;">:</td><td><strong>{{ $inspection?->kondisi_truck ?: '-' }}</strong></td></tr>
            <tr><td>TIMBANG KOSONG</td><td>:</td><td><strong>{{ $inspection?->timbang_kosong ?: '-' }}</strong></td></tr>
            <tr><td>CUACA SAAT MUAT</td><td>:</td><td><strong>{{ $inspection?->cuaca_saat_muat ?: '-' }}</strong></td></tr>
            <tr><td>JUMLAH MUAT</td><td>:</td><td><strong>{{ $inspection?->operator_jumlah_bags ?? $inspection?->jumlah_bags ?? '-' }}</strong> Bags &nbsp;&nbsp;&nbsp; <strong>{{ $inspection?->operator_jumlah_ton ?? $inspection?->jumlah_ton ?? '-' }}</strong> Ton</td></tr>
            <tr><td>PACKAGING / KARUNG</td><td>:</td><td><strong>{{ $inspection?->operator_packaging_kg ?? $inspection?->packaging_kg ?? '-' }} KG</strong></td></tr>
            <tr><td>KERAPIHAN TUTUP TERPAL</td><td>:</td><td><strong>{{ $inspection?->kerapihan_tutup_terpal ?: '-' }}</strong></td></tr>
            <tr><td>TIMBANG ISI</td><td>:</td><td><strong>{{ $inspection?->timbang_isi ?: '-' }}</strong></td></tr>
            <tr><td>LAIN - LAIN</td><td>:</td><td>{{ $inspection?->lain_lain ?: '-' }}</td></tr>
        </table>
    </div>

    <div style="font-size: 8.5pt; margin-top: 8px; margin-bottom: 6px;">KONDISI DI ATAS SUDAH DI PERIKSA OLEH :</div>
    <table style="width:100%; border-collapse:collapse; font-size:8.5pt;">
        <tr>
            <td style="width: 66%; vertical-align: top; padding-right: 16px;">
                <table style="width:100%; border-collapse:collapse;">
                    <tr><td style="width:38%; padding:6px 0;">SOPIR</td><td style="border-bottom:1px solid #111827; font-weight:bold;">{{ $inspection?->sopir_nama }}</td></tr>
                    <tr><td style="padding:6px 0;">OPERATOR FORKLIFT</td><td style="border-bottom:1px solid #111827; font-weight:bold;">{{ $inspection?->operator_forklift_nama }}</td></tr>
                    <tr><td style="padding:6px 0;">FOREMAN</td><td style="border-bottom:1px solid #111827; font-weight:bold;">{{ $inspection?->foreman_nama ?: 'SPV SUPERVISOR' }}</td></tr>
                </table>
            </td>
            <td style="width: 34%;">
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

    <div style="margin-top: 12px; font-size: 7.8pt;">
        <u>Please attach the Check List along with Surat Jalan</u><br>
        Picking &amp; Check List ini di lampirkan dengan surat jalan
    </div>
</div>
</body>
</html>
