@php
    $gp = $gatePass ?? $shipment->resolvedGatePass();
    $gpBp = $bp ?? (($gp) ? $gp->branding : ($shipment->branding ?? ($brandingProfile ?? \App\Services\BrandingService::active())));
    $gpLogoBase64 = $gpBp->logo_base64;
    $gpCompanyName = $gpBp->company_name;
    $gpMotherName = $gpBp->mother_company_name;
    $gpTagline = $gpBp->company_tagline ?: '';
    $gpAddress = $gpBp->company_address ?: 'Desa Cicadas, Purwakarta 41101';
    $gpWebsite = $gpBp->company_website ?: '';
    $gpPhone = $gpBp->company_phone ?: '62-264-200636, 201414';
    $gpLogoPdfH = (int) ($gpBp->logo_max_height_pdf ?: 42);

    $gpCommodityKey = strtolower((string) ($gp?->commodity ?: ($shipment->jenis_produk ?: 'fiber')));
    $gpDefaultPrefix = match ($gpCommodityKey) {
        'sodium' => 'S',
        'yarn' => 'Y',
        'sliver' => 'SL',
        default => 'F',
    };
    $gpDefaultDigits = $gpCommodityKey === 'sodium' ? 5 : 6;
    $gpPrefix = $gp?->serial_prefix ?: \App\Models\SystemSetting::get("gate_pass_{$gpCommodityKey}_prefix", $gpDefaultPrefix);
    $gpDigits = (int) \App\Models\SystemSetting::get("gate_pass_{$gpCommodityKey}_digits", $gpDefaultDigits);
    $gpNumberStr = $gp?->serial_number
        ? str_pad((string) $gp->serial_number, max(1, $gpDigits), '0', STR_PAD_LEFT)
        : 'DRAFT';

    $gpDefaults = $defaults ?? [];
    $gpChecklist = $gp?->checklist_items ?? ($gpDefaults['checklist_items'] ?? []);
    $gpToVal = $gp?->to_recipient ?? ($gpDefaults['to_recipient'] ?? '');
    $gpTruckVal = $gp?->truck_no ?? ($gpDefaults['truck_no'] ?? '');
    $gpDriverVal = $gp?->driver_name ?? ($gpDefaults['driver_name'] ?? '');
    $gpQtyVal = $gp?->qty ?? ($gpDefaults['qty'] ?? null);
    $gpUnitVal = $gp?->unit ?? ($gpDefaults['unit'] ?? '');
    $gpDescLines = array_values((array) ($gp?->description_lines ?? ($gpDefaults['description_lines'] ?? [])));
    $gpPurposeVal = $gp?->purpose ?? ($gpDefaults['purpose'] ?? '');
    $gpRemarksVal = $gp?->remarks ?? ($gpDefaults['remarks'] ?? '');
    $gpRemarksLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $gpRemarksVal) ?: [])));

    // Minimal 12 baris tabel seperti form fisik Lenzing
    $gpTotalRows = max(12, count($gpDescLines), count($gpRemarksLines));
    $gpItemRowStyle = $gpTotalRows > 13 ? 'height: 16px; padding: 1.5px 6px; font-size: 7.8pt;' : 'height: 22.5px;';

    $gpEmkl = trim((string) ($shipment->agen_forwarding ?: ''));
    $gpDriver = trim((string) ($gpDriverVal ?: ($shipment->nama_sopir ?: '')));
    $gpAllStamps = $allStamps ?? [];
    $gpFallbackStampUri = $stampDataUri ?? ($gatePassStampDataUri ?? null);
