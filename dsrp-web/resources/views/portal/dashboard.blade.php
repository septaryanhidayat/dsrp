@extends('layouts.portal')

@section('title', 'Beranda Portal Relawan - DSRP')
@section('is_portal_home', '1')

@section('content')
@php
    $gStats = $summary['global_stats'];
    $gTargetJt = $gStats['target'] > 0 ? number_format($gStats['target'] / 1000000, 0) : '0';
    $gPct = min(100, (float) ($gStats['percentage'] ?? 0));
    $banners = [
        ['img' => 'images/banners/banner-quran.webp', 'title' => 'Cari Berkah Sedekah Al-Quran'],
        ['img' => 'images/banners/banner-semeru.png', 'title' => '#PeduliSemeru'],
        ['img' => 'images/banners/banner-sumatera.webp', 'title' => '#PeduliSumatera'],
        ['img' => 'images/banners/banner-beasiswa.webp', 'title' => 'Beasiswa Anak Negeri'],
        ['img' => 'images/banners/banner-ifthar.webp', 'title' => 'Ifthar Bahagia Ramadhan'],
    ];
    $infos = [
        [
            'title' => 'Mari Berbagi untuk Sesama',
            'desc' => 'Bantu penuhi kebutuhan pangan pokok mereka...',
            'full' => 'Uluran tangan Anda melalui paket Sembako Bahagia Rp 100.000 sangat berarti bagi keluarga pra-sejahtera.',
            'img' => 'images/programs/sembako-bahagia.jpg',
        ],
        [
            'title' => 'Tunaikan Fidyah bagi Sesama',
            'desc' => 'Sempurnakan kewajiban dengan memberi makan fakir...',
            'full' => 'Bayar fidyah Anda dengan mudah dan amanah sebesar Rp 45.000/hari untuk kaum dhuafa.',
            'img' => 'images/programs/fidyah.jpg',
        ],
        [
            'title' => 'Zakat Fitrah untuk Sesama',
            'desc' => 'Sucikan hati dengan berbagi di hari yang fitri...',
            'full' => 'Salurkan zakat fitrah sebesar Rp 37.500 agar para mustahik ikut berbahagia di hari raya.',
            'img' => 'images/programs/zakat-fitrah.jpg',
        ],
        [
            'title' => 'Berbagi Buka untuk Sesama',
            'desc' => 'Sedekah hidangan berbuka bagi pejuang nafkah...',
            'full' => 'Indahnya berbagi paket Ifthar & Sahur Berkah mulai Rp 35.000 per porsi.',
            'img' => 'images/programs/ifthar-sahur.jpg',
        ],
    ];
@endphp

