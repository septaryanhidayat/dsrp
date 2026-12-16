@extends('layouts.app')

@section('body_bg', '#f8faf8')

@section('body')
@php
    $user = auth()->user();
    $uStats = $portalUserStats ?? ['total_collected' => 0, 'percentage' => 0, 'rank' => '-', 'total_users' => 0, 'target' => 2500000];
    $portalTarget = $user->isAdmin() ? route('admin.rekap.index') : route('portal.dashboard');
    $portalTabs = [
        ['label' => 'Beranda', 'route' => route('portal.dashboard'), 'active' => request()->routeIs('portal.dashboard'), 'icon' => 'fa-home'],
        ['label' => 'Input Donasi', 'route' => route('portal.donations.create'), 'active' => request()->routeIs('portal.donations.create', 'portal.donations.edit'), 'icon' => 'fa-paper-plane'],
        ['label' => 'Riwayat', 'route' => route('portal.history'), 'active' => request()->routeIs('portal.history'), 'icon' => 'fa-history'],
        ['label' => 'Peringkat', 'route' => route('portal.ranking'), 'active' => request()->routeIs('portal.ranking'), 'icon' => 'fa-trophy'],
    ];
    if ($user->isAdmin() || $user->isPembina()) {
        $portalTabs[] = ['label' => 'Monitor Kelompok', 'route' => route('portal.pembina'), 'active' => request()->routeIs('portal.pembina*'), 'icon' => 'fa-users-viewfinder'];
    }
    $portalTabs[] = ['label' => 'Profil', 'route' => route('portal.profile'), 'active' => request()->routeIs('portal.profile'), 'icon' => 'fa-user-circle'];
    $portalTabs[] = ['label' => 'FAQ', 'route' => route('portal.faq'), 'active' => request()->routeIs('portal.faq'), 'icon' => 'fa-circle-question'];
@endphp

