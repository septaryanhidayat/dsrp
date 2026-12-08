@extends('layouts.public')

@section('title', 'Relawan Dompet Sosial Robbani Peduli - DSRP')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-6 sm:py-9 space-y-8">
    {{-- 1. Hero Header matching main site & Portal theme --}}
    <section class="relative overflow-hidden rounded-[24px] bg-gradient-to-br from-[#144d17] via-[#1a5d1a] to-[#4caf50] text-white p-6 sm:p-9 shadow-[0_12px_32px_rgba(20,77,23,0.16)]">
        <div class="pointer-events-none absolute -right-12 -top-12 w-52 h-52 rounded-full bg-white/10"></div>
        <div class="pointer-events-none absolute -left-8 -bottom-14 w-40 h-40 rounded-full bg-[#ff8a00]/20"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="max-w-2xl">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#ff8a00] text-white text-[11px] font-extrabold uppercase tracking-wider mb-3">
                    <i class="fas fa-id-badge"></i> Profil &amp; Legalitas Relawan
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold leading-tight">Relawan Dompet Sosial Robbani Peduli</h1>
                <p class="text-white/85 text-xs sm:text-sm mt-2 leading-relaxed">
                    Daftar kartu tanda pengenal resmi para relawan dan pembina halaqah penghimpunan ZISWAF Dompet Sosial Robbani Peduli.
                </p>
            </div>

            <div class="grid grid-cols-3 gap-2.5 sm:gap-3 lg:min-w-[380px]">
                <div class="bg-white/15 backdrop-blur-xs border border-white/25 rounded-2xl p-3 text-center">
                    <div class="text-[10px] font-bold uppercase text-white/85">Kartu Resmi</div>
                    <div class="text-lg sm:text-2xl font-extrabold mt-0.5">{{ count($cards) }}</div>
                </div>
                <div class="bg-white/15 backdrop-blur-xs border border-white/25 rounded-2xl p-3 text-center">
                    <div class="text-[10px] font-bold uppercase text-white/85">Akun Portal</div>
                    <div class="text-lg sm:text-2xl font-extrabold mt-0.5">{{ $activeUserCount }}</div>
                </div>
                <div class="bg-white/15 backdrop-blur-xs border border-white/25 rounded-2xl p-3 text-center">
                    <div class="text-[10px] font-bold uppercase text-white/85">Penghimpunan</div>
                    <div class="text-xs sm:text-sm font-extrabold mt-1 truncate">Rp {{ number_format($globalTotal, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Top Fundraiser Aktif Showcase (Public Accountability without exposing donor PII) --}}
    @if($topLeaderboard->isNotEmpty())
        <section class="bg-white rounded-[22px] p-5 sm:p-7 border border-[#dce8d8] shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-5">
                <div>
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#ff8a00]">Apresiasi Kinerja</span>
                    <h2 class="text-lg sm:text-xl font-extrabold text-[#1a5d1a]">Fundraiser Aktif Terbaik</h2>
                </div>
                <a href="{{ auth()->check() ? route('portal.ranking') : route('login') }}"
                   class="text-xs font-bold text-[#4caf50] hover:underline">
                    {{ auth()->check() ? 'Buka Papan Peringkat →' : 'Login Relawan →' }}
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                @foreach($topLeaderboard->take(8) as $idx => $row)
                    <div class="flex items-center gap-3 p-3.5 rounded-2xl border {{ $idx < 3 ? 'border-[#ffcc80] bg-[#fffaf2]' : 'border-[#dce8d8] bg-[#f8faf7]' }}">
                        @if(!empty($row['profile_photo_url']))
                            <img src="{{ $row['profile_photo_url'] }}" alt="{{ $row['name'] }}"
                                 class="w-12 h-12 rounded-full object-cover border-2 border-[#4caf50] shrink-0">
                        @else
                            <div class="w-12 h-12 rounded-full bg-[#f1f8e9] border-2 border-[#7ed321] text-[#1a5d1a] flex items-center justify-center font-extrabold text-sm shrink-0">
                                {{ strtoupper(substr($row['name'], 0, 1)) }}
                            </div>
                        @endif
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5">
                                <span class="text-[10px] font-extrabold px-1.5 py-0.5 rounded {{ $idx < 3 ? 'bg-[#ff8a00] text-white' : 'bg-[#1a5d1a] text-white' }}">
                                    #{{ $row['rank'] }}
                                </span>
                                <span class="font-bold text-xs sm:text-sm text-slate-800 truncate">{{ $row['name'] }}</span>
                            </div>
                            <div class="text-[11px] text-slate-500 truncate mt-0.5">{{ $row['halaqah_name'] ?? 'Relawan DSRP' }}</div>
                            <div class="text-xs font-extrabold text-[#1a5d1a] mt-0.5">
                                Rp {{ number_format($row['total_collected'], 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 3. Search & Filter Galeri Kartu Resmi Relawan (from WP Page relawan-dsrp) --}}
    <section class="space-y-5">
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-[#dce8d8] shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base sm:text-lg font-extrabold text-[#1a5d1a]">Galeri Kartu Pengenal Relawan</h2>
                <p class="text-xs text-slate-500">Klik kartu mana saja untuk memperbesar profil dan ID Relawan.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <input id="relawan-search" type="search" oninput="filterRelawanCards()"
                       placeholder="Cari nama relawan / halaqah..."
                       class="w-full sm:w-64 rounded-xl border border-slate-200 bg-[#f8faf7] px-3.5 py-2 text-xs sm:text-sm focus:border-[#4caf50] focus:outline-none">
                <select id="relawan-filter" onchange="filterRelawanCards()"
                        class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700">
                    <option value="all">Semua ({{ count($cards) }})</option>
                    <option value="pembina">Pembina Halaqah</option>
                    <option value="portal">Terdaftar Portal Aktif</option>
                </select>
            </div>
        </div>

        <div id="relawan-cards-grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3.5 sm:gap-5">
            @foreach($cards as $c)
                @php
                    $isPembina = str_contains(strtolower($c['role'] ?? ''), 'pembina');
                    $hasPortal = ! empty($c['has_portal_account']);
                @endphp
                <button type="button"
                        data-name="{{ strtolower($c['name'] . ' ' . ($c['halaqah_name'] ?? '')) }}"
                        data-pembina="{{ $isPembina ? '1' : '0' }}"
                        data-portal="{{ $hasPortal ? '1' : '0' }}"
                        onclick="openRelawanModal('{{ asset($c['card_image']) }}', '{{ addslashes($c['name']) }}', '{{ addslashes($c['halaqah_name'] ?? $c['role']) }}')"
                        class="relawan-card group text-left bg-white rounded-2xl overflow-hidden border border-[#dce8d8] shadow-xs hover:shadow-md hover:border-[#4caf50] hover:-translate-y-0.5 transition cursor-pointer flex flex-col">
                    <div class="aspect-[440/710] w-full overflow-hidden bg-slate-50">
                        <img src="{{ asset($c['card_image']) }}" alt="{{ $c['name'] }}" loading="lazy"
                             class="w-full h-full object-cover group-hover:scale-[1.02] transition duration-300">
                    </div>
                    <div class="p-3 border-t border-slate-100">
                        <div class="font-bold text-xs sm:text-[13px] text-slate-800 truncate">{{ $c['name'] }}</div>
                        <div class="text-[10px] font-semibold truncate {{ $isPembina ? 'text-[#ff8a00]' : 'text-[#4caf50]' }}">
                            {{ $c['halaqah_name'] ?? $c['role'] }}
                        </div>
                    </div>
                </button>
            @endforeach
        </div>
    </section>
</div>

{{-- Zoom Modal for Relawan ID Card --}}
<div id="relawan-zoom-modal" class="hidden fixed inset-0 z-50 bg-black/75 backdrop-blur-xs flex items-center justify-center p-4"
     onclick="if(event.target===this) closeRelawanModal()">
    <div class="bg-white rounded-2xl max-w-sm w-full overflow-hidden shadow-2xl border border-[#dce8d8]">
        <img id="relawan-zoom-img" src="" alt="Kartu Relawan" class="w-full max-h-[75vh] object-contain bg-slate-50">
        <div class="p-4 text-center">
            <h3 id="relawan-zoom-name" class="font-extrabold text-[#1a5d1a] text-base"></h3>
            <p id="relawan-zoom-sub" class="text-xs text-slate-500 mt-0.5 mb-3"></p>
            <button type="button" onclick="closeRelawanModal()"
                    class="w-full py-2.5 rounded-xl bg-gradient-to-r from-[#1a5d1a] to-[#4caf50] text-white font-bold text-xs cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
function filterRelawanCards() {
    const q = (document.getElementById('relawan-search')?.value || '').trim().toLowerCase();
    const filter = document.getElementById('relawan-filter')?.value || 'all';
    document.querySelectorAll('#relawan-cards-grid .relawan-card').forEach(el => {
        const nameMatch = !q || (el.dataset.name || '').includes(q);
        const typeMatch = filter === 'all'
            || (filter === 'pembina' && el.dataset.pembina === '1')
            || (filter === 'portal' && el.dataset.portal === '1');
        el.classList.toggle('hidden', !(nameMatch && typeMatch));
    });
}
function openRelawanModal(img, name, sub) {
    document.getElementById('relawan-zoom-img').src = img;
    document.getElementById('relawan-zoom-name').innerText = name;
    document.getElementById('relawan-zoom-sub').innerText = sub;
    document.getElementById('relawan-zoom-modal').classList.remove('hidden');
}
function closeRelawanModal() {
    document.getElementById('relawan-zoom-modal').classList.add('hidden');
}
</script>
@endpush
@endsection
