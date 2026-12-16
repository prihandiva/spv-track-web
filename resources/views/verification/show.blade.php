<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Verifikasi Tanda Tangan Elektronik — SPV-Track</title>
    <link rel="stylesheet" href="{{ asset('vendor/fonts/fonts.css') }}">
    <style>
        :root {
            --bg: #f1f5f9;
            --card: #ffffff;
            --text: #0f172a;
            --muted: #475569;
            --border: #e2e8f0;
            --row-border: #f1f5f9;
            --btn-bg: #0f172a;
            --btn-text: #ffffff;
            --valid-bg: #ecfdf5;
            --valid-border: #6ee7b7;
            --valid-text: #065f46;
            --valid-icon: #059669;
            --revoked-bg: #fef2f2;
            --revoked-border: #fca5a5;
            --revoked-text: #991b1b;
            --revoked-icon: #dc2626;
            --invalid-bg: #fffbeb;
            --invalid-border: #fcd34d;
            --invalid-text: #92400e;
            --invalid-icon: #d97706;
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #0b1120;
                --card: #1e293b;
                --text: #f8fafc;
                --muted: #cbd5e1;
                --border: #334155;
                --row-border: #273549;
                --btn-bg: #059669;
                --btn-text: #ffffff;
                --valid-bg: #064e3b;
                --valid-border: #059669;
                --valid-text: #d1fae5;
                --valid-icon: #10b981;
                --revoked-bg: #450a0a;
                --revoked-border: #dc2626;
                --revoked-text: #fee2e2;
                --revoked-icon: #ef4444;
                --invalid-bg: #451a03;
                --invalid-border: #d97706;
                --invalid-text: #fef3c7;
                --invalid-icon: #f59e0b;
            }
        }
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            overflow-x: hidden;
            font-family: 'Inter Variable', system-ui, -apple-system, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.45;
            -webkit-font-smoothing: antialiased;
        }
        .container {
            width: 100%;
            max-width: 480px;
            margin: 0 auto;
            padding: 16px 14px 32px;
        }
        /* 1. Header */
        .header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 14px;
        }
        .header img {
            width: 34px;
            height: 34px;
            object-fit: contain;
            border-radius: 6px;
            background: #ffffff;
            padding: 2px;
            border: 1px solid var(--border);
            flex-shrink: 0;
        }
        .header-title {
            font-size: 14px;
            font-weight: 800;
            letter-spacing: -0.01em;
            margin: 0;
        }
        .header-sub {
            font-size: 11px;
            color: var(--muted);
            margin: 0;
        }
        /* 2. Status Banner */
        .banner {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 14px;
            border-radius: 14px;
            border: 1.5px solid;
            margin-bottom: 14px;
        }
        .banner-valid { background: var(--valid-bg); border-color: var(--valid-border); color: var(--valid-text); }
        .banner-revoked { background: var(--revoked-bg); border-color: var(--revoked-border); color: var(--revoked-text); }
        .banner-invalid { background: var(--invalid-bg); border-color: var(--invalid-border); color: var(--invalid-text); }
        .banner-icon {
            width: 30px;
            height: 30px;
            border-radius: 999px;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            font-weight: 800;
            flex-shrink: 0;
            margin-top: 1px;
        }
        .icon-valid { background: var(--valid-icon); }
        .icon-revoked { background: var(--revoked-icon); }
        .icon-invalid { background: var(--invalid-icon); }
        .banner-title { font-size: 14px; font-weight: 800; margin: 0 0 2px; }
        .banner-desc { font-size: 12.5px; margin: 0; }
        /* Cards */
        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 14px;
            margin-bottom: 12px;
        }
        .card-title {
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--muted);
            margin: 0 0 10px;
        }
        /* 3. TTD Card */
        .ttd-box {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 12px;
            text-align: center;
            margin-bottom: 10px;
        }
        .ttd-box img {
            max-width: 100%;
            max-height: 110px;
            width: auto;
            height: auto;
            display: block;
            margin: 0 auto;
            user-select: none;
            -webkit-user-drag: none;
        }
        .signer-name { font-size: 15px; font-weight: 800; text-align: center; margin: 0; }
        .signer-pos { font-size: 12.5px; color: var(--muted); text-align: center; margin: 2px 0 0; }
        /* 4. Details key-value */
        .kv-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            padding: 8px 0;
            border-bottom: 1px solid var(--row-border);
            font-size: 13px;
        }
        .kv-row:last-child { border-bottom: none; padding-bottom: 0; }
        .kv-row:first-child { padding-top: 0; }
        .kv-label { color: var(--muted); flex-shrink: 0; }
        .kv-val { font-weight: 600; text-align: right; word-break: break-word; }
        .mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; }
        /* 5. Security & PDF Check */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            min-height: 44px;
            padding: 10px 14px;
            border-radius: 10px;
            border: none;
            background: var(--btn-bg);
            color: var(--btn-text);
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            text-align: center;
        }
        .file-input {
            width: 100%;
            min-height: 44px;
            padding: 9px 10px;
            margin-bottom: 10px;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: transparent;
            color: var(--text);
            font-size: 13px;
        }
        .check-result {
            margin-top: 10px;
            padding: 10px 12px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 700;
            border: 1px solid;
        }
        .check-ok { background: var(--valid-bg); border-color: var(--valid-border); color: var(--valid-text); }
        .check-fail { background: var(--revoked-bg); border-color: var(--revoked-border); color: var(--revoked-text); }
        /* 6 & 7. Note & Footer */
        .note {
            font-size: 12px;
            color: var(--muted);
            text-align: center;
            margin: 12px 4px 16px;
        }
        .footer {
            text-align: center;
            font-size: 11.5px;
            color: var(--muted);
            padding-top: 10px;
            border-top: 1px solid var(--border);
        }
        @media print {
            body { background: #ffffff; color: #000000; }
            .container { max-width: 100%; padding: 0; }
            .card { border-color: #cccccc; break-inside: avoid; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    @php
        $approvedWib = $stamp->approved_at?->copy()->timezone('Asia/Jakarta');
        $approvedBannerText = $approvedWib
            ? $approvedWib->locale('id')->translatedFormat('d F Y, H:i').' WIB'
            : '-';
        $approvedFullWib = $approvedWib
            ? $approvedWib->locale('id')->translatedFormat('d F Y, H:i:s').' WIB'
            : '-';
        $revokedWib = $revocation?->revoked_at?->copy()->timezone('Asia/Jakarta')
            ?->locale('id')->translatedFormat('d F Y, H:i:s').' WIB';
    @endphp

    <main class="container" role="main">
        <!-- 1. Header -->
        <header class="header">
            @if(!empty($motherCompanyLogoUrl))
                <img src="{{ $motherCompanyLogoUrl }}" alt="Logo {{ $companyName ?? '' }}" style="max-height: {{ min(40, (int) ($logoMaxHeightWeb ?? 36)) }}px; max-width: 140px; width: auto; height: auto; object-fit: contain;">
            @endif
            <div>
                <p class="header-sub">{{ $companyName ?? 'PT. South Pacific Viscose' }}</p>
                <h1 class="header-title">Verifikasi Tanda Tangan Elektronik</h1>
            </div>
        </header>

        <!-- 2. Banner Status Besar -->
        @if($status === 'valid')
            <section class="banner banner-valid" aria-label="Status Verifikasi">
                <div class="banner-icon icon-valid" aria-hidden="true">&#10003;</div>
                <div>
                    <p class="banner-title">VALID</p>
                    <p class="banner-desc">Ditandatangani {{ $approvedBannerText }}</p>
                </div>
            </section>
        @elseif($status === 'revoked')
            <section class="banner banner-revoked" aria-label="Status Verifikasi">
                <div class="banner-icon icon-revoked" aria-hidden="true">&#10005;</div>
                <div>
                    <p class="banner-title">DICABUT</p>
                    <p class="banner-desc">
                        Alasan: {{ $revocation->reason }}<br>
                        Waktu pencabutan: {{ $revokedWib }}
                    </p>
                </div>
            </section>
        @else
            <section class="banner banner-invalid" aria-label="Status Verifikasi">
                <div class="banner-icon icon-invalid" aria-hidden="true">!</div>
                <div>
                    <p class="banner-title">INTEGRITAS DATA TIDAK VALID</p>
                    <p class="banner-desc">Integritas data tidak valid, hubungi administrator.</p>
                </div>
            </section>
        @endif

        <!-- 3. Kartu TTD -->
        <section class="card" aria-label="Tanda Tangan Penandatangan">
            <h2 class="card-title">Tanda Tangan Penandatangan</h2>
            <div class="ttd-box" oncontextmenu="return false;">
                <img src="{{ route('verification.ttd', $stamp->token) }}"
                     alt="Tanda tangan elektronik {{ $stamp->signer_name }}">
            </div>
            <p class="signer-name">{{ $stamp->signer_name }}</p>
            <p class="signer-pos">{{ $stamp->signer_position }}</p>
        </section>

        <!-- 4. Kartu Rincian -->
        <section class="card" aria-label="Rincian Dokumen">
            <h2 class="card-title">Rincian Dokumen</h2>
            <div class="kv-row">
                <span class="kv-label">Penandatangan</span>
                <span class="kv-val">{{ $stamp->signer_name }}</span>
            </div>
            <div class="kv-row">
                <span class="kv-label">Jabatan</span>
                <span class="kv-val">{{ $stamp->signer_position }}</span>
            </div>
            <div class="kv-row">
                <span class="kv-label">Departemen</span>
                <span class="kv-val">{{ $stamp->signer_department }}</span>
            </div>
            <div class="kv-row">
                <span class="kv-label">NIK</span>
                <span class="kv-val mono">{{ $stamp->signer_nik }}</span>
            </div>
            <div class="kv-row">
                <span class="kv-label">Jenis dokumen</span>
                <span class="kv-val">{{ $stamp->document_type === 'gate_pass' ? 'Surat Jalan / Gate Pass' : $stamp->document_type }}</span>
            </div>
            <div class="kv-row">
                <span class="kv-label">Peran tanda tangan</span>
                <span class="kv-val">{{ $stamp->roleLabel() }}</span>
            </div>
            <div class="kv-row">
                <span class="kv-label">No. Surat Jalan (GP)</span>
                <span class="kv-val mono">{{ $stamp->document_number }}</span>
            </div>
            <div class="kv-row">
                <span class="kv-label">No. Packing List</span>
                <span class="kv-val mono">{{ $stamp->packing_list_no ?: '-' }}</span>
            </div>
            <div class="kv-row">
                <span class="kv-label">No. Container</span>
                <span class="kv-val mono">{{ $stamp->container_no ?: '-' }}</span>
            </div>
            <div class="kv-row">
                <span class="kv-label">No. Seal</span>
                <span class="kv-val mono">{{ $stamp->seal_no ?: '-' }}</span>
            </div>
            <div class="kv-row">
                <span class="kv-label">No. Plat Truk</span>
                <span class="kv-val mono">{{ $stamp->plate_no ?: '-' }}</span>
            </div>
            <div class="kv-row">
                <span class="kv-label">Waktu stamping</span>
                <span class="kv-val">{{ $approvedFullWib }}</span>
            </div>
        </section>

        <!-- 5. Kartu Keamanan -->
        <section class="card" aria-label="Keamanan dan Keaslian PDF">
            <h2 class="card-title">Keamanan</h2>
            <div class="kv-row">
                <span class="kv-label">ID verifikasi</span>
                <span class="kv-val mono">{{ $shortToken }}</span>
            </div>
            <div class="kv-row" style="margin-bottom: 12px;">
                <span class="kv-label">Hash PDF (8 karakter awal)</span>
                <span class="kv-val mono">{{ $pdfHashPrefix ?: 'Belum terbit' }}</span>
            </div>

            <div class="no-print">
                <form action="{{ route('verification.check-pdf', $stamp->token) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <label for="pdf_file" style="display:block; font-size:12px; font-weight:600; margin-bottom:6px;">
                        Cek keaslian file PDF
                    </label>
                    <input id="pdf_file" name="pdf_file" type="file" accept="application/pdf,.pdf" required class="file-input">
                    <button type="submit" class="btn">Cek keaslian file PDF</button>
                </form>

                @if($errors->has('pdf_file'))
                    <div class="check-result check-fail">{{ $errors->first('pdf_file') }}</div>
                @endif

                @if(session('pdf_check_result'))
                    @php $res = session('pdf_check_result'); @endphp
                    <div class="check-result {{ ! empty($res['matched']) ? 'check-ok' : 'check-fail' }}">
                        {{ $res['message'] }}
                    </div>
                @endif
            </div>
        </section>

        <!-- 6. Catatan kecil -->
        <p class="note">
            Cocokkan data di atas dengan dokumen fisik di tangan Anda. Jika berbeda, dokumen tidak asli.
        </p>

        <!-- 7. Footer -->
        <footer class="footer">
            Dihasilkan oleh sistem SPV-Track
        </footer>
    </main>
</body>
</html>
