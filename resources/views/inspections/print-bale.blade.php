@php
    $bp = (isset($shipment) && $shipment) ? $shipment->branding : ($brandingProfile ?? \App\Services\BrandingService::active());
    $lenzingLogoBase64 = $bp->logo_base64;
    $bpMotherName = $bp->mother_company_name;
    $bpTagline = $bp->company_tagline ?: '';
    $bpLogoPdfH = (int) ($bp->logo_max_height_pdf ?: 40);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Inspeksi Kondisi Bale (Loading) - {{ $shipment->packing_list_no ?: $shipment->nomor_container_atau_plat }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 6mm 7mm 6mm 7mm;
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
            color: #111827;
            background: #ffffff;
            margin: 0;
            padding: 0;
            line-height: 1.15;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4px;
        }
        .loading-box {
            border: 1px solid #000;
            width: 155px;
            font-size: 7pt;
        }
        .loading-box th {
            background-color: #f3f4f6;
            border-bottom: 1px solid #000;
            padding: 1px 3px;
            text-align: center;
            font-weight: bold;
        }
        .loading-box td {
            padding: 1px 3px;
            border-bottom: 1px solid #e5e7eb;
        }
        .loading-box tr:last-child td { border-bottom: none; }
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
        .form-title {
            text-align: center;
            font-size: 10pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 3px 0 5px 0;
            padding: 2px 0;
            border-top: 1.5px solid #000;
            border-bottom: 1.5px solid #000;
        }
        .sec-head {
            font-weight: bold;
            font-size: 8pt;
            margin: 4px 0 2px 0;
            text-transform: uppercase;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4px;
            font-size: 7.5pt;
        }
        .info-table td {
            padding: 2px 4px;
            vertical-align: top;
            word-wrap: break-word;
        }
        .check-box {
            display: inline-block;
            width: 8.5px;
            height: 8.5px;
            border: 1.2px solid #000;
            color: #000000;
            margin-right: 2px;
            vertical-align: middle;
            line-height: 7.5px;
            text-align: center;
            font-size: 6.5pt;
            font-weight: bold;
        }
        .table-bale {
            width: 100%;
            border-collapse: collapse;
            font-size: 6.8pt;
            line-height: 1.22;
            margin-bottom: 4px;
        }
        .table-bale th {
            border: 1px solid #000;
            background: #f3f4f6;
            padding: 3px 4px;
            text-align: center;
            font-weight: bold;
        }
        .table-bale td {
            border: 1px solid #000;
            padding: 1.8px 4px;
            vertical-align: middle;
        }
        .rule-note {
            font-size: 7pt;
            font-weight: bold;
            color: #00994d;
            margin: 2px 0 3px 0;
        }
        .grid-2col {
            width: 100%;
            border-collapse: collapse;
            font-size: 6.7pt;
            line-height: 1.28;
            margin-bottom: 2px;
        }
        .grid-2col td {
            vertical-align: top;
            border: 1px solid #000;
            padding: 3.5px 6px;
        }
        .sign-line {
            border-bottom: 1px solid #000;
            display: inline-block;
            min-width: 110px;
            margin-left: 3px;
            padding-bottom: 1px;
            font-weight: bold;
        }
        .conclusion-box {
            border: 1px solid #000;
            padding: 3px 5px;
            font-size: 7.5pt;
            margin-top: 3px;
        }
        .sheet { width: 100%; margin: 0; padding: 0; background: #fff; }
        @if(!($isPdf ?? false))
        @media screen {
            body { background: #e2e8f0; padding: 20px; }
            .sheet {
                background: #fff;
                width: 210mm;
                min-height: 297mm;
                margin: 0 auto;
                padding: 6mm 7mm;
                box-shadow: 0 4px 20px rgba(0,0,0,0.12);
            }
            .action-bar {
                width: 210mm;
                margin: 0 auto 12px auto;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }
            .btn {
                padding: 6px 14px;
                font-size: 11px;
                font-weight: bold;
                border-radius: 6px;
                cursor: pointer;
                text-decoration: none;
                border: 1px solid #cbd5e1;
                background: #fff;
                color: #374151;
            }
            .btn-primary { background: #dc2626; color: #fff; border-color: #dc2626; }
        }
        @endif
        @media print {
            body { background: #fff !important; }
            .action-bar { display: none !important; }
            .sheet { width: 100% !important; min-height: 0 !important; margin: 0 !important; padding: 0 !important; box-shadow: none !important; }
        }
    </style>
</head>
<body>

    @if(!($isPdf ?? false))
    <div class="action-bar">
        <a href="{{ route('shipments.show', $shipment->id) }}" class="btn">&larr; Kembali</a>
        <div style="display: flex; gap: 8px;">
            <button onclick="window.print()" class="btn">&#128438; Print Form</button>
            <a href="{{ route('shipments.bale-inspection.pdf', $shipment->id) }}" class="btn btn-primary">&#128196; PDF</a>
        </div>
    </div>
    @endif

    <div class="sheet">
        <!-- Top Header -->
        <table class="header-table">
            <tr>
                <td style="width: 50%;">
                    <table class="loading-box">
                        <tr><th colspan="2">LOADING</th></tr>
                        <tr>
                            <td style="width: 35px; font-weight: bold;">Date</td>
                            <td>: {{ $shipment->tanggal_staging ? $shipment->tanggal_staging->format('d/m/Y') : ($inspection?->loading_date ? $inspection->loading_date->format('d/m/Y') : now()->format('d/m/Y')) }}</td>
                        </tr>
                        <tr><td colspan="2" style="font-weight: bold; background: #fafafa; padding-left: 6px;">Time</td></tr>
                        <tr>
                            <td style="padding-left: 6px;">Start</td>
                            <td>: {{ $shipment->waktu_kedatangan_container ? $shipment->waktu_kedatangan_container->format('H:i') : ($inspection?->loading_start_time ?: '-') }}</td>
                        </tr>
                        <tr>
                            <td style="padding-left: 6px;">Finish</td>
                            <td>: {{ $shipment->waktu_keberangkatan_container ? $shipment->waktu_keberangkatan_container->format('H:i') : ($inspection?->loading_finish_time ?: '-') }}</td>
                        </tr>
                        <tr>
                            <td style="font-weight: bold;">Name</td>
                            <td>: {{ $inspection?->nama_petugas_loading ?: ($shipment->allKaryawans()->pluck('nama')->first() ?: ($shipment->karyawan?->nama ?? '-')) }}</td>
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

        <!-- Title -->
        <div class="form-title">FORM INSPEKSI KONDISI BALE (LOADING)</div>

        <!-- Section A: Informasi Umum -->
        <div class="sec-head">A. Informasi Umum</div>
        @php
            $jBale = (array) ($inspection?->jenis_bale ?? ['tx_ecovero']);
            $jLabel = (array) ($inspection?->jenis_label ?? ['tanpa_label']);
        @endphp
        <table class="info-table">
            <tr>
                <td style="width: 50%;">
                    &bull; Nomor Surat Jalan : <strong>{{ $inspection?->nomor_surat_jalan ?: ($shipment->packing_list_no ?? '-') }}</strong><br>
                    &bull; Nama Pelanggan : <strong>{{ $inspection?->nama_pelanggan ?: ($shipment->tujuan_pengiriman ?? '-') }}</strong><br>
                    &bull; Jumlah Bale : <strong>{{ $inspection?->jumlah_bale ? $inspection->jumlah_bale . ' Bale' : '-' }}</strong>
                </td>
                <td style="width: 50%;">
                    &bull; Nomor Kontainer / Truk Lokal : <strong>{{ $inspection?->nomor_kontainer_truk ?: ($shipment->nomor_container_atau_plat ?: ($shipment->plat_nomor ?? '-')) }}</strong><br>
                    &bull; Jenis Bale (&#10004;) :
                    <span style="font-weight: bold; color: #000; font-size: 6.8pt;">
                        <span style="white-space: nowrap; margin-right: 4px;"><span class="check-box">{!! in_array('tx_ecovero', $jBale) ? '&#10004;' : '&nbsp;' !!}</span> TX ECOVERO™</span>
                        <span style="white-space: nowrap; margin-right: 4px;"><span class="check-box">{!! in_array('tx_non_ecovero', $jBale) ? '&#10004;' : '&nbsp;' !!}</span> TX Non-ECOVERO™</span>
                        <span style="white-space: nowrap;"><span class="check-box">{!! in_array('nw', $jBale) ? '&#10004;' : '&nbsp;' !!}</span> NW</span>
                    </span><br>
                    &bull; Jenis Sticker (&#10004;) :
                    <span style="font-weight: bold; color: #000; font-size: 6.8pt;">
                        <span style="white-space: nowrap; margin-right: 3px;"><span class="check-box">{!! in_array('tanpa_label', $jLabel) ? '&#10004;' : '&nbsp;' !!}</span> Tanpa Sticker</span>
                        <span style="white-space: nowrap; margin-right: 3px;"><span class="check-box">{!! in_array('fsc', $jLabel) ? '&#10004;' : '&nbsp;' !!}</span> FSC</span>
                        <span style="white-space: nowrap; margin-right: 3px;"><span class="check-box">{!! in_array('isi', $jLabel) ? '&#10004;' : '&nbsp;' !!}</span> ISI</span>
                        <span style="white-space: nowrap; margin-right: 3px;"><span class="check-box">{!! in_array('n', $jLabel) ? '&#10004;' : '&nbsp;' !!}</span> N</span>
                        <span style="white-space: nowrap; margin-right: 3px;"><span class="check-box">{!! in_array('o', $jLabel) ? '&#10004;' : '&nbsp;' !!}</span> O</span>
                        <span style="white-space: nowrap;"><span class="check-box">{!! in_array('a', $jLabel) ? '&#10004;' : '&nbsp;' !!}</span> A</span>
                    </span>
                </td>
            </tr>
        </table>

        <!-- Section B: Pemeriksaan Kondisi Bale – Pemeriksa Pertama -->
        <div class="sec-head">B. Pemeriksaan Kondisi Bale – Pemeriksa Pertama</div>
        <div style="font-size: 6.5pt; color: #4b5563; margin-bottom: 2px;">
            Pastikan bale TIDAK mengalami kondisi berikut (beri tanda & isi jumlah jika ada temuan)
        </div>

        <table class="table-bale">
            <thead>
                <tr>
                    <th style="width: 20px;">No</th>
                    <th style="width: 142px; text-align: left;">Jenis Ketidaksesuaian</th>
                    <th style="width: 24px;">Ada (&#10004;)</th>
                    <th style="width: 24px;">Tidak (&#10004;)</th>
                    <th style="width: 36px;">Jumlah Bale</th>
                    <th style="width: 193px; text-align: left;">Tindakan Perbaikan (&#10004;)</th>
                    <th style="width: 78px;">Nomor Bale Awal</th>
                    <th style="width: 78px;">Nomor Bale Pengganti</th>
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
                    $itemsMap = $inspection ? $inspection->items->keyBy('item_index') : collect();
                @endphp

                @foreach($checklistMap as $idx => $label)
                @php
                    $it = $itemsMap->get($idx);
                    $ada = (bool) ($it?->ada_ketidaksesuaian ?? false);
                    $tind = strtolower(trim((string) ($it?->tindakan_perbaikan ?? '')));
                @endphp
                <tr>
                    <td style="text-align: center; font-weight: bold;">{{ $idx }}</td>
                    <td><strong>{{ $label }}</strong></td>
                    <td style="text-align: center;"><span class="check-box" style="width: 9px; height: 9px; line-height: 8px; font-size: 6.8pt; color: #000;">{!! $ada ? '&#10004;' : '&nbsp;' !!}</span></td>
                    <td style="text-align: center;"><span class="check-box" style="width: 9px; height: 9px; line-height: 8px; font-size: 6.8pt; color: #000;">{!! !$ada ? '&#10004;' : '&nbsp;' !!}</span></td>
                    <td style="text-align: center; font-weight: bold;">{{ $ada && $it?->jumlah_bale ? $it->jumlah_bale : '-' }}</td>
                    <td style="font-size: 5.8pt; padding: 1.8px 4px; line-height: 1.14; font-weight: bold; color: #000;">
                        <span class="check-box" style="width: 8px; height: 8px; line-height: 7px; font-size: 6pt; color: #000;">{!! ($ada && $tind === 'diganti') ? '&#10004;' : '&nbsp;' !!}</span> Diganti<br>
                        <span class="check-box" style="width: 8px; height: 8px; line-height: 7px; font-size: 6pt; color: #000;">{!! ($ada && $tind === 'diperbaiki') ? '&#10004;' : '&nbsp;' !!}</span> Diperbaiki / ditambal / dibersihkan<br>
                        <span class="check-box" style="width: 8px; height: 8px; line-height: 7px; font-size: 6pt; color: #000;">{!! ($ada && $tind === 'ganti_label') ? '&#10004;' : '&nbsp;' !!}</span> Ganti label (EV / Non-EV)<br>
                        <span class="check-box" style="width: 8px; height: 8px; line-height: 7px; font-size: 6pt; color: #000;">{!! ($ada && $tind === 'lainnya') ? '&#10004;' : '&nbsp;' !!}</span> Lainnya{{ ($ada && $tind === 'lainnya' && !empty($it?->tindakan_lainnya)) ? ': ' . $it->tindakan_lainnya : '' }}
                    </td>
                    <td style="text-align: center; font-family: monospace; font-weight: bold;">{{ $ada ? ($it?->nomor_bale_awal ?: '-') : '-' }}</td>
                    <td style="text-align: center; font-family: monospace; font-weight: bold;">{{ $ada ? ($it?->nomor_bale_pengganti ?: '-') : '-' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="rule-note">
            Bale harus dalam keadaan: <u>Bersih, Mulus dan Tidak Cacat</u>
        </div>

        <!-- Section C, D, E, F Grid -->
        <table class="grid-2col">
            <tr>
                <!-- Column Left: C. Verifikasi 4 Eyes Principle -->
                <td style="width: 50%;">
                    <div style="font-weight: bold; text-transform: uppercase; margin-bottom: 2px;">C. VERIFIKASI 4 EYES PRINCIPLE</div>
                    
                    <div style="font-weight: bold; margin-top: 2px;">1. Pemeriksa Pertama (First Eye)</div>
                    <div style="font-size: 6.5pt; color: #4b5563; font-style: italic;">
                        Saya menyatakan bahwa inspeksi kondisi bale telah dilakukan secara menyeluruh sesuai prosedur yang berlaku.
                    </div>
                    <div style="margin-top: 2px;">
                        &bull; Nama : <span class="sign-line">{{ $inspection?->first_eye_nama ?: ($shipment->allKaryawans()->pluck('nama')->first() ?: ($shipment->karyawan?->nama ?? '........................')) }}</span><br>
                        &bull; Jabatan / Unit : <span class="sign-line">{{ $inspection?->first_eye_jabatan ?: 'Operator Lapangan' }}</span><br>
                        &bull; Tanda Tangan & Tanggal : <span class="sign-line">{{ $inspection?->first_eye_tanggal ? $inspection->first_eye_tanggal->format('d/m/Y') : now()->format('d/m/Y') }}</span>
                    </div>

                    <div style="font-weight: bold; margin-top: 3px;">2. Pemeriksa Kedua (Second Eye / Verifikator)</div>
                    <div style="font-size: 6pt; color: #4b5563; font-style: italic;">
                        Saya telah melakukan verifikasi independen terhadap hasil inspeksi dan menyetujui / menolak hasil serta tindakan perbaikan.
                    </div>
                    @php
                        $secStat = $inspection?->second_eye_status ?? 'disetujui';
                    @endphp
                    <div style="margin-top: 1.5px;">
                        Status Verifikasi (&#10004;):<br>
                        <span class="check-box">{!! $secStat === 'disetujui' ? '&#10004;' : '&nbsp;' !!}</span> <strong>Disetujui</strong> &nbsp;
                        <span class="check-box">{!! $secStat === 'perlu_perbaikan' ? '&#10004;' : '&nbsp;' !!}</span> <strong>Perlu Perbaikan</strong> &nbsp;
                        <span class="check-box">{!! $secStat === 'tidak_disetujui' ? '&#10004;' : '&nbsp;' !!}</span> <strong>Tidak Disetujui</strong>
                    </div>
                    <div style="margin-top: 1.5px;">
                        &bull; Catatan Verifikator : <span class="sign-line">{{ $inspection?->second_eye_catatan ?: '-' }}</span><br>
                        &bull; Nama : <span class="sign-line">{{ $inspection?->second_eye_nama ?: ($shipment->allKaryawans()->count() > 1 ? $shipment->allKaryawans()[1]->nama : 'Supervisor Warehouse') }}</span><br>
                        &bull; Jabatan / Unit : <span class="sign-line">{{ $inspection?->second_eye_jabatan ?: 'Verifikator / SPV' }}</span><br>
                        &bull; Tanda Tangan & Tanggal : <span class="sign-line">{{ $inspection?->second_eye_tanggal ? $inspection->second_eye_tanggal->format('d/m/Y') : now()->format('d/m/Y') }}</span>
                    </div>
                </td>

                <!-- Column Right: D, E, F -->
                <td style="width: 50%;">
                    <!-- D. Sumber Bale -->
                    <div style="font-weight: bold; text-transform: uppercase;">D. Sumber Bale (&#10004;)</div>
                    @php $sb = $inspection?->sumber_bale ?? 'inspeksi_join_checking'; @endphp
                    <div style="margin-top: 1px; font-weight: bold; color: #000;">
                        <span class="check-box">{!! $sb === 'inspeksi_join_checking' ? '&#10004;' : '&nbsp;' !!}</span> Bale hasil inspeksi & join checking (FGW-TCS – QPD – PDP)<br>
                        <span class="check-box">{!! $sb === 'produksi_baru' ? '&#10004;' : '&nbsp;' !!}</span> Bale produksi baru &nbsp;
                        <span class="check-box">{!! $sb === 'lainnya' ? '&#10004;' : '&nbsp;' !!}</span> Lainnya{{ $sb === 'lainnya' ? ': ' . ($inspection?->sumber_bale_lainnya ?: '-') : '' }}
                    </div>

                    <!-- E. Lokasi Stagging -->
                    <div style="font-weight: bold; text-transform: uppercase; margin-top: 3px;">E. Lokasi Stagging (&#10004;)</div>
                    <div>
                        Bale dikumpulkan dalam satu lokasi stagging dengan 2 Rubber Cone:<br>
                        <span style="font-weight: bold; color: #000;">
                            <span class="check-box">{!! ($inspection?->stagging_2_rubber_cone ?? true) ? '&#10004;' : '&nbsp;' !!}</span> Ya &nbsp;&nbsp;
                            <span class="check-box">{!! !($inspection?->stagging_2_rubber_cone ?? true) ? '&#10004;' : '&nbsp;' !!}</span> Tidak
                        </span> &bull;
                        Lokasi : <span class="sign-line" style="min-width: 90px;">{{ $inspection?->lokasi_stagging ?: $shipment->warehouse_label }}</span>
                    </div>

                    <!-- F. Kondisi Loading -->
                    <div style="font-weight: bold; text-transform: uppercase; margin-top: 3px;">F. Kondisi Proses Pemuatan / Loading (&#10004;)</div>
                    @php
                        $cuaca = $inspection?->cuaca ?: ($shipment->cuaca ?: 'kering');
                        $waktu = $inspection?->waktu ?: ($shipment->waktu ?: \App\Models\Shipment::resolveShiftByTime());
                    @endphp
                    <div>
                        &bull; Cuaca : 
                        <span style="font-weight: bold; color: #000;">
                            <span class="check-box">{!! $cuaca === 'kering' ? '&#10004;' : '&nbsp;' !!}</span> Kering &nbsp;
                            <span class="check-box">{!! $cuaca === 'mendung' ? '&#10004;' : '&nbsp;' !!}</span> Mendung &nbsp;
                            <span class="check-box">{!! $cuaca === 'gerimis' ? '&#10004;' : '&nbsp;' !!}</span> Gerimis &nbsp;
                            <span class="check-box">{!! $cuaca === 'hujan' ? '&#10004;' : '&nbsp;' !!}</span> Hujan
                        </span><br>
                        &bull; Waktu :
                        <div style="margin-left: 8px; margin-top: 2.5px; font-size: 6pt; line-height: 1.38; font-weight: bold; color: #000;">
                            <div style="margin-bottom: 1.5px;">
                                <span style="display: inline-block; width: 115px; white-space: nowrap;"><span class="check-box">{!! $waktu === 'pagi' ? '&#10004;' : '&nbsp;' !!}</span> Pagi (06.30 - 11.59)</span>
                                <span style="display: inline-block; white-space: nowrap;"><span class="check-box">{!! $waktu === 'siang' ? '&#10004;' : '&nbsp;' !!}</span> Siang (12.00 - 17.00)</span>
                            </div>
                            <div>
                                <span style="display: inline-block; width: 115px; white-space: nowrap;"><span class="check-box">{!! $waktu === 'sore' ? '&#10004;' : '&nbsp;' !!}</span> Sore (17.01 - 20.00)</span>
                                <span style="display: inline-block; white-space: nowrap;"><span class="check-box">{!! $waktu === 'malam' ? '&#10004;' : '&nbsp;' !!}</span> Malam (20.01 - 06.29)</span>
                            </div>
                        </div>
                    </div>

                    <!-- Kesimpulan Akhir -->
                    <div class="conclusion-box" style="font-size: 6.7pt; margin-top: 3px; padding: 2.5px 5px; line-height: 1.26;">
                        <div style="font-weight: bold; text-transform: uppercase; margin-bottom: 1px;">Kesimpulan Akhir</div>
                        <div style="font-size: 6pt; color: #374151; margin-bottom: 1.5px;">
                            Berdasarkan hasil inspeksi &amp; verifikasi 4 eyes, seluruh bale dinyatakan (&#10004;):
                        </div>
                        @php $fin = $inspection?->kesimpulan_akhir ?? 'layak'; @endphp
                        <div style="color: #000;">
                            <span class="check-box">{!! $fin === 'layak' ? '&#10004;' : '&nbsp;' !!}</span> <strong>Layak untuk proses loading / stuffing</strong><br>
                            <span class="check-box">{!! $fin === 'layak_dengan_catatan' ? '&#10004;' : '&nbsp;' !!}</span> <strong>Layak dengan catatan (lihat bagian C.2)</strong><br>
                            <span class="check-box">{!! $fin === 'tidak_layak' ? '&#10004;' : '&nbsp;' !!}</span> <strong>Tidak layak (ditunda / diganti)</strong>
                        </div>
                    </div>
                </td>
            </tr>
        </table>
    </div>

</body>
</html>
