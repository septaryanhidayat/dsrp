@extends('layouts.app')

@section('body_bg', '#e8f5e9')

@section('body')
@php
    $user = auth()->user();
    $uStats = $portalUserStats ?? ['total_collected' => 0, 'percentage' => 0, 'rank' => '-'];
@endphp
<div class="min-h-screen flex flex-col">
    {{-- Website Top Header (matches 1. Login.png, 2. Home User.png, 9. Dashboard Admin 1.png) --}}
    <header class="bg-white border-b border-slate-200 sticky top-0 z-40 shadow-[0_2px_10px_rgba(0,0,0,0.03)]">
        <div class="max-w-[1200px] mx-auto px-4 sm:px-6 h-14 sm:h-16 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2 shrink-0">
                <img src="{{ asset('images/dsrp-logo.png') }}" alt="Dompet Sosial Robbani Peduli" class="h-9 sm:h-10 w-auto object-contain">
            </a>

            <nav class="hidden md:flex items-center gap-6 text-sm font-semibold text-slate-600">
                <a href="{{ route('home') }}" class="hover:text-[#689f38]">Home</a>
                <a href="{{ route('public.about') }}" class="hover:text-[#689f38]">Tentang Kami</a>
                <a href="{{ route('public.campaigns.index') }}" class="hover:text-[#689f38]">Donasi</a>
                <a href="{{ route('public.zakat') }}" class="hover:text-[#689f38]">Hitung Zakat</a>
                <a href="{{ route('public.articles.index') }}" class="hover:text-[#689f38]">Artikel</a>
                <a href="{{ route('portal.dashboard') }}" class="text-[#ff9800] font-bold">Rekap</a>
            </nav>

            <button type="button" onclick="document.getElementById('portal-top-drawer').classList.toggle('hidden')"
                    aria-label="Menu"
                    class="md:hidden w-9 h-9 rounded-lg border-2 border-[#8bc34a] text-[#33691e] flex items-center justify-center cursor-pointer">
                <i class="fas fa-bars"></i>
            </button>
        </div>

        <div id="portal-top-drawer" class="hidden md:hidden bg-white border-t border-slate-100 px-4 py-3 space-y-1 text-sm font-semibold text-slate-700">
            <a href="{{ route('home') }}" class="block px-3 py-2 rounded-lg hover:bg-[#f1f8e9]">Home Website</a>
            <a href="{{ route('public.campaigns.index') }}" class="block px-3 py-2 rounded-lg hover:bg-[#f1f8e9]">Program Donasi</a>
            <a href="{{ route('public.zakat') }}" class="block px-3 py-2 rounded-lg hover:bg-[#f1f8e9]">Hitung Zakat</a>
            <a href="{{ route('portal.dashboard') }}" class="block px-3 py-2 rounded-lg bg-[#f1f8e9] text-[#33691e]">Beranda Rekap</a>
        </div>
    </header>

    {{-- Centered .dsrp-app Container (1200px rounded 20px on desktop, full width edge-to-edge on mobile) --}}
    <div class="flex-1 w-full max-w-[1200px] mx-auto my-0 md:my-5 bg-white md:rounded-[20px] shadow-[0_0_50px_rgba(0,0,0,0.08)] overflow-hidden flex flex-col">
        {{-- Green Gradient App Header --}}
        <div class="dsrp-grad px-4 sm:px-7 pt-4 pb-9 sm:pb-10 relative z-10 shadow-md rounded-b-[28px] md:rounded-b-none">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-3">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="shrink-0">
                        @if($user->profile_photo_url)
                            <img src="{{ $user->profile_photo_url }}" alt="{{ $user->name }}"
                                 class="w-14 h-14 sm:w-[60px] sm:h-[60px] rounded-full object-cover border-[3px] border-white/70 bg-white">
                        @else
                            <div class="w-14 h-14 sm:w-[60px] sm:h-[60px] rounded-full bg-white p-1.5 flex items-center justify-center border-[3px] border-white/70">
                                <img src="{{ asset('images/dsrp-logo.png') }}" alt="DSRP Logo" class="w-full h-full object-contain">
                            </div>
                        @endif
                    </div>
                    <div class="min-w-0">
                        <span class="block text-white/90 text-xs font-medium">Assalamu'alaikum,</span>
                        <h2 class="text-white text-lg sm:text-xl font-extrabold leading-tight truncate drop-shadow-sm">
                            {{ $user->name }}
                        </h2>
                        @if($user->halaqah)
                            <span class="inline-block text-[11px] font-semibold text-white/90 bg-white/15 px-2 py-0.5 rounded-full mt-0.5">
                                {{ $user->halaqah->name }}
                            </span>
                        @endif
                    </div>
                </div>

                {{-- Compact Pill Navigation Buttons --}}
                <div class="flex flex-wrap items-center justify-center sm:justify-end gap-2">
                    <a href="{{ route('portal.dashboard') }}"
                       class="px-3.5 py-1.5 rounded-full text-xs font-bold flex items-center gap-1.5 transition {{ request()->routeIs('portal.dashboard') ? 'bg-white text-[#689f38] shadow-sm' : 'bg-white/20 text-white hover:bg-white/30' }}">
                        <i class="fas fa-home"></i> Beranda
                    </a>
                    @if($user->isAdmin() || $user->isPembina())
                        <a href="{{ route('portal.pembina') }}"
                           class="px-3.5 py-1.5 rounded-full text-xs font-bold flex items-center gap-1.5 transition {{ request()->routeIs('portal.pembina*') ? 'bg-white text-[#689f38] shadow-sm' : 'bg-white/20 text-white hover:bg-white/30' }}">
                            <i class="fas fa-users"></i> Kelompok
                        </a>
                    @endif
                    @if($user->isAdmin())
                        <a href="{{ route('admin.rekap.index') }}"
                           class="px-3.5 py-1.5 rounded-full text-xs font-bold flex items-center gap-1.5 transition {{ request()->routeIs('admin.*') ? 'bg-white text-[#689f38] shadow-sm' : 'bg-white/20 text-white hover:bg-white/30' }}">
                            <i class="fas fa-chart-line"></i> Admin
                        </a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit"
                                class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-[#ff9800] hover:bg-[#f57c00] text-white flex items-center gap-1.5 shadow-sm transition cursor-pointer">
                            <i class="fas fa-sign-out-alt"></i> Keluar
                        </button>
                    </form>
                </div>
            </div>

            {{-- Translucent 3-Stat Row inside Header --}}
            <div class="grid grid-cols-3 bg-white/15 backdrop-blur-sm border border-white/25 rounded-xl py-2.5 sm:py-3 px-2 mt-2">
                <div class="text-center text-white border-r border-white/25 px-1">
                    <div class="text-[10px] sm:text-[11px] font-semibold uppercase tracking-wider text-white/90">Capaian</div>
                    <div class="text-xs sm:text-base font-extrabold mt-0.5 truncate">Rp {{ number_format($uStats['total_collected'] ?? 0, 0, ',', '.') }}</div>
                </div>
                <div class="text-center text-white border-r border-white/25 px-1">
                    <div class="text-[10px] sm:text-[11px] font-semibold uppercase tracking-wider text-white/90">Target</div>
                    <div class="text-xs sm:text-base font-extrabold mt-0.5">{{ $uStats['percentage'] ?? 0 }}%</div>
                </div>
                <div class="text-center text-white px-1">
                    <div class="text-[10px] sm:text-[11px] font-semibold uppercase tracking-wider text-white/90">Ranking</div>
                    <div class="text-xs sm:text-base font-extrabold mt-0.5">#{{ $uStats['rank'] ?? '-' }}</div>
                </div>
            </div>
        </div>

        {{-- Body Content --}}
        <div class="flex-1 bg-[#f7faf6] md:bg-white">
            @hasSection('is_portal_home')
                @if(session('success'))
                    <div class="mx-4 sm:mx-7 mt-4 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800 font-medium">
                        {{ session('success') }}
                    </div>
                @endif
                @yield('content')
            @else
                <div class="p-4 sm:p-7">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                        <a href="{{ route('portal.dashboard') }}"
                           class="inline-flex items-center gap-2 bg-white hover:bg-[#f1f8e9] text-slate-800 px-4 py-2.5 rounded-xl text-sm font-bold shadow-sm border border-slate-100 transition">
                            <i class="fas fa-arrow-left text-xs"></i> Kembali
                        </a>
                        @yield('header_actions')
                    </div>

                    {{-- Admin Tabs Strip (visible on all admin/* routes matching 9. Dashboard Admin*.png) --}}
                    @if(request()->routeIs('admin.*'))
                        @include('admin.partials.tabs')
                    @endif

                    @if(session('success'))
                        <div class="mb-4 rounded-xl bg-[#f1f8e9] border border-[#c5e1a5] px-4 py-3 text-sm text-[#33691e] font-semibold">
                            <i class="fas fa-check-circle mr-1.5"></i> {{ session('success') }}
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="mb-4 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700 font-semibold">
                            <i class="fas fa-exclamation-circle mr-1.5"></i> {{ session('error') }}
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="mb-4 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
                            <ul class="list-disc pl-5 space-y-1">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @yield('content')
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Shared Popup Modal (used by Informasi Terkini, Info App, & Bukti Transfer) --}}
<div id="dsrp-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4" onclick="if(event.target===this) closeDsrpModal()">
    <div class="bg-white rounded-2xl max-w-md w-full overflow-hidden shadow-2xl border border-slate-100 animate-[fadeIn_0.15s_ease-out]">
        <div id="dsrp-modal-img-wrap" class="hidden bg-slate-50 max-h-72 overflow-hidden flex items-center justify-center">
            <img id="dsrp-modal-img" src="" alt="Preview" class="w-full max-h-72 object-contain">
        </div>
        <div class="p-6 text-center">
            <h3 id="dsrp-modal-title" class="text-lg font-extrabold text-slate-900 mb-2"></h3>
            <div id="dsrp-modal-body" class="text-sm text-slate-600 leading-relaxed mb-5"></div>
            <button type="button" onclick="closeDsrpModal()"
                    class="w-full py-2.5 rounded-xl dsrp-grad text-white font-bold text-sm shadow-sm cursor-pointer">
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
    document.getElementById('dsrp-modal-title').innerText = title || '';
    document.getElementById('dsrp-modal-body').innerHTML = message || '';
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
function showAppInfo() {
    dsrpPopup(
        'DSRP App v2.0 — Portal ZISWAF',
        '<p class="mb-2">Sistem Informasi Penghimpunan &amp; Pelaporan ZISWAF Dompet Sosial Robbani Peduli.</p><p class="text-xs text-slate-500">Target Global: Rp {{ number_format((int) \App\Models\Setting::getValue("global_target", 150000000), 0, ",", ".") }}</p>',
        '{{ asset("images/info-grafis-2026.png") }}'
    );
}
</script>
@endpush
@endsection
