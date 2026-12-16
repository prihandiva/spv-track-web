@php
    $bp = (isset($shipment) && $shipment) ? $shipment->branding : ($brandingProfile ?? \App\Services\BrandingService::active());
    $lenzingLogoBase64 = $bp->logo_base64;
    $bpCompanyName = $bp->company_name;
    $bpMotherName = $bp->mother_company_name;
    $bpStandards = $bp->display_standards_label;
    $bpTagline = $bp->company_tagline ?: '';
    $bpAddress = $bp->company_address ?: 'Desa Cicadas, Purwakarta 41101';
    $bpWebsite = $bp->company_website ?: '';
    $bpPhone = $bp->company_phone ?: '62-264-200636, 201414';
    $bpLogoPdfH = (int) ($bp->logo_max_height_pdf ?: 42);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Loading Evidence - {{ $shipment->packing_list_no ?: $shipment->nomor_container_atau_plat }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 5mm 7mm 5mm 7mm;
        }

        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        body, table, td, th, div, span, p, h1, h2, h3 {
            font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
        }

        body {
            font-size: 7.5pt;
            color: #1e293b;
            background-color: #ffffff;
            margin: 0;
            padding: 0;
            line-height: 1.18;
        }

        .page-break {
            page-break-after: always;
            break-after: page;
        }

        /* Header Style */
        .header-container {
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 3px;
            margin-bottom: 4px;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .header-table td {
            vertical-align: middle;
        }

        .brand-title {
            font-size: 13px;
            font-weight: 800;
            color: #1e3a8a;
            letter-spacing: 0.4px;
            margin: 0;
        }

        .brand-subtitle {
            font-size: 8px;
            font-weight: 600;
            color: #64748b;
            margin: 1px 0 0 0;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }

        .doc-badge {
            text-align: right;
        }

        .doc-title {
            font-size: 10.5px;
            font-weight: 700;
            color: #0f172a;
            margin: 0;
            text-transform: uppercase;
        }

        .doc-meta {
            font-size: 7.5px;
            color: #64748b;
            margin-top: 1px;
        }

        /* Section Headings */
        .section-title {
            font-size: 8.5pt;
            font-weight: 700;
            color: #1e3a8a;
            background-color: #f1f5f9;
            padding: 2.5px 5px;
            border-left: 3px solid #1e3a8a;
            margin: 4px 0 3px 0;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        /* Info Table */
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4px;
        }

        .info-table th,
        .info-table td {
            border: 1px solid #cbd5e1;
            padding: 2.5px 5px;
            font-size: 7.5pt;
            line-height: 1.15;
            word-wrap: break-word;
        }

        .info-table th {
            background-color: #f8fafc;
            color: #475569;
            font-weight: 600;
            text-align: left;
            width: 20%;
        }

        .info-table td {
            color: #0f172a;
            width: 30%;
        }

        /* Full A4 Scaling Classes untuk Halaman 1 (Ringkasan) & Lampiran Gate Pass */
        .p1-sec-title {
            font-size: 9.8pt;
            font-weight: 700;
            color: #1e3a8a;
            background-color: #f1f5f9;
            padding: 5px 8px;
            border-left: 4px solid #1e3a8a;
            margin: 10px 0 6px 0;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .p1-info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .p1-info-table th,
        .p1-info-table td {
            border: 1px solid #cbd5e1;
            padding: 6.5px 8px;
            font-size: 8.8pt;
            line-height: 1.35;
            word-wrap: break-word;
        }
        .p1-info-table th {
            background-color: #f8fafc;
            color: #475569;
            font-weight: 600;
            text-align: left;
            width: 20%;
        }
        .p1-info-table td {
            color: #0f172a;
            width: 30%;
        }

        .gp-heading { font-size: 14.5pt; font-weight: bold; letter-spacing: 0.4px; text-align: center; color: #111827; }
        .gp-serial-row { text-align: center; margin-top: 4px; }
        .gp-serial-prefix { font-size: 14.5pt; font-weight: bold; color: #15803d; margin-right: 16px; }
        .gp-serial-num { font-size: 13.5pt; font-weight: bold; letter-spacing: 1px; color: #111827; }
        .gp-info-grid { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .gp-info-grid td { vertical-align: top; }
        .gp-label { width: 102px; white-space: nowrap; font-size: 8.4pt; vertical-align: top; }
        .gp-line { border-bottom: 1px dashed #4b5563; padding: 1.5px 4px 2px 0; min-height: 16px; font-size: 8.4pt; font-weight: bold; word-wrap: break-word; line-height: 1.24; }
        .gp-factory { font-size: 7.4pt; line-height: 1.25; }
        .gp-checklist { width: 100%; border-collapse: collapse; margin: 4px 0 5px 0; }
        .gp-checklist td { padding: 1.5px 3px; font-size: 8pt; vertical-align: middle; }
        .gp-cb { display: inline-block; width: 13px; height: 13px; border: 1.2px solid #111827; text-align: center; line-height: 11px; font-size: 9pt; font-weight: bold; margin-right: 5px; vertical-align: middle; }
        .gp-items { width: 100%; border-collapse: collapse; margin-bottom: 3px; }
        .gp-items th, .gp-items td { border: 1px solid #111827; padding: 1.5px 5px; font-size: 8pt; word-wrap: break-word; line-height: 1.14; }
        .gp-items th { background-color: #f8fafc; font-weight: bold; text-align: center; font-size: 8.2pt; padding: 2.5px 5px; }
        .gp-items td { height: 16px; vertical-align: middle; }
        .gp-sig { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
        .gp-sig td { border: 1px solid #111827; width: 33.33%; height: 74px; vertical-align: top; padding: 2.5px 5px; font-size: 7.3pt; }
        .gp-sig-hdr { width: 100%; border-collapse: collapse; }
        .gp-sig-hdr td { border: none !important; height: auto !important; padding: 0 !important; font-size: 7.2pt; white-space: nowrap; }
        .gp-note-tbl { width: 100%; border-collapse: collapse; font-size: 6.6pt; line-height: 1.15; }
        .gp-note-tbl td { vertical-align: top; }

        .badge-status {
            display: inline-block;
            padding: 1px 4px;
            border-radius: 3px;
            font-size: 6.8pt;
            font-weight: 700;
            text-transform: uppercase;
        }

        .badge-submitted {
            background-color: #dcfce7;
            color: #15803d;
        }

        .badge-draft {
            background-color: #fef3c7;
            color: #b45309;
        }

        /* Lenzing Specific Styling */
        .lenzing-title {
            font-size: 16pt;
            font-weight: 900;
            color: #00994d;
            letter-spacing: -0.5px;
            line-height: 1;
            text-align: right;
        }

        .lenzing-sub {
            font-size: 7pt;
            color: #4b5563;
            text-align: right;
            margin-top: 1px;
        }

        .form-banner-title {
            text-align: center;
            font-size: 9.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 2px 0 3px 0;
            padding: 1.5px 0;
            border-top: 1.5px solid #000;
            border-bottom: 1.5px solid #000;
        }

        .loading-box {
            border: 1px solid #000;
            width: 145px;
            font-size: 6.8pt;
        }
        .loading-box th {
            background-color: #f3f4f6;
            border-bottom: 1px solid #000;
            padding: 1px 3px;
            text-align: center;
            font-weight: bold;
        }
        .loading-box td {
            padding: 0.8px 3px;
            border-bottom: 1px solid #e5e7eb;
        }
        .loading-box tr:last-child td { border-bottom: none; }

        .meta-box-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 3px;
            font-size: 7pt;
        }
        .meta-box-table td {
            padding: 1.5px 3px;
            border: 1px solid #000;
        }
        .meta-box-table .lbl {
            font-weight: bold;
            background-color: #f9fafb;
            width: 25%;
        }
        .meta-box-table .vl {
            font-family: monospace;
            font-weight: bold;
            width: 25%;
        }

        .warning-banner {
            border: 1.2px solid #000;
            text-align: center;
            padding: 2px;
            margin-bottom: 3px;
            font-size: 6.8pt;
            line-height: 1.2;
        }
        .warning-banner .hl {
            font-weight: 900;
            color: #dc2626;
        }

        .grid-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 7pt;
            margin-bottom: 3px;
        }
        .grid-table th {
            border: 1px solid #000;
            background-color: #f3f4f6;
            padding: 2px 3px;
            font-weight: bold;
            text-align: center;
        }
        .grid-table td {
            border: 1px solid #000;
            padding: 1.8px 3px;
            vertical-align: top;
            word-wrap: break-word;
        }

        .check-box {
            display: inline-block;
            width: 9px;
            height: 9px;
            border: 1.2px solid #000;
            color: #000000;
            margin-right: 2px;
            vertical-align: middle;
            line-height: 8px;
            text-align: center;
            font-size: 6.8pt;
            font-weight: bold;
        }

        .sign-line {
            border-bottom: 1px solid #000;
            display: inline-block;
            min-width: 80px;
            margin-left: 2px;
            font-weight: bold;
        }

        /* Evidence Photos Grid */
        .evidence-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px;
            margin-top: 4px;
        }

        .evidence-row {
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }

        .evidence-cell {
            width: 50%;
            vertical-align: top;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            background-color: #ffffff;
            padding: 4px;
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }

        .photo-card {
            width: 100%;
        }

        .photo-header {
            background-color: #1e3a8a;
            color: #ffffff;
            padding: 4px 7px;
            border-radius: 3px 3px 0 0;
            font-size: 8.8pt;
            font-weight: 700;
            line-height: 1.2;
        }

        .photo-wrapper {
            width: 100%;
            height: 215px;
            text-align: center;
            background-color: #0f172a;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .photo-img {
            max-width: 100%;
            max-height: 215px;
            object-fit: contain;
            display: block;
            margin: 0 auto;
        }

        .photo-footer {
            background-color: #f8fafc;
            border-top: 1px solid #e2e8f0;
            padding: 4px 7px;
            font-size: 7.8pt;
            color: #64748b;
            border-radius: 0 0 3px 3px;
        }

        .footer-note {
            margin-top: 4px;
            padding-top: 2px;
            border-top: 1px solid #e2e8f0;
            font-size: 6.8pt;
            color: #94a3b8;
            text-align: right;
            page-break-inside: avoid;
        }

        /* Screen only controls (hidden when printed) */
        .sheet {
            width: 100%;
            margin: 0;
            padding: 0;
            background: #ffffff;
        }

        @if(!($isPdf ?? false))
        @media screen {
            body {
                background-color: #e2e8f0;
                padding: 20px;
            }

            .sheet {
                background: white;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.12);
                margin: 0 auto 20px auto;
                width: 210mm;
                min-height: 297mm;
                padding: 5mm 7mm;
                border-radius: 0;
            }

            .action-bar {
                width: 210mm;
                margin: 0 auto 15px auto;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }

            .btn {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                padding: 8px 16px;
                font-size: 12px;
                font-weight: 700;
                border-radius: 8px;
                cursor: pointer;
                text-decoration: none;
                transition: all 0.2s;
                border: none;
            }

            .btn-primary {
                background-color: #dc2626;
                color: #ffffff;
            }

            .btn-secondary {
                background-color: #ffffff;
                color: #475569;
                border: 1px solid #cbd5e1;
            }
        }
        @endif

        @media print {
            body {
                background: #ffffff !important;
            }
            .action-bar {
                display: none !important;
            }
            .sheet {
                width: 100% !important;
                min-height: 0 !important;
                box-shadow: none !important;
                padding: 0 !important;
                margin: 0 !important;
            }
        }
    </style>
</head>
<body>

    @if(!($isPdf ?? false))
    <!-- Action Bar for Screen Browser Preview -->
    <div class="action-bar">
        <a href="{{ route('shipments.show', $shipment->id) }}" class="btn btn-secondary">
            &larr; Kembali ke Detail Shipment
        </a>
        <div style="display: flex; gap: 8px;">
            <button onclick="window.print()" class="btn btn-secondary">
                &#128438; Cetak Dokumen / Simpan PDF
            </button>
            <a href="{{ route('shipments.download-pdf', $shipment->id) }}" class="btn btn-primary">
                &#128196; PDF
            </a>
        </div>
    </div>
    @endif

    <!-- ========================================================================= -->
    <!-- HALAMAN 1 : TABEL DETAIL SHIPMENT LENGKAP -->
    <!-- ========================================================================= -->
    <div class="sheet">
        <!-- Header Halaman 1 -->
        <div class="header-container" style="padding-bottom: 6px; margin-bottom: 10px;">
            <table class="header-table">
                <tr>
                    <td style="width: 48%;">
                        <h1 class="brand-title" style="font-size: 15px; word-wrap: break-word; overflow-wrap: break-word;">{{ strtoupper($bpCompanyName) }}</h1>
                        <p class="brand-subtitle" style="font-size: 9px;">{{ $appName ?? 'SPV-Track' }} Logistics &amp; Warehouse Monitoring</p>
                    </td>
                    <td class="doc-badge" style="width: 34%; padding-right: 10px;">
                        <h2 class="doc-title" style="font-size: 12px;">Laporan Loading Evidence</h2>
                        <div class="doc-meta" style="font-size: 8.5px;">
                            No. Dokumen: <strong>{{ $shipment->packing_list_no ?: ('SPV-'.$shipment->id) }}</strong><br>
                            Waktu Cetak: {{ now('Asia/Jakarta')->format('d F Y, H:i') }} WIB
                        </div>
                    </td>
                    <td style="width: 18%; text-align: right; vertical-align: middle;">
                        @if($lenzingLogoBase64)
                            <img src="{{ $lenzingLogoBase64 }}" style="max-height: {{ $bpLogoPdfH }}px; max-width: 135px; width: auto; height: auto; display: inline-block;" alt="{{ $bpMotherName }}">
                        @endif
                    </td>
                </tr>
            </table>
        </div>

        <!-- Section 1: Informasi Shipment Lengkap -->
        <div class="p1-sec-title">1. Data Informasi Pengiriman (Shipment)</div>
        <table class="p1-info-table">
            <tr>
                <th>No. Packing List</th>
                <td><strong style="color: #1e3a8a; font-size: 10pt;">{{ $shipment->packing_list_no ?? '-' }}</strong></td>
                <th>No. Shipment Group</th>
                <td><strong>{{ $shipment->shipment_group ?? '-' }}</strong></td>
            </tr>
            <tr>
                <th>No. Shipment</th>
                <td><strong>{{ $shipment->shipment_no ?? '-' }}</strong></td>
                <th>Customer / Tujuan</th>
                <td>{{ $shipment->tujuan_pengiriman ?? '-' }}</td>
            </tr>
            <tr>
                <th>Agen Shipping / Forwarding</th>
                <td>{{ $shipment->agen_forwarding ?? '-' }}</td>
                <th>Tanggal & Shift Staging</th>
                <td>
                    {{ $shipment->tanggal_staging ? $shipment->tanggal_staging->format('d/m/Y') : '-' }}
                    &bull; {{ $shipment->waktu_label }}
                </td>
            </tr>
            <tr>
                <th>Lokasi Warehouse</th>
                <td>{{ $shipment->warehouse_label }}</td>
                <th>Jenis Produk & Pengiriman</th>
                <td>
                    <span style="text-transform: capitalize;">{{ $shipment->jenis_produk ?? '-' }}</span> &bull; 
                    <span style="text-transform: uppercase;">{{ $shipment->jenis_pengiriman ?? '-' }}</span>
                    @if($shipment->variant_display_label)
                        <div style="font-size: 7.5pt; color: #1e3a8a; font-weight: bold; margin-top: 2px;">
                            Varian: {{ $shipment->variant_display_label }}
                        </div>
                    @endif
                </td>
            </tr>
            <tr>
                <th>No. Container</th>
                <td><strong style="color: #0f172a;">{{ $shipment->nomor_container_atau_plat ?? '-' }}</strong></td>
                <th>No. Plat Truk</th>
                <td><strong>{{ $shipment->plat_nomor ?? '-' }}</strong></td>
            </tr>
            <tr>
                <th>Nama Sopir</th>
                <td>{{ $shipment->nama_sopir ?? '-' }}</td>
                <th>Nomor Seal</th>
                <td><strong style="color: #0f172a;">{{ $shipment->nomor_seal ?? '-' }}</strong></td>
            </tr>
            <tr>
                <th>Petugas Pelaksana</th>
                <td>
                    {{ $shipment->allKaryawans()->pluck('nama')->join(', ') ?: ($shipment->karyawan?->nama ?? '-') }}
                </td>
                <th>Kondisi Cuaca</th>
                <td style="text-transform: capitalize;">{{ $shipment->cuaca ?? '-' }}</td>
            </tr>
            <tr>
                <th>Status Dokumen</th>
                <td>
                    <span class="badge-status {{ $shipment->status === 'submitted' ? 'badge-submitted' : 'badge-draft' }}">
                        {{ strtoupper($shipment->status ?? 'DRAFT') }}
                    </span>
                    @if($shipment->submitted_at)
                        <span style="font-size: 7.5pt; color: #64748b;">({{ $shipment->submitted_at->format('d/m/Y H:i') }} WIB)</span>
                    @endif
                </td>
                <th>Waktu Awal Staging</th>
                <td>{{ $shipment->waktu_kedatangan_container ? $shipment->waktu_kedatangan_container->format('d/m/Y H:i') . ' WIB' : '-' }}</td>
            </tr>
            <tr>
                <th>Waktu Akhir Staging</th>
                <td colspan="3">{{ $shipment->waktu_keberangkatan_container ? $shipment->waktu_keberangkatan_container->format('d/m/Y H:i') . ' WIB' : '-' }}</td>
            </tr>
        </table>

        @php
            $pdfRequiredForms = $shipment->requiredInspectionForms();
            $pdfCommodity = strtolower((string) $shipment->jenis_produk);
            $hasFirstForm = in_array('container', $pdfRequiredForms)
                || in_array('truck_checklist', $pdfRequiredForms)
                || in_array('sodium_container', $pdfRequiredForms);
        @endphp

        <!-- Ringkasan Status Form Inspeksi Tambahan -->
        <div class="p1-sec-title">2. Ringkasan Status Inspeksi Fisik ({{ $bpStandards }})</div>
        <table class="p1-info-table" style="margin-bottom: 12px;">
            <tr>
                @if(in_array('truck_checklist', $pdfRequiredForms))
                    <th style="width: 25%;">Form Truck Check List</th>
                    <td style="width: 25%;">
                        @if($shipment->truckChecklist)
                            <span class="badge-status" style="background:#dcfce7; color:#15803d;">
                                {{ strtoupper($shipment->truckChecklist->kesimpulan_label) }}
                            </span>
                            <div style="font-size: 7.5pt; color: #64748b; margin-top: 2px;">
                                Checker: {{ $shipment->truckChecklist->loading_checker_nama ?: '-' }}
                            </div>
                        @else
                            <span class="badge-status" style="background:#fee2e2; color:#b91c1c;">BELUM DIISI</span>
                        @endif
                    </td>
                @elseif(in_array('sodium_container', $pdfRequiredForms))
                    <th style="width: 25%;">Container Check List (Sodium)</th>
                    <td style="width: 25%;">
                        @if($shipment->sodiumContainerInspection)
                            <span class="badge-status" style="background:#dcfce7; color:#15803d;">
                                {{ strtoupper($shipment->sodiumContainerInspection->kesimpulan_label) }}
                            </span>
                            <div style="font-size: 7.5pt; color: #64748b; margin-top: 2px;">
                                Checker: {{ $shipment->sodiumContainerInspection->loading_checker_name ?: '-' }}
                            </div>
                        @else
                            <span class="badge-status" style="background:#fee2e2; color:#b91c1c;">BELUM DIISI</span>
                        @endif
                    </td>
                @elseif(in_array('container', $pdfRequiredForms))
                    <th style="width: 25%;">Form Inspeksi Kontainer</th>
                    <td style="width: 25%;">
                        @if($shipment->containerInspection)
                            <span class="badge-status" style="background:#dcfce7; color:#15803d;">
                                {{ strtoupper($shipment->containerInspection->kesimpulan_label) }}
                            </span>
                            <div style="font-size: 7.5pt; color: #64748b; margin-top: 2px;">
                                Inspektor: {{ $shipment->containerInspection->nama_inspektor }}
                            </div>
                        @else
                            <span class="badge-status" style="background:#fee2e2; color:#b91c1c;">BELUM DIISI</span>
                        @endif
                    </td>
                @else
                    <th style="width: 25%;">Form Kontainer / Truk</th>
                    <td style="width: 25%;">
                        <span class="badge-status" style="background:#f1f5f9; color:#475569;">TIDAK WAJIB (NON-KONTAINER)</span>
                    </td>
                @endif

                @if(in_array('sodium_picking', $pdfRequiredForms))
                    <th style="width: 25%;">Sodium Picking &amp; Loading</th>
                    <td style="width: 25%;">
                        @if($shipment->sodiumPickingInspection)
                            <span class="badge-status" style="background:#dcfce7; color:#15803d;">
                                {{ strtoupper($shipment->sodiumPickingInspection->kesimpulan_label) }}
                            </span>
                            <div style="font-size: 7.5pt; color: #64748b; margin-top: 2px;">
                                Checker: {{ $shipment->sodiumPickingInspection->loading_checker_name ?: ($shipment->sodiumPickingInspection->foreman_nama ?: '-') }}
                            </div>
                        @else
                            <span class="badge-status" style="background:#fee2e2; color:#b91c1c;">BELUM DIISI</span>
                        @endif
                    </td>
                @elseif(in_array('yarn_picklist', $pdfRequiredForms))
                    <th style="width: 25%;">Picklist Yarn Allocation</th>
                    <td style="width: 25%;">
                        @if($shipment->yarnPicklist)
                            <span class="badge-status" style="background:#dcfce7; color:#15803d;">LENGKAP ({{ $shipment->yarnPicklist->items->count() }} BARIS)</span>
                            <div style="font-size: 7.5pt; color: #64748b; margin-top: 2px;">
                                Checker: {{ $shipment->yarnPicklist->data_entry_check_by ?: ($shipment->yarnPicklist->loading_supervisi_by ?: '-') }}
                            </div>
                        @else
                            <span class="badge-status" style="background:#fee2e2; color:#b91c1c;">BELUM DIISI</span>
                        @endif
                    </td>
                @elseif(in_array('sliver_picklist', $pdfRequiredForms))
                    <th style="width: 25%;">Picklist Sliver Allocation</th>
                    <td style="width: 25%;">
                        @if($shipment->sliverPicklist)
                            <span class="badge-status" style="background:#dcfce7; color:#15803d;">LENGKAP ({{ $shipment->sliverPicklist->items->count() }} BARIS)</span>
                            <div style="font-size: 7.5pt; color: #64748b; margin-top: 2px;">
                                Checker: {{ $shipment->sliverPicklist->data_entry_check_by ?: ($shipment->sliverPicklist->loading_supervisi_by ?: '-') }}
                            </div>
                        @else
                            <span class="badge-status" style="background:#fee2e2; color:#b91c1c;">BELUM DIISI</span>
                        @endif
                    </td>
                @else
                    <th style="width: 25%;">Form Inspeksi Bale (Loading)</th>
                    <td style="width: 25%;">
                        @if($shipment->baleInspection)
                            <span class="badge-status" style="background:#dcfce7; color:#15803d;">
                                {{ strtoupper($shipment->baleInspection->kesimpulan_label) }}
                            </span>
                            <div style="font-size: 7.5pt; color: #64748b; margin-top: 2px;">
                                Verifikator: {{ $shipment->baleInspection->second_eye_nama ?: '-' }}
                            </div>
                        @else
                            <span class="badge-status" style="background:#fee2e2; color:#b91c1c;">BELUM DIISI</span>
                        @endif
                    </td>
                @endif
            </tr>
            @if($shipment->gatePass)
            <tr>
                <th>Surat Jalan / Gate Pass</th>
                <td colspan="3">
                    <strong>{{ $shipment->gatePass->gate_pass_no }}</strong>
                    &bull;
                    @if($shipment->gatePass->isApproved())
                        <span class="badge-status" style="background:#dcfce7; color:#15803d;">TEROTORISASI QR</span>
                        <span style="font-size: 7.5pt; color: #475569;">
                            oleh {{ $shipment->gatePass->signer_name }} ({{ $shipment->gatePass->approved_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB)
                        </span>
                    @else
                        <span class="badge-status" style="background:#fef3c7; color:#b45309;">DRAFT</span>
                    @endif
                </td>
            </tr>
            @endif
        </table>

        <!-- Pengesahan Dokumen -->
        <table style="width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 8.6pt;">
            <tr>
                <td style="width: 33%; text-align: center; border: 1px solid #cbd5e1; padding: 8px;">
                    <div style="color: #64748b; margin-bottom: 42px;">Petugas Pelaksana Staging:</div>
                    <div style="font-weight: bold; border-top: 1px dotted #94a3b8; padding-top: 4px;">
                        {{ $shipment->allKaryawans()->pluck('nama')->first() ?: ($shipment->karyawan?->nama ?? '........................') }}
                    </div>
                </td>
                <td style="width: 33%; text-align: center; border: 1px solid #cbd5e1; padding: 8px;">
                    <div style="color: #64748b; margin-bottom: 42px;">Petugas Inspeksi / Checker:</div>
                    <div style="font-weight: bold; border-top: 1px dotted #94a3b8; padding-top: 4px;">
                        {{ $shipment->containerInspection?->nama_inspektor
                            ?: ($shipment->truckChecklist?->loading_checker_nama
                            ?: ($shipment->sodiumContainerInspection?->loading_checker_name
                            ?: ($shipment->sodiumPickingInspection?->loading_checker_name ?: '........................'))) }}
                    </div>
                </td>
                <td style="width: 33%; text-align: center; border: 1px solid #cbd5e1; padding: 8px;">
                    <div style="color: #64748b; margin-bottom: 42px;">Verifikator / Supervisor:</div>
                    <div style="font-weight: bold; border-top: 1px dotted #94a3b8; padding-top: 4px;">
                        {{ $shipment->baleInspection?->second_eye_nama
                            ?: ($shipment->truckChecklist?->supervisor_nama
                            ?: ($shipment->sodiumContainerInspection?->supervisor_name
                            ?: ($shipment->sodiumPickingInspection?->foreman_nama
                            ?: ($shipment->yarnPicklist?->loading_supervisi_by
                            ?: ($shipment->sliverPicklist?->loading_supervisi_by ?: '........................'))))) }}
                    </div>
                </td>
            </tr>
        </table>

        <div class="footer-note" style="margin-top: 10px; padding-top: 4px; font-size: 7pt;">
            Dokumen ini dihasilkan secara otomatis oleh Sistem {{ $appName ?? 'SPV-Track' }} {{ $bpCompanyName }} &bull; <strong>Halaman 1: Ringkasan & Detail Shipment</strong>
        </div>
    </div>

    @if(in_array('container', $pdfRequiredForms))
    <div class="page-break"></div>

    <!-- ========================================================================= -->
    <!-- HALAMAN 2 : FORM INSPEKSI KONDISI KONTAINER (LENZING STANDARD) -->
    <!-- ========================================================================= -->
    <div class="sheet">
        @php
            $cInsp = $shipment->containerInspection;
        @endphp
        <!-- Top Header Lenzing -->
        <table class="header-table" style="margin-bottom: 5px;">
            <tr>
                <td style="width: 50%;">
                    <table class="loading-box" style="width: 170px; font-size: 7.5pt;">
                        <tr><th colspan="2">LOADING</th></tr>
                        <tr>
                            <td style="width: 35px; font-weight: bold;">Date</td>
                            <td>: {{ $shipment->tanggal_staging ? $shipment->tanggal_staging->format('d/m/Y') : ($cInsp?->loading_date ? $cInsp->loading_date->format('d/m/Y') : now()->format('d/m/Y')) }}</td>
                        </tr>
                        <tr><td colspan="2" style="font-weight: bold; background: #fafafa; padding-left: 6px;">Time</td></tr>
                        <tr>
                            <td style="padding-left: 6px;">Start</td>
                            <td>: {{ $shipment->waktu_kedatangan_container ? $shipment->waktu_kedatangan_container->format('H:i') : ($cInsp?->loading_start_time ?: '-') }}</td>
                        </tr>
                        <tr>
                            <td style="padding-left: 6px;">Finish</td>
                            <td>: {{ $shipment->waktu_keberangkatan_container ? $shipment->waktu_keberangkatan_container->format('H:i') : ($cInsp?->loading_finish_time ?: '-') }}</td>
                        </tr>
                        <tr>
                            <td style="font-weight: bold;">Name</td>
                            <td>: {{ $cInsp?->nama_petugas_inspeksi ?: ($shipment->allKaryawans()->pluck('nama')->first() ?: ($shipment->karyawan?->nama ?? '-')) }}</td>
                        </tr>
                    </table>
                </td>
                <td style="width: 50%; vertical-align: top; text-align: right;">
                    @if($lenzingLogoBase64)
                        <img src="{{ $lenzingLogoBase64 }}" style="max-height: {{ $bpLogoPdfH }}px; max-width: 135px; width: auto; height: auto; display: inline-block;" alt="{{ $bpMotherName }}">
                    @else
                        <div class="lenzing-title" style="word-wrap: break-word; overflow-wrap: break-word;">{{ $bpMotherName }}</div>
                        @if($bpTagline)<div class="lenzing-sub">{{ $bpTagline }}</div>@endif
                    @endif
                </td>
            </tr>
        </table>

        <div class="form-banner-title" style="font-size: 10.5pt; padding: 3px 0; margin: 4px 0 6px 0;">FORM INSPEKSI KONDISI KONTAINER</div>

        <table class="meta-box-table" style="font-size: 7.8pt; margin-bottom: 6px;">
            <tr>
                <td class="lbl" style="padding: 3.5px 6px;">NOMOR KONTAINER</td>
                <td class="vl" style="padding: 3.5px 6px;">{{ $cInsp?->nomor_kontainer ?: ($shipment->nomor_container_atau_plat ?? '-') }}</td>
                <td class="lbl" style="padding: 3.5px 6px;">NAMA EMKL &amp; PELAYARAN</td>
                <td class="vl" style="font-family: inherit; padding: 3.5px 6px;">{{ $cInsp?->nama_emkl_pelayaran ?: ($shipment->agen_forwarding ?? '-') }}</td>
            </tr>
            <tr>
                <td class="lbl" style="padding: 3.5px 6px;">NOMOR SEAL</td>
                <td class="vl" style="padding: 3.5px 6px;">{{ $cInsp?->nomor_seal ?: ($shipment->nomor_seal ?? '-') }}</td>
                <td class="lbl" style="padding: 3.5px 6px;">NAMA PETUGAS INSPEKSI</td>
                <td class="vl" style="font-family: inherit; padding: 3.5px 6px;">{{ $cInsp?->nama_petugas_inspeksi ?: ($shipment->allKaryawans()->pluck('nama')->first() ?: ($shipment->karyawan?->nama ?? '-')) }}</td>
            </tr>
        </table>

        <div class="warning-banner" style="padding: 4px; font-size: 7.5pt; margin-bottom: 6px;">
            <span class="hl">PASTIKAN TIDAK:</span>
            <strong>BERLUBANG / RETAK, BERKARAT, BERMINYAK / KOTOR, BERBAU / WANGI, ADA BAGIAN YANG TAJAM / PAKU / LANTAI LAPUK</strong>
        </div>

        <!-- 6 Titik Inspeksi Container -->
        <table class="grid-table" style="font-size: 7.8pt; margin-bottom: 8px;">
            <thead>
                <tr>
                    <th style="width: 52%; padding: 4px 5px;">TITIK INSPEKSI</th>
                    <th style="width: 16%; padding: 4px 5px;">HASIL*<br><span style="font-size: 6.5pt; font-weight: normal;">*Centang salah satu</span></th>
                    <th style="width: 32%; padding: 4px 5px;">CATATAN PEMERIKSAAN / KETERANGAN KONDISI<br><span style="font-size: 6.5pt; font-weight: normal;">(Jika ditemukan gagal harus segera dilaporkan kepada supervisor)</span></th>
                </tr>
            </thead>
            <tbody>
                @php
                    $pts = [
                        [
                            'num' => '1.',
                            'name' => 'PINTU (BAGIAN LUAR & DALAM)',
                            'desc' => "<strong>Pintu luar:</strong> Pastikan tidak bolong / retak.<br><strong>Pintu dalam:</strong> Pastikan tidak bolong, karat, kotor / cat tidak luntur, berdebu, berminyak, bau menyengat. Lakukan tes usap pada pintu dalam & pastikan bersih.",
                            'status' => $cInsp?->pintu_status ?? true,
                            'note' => $cInsp?->pintu_catatan,
                        ],
                        [
                            'num' => '2.',
                            'name' => 'DINDING KANAN KONTAINER (LUAR & DALAM)',
                            'desc' => "<strong>Sisi kanan luar:</strong> Pastikan tidak bolong / retak.<br><strong>Sisi kanan dalam:</strong> Pastikan tidak bolong, karat, kotor, cat luntur, berdebu, ber-oli, bau menyengat. Lakukan tes usap pada dinding dalam & pastikan bersih.",
                            'status' => $cInsp?->dinding_kanan_status ?? true,
                            'note' => $cInsp?->dinding_kanan_catatan,
                        ],
                        [
                            'num' => '3.',
                            'name' => 'DINDING KIRI KONTAINER (LUAR & DALAM)',
                            'desc' => "<strong>Sisi kiri luar:</strong> Pastikan tidak bolong atau retak.<br><strong>Sisi kiri dalam:</strong> Pastikan tidak bolong, karat, kotor, cat luntur, berdebu, ber-oli, bau menyengat. Lakukan tes usap pada dinding dalam & pastikan bersih.",
                            'status' => $cInsp?->dinding_kiri_status ?? true,
                            'note' => $cInsp?->dinding_kiri_catatan,
                        ],
                        [
                            'num' => '4.',
                            'name' => 'DINDING BAGIAN DEPAN (LUAR & DALAM)',
                            'desc' => "<strong>Dinding depan luar:</strong> Pastikan tidak bolong / retak.<br><strong>Dinding depan dalam:</strong> Pastikan tidak bolong, karat, kotor, cat luntur, berdebu, berminyak, bau menyengat. Lakukan tes usap & pastikan bersih.",
                            'status' => $cInsp?->dinding_depan_status ?? true,
                            'note' => $cInsp?->dinding_depan_catatan,
                        ],
                        [
                            'num' => '5.',
                            'name' => 'ATAP KONTAINER',
                            'desc' => "Pastikan tidak bolong, retak, bocor, karat, kotor, berminyak / ber-oli, bau / wangi yang menyengat. Pastikan dalam keadaan bersih.",
                            'status' => $cInsp?->atap_status ?? true,
                            'note' => $cInsp?->atap_catatan,
                        ],
                        [
                            'num' => '6.',
                            'name' => 'LANTAI KONTAINER',
                            'desc' => "Pastikan lantai rata, bersih, kering, bebas kotoran/debu & oli. Pastikan tidak ada benda tajam (seperti paku) dan tidak lapuk.",
                            'status' => $cInsp?->lantai_status ?? true,
                            'note' => $cInsp?->lantai_catatan,
                        ],
                    ];
                @endphp

                @foreach($pts as $p)
                <tr>
                    <td style="padding: 5.5px 6px;">
                        <div style="font-weight: bold; color: #000; font-size: 8pt;">{{ $p['num'] }} {{ $p['name'] }}</div>
                        <div style="font-size: 7.6pt; color: #374151; margin-top: 2px; line-height: 1.32;">{!! $p['desc'] !!}</div>
                    </td>
                    <td style="text-align: center; vertical-align: middle; font-weight: bold; padding: 5.5px 6px;">
                        <div style="margin-bottom: 3px;"><span class="check-box">{!! $p['status'] ? '&#10003;' : '&nbsp;' !!}</span> Ya</div>
                        <div><span class="check-box">{!! !$p['status'] ? '&#10003;' : '&nbsp;' !!}</span> Tidak</div>
                    </td>
                    <td style="padding: 5.5px 6px; font-size: 7.6pt; line-height: 1.3; color: {{ $p['status'] ? '#15803d' : '#dc2626' }}; {{ !$p['status'] ? 'font-weight: bold;' : '' }}">
                        {{ $p['note'] ?: ($p['status'] ? 'Kondisi baik & bersih' : '-') }}
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Kesimpulan Halaman 2 -->
        @php $kes = $cInsp?->kesimpulan ?? 'layak'; @endphp
        <div style="border: 1px solid #000; padding: 6px 8px; font-size: 8pt; line-height: 1.35; margin-bottom: 8px;">
            <div>
                <strong>KESIMPULAN:</strong> Saya telah memastikan bahwa kontainer tersebut dalam keadaan:
                <strong style="{{ $kes === 'layak' ? 'background:#dcfce7; padding:1px 3px; border:1px solid #15803d;' : '' }}">{!! $kes === 'layak' ? '[&#10003;] ' : '' !!}LAYAK</strong> / 
                <strong style="{{ $kes === 'tidak_layak' ? 'background:#fee2e2; padding:1px 3px; border:1px solid #b91c1c;' : '' }}">{!! $kes === 'tidak_layak' ? '[&#10003;] ' : '' !!}TIDAK LAYAK</strong> / 
                <strong style="{{ $kes === 'layak_dengan_catatan' ? 'background:#fef3c7; padding:1px 3px; border:1px solid #b45309;' : '' }}">{!! $kes === 'layak_dengan_catatan' ? '[&#10003;] ' : '' !!}LAYAK DENGAN CATATAN</strong>
                untuk dilakukan proses loading/stuffing.
            </div>
            <div style="margin-top: 3px;">
                <strong>CATATAN:</strong> {{ $cInsp?->catatan ?: '-' }}
            </div>
        </div>

        <table style="width: 100%; border-collapse: collapse; font-size: 8.2pt;">
            <tr>
                <td style="width: 50%; border: 1px solid #000; padding: 6px 8px;">
                    <div style="font-size: 7.6pt; color: #4b5563; margin-bottom: 36px;">Tanda Tangan &amp; Nama Inspektor:</div>
                    <strong>( {{ $cInsp?->nama_inspektor ?: ($shipment->allKaryawans()->pluck('nama')->first() ?: ($shipment->karyawan?->nama ?? '........................')) }} )</strong>
                </td>
                <td style="width: 50%; border: 1px solid #000; padding: 6px 8px;">
                    <div style="font-size: 7.6pt; color: #4b5563; margin-bottom: 36px;">Tanggal Inspeksi:</div>
                    <strong>{{ $cInsp?->tanggal_inspeksi ? $cInsp->tanggal_inspeksi->format('d F Y') : now()->format('d F Y') }}</strong>
                </td>
            </tr>
        </table>

        <div class="footer-note" style="margin-top: 8px; padding-top: 4px; font-size: 6.8pt;">
            Dokumen ini dihasilkan secara otomatis oleh Sistem {{ $appName ?? 'SPV-Track' }} {{ $bpCompanyName }} &bull; <strong>Halaman 2: Inspeksi Kondisi Kontainer</strong>
        </div>
    </div>
    @elseif(in_array('truck_checklist', $pdfRequiredForms))
    <div class="page-break"></div>

    <!-- ========================================================================= -->
    <!-- HALAMAN 2 : TRUCK CHECK LIST (NON-KONTAINER) -->
    <!-- ========================================================================= -->
    <div class="sheet">
        @php $tcInsp = $shipment->truckChecklist; @endphp
        <div class="form-banner-title">TRUCK CHECK LIST (NON-KONTAINER)</div>
        <table class="info-table" style="margin-bottom: 10px;">
            <tr>
                <th>No. Polisi / Truk</th>
                <td><strong>{{ $tcInsp?->no_polisi ?: ($shipment->plat_nomor ?: '-') }}</strong></td>
                <th>Angkutan / Transporter</th>
                <td>{{ $tcInsp?->angkutan ?: ($shipment->agen_forwarding ?: '-') }}</td>
            </tr>
            <tr>
                <th>Pelanggan / Tujuan</th>
                <td>{{ $tcInsp?->pelanggan ?: ($shipment->tujuan_pengiriman ?: '-') }}</td>
                <th>Tanggal Muat &amp; Surat Jalan</th>
                <td>{{ $tcInsp?->tanggal_muat?->format('d/m/Y') ?: ($shipment->tanggal_staging?->format('d/m/Y') ?: '-') }} &bull; {{ $tcInsp?->surat_jalan ?: ($shipment->packing_list_no ?: '-') }}</td>
            </tr>
            <tr>
                <th>Jenis Truck &amp; Bak</th>
                <td>{{ $tcInsp?->jenis_truck ?: '-' }} / {{ $tcInsp?->jenis_bak ?: '-' }}</td>
                <th>Kesimpulan Akhir</th>
                <td><strong>{{ $tcInsp ? strtoupper($tcInsp->kesimpulan_label) : 'BELUM DIISI' }}</strong></td>
            </tr>
        </table>

        @if($tcInsp)
        <div class="section-title">A. Pemeriksaan Sebelum Muat</div>
        <table class="grid-table" style="margin-bottom: 10px;">
            <tr><th style="text-align: left; width: 35%;">Item Pemeriksaan</th><th style="width: 25%;">Hasil</th><th style="text-align: left;">Catatan</th></tr>
            <tr><td>1. Kondisi Bak</td><td><strong>{{ $tcInsp->kondisi_bak ?: '-' }}</strong></td><td>{{ $tcInsp->kondisi_bak_catatan ?: '-' }}</td></tr>
            <tr><td>2. Kebersihan Bak</td><td><strong>{{ $tcInsp->kebersihan_bak ?: '-' }}</strong></td><td>{{ $tcInsp->kebersihan_bak_catatan ?: '-' }}</td></tr>
            <tr><td>3. Tingkat Kekeringan Bak</td><td><strong>{{ $tcInsp->tingkat_kekeringan_bak ?: '-' }}</strong></td><td>{{ $tcInsp->tingkat_kekeringan_bak_catatan ?: '-' }}</td></tr>
            <tr><td>4. Alas Terpal &amp; Kondisi</td><td><strong>{{ $tcInsp->alas_terpal ?: '-' }} ({{ $tcInsp->kondisi_terpal ?: '-' }})</strong></td><td>{{ $tcInsp->kondisi_terpal_catatan ?: '-' }}</td></tr>
            <tr><td>5. Timbang Kosong / Lain-lain</td><td><strong>{{ $tcInsp->timbang_kosong ?: '-' }}</strong></td><td>{{ $tcInsp->sebelum_muat_lain_lain ?: '-' }}</td></tr>
        </table>

        <div class="section-title">B. Muatan &amp; Pemeriksaan Sesudah Muat</div>
        <table class="grid-table" style="margin-bottom: 10px;">
            <tr>
                <th style="text-align: left; width: 35%;">Quality &amp; Quantity</th>
                <td colspan="2">
                    Denier: <strong>{{ $tcInsp->quality_denier ?: '-' }}</strong> &bull;
                    Cut Length: <strong>{{ $tcInsp->quality_mm ?: '-' }} mm</strong> &bull;
                    Type: <strong>{{ $tcInsp->quality_type ?: '-' }}</strong> &bull;
                    Jumlah: <strong>{{ $tcInsp->jumlah_bales ?? '-' }} Bales</strong>
                </td>
            </tr>
            <tr><td>1. Kesobekan / Kerusakan Bale</td><td><strong>{{ $tcInsp->kesobekan ?: '-' }}</strong></td><td>Jumlah Bale: {{ $tcInsp->kesobekan_jumlah_bale ?? 0 }}</td></tr>
            <tr><td>2. Kerapihan Tutup Terpal</td><td><strong>{{ $tcInsp->kerapihan_tutup_terpal ?: '-' }}</strong></td><td>{{ $tcInsp->kerapihan_tutup_terpal_catatan ?: '-' }}</td></tr>
            <tr><td>3. Timbang Isi &amp; Cuaca</td><td><strong>{{ $tcInsp->timbang_isi ?: '-' }}</strong> ({{ $tcInsp->cuaca_saat_muat ?: '-' }})</td><td>{{ $tcInsp->sesudah_muat_lain_lain ?: '-' }}</td></tr>
        </table>

        <table class="info-table">
            <tr>
                <th>Sopir</th><td>{{ $tcInsp->sopir_nama ?: '-' }}</td>
                <th>Supervisor</th><td>{{ $tcInsp->supervisor_nama ?: '-' }}</td>
            </tr>
            <tr>
                <th>Loading Checker</th><td>{{ $tcInsp->loading_checker_nama ?: '-' }}</td>
                <th>Forklift Operator &amp; Jam</th><td>{{ $tcInsp->forklift_operator_nama ?: '-' }} ({{ $tcInsp->loading_start_time ?: '-' }} - {{ $tcInsp->loading_finish_time ?: '-' }})</td>
            </tr>
        </table>
        @else
            <div style="padding: 16px; border: 1px dashed #94a3b8; text-align: center; color: #64748b;">Formulir Truck Check List belum diisi oleh operator.</div>
        @endif

        <div class="footer-note">
            Dokumen ini dihasilkan secara otomatis oleh Sistem {{ $appName ?? 'SPV-Track' }} {{ $bpCompanyName }} &bull; <strong>Halaman 2: Truck Check List</strong>
        </div>
    </div>
    @elseif(in_array('sodium_container', $pdfRequiredForms))
    <div class="page-break"></div>

    <!-- ========================================================================= -->
    <!-- HALAMAN 2 : CONTAINER CHECK LIST (SODIUM) -->
    <!-- ========================================================================= -->
    <div class="sheet">
        @php $scInsp = $shipment->sodiumContainerInspection; @endphp
        <div class="form-banner-title">CONTAINER CHECK LIST (SODIUM)</div>
        @if($scInsp)
        <table class="info-table" style="margin-bottom: 10px;">
            <tr>
                <th>Truck ID / Container No</th><td>{{ $scInsp->truck_id ?: ($shipment->plat_nomor ?: '-') }} / <strong>{{ $scInsp->container_no ?: ($shipment->nomor_container_atau_plat ?: '-') }}</strong></td>
                <th>Transporter / Customer</th><td>{{ $scInsp->transporter ?: ($shipment->agen_forwarding ?: '-') }} / {{ $scInsp->customer ?: ($shipment->tujuan_pengiriman ?: '-') }}</td>
            </tr>
            <tr>
                <th>Packing List / Production Date</th><td>{{ $scInsp->packing_list_no ?: ($shipment->packing_list_no ?: '-') }} ({{ $scInsp->production_date?->format('d/m/Y') ?: '-' }})</td>
                <th>Quantity &amp; Packaging</th><td><strong>{{ $scInsp->quantity_bags ?? '-' }} Bags</strong> (@ {{ $scInsp->packaging_kg ?? '-' }} kg)</td>
            </tr>
        </table>

        <div class="section-title">Checklist External, Internal &amp; Loading</div>
        <table class="grid-table" style="margin-bottom: 10px;">
            <tr><th style="text-align: left;">Titik Pemeriksaan</th><th style="width: 80px;">Status</th><th style="text-align: left;">Titik Pemeriksaan</th><th style="width: 80px;">Status</th></tr>
            <tr>
                <td>1. External Clean &amp; Dry</td><td><strong>{{ $scInsp->ext_clean ? 'OK' : 'NO' }}</strong></td>
                <td>6. No Damage / Corrosion</td><td><strong>{{ $scInsp->ext_no_damage_corrosion ? 'OK' : 'NO' }}</strong></td>
            </tr>
            <tr>
                <td>2. Doors Operational</td><td><strong>{{ $scInsp->ext_doors_operational ? 'OK' : 'NO' }}</strong></td>
                <td>7. Internal Clean &amp; No Odor</td><td><strong>{{ $scInsp->int_clean_no_odor ? 'OK' : 'NO' }}</strong></td>
            </tr>
            <tr>
                <td>3. Doors Accessories Complete</td><td><strong>{{ $scInsp->ext_doors_accessories ? 'OK' : 'NO' }}</strong></td>
                <td>8. Internal No Damage / Rust</td><td><strong>{{ $scInsp->int_no_damage_rust ? 'OK' : 'NO' }}</strong></td>
            </tr>
            <tr>
                <td>4. Ventilator Closed/Sealed</td><td><strong>{{ $scInsp->ext_ventilator ? 'OK' : 'NO' }}</strong></td>
                <td>9. Taking Pictures</td><td><strong>{{ $scInsp->taking_pictures ? 'YES' : 'NO' }}</strong></td>
            </tr>
            <tr>
                <td>5. No Old Label Attached</td><td><strong>{{ $scInsp->ext_no_old_label ? 'OK' : 'NO' }}</strong></td>
                <td>10. Weighing Truck</td><td><strong>{{ $scInsp->weighing_truck ? 'YES' : 'NO' }}</strong></td>
            </tr>
        </table>

        <table class="info-table">
            <tr>
                <th>Transporter Checker / Driver</th><td>{{ $scInsp->transporter_checker ?: '-' }} / {{ $scInsp->driver_name ?: '-' }}</td>
                <th>Supervisor / Loading Checker</th><td>{{ $scInsp->supervisor_name ?: '-' }} / {{ $scInsp->loading_checker_name ?: '-' }}</td>
            </tr>
            <tr>
                <th>Waktu Loading &amp; Kesimpulan</th><td colspan="3">{{ $scInsp->loading_start_time ?: '-' }} - {{ $scInsp->loading_finish_time ?: '-' }} &bull; <strong>{{ strtoupper($scInsp->kesimpulan_label) }}</strong> {{ $scInsp->catatan ? '('.$scInsp->catatan.')' : '' }}</td>
            </tr>
        </table>
        @else
            <div style="padding: 16px; border: 1px dashed #94a3b8; text-align: center; color: #64748b;">Formulir Container Check List (Sodium) belum diisi oleh operator.</div>
        @endif

        <div class="footer-note">
            Dokumen ini dihasilkan secara otomatis oleh Sistem {{ $appName ?? 'SPV-Track' }} {{ $bpCompanyName }} &bull; <strong>Halaman 2: Container Check List (Sodium)</strong>
        </div>
    </div>
    @endif

    @if(in_array('bale', $pdfRequiredForms))
    <div class="page-break"></div>

    <!-- ========================================================================= -->
    <!-- HALAMAN 3 : FORM INSPEKSI KONDISI BALE (LOADING) -->
    <!-- ========================================================================= -->
    <div class="sheet">
        @php
            $bInsp = $shipment->baleInspection;
        @endphp
        <!-- Top Header Lenzing -->
        <table class="header-table" style="margin-bottom: 5px;">
            <tr>
                <td style="width: 50%;">
                    <table class="loading-box" style="width: 168px; font-size: 7.4pt;">
                        <tr><th colspan="2" style="padding: 2px 4px;">LOADING</th></tr>
                        <tr>
                            <td style="width: 38px; font-weight: bold;">Date</td>
                            <td>: {{ $shipment->tanggal_staging ? $shipment->tanggal_staging->format('d/m/Y') : ($bInsp?->loading_date ? $bInsp->loading_date->format('d/m/Y') : now()->format('d/m/Y')) }}</td>
                        </tr>
                        <tr><td colspan="2" style="font-weight: bold; background: #fafafa; padding-left: 5px;">Time</td></tr>
                        <tr>
                            <td style="padding-left: 5px;">Start</td>
                            <td>: {{ $shipment->waktu_kedatangan_container ? $shipment->waktu_kedatangan_container->format('H:i') : ($bInsp?->loading_start_time ?: '-') }}</td>
                        </tr>
                        <tr>
                            <td style="padding-left: 5px;">Finish</td>
                            <td>: {{ $shipment->waktu_keberangkatan_container ? $shipment->waktu_keberangkatan_container->format('H:i') : ($bInsp?->loading_finish_time ?: '-') }}</td>
                        </tr>
                        <tr>
                            <td style="font-weight: bold;">Name</td>
                            <td>: {{ $bInsp?->nama_petugas_loading ?: ($shipment->allKaryawans()->pluck('nama')->first() ?: ($shipment->karyawan?->nama ?? '-')) }}</td>
                        </tr>
                    </table>
                </td>
                <td style="width: 50%; vertical-align: top; text-align: right;">
                    @if($lenzingLogoBase64)
                        <img src="{{ $lenzingLogoBase64 }}" style="max-height: {{ $bpLogoPdfH }}px; max-width: 135px; width: auto; height: auto; display: inline-block;" alt="{{ $bpMotherName }}">
                    @else
                        <div class="lenzing-title" style="word-wrap: break-word; overflow-wrap: break-word;">{{ $bpMotherName }}</div>
                        @if($bpTagline)<div class="lenzing-sub">{{ $bpTagline }}</div>@endif
                    @endif
                </td>
            </tr>
        </table>

        <div class="form-banner-title" style="margin: 3px 0 4px 0; padding: 2px 0; font-size: 10pt;">FORM INSPEKSI KONDISI BALE (LOADING)</div>

        <!-- Section A: Info Umum -->
        <div style="font-weight: bold; font-size: 7.5pt; text-transform: uppercase; margin: 2px 0;">A. Informasi Umum</div>
        @php
            $jBale = (array) ($bInsp?->jenis_bale ?? ['tx_ecovero']);
            $jLabel = (array) ($bInsp?->jenis_label ?? ['tanpa_label']);
        @endphp
        <table style="width: 100%; border-collapse: collapse; font-size: 7pt; line-height: 1.32; margin-bottom: 4px;">
            <tr>
                <td style="width: 50%; vertical-align: top; padding-right: 8px;">
                    &bull; Nomor Surat Jalan : <strong>{{ $bInsp?->nomor_surat_jalan ?: ($shipment->packing_list_no ?? '-') }}</strong><br>
                    &bull; Nama Pelanggan : <strong>{{ $bInsp?->nama_pelanggan ?: ($shipment->tujuan_pengiriman ?? '-') }}</strong><br>
                    &bull; Jumlah Bale : <strong>{{ $bInsp?->jumlah_bale ? $bInsp->jumlah_bale . ' Bale' : '-' }}</strong>
                </td>
                <td style="width: 50%; vertical-align: top;">
                    &bull; Nomor Kontainer / Truk : <strong>{{ $bInsp?->nomor_kontainer_truk ?: ($shipment->nomor_container_atau_plat ?: ($shipment->plat_nomor ?? '-')) }}</strong><br>
                    &bull; Jenis Bale (&#10004;) :
                    <span style="font-weight: bold; color: #000;">
                        <span style="white-space: nowrap; margin-right: 4px;"><span class="check-box" style="width: 8.5px; height: 8.5px; line-height: 7.5px; font-size: 6.5pt;">{!! in_array('tx_ecovero', $jBale) ? '&#10004;' : '&nbsp;' !!}</span> TX ECOVERO™</span>
                        <span style="white-space: nowrap; margin-right: 4px;"><span class="check-box" style="width: 8.5px; height: 8.5px; line-height: 7.5px; font-size: 6.5pt;">{!! in_array('tx_non_ecovero', $jBale) ? '&#10004;' : '&nbsp;' !!}</span> TX Non-ECOVERO™</span>
                        <span style="white-space: nowrap;"><span class="check-box" style="width: 8.5px; height: 8.5px; line-height: 7.5px; font-size: 6.5pt;">{!! in_array('nw', $jBale) ? '&#10004;' : '&nbsp;' !!}</span> NW</span>
                    </span><br>
                    &bull; Jenis Sticker (&#10004;) :
                    <span style="font-weight: bold; color: #000;">
                        <span style="white-space: nowrap; margin-right: 4px;"><span class="check-box" style="width: 8.5px; height: 8.5px; line-height: 7.5px; font-size: 6.5pt;">{!! in_array('tanpa_label', $jLabel) ? '&#10004;' : '&nbsp;' !!}</span> Tanpa Sticker</span>
                        <span style="white-space: nowrap; margin-right: 4px;"><span class="check-box" style="width: 8.5px; height: 8.5px; line-height: 7.5px; font-size: 6.5pt;">{!! in_array('fsc', $jLabel) ? '&#10004;' : '&nbsp;' !!}</span> FSC</span>
                        <span style="white-space: nowrap; margin-right: 4px;"><span class="check-box" style="width: 8.5px; height: 8.5px; line-height: 7.5px; font-size: 6.5pt;">{!! in_array('isi', $jLabel) ? '&#10004;' : '&nbsp;' !!}</span> ISI</span>
                        <span style="white-space: nowrap; margin-right: 4px;"><span class="check-box" style="width: 8.5px; height: 8.5px; line-height: 7.5px; font-size: 6.5pt;">{!! in_array('n', $jLabel) ? '&#10004;' : '&nbsp;' !!}</span> N</span>
                        <span style="white-space: nowrap; margin-right: 4px;"><span class="check-box" style="width: 8.5px; height: 8.5px; line-height: 7.5px; font-size: 6.5pt;">{!! in_array('o', $jLabel) ? '&#10004;' : '&nbsp;' !!}</span> O</span>
                        <span style="white-space: nowrap;"><span class="check-box" style="width: 8.5px; height: 8.5px; line-height: 7.5px; font-size: 6.5pt;">{!! in_array('a', $jLabel) ? '&#10004;' : '&nbsp;' !!}</span> A</span>
                    </span>
                </td>
            </tr>
        </table>

        <!-- Section B: 8 Poin Pemeriksaan Kondisi Bale -->
        <div style="font-weight: bold; font-size: 7.5pt; text-transform: uppercase; margin: 2px 0;">B. Pemeriksaan Kondisi Bale – Pemeriksa Pertama</div>
        <table class="grid-table" style="font-size: 6.8pt; line-height: 1.22; margin-bottom: 4px;">
            <thead>
                <tr>
                    <th style="width: 20px; padding: 3px 3px;">No</th>
                    <th style="width: 140px; text-align: left; padding: 3px 4px;">Jenis Ketidaksesuaian</th>
                    <th style="width: 25px; padding: 3px 2px;">Ada (&#10004;)</th>
                    <th style="width: 25px; padding: 3px 2px;">Tidak (&#10004;)</th>
                    <th style="width: 35px; padding: 3px 2px;">Jumlah Bale</th>
                    <th style="width: 193px; text-align: left; padding: 3px 4px;">Tindakan Perbaikan (&#10004;)</th>
                    <th style="width: 78px; padding: 3px 4px;">Nomor Bale Awal</th>
                    <th style="width: 78px; padding: 3px 4px;">Nomor Bale Pengganti</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $checklistMap = [
                        1 => 'Sobek',
                        2 => 'Ada tambalan',
                        3 => 'Kotor / Bernoda',
                        4 => 'Putus tali strapping',
                        5 => 'Sobek pada welding packaging (NW)',
                        6 => 'Ada serangga',
                        7 => 'Basah',
                        8 => 'Label rusak / tidak seragam (EV / Non-EV)',
                    ];
                    $baleItems = $bInsp ? $bInsp->items->keyBy('item_index') : collect();
                @endphp

                @foreach($checklistMap as $idx => $label)
                @php
                    $it = $baleItems->get($idx);
                    $ada = (bool) ($it?->ada_ketidaksesuaian ?? false);
                    $tind = strtolower(trim((string) ($it?->tindakan_perbaikan ?? '')));
                @endphp
                <tr>
                    <td style="text-align: center; font-weight: bold; padding: 2px 3px;">{{ $idx }}</td>
                    <td style="padding: 2px 4px;"><strong>{{ $label }}</strong></td>
                    <td style="text-align: center; padding: 2px 2px;"><span class="check-box" style="width: 9px; height: 9px; line-height: 8px; font-size: 6.8pt; color: #000;">{!! $ada ? '&#10004;' : '&nbsp;' !!}</span></td>
                    <td style="text-align: center; padding: 2px 2px;"><span class="check-box" style="width: 9px; height: 9px; line-height: 8px; font-size: 6.8pt; color: #000;">{!! !$ada ? '&#10004;' : '&nbsp;' !!}</span></td>
                    <td style="text-align: center; font-weight: bold; padding: 2px 2px;">{{ $ada && $it?->jumlah_bale ? $it->jumlah_bale : '-' }}</td>
                    <td style="padding: 2px 4px; font-size: 5.8pt; line-height: 1.15; font-weight: bold; color: #000;">
                        <span class="check-box" style="width: 8px; height: 8px; line-height: 7px; font-size: 6pt; color: #000;">{!! ($ada && $tind === 'diganti') ? '&#10004;' : '&nbsp;' !!}</span> Diganti<br>
                        <span class="check-box" style="width: 8px; height: 8px; line-height: 7px; font-size: 6pt; color: #000;">{!! ($ada && $tind === 'diperbaiki') ? '&#10004;' : '&nbsp;' !!}</span> Diperbaiki / ditambal / dibersihkan<br>
                        <span class="check-box" style="width: 8px; height: 8px; line-height: 7px; font-size: 6pt; color: #000;">{!! ($ada && $tind === 'ganti_label') ? '&#10004;' : '&nbsp;' !!}</span> Ganti label (EV / Non-EV)<br>
                        <span class="check-box" style="width: 8px; height: 8px; line-height: 7px; font-size: 6pt; color: #000;">{!! ($ada && $tind === 'lainnya') ? '&#10004;' : '&nbsp;' !!}</span> Lainnya{{ ($ada && $tind === 'lainnya' && !empty($it?->tindakan_lainnya)) ? ': ' . $it->tindakan_lainnya : '' }}
                    </td>
                    <td style="text-align: center; font-family: monospace; font-weight: bold; padding: 2px 4px; color: #111827;">{{ $ada ? ($it?->nomor_bale_awal ?: '-') : '-' }}</td>
                    <td style="text-align: center; font-family: monospace; font-weight: bold; padding: 2px 4px; color: #111827;">{{ $ada ? ($it?->nomor_bale_pengganti ?: '-') : '-' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div style="font-size: 7pt; font-weight: bold; color: #00994d; margin: 2px 0 3px 0;">
            Bale harus dalam keadaan: <u>Bersih, Mulus dan Tidak Cacat</u>
        </div>

        <!-- Section C, D, E, F Grid -->
        <table style="width: 100%; border-collapse: collapse; font-size: 6.8pt; line-height: 1.3;">
            <tr>
                <!-- Column Left: C. Verifikasi 4 Eyes Principle -->
                <td style="width: 50%; vertical-align: top; border: 1px solid #000; padding: 4px 7px;">
                    <div style="font-weight: bold; text-transform: uppercase;">C. VERIFIKASI 4 EYES PRINCIPLE</div>
                    
                    <div style="font-weight: bold; margin-top: 2px;">1. Pemeriksa Pertama (First Eye)</div>
                    <div style="font-size: 6pt; color: #4b5563; font-style: italic; margin-bottom: 1.5px;">
                        Saya menyatakan inspeksi kondisi bale telah dilakukan menyeluruh sesuai prosedur.
                    </div>
                    <div style="margin-top: 1.5px; line-height: 1.34;">
                        &bull; Nama : <span class="sign-line">{{ $bInsp?->first_eye_nama ?: ($shipment->allKaryawans()->pluck('nama')->first() ?: ($shipment->karyawan?->nama ?? '........................')) }}</span><br>
                        &bull; Jabatan / Unit : <span class="sign-line">{{ $bInsp?->first_eye_jabatan ?: 'Operator Lapangan' }}</span><br>
                        &bull; Tanda Tangan &amp; Tanggal : <span class="sign-line">{{ $bInsp?->first_eye_tanggal ? $bInsp->first_eye_tanggal->format('d/m/Y') : now()->format('d/m/Y') }}</span>
                    </div>

                    <div style="font-weight: bold; margin-top: 4px;">2. Pemeriksa Kedua (Second Eye / Verifikator)</div>
                    @php $secStat = $bInsp?->second_eye_status ?? 'disetujui'; @endphp
                    <div style="margin-top: 1.5px;">
                        Status Verifikasi (&#10004;):<br>
                        <span class="check-box" style="width: 8.5px; height: 8.5px; line-height: 7.5px; font-size: 6.3pt; color: #000;">{!! $secStat === 'disetujui' ? '&#10004;' : '&nbsp;' !!}</span> <strong>Disetujui</strong> &nbsp;
                        <span class="check-box" style="width: 8.5px; height: 8.5px; line-height: 7.5px; font-size: 6.3pt; color: #000;">{!! $secStat === 'perlu_perbaikan' ? '&#10004;' : '&nbsp;' !!}</span> <strong>Perlu Perbaikan</strong> &nbsp;
                        <span class="check-box" style="width: 8.5px; height: 8.5px; line-height: 7.5px; font-size: 6.3pt; color: #000;">{!! $secStat === 'tidak_disetujui' ? '&#10004;' : '&nbsp;' !!}</span> <strong>Tidak Disetujui</strong>
                    </div>
                    <div style="margin-top: 2px; line-height: 1.34;">
                        &bull; Catatan Verifikator : <span class="sign-line">{{ $bInsp?->second_eye_catatan ?: '-' }}</span><br>
                        &bull; Nama : <span class="sign-line">{{ $bInsp?->second_eye_nama ?: ($shipment->allKaryawans()->count() > 1 ? $shipment->allKaryawans()[1]->nama : 'Supervisor Warehouse') }}</span><br>
                        &bull; Jabatan / Unit : <span class="sign-line">{{ $bInsp?->second_eye_jabatan ?: 'Verifikator / SPV' }}</span><br>
                        &bull; Tanda Tangan &amp; Tanggal : <span class="sign-line">{{ $bInsp?->second_eye_tanggal ? $bInsp->second_eye_tanggal->format('d/m/Y') : now()->format('d/m/Y') }}</span>
                    </div>
                </td>

                <!-- Column Right: D, E, F -->
                <td style="width: 50%; vertical-align: top; border: 1px solid #000; padding: 4px 7px;">
                    <!-- D. Sumber Bale -->
                    <div style="font-weight: bold; text-transform: uppercase;">D. Sumber Bale (&#10004;)</div>
                    @php $sb = $bInsp?->sumber_bale ?? 'inspeksi_join_checking'; @endphp
                    <div style="margin-top: 1.5px; line-height: 1.34; font-weight: bold; color: #000;">
                        <span class="check-box" style="width: 8.5px; height: 8.5px; line-height: 7.5px; font-size: 6.3pt;">{!! $sb === 'inspeksi_join_checking' ? '&#10004;' : '&nbsp;' !!}</span> Hasil inspeksi &amp; join checking (FGW-TCS – QPD – PDP)<br>
                        <span class="check-box" style="width: 8.5px; height: 8.5px; line-height: 7.5px; font-size: 6.3pt;">{!! $sb === 'produksi_baru' ? '&#10004;' : '&nbsp;' !!}</span> Bale produksi baru &nbsp;
                        <span class="check-box" style="width: 8.5px; height: 8.5px; line-height: 7.5px; font-size: 6.3pt;">{!! $sb === 'lainnya' ? '&#10004;' : '&nbsp;' !!}</span> Lainnya
                    </div>

                    <!-- E. Lokasi Stagging -->
                    <div style="font-weight: bold; text-transform: uppercase; margin-top: 4px;">E. Lokasi Stagging (&#10004;)</div>
                    <div style="line-height: 1.34; margin-top: 1.5px;">
                        Bale dikumpulkan dengan 2 Rubber Cone: 
                        <span style="font-weight: bold; color: #000;">
                            <span class="check-box" style="width: 8.5px; height: 8.5px; line-height: 7.5px; font-size: 6.3pt;">{!! ($bInsp?->stagging_2_rubber_cone ?? true) ? '&#10004;' : '&nbsp;' !!}</span> Ya &nbsp;
                            <span class="check-box" style="width: 8.5px; height: 8.5px; line-height: 7.5px; font-size: 6.3pt;">{!! !($bInsp?->stagging_2_rubber_cone ?? true) ? '&#10004;' : '&nbsp;' !!}</span> Tidak
                        </span><br>
                        Lokasi Stagging : <span class="sign-line">{{ $bInsp?->lokasi_stagging ?: $shipment->warehouse_label }}</span>
                    </div>

                    <!-- F. Kondisi Loading -->
                    <div style="font-weight: bold; text-transform: uppercase; margin-top: 4px;">F. Kondisi Pemuatan (&#10004;)</div>
                    @php
                        $cuaca = $bInsp?->cuaca ?: ($shipment->cuaca ?: 'kering');
                        $waktu = $bInsp?->waktu ?: ($shipment->waktu ?: \App\Models\Shipment::resolveShiftByTime());
                    @endphp
                    <div style="line-height: 1.32; margin-top: 1.5px;">
                        &bull; Cuaca : 
                        <span style="font-weight: bold; color: #000;">
                            <span class="check-box" style="width: 8.5px; height: 8.5px; line-height: 7.5px; font-size: 6.3pt;">{!! $cuaca === 'kering' ? '&#10004;' : '&nbsp;' !!}</span> Kering &nbsp;
                            <span class="check-box" style="width: 8.5px; height: 8.5px; line-height: 7.5px; font-size: 6.3pt;">{!! $cuaca === 'mendung' ? '&#10004;' : '&nbsp;' !!}</span> Mendung &nbsp;
                            <span class="check-box" style="width: 8.5px; height: 8.5px; line-height: 7.5px; font-size: 6.3pt;">{!! $cuaca === 'gerimis' ? '&#10004;' : '&nbsp;' !!}</span> Gerimis &nbsp;
                            <span class="check-box" style="width: 8.5px; height: 8.5px; line-height: 7.5px; font-size: 6.3pt;">{!! $cuaca === 'hujan' ? '&#10004;' : '&nbsp;' !!}</span> Hujan
                        </span><br>
                        &bull; Waktu :
                        <div style="margin-left: 8px; margin-top: 2.5px; font-size: 6pt; line-height: 1.38; font-weight: bold; color: #000;">
                            <div style="margin-bottom: 1.5px;">
                                <span style="display: inline-block; width: 115px; white-space: nowrap;"><span class="check-box" style="width: 8.5px; height: 8.5px; line-height: 7.5px; font-size: 6pt;">{!! $waktu === 'pagi' ? '&#10004;' : '&nbsp;' !!}</span> Pagi (06.30 - 11.59)</span>
                                <span style="display: inline-block; white-space: nowrap;"><span class="check-box" style="width: 8.5px; height: 8.5px; line-height: 7.5px; font-size: 6pt;">{!! $waktu === 'siang' ? '&#10004;' : '&nbsp;' !!}</span> Siang (12.00 - 17.00)</span>
                            </div>
                            <div>
                                <span style="display: inline-block; width: 115px; white-space: nowrap;"><span class="check-box" style="width: 8.5px; height: 8.5px; line-height: 7.5px; font-size: 6pt;">{!! $waktu === 'sore' ? '&#10004;' : '&nbsp;' !!}</span> Sore (17.01 - 20.00)</span>
                                <span style="display: inline-block; white-space: nowrap;"><span class="check-box" style="width: 8.5px; height: 8.5px; line-height: 7.5px; font-size: 6pt;">{!! $waktu === 'malam' ? '&#10004;' : '&nbsp;' !!}</span> Malam (20.01 - 06.29)</span>
                            </div>
                        </div>
                    </div>

                    <!-- Kesimpulan Akhir -->
                    <div style="border-top: 1px solid #000; margin-top: 4px; padding-top: 3px; line-height: 1.32;">
                        <div style="font-weight: bold; text-transform: uppercase;">Kesimpulan Akhir (&#10004;)</div>
                        @php $fin = $bInsp?->kesimpulan_akhir ?? 'layak'; @endphp
                        <div style="color: #000;">
                            <span class="check-box" style="width: 8.5px; height: 8.5px; line-height: 7.5px; font-size: 6.3pt;">{!! $fin === 'layak' ? '&#10004;' : '&nbsp;' !!}</span> <strong>Layak untuk proses loading / stuffing</strong><br>
                            <span class="check-box" style="width: 8.5px; height: 8.5px; line-height: 7.5px; font-size: 6.3pt;">{!! $fin === 'layak_dengan_catatan' ? '&#10004;' : '&nbsp;' !!}</span> <strong>Layak dengan catatan (lihat C.2)</strong><br>
                            <span class="check-box" style="width: 8.5px; height: 8.5px; line-height: 7.5px; font-size: 6.3pt;">{!! $fin === 'tidak_layak' ? '&#10004;' : '&nbsp;' !!}</span> <strong>Tidak layak (ditunda / diganti)</strong>
                        </div>
                    </div>
                </td>
            </tr>
        </table>

        <div class="footer-note" style="margin-top: 6px; padding-top: 3px; font-size: 6.8pt;">
            Dokumen ini dihasilkan secara otomatis oleh Sistem {{ $appName ?? 'SPV-Track' }} {{ $bpCompanyName }} &bull; <strong>Halaman 3: Inspeksi Kondisi Bale (Loading)</strong>
        </div>
    </div>
    @elseif(in_array('sodium_picking', $pdfRequiredForms))
    <div class="page-break"></div>

    <!-- ========================================================================= -->
    <!-- HALAMAN 3 : SODIUM PICKING & LOADING CHECK LIST -->
    <!-- ========================================================================= -->
    <div class="sheet">
        @php $spInsp = $shipment->sodiumPickingInspection; @endphp
        <div class="form-banner-title">SODIUM PICKING &amp; LOADING CHECK LIST</div>
        @if($spInsp)
        <table class="info-table" style="margin-bottom: 10px;">
            <tr>
                <th>No. Polisi &amp; Angkutan</th><td><strong>{{ $spInsp->no_polisi ?: ($shipment->plat_nomor ?: '-') }}</strong> / {{ $spInsp->angkutan ?: '-' }}</td>
                <th>Pelanggan / Customer</th><td>{{ $spInsp->pelanggan ?: ($shipment->tujuan_pengiriman ?: '-') }}</td>
            </tr>
            <tr>
                <th>Surat Jalan &amp; Tanggal Muat</th><td>{{ $spInsp->surat_jalan ?: ($shipment->packing_list_no ?: '-') }} ({{ $spInsp->tanggal_muat?->format('d/m/Y') ?: '-' }})</td>
                <th>Jenis Truck &amp; Grade</th><td>{{ $spInsp->jenis_truck ?: '-' }} &bull; <strong>{{ $spInsp->grade ?: '-' }} Grade</strong></td>
            </tr>
        </table>

        <div class="section-title">A. Data Entry Order vs Checker Loading</div>
        <table class="grid-table" style="margin-bottom: 10px;">
            <tr><th style="text-align: left;">Parameter</th><th>Data Entry Order</th><th>Aktual Operator / Checker</th></tr>
            <tr><td>Jumlah Bags</td><td style="text-align: center;"><strong>{{ $spInsp->jumlah_bags ?? '-' }}</strong></td><td style="text-align: center;"><strong>{{ $spInsp->operator_jumlah_bags ?? '-' }}</strong></td></tr>
            <tr><td>Jumlah Ton</td><td style="text-align: center;"><strong>{{ $spInsp->jumlah_ton ?? '-' }} Ton</strong></td><td style="text-align: center;"><strong>{{ $spInsp->operator_jumlah_ton ?? '-' }} Ton</strong></td></tr>
            <tr><td>Packaging (Kg/Bag)</td><td style="text-align: center;"><strong>{{ $spInsp->packaging_kg ?? '-' }} kg</strong></td><td style="text-align: center;"><strong>{{ $spInsp->operator_packaging_kg ?? '-' }} kg</strong></td></tr>
        </table>

        <div class="section-title">B. Kondisi Armada &amp; Penutupan Muatan</div>
        <table class="grid-table" style="margin-bottom: 10px;">
            <tr><th style="text-align: left; width: 40%;">Kondisi Truck</th><td>{{ $spInsp->kondisi_truck ?: '-' }}</td><th style="text-align: left; width: 25%;">Timbang Kosong</th><td>{{ $spInsp->timbang_kosong ?: '-' }}</td></tr>
            <tr><th style="text-align: left;">Kerapihan Tutup Terpal</th><td>{{ $spInsp->kerapihan_tutup_terpal ?: '-' }}</td><th style="text-align: left;">Timbang Isi</th><td>{{ $spInsp->timbang_isi ?: '-' }}</td></tr>
            <tr><th style="text-align: left;">Cuaca Saat Muat</th><td>{{ $spInsp->cuaca_saat_muat ?: '-' }}</td><th style="text-align: left;">Tanggal Produksi</th><td>{{ $spInsp->tanggal_produksi?->format('d/m/Y') ?: '-' }}</td></tr>
            <tr><th style="text-align: left;">Catatan / Lain-lain</th><td colspan="3">{{ $spInsp->lain_lain ?: '-' }}</td></tr>
        </table>

        <table class="info-table">
            <tr>
                <th>Sopir / Operator Forklift</th><td>{{ $spInsp->sopir_nama ?: '-' }} / {{ $spInsp->operator_forklift_nama ?: '-' }}</td>
                <th>Foreman / Loading Checker</th><td>{{ $spInsp->foreman_nama ?: '-' }} / {{ $spInsp->loading_checker_name ?: '-' }}</td>
            </tr>
            <tr>
                <th>Waktu Loading &amp; Kesimpulan</th><td colspan="3">{{ $spInsp->loading_start_time ?: '-' }} - {{ $spInsp->loading_finish_time ?: '-' }} &bull; <strong>{{ strtoupper($spInsp->kesimpulan_label) }}</strong></td>
            </tr>
        </table>
        @else
            <div style="padding: 16px; border: 1px dashed #94a3b8; text-align: center; color: #64748b;">Formulir Sodium Picking &amp; Loading Check List belum diisi oleh operator.</div>
        @endif

        <div class="footer-note">
            Dokumen ini dihasilkan secara otomatis oleh Sistem {{ $appName ?? 'SPV-Track' }} {{ $bpCompanyName }} &bull; <strong>Sodium Picking &amp; Loading Check List</strong>
        </div>
    </div>
    @elseif(in_array('yarn_picklist', $pdfRequiredForms))
    <div class="page-break"></div>

    <!-- ========================================================================= -->
    <!-- HALAMAN 3 : PICKLIST YARN ALLOCATION -->
    <!-- ========================================================================= -->
    <div class="sheet">
        @php $yPick = $shipment->yarnPicklist; @endphp
        <div class="form-banner-title">PICKLIST YARN ALLOCATION</div>
        @if($yPick)
        <table class="info-table" style="margin-bottom: 10px;">
            <tr>
                <th>Customer</th><td>{{ $yPick->customer_name ?: ($shipment->tujuan_pengiriman ?: '-') }}</td>
                <th>Tanggal Loading</th><td>{{ $yPick->date_loading?->format('d/m/Y') ?: ($shipment->tanggal_staging?->format('d/m/Y') ?: '-') }}</td>
            </tr>
            <tr>
                <th>Plat Nomor &amp; Sopir</th><td>{{ $yPick->plat_nomor ?: ($shipment->plat_nomor ?: '-') }} &bull; {{ $yPick->driver_name ?: ($shipment->nama_sopir ?: '-') }}</td>
                <th>Varian &amp; Kesimpulan</th><td>{{ $shipment->variant_display_label ?: '-' }} &bull; <strong>{{ strtoupper($yPick->kesimpulan_label) }}</strong></td>
            </tr>
        </table>

        <table class="grid-table" style="margin-bottom: 10px;">
            <tr>
                <th style="width: 24px;">No</th>
                <th style="text-align: left;">Yarn Type</th>
                <th>Pallet</th>
                <th>Karung</th>
                <th>Cones</th>
                <th>Gross (Kg)</th>
                <th>Tare (Kg)</th>
                <th>Nett (Kg)</th>
                <th style="text-align: left;">Ket</th>
            </tr>
            @foreach($yPick->items as $idx => $item)
            <tr>
                <td style="text-align: center;">{{ $idx + 1 }}</td>
                <td><strong>{{ $item->yarn_type }}</strong></td>
                <td style="text-align: right;">{{ $item->pallet }}</td>
                <td style="text-align: right;">{{ $item->karung }}</td>
                <td style="text-align: right;">{{ $item->cones }}</td>
                <td style="text-align: right;">{{ number_format((float) $item->gross, 3) }}</td>
                <td style="text-align: right;">{{ number_format((float) $item->tare, 3) }}</td>
                <td style="text-align: right;"><strong>{{ number_format((float) $item->nett, 3) }}</strong></td>
                <td>{{ $item->ket ?: '-' }}</td>
            </tr>
            @endforeach
            <tr>
                <th colspan="2" style="text-align: right;">TOTAL</th>
                <th style="text-align: right;">{{ $yPick->total_pallet }}</th>
                <th style="text-align: right;">{{ $yPick->total_karung }}</th>
                <th style="text-align: right;">{{ $yPick->total_cones }}</th>
                <th style="text-align: right;">{{ number_format((float) $yPick->total_gross, 3) }}</th>
                <th style="text-align: right;">{{ number_format((float) $yPick->total_tare, 3) }}</th>
                <th style="text-align: right;">{{ number_format((float) $yPick->total_nett, 3) }}</th>
                <th></th>
            </tr>
        </table>

        <table class="info-table">
            <tr>
                <th>Data Entry Checker</th><td>{{ $yPick->data_entry_check_by ?: '-' }}</td>
                <th>Loading Supervisi / Operator</th><td>{{ $yPick->loading_supervisi_by ?: '-' }} / {{ $yPick->loading_operator_by ?: '-' }}</td>
            </tr>
        </table>
        @else
            <div style="padding: 16px; border: 1px dashed #94a3b8; text-align: center; color: #64748b;">Picklist Yarn belum diisi oleh operator.</div>
        @endif

        <div class="footer-note">
            Dokumen ini dihasilkan secara otomatis oleh Sistem {{ $appName ?? 'SPV-Track' }} {{ $bpCompanyName }} &bull; <strong>Picklist Yarn Allocation</strong>
        </div>
    </div>
    @elseif(in_array('sliver_picklist', $pdfRequiredForms))
    <div class="page-break"></div>

    <!-- ========================================================================= -->
    <!-- HALAMAN 3 : PICKLIST SLIVER ALLOCATION -->
    <!-- ========================================================================= -->
    <div class="sheet">
        @php $sPick = $shipment->sliverPicklist; @endphp
        <div class="form-banner-title">PICKLIST SLIVER ALLOCATION</div>
        @if($sPick)
        <table class="info-table" style="margin-bottom: 10px;">
            <tr>
                <th>Customer</th><td>{{ $sPick->customer_name ?: ($shipment->tujuan_pengiriman ?: '-') }}</td>
                <th>Tipe Sliver &amp; Tanggal</th><td><strong>{{ $sPick->sliver_type ?: ($shipment->variant_display_label ?: '-') }}</strong> &bull; {{ $sPick->date_loading?->format('d/m/Y') ?: '-' }}</td>
            </tr>
            <tr>
                <th>Plat Nomor &amp; Sopir</th><td>{{ $sPick->plat_nomor ?: ($shipment->plat_nomor ?: '-') }} &bull; {{ $sPick->driver_name ?: ($shipment->nama_sopir ?: '-') }}</td>
                <th>Total Muatan</th><td><strong>{{ $sPick->total_bags }} Bags</strong> &bull; <strong>{{ number_format((float) $sPick->total_kgs, 3) }} Kg</strong></td>
            </tr>
        </table>

        <table class="grid-table" style="margin-bottom: 10px;">
            <tr>
                <th style="width: 30px;">No</th>
                <th style="text-align: left;">Nomor Bag</th>
                <th>Berat (Kg)</th>
                <th>Tanggal Produksi</th>
            </tr>
            @foreach($sPick->items as $idx => $item)
            <tr>
                <td style="text-align: center;">{{ $idx + 1 }}</td>
                <td><strong>{{ $item->bag_no }}</strong></td>
                <td style="text-align: right;">{{ number_format((float) $item->weight_kgs, 2) }}</td>
                <td style="text-align: center;">{{ $item->production_date?->format('d/m/Y') ?: '-' }}</td>
            </tr>
            @endforeach
        </table>

        <table class="info-table">
            <tr>
                <th>Data Entry Checker</th><td>{{ $sPick->data_entry_check_by ?: '-' }}</td>
                <th>Loading Supervisi / Operator</th><td>{{ $sPick->loading_supervisi_by ?: '-' }} / {{ $sPick->loading_operator_by ?: '-' }}</td>
            </tr>
        </table>
        @else
            <div style="padding: 16px; border: 1px dashed #94a3b8; text-align: center; color: #64748b;">Picklist Sliver belum diisi oleh operator.</div>
        @endif

        <div class="footer-note">
            Dokumen ini dihasilkan secara otomatis oleh Sistem {{ $appName ?? 'SPV-Track' }} {{ $bpCompanyName }} &bull; <strong>Picklist Sliver Allocation</strong>
        </div>
    </div>
    @endif

    <div class="page-break"></div>

    <!-- ========================================================================= -->
    <!-- HALAMAN 4 DST : GALERI FOTO EVIDENCE SOP -->
    <!-- ========================================================================= -->
    @php
        // Filter hanya FOTO (tanpa video)
        $photoEvidence = $shipmentPhotos->filter(function($item) {
            return $item['tipe_item'] === 'foto';
        })->values();

        // 6 foto per lembar (3 baris x 2 kolom) agar setiap halaman galeri rapi dan tidak pernah terpotong
        $galleryPages = $photoEvidence->chunk(6);
        $totalGalleryPages = $galleryPages->count();
    @endphp

    @if($photoEvidence->isEmpty())
        <div class="sheet">
            <!-- Header Galeri Foto -->
            <div class="header-container">
                <table class="header-table">
                    <tr>
                        <td style="width: 48%;">
                            <h1 class="brand-title" style="word-wrap: break-word; overflow-wrap: break-word;">{{ strtoupper($bpCompanyName) }}</h1>
                            <p class="brand-subtitle">{{ $appName ?? 'SPV-Track' }} Evidence Documentation Gallery</p>
                        </td>
                        <td class="doc-badge" style="width: 34%; padding-right: 10px;">
                            <h2 class="doc-title">Lampiran Foto Evidence</h2>
                            <div class="doc-meta">
                                No. Dokumen: <strong>{{ $shipment->packing_list_no ?: ('SPV-'.$shipment->id) }}</strong><br>
                                Kontainer / Truk: <strong>{{ $shipment->nomor_container_atau_plat ?: $shipment->plat_nomor }}</strong>
                            </div>
                        </td>
                        <td style="width: 18%; text-align: right; vertical-align: middle;">
                            @if($lenzingLogoBase64)
                                <img src="{{ $lenzingLogoBase64 }}" style="max-height: {{ min(38, $bpLogoPdfH) }}px; max-width: 130px; width: auto; height: auto; display: inline-block;" alt="{{ $bpMotherName }}">
                            @endif
                        </td>
                    </tr>
                </table>
            </div>

            <div class="section-title">4. Bukti Foto Loading Evidence (Titik SOP Inspeksi)</div>
            <div style="padding: 30px; text-align: center; border: 1px dashed #cbd5e1; border-radius: 6px; color: #64748b; font-size: 10px; margin-top: 15px;">
                Belum ada bukti foto SOP yang diunggah untuk shipment ini.
            </div>

            <div class="footer-note" style="margin-top: 10px;">
                Dokumen ini dihasilkan secara otomatis oleh Sistem {{ $appName ?? 'SPV-Track' }} {{ $bpCompanyName }} &bull; <strong>Halaman 4: Galeri Foto Evidence SOP</strong>
            </div>
        </div>
    @else
        @foreach($galleryPages as $gIndex => $pagePhotos)
            @if($gIndex > 0)
                <div class="page-break"></div>
            @endif
            <div class="sheet">
                <!-- Header Galeri Foto -->
                <div class="header-container">
                    <table class="header-table">
                        <tr>
                            <td style="width: 48%;">
                                <h1 class="brand-title" style="word-wrap: break-word; overflow-wrap: break-word;">{{ strtoupper($bpCompanyName) }}</h1>
                                <p class="brand-subtitle">{{ $appName ?? 'SPV-Track' }} Evidence Documentation Gallery</p>
                            </td>
                            <td class="doc-badge" style="width: 34%; padding-right: 10px;">
                                <h2 class="doc-title">Lampiran Foto Evidence</h2>
                                <div class="doc-meta">
                                    No. Dokumen: <strong>{{ $shipment->packing_list_no ?: ('SPV-'.$shipment->id) }}</strong><br>
                                    Kontainer / Truk: <strong>{{ $shipment->nomor_container_atau_plat ?: $shipment->plat_nomor }}</strong>
                                </div>
                            </td>
                            <td style="width: 18%; text-align: right; vertical-align: middle;">
                                @if($lenzingLogoBase64)
                                    <img src="{{ $lenzingLogoBase64 }}" style="max-height: {{ min(38, $bpLogoPdfH) }}px; max-width: 130px; width: auto; height: auto; display: inline-block;" alt="{{ $bpMotherName }}">
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>

                @if($gIndex === 0)
                    <div class="section-title">4. Bukti Foto Loading Evidence (Titik SOP Inspeksi)</div>
                @else
                    <div class="section-title">4. Bukti Foto Loading Evidence (Lanjutan Bagian {{ $gIndex + 1 }} dari {{ $totalGalleryPages }})</div>
                @endif

                @php
                    $pairs = $pagePhotos->chunk(2);
                @endphp
                <table class="evidence-grid">
                    @foreach($pairs as $pair)
                        <tr class="evidence-row">
                            @foreach($pair as $item)
                                <td class="evidence-cell">
                                    <div class="photo-card">
                                        <div class="photo-header">
                                            <div style="float: right;">
                                                @if($item['is_extra'])
                                                    <span style="background: rgba(255,255,255,0.25); padding: 1px 4px; border-radius: 2px; font-size: 7pt;">EKSTRA</span>
                                                @endif
                                            </div>
                                            <div>
                                                <span>Titik {{ $item['point_no'] ? sprintf('%02d', $item['point_no']) : '-' }}: {{ $item['point_name'] }}</span>
                                                @if(! empty($item['point_desc']) && strcasecmp(trim((string) $item['point_desc']), trim((string) $item['point_name'])) !== 0)
                                                    <div style="font-size: 7pt; font-weight: 400; color: #dbeafe; margin-top: 1px; line-height: 1.2;">{{ $item['point_desc'] }}</div>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="photo-wrapper">
                                            <img src="{{ $item['image_src'] }}" class="photo-img" alt="{{ $item['point_name'] }}">
                                        </div>
                                        <div class="photo-footer">
                                            Waktu Stempel Server: <strong>{{ $item['timestamp_wib'] }}</strong>
                                        </div>
                                    </div>
                                </td>
                            @endforeach

                            {{-- Jika kolom ganjil pada baris terakhir, buat sel dummy agar lebar seimbang --}}
                            @if($pair->count() == 1)
                                <td class="evidence-cell" style="border: none; background: transparent;"></td>
                            @endif
                        </tr>
                    @endforeach
                </table>

                <div class="footer-note" style="margin-top: 6px;">
                    Dokumen ini dihasilkan secara otomatis oleh Sistem {{ $appName ?? 'SPV-Track' }} {{ $bpCompanyName }} &bull; <strong>Halaman {{ 4 + $gIndex }}: Galeri Foto Evidence SOP (Hal. {{ $gIndex + 1 }}/{{ $totalGalleryPages }})</strong>
                </div>
            </div>
        @endforeach
    @endif

    @if($shipment->gatePass && $shipment->gatePass->isApproved())
        @php
            $gp = $shipment->gatePass;
            $gpChecklist = (array) ($gp->checklist_items ?? []);
            $gpDescLines = array_values((array) ($gp->description_lines ?? []));
            $gpRemarksLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($gp->remarks ?? '')) ?: [])));
            $gpTotalRows = max(12, count($gpDescLines), count($gpRemarksLines));
            $gpCommodityKey = strtolower((string) ($gp->commodity ?: ($shipment->jenis_produk ?: 'fiber')));
            $gpDigits = (int) \App\Models\SystemSetting::get("gate_pass_{$gpCommodityKey}_digits", $gpCommodityKey === 'sodium' ? 5 : 6);
            $gpPrefix = $gp->serial_prefix ?: 'F';
            $gpNum = $gp->serial_number ? str_pad((string) $gp->serial_number, max(1, $gpDigits), '0', STR_PAD_LEFT) : $gp->gate_pass_no;
        @endphp
        <div class="page-break"></div>
        <div class="sheet">
            <table class="header-table" style="margin-bottom: 6px;">
                <tr>
                    <td style="width: 34%; vertical-align: top;">
                        @if($lenzingLogoBase64)
                            <img src="{{ $lenzingLogoBase64 }}" style="max-height: {{ $bpLogoPdfH }}px; max-width: 135px; width: auto; height: auto; display: inline-block;" alt="{{ $bpMotherName }}">
                        @else
                            <div style="font-size: 14pt; font-weight: bold; color: #111827; border-left: 3px solid #16a34a; padding-left: 6px; line-height: 1.15; word-wrap: break-word;">{{ $bpMotherName }}</div>
                            @if($bpTagline)<div style="font-size: 7.5pt; color: #374151; padding-left: 9px;">{{ $bpTagline }}</div>@endif
                        @endif
                    </td>
                    <td style="width: 66%; padding-top: 4px; vertical-align: top;">
                        <div class="gp-heading">SURAT JALAN / GATE PASS</div>
                        <div class="gp-serial-row">
                            <span class="gp-serial-prefix">{{ $gpPrefix }}</span>
                            <span class="gp-serial-num">{{ $gpNum }}</span>
                        </div>
                    </td>
                </tr>
            </table>

            <table class="gp-info-grid">
                <tr>
                    <td style="width: 56%; padding-right: 16px;">
                        <table style="width: 100%; border-collapse: collapse;">
                            <tr>
                                <td class="gp-label" style="padding-top: 2px;">To :</td>
                                <td>
                                    <div class="gp-line">{{ $gp->to_recipient }}</div>
                                    @if(mb_strlen((string) $gp->to_recipient) < 55)
                                        <div class="gp-line">&nbsp;</div>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td class="gp-label" style="padding-top: 5px;">Truck / Car No. :</td>
                                <td style="padding-top: 4px;"><div class="gp-line">{{ $gp->truck_no }}</div></td>
                            </tr>
                            <tr>
                                <td class="gp-label" style="padding-top: 5px;">Name of Driver :</td>
                                <td style="padding-top: 4px;"><div class="gp-line">{{ $gp->driver_name }}</div></td>
                            </tr>
                        </table>
                    </td>
                    <td style="width: 44%; padding-top: 2px;">
                        <table class="gp-factory" style="width: 100%; border-collapse: collapse;">
                            <tr>
                                <td style="width: 58px; font-weight: bold;">FACTORY</td>
                                <td style="border-left: 1px solid #111827; padding-left: 8px;">
                                    {{ $bpCompanyName }}<br>
                                    {{ $bpAddress }}
                                    @if($bpWebsite)<br>{{ preg_replace('#^https?://#', '', $bpWebsite) }}@endif
                                </td>
                            </tr>
                            <tr>
                                <td style="font-weight: bold; padding-top: 3px;">TELEX</td>
                                <td style="border-left: 1px solid #111827; padding-left: 8px; padding-top: 3px;">28163SPVPWK IA</td>
                            </tr>
                            <tr>
                                <td style="font-weight: bold;">N.P.W.P</td>
                                <td style="border-left: 1px solid #111827; padding-left: 8px;">01.000.573.4-409.001</td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>

            <table class="gp-checklist">
                <tr>
                    <td style="width: 25%;"><span class="gp-cb">{!! in_array('spv_material', $gpChecklist, true) ? '&#10003;' : '&nbsp;' !!}</span>SPV Material</td>
                    <td style="width: 25%;"><span class="gp-cb">{!! in_array('contractor_material', $gpChecklist, true) ? '&#10003;' : '&nbsp;' !!}</span>Contractor Material</td>
                    <td style="width: 25%;"><span class="gp-cb">{!! in_array('spv_equipment', $gpChecklist, true) ? '&#10003;' : '&nbsp;' !!}</span>SPV Equipment</td>
                    <td style="width: 25%;"><span class="gp-cb">{!! in_array('contractor_equipment', $gpChecklist, true) ? '&#10003;' : '&nbsp;' !!}</span>Contractor Equipment</td>
                </tr>
                <tr>
                    <td colspan="4" style="padding-top: 3px;">
                        <table style="width: 100%; border-collapse: collapse;">
                            <tr>
                                <td style="width: 33%;"><span class="gp-cb">{!! in_array('returnable_material', $gpChecklist, true) ? '&#10003;' : '&nbsp;' !!}</span>Returnable Material</td>
                                <td style="width: 34%;"><span class="gp-cb">{!! in_array('non_returnable_material', $gpChecklist, true) ? '&#10003;' : '&nbsp;' !!}</span>Non-returnable Material</td>
                                <td style="width: 33%;"><span class="gp-cb">{!! in_array('personal_belonging', $gpChecklist, true) ? '&#10003;' : '&nbsp;' !!}</span>Personal Belonging</td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>

            @php
                $gpRowStyle = $gpTotalRows > 13 ? 'height: 18px; padding: 1.5px 6px; font-size: 8pt;' : '';
            @endphp
            <table class="gp-items">
                <thead>
                    <tr>
                        <th style="width: 10%;">Qty</th>
                        <th style="width: 11%;">Unit</th>
                        <th style="width: 49%;">Description</th>
                        <th style="width: 30%;">Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @for($gi = 0; $gi < $gpTotalRows; $gi++)
                        <tr>
                            <td style="text-align: center; font-weight: bold; {{ $gpRowStyle }}">{{ $gi === 0 && $gp->qty !== null ? $gp->qty : '' }}</td>
                            <td style="text-align: center; font-weight: bold; {{ $gpRowStyle }}">{{ $gi === 0 ? $gp->unit : '' }}</td>
                            <td style="font-weight: bold; {{ $gpRowStyle }}">{{ $gpDescLines[$gi] ?? '' }}</td>
                            <td style="{{ $gpRowStyle }}">{{ $gpRemarksLines[$gi] ?? '' }}</td>
                        </tr>
                    @endfor
                </tbody>
            </table>

            <div style="margin: 5px 0 6px 0; font-size: 8.6pt;">
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="width: 65px; font-weight: bold;">Purpose:</td>
                        <td style="border-bottom: 1px solid #111827; padding-left: 8px; font-weight: bold;">{{ $gp->purpose }}</td>
                    </tr>
                </table>
            </div>

            @php
                $gpEmkl = trim((string) ($shipment->agen_forwarding ?: ''));
                $gpDriver = trim((string) ($gp->driver_name ?: ($shipment->nama_sopir ?: '')));
            @endphp
            <table class="gp-sig">
                <tr>
                    <td>
                        <table class="gp-sig-hdr"><tr><td style="font-weight: bold;">Requested by</td><td style="text-align: right; padding-right: 12px !important;">Date</td></tr></table>
                        @if(! empty($allStamps['requested_issued']))
                            @include('gate-pass.partials.stamp-box', ['stampData' => $allStamps['requested_issued']])
                        @else
                            <div style="margin-top: 35px; font-size: 7.3pt;">Name</div>
                        @endif
                    </td>
                    <td>
                        <table class="gp-sig-hdr"><tr><td style="font-weight: bold;">Issued by</td><td style="text-align: right; padding-right: 12px !important;">Date</td></tr></table>
                        @if(! empty($allStamps['requested_issued']))
                            @include('gate-pass.partials.stamp-box', ['stampData' => $allStamps['requested_issued']])
                        @else
                            <div style="margin-top: 35px; font-size: 7.3pt;">Name</div>
                        @endif
                    </td>
                    <td>
                        <table class="gp-sig-hdr"><tr><td>Carrier</td></tr></table>
                        <div style="margin-top: 8px; font-size: 7.3pt; color: #374151;">Vendor :</div>
                        <div style="margin-top: 3px; font-size: 8.1pt; font-weight: bold; color: #111827; line-height: 1.25; word-wrap: break-word;">
                            {{ $gpEmkl !== '' ? $gpEmkl : '-' }}
                        </div>
                    </td>
                </tr>
                <tr>
                    <td>
                        <table class="gp-sig-hdr"><tr><td style="font-weight: bold;">Authorized by</td><td style="text-align: right; font-size: 6.8pt;">Date<br>Time</td></tr></table>
                        @if(! empty($allStamps['authorized_by']))
                            @include('gate-pass.partials.stamp-box', ['stampData' => $allStamps['authorized_by']])
                        @elseif(! empty($gatePassStampDataUri))
                            <div style="margin-top: 2px;">
                                <img src="{{ $gatePassStampDataUri }}" alt="QR Approval Stamp" style="max-width: 100%; height: 58px; width: auto; display: block;">
                            </div>
                        @else
                            <div style="margin-top: 35px; font-size: 7.3pt;">{{ $gp->signer_name }}</div>
                        @endif
                    </td>
                    <td>
                        <table class="gp-sig-hdr"><tr><td style="font-weight: bold;">Security checked by</td><td style="text-align: right;">Date<br>Time</td></tr></table>
                        @if(! empty($allStamps['security_checked']))
                            @include('gate-pass.partials.stamp-box', ['stampData' => $allStamps['security_checked']])
                        @else
                            <div style="margin-top: 35px; font-size: 7.3pt;">Name</div>
                        @endif
                    </td>
                    <td>
                        <table class="gp-sig-hdr"><tr><td>Vendor recipient</td><td style="text-align: right;">Date<br>Time</td></tr></table>
                        <div style="margin-top: 35px; font-size: 7.3pt;">Name : <strong style="color: #111827;">{{ $gpDriver !== '' ? $gpDriver : '-' }}</strong></div>
                    </td>
                </tr>
            </table>

            <table class="gp-note-tbl">
                <tr>
                    <td style="width: 24%; padding-right: 8px;">
                        <strong>DISTRIBUTION</strong><br>
                        White &nbsp;&nbsp;- Security Main Post<br>
                        Pink &nbsp;&nbsp;&nbsp;&nbsp;- Department File
                    </td>
                    <td style="width: 76%;">
                        <strong>NOTE:</strong><br>
                        1. Signature with no written name under it, will not be considered valid<br>
                        2. Do not combine material and equipment on the same gate pass<br>
                        3. This gate pass is valid only for the date authorized<br>
                        4. Please write a note in remarks column for daily incoming and outgoing equipment<br>
                        5. Security will not allow material taken out after office hours (5.00 pm) without any confirmation from the concerned department
                    </td>
                </tr>
            </table>
            <div style="font-size: 7.4pt; font-weight: bold; margin-top: 4px;">SPV-QMS-MA-01-F3-10 Rev (C)</div>
            <div style="font-size: 6.3pt; color: #374151; margin-top: 2px; line-height: 1.22;">
                HEAD OFFICE : Sampoerna Strategic Square, South Tower, 22nd Floor, Jl. Jend. Sudirman Kav. 45-46 Jakarta 12930, Indonesia, PHONE : +62-21 5771630, FAX : +62-21 5771640<br>
                FACTORY &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: {{ $bpAddress }}@if($bpPhone), PHONE : {{ $bpPhone }}@endif
            </div>
        </div>
    @endif

</body>
</html>