<div class="min-h-screen flex flex-col bg-[#f8faf8] pb-20 md:pb-8">
    {{-- 1. Main Website Header (1:1 unified with layouts/public.blade.php) --}}
    <header class="bg-white border-b border-slate-200/70 sticky top-0 z-40">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center shrink-0">
                <img src="{{ asset('images/dsrp-logo.png') }}" alt="Dompet Sosial Robbani Peduli" class="h-10 sm:h-11 w-auto object-contain">
            </a>

            <nav class="hidden md:flex items-center gap-6 text-[14px] font-medium">
                <a href="{{ route('home') }}" class="text-[#416d3e] hover:text-[#1a5d1a] transition">Home</a>
                <a href="{{ route('public.about') }}" class="text-[#416d3e] hover:text-[#1a5d1a] transition">Tentang Kami</a>
                <a href="{{ route('public.campaigns.index') }}" class="text-[#416d3e] hover:text-[#1a5d1a] transition">Donasi</a>
                <a href="{{ route('public.volunteers') }}" class="text-[#416d3e] hover:text-[#1a5d1a] transition">Relawan</a>
                <a href="{{ route('portal.dashboard') }}" class="text-[#d4a017] font-semibold transition">Portal Relawan</a>
                <a href="{{ route('public.articles.index') }}" class="text-[#416d3e] hover:text-[#1a5d1a] transition">Artikel</a>
                <a href="{{ route('public.zakat') }}" class="text-[#416d3e] hover:text-[#1a5d1a] transition">Hitung Zakat</a>
            </nav>

            <div class="hidden md:flex items-center gap-3 shrink-0">
                @if($user->isAdmin())
                    <a href="{{ route('admin.rekap.index') }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-[#1a5d1a] hover:bg-[#134616] text-white text-xs font-bold shadow-xs transition">
                        <i class="fas fa-chart-pie text-[11px]"></i> Panel Admin
                    </a>
                @endif
                <a href="{{ route('portal.profile') }}" class="flex items-center gap-2 text-xs font-semibold text-slate-700 hover:text-[#1a5d1a] transition">
                    @if($user->profile_photo_url)
                        <img src="{{ $user->profile_photo_url }}" alt="{{ $user->name }}"
                             onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');"
                             class="w-8 h-8 rounded-full object-cover border border-[#4caf50]">
                        <span class="hidden w-8 h-8 rounded-full bg-[#f1f8e9] border border-[#8bc34a] text-[#1a5d1a] flex items-center justify-center font-extrabold text-xs">
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        </span>
                    @else
                        <span class="w-8 h-8 rounded-full bg-[#f1f8e9] border border-[#8bc34a] text-[#1a5d1a] flex items-center justify-center font-extrabold text-xs">
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        </span>
                    @endif
                    <span class="max-w-[130px] truncate">{{ $user->name }}</span>
                </a>
                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit" title="Keluar"
                            class="px-3 py-1.5 rounded-full bg-[#fff3e0] hover:bg-[#ff8a00] text-[#e65100] hover:text-white border border-[#ffcc80] text-xs font-bold transition cursor-pointer">
                        <i class="fas fa-sign-out-alt"></i> Keluar
                    </button>
                </form>
            </div>

            <button type="button" onclick="document.getElementById('portal-top-drawer').classList.toggle('hidden')"
                    aria-label="Menu Portal"
                    class="md:hidden w-10 h-10 rounded-lg border-2 border-[#5eb81d] text-[#5eb81d] flex items-center justify-center cursor-pointer">
                <i class="fas fa-bars text-lg"></i>
            </button>
        </div>

        <div id="portal-top-drawer" class="hidden md:hidden bg-white border-t border-slate-100 px-4 py-3 space-y-1 text-sm font-semibold text-slate-700 shadow-lg">
            <a href="{{ route('portal.dashboard') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('portal.dashboard') ? 'bg-[#f1f8e9] text-[#1a5d1a]' : '' }}">Beranda Relawan</a>
            <a href="{{ route('portal.donations.create') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('portal.donations.create') ? 'bg-[#f1f8e9] text-[#1a5d1a]' : '' }}">Input Donasi</a>
            <a href="{{ route('portal.history') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('portal.history') ? 'bg-[#f1f8e9] text-[#1a5d1a]' : '' }}">Riwayat Laporan</a>
            <a href="{{ route('portal.ranking') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('portal.ranking') ? 'bg-[#f1f8e9] text-[#1a5d1a]' : '' }}">Papan Peringkat</a>
            @if($user->isAdmin() || $user->isPembina())
                <a href="{{ route('portal.pembina') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('portal.pembina*') ? 'bg-[#f1f8e9] text-[#1a5d1a]' : '' }}">Monitor Kelompok</a>
            @endif
            <a href="{{ route('portal.profile') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('portal.profile') ? 'bg-[#f1f8e9] text-[#1a5d1a]' : '' }}">Profil Akun</a>
            <a href="{{ route('portal.faq') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('portal.faq') ? 'bg-[#f1f8e9] text-[#1a5d1a]' : '' }}">Panduan FAQ</a>
            <a href="{{ route('public.zakat') }}" class="block px-3 py-2 rounded-lg text-slate-600">Kalkulator Zakat</a>
            <a href="{{ route('public.volunteers') }}" class="block px-3 py-2 rounded-lg text-slate-600">Galeri Relawan DSRP</a>
            <a href="{{ route('home') }}" class="block px-3 py-2 rounded-lg text-slate-500">Lihat Web Utama</a>
            <button type="button" data-pwa-install onclick="window.dsrpPromptPwaInstall()"
                    class="hidden w-full text-left px-3 py-2 rounded-lg bg-[#fff8ed] text-[#e65100] font-bold cursor-pointer">
                <i class="fas fa-download mr-1.5"></i> Pasang Aplikasi DSRP
            </button>
            @if($user->isAdmin())
                <a href="{{ route('admin.rekap.index') }}" class="block px-3 py-2 rounded-lg bg-[#1a5d1a] text-white text-center font-bold mt-2">Buka Dashboard Admin</a>
            @endif
            <form method="POST" action="{{ route('logout') }}" class="pt-1">
                @csrf
                <button type="submit" class="w-full py-2 rounded-lg bg-[#ff8a00] text-white font-bold text-center cursor-pointer">Keluar</button>
            </form>
        </div>
    </header>

    {{-- 2. Main Portal Workspace Container matching public site max-w-6xl --}}
    <div class="max-w-6xl w-full mx-auto px-4 sm:px-6 pt-5 space-y-5 flex-1">
        {{-- Modern DSRP Forest-to-Leaf Greeting & KPI Card --}}
        <section class="relative overflow-hidden rounded-[22px] bg-gradient-to-br from-[#144d17] via-[#1a5d1a] to-[#4caf50] text-white p-5 sm:p-7 shadow-[0_12px_32px_rgba(20,77,23,0.16)]">
            <div class="pointer-events-none absolute -right-10 -top-12 w-48 h-48 rounded-full bg-white/10"></div>
            <div class="pointer-events-none absolute -left-8 -bottom-14 w-36 h-36 rounded-full bg-[#ff8a00]/20"></div>

            <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                <div class="flex items-center gap-4 min-w-0">
                    <div class="shrink-0">
                        @if($user->profile_photo_url)
                            <img src="{{ $user->profile_photo_url }}" alt="{{ $user->name }}"
                                 onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');"
                                 class="w-16 h-16 sm:w-[72px] sm:h-[72px] rounded-2xl object-cover border-[3px] border-white/80 bg-white shadow-md">
                            <div class="hidden w-16 h-16 sm:w-[72px] sm:h-[72px] rounded-2xl bg-white p-2 flex items-center justify-center border-[3px] border-white/70 shadow-md">
                                <img src="{{ asset('images/dsrp-logo.png') }}" alt="DSRP" class="w-full h-full object-contain">
                            </div>
                        @else
                            <div class="w-16 h-16 sm:w-[72px] sm:h-[72px] rounded-2xl bg-white p-2 flex items-center justify-center border-[3px] border-white/70 shadow-md">
                                <img src="{{ asset('images/dsrp-logo.png') }}" alt="DSRP" class="w-full h-full object-contain">
                            </div>
                        @endif
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <span class="text-white/90 text-xs font-medium">Assalamu'alaikum,</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wide bg-[#ff8a00] text-white">
                                {{ ucfirst($user->role) }}
                            </span>
                        </div>
                        <h1 class="text-xl sm:text-2xl font-extrabold leading-tight truncate">{{ $user->name }}</h1>
                        <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-white/90">
                            <span class="inline-flex items-center gap-1 bg-white text-[#144d17] px-2.5 py-0.5 rounded-full font-extrabold text-[11px]">
                                ID {{ $user->displayVolunteerCode() }}
                            </span>
                            <span class="text-white/75 text-[11px] hidden sm:inline">Portal Relawan &amp; Penghimpunan ZISWAF</span>
                        </div>
                    </div>
                </div>

                {{-- 3 Translucent KPI Mini-Cards --}}
                <div class="grid grid-cols-3 gap-2.5 sm:gap-3 lg:min-w-[430px]">
                    <div class="bg-white/15 backdrop-blur-xs border border-white/25 rounded-2xl p-3 sm:px-4">
                        <div class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-white/85">Capaian Saya</div>
                        <div class="text-xs sm:text-base font-extrabold mt-0.5 truncate">Rp {{ number_format($uStats['total_collected'] ?? 0, 0, ',', '.') }}</div>
                    </div>
                    <div class="bg-white/15 backdrop-blur-xs border border-white/25 rounded-2xl p-3 sm:px-4">
                        <div class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-white/85">Target</div>
                        <div class="text-xs sm:text-base font-extrabold mt-0.5">{{ $uStats['percentage'] ?? 0 }}%</div>
                    </div>
                    <div class="bg-white/15 backdrop-blur-xs border border-white/25 rounded-2xl p-3 sm:px-4">
                        <div class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-white/85">Ranking</div>
                        <div class="text-xs sm:text-base font-extrabold mt-0.5">#{{ $uStats['rank'] ?? '-' }}</div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Crisp Horizontal Portal Sub-Navigation Strip --}}
        <nav class="bg-white rounded-2xl border border-[#dce8d8] p-2 shadow-xs flex items-center gap-1.5 overflow-x-auto">
            @foreach($portalTabs as $tab)
                <a href="{{ $tab['route'] }}"
                   class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs sm:text-[13px] font-bold whitespace-nowrap transition {{ $tab['active'] ? 'bg-[#1a5d1a] text-white shadow-xs' : 'text-slate-600 hover:bg-[#f1f8e9] hover:text-[#1a5d1a]' }}">
                    <i class="fas {{ $tab['icon'] }} {{ $tab['active'] ? 'text-[#7ed321]' : 'text-[#4caf50]' }}"></i>
                    <span>{{ $tab['label'] }}</span>
                </a>
            @endforeach
            <div class="ml-auto hidden sm:flex items-center gap-2 pl-2">
                @yield('header_actions')
            </div>
        </nav>

        @if(session('success'))
            <div class="rounded-xl bg-[#f1f8e9] border border-[#a5d67a] px-4 py-3 text-sm text-[#1a5d1a] font-semibold flex items-center gap-2">
                <i class="fas fa-check-circle text-[#4caf50]"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="rounded-xl bg-[#fff3e0] border border-[#ffcc80] px-4 py-3 text-sm text-[#c75b00] font-semibold flex items-center gap-2">
                <i class="fas fa-exclamation-triangle text-[#ff8a00]"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Page Specific Content --}}
        <main>
            @yield('content')
        </main>
    </div>

    {{-- Symmetrical 7-Item Mobile Bottom Bar (3 Left + 1 Large Center Input Data + 3 Right) --}}
    <nav class="md:hidden fixed bottom-0 inset-x-0 bg-white border-t border-[#e2ebe0] z-40 h-16 px-1 grid grid-cols-7 items-center shadow-[0_-4px_18px_rgba(20,77,23,0.08)]">
        <a href="{{ route('portal.dashboard') }}" class="flex flex-col items-center justify-center gap-0.5 text-[9.5px] font-bold truncate {{ request()->routeIs('portal.dashboard') ? 'text-[#144d17]' : 'text-slate-400' }}">
            <i class="fas fa-home text-base {{ request()->routeIs('portal.dashboard') ? 'text-[#4caf50]' : '' }}"></i>
            <span class="truncate">Beranda</span>
        </a>
        <a href="{{ route('portal.history') }}" class="flex flex-col items-center justify-center gap-0.5 text-[9.5px] font-bold truncate {{ request()->routeIs('portal.history') ? 'text-[#144d17]' : 'text-slate-400' }}">
            <i class="fas fa-receipt text-base {{ request()->routeIs('portal.history') ? 'text-[#4caf50]' : '' }}"></i>
            <span class="truncate">Riwayat</span>
        </a>
        <a href="{{ route('portal.ranking') }}" class="flex flex-col items-center justify-center gap-0.5 text-[9.5px] font-bold truncate {{ request()->routeIs('portal.ranking') ? 'text-[#144d17]' : 'text-slate-400' }}">
            <i class="fas fa-trophy text-base {{ request()->routeIs('portal.ranking') ? 'text-[#4caf50]' : '' }}"></i>
            <span class="truncate">Ranking</span>
        </a>

        {{-- Prominent Center Action Button --}}
        <a href="{{ route('portal.donations.create') }}" class="relative flex flex-col items-center justify-end h-full pb-1.5">
            <span class="-mt-7 w-13 h-13 rounded-full p-1 bg-white shadow-[0_6px_16px_rgba(20,77,23,0.25)] flex items-center justify-center">
                <span class="w-full h-full rounded-full flex items-center justify-center text-white {{ request()->routeIs('portal.donations.*') ? 'bg-gradient-to-br from-[#e65100] to-[#ff8a00]' : 'bg-gradient-to-br from-[#144d17] to-[#4caf50]' }}">
                    <i class="fas fa-paper-plane text-base"></i>
                </span>
            </span>
            <span class="text-[9.5px] font-extrabold mt-0.5 whitespace-nowrap {{ request()->routeIs('portal.donations.*') ? 'text-[#ff8a00]' : 'text-[#144d17]' }}">Input Data</span>
        </a>

        @if($user->isAdmin() || $user->isPembina())
            <a href="{{ route('portal.pembina') }}" class="flex flex-col items-center justify-center gap-0.5 text-[9.5px] font-bold truncate {{ request()->routeIs('portal.pembina*') ? 'text-[#144d17]' : 'text-slate-400' }}">
                <i class="fas fa-users text-base {{ request()->routeIs('portal.pembina*') ? 'text-[#4caf50]' : '' }}"></i>
                <span class="truncate">Kelompok</span>
            </a>
            <a href="{{ route('public.zakat') }}" class="flex flex-col items-center justify-center gap-0.5 text-[9.5px] font-bold truncate text-slate-400 hover:text-[#144d17]">
                <i class="fas fa-calculator text-base"></i>
                <span class="truncate">Zakat</span>
            </a>
        @else
            <a href="{{ route('public.zakat') }}" class="flex flex-col items-center justify-center gap-0.5 text-[9.5px] font-bold truncate text-slate-400 hover:text-[#144d17]">
                <i class="fas fa-calculator text-base"></i>
                <span class="truncate">Zakat</span>
            </a>
            <a href="{{ route('portal.faq') }}" class="flex flex-col items-center justify-center gap-0.5 text-[9.5px] font-bold truncate {{ request()->routeIs('portal.faq') ? 'text-[#144d17]' : 'text-slate-400' }}">
                <i class="fas fa-circle-question text-base {{ request()->routeIs('portal.faq') ? 'text-[#4caf50]' : '' }}"></i>
                <span class="truncate">Panduan</span>
            </a>
        @endif

        <a href="{{ route('portal.profile') }}" class="flex flex-col items-center justify-center gap-0.5 text-[9.5px] font-bold truncate {{ request()->routeIs('portal.profile') ? 'text-[#144d17]' : 'text-slate-400' }}">
            <i class="fas fa-user text-base {{ request()->routeIs('portal.profile') ? 'text-[#4caf50]' : '' }}"></i>
            <span class="truncate">Profil</span>
        </a>
    </nav>
