<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Dokumen Tidak Ditemukan — SPV-Track</title>
    <link rel="stylesheet" href="{{ asset('vendor/fonts/fonts.css') }}">
    <style>
        :root {
            --bg: #f1f5f9;
            --card: #ffffff;
            --text: #0f172a;
            --muted: #475569;
            --border: #e2e8f0;
            --danger-bg: #fef2f2;
            --danger-border: #fecaca;
            --danger-text: #991b1b;
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #0f172a;
                --card: #1e293b;
                --text: #f8fafc;
                --muted: #cbd5e1;
                --border: #334155;
                --danger-bg: #450a0a;
                --danger-border: #991b1b;
                --danger-text: #fecaca;
            }
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 16px;
            font-family: 'Inter Variable', system-ui, -apple-system, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.5;
        }
        .wrap {
            max-width: 480px;
            margin: 32px auto;
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 24px 20px;
            text-align: center;
        }
        .badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 52px;
            height: 52px;
            border-radius: 999px;
            background: var(--danger-bg);
            border: 1px solid var(--danger-border);
            color: var(--danger-text);
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 12px;
        }
        h1 { font-size: 18px; margin: 0 0 8px; }
        p { font-size: 14px; color: var(--muted); margin: 0 0 12px; }
        .footer {
            margin-top: 20px;
            padding-top: 12px;
            border-top: 1px solid var(--border);
            font-size: 12px;
            color: var(--muted);
        }
    </style>
</head>
<body>
    <main class="wrap" role="main">
        <div class="badge" aria-hidden="true">!</div>
        <h1>Dokumen tidak ditemukan</h1>
        <p>Tautan verifikasi tidak terdaftar atau tidak valid. Pastikan Anda memindai QR Code resmi pada dokumen.</p>
        <div class="footer">Dihasilkan oleh sistem SPV-Track</div>
    </main>
</body>
</html>
