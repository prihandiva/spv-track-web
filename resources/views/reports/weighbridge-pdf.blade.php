<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Weighbridge (Pos Timbang WB)</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 8.5px; color: #1e293b; }
        .header { border-bottom: 2px solid #b45309; padding-bottom: 8px; margin-bottom: 10px; }
        .title { font-size: 14px; font-weight: bold; color: #b45309; margin: 0; }
        .sub { font-size: 9px; color: #64748b; margin: 2px 0 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th { background: #b45309; color: #ffffff; text-align: left; padding: 5px 4px; font-size: 8px; border: 1px solid #b45309; }
        td { padding: 4px; border: 1px solid #cbd5e1; vertical-align: top; }
        tr:nth-child(even) td { background: #f8fafc; }
        .mono { font-family: DejaVu Sans Mono, monospace; }
    </style>
</head>
<body>
    <div class="header">
        <p class="title">LAPORAN WEIGHBRIDGE (POS TIMBANG WB) — PT. SOUTH PACIFIC VISCOSE</p>
        <p class="sub">Dicetak: {{ now('Asia/Jakarta')->format('d/m/Y H:i') }} WIB &bull; Total Kendaraan: {{ $entries->count() }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:5%">Antri</th>
                <th style="width:10%">Masuk Gate</th>
                <th style="width:13%">Nopol &amp; Driver</th>
                <th style="width:15%">Dept / Tujuan / Barang</th>
                <th style="width:14%">Supplier / Customer</th>
                <th style="width:13%">Timbang In &amp; Petugas</th>
                <th style="width:13%">Timbang Out &amp; Petugas</th>
                <th style="width:8%">Durasi WB</th>
                <th style="width:9%">Status Gate</th>
            </tr>
        </thead>
        <tbody>
            @forelse($entries as $e)
                @php
                    $inAt = $e->checked_in_at?->copy()->timezone('Asia/Jakarta');
                    $wbIn = $e->wb_in_at?->copy()->timezone('Asia/Jakarta');
                    $wbOut = $e->wb_out_at?->copy()->timezone('Asia/Jakarta');
                    $wbDur = ($e->wb_in_at && $e->wb_out_at)
                        ? \App\Models\Shipment::formatDurationMinutes($e->wb_in_at->diffInMinutes($e->wb_out_at))
                        : '-';
                @endphp
                <tr>
                    <td class="mono">#{{ $e->no_antri_timbang ?: '-' }}</td>
                    <td>{{ $inAt?->format('d/m/y H:i') ?? '-' }}</td>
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
                    <td><strong>{{ $e->user_category }} ({{ $e->purpose }})</strong><br>{{ $e->goods_type }}</td>
                    <td>{{ $e->supplier_customer ?: '-' }}</td>
                    <td class="mono">{{ $wbIn?->format('d/m/y H:i') ?? 'Belum' }}<br><span style="color:#475569">{{ $e->wbInUser?->name ?? '-' }}</span></td>
                    <td class="mono">{{ $wbOut?->format('d/m/y H:i') ?? 'Belum' }}<br><span style="color:#475569">{{ $e->wbOutUser?->name ?? '-' }}</span></td>
                    <td class="mono">{{ $wbDur }}</td>
                    <td><strong>{{ $e->status_meta['label'] ?? $e->status }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="9" style="text-align:center; padding:16px;">Tidak ada data Weighbridge.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
