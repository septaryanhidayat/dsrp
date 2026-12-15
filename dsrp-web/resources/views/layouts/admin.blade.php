@extends('layouts.app')

@section('body_bg', '#f5f8f5')

@section('body')
@php
    $user = auth()->user();
    $navGroups = [
        [
            'label' => 'Utama',
            'items' => [
                [
                    'label' => 'Dashboard & Donasi',
                    'route' => route('admin.rekap.index'),
                    'active' => request()->routeIs('admin.rekap.*'),
                    'icon' => 'fa-chart-pie',
                ],
            ],
        ],
        [
            'label' => 'Manajemen Data',
            'items' => [
                [
                    'label' => 'Manajemen Halaqah',
                    'route' => route('admin.halaqahs.index'),
                    'active' => request()->routeIs('admin.halaqahs.*'),
                    'icon' => 'fa-people-group',
                ],
                [
                    'label' => 'Manajemen User',
                    'route' => route('admin.users.index'),
                    'active' => request()->routeIs('admin.users.*'),
                    'icon' => 'fa-users-cog',
                ],
                [
                    'label' => 'Master Konten',
                    'route' => route('admin.master.index'),
                    'active' => request()->routeIs('admin.master.*'),
                    'icon' => 'fa-layer-group',
                ],
            ],
        ],
        [
            'label' => 'AI & Sistem',
            'items' => [
                [
                    'label' => 'Analisa AI',
                    'route' => route('admin.ai.index'),
                    'active' => request()->routeIs('admin.ai.*'),
                    'icon' => 'fa-wand-magic-sparkles',
                ],
                [
                    'label' => 'Log Aktivitas',
                    'route' => route('admin.logs.index'),
                    'active' => request()->routeIs('admin.logs.*'),
                    'icon' => 'fa-clock-rotate-left',
                ],
                [
                    'label' => 'Pengaturan',
                    'route' => route('admin.settings.index'),
                    'active' => request()->routeIs('admin.settings.*'),
                    'icon' => 'fa-sliders',
                ],
            ],
        ],
        [
            'label' => 'Akses Portal',
            'items' => [
                [
                    'label' => 'Portal Relawan',
                    'route' => route('portal.dashboard'),
                    'active' => false,
                    'icon' => 'fa-hand-holding-heart',
                ],
                [
                    'label' => 'Monitor Kelompok',
                    'route' => route('portal.pembina'),
                    'active' => false,
                    'icon' => 'fa-users-viewfinder',
                ],
                [
                    'label' => 'Lihat Web Publik',
                    'route' => route('home'),
                    'active' => false,
                    'icon' => 'fa-globe',
                ],
            ],
        ],
    ];
@endphp

