<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#1a5d1a">
    <title>Koneksi Terputus - Dompet Sosial Robbani Peduli</title>
    <link rel="icon" type="image/png" href="/images/dsrp-icon-192.png">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(155deg, #f1f8e9 0%, #f8faf8 55%, #fff8ed 100%);
            color: #1e293b;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .card {
            width: 100%;
            max-width: 430px;
            background: #ffffff;
            border: 1px solid #dce8d8;
            border-radius: 24px;
            padding: 2rem 1.75rem;
            text-align: center;
            box-shadow: 0 18px 45px rgba(26, 93, 26, 0.12);
        }
        .logo {
            height: 44px;
            width: auto;
            margin: 0 auto 1.25rem;
            display: block;
            object-fit: contain;
        }
        .badge-icon {
            width: 68px;
            height: 68px;
            border-radius: 20px;
            background: #fff3e0;
            border: 1px solid #ffcc80;
            color: #e65100;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
        }
        .pill {
            display: inline-block;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            padding: 4px 12px;
            border-radius: 999px;
            background: #f1f8e9;
            color: #1a5d1a;
            border: 1px solid #cde5bf;
            margin-bottom: 0.75rem;
        }
        h1 {
            font-size: 1.25rem;
            font-weight: 800;
            color: #144d17;
            margin-bottom: 0.5rem;
        }
        p {
            font-size: 0.9rem;
            line-height: 1.6;
            color: #475569;
            margin-bottom: 1.5rem;
        }
        .actions {
            display: flex;
            flex-direction: column;
            gap: 0.65rem;
        }
        .btn-primary {
            display: block;
            width: 100%;
            padding: 0.8rem 1rem;
            border: none;
            border-radius: 14px;
            background: linear-gradient(135deg, #1a5d1a, #4caf50);
            color: #ffffff;
            font-size: 0.9rem;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-secondary {
            display: block;
            width: 100%;
            padding: 0.75rem 1rem;
            border-radius: 14px;
            background: #f8faf8;
            border: 1px solid #cbd5e1;
            color: #1e293b;
            font-size: 0.875rem;
            font-weight: 600;
            text-decoration: none;
        }
        .hint {
            margin-top: 1.25rem;
            font-size: 0.75rem;
            color: #64748b;
        }
    </style>
</head>
<body>
    <main class="card">
        <img src="/images/dsrp-logo.png" alt="Dompet Sosial Robbani Peduli" class="logo">
        <div class="badge-icon" aria-hidden="true">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                <line x1="2" y1="2" x2="22" y2="22"/>
                <path d="M8.5 16.5a5 5 0 0 1 7 0"/>
                <path d="M2 8.82a15 15 0 0 1 4.17-2.65"/>
                <path d="M10.66 5c4.01-.36 8.14.9 11.34 3.76"/>
                <path d="M16.85 11.25a10 10 0 0 1 2.22 1.68"/>
                <path d="M5 12.86a10 10 0 0 1 5.17-2.88"/>
                <line x1="12" y1="20" x2="12.01" y2="20"/>
            </svg>
        </div>
        <div>
            <span class="pill">Mode Offline PWA</span>
        </div>
        <h1>Perangkat Sedang Offline</h1>
        <p>
            Koneksi internet tidak terdeteksi. Halaman yang sudah pernah dikunjungi tetap dapat dibuka, namun pelaporan setoran baru dan sinkronisasi data memerlukan internet aktif.
        </p>
        <div class="actions">
            <button type="button" class="btn-primary" onclick="window.location.reload()">
                Muat Ulang Halaman
            </button>
            <a href="/" class="btn-secondary">Kembali ke Beranda DSRP</a>
        </div>
        <p class="hint" id="offline-status-text">
            Aplikasi akan otomatis terhubung kembali saat sinyal tersedia.
        </p>
    </main>
    <script>
        window.addEventListener('online', function () {
            const el = document.getElementById('offline-status-text');
            if (el) el.textContent = 'Koneksi kembali tersambung, memuat ulang...';
            window.location.reload();
        });
    </script>
</body>
</html>
