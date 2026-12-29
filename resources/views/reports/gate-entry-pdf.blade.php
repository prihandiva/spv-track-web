<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Gate Entry (Pos Security)</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 8.5px; color: #1e293b; }
        .header { border-bottom: 2px solid #1a3c6e; padding-bottom: 8px; margin-bottom: 10px; }
        .title { font-size: 14px; font-weight: bold; color: #1a3c6e; margin: 0; }
        .sub { font-size: 9px; color: #64748b; margin: 2px 0 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th { background: #1a3c6e; color: #ffffff; text-align: left; padding: 5px 4px; font-size: 8px; border: 1px solid #1a3c6e; }
        td { padding: 4px; border: 1px solid #cbd5e1; vertical-align: top; }
        tr:nth-child(even) td { background: #f8fafc; }
        .badge { display: inline-block; padding: 1px 4px; border-radius: 3px; font-weight: bold; font-size: 7.5px; background: #e2e8f0; }
        .mono { font-family: DejaVu Sans Mono, monospace; }
    </style>
</head>
<body>
    <div class="header">
        <p class="title">LAPORAN GATE ENTRY (POS SECURITY) — PT. SOUTH PACIFIC VISCOSE</p>
        <p class="sub">Dicetak: {{ now('Asia/Jakarta')->format('d/m/Y H:i') }} WIB &bull; Total Armada: {{ $entries->count() }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:4%">Antri</th>
                <th style="width:9%">Masuk / Shift</th>
                <th style="width:9%">Keluar</th>
                <th style="width:10%">Nopol &amp; Dokumen</th>
                <th style="width:13%">Driver &amp; KTP</th>
                <th style="width:11%">Dept / Tujuan</th>
                <th style="width:12%">Jenis Barang</th>
                <th style="width:13%">Transporter / Supp-Cust</th>
                <th style="width:9%">WB In / Out</th>
                <th style="width:10%">Status &amp; Durasi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($entries as $e)
                @php
                    $inAt = $e->checked_in_at?->copy()->timezone('Asia/Jakarta');
                    $outAt = $e->checked_out_at?->copy()->timezone('Asia/Jakarta');
                    $wbIn = $e->wb_in_at?->copy()->timezone('Asia/Jakarta');
                    $wbOut = $e->wb_out_at?->copy()->timezone('Asia/Jakarta');
                @endphp
                <tr>
                    <td class="mono">#{{ $e->no_antri_timbang ?: '-' }}</td>
                    <td>{{ $inAt?->format('d/m/y H:i') ?? '-' }}<br><span class="badge">{{ $e->shift }}</span></td>
                    <td>{{ $outAt?->format('d/m/y H:i') ?? '-' }}</td>
                    <td class="mono"><strong>{{ $e->plate_number }}</strong><br>{{ $e->shipment_group ?: ($e->document_no ?: '-') }}</td>
                    <td>
                        @if($e->hasReplacedDriver())
                            <strong style="color:#065f46">{{ $e->driver_name }} (Pengganti)</strong><br>
                            <span style="color:#be123c; font-size:7.5px">Ex-Driver (Banned): {{ $e->original_driver_name }}</span><br>
                        @elseif($e->hasPendingDriverReplacement())
                            <strong style="color:#be123c">{{ $e->driver_name }} (BANNED)</strong><br>
                        @else
                            <strong>{{ $e->driver_name }}</strong><br>
                        @endif
                        KTP: {{ $e->driver_ktp ?: '-' }}
                    </td>
                    <td><strong>{{ $e->user_category }}</strong><br>{{ $e->purpose }}</td>
                    <td>{{ $e->goods_type }}</td>
                    <td>{{ $e->transporter_name ?: '-' }}<br><span style="color:#475569">{{ $e->supplier_customer ?: '-' }}</span></td>
                    <td class="mono">
                        @if(! $e->requiresWeighBridgeTicket())
                            Bebas WB
                        @else
                            In: {{ $wbIn?->format('H:i') ?? '-' }}<br>Out: {{ $wbOut?->format('H:i') ?? '-' }}
                        @endif
                    </td>
                    <td><strong>{{ $e->status_meta['label'] ?? $e->status }}</strong><br>{{ $e->dwelling_formatted }}</td>
                </tr>
            @empty
                <tr><td colspan="10" style="text-align:center; padding:16px;">Tidak ada data Gate Entry.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