@endphp
<div class="gp-sheet">

    <!-- Header: Logo + Title + Serial -->
    <table class="gp-top-table">
        <tr>
            <td style="width: 36%; vertical-align: middle; padding-right: 10px; word-wrap: break-word; overflow-wrap: break-word;">
                @if($gpLogoBase64)
                    <img src="{{ $gpLogoBase64 }}" style="max-height: {{ $gpLogoPdfH }}px; max-width: 145px; width: auto; height: auto; display: inline-block;" alt="{{ $gpMotherName }}">
                @else
                    <div style="font-size: 14pt; font-weight: bold; color: #111827; border-left: 3px solid #16a34a; padding-left: 6px; line-height: 1.15; word-wrap: break-word;">{{ $gpMotherName }}</div>
                    @if($gpTagline)
                        <div style="font-size: 7.5pt; color: #374151; padding-left: 9px;">{{ $gpTagline }}</div>
                    @endif
                @endif
            </td>
            <td style="width: 64%; padding-top: 4px; vertical-align: middle;">
                <div class="gp-doc-heading">SURAT JALAN / GATE PASS</div>
                <div class="gp-serial-row">
                    <span class="gp-serial-prefix">{{ $gpPrefix }}</span>
                    <span class="gp-serial-num">{{ $gpNumberStr }}</span>
                </div>
            </td>
        </tr>
    </table>

    <!-- Info Header: To, Truck, Driver + Factory Info -->
    <table class="gp-info-grid">
        <tr>
            <td style="width: 56%; padding-right: 16px;">
                <table style="width:100%; border-collapse:collapse;">
                    <tr>
                        <td class="gp-info-label" style="padding-top: 2px;">To :</td>
                        <td>
                            <div class="gp-field-line">{{ $gpToVal }}</div>
                            @if(mb_strlen((string) $gpToVal) < 55)
                                <div class="gp-field-line">&nbsp;</div>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="gp-info-label" style="padding-top: 6px;">Truck / Car No. :</td>
                        <td style="padding-top: 5px;">
                            <div class="gp-field-line">{{ $gpTruckVal }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td class="gp-info-label" style="padding-top: 6px;">Name of Driver :</td>
                        <td style="padding-top: 5px;">
                            <div class="gp-field-line">{{ $gpDriverVal }}</div>
                        </td>
                    </tr>
                </table>
            </td>
            <td style="width: 44%; padding-top: 2px;">
                <table class="gp-factory-box" style="width:100%; border-collapse:collapse;">
                    <tr>
                        <td style="width: 60px; font-weight: bold; vertical-align: top;">FACTORY</td>
                        <td style="border-left: 1px solid #111827; padding-left: 8px; word-wrap: break-word;">
                            {{ $gpCompanyName }}<br>
                            {{ $gpAddress }}
                            @if($gpWebsite)<br>{{ preg_replace('#^https?://#', '', $gpWebsite) }}@endif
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
    <table class="gp-checklist-table">
        <tr>
            <td style="width: 25%;">
                <span class="gp-cb-box">{!! in_array('spv_material', (array)$gpChecklist, true) ? '&#10003;' : '&nbsp;' !!}</span>SPV Material
            </td>
            <td style="width: 25%;">
                <span class="gp-cb-box">{!! in_array('contractor_material', (array)$gpChecklist, true) ? '&#10003;' : '&nbsp;' !!}</span>Contractor Material
            </td>
            <td style="width: 25%;">
                <span class="gp-cb-box">{!! in_array('spv_equipment', (array)$gpChecklist, true) ? '&#10003;' : '&nbsp;' !!}</span>SPV Equipment
            </td>
            <td style="width: 25%;">
                <span class="gp-cb-box">{!! in_array('contractor_equipment', (array)$gpChecklist, true) ? '&#10003;' : '&nbsp;' !!}</span>Contractor Equipment
            </td>
        </tr>
        <tr>
            <td colspan="4" style="padding-top: 4px;">
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="width: 33%;">
                            <span class="gp-cb-box">{!! in_array('returnable_material', (array)$gpChecklist, true) ? '&#10003;' : '&nbsp;' !!}</span>Returnable Material
                        </td>
                        <td style="width: 34%;">
                            <span class="gp-cb-box">{!! in_array('non_returnable_material', (array)$gpChecklist, true) ? '&#10003;' : '&nbsp;' !!}</span>Non-returnable Material
                        </td>
                        <td style="width: 33%;">
                            <span class="gp-cb-box">{!! in_array('personal_belonging', (array)$gpChecklist, true) ? '&#10003;' : '&nbsp;' !!}</span>Personal Belonging
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- Items Table -->
    <table class="gp-items-table">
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
                    <td style="text-align: center; font-weight: bold; {{ $gpItemRowStyle }}">{{ $gi === 0 && $gpQtyVal !== null ? $gpQtyVal : '' }}</td>
                    <td style="text-align: center; font-weight: bold; {{ $gpItemRowStyle }}">{{ $gi === 0 ? $gpUnitVal : '' }}</td>
                    <td style="font-weight: bold; {{ $gpItemRowStyle }}">{{ $gpDescLines[$gi] ?? '' }}</td>
                    <td style="{{ $gpItemRowStyle }}">{{ $gpRemarksLines[$gi] ?? '' }}</td>
                </tr>
            @endfor
        </tbody>
    </table>

    <div class="gp-bottom-block">
        <!-- Purpose -->
        <div class="gp-purpose-wrap">
            <table style="width:100%; border-collapse:collapse;">
                <tr>
                    <td style="width: 65px; font-weight: bold;">Purpose:</td>
                    <td style="border-bottom: 1px solid #111827; padding-left: 8px; font-weight: bold;">{{ $gpPurposeVal }}</td>
                </tr>
            </table>
        </div>

        <!-- Signature Grid (2x3: Issued by -> Authorized by -> Carrier | Acknowledge by -> Security checked by -> Vendor recipient) -->
        <table class="gp-sig-table">
            <tr>
                <td style="padding: 4px 6px;">
                    <table class="gp-sig-header">
                        <tr>
                            <td style="font-weight: bold;">Issued by</td>
                            <td style="text-align:right; padding-right:12px;">Date</td>
                        </tr>
                    </table>
                    @if(! empty($gpAllStamps['requested_issued']))
                        @include('gate-pass.partials.stamp-box', ['stampData' => $gpAllStamps['requested_issued']])
                    @else
                        <div style="margin-top: 14px; font-size: 7pt; color: #9ca3af; font-style: italic;">(Menunggu TTD Supervisor)</div>
                        <div class="gp-sig-name-footer" style="margin-top: 8px;">Name</div>
                    @endif
                </td>
                <!-- Authorized by: Manager Barcode Approval Stamp -->
                <td style="padding: 4px 6px;">
                    <table class="gp-sig-header">
                        <tr>
                            <td style="font-weight: bold;">Authorized by</td>
                            <td style="text-align:right; font-size:7pt;">Date<br>Time</td>
                        </tr>
                    </table>
                    @if(! empty($gpAllStamps['authorized_by']))
                        @include('gate-pass.partials.stamp-box', ['stampData' => $gpAllStamps['authorized_by']])
                    @elseif($gp && $gp->isApproved() && $gpFallbackStampUri)
                        <div class="gp-stamp-wrap">
                            <img src="{{ $gpFallbackStampUri }}" class="gp-stamp-img" alt="QR Approval Stamp">
                        </div>
                    @else
                        <div style="margin-top: 14px; font-size: 7pt; color: #9ca3af; font-style: italic;">(Menunggu QR Approval Manager)</div>
                        <div class="gp-sig-name-footer" style="margin-top: 8px;">Name</div>
                    @endif
                </td>
                <td>
                    <table class="gp-sig-header">
                        <tr>
                            <td>Carrier</td>
                        </tr>
                    </table>
                    <div style="margin-top: 8px; font-size: 7.4pt; color: #374151;">Vendor :</div>
                    <div style="margin-top: 3px; font-size: 8.2pt; font-weight: bold; color: #111827; line-height: 1.25; word-wrap: break-word;">
                        {{ $gpEmkl !== '' ? $gpEmkl : '-' }}
                    </div>
                </td>
            </tr>
            <tr>
                <!-- Acknowledge by: BondedZone -->
                <td style="padding: 4px 6px;">
                    <table class="gp-sig-header">
                        <tr>
                            <td style="font-weight: bold;">Acknowledge by</td>
                            <td style="text-align:right; font-size:7pt;">Date<br>Time</td>
                        </tr>
                    </table>
                    @if(! empty($gpAllStamps['acknowledge_by']))
                        @include('gate-pass.partials.stamp-box', ['stampData' => $gpAllStamps['acknowledge_by']])
                    @else
                        <div style="margin-top: 24px; font-size: 7.2pt; color: #9ca3af; font-style: italic;">(Menunggu TTD BondedZone)</div>
                        <div class="gp-sig-name-footer" style="margin-top: 10px;">Name</div>
                    @endif
                </td>
                <td style="padding: 4px 6px;">
                    <table class="gp-sig-header">
                        <tr>
                            <td style="font-weight: bold;">Security checked by</td>
                            <td style="text-align:right; font-size:7pt;">Date<br>Time</td>
                        </tr>
                    </table>
                    @if(! empty($gpAllStamps['security_checked']))
                        @include('gate-pass.partials.stamp-box', ['stampData' => $gpAllStamps['security_checked']])
                    @else
                        <div style="margin-top: 24px; font-size: 7.2pt; color: #9ca3af; font-style: italic;">(Menunggu TTD Security)</div>
                        <div class="gp-sig-name-footer" style="margin-top: 10px;">Name</div>
                    @endif
                </td>
                <td>
                    <table class="gp-sig-header">
                        <tr>
                            <td>Vendor recipient</td>
                            <td style="text-align:right;">Date<br>Time</td>
                        </tr>
                    </table>
                    <div class="gp-sig-name-footer" style="margin-top: 35px;">Name : <strong style="color: #111827;">{{ $gpDriver !== '' ? $gpDriver : '-' }}</strong></div>
                </td>
            </tr>
        </table>

        <!-- Footer Distribution & Notes -->
        <table class="gp-footer-note-table">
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

        <div class="gp-form-code">SPV-QMS-MA-01-F3-10 Rev (C)</div>
        <div class="gp-head-office">
            HEAD OFFICE : Sampoerna Strategic Square, South Tower, 22nd Floor, Jl. Jend. Sudirman Kav. 45-46 Jakarta 12930, Indonesia, PHONE : +62-21 5771630, FAX : +62-21 5771640<br>
            FACTORY &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: {{ $gpAddress }}@if($gpPhone), PHONE : {{ $gpPhone }}@endif
        </div>
    </div>

</div>
