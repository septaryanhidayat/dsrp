<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1a5d1a">
    <meta name="application-name" content="DSRP ZISWAF">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="DSRP ZISWAF">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/dsrp-icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/dsrp-icon-192.png') }}">
    <title>@yield('title', 'DSRP ZISWAF')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" referrerpolicy="no-referrer">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --dsrp-primary: #4caf50;
            --dsrp-primary-dark: #1a5d1a;
            --dsrp-forest: #1a5d1a;
            --dsrp-text: #1a5d1a;
            --dsrp-accent: #ff8a00;
            --dsrp-bg-light: #f1f8e9;
            --dsrp-page-bg: #f8faf8;
            --dsrp-grad: linear-gradient(135deg, #1a5d1a, #4caf50);
            --dsrp-grad-orange: linear-gradient(135deg, #ff8a00, #e67800);
        }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background-color: @yield('body_bg', '#f8faf8');
        }
        .dsrp-grad { background: var(--dsrp-grad); }
        .dsrp-grad-orange { background: var(--dsrp-grad-orange); }
        details.dsrp-acc > summary { list-style: none; }
        details.dsrp-acc > summary::-webkit-details-marker { display: none; }
        details.dsrp-acc[open] > summary { background: #1a5d1a; color: #fff; }
        details.dsrp-acc[open] > summary * { color: #fff !important; }
    </style>
    @stack('head')
</head>
<body class="text-slate-800 antialiased min-h-screen flex flex-col" data-sw-url="{{ asset('sw.js') }}" data-auth="{{ auth()->check() ? '1' : '0' }}">
    {{-- Offline Network Indicator (PWA) --}}
    <div id="dsrp-offline-bar" class="hidden fixed top-3 left-1/2 -translate-x-1/2 z-50 max-w-md w-[calc(100%-2rem)]">
        <div class="rounded-full bg-[#fff3e0] border border-[#ffcc80] text-[#b45309] px-4 py-2 text-xs font-bold shadow-lg flex items-center justify-center gap-2">
            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="2" y1="2" x2="22" y2="22"/>
                <path d="M8.5 16.5a5 5 0 0 1 7 0"/>
                <path d="M2 8.82a15 15 0 0 1 4.17-2.65"/>
                <path d="M10.66 5c4.01-.36 8.14.9 11.34 3.76"/>
                <line x1="12" y1="20" x2="12.01" y2="20"/>
            </svg>
            <span>Mode Offline: Menampilkan data tersimpan. Sambungkan internet untuk kirim/sinkronisasi.</span>
        </div>
    </div>

    @yield('body')

    {{-- Subtle PWA Install Banner (Shown only when browser fires beforeinstallprompt & not dismissed) --}}
    <div id="dsrp-pwa-install-banner" class="hidden fixed bottom-20 md:bottom-5 right-4 left-4 md:left-auto md:max-w-sm z-40">
        <div class="rounded-2xl bg-white border border-[#cde5bf] shadow-[0_14px_35px_rgba(20,77,23,0.18)] p-3.5 flex items-center gap-3">
            <img src="{{ asset('images/dsrp-icon-192.png') }}" alt="DSRP" class="w-11 h-11 rounded-xl shrink-0 border border-[#e2ece0] object-contain">
            <div class="flex-1 min-w-0">
                <p class="text-xs font-extrabold text-[#1a5d1a] truncate">Pasang Aplikasi DSRP</p>
                <p class="text-[11px] text-slate-500 leading-tight mt-0.5">Akses lebih cepat &amp; ringan seperti aplikasi dari layar utama.</p>
            </div>
            <button type="button" onclick="window.dsrpPromptPwaInstall()"
                    class="px-3 py-1.5 rounded-xl bg-gradient-to-r from-[#1a5d1a] to-[#4caf50] text-white text-[11px] font-bold shrink-0 cursor-pointer">
                Pasang
            </button>
            <button type="button" onclick="window.dsrpDismissPwaBanner()" aria-label="Tutup banner pasang aplikasi"
                    class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer shrink-0">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>
    </div>

    {{-- Global Animated AI Processing & Countdown Overlay --}}
    <div id="dsrp-ai-loader" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" role="status" aria-live="polite">
        <div class="bg-white rounded-[24px] max-w-sm w-full p-6 shadow-2xl border-2 border-[#ffcc80] text-center space-y-4">
            <div class="relative w-16 h-16 mx-auto flex items-center justify-center">
                <span class="absolute inset-0 rounded-full border-4 border-[#f1f8e9] border-t-[#1a5d1a] border-r-[#ff8a00] animate-spin"></span>
                <span class="w-11 h-11 rounded-full bg-gradient-to-br from-[#144d17] to-[#4caf50] text-white flex items-center justify-center shadow-md">
                    <i class="fas fa-wand-magic-sparkles text-base text-[#ffcc80] animate-pulse"></i>
                </span>
            </div>
            <div class="space-y-1">
                <h3 id="dsrp-ai-loader-title" class="text-base font-extrabold text-[#144d17]">Memproses Analisa Cerdas...</h3>
                <p id="dsrp-ai-loader-desc" class="text-xs text-slate-600 leading-relaxed">Mohon tunggu sebentar, sistem sedang mengolah data Anda.</p>
            </div>
            <div class="space-y-2">
                <div class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full bg-[#fff8ed] border border-[#ffcc80] text-[#c75b00] text-xs font-extrabold">
                    <i class="fas fa-hourglass-half animate-pulse"></i>
                    <span id="dsrp-ai-loader-timer">Estimasi ±15 detik</span>
                </div>
                <div class="h-2.5 w-full bg-[#eef5ec] rounded-full overflow-hidden">
                    <div id="dsrp-ai-loader-bar" class="h-full bg-gradient-to-r from-[#144d17] via-[#4caf50] to-[#ff8a00] rounded-full transition-all duration-700" style="width: 12%"></div>
                </div>
                <p class="text-[11px] text-slate-400">Mohon tetap di halaman ini hingga proses selesai otomatis.</p>
            </div>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