</div>

{{-- Shared Popup Modal (used by Informasi Terkini, Info App, & Bukti Transfer) --}}
<div id="dsrp-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4" onclick="if(event.target===this) closeDsrpModal()">
    <div class="bg-white rounded-2xl max-w-md w-full overflow-hidden shadow-2xl border border-[#dce8d8]">
        <div id="dsrp-modal-img-wrap" class="hidden bg-[#f8faf8] max-h-72 overflow-hidden flex items-center justify-center">
            <img id="dsrp-modal-img" src="" alt="Preview" class="w-full max-h-72 object-contain">
        </div>
        <div class="p-6 text-center">
            <h3 id="dsrp-modal-title" class="text-lg font-extrabold text-[#1a5d1a] mb-2"></h3>
            <div id="dsrp-modal-body" class="text-sm text-slate-600 leading-relaxed mb-5 whitespace-pre-line"></div>
            <button type="button" onclick="closeDsrpModal()"
                    class="w-full py-2.5 rounded-xl bg-gradient-to-r from-[#1a5d1a] to-[#4caf50] text-white font-bold text-sm shadow-sm cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
function dsrpPopup(title, message, imageUrl) {
    const modal = document.getElementById('dsrp-modal');
    const imgWrap = document.getElementById('dsrp-modal-img-wrap');
    const imgEl = document.getElementById('dsrp-modal-img');
    document.getElementById('dsrp-modal-title').textContent = title || '';
    document.getElementById('dsrp-modal-body').textContent = message || '';
    if (imageUrl) {
        imgEl.src = imageUrl;
        imgWrap.classList.remove('hidden');
    } else {
        imgEl.src = '';
        imgWrap.classList.add('hidden');
    }
    modal.classList.remove('hidden');
}
function closeDsrpModal() {
    document.getElementById('dsrp-modal').classList.add('hidden');
}
document.addEventListener('click', function (e) {
    const trigger = e.target.closest('[data-dsrp-popup]');
    if (!trigger) return;
    dsrpPopup(
        trigger.dataset.popupTitle || '',
        trigger.dataset.popupMsg || '',
        trigger.dataset.popupImg || ''
    );
});
function showAppInfo() {
    dsrpPopup(
        'DSRP App v2.0 — Portal ZISWAF',
        'Sistem Informasi Penghimpunan & Pelaporan ZISWAF Dompet Sosial Robbani Peduli.\nTarget Global: Rp {{ number_format((int) \App\Models\Setting::getValue("global_target", 150000000), 0, ",", ".") }}',
        '{{ asset("images/info-grafis-2026.png") }}'
    );
}
</script>
@endpush
@endsection
