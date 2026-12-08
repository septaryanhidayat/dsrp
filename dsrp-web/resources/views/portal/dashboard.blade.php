@extends('layouts.portal')

@section('title', 'Beranda Portal Relawan - DSRP')
@section('is_portal_home', '1')

@section('content')
@php
    $gStats = $summary['global_stats'] ?? ['total_collected' => 0, 'target' => 150000000, 'percentage' => 0];
    $uStats = $summary['user_stats'] ?? ['total_collected' => 0, 'target' => 2500000, 'percentage' => 0, 'rank' => '-', 'transaction_count' => 0];
    $recentDonations = $summary['recent_donations'] ?? collect();
    $topRelawans = ($summary['top_leaderboard'] ?? collect())->take(5);
    $gPct = min(100, (float) ($gStats['percentage'] ?? 0));
    $uPct = min(100, (float) ($uStats['percentage'] ?? 0));

    $banners = ($heroBanners ?? collect())->map(fn ($b) => [
        'img' => $b->image_url,
        'title' => $b->title,
    ])->all();
    if ($banners === []) {
        $banners = [
            ['img' => asset('images/banners/banner-quran.webp'), 'title' => 'Cari Berkah Sedekah Al-Quran'],
            ['img' => asset('images/banners/banner-semeru.png'), 'title' => '#PeduliSemeru'],
            ['img' => asset('images/banners/banner-sumatera.webp'), 'title' => '#PeduliSumatera'],
            ['img' => asset('images/banners/banner-beasiswa.webp'), 'title' => 'Beasiswa Anak Negeri'],
            ['img' => asset('images/banners/banner-ifthar.webp'), 'title' => 'Ifthar Bahagia Ramadhan'],
        ];
    }

    $infos = [
        [
            'title' => 'Mari Berbagi untuk Sesama',
            'desc' => 'Bantu penuhi kebutuhan pangan pokok keluarga dhuafa di sekitar kita.',
            'full' => 'Uluran tangan Anda melalui paket Sembako Bahagia Rp 100.000 sangat berarti bagi keluarga pra-sejahtera.',
            'img' => 'images/programs/sembako-bahagia.jpg',
        ],
        [
            'title' => 'Tunaikan Fidyah bagi Sesama',
            'desc' => 'Sempurnakan kewajiban dengan memberi makan fakir miskin secara amanah.',
            'full' => 'Bayar fidyah Anda dengan mudah dan amanah sebesar Rp 45.000/hari untuk kaum dhuafa.',
            'img' => 'images/programs/fidyah.jpg',
        ],
        [
            'title' => 'Zakat Fitrah untuk Sesama',
            'desc' => 'Sucikan hati dengan menyalurkan zakat fitrah tepat sasaran.',
            'full' => 'Salurkan zakat fitrah sebesar Rp 37.500 agar para mustahik ikut berbahagia di hari raya.',
            'img' => 'images/programs/zakat-fitrah.jpg',
        ],
        [
            'title' => 'Berbagi Buka untuk Sesama',
            'desc' => 'Sedekah hidangan berbuka dan sahur bagi santri & pejuang nafkah.',
            'full' => 'Indahnya berbagi paket Ifthar & Sahur Berkah mulai Rp 35.000 per porsi.',
            'img' => 'images/programs/ifthar-sahur.jpg',
        ],
    ];
@endphp