<div class="pb-8">
    {{-- 1. Overlapping Carousel Slider (2 slides on desktop, 1 slide on mobile matching 2. Home User.png) --}}
    <div class="-mt-5 mx-4 sm:mx-7 mb-6 rounded-[20px] overflow-hidden h-[180px] sm:h-[250px] lg:h-[300px] shadow-[0_5px_18px_rgba(0,0,0,0.09)] relative z-20 bg-white border-4 border-white">
        <div id="portal-slides" class="flex h-full transition-transform duration-500 ease-in-out">
            @foreach($banners as $b)
                <div class="min-w-full md:min-w-[50%] h-full px-1 box-border">
                    <img src="{{ asset($b['img']) }}" alt="{{ $b['title'] }}" class="w-full h-full object-cover rounded-[14px]">
                </div>
            @endforeach
        </div>
    </div>

    {{-- 2. 6-Menu Grid (6 cols on desktop, 3x2 grid on mobile matching 2. Home User.png & Mobile) --}}
    <div class="grid grid-cols-3 lg:grid-cols-6 gap-3 sm:gap-5 px-4 sm:px-7 mb-6">
        <a href="{{ route('portal.donations.create') }}"
           class="bg-white p-3.5 sm:p-5 rounded-[18px] text-center shadow-[0_4px_12px_rgba(0,0,0,0.04)] border border-[#f0f4f0] hover:-translate-y-1 transition block">
            <div class="w-11 h-11 sm:w-[60px] sm:h-[60px] bg-[#f1f8e9] border border-[#cde8ba] rounded-[14px] sm:rounded-[18px] flex items-center justify-center mx-auto mb-2 sm:mb-3 text-[#4caf50] text-lg sm:text-2xl">
                <i class="fas fa-paper-plane"></i>
            </div>
            <span class="text-slate-700 text-xs sm:text-sm font-bold block">Input Data</span>
        </a>

        <a href="{{ route('portal.history') }}"
           class="bg-white p-3.5 sm:p-5 rounded-[18px] text-center shadow-[0_4px_12px_rgba(0,0,0,0.04)] border border-[#f0f4f0] hover:-translate-y-1 transition block">
            <div class="w-11 h-11 sm:w-[60px] sm:h-[60px] bg-[#f1f8e9] border border-[#cde8ba] rounded-[14px] sm:rounded-[18px] flex items-center justify-center mx-auto mb-2 sm:mb-3 text-[#4caf50] text-lg sm:text-2xl">
                <i class="fas fa-history"></i>
            </div>
            <span class="text-slate-700 text-xs sm:text-sm font-bold block">Riwayat</span>
        </a>

        <a href="{{ route('portal.ranking') }}"
           class="bg-white p-3.5 sm:p-5 rounded-[18px] text-center shadow-[0_4px_12px_rgba(0,0,0,0.04)] border border-[#f0f4f0] hover:-translate-y-1 transition block">
            <div class="w-11 h-11 sm:w-[60px] sm:h-[60px] bg-[#f1f8e9] border border-[#cde8ba] rounded-[14px] sm:rounded-[18px] flex items-center justify-center mx-auto mb-2 sm:mb-3 text-[#4caf50] text-lg sm:text-2xl">
                <i class="fas fa-chart-line"></i>
            </div>
            <span class="text-slate-700 text-xs sm:text-sm font-bold block">Ranking</span>
        </a>

        <a href="{{ route('portal.profile') }}"
           class="bg-white p-3.5 sm:p-5 rounded-[18px] text-center shadow-[0_4px_12px_rgba(0,0,0,0.04)] border border-[#f0f4f0] hover:-translate-y-1 transition block">
            <div class="w-11 h-11 sm:w-[60px] sm:h-[60px] bg-[#f1f8e9] border border-[#cde8ba] rounded-[14px] sm:rounded-[18px] flex items-center justify-center mx-auto mb-2 sm:mb-3 text-[#4caf50] text-lg sm:text-2xl">
                <i class="fas fa-user-circle"></i>
            </div>
            <span class="text-slate-700 text-xs sm:text-sm font-bold block">Profil</span>
        </a>

        <button type="button" onclick="showAppInfo()"
                class="bg-white p-3.5 sm:p-5 rounded-[18px] text-center shadow-[0_4px_12px_rgba(0,0,0,0.04)] border border-[#f0f4f0] hover:-translate-y-1 transition block w-full cursor-pointer">
            <div class="w-11 h-11 sm:w-[60px] sm:h-[60px] bg-[#f1f8e9] border border-[#cde8ba] rounded-[14px] sm:rounded-[18px] flex items-center justify-center mx-auto mb-2 sm:mb-3 text-[#4caf50] text-lg sm:text-2xl">
                <i class="fas fa-info-circle"></i>
            </div>
            <span class="text-slate-700 text-xs sm:text-sm font-bold block">Info</span>
        </button>

        <a href="{{ route('portal.faq') }}"
           class="bg-white p-3.5 sm:p-5 rounded-[18px] text-center shadow-[0_4px_12px_rgba(0,0,0,0.04)] border border-[#f0f4f0] hover:-translate-y-1 transition block">
            <div class="w-11 h-11 sm:w-[60px] sm:h-[60px] bg-[#f1f8e9] border border-[#cde8ba] rounded-[14px] sm:rounded-[18px] flex items-center justify-center mx-auto mb-2 sm:mb-3 text-[#4caf50] text-lg sm:text-2xl">
                <i class="fas fa-question-circle"></i>
            </div>
            <span class="text-slate-700 text-xs sm:text-sm font-bold block">FAQ</span>
        </a>
    </div>

    {{-- 3. Global Progress White Card (matching 2. Home User.png) --}}
    <div class="mx-4 sm:mx-7 mb-6 bg-white p-5 sm:p-7 rounded-[20px] shadow-[0_10px_25px_rgba(0,0,0,0.05)] border border-[#f0f4f0]">
        <div class="text-2xl sm:text-4xl font-extrabold text-[#33691e] mb-3.5 flex flex-wrap items-baseline gap-2">
            <span>Rp {{ number_format($gStats['total_collected'] ?? 0, 0, ',', '.') }}</span>
            <small class="text-sm sm:text-base font-bold text-slate-400">/ {{ $gTargetJt }} Jt</small>
        </div>
        <div class="h-4 bg-[#eef5ec] rounded-full overflow-hidden mb-3 shadow-inner">
            <div class="h-full bg-gradient-to-r from-[#1a5d1a] to-[#4caf50] rounded-full transition-all duration-700" style="width: {{ $gPct }}%"></div>
        </div>
        <div class="flex justify-between text-xs sm:text-sm font-extrabold text-slate-400 uppercase tracking-wider">
            <span>Pencapaian Global</span>
            <span class="text-[#1a5d1a]">{{ $gStats['percentage'] ?? 0 }}%</span>
        </div>
    </div>

    {{-- 4. Informasi Terkini (2 cols desktop, 1 col mobile matching 2. Home User.png & Mobile) --}}
    <div class="px-4 sm:px-7">
        <h3 class="text-lg font-extrabold text-slate-800 mb-4">Informasi Terkini</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
            @foreach($infos as $info)
                <div onclick="dsrpPopup('{{ addslashes($info['title']) }}', '{{ addslashes($info['full']) }}', '{{ asset($info['img']) }}')"
                     class="bg-white rounded-[18px] p-3.5 sm:p-4 flex gap-4 items-center shadow-[0_4px_15px_rgba(0,0,0,0.04)] border border-slate-100 hover:border-[#8bc34a] transition cursor-pointer">
                    <img src="{{ asset($info['img']) }}" alt="{{ $info['title'] }}" class="w-20 h-20 sm:w-24 sm:h-24 rounded-xl object-cover shrink-0 bg-[#f1f8e9]">
                    <div class="min-w-0 flex-1">
                        <strong class="text-sm sm:text-base font-extrabold text-slate-800 block mb-1 truncate">{{ $info['title'] }}</strong>
                        <p class="text-xs sm:text-sm text-slate-500 line-clamp-2 m-0">{{ $info['desc'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

@push('scripts')
<script>
let portalSlideIdx = 0;
function rotatePortalSlides() {
    const track = document.getElementById('portal-slides');
    const items = track ? track.children.length : 0;
    if (!track || items === 0) return;
    const perView = window.innerWidth >= 768 ? 2 : 1;
    portalSlideIdx++;
    if (portalSlideIdx > items - perView) portalSlideIdx = 0;
    track.style.transform = `translateX(-${portalSlideIdx * (100 / perView)}%)`;
}
setInterval(rotatePortalSlides, 4000);
window.addEventListener('resize', () => {
    portalSlideIdx = 0;
    const track = document.getElementById('portal-slides');
    if (track) track.style.transform = 'translateX(0)';
});
</script>
@endpush
@endsection
