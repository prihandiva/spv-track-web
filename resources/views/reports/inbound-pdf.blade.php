<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Inbound (Unloading RM &amp; BondedZone)</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 8.5px; color: #1e293b; }
        .header { border-bottom: 2px solid #0d5950; padding-bottom: 8px; margin-bottom: 10px; }
        .title { font-size: 14px; font-weight: bold; color: #0d5950; margin: 0; }
        .sub { font-size: 9px; color: #64748b; margin: 2px 0 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th { background: #0d5950; color: #ffffff; text-align: left; padding: 5px 4px; font-size: 8px; border: 1px solid #0d5950; }
        td { padding: 4px; border: 1px solid #cbd5e1; vertical-align: top; }
        tr:nth-child(even) td { background: #f8fafc; }
        .mono { font-family: DejaVu Sans Mono, monospace; }
    </style>
</head>
<body>
    <div class="header">
        <p class="title">LAPORAN INBOUND (UNLOADING RM &amp; BONDEDZONE) — PT. SOUTH PACIFIC VISCOSE</p>
        <p class="sub">Dicetak: {{ now('Asia/Jakarta')->format('d/m/Y H:i') }} WIB &bull; Total Truk Inbound: {{ $entries->count() }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:4%">Antri</th>
                <th style="width:9%">Masuk / Keluar</th>
                <th style="width:12%">Nopol &amp; Driver</th>
                <th style="width:14%">Barang &amp; Supplier</th>
                <th style="width:11%">Weighbridge (WB)</th>
                <th style="width:14%">PO / Surat Jalan / Qty</th>
                <th style="width:11%">Operator Unloading</th>
                <th style="width:15%">Approval BondedZone</th>
                <th style="width:10%">Status Gate</th>
            </tr>
        </thead>
        <tbody>
            @forelse($entries as $e)
                @php
                    $inb = $e->inboundEntry;
                    $inAt = $e->checked_in_at?->copy()->timezone('Asia/Jakarta');
                    $outAt = $e->checked_out_at?->copy()->timezone('Asia/Jakarta');
                    $wbIn = $e->wb_in_at?->copy()->timezone('Asia/Jakarta');
                    $wbOut = $e->wb_out_at?->copy()->timezone('Asia/Jakarta');
                @endphp
                <tr>
                    <td class="mono">#{{ $e->no_antri_timbang ?: '-' }}</td>
                    <td>In: {{ $inAt?->format('d/m H:i') ?? '-' }}<br>Out: {{ $outAt?->format('d/m H:i') ?? '-' }}</td>
                    <td>
                        <strong class="mono">{{ $e->plate_number }}</strong><br>
                        @if($e->hasReplacedDriver())
                            <strong style="color:#065f46">{{ $e->driver_name }} (Pengganti)</strong><br>
                            <span style="color:#be123c; font-size:7.5px">Ex-Driver (Banned): {{ $e->original_driver_name }}</span>
                        @elseif($e->hasPendingDriverReplacement())
                            <strong style="color:#be123c">{{ $e->driver_name }} (BANNED)</strong>
                        @else
                            {{ $e->driver_name }}
                        @endif
                    </td>
                    <td><strong>{{ $e->goods_type }}</strong><br>{{ $e->supplier_customer ?: '-' }}</td>
                    <td class="mono">
                        @if(! $e->requiresWeighBridgeTicket())
                            Bebas WB
                        @else
                            In: {{ $wbIn?->format('H:i') ?? '-' }}<br>Out: {{ $wbOut?->format('H:i') ?? 'Belum' }}
                        @endif
                    </td>
                    <td>
                        PO: {{ $inb?->po_number ?: ($e->shipment_group ?: '-') }}<br>
                        SJ: {{ $inb?->surat_jalan_no ?: '-' }}<br>
                        Qty: {{ $inb?->quantity ?: '-' }}
                    </td>
                    <td>{{ $inb?->operator?->name ?? '-' }}</td>
                    <td>
                        <strong>{{ $inb?->bonded_meta['label'] ?? 'Belum Input' }}</strong>
                        @if($inb?->bonded_reason)
                            <br><span style="color:#b91c1c">{{ $inb->bonded_reason }}</span>
                        @endif
                        @if($inb?->bondedUser)
                            <br><span style="color:#475569">Oleh: {{ $inb->bondedUser->name }}</span>
                        @endif
                    </td>
                    <td><strong>{{ $e->status_meta['label'] ?? $e->status }}</strong><br>{{ $e->dwelling_formatted }}</td>
                </tr>
            @empty
                <tr><td colspan="9" style="text-align:center; padding:16px;">Tidak ada data Inbound.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
