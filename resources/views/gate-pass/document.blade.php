@php
    $isPdf = $isPdf ?? false;

    $lenzingLogoBase64 = '';
    $logoCandidates = [
        public_path('images/Logo-lenzing.png'),
        public_path('Logo-lenzing.png'),
        base_path('Logo-lenzing.png'),
    ];
    foreach ($logoCandidates as $lp) {
        if (file_exists($lp)) {
            $lenzingLogoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($lp));
            break;
        }
    }

    $commodityKey = strtolower((string) ($gatePass?->commodity ?: ($shipment->jenis_produk ?: 'fiber')));
    $defaultPrefix = $commodityKey === 'sodium' ? 'S' : 'F';
    $defaultDigits = $commodityKey === 'sodium' ? 5 : 6;
    $prefix = $gatePass?->serial_prefix ?: \App\Models\SystemSetting::get("gate_pass_{$commodityKey}_prefix", $defaultPrefix);
    $digits = (int) \App\Models\SystemSetting::get("gate_pass_{$commodityKey}_digits", $defaultDigits);
    $numberStr = $gatePass?->serial_number
        ? str_pad((string) $gatePass->serial_number, max(1, $digits), '0', STR_PAD_LEFT)
        : 'DRAFT';

    $checklist = $gatePass?->checklist_items ?? $defaults['checklist_items'];
    $toVal = $gatePass?->to_recipient ?? $defaults['to_recipient'];
    $truckVal = $gatePass?->truck_no ?? $defaults['truck_no'];
    $driverVal = $gatePass?->driver_name ?? $defaults['driver_name'];
    $qtyVal = $gatePass?->qty ?? $defaults['qty'];
    $unitVal = $gatePass?->unit ?? $defaults['unit'];
    $descLines = $gatePass?->description_lines ?? $defaults['description_lines'];
    $purposeVal = $gatePass?->purpose ?? $defaults['purpose'];
    $remarksVal = $gatePass?->remarks ?? $defaults['remarks'];
    $remarksLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $remarksVal) ?: [])));

    // Minimal 12 baris tabel seperti form fisik Lenzing
    $totalRows = max(12, count($descLines));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SURAT JALAN / GATE PASS - {{ $gatePass?->gate_pass_no ?: ('Shipment #'.$shipment->id) }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm 11mm 10mm 11mm;
        }
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        body {
            font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
            font-size: 9pt;
            color: #111827;
            background: {{ $isPdf ? '#ffffff' : '#f1f5f9' }};
            margin: 0;
            padding: 0;
            line-height: 1.25;
        }
        .toolbar {
            background: #1e293b;
            color: #ffffff;
            padding: 10px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .toolbar-btn {
            display: inline-block;
            padding: 7px 14px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: bold;
            text-decoration: none;
            cursor: pointer;
            border: none;
        }
        .page-sheet {
            width: {{ $isPdf ? '100%' : '210mm' }};
            margin: {{ $isPdf ? '0' : '16px auto' }};
            background: #ffffff;
            padding: {{ $isPdf ? '0' : '10mm 11mm' }};
            {{ $isPdf ? '' : 'box-shadow: 0 4px 20px rgba(0,0,0,0.1);' }}
        }
        .top-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .top-table td {
            vertical-align: top;
        }
        .doc-heading {
            font-size: 15pt;
            font-weight: bold;
            letter-spacing: 0.4px;
            text-align: center;
            color: #111827;
        }
        .serial-row {
            text-align: center;
            margin-top: 6px;
        }
        .serial-prefix {
            font-size: 15pt;
            font-weight: bold;
            color: #15803d;
            margin-right: 18px;
        }
        .serial-num {
            font-size: 14pt;
            font-weight: bold;
            letter-spacing: 1px;
            color: #111827;
        }
        .info-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .info-grid td {
            vertical-align: top;
        }
        .field-line {
            border-bottom: 1px dashed #4b5563;
            padding: 2px 4px 2px 0;
            min-height: 17px;
            font-size: 9pt;
            font-weight: bold;
        }
        .factory-box {
            font-size: 7.5pt;
            line-height: 1.3;
        }
        .factory-label {
            font-weight: bold;
            width: 58px;
            display: inline-block;
            vertical-align: top;
        }
        .checklist-table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0 10px 0;
        }
        .checklist-table td {
            padding: 3px 4px;
            font-size: 8.5pt;
            vertical-align: middle;
        }
        .cb-box {
            display: inline-block;
            width: 15px;
            height: 15px;
            border: 1.2px solid #111827;
            text-align: center;
            line-height: 13px;
            font-size: 10pt;
            font-weight: bold;
            margin-right: 6px;
            vertical-align: middle;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .items-table th, .items-table td {
            border: 1px solid #111827;
            padding: 4px 6px;
            font-size: 8.8pt;
        }
        .items-table th {
            background-color: #f8fafc;
            font-weight: bold;
            text-align: center;
            font-size: 9pt;
        }
        .items-table td {
            height: 19px;
            vertical-align: middle;
        }
        .purpose-wrap {
            margin: 8px 0 10px 0;
            font-size: 9pt;
        }
        .sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .sig-table td {
            border: 1px solid #111827;
            width: 33.33%;
            height: 78px;
            vertical-align: top;
            padding: 4px 6px;
            font-size: 8pt;
            position: relative;
        }
        .sig-header {
            width: 100%;
            border-collapse: collapse;
        }
        .sig-header td {
            border: none !important;
            height: auto !important;
            padding: 0 !important;
            font-size: 7.8pt;
        }
        .sig-name-footer {
            margin-top: 38px;
            font-size: 7.5pt;
        }
        .stamp-wrap {
            margin-top: 3px;
            text-align: left;
        }
        .stamp-img {
            max-width: 100%;
            height: 54px;
            width: auto;
            display: block;
        }
        .footer-note-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 7pt;
            line-height: 1.3;
        }
        .footer-note-table td {
            vertical-align: top;
        }
        .form-code {
            font-size: 7.5pt;
            font-weight: bold;
            margin-top: 5px;
        }
        .head-office {
            font-size: 6.4pt;
            color: #374151;
            margin-top: 3px;
            line-height: 1.25;
        }
        @media print {
            body {
                background: #ffffff;
            }
            .no-print {
                display: none !important;
            }
            .page-sheet {
                width: 100%;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
        }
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
                <a href="{{ route('gate-pass.pdf', $shipment->id) }}" class="toolbar-btn" style="background:#dc2626; color:#ffffff;">Download PDF</a>
            </div>
        </div>
    @endif

    <div class="page-sheet">

        <!-- Header: Logo + Title + Serial -->
        <table class="top-table">
            <tr>
                <td style="width: 34%;">
                    @if($lenzingLogoBase64)
                        <img src="{{ $lenzingLogoBase64 }}" style="height: 44px; width: auto;" alt="Lenzing">
                    @else
                        <div style="font-size: 20pt; font-weight: bold; color: #111827; border-left: 3px solid #16a34a; padding-left: 6px;">Lenzing</div>
                        <div style="font-size: 7.5pt; color: #374151; padding-left: 9px;">Innovative by nature</div>
                    @endif
                </td>
                <td style="width: 66%; padding-top: 6px;">
                    <div class="doc-heading">SURAT JALAN / GATE PASS</div>
                    <div class="serial-row">
                        <span class="serial-prefix">{{ $prefix }}</span>
                        <span class="serial-num">{{ $numberStr }}</span>
                    </div>
                </td>
            </tr>
        </table>

        <!-- Info Header: To, Truck, Driver + Factory Info -->
        <table class="info-grid">
            <tr>
                <td style="width: 55%; padding-right: 18px;">
                    <table style="width:100%; border-collapse:collapse;">
                        <tr>
                            <td style="width: 96px; padding-top: 3px; font-size: 9pt;">To :</td>
                            <td>
                                <div class="field-line">{{ $toVal }}</div>
                                <div class="field-line">&nbsp;</div>
                            </td>
                        </tr>
                        <tr>
                            <td style="padding-top: 8px; font-size: 9pt;">Truck / Car No. :</td>
                            <td style="padding-top: 6px;">
                                <div class="field-line">{{ $truckVal }}</div>
                            </td>
                        </tr>
                        <tr>
                            <td style="padding-top: 8px; font-size: 9pt;">Name of Driver :</td>
                            <td style="padding-top: 6px;">
                                <div class="field-line">{{ $driverVal }}</div>
                            </td>
                        </tr>
                    </table>
                </td>
                <td style="width: 45%; padding-top: 2px;">
                    <table class="factory-box" style="width:100%; border-collapse:collapse;">
                        <tr>
                            <td style="width: 60px; font-weight: bold; vertical-align: top;">FACTORY</td>
                            <td style="border-left: 1px solid #111827; padding-left: 8px;">
                                PT. South Pacific Viscose<br>
                                Desa Cicadas, Purwakarta 41101<br>
                                West Java - Indonesia,<br>
                                P.O. BOX 11 PWK<br>
                                www.lenzing.com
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

        <!-- 7 Checklist Categories -->
        <table class="checklist-table">
            <tr>
                <td style="width: 25%;">
                    <span class="cb-box">{!! in_array('spv_material', (array)$checklist, true) ? '&#10003;' : '&nbsp;' !!}</span>SPV Material
                </td>
                <td style="width: 25%;">
                    <span class="cb-box">{!! in_array('contractor_material', (array)$checklist, true) ? '&#10003;' : '&nbsp;' !!}</span>Contractor Material
                </td>
                <td style="width: 25%;">
                    <span class="cb-box">{!! in_array('spv_equipment', (array)$checklist, true) ? '&#10003;' : '&nbsp;' !!}</span>SPV Equipment
                </td>
                <td style="width: 25%;">
                    <span class="cb-box">{!! in_array('contractor_equipment', (array)$checklist, true) ? '&#10003;' : '&nbsp;' !!}</span>Contractor Equipment
                </td>
            </tr>
            <tr>
                <td colspan="4" style="padding-top: 4px;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="width: 33%;">
                                <span class="cb-box">{!! in_array('returnable_material', (array)$checklist, true) ? '&#10003;' : '&nbsp;' !!}</span>Returnable Material
                            </td>
                            <td style="width: 34%;">
                                <span class="cb-box">{!! in_array('non_returnable_material', (array)$checklist, true) ? '&#10003;' : '&nbsp;' !!}</span>Non-returnable Material
                            </td>
                            <td style="width: 33%;">
                                <span class="cb-box">{!! in_array('personal_belonging', (array)$checklist, true) ? '&#10003;' : '&nbsp;' !!}</span>Personal Belonging
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <!-- Items Table -->
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 10%;">Qty</th>
                    <th style="width: 11%;">Unit</th>
                    <th style="width: 49%;">Description</th>
                    <th style="width: 30%;">Remarks</th>
                </tr>
            </thead>
            <tbody>
                @for($i = 0; $i < $totalRows; $i++)
                    <tr>
                        <td style="text-align: center; font-weight: bold;">{{ $i === 0 && $qtyVal !== null ? $qtyVal : '' }}</td>
                        <td style="text-align: center; font-weight: bold;">{{ $i === 0 ? $unitVal : '' }}</td>
                        <td style="font-weight: bold;">{{ $descLines[$i] ?? '' }}</td>
                        <td>{{ $remarksLines[$i] ?? '' }}</td>
                    </tr>
                @endfor
            </tbody>
        </table>

        <!-- Purpose -->
        <div class="purpose-wrap">
            <table style="width:100%; border-collapse:collapse;">
                <tr>
                    <td style="width: 65px; font-weight: bold;">Purpose:</td>
                    <td style="border-bottom: 1px solid #111827; padding-left: 8px; font-weight: bold;">{{ $purposeVal }}</td>
                </tr>
            </table>
        </div>

        <!-- Signature Grid (2x3) -->
        <table class="sig-table">
            <tr>
                <td>
                    <table class="sig-header">
                        <tr>
                            <td>Requested by</td>
                            <td style="text-align:right; padding-right:24px;">Date</td>
                        </tr>
                    </table>
                    <div class="sig-name-footer">Name</div>
                </td>
                <td>
                    <table class="sig-header">
                        <tr>
                            <td>Issued by</td>
                            <td style="text-align:right; padding-right:24px;">Date</td>
                        </tr>
                    </table>
                    <div class="sig-name-footer">Name</div>
                </td>
                <td>
                    <table class="sig-header">
                        <tr>
                            <td>Carrier</td>
                        </tr>
                    </table>
                </td>
            </tr>
            <tr>
                <!-- Authorized by: Manager Barcode Approval Stamp -->
                <td style="padding: 4px 6px;">
                    <table class="sig-header">
                        <tr>
                            <td style="font-weight: bold;">Authorized by</td>
                            <td style="text-align:right; font-size:7pt;">Date<br>Time</td>
                        </tr>
                    </table>
                    @if($gatePass && $gatePass->isApproved() && $stampDataUri)
                        <div class="stamp-wrap">
                            <img src="{{ $stampDataUri }}" class="stamp-img" alt="QR Approval Stamp">
                        </div>
                    @else
                        <div style="margin-top: 22px; font-size: 7.5pt; color: #9ca3af; font-style: italic;">(Menunggu QR Approval Manager)</div>
                        <div class="sig-name-footer" style="margin-top: 12px;">Name</div>
                    @endif
                </td>
                <td>
                    <table class="sig-header">
                        <tr>
                            <td>Security checked by</td>
                            <td style="text-align:right;">Date<br>Time</td>
                        </tr>
                    </table>
                    <div class="sig-name-footer" style="margin-top: 32px;">Name</div>
                </td>
                <td>
                    <table class="sig-header">
                        <tr>
                            <td>Vendor recipient</td>
                            <td style="text-align:right;">Date<br>Time</td>
                        </tr>
                    </table>
                    <div class="sig-name-footer" style="margin-top: 32px;">Name</div>
                </td>
            </tr>
        </table>

        <!-- Footer Distribution & Notes -->
        <table class="footer-note-table">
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

        <div class="form-code">SPV-QMS-MA-01-F3-10 Rev (C)</div>
        <div class="head-office">
            HEAD OFFICE : Sampoerna Strategic Square, South Tower, 22nd Floor, Jl. Jend. Sudirman Kav. 45-46 Jakarta 12930, Indonesia, PHONE : +62-21 5771630, FAX : +62-21 5771640<br>
            FACTORY &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: Kampung Ciroyom, Desa Cicadas, kec. Babakan Cikao, Purwakarta 41101, Jawa Barat, Indonesia, PHONE : 62-264-200636, 201414, FAX : 62-264-200738
        </div>

    </div>
</body>
</html>