<div class="min-h-screen flex bg-[#f5f8f5] text-slate-800">
    {{-- Mobile Backdrop --}}
    <div id="admin-sidebar-backdrop"
         onclick="toggleAdminSidebar(false)"
         class="hidden fixed inset-0 z-40 bg-black/50 backdrop-blur-xs lg:hidden"></div>

    {{-- Left Fixed Sidebar (Pure DSRP Forest Green + Leaf Green + Orange) --}}
    <aside id="admin-sidebar"
           class="fixed inset-y-0 left-0 z-50 w-64 -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-out flex flex-col bg-gradient-to-b from-[#144d17] via-[#134616] to-[#0f3812] text-white shadow-xl border-r border-[#1f6a24]">
        {{-- Brand Logo Header --}}
        <div class="p-4 border-b border-white/10">
            <div class="flex items-center justify-between gap-2">
                <a href="{{ route('admin.rekap.index') }}"
                   class="flex-1 bg-white rounded-xl px-3 py-2 flex items-center justify-center shadow-sm">
                    <img src="{{ asset('images/dsrp-logo.png') }}"
                         alt="Dompet Sosial Robbani Peduli"
                         class="h-8 w-auto object-contain">
                </a>
                <button type="button"
                        onclick="toggleAdminSidebar(false)"
                        aria-label="Tutup Menu"
                        class="lg:hidden w-9 h-9 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center cursor-pointer">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="mt-2.5 flex items-center justify-between px-1">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#b9e6a8]">Admin Panel ZISWAF</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#ff8a00] text-white">v2.0</span>
            </div>
        </div>

        {{-- Navigation Groups --}}
        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
            @foreach($navGroups as $group)
                <div>
                    <div class="px-3 mb-1.5 text-[10px] font-extrabold uppercase tracking-widest text-[#9fd88f]/80">
                        {{ $group['label'] }}
                    </div>
                    <div class="space-y-1">
                        @foreach($group['items'] as $item)
                            <a href="{{ $item['route'] }}"
                               class="group flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-[13px] font-semibold transition {{ $item['active'] ? 'bg-[#4caf50] text-white shadow-[0_6px_16px_rgba(76,175,80,0.35)] border-l-4 border-[#ff9800]' : 'text-white/85 hover:bg-white/10 hover:text-white' }}">
                                <span class="w-5 text-center {{ $item['active'] ? 'text-white' : 'text-[#8bc34a] group-hover:text-white' }}">
                                    <i class="fas {{ $item['icon'] }}"></i>
                                </span>
                                <span class="truncate">{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </nav>

        {{-- Sidebar Footer User Card --}}
        <div class="p-3.5 border-t border-white/10 bg-black/15">
            <div class="flex items-center gap-3 mb-3">
                @if($user->profile_photo_url)
                    <img src="{{ $user->profile_photo_url }}" alt="{{ $user->name }}"
                         onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');"
                         class="w-10 h-10 rounded-full object-cover border-2 border-[#8bc34a] bg-white shrink-0">
                    <div class="hidden w-10 h-10 rounded-full bg-[#4caf50] border-2 border-[#8bc34a] flex items-center justify-center font-extrabold text-sm text-white shrink-0">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                @else
                    <div class="w-10 h-10 rounded-full bg-[#4caf50] border-2 border-[#8bc34a] flex items-center justify-center font-extrabold text-sm text-white shrink-0">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                @endif
                <div class="min-w-0 flex-1">
                    <div class="text-xs font-bold text-white truncate">{{ $user->name }}</div>
                    <div class="text-[11px] text-[#b9e6a8] font-medium truncate">{{ ucfirst($user->role) }}</div>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="w-full py-2 rounded-xl bg-[#ff8a00] hover:bg-[#e67800] text-white text-xs font-extrabold flex items-center justify-center gap-2 shadow-sm transition cursor-pointer">
                    <i class="fas fa-sign-out-alt"></i> Keluar
                </button>
            </form>
        </div>
    </aside>

    {{-- Right Main Workspace --}}
    <div class="flex-1 lg:pl-64 min-w-0 flex flex-col">
        {{-- Sticky Clean White Header --}}
        <header class="sticky top-0 z-30 h-16 bg-white/95 backdrop-blur-xs border-b border-[#e2ece0] px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4 shadow-[0_1px_8px_rgba(20,77,23,0.04)]">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button"
                        onclick="toggleAdminSidebar(true)"
                        aria-label="Buka Menu Admin"
                        class="lg:hidden w-10 h-10 rounded-xl border-2 border-[#4caf50] text-[#1a5d1a] bg-white flex items-center justify-center cursor-pointer shrink-0">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="min-w-0">
                    <h1 class="text-base sm:text-lg font-extrabold text-[#1a5d1a] leading-tight truncate">
                        @yield('admin_title', 'Dashboard Admin')
                    </h1>
                    <p class="hidden sm:block text-xs text-slate-500 truncate">
                        @yield('admin_subtitle', 'Pusat kendali penghimpunan ZISWAF Dompet Sosial Robbani Peduli')
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <a href="{{ route('portal.donations.create') }}"
                   class="inline-flex items-center gap-1.5 px-3 sm:px-4 py-2 rounded-xl bg-gradient-to-r from-[#1a5d1a] to-[#4caf50] hover:opacity-95 text-white text-xs font-bold shadow-xs transition">
                    <i class="fas fa-plus"></i>
                    <span class="hidden sm:inline">Input Donasi</span>
                </a>
                <a href="{{ route('home') }}" target="_blank"
                   class="hidden md:inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-[#f1f8e9] hover:bg-[#e4f2d6] text-[#1a5d1a] border border-[#cde6be] text-xs font-bold transition">
                    <i class="fas fa-external-link-alt text-[11px]"></i> Web Publik
                </a>
                <div class="hidden sm:flex items-center gap-2 pl-2 border-l border-slate-200">
                    <div class="w-8 h-8 rounded-full bg-[#f1f8e9] border border-[#8bc34a] text-[#1a5d1a] flex items-center justify-center text-xs font-extrabold">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                    <span class="text-xs font-bold text-slate-700 max-w-[120px] truncate">{{ $user->name }}</span>
                </div>
            </div>
        </header>

        {{-- Page Body --}}
        <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-[1440px] w-full mx-auto">
            @hasSection('header_actions')
                <div class="mb-5 flex flex-wrap items-center justify-end gap-2">
                    @yield('header_actions')
                </div>
            @endif

            @if(session('success'))
                <div class="mb-5 rounded-xl bg-[#f1f8e9] border border-[#a5d67a] px-4 py-3 text-sm text-[#1a5d1a] font-semibold flex items-center gap-2">
                    <i class="fas fa-check-circle text-[#4caf50]"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="mb-5 rounded-xl bg-[#fff3e0] border border-[#ffcc80] px-4 py-3 text-sm text-[#c75b00] font-semibold flex items-center gap-2">
                    <i class="fas fa-exclamation-triangle text-[#ff8a00]"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-5 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

{{-- Shared Image / Info Modal --}}
<div id="dsrp-modal"
     class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4"
     onclick="if(event.target===this) closeDsrpModal()">
    <div class="bg-white rounded-2xl max-w-md w-full overflow-hidden shadow-2xl border border-[#e2ece0]">
        <div id="dsrp-modal-img-wrap" class="hidden bg-[#f5f8f5] max-h-72 overflow-hidden flex items-center justify-center">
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
function toggleAdminSidebar(forceOpen) {
    const sidebar = document.getElementById('admin-sidebar');
    const backdrop = document.getElementById('admin-sidebar-backdrop');
    if (!sidebar || !backdrop) return;
    const isClosed = sidebar.classList.contains('-translate-x-full');
    const open = typeof forceOpen === 'boolean' ? forceOpen : isClosed;
    if (open) {
        sidebar.classList.remove('-translate-x-full');
        backdrop.classList.remove('hidden');
    } else {
        sidebar.classList.add('-translate-x-full');
        backdrop.classList.add('hidden');
    }
}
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
</script>
@endpush
@endsection
