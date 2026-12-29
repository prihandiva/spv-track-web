<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Berita Acara Unloading &amp; BondedZone - {{ $entry->plate_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; line-height: 1.45; }
        .header { border-bottom: 2px solid #0d5950; padding-bottom: 8px; margin-bottom: 12px; }
        .title { font-size: 15px; font-weight: bold; color: #0d5950; margin: 0; }
        .sub { font-size: 9.5px; color: #64748b; margin: 2px 0 0; }
        .section-title { font-size: 11px; font-weight: bold; color: #1a3c6e; text-transform: uppercase; margin: 14px 0 6px; border-left: 3px solid #1a3c6e; padding-left: 6px; }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.meta td { padding: 5px 7px; border: 1px solid #cbd5e1; vertical-align: top; }
        table.meta td.lbl { width: 22%; background: #f8fafc; font-weight: bold; color: #475569; }
        table.meta td.val { width: 28%; }
        .badge { display: inline-block; padding: 2px 7px; border-radius: 999px; font-weight: bold; font-size: 9px; border: 1px solid #cbd5e1; }
        .badge-approved { background: #d1fae5; color: #065f46; border-color: #6ee7b7; }
        .badge-pending { background: #fee2e2; color: #991b1b; border-color: #fca5a5; }
        .badge-rejected { background: #0f172a; color: #ffffff; border-color: #0f172a; }
        .badge-review { background: #f1f5f9; color: #334155; border-color: #cbd5e1; }
        .photo-card { width: 100%; border: 1px solid #cbd5e1; border-radius: 4px; margin-bottom: 12px; page-break-inside: avoid; break-inside: avoid; }
        .photo-lbl { background: #f1f5f9; border-bottom: 1px solid #cbd5e1; padding: 6px 10px; font-size: 10px; font-weight: bold; color: #1a3c6e; }
        .photo-box { padding: 8px; text-align: center; background: #ffffff; }
        .photo-footer { background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 5px 10px; font-size: 8.5px; color: #475569; }
        .photo-img { max-width: 100%; max-height: 360px; width: auto; height: auto; display: inline-block; border-radius: 3px; }
        .mono { font-family: DejaVu Sans Mono, monospace; }
    </style>
</head>
<body>
    <div class="header">
        <p class="title">BERITA ACARA UNLOADING &amp; APPROVAL BONDEDZONE</p>
        <p class="sub">PT. South Pacific Viscose &bull; Dicetak: {{ now('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</p>
    </div>

    <div class="section-title">1. Identitas Kendaraan &amp; Weighbridge</div>
    <table class="meta">
        <tr>
            <td class="lbl">No. Polisi</td>
            <td class="val mono"><strong>{{ $entry->plate_number }}</strong></td>
            <td class="lbl">No. Antri</td>
            <td class="val mono">#{{ $entry->no_antri_timbang ?: '-' }}</td>
        </tr>
        <tr>
            <td class="lbl">Driver / KTP</td>
            <td class="val">
                @if($entry->hasReplacedDriver())
                    <strong style="color:#065f46">{{ $entry->driver_name }} (Pengganti)</strong> ({{ $entry->driver_ktp ?: '-' }})<br>
                    <span style="color:#be123c; font-size:8.5px">Ex-Driver (Banned): {{ $entry->original_driver_name }} ({{ $entry->original_driver_ktp ?: '-' }})</span>
                @elseif($entry->hasPendingDriverReplacement())
                    <strong style="color:#be123c">{{ $entry->driver_name }} (BANNED)</strong> ({{ $entry->driver_ktp ?: '-' }})
                @else
                    {{ $entry->driver_name }} ({{ $entry->driver_ktp ?: '-' }})
                @endif
            </td>
            <td class="lbl">Transporter</td>
            <td class="val">{{ $entry->transporter_name ?: '-' }}</td>
        </tr>
        <tr>
            <td class="lbl">Jenis Barang</td>
            <td class="val"><strong>{{ $entry->goods_type }}</strong></td>
            <td class="lbl">Supplier</td>
            <td class="val">{{ $entry->supplier_customer ?: '-' }}</td>
        </tr>
        <tr>
            <td class="lbl">Check-In Gate</td>
            <td class="val mono">{{ $entry->checked_in_at?->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-' }}</td>
            <td class="lbl">Check-Out Gate</td>
            <td class="val mono">{{ $entry->checked_out_at?->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? 'Belum Check-Out' }}</td>
        </tr>
        <tr>
            <td class="lbl">Timbang In (WB)</td>
            <td class="val mono">{{ $entry->requiresWeighBridgeTicket() ? ($entry->wb_in_at?->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? 'Belum') : 'Bebas WB' }}</td>
            <td class="lbl">Timbang Out (WB)</td>
            <td class="val mono">{{ $entry->requiresWeighBridgeTicket() ? ($entry->wb_out_at?->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? 'Belum') : 'Bebas WB' }}</td>
        </tr>
    </table>

    <div class="section-title">2. Data Unloading &amp; Keputusan BondedZone</div>
    @php
        $badgeClass = match($inbound->bonded_status) {
            \App\Models\InboundEntry::BONDED_APPROVED => 'badge-approved',
            \App\Models\InboundEntry::BONDED_PENDING => 'badge-pending',
            \App\Models\InboundEntry::BONDED_REJECTED => 'badge-rejected',
            default => 'badge-review',
        };
    @endphp
    <table class="meta">
        <tr>
            <td class="lbl">No. PO</td>
            <td class="val mono">{{ $inbound->po_number ?: '-' }}</td>
            <td class="lbl">No. Surat Jalan</td>
            <td class="val mono"><strong>{{ $inbound->surat_jalan_no }}</strong></td>
        </tr>
        <tr>
            <td class="lbl">Quantity</td>
            <td class="val"><strong>{{ $inbound->quantity }}</strong></td>
            <td class="lbl">Operator Unloading</td>
            <td class="val">{{ $inbound->operator?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td class="lbl">Status BondedZone</td>
            <td class="val"><span class="badge {{ $badgeClass }}">{{ $inbound->bonded_meta['label'] }}</span></td>
            <td class="lbl">Reviewer BondedZone</td>
            <td class="val">{{ $inbound->bondedUser?->name ?? '-' }} {{ $inbound->bonded_at ? '('.$inbound->bonded_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i').')' : '' }}</td>
        </tr>
        @if($inbound->bonded_reason || $inbound->notes)
            <tr>
                <td class="lbl">Alasan BondedZone</td>
                <td class="val">{{ $inbound->bonded_reason ?: '-' }}</td>
                <td class="lbl">Catatan Operator</td>
                <td class="val">{{ $inbound->notes ?: '-' }}</td>
            </tr>
        @endif
    </table>

    <div class="section-title">3. Lampiran Foto Dokumentasi</div>
    @foreach($photoData as $photo)
        <div class="photo-card">
            <div class="photo-lbl">{{ $photo['label'] }}</div>
            <div class="photo-box">
                @if($photo['data_uri'])
                    <img src="{{ $photo['data_uri'] }}" class="photo-img" alt="{{ $photo['label'] }}">
                @else
                    <p style="color:#94a3b8; font-size:9px; padding:18px 0;">Foto tidak tersedia</p>
                @endif
            </div>
            <div class="photo-footer">
                Waktu Stempel Server: <strong>{{ ($inbound->updated_at ?? $inbound->created_at)?->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') ?? '-' }} WIB</strong>
            </div>
        </div>
    @endforeach
</body>
</html>
