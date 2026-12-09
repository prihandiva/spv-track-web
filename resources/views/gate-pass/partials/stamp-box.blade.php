@php
    /** @var array $stampData */
@endphp
<div style="border: 1px solid #059669; border-left: 2.5px solid #059669; background-color: #f0fdf4; padding: 1.5px 2.5px; margin-top: 1px; border-radius: 2px;">
    <table style="width: 100%; border-collapse: collapse; border: none;">
        <tr>
            <td style="width: 15mm; vertical-align: top; padding: 0 3px 0 0; border: none !important; height: auto !important;">
                <img src="{{ $stampData['qr_data_uri'] }}"
                     alt="QR Verifikasi {{ $stampData['short_token'] }}"
                     style="width: 14.5mm; height: 14.5mm; display: block; background: #ffffff; border: 0.5px solid #d1fae5;">
            </td>
            <td style="vertical-align: top; padding: 0; border: none !important; height: auto !important; font-family: 'DejaVu Sans', Arial, sans-serif; line-height: 1.08; color: #111827;">
                <div style="font-size: 4.9pt; color: #047857; font-weight: bold; margin-bottom: 0.5px;">
                    <span style="display: inline-block; background: #059669; color: #ffffff; padding: 0 2px; border-radius: 2px; font-size: 4.8pt;">&#10003;</span>
                    Signed by
                </div>
                <div style="font-size: 5.8pt; font-weight: bold; color: #064e3b; text-transform: uppercase;">
                    {{ $stampData['signer_name'] }}
                </div>
                <div style="font-size: 4.7pt; color: #374151;">
                    {{ $stampData['signer_position'] }} &bull; {{ $stampData['signer_department'] }}
                </div>
                <div style="font-size: 4.7pt; color: #4b5563;">
                    NIK: {{ $stampData['signer_nik'] }} &bull; {{ $stampData['approved_at_wib'] }}
                </div>
                <div style="font-size: 4.7pt; font-family: monospace; color: #065f46; font-weight: bold;">
                    {{ $stampData['document_number'] }} &bull; ID: {{ $stampData['short_token'] }}
                </div>
                @if(! empty($stampData['ttd_data_uri']))
                    <div style="margin-top: 1px; border-top: 0.5px dashed #a7f3d0; padding-top: 1px;">
                        <img src="{{ $stampData['ttd_data_uri'] }}"
                             alt="TTD {{ $stampData['signer_name'] }}"
                             style="max-height: 11px; max-width: 75px; width: auto; height: auto; display: block;">
                    </div>
                @endif
            </td>
        </tr>
    </table>
</div>