<div class="space-y-6 pb-4">
    {{-- 1. Hero Banner Carousel (matching main site 2-up desktop / 1-up mobile + controls) --}}
    <div class="relative">
        <div class="overflow-hidden rounded-[20px] bg-white p-1.5 shadow-[0_6px_22px_rgba(26,93,26,0.08)] border border-[#e3ece0]">
            <div class="overflow-hidden rounded-[15px] relative">
                <div id="portal-slides" class="flex transition-transform duration-500 ease-out">
                    @foreach($banners as $b)
                        <div class="min-w-full md:min-w-[50%] px-0 md:px-1.5 box-border">
                            <div class="aspect-[1280/669] rounded-[14px] overflow-hidden bg-white border border-slate-100">
                                <img src="{{ $b['img'] }}" alt="{{ $b['title'] }}" class="w-full h-full object-contain">
                            </div>
                        </div>
                    @endforeach
                </div>

                <button type="button" onclick="movePortalSlide(-1)" aria-label="Slide sebelumnya"
                        class="absolute left-2.5 top-1/2 -translate-y-1/2 w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-black/30 hover:bg-black/50 text-white flex items-center justify-center transition cursor-pointer">
                    <i class="fas fa-chevron-left text-xs"></i>
                </button>
                <button type="button" onclick="movePortalSlide(1)" aria-label="Slide berikutnya"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-black/30 hover:bg-black/50 text-white flex items-center justify-center transition cursor-pointer">
                    <i class="fas fa-chevron-right text-xs"></i>
                </button>
            </div>
        </div>
        <div id="portal-dots" class="flex justify-center gap-1.5 mt-2.5">
            @foreach($banners as $idx => $b)
                <button type="button" onclick="goPortalSlide({{ $idx }})" aria-label="Slide {{ $idx + 1 }}"
                        class="h-2 rounded-full transition-all cursor-pointer {{ $idx === 0 ? 'w-5 bg-[#1a5d1a]' : 'w-2 bg-slate-300' }}"></button>
            @endforeach
        </div>
    </div>

    {{-- 2. Quick Menu Card (All portal & utility menus exposed uniformly) --}}
    <section class="bg-white rounded-[20px] p-4 sm:p-5 border border-[#dce8d8] shadow-[0_6px_22px_rgba(26,93,26,0.05)]">
        <div class="grid grid-cols-3 sm:grid-cols-4 {{ (auth()->user()->isAdmin() || auth()->user()->isPembina()) ? 'lg:grid-cols-8' : 'lg:grid-cols-7' }} gap-2.5 sm:gap-3">
            <a href="{{ route('portal.donations.create') }}"
               class="group p-2.5 rounded-2xl hover:bg-[#f8faf7] text-center transition block">
                <div class="w-12 h-12 sm:w-13 sm:h-13 mx-auto mb-1.5 rounded-2xl bg-[#f1f8e9] border-2 border-[#7ed321] flex items-center justify-center text-[#1a5d1a] text-lg group-hover:scale-105 transition">
                    <i class="fas fa-paper-plane"></i>
                </div>
                <span class="text-xs font-bold text-slate-700 group-hover:text-[#1a5d1a]">Input Donasi</span>
            </a>

            <a href="{{ route('portal.history') }}"
               class="group p-2.5 rounded-2xl hover:bg-[#f8faf7] text-center transition block">
                <div class="w-12 h-12 sm:w-13 sm:h-13 mx-auto mb-1.5 rounded-2xl bg-[#f1f8e9] border-2 border-[#7ed321] flex items-center justify-center text-[#1a5d1a] text-lg group-hover:scale-105 transition">
                    <i class="fas fa-history"></i>
                </div>
                <span class="text-xs font-bold text-slate-700 group-hover:text-[#1a5d1a]">Riwayat</span>
            </a>

            <a href="{{ route('portal.ranking') }}"
               class="group p-2.5 rounded-2xl hover:bg-[#f8faf7] text-center transition block">
                <div class="w-12 h-12 sm:w-13 sm:h-13 mx-auto mb-1.5 rounded-2xl bg-[#f1f8e9] border-2 border-[#7ed321] flex items-center justify-center text-[#1a5d1a] text-lg group-hover:scale-105 transition">
                    <i class="fas fa-trophy"></i>
                </div>
                <span class="text-xs font-bold text-slate-700 group-hover:text-[#1a5d1a]">Peringkat</span>
            </a>

            @if(auth()->user()->isAdmin() || auth()->user()->isPembina())
                <a href="{{ route('portal.pembina') }}"
                   class="group p-2.5 rounded-2xl hover:bg-[#f8faf7] text-center transition block">
                    <div class="w-12 h-12 sm:w-13 sm:h-13 mx-auto mb-1.5 rounded-2xl bg-[#fff8ed] border-2 border-[#ff9800] flex items-center justify-center text-[#e65100] text-lg group-hover:scale-105 transition">
                        <i class="fas fa-users-viewfinder"></i>
                    </div>
                    <span class="text-xs font-bold text-slate-700 group-hover:text-[#1a5d1a]">Kelompok</span>
                </a>
            @endif

            <a href="{{ route('portal.profile') }}"
               class="group p-2.5 rounded-2xl hover:bg-[#f8faf7] text-center transition block">
                <div class="w-12 h-12 sm:w-13 sm:h-13 mx-auto mb-1.5 rounded-2xl bg-[#f1f8e9] border-2 border-[#7ed321] flex items-center justify-center text-[#1a5d1a] text-lg group-hover:scale-105 transition">
                    <i class="fas fa-user-circle"></i>
                </div>
                <span class="text-xs font-bold text-slate-700 group-hover:text-[#1a5d1a]">Profil Saya</span>
            </a>

            <a href="{{ route('public.zakat') }}"
               class="group p-2.5 rounded-2xl hover:bg-[#f8faf7] text-center transition block">
                <div class="w-12 h-12 sm:w-13 sm:h-13 mx-auto mb-1.5 rounded-2xl bg-[#f1f8e9] border-2 border-[#7ed321] flex items-center justify-center text-[#1a5d1a] text-lg group-hover:scale-105 transition">
                    <i class="fas fa-calculator"></i>
                </div>
                <span class="text-xs font-bold text-slate-700 group-hover:text-[#1a5d1a]">Hitung Zakat</span>
            </a>

            <a href="{{ route('public.volunteers') }}"
               class="group p-2.5 rounded-2xl hover:bg-[#f8faf7] text-center transition block">
                <div class="w-12 h-12 sm:w-13 sm:h-13 mx-auto mb-1.5 rounded-2xl bg-[#f1f8e9] border-2 border-[#7ed321] flex items-center justify-center text-[#1a5d1a] text-lg group-hover:scale-105 transition">
                    <i class="fas fa-id-card"></i>
                </div>
                <span class="text-xs font-bold text-slate-700 group-hover:text-[#1a5d1a]">Relawan</span>
            </a>

            <button type="button" onclick="showAppInfo()"
                    class="group p-2.5 rounded-2xl hover:bg-[#f8faf7] text-center transition block w-full cursor-pointer">
                <div class="w-12 h-12 sm:w-13 sm:h-13 mx-auto mb-1.5 rounded-2xl bg-[#f1f8e9] border-2 border-[#7ed321] flex items-center justify-center text-[#1a5d1a] text-lg group-hover:scale-105 transition">
                    <i class="fas fa-info-circle"></i>
                </div>
                <span class="text-xs font-bold text-slate-700 group-hover:text-[#1a5d1a]">Info</span>
            </button>

            <a href="{{ route('portal.faq') }}"
               class="group p-2.5 rounded-2xl hover:bg-[#f8faf7] text-center transition block lg:hidden">
                <div class="w-12 h-12 sm:w-13 sm:h-13 mx-auto mb-1.5 rounded-2xl bg-[#f1f8e9] border-2 border-[#7ed321] flex items-center justify-center text-[#1a5d1a] text-lg group-hover:scale-105 transition">
                    <i class="fas fa-question-circle"></i>
                </div>
                <span class="text-xs font-bold text-slate-700 group-hover:text-[#1a5d1a]">Panduan FAQ</span>
            </a>
        </div>
    </section>

    {{-- 3. Global & Personal Progress + Top 5 Relawan / Recent Donations --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-7 space-y-5">
            {{-- Pencapaian Global Card --}}
            <div class="bg-white rounded-[20px] p-5 sm:p-6 border border-[#dce8d8] shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <div>
                        <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#4caf50]">Penghimpunan Bersama</span>
                        <h2 class="text-base sm:text-lg font-extrabold text-[#1a5d1a]">Progress Global DSRP</h2>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-[#f1f8e9] border border-[#a5d67a] text-[#1a5d1a] text-xs font-extrabold">
                        {{ $gStats['percentage'] ?? 0 }}% Tercapai
                    </span>
                </div>
                <div class="flex flex-wrap items-baseline justify-between gap-2 mb-3">
                    <div class="text-2xl sm:text-3xl font-extrabold text-[#1a5d1a]">
                        Rp {{ number_format($gStats['total_collected'] ?? 0, 0, ',', '.') }}
                    </div>
                    <div class="text-xs sm:text-sm font-semibold text-slate-500">
                        Target Rp {{ number_format($gStats['target'] ?? 0, 0, ',', '.') }}
                    </div>
                </div>
                <div class="h-3.5 bg-[#eef5ec] rounded-full overflow-hidden mb-4">
                    <div class="h-full bg-gradient-to-r from-[#1a5d1a] via-[#4caf50] to-[#7ed321] rounded-full transition-all duration-700"
                         style="width: {{ $gPct }}%"></div>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-100 text-xs">
                    <div class="text-slate-600">
                        Capaian Pribadi: <strong class="text-[#1a5d1a]">Rp {{ number_format($uStats['total_collected'] ?? 0, 0, ',', '.') }}</strong>
                        ({{ $uStats['transaction_count'] ?? 0 }} transaksi &bull; {{ $uPct }}%)
                    </div>
                    <a href="{{ route('portal.donations.create') }}"
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-gradient-to-r from-[#1a5d1a] to-[#4caf50] text-white font-bold shadow-xs hover:opacity-95 transition">
                        <i class="fas fa-plus"></i> Input Donasi
                    </a>
                </div>
            </div>

            {{-- Transaksi Terbaru Saya --}}
            <div class="bg-white rounded-[20px] p-5 sm:p-6 border border-[#dce8d8] shadow-xs">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <h2 class="text-base font-extrabold text-[#1a5d1a]">Setoran Terbaru Saya</h2>
                    <a href="{{ route('portal.history') }}" class="text-xs font-bold text-[#4caf50] hover:underline">Lihat Semua &rarr;</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($recentDonations as $rd)
                        <div class="py-2.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="font-bold text-sm text-slate-800 truncate">{{ $rd->donor_name }}</div>
                                <div class="text-[11px] text-slate-500">
                                    {{ $rd->donation_date->format('d M Y') }} &bull; {{ $rd->payment_channel_name }}
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="font-extrabold text-sm text-[#1a5d1a]">Rp {{ number_format($rd->total_amount, 0, ',', '.') }}</div>
                                <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold {{ $rd->verification_status === 'pending' ? 'bg-[#fff3e0] text-[#e65100]' : 'bg-[#f1f8e9] text-[#1a5d1a]' }}">
                                    {{ ucfirst($rd->verification_status) }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 py-5 text-center">Belum ada transaksi pribadi tercatat.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Top 5 Relawan Leaderboard Card (with real imported photos) --}}
        <div class="lg:col-span-5 bg-white rounded-[20px] p-5 sm:p-6 border border-[#dce8d8] shadow-xs flex flex-col">
            <div class="flex items-center justify-between gap-2 mb-3">
                <div>
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#ff8a00]">Peringkat Realtime</span>
                    <h2 class="text-base sm:text-lg font-extrabold text-[#1a5d1a]">Top 5 Relawan DSRP</h2>
                </div>
                <a href="{{ route('portal.ranking') }}" class="text-xs font-bold text-[#4caf50] hover:underline">Lengkap &rarr;</a>
            </div>
            <div class="divide-y divide-slate-100 flex-1">
                @forelse($topRelawans as $row)
                    <div class="py-2.5 flex items-center gap-3">
                        <div class="w-7 text-center font-extrabold text-xs {{ $row['rank'] === 1 ? 'text-[#ff8a00]' : 'text-slate-500' }}">
                            #{{ $row['rank'] }}
                        </div>
                        @if(!empty($row['profile_photo_url']))
                            <img src="{{ $row['profile_photo_url'] }}" alt="{{ $row['name'] }}"
                                 class="w-10 h-10 rounded-full object-cover border border-[#8bc34a] shrink-0">
                        @else
                            <div class="w-10 h-10 rounded-full bg-[#f1f8e9] border border-[#cde6be] text-[#1a5d1a] flex items-center justify-center font-extrabold text-xs shrink-0">
                                {{ strtoupper(substr($row['name'], 0, 1)) }}
                            </div>
                        @endif
                        <div class="min-w-0 flex-1">
                            <div class="font-bold text-sm text-slate-800 truncate">{{ $row['name'] }}</div>
                            <div class="text-[11px] text-slate-400 truncate">{{ $row['halaqah_name'] ?? 'Umum' }} &bull; {{ $row['transaction_count'] ?? 0 }}x</div>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="font-extrabold text-xs sm:text-sm text-[#1a5d1a]">Rp {{ number_format($row['total_collected'], 0, ',', '.') }}</div>
                            <div class="text-[10px] font-bold text-[#4caf50]">{{ $row['percentage'] }}%</div>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 py-8 text-center">Belum ada data leaderboard.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- 4. Informasi Terkini (styled like Program Kebaikan Bulan Ini on main website) --}}
    <section>
        <div class="flex items-center justify-between gap-2 mb-3.5">
            <h3 class="text-base sm:text-lg font-extrabold text-slate-800">Informasi Terkini</h3>
            <a href="{{ route('public.campaigns.index') }}" class="text-xs font-bold text-[#4caf50] hover:underline">Semua Program &rarr;</a>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-5">
            @foreach($infos as $info)
                <button type="button"
                        onclick="dsrpPopup('{{ addslashes($info['title']) }}', '{{ addslashes($info['full']) }}', '{{ asset($info['img']) }}')"
                        class="text-left bg-white rounded-2xl overflow-hidden border border-[#e3ece0] shadow-xs hover:shadow-md hover:-translate-y-0.5 transition cursor-pointer flex flex-col">
                    <div class="aspect-[4/5] w-full overflow-hidden bg-white border-b border-slate-100 p-1.5">
                        <img src="{{ asset($info['img']) }}" alt="{{ $info['title'] }}" class="w-full h-full object-contain">
                    </div>
                    <div class="p-3.5 flex-1 flex flex-col justify-between">
                        <div>
                            <h4 class="text-xs sm:text-sm font-extrabold text-slate-800 line-clamp-2 leading-snug mb-1">{{ $info['title'] }}</h4>
                            <p class="text-[11px] sm:text-xs text-slate-500 line-clamp-2">{{ $info['desc'] }}</p>
                        </div>
                        <span class="mt-2.5 text-[11px] font-bold text-[#4caf50]">Lihat Flyer &rarr;</span>
                    </div>
                </button>
            @endforeach
        </div>
    </section>
</div>

@push('scripts')
<script>
let portalSlideIdx = 0;
const portalTotalSlides = {{ count($banners) }};
function updatePortalSlideUI() {
    const track = document.getElementById('portal-slides');
    if (!track || portalTotalSlides === 0) return;
    const perView = window.innerWidth >= 768 ? 2 : 1;
    const maxIdx = Math.max(0, portalTotalSlides - perView);
    if (portalSlideIdx > maxIdx) portalSlideIdx = 0;
    if (portalSlideIdx < 0) portalSlideIdx = maxIdx;
    track.style.transform = `translateX(-${portalSlideIdx * (100 / perView)}%)`;
    document.querySelectorAll('#portal-dots button').forEach((dot, idx) => {
        dot.className = 'h-2 rounded-full transition-all cursor-pointer ' + (idx === portalSlideIdx ? 'w-5 bg-[#1a5d1a]' : 'w-2 bg-slate-300');
    });
}
function movePortalSlide(delta) {
    portalSlideIdx += delta;
    updatePortalSlideUI();
}
function goPortalSlide(idx) {
    portalSlideIdx = idx;
    updatePortalSlideUI();
}
setInterval(() => movePortalSlide(1), 5000);
window.addEventListener('resize', updatePortalSlideUI);
</script>
@endpush
@endsection
