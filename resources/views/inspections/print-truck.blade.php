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
    <title>TRUCK CHECK LIST - {{ $shipment->packing_list_no ?: $shipment->id }}</title>
    <style>
        @page { size: A4 portrait; margin: 7mm 9mm; }
        * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 7.8pt; color: #111827; margin: 0; padding: 0; background: {{ $isPdf ? '#fff' : '#e2e8f0' }}; line-height: 1.15; }
        .sheet { width: 100%; margin: 0; padding: 0; background: #fff; }
        @if(!($isPdf ?? false))
        @media screen { .sheet { width: 210mm; min-height: 297mm; margin: 16px auto; padding: 7mm 9mm; box-shadow: 0 4px 20px rgba(0,0,0,0.12); } }
        @endif
        .hdr { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        .meta td { padding: 1.5px 3px; font-size: 7.8pt; word-wrap: break-word; }
        .line { border-bottom: 1px solid #374151; font-weight: bold; }
        .sec-box { border: 1px solid #111827; padding: 6px 8px; margin-bottom: 5px; }
        .sec-hdr { font-weight: bold; font-style: italic; text-decoration: underline; margin-bottom: 3px; font-size: 8pt; }
        .tbl-f { width: 100%; border-collapse: collapse; }
        .tbl-f td { padding: 1.5px 3px; font-size: 7.6pt; word-wrap: break-word; }
        .loading-box { width: 100%; border-collapse: collapse; font-size: 7.4pt; }
        .loading-box th, .loading-box td { border: 1px solid #111827; padding: 2px 5px; }
        @media print { .no-print { display: none !important; } body { background: #fff !important; } .sheet { margin: 0 !important; padding: 0 !important; width: 100% !important; min-height: 0 !important; box-shadow: none !important; } }
    </style>
</head>
<body>
@if(! $isPdf)
    <div class="no-print" style="background:#1e293b;color:#fff;padding:10px 18px;display:flex;justify-content:space-between;align-items:center;">
        <strong>TRUCK CHECK LIST</strong>
        <div style="display:flex;gap:8px;">
            <a href="{{ route('field-app.truck-checklist', $shipment->id) }}" style="background:#334155;color:#fff;padding:6px 12px;border-radius:6px;text-decoration:none;font-size:12px;font-weight:bold;">Edit</a>
            <button onclick="window.print()" style="background:#fff;color:#111;padding:6px 12px;border-radius:6px;border:none;font-size:12px;font-weight:bold;cursor:pointer;">Print</button>
            <a href="{{ route('shipments.truck-checklist.pdf', $shipment->id) }}" style="background:#dc2626;color:#fff;padding:6px 12px;border-radius:6px;text-decoration:none;font-size:12px;font-weight:bold;">PDF</a>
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
            <td style="width: 72%; text-align: center; font-size: 11.5pt; font-weight: bold;">TRUCK CHECK LIST</td>
        </tr>
    </table>

    <table class="meta">
        <tr>
            <td style="width: 14%;">No. Polisi</td><td style="width: 2%;">:</td><td class="line" style="width: 34%;">{{ $inspection?->no_polisi ?: $shipment->plat_nomor }}</td>
            <td style="width: 4%;"></td>
            <td style="width: 16%;">Tanggal Muat</td><td style="width: 2%;">:</td><td class="line" style="width: 28%;">{{ $inspection?->tanggal_muat?->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <td>Angkutan</td><td>:</td><td class="line">{{ $inspection?->angkutan ?: $shipment->agen_forwarding }}</td>
            <td></td>
            <td>Surat Jalan</td><td>:</td><td class="line">{{ $inspection?->surat_jalan ?: $shipment->packing_list_no }}</td>
        </tr>
        <tr>
            <td>Pelanggan</td><td>:</td><td class="line">{{ $inspection?->pelanggan ?: $shipment->tujuan_pengiriman }}</td>
            <td colspan="4"></td>
        </tr>
    </table>

    <div class="sec-box">
        <div class="sec-hdr">KONDISI SEBELUM MUAT :</div>
        <table class="tbl-f">
            <tr><td style="width:32%;">JENIS TRUCK</td><td style="width:2%;">:</td><td><strong>{{ $inspection?->jenis_truck ?: '-' }}</strong></td></tr>
            <tr><td>JENIS BAK</td><td>:</td><td><strong>{{ $inspection?->jenis_bak ?: '-' }}</strong></td></tr>
            <tr><td>KONDISI BAK</td><td>:</td><td><strong>{{ $inspection?->kondisi_bak ?: '-' }}</strong> {{ $inspection?->kondisi_bak_catatan ? "({$inspection->kondisi_bak_catatan})" : '' }}</td></tr>
            <tr><td>KEBERSIHAN BAK</td><td>:</td><td><strong>{{ $inspection?->kebersihan_bak ?: '-' }}</strong> {{ $inspection?->kebersihan_bak_catatan ? "({$inspection->kebersihan_bak_catatan})" : '' }}</td></tr>
            <tr><td>TINGKAT KEKERINGAN BAK</td><td>:</td><td><strong>{{ $inspection?->tingkat_kekeringan_bak ?: '-' }}</strong> {{ $inspection?->tingkat_kekeringan_bak_catatan ? "({$inspection->tingkat_kekeringan_bak_catatan})" : '' }}</td></tr>
            <tr><td>ALAS TERPAL</td><td>:</td><td><strong>{{ $inspection?->alas_terpal ?: '-' }}</strong></td></tr>
            <tr><td>KONDISI TERPAL</td><td>:</td><td><strong>{{ $inspection?->kondisi_terpal ?: '-' }}</strong> {{ $inspection?->kondisi_terpal_catatan ? "({$inspection->kondisi_terpal_catatan})" : '' }}</td></tr>
            <tr><td>TIMBANG KOSONG</td><td>:</td><td><strong>{{ $inspection?->timbang_kosong ?: '-' }}</strong></td></tr>
            <tr><td>LAIN - LAIN</td><td>:</td><td>{{ $inspection?->sebelum_muat_lain_lain ?: '-' }}</td></tr>
        </table>
    </div>

    <div class="sec-box">
        <div class="sec-hdr">KONDISI SESUDAH MUAT :</div>
        <table class="tbl-f">
            <tr><td style="width:32%;">QUALITY</td><td style="width:2%;">:</td><td><strong>{{ $inspection?->quality_denier ?? '-' }} X {{ $inspection?->quality_mm ?? '-' }} MM &nbsp;&nbsp; {{ $inspection?->quality_type ?? '-' }}</strong></td></tr>
            <tr><td>JUMLAH MUAT</td><td>:</td><td><strong>{{ $inspection?->jumlah_bales ?? '-' }} BALES</strong></td></tr>
            <tr><td>KESOBEKAN</td><td>:</td><td><strong>{{ $inspection?->kesobekan ?: 'TIDAK ADA' }}</strong> {{ ($inspection?->kesobekan === 'ADA' && $inspection?->kesobekan_jumlah_bale) ? "({$inspection->kesobekan_jumlah_bale} bale)" : '' }}</td></tr>
            <tr><td>KERAPIHAN TUTUP TERPAL</td><td>:</td><td><strong>{{ $inspection?->kerapihan_tutup_terpal ?: '-' }}</strong></td></tr>
            <tr><td>TIMBANG ISI</td><td>:</td><td><strong>{{ $inspection?->timbang_isi ?: '-' }}</strong></td></tr>
            <tr><td>CUACA SAAT MUAT</td><td>:</td><td><strong>{{ $inspection?->cuaca_saat_muat ?: '-' }}</strong></td></tr>
            <tr><td>LAIN - LAIN</td><td>:</td><td>{{ $inspection?->sesudah_muat_lain_lain ?: '-' }}</td></tr>
        </table>
    </div>

    <div style="font-size: 8.4pt; margin-top: 8px; margin-bottom: 6px;">KONDISI DI ATAS SUDAH DI PERIKSA OLEH :</div>
    <table style="width:100%; border-collapse:collapse; font-size:8.4pt;">
        <tr>
            <td style="width: 66%; vertical-align: top; padding-right: 14px;">
                <table style="width:100%; border-collapse:collapse;">
                    <tr><td style="width:36%; padding:6px 0;">SOPIR</td><td style="border-bottom:1px solid #111827; font-weight:bold;">{{ $inspection?->sopir_nama }}</td></tr>
                    <tr><td style="padding:6px 0;">SUPERVISOR</td><td style="border-bottom:1px solid #111827; font-weight:bold;">{{ $inspection?->supervisor_nama }}</td></tr>
                    <tr><td style="padding:6px 0;">LOADING CHECKER</td><td style="border-bottom:1px solid #111827; font-weight:bold;">{{ $inspection?->loading_checker_nama }}</td></tr>
                    <tr><td style="padding:6px 0;">FORKLIFT OPERATOR</td><td style="border-bottom:1px solid #111827; font-weight:bold;">{{ $inspection?->forklift_operator_nama }}</td></tr>
                </table>
            </td>
            <td style="width: 34%;">
                <table class="loading-box">
                    <tr><th colspan="2">LOADING</th></tr>
                    <tr><td style="width:36%;">Date</td><td>{{ $inspection?->loading_date?->format('d/m/Y') }}</td></tr>
                    <tr><th colspan="2">Time</th></tr>
                    <tr><td>Start</td><td>{{ $inspection?->loading_start_time }}</td></tr>
                    <tr><td>Finish</td><td>{{ $inspection?->loading_finish_time }}</td></tr>
                    <tr><td>Name</td><td>{{ $inspection?->loading_checker_nama }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div style="margin-top: 12px; font-size: 7.8pt;">
        <u>Please attach the Check List along with Pick List</u><br>
        Truck Check List ini dilampirkan dengan Pick List
    </div>
</div>
</body>
</html>
