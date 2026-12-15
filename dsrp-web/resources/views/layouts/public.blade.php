@extends('layouts.app')

@section('body_bg', View::getSection('public_body_bg', '#f8faf8'))

@section('body')
@php
    $waNumber = \App\Models\Setting::getValue('institution_whatsapp', '6285384499599');
    $waDigits = preg_replace('/\D+/', '', (string) $waNumber) ?: '6285384499599';
    $waDisplay = preg_replace('/^62/', '0', $waDigits);
    $instAddress = \App\Models\Setting::getValue('institution_address', 'Jl. Sarjana Blok A, No. 25 Timbangan, Indralaya Utara, Ogan Ilir, 30862, Sumatera Selatan.');
    $instBank = \App\Models\Setting::getValue('institution_bank_info', 'Bank Syariah Indonesia : 7303215284 a.n Dompet Sosial Robbani Peduli');
    $portalTarget = auth()->check()
        ? (auth()->user()->isAdmin() ? route('admin.rekap.index') : route('portal.dashboard'))
        : route('login');
@endphp
<div class="min-h-screen flex flex-col pb-16 md:pb-0">
    {{-- Clean Single-Row White Navbar (matching desktop & mobile reference screenshots) --}}
    <header class="bg-white border-b border-slate-200/70 sticky top-0 z-40">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center shrink-0">
                <img src="{{ asset('images/dsrp-logo.png') }}" alt="Dompet Sosial Robbani Peduli" class="h-10 sm:h-11 w-auto object-contain">
            </a>

            <nav class="hidden md:flex items-center gap-6 text-[14px] font-medium">
                <a href="{{ route('home') }}" class="transition {{ request()->routeIs('home') ? 'text-[#d4a017] font-semibold' : 'text-[#416d3e] hover:text-[#1a5d1a]' }}">Home</a>
                <a href="{{ route('public.about') }}" class="transition {{ request()->routeIs('public.about') ? 'text-[#d4a017] font-semibold' : 'text-[#416d3e] hover:text-[#1a5d1a]' }}">Tentang Kami</a>
                <a href="{{ route('public.campaigns.index') }}" class="transition {{ request()->routeIs('public.campaigns.*', 'public.donations.*') ? 'text-[#d4a017] font-semibold' : 'text-[#416d3e] hover:text-[#1a5d1a]' }}">Donasi</a>
                <a href="{{ route('public.volunteers') }}" class="transition {{ request()->routeIs('public.volunteers*') ? 'text-[#d4a017] font-semibold' : 'text-[#416d3e] hover:text-[#1a5d1a]' }}">Relawan</a>
                <a href="{{ $portalTarget }}" class="transition {{ request()->routeIs('login') ? 'text-[#d4a017] font-semibold' : 'text-[#416d3e] hover:text-[#1a5d1a]' }}">Portal Relawan</a>
                <a href="{{ route('public.articles.index') }}" class="transition {{ request()->routeIs('public.articles.*') ? 'text-[#d4a017] font-semibold' : 'text-[#416d3e] hover:text-[#1a5d1a]' }}">Artikel</a>
                <a href="{{ route('public.zakat') }}" class="transition {{ request()->routeIs('public.zakat') ? 'text-[#d4a017] font-semibold' : 'text-[#416d3e] hover:text-[#1a5d1a]' }}">Hitung Zakat</a>
            </nav>

            <div class="hidden md:flex items-center gap-4 shrink-0">
                <button type="button"
                        onclick="document.getElementById('public-search-bar').classList.toggle('hidden'); document.getElementById('public-search-input')?.focus();"
                        aria-label="Cari Program"
                        class="text-slate-600 hover:text-[#1a5d1a] transition cursor-pointer p-1.5">
                    <i class="fas fa-search text-base"></i>
                </button>
                <a href="{{ $portalTarget }}" class="flex items-center gap-2 text-xs font-medium text-slate-600 hover:text-[#1a5d1a] transition">
                    @if(auth()->check() && auth()->user()->profile_photo_url)
                        <img src="{{ auth()->user()->profile_photo_url }}" alt="{{ auth()->user()->name }}"
                             onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');"
                             class="w-7 h-7 rounded-full object-cover border border-[#4caf50]">
                        <span class="hidden w-7 h-7 rounded-full bg-[#f1f8e9] text-[#1a5d1a] font-bold flex items-center justify-center text-[11px]">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </span>
                    @else
                        <span class="w-7 h-7 rounded-full bg-slate-200 text-slate-400 flex items-center justify-center">
                            <i class="fas fa-user text-xs"></i>
                        </span>
                    @endif
                    <span>{{ auth()->check() ? auth()->user()->name : 'Masuk' }}</span>
                </a>
            </div>

            <div class="flex md:hidden items-center gap-2">
                <button type="button" onclick="document.getElementById('mobile-public-menu').classList.toggle('hidden')"
                        aria-label="Menu Navigasi"
                        class="w-10 h-10 rounded-lg border-2 border-[#5eb81d] text-[#5eb81d] flex items-center justify-center cursor-pointer">
                    <i class="fas fa-bars text-lg"></i>
                </button>
            </div>
        </div>

        {{-- Expandable Desktop Search Bar --}}
        <div id="public-search-bar" class="{{ request()->filled('search') ? '' : 'hidden' }} border-t border-slate-100 bg-white px-4 py-3">
            <form method="GET" action="{{ route('public.campaigns.index') }}" class="max-w-3xl mx-auto flex gap-2">
                <input id="public-search-input" type="text" name="search" value="{{ request('search') }}"
                       placeholder="Cari program kebaikan, zakat, infaq, sedekah..."
                       class="flex-1 rounded-xl border border-slate-300 px-4 py-2 text-sm focus:border-[#4caf50] focus:outline-none">
                <button type="submit" class="px-5 py-2 rounded-xl bg-[#1a5d1a] text-white text-xs font-bold cursor-pointer">Cari</button>
            </form>
        </div>

        {{-- Mobile Dropdown Menu --}}
        <div id="mobile-public-menu" class="hidden md:hidden bg-white border-t border-slate-100 px-4 py-3 space-y-1 text-sm font-semibold text-slate-700 shadow-lg">
            <form method="GET" action="{{ route('public.campaigns.index') }}" class="flex gap-2 pb-2">
                <input type="text" name="search" placeholder="Cari program..." class="flex-1 rounded-lg border border-slate-200 px-3 py-1.5 text-xs">
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#4caf50] text-white text-xs font-bold">Cari</button>
            </form>
            <a href="{{ route('home') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('home') ? 'bg-[#f1f8e9] text-[#1a5d1a]' : '' }}">Home</a>
            <a href="{{ route('public.about') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('public.about') ? 'bg-[#f1f8e9] text-[#1a5d1a]' : '' }}">Tentang Kami</a>
            <a href="{{ route('public.campaigns.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('public.campaigns.*') ? 'bg-[#f1f8e9] text-[#1a5d1a]' : '' }}">Donasi</a>
            <a href="{{ route('public.volunteers') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('public.volunteers*') ? 'bg-[#f1f8e9] text-[#1a5d1a]' : '' }}">Relawan DSRP</a>
            <a href="{{ route('public.zakat') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('public.zakat') ? 'bg-[#f1f8e9] text-[#1a5d1a]' : '' }}">Hitung Zakat</a>
            <a href="{{ route('public.articles.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('public.articles.*') ? 'bg-[#f1f8e9] text-[#1a5d1a]' : '' }}">Artikel</a>
            <button type="button" data-pwa-install onclick="window.dsrpPromptPwaInstall()"
                    class="hidden w-full text-left px-3 py-2 rounded-lg bg-[#fff8ed] text-[#e65100] font-bold cursor-pointer">
                <i class="fas fa-download mr-1.5"></i> Pasang Aplikasi DSRP
            </button>
            <a href="{{ $portalTarget }}" class="block px-3 py-2 rounded-lg bg-[#1a5d1a] text-white text-center font-bold mt-2">
                {{ auth()->check() ? (auth()->user()->isAdmin() ? 'Dashboard Admin' : 'Portal Relawan') : 'Login Relawan / Admin' }}
            </a>
        </div>
    </header>

    <main class="flex-1">
        @yield('content')
    </main>

    @unless(View::hasSection('hide_footer'))
    <footer class="bg-[#144714] text-slate-200 mt-12">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-10 grid grid-cols-1 md:grid-cols-3 gap-8 text-sm">
            <div>
                <div class="inline-block bg-white rounded-xl px-3 py-1.5 mb-3">
                    <img src="{{ asset('images/dsrp-logo.png') }}" alt="DSRP" class="h-8 w-auto object-contain">
                </div>
                <p class="text-slate-300 text-xs leading-relaxed">
                    Dompet Sosial Robbani Peduli adalah lembaga filantropi Islam yang menghimpun dan menyalurkan dana Zakat, Infaq, Sedekah, dan Wakaf (ZISWAF) secara amanah dan transparan.
                </p>
                <div class="mt-3 flex items-center gap-3">
                    <img src="{{ asset('images/yakesma-logo.png') }}" alt="Mitra Yakesma" class="h-7 bg-white rounded px-2 py-0.5 object-contain">
                    <img src="{{ asset('images/payment-icons.png') }}" alt="Metode Bayar" class="h-5 bg-white rounded px-2 py-0.5 object-contain">
                </div>
            </div>
            <div>
                <h4 class="text-white font-bold mb-3">Navigasi</h4>
                <ul class="space-y-2 text-xs text-slate-300">
                    <li><a href="{{ route('public.about') }}" class="hover:text-[#ff9800]">Tentang Kami</a></li>
                    <li><a href="{{ route('public.campaigns.index') }}" class="hover:text-[#ff9800]">Program Kebaikan</a></li>
                    <li><a href="{{ route('public.volunteers') }}" class="hover:text-[#ff9800]">Relawan DSRP</a></li>
                    <li><a href="{{ route('public.zakat') }}" class="hover:text-[#ff9800]">Kalkulator Zakat</a></li>
                    <li><a href="{{ route('public.articles.index') }}" class="hover:text-[#ff9800]">Artikel &amp; Berita</a></li>
                    <li><a href="{{ $portalTarget }}" class="hover:text-[#ff9800]">Portal Relawan &amp; Admin</a></li>
                    <li data-pwa-install class="hidden">
                        <button type="button" onclick="window.dsrpPromptPwaInstall()" class="text-[#ff9800] hover:underline font-bold cursor-pointer">
                            <i class="fas fa-download mr-1"></i> Pasang Aplikasi DSRP
                        </button>
                    </li>
                </ul>
            </div>
            <div>
                <h4 class="text-white font-bold mb-3">Sekretariat &amp; Rekening Resmi</h4>
                <p class="text-xs text-slate-300 leading-relaxed">
                    {{ $instAddress }}<br>
                    <strong>Rekening:</strong> {{ $instBank }}<br>
                    <strong>WhatsApp:</strong> {{ $waDisplay ?: '0853-8449-9599' }}
                </p>
            </div>
        </div>
        <div class="border-t border-white/10 py-4 text-center text-xs text-slate-400">
            &copy; {{ date('Y') }} Dompet Sosial Robbani Peduli (dsrp.or.id).
        </div>
    </footer>
    @endunless

    {{-- Clean Flat 5-Tab Mobile Bottom Bar (matching mobile reference screenshot 2) --}}
    <nav class="md:hidden fixed bottom-0 inset-x-0 bg-white border-t border-slate-200 z-40 h-16 px-1 grid grid-cols-5 items-center shadow-[0_-2px_10px_rgba(0,0,0,0.04)]">
        <a href="{{ route('home') }}" class="flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold {{ request()->routeIs('home') ? 'text-[#4caf50]' : 'text-slate-400' }}">
            <i class="fas fa-home text-lg"></i>
            <span>Home</span>
        </a>
        <a href="{{ route('public.zakat') }}" class="flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold {{ request()->routeIs('public.zakat') ? 'text-[#4caf50]' : 'text-slate-400' }}">
            <i class="fas fa-calculator text-lg"></i>
            <span>Zakat</span>
        </a>
        <a href="{{ route('public.campaigns.index') }}" class="flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold {{ request()->routeIs('public.campaigns.*', 'public.donations.*') ? 'text-[#4caf50]' : 'text-slate-400' }}">
            <i class="fas fa-receipt text-lg"></i>
            <span>Donasi</span>
        </a>
        <a href="{{ route('public.articles.index') }}" class="flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold {{ request()->routeIs('public.articles.*') ? 'text-[#4caf50]' : 'text-slate-400' }}">
            <i class="fas fa-envelope text-lg"></i>
            <span>Artikel</span>
        </a>
        <a href="{{ $portalTarget }}" class="flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold {{ request()->routeIs('login', 'portal.*', 'admin.*') ? 'text-[#4caf50]' : 'text-slate-400' }}">
            <i class="fas fa-user text-lg"></i>
            <span>Akun</span>
        </a>
    </nav>
</div>
@endsection
