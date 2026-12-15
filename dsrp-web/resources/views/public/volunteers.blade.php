@extends('layouts.public')

@section('title', 'Relawan Dompet Sosial Robbani Peduli - DSRP')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-6 sm:py-9 space-y-8">
    {{-- 1. Hero Header matching main site & Portal theme (No Rupiah totals / Halaqah names on public page) --}}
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
                    Daftar kartu tanda pengenal resmi para relawan dan apresiasi 10 besar relawan aktif penghimpunan ZISWAF Dompet Sosial Robbani Peduli.
                </p>
            </div>

            <div class="grid grid-cols-3 gap-2.5 sm:gap-3 lg:min-w-[360px]">
                <div class="bg-white/15 backdrop-blur-xs border border-white/25 rounded-2xl p-3 text-center">
                    <div class="text-[10px] font-bold uppercase text-white/85">Kartu Resmi</div>
                    <div class="text-lg sm:text-2xl font-extrabold mt-0.5">{{ count($cards) }}</div>
                </div>
                <div class="bg-white/15 backdrop-blur-xs border border-white/25 rounded-2xl p-3 text-center">
                    <div class="text-[10px] font-bold uppercase text-white/85">Relawan Aktif</div>
                    <div class="text-lg sm:text-2xl font-extrabold mt-0.5">{{ $activeUserCount }}</div>
                </div>
                <div class="bg-white/15 backdrop-blur-xs border border-white/25 rounded-2xl p-3 text-center">
                    <div class="text-[10px] font-bold uppercase text-white/85">Peringkat</div>
                    <div class="text-base sm:text-xl font-extrabold mt-1">10 Besar</div>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Ranking 10 Besar Relawan (Strictly Top 10: Rank, Foto, Nama & ID Relawan saja) --}}
    @if($topLeaderboard->isNotEmpty())
        <section class="bg-white rounded-[22px] p-5 sm:p-7 border border-[#dce8d8] shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-5">
                <div>
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#ff8a00]">Apresiasi Kinerja</span>
                    <h2 class="text-lg sm:text-xl font-extrabold text-[#1a5d1a]">Ranking 10 Besar Relawan</h2>
                </div>
                <a href="{{ auth()->check() ? route('portal.ranking') : route('login') }}"
                   class="text-xs font-bold text-[#4caf50] hover:underline">
                    {{ auth()->check() ? 'Buka Portal Ranking &rarr;' : 'Login Relawan &rarr;' }}
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                @foreach($topLeaderboard->take(10) as $idx => $row)
                    <div class="flex items-center gap-3 p-3.5 rounded-2xl border {{ $idx < 3 ? 'border-[#ffcc80] bg-[#fffaf2]' : 'border-[#dce8d8] bg-[#f8faf7]' }}">
                        @if(!empty($row['profile_photo_url']))
                            <img src="{{ $row['profile_photo_url'] }}" alt="{{ $row['name'] }}"
                                 onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');"
                                 class="w-11 h-11 rounded-full object-cover border-2 {{ $idx < 3 ? 'border-[#ff8a00]' : 'border-[#4caf50]' }} shrink-0">
                            <div class="hidden w-11 h-11 rounded-full bg-[#f1f8e9] border-2 border-[#7ed321] text-[#1a5d1a] flex items-center justify-center font-extrabold text-sm shrink-0">
                                {{ strtoupper(substr($row['name'], 0, 1)) }}
                            </div>
                        @else
                            <div class="w-11 h-11 rounded-full bg-[#f1f8e9] border-2 border-[#7ed321] text-[#1a5d1a] flex items-center justify-center font-extrabold text-sm shrink-0">
                                {{ strtoupper(substr($row['name'], 0, 1)) }}
                            </div>
                        @endif
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5">
                                <span class="text-[10px] font-extrabold px-1.5 py-0.5 rounded {{ $idx < 3 ? 'bg-[#ff8a00] text-white' : 'bg-[#1a5d1a] text-white' }}">
                                    #{{ $row['rank'] }}
                                </span>
                                <span class="font-bold text-xs text-slate-800 truncate">{{ $row['name'] }}</span>
                            </div>
                            <div class="mt-1 inline-flex items-center px-2 py-0.5 rounded-md bg-white border border-[#c5e1a5] text-[10px] font-extrabold text-[#144d17]">
                                {{ $row['formatted_code'] }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 3. Galeri Kartu & ID Resmi Relawan (Hanya Nama dan ID Relawan) --}}
    <section class="space-y-5">
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-[#dce8d8] shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base sm:text-lg font-extrabold text-[#1a5d1a]">Galeri Kartu Pengenal Relawan</h2>
                <p class="text-xs text-slate-500">Klik kartu relawan untuk melihat kartu &amp; nomor ID resmi DSRP.</p>
            </div>
            <div class="w-full sm:w-72 relative">
                <i class="fas fa-search text-xs text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                <input id="relawan-search" type="search" oninput="filterRelawanCards()"
                       placeholder="Cari nama atau ID relawan..."
                       class="w-full rounded-xl border border-slate-200 bg-[#f8faf7] pl-9 pr-3.5 py-2 text-xs sm:text-sm focus:border-[#4caf50] focus:outline-none">
            </div>
        </div>

        <div id="relawan-cards-grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3.5 sm:gap-5">
            @foreach($cards as $c)
                @php
                    $cardImg = $c['card_image_url'] ?? $c['avatar_image_url'] ?? asset('images/dsrp-icon-512.png');
                @endphp
                <button type="button"
                        data-name="{{ strtolower($c['name'] . ' ' . ($c['volunteer_code'] ?? '') . ' ' . ($c['formatted_code'] ?? '')) }}"
                        data-card-img="{{ $cardImg }}"
                        data-card-title="{{ $c['name'] }}"
                        data-card-code="{{ $c['formatted_code'] }}"
                        class="relawan-card group text-left bg-white rounded-2xl overflow-hidden border border-[#dce8d8] shadow-xs hover:shadow-md hover:border-[#4caf50] hover:-translate-y-0.5 transition cursor-pointer flex flex-col">
                    <div class="aspect-[440/710] w-full overflow-hidden bg-white">
                        <img src="{{ $cardImg }}" alt="{{ $c['name'] }}" loading="lazy"
                             class="w-full h-full object-contain group-hover:scale-[1.01] transition duration-300">
                    </div>
                    <div class="p-3 border-t border-slate-100">
                        <div class="font-bold text-xs sm:text-[13px] text-slate-800 truncate">{{ $c['name'] }}</div>
                        <div class="mt-1 inline-flex items-center px-2 py-0.5 rounded-md bg-[#f1f8e9] border border-[#c5e1a5] text-[10px] font-extrabold text-[#144d17]">
                            {{ $c['formatted_code'] }}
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
            <p id="relawan-zoom-sub" class="inline-block px-3 py-1 rounded-full bg-[#f1f8e9] text-[#144d17] text-xs font-extrabold mt-1.5 mb-3"></p>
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
    document.querySelectorAll('#relawan-cards-grid .relawan-card').forEach(el => {
        const nameMatch = !q || (el.dataset.name || '').includes(q);
        el.classList.toggle('hidden', !nameMatch);
    });
}
function openRelawanModal(img, name, codeLabel) {
    document.getElementById('relawan-zoom-img').src = img;
    document.getElementById('relawan-zoom-name').textContent = name;
    document.getElementById('relawan-zoom-sub').textContent = codeLabel;
    document.getElementById('relawan-zoom-modal').classList.remove('hidden');
}
function closeRelawanModal() {
    document.getElementById('relawan-zoom-modal').classList.add('hidden');
}
document.addEventListener('click', function (e) {
    const card = e.target.closest('.relawan-card[data-card-img]');
    if (!card) return;
    openRelawanModal(
        card.dataset.cardImg || '',
        card.dataset.cardTitle || '',
        card.dataset.cardCode || ''
    );
});
</script>
@endpush
@endsection
