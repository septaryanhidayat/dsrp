@extends('layouts.public')

@section('title', 'Home - ' . $institutionName)

@section('content')
@php
    $pct = $globalTarget > 0 ? min(100, round(($globalTotal / $globalTarget) * 100, 1)) : 0;
    $banners = [
        ['img' => 'images/banners/banner-quran.webp', 'title' => 'Cari Berkah Sedekah Al-Quran'],
        ['img' => 'images/banners/banner-ifthar.webp', 'title' => 'Ifthar Bahagia Buka Puasa Bersama'],
        ['img' => 'images/banners/banner-sumatera.webp', 'title' => '#PeduliSumatera Tanggap Bencana'],
        ['img' => 'images/banners/banner-beasiswa.webp', 'title' => 'Beasiswa Anak Negeri'],
    ];
    $categories = [
        ['icon' => 'images/icons/bencana.png', 'label' => 'Bencana Alam', 'slug' => 'peduli-bencana-kemanusiaan'],
        ['icon' => 'images/icons/panti-asuhan.png', 'label' => 'Panti Asuhan', 'slug' => 'kemuliaan-anak-yatim-dhuafa'],
        ['icon' => 'images/icons/difabel.png', 'label' => 'Difabel', 'slug' => null],
        ['icon' => 'images/icons/kemanusiaan.png', 'label' => 'Kemanusiaan', 'slug' => 'sembako-bahagia'],
        ['icon' => 'images/icons/balita.png', 'label' => 'Anak Yatim', 'slug' => 'kemuliaan-anak-yatim-dhuafa'],
        ['icon' => 'images/icons/pendidikan.png', 'label' => 'Pendidikan', 'slug' => 'beasiswa-penghafal-quran'],
        ['icon' => 'images/icons/sosial.png', 'label' => 'Sosial', 'slug' => 'ifthar-sahur-berkah'],
        ['icon' => 'images/icons/masjid.png', 'label' => 'Masjid', 'slug' => 'infaq-pembangunan-masjid'],
    ];
@endphp

{{-- 1. Hero Banner Carousel (matching 10. Tampilan PWA Desktop & DSRP-Home.jpg) --}}
<section class="max-w-6xl mx-auto px-4 sm:px-6 pt-5 sm:pt-7 pb-4">
    <div class="relative rounded-2xl overflow-hidden bg-white shadow-md border border-slate-100">
        <div id="public-hero-track" class="flex transition-transform duration-500 ease-in-out">
            @foreach($banners as $b)
                <div class="min-w-full md:min-w-[50%] p-1.5 sm:p-2 box-border">
                    <a href="{{ route('public.campaigns.index') }}" class="block overflow-hidden rounded-xl aspect-[16/9] bg-emerald-50">
                        <img src="{{ asset($b['img']) }}" alt="{{ $b['title'] }}" class="w-full h-full object-cover hover:scale-[1.02] transition duration-300">
                    </a>
                </div>
            @endforeach
        </div>

        <button type="button" onclick="movePublicHero(-1)" aria-label="Slide sebelumnya"
                class="hidden sm:flex absolute left-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-white/85 hover:bg-white text-[#1a5d1a] shadow items-center justify-center cursor-pointer">
            <i class="fas fa-chevron-left text-xs"></i>
        </button>
        <button type="button" onclick="movePublicHero(1)" aria-label="Slide berikutnya"
                class="hidden sm:flex absolute right-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-white/85 hover:bg-white text-[#1a5d1a] shadow items-center justify-center cursor-pointer">
            <i class="fas fa-chevron-right text-xs"></i>
        </button>
    </div>

    <div class="flex items-center justify-center gap-2 mt-3" id="public-hero-dots">
        @for($i = 0; $i < count($banners); $i++)
            <button type="button" onclick="setPublicHero({{ $i }})" aria-label="Slide {{ $i + 1 }}"
                    class="hero-dot w-2 h-2 rounded-full {{ $i === 0 ? 'bg-[#1a5d1a] w-5' : 'bg-slate-300' }} transition-all cursor-pointer"></button>
        @endfor
    </div>
</section>

{{-- 2. 8 Official DSRP Program Categories (matching old WordPress site icons) --}}
<section class="max-w-6xl mx-auto px-4 sm:px-6 py-4">
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 sm:p-6">
        <div class="grid grid-cols-4 md:grid-cols-8 gap-3 sm:gap-4 text-center">
            @foreach($categories as $cat)
                <a href="{{ $cat['slug'] ? url('/program/' . $cat['slug']) : route('public.campaigns.index') }}"
                   class="group flex flex-col items-center gap-2 p-2 rounded-xl hover:bg-[#f1f8e9] transition">
                    <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl border-2 border-[#8bc34a] bg-[#f8fbf4] p-2 flex items-center justify-center shadow-xs group-hover:scale-105 transition">
                        <img src="{{ asset($cat['icon']) }}" alt="{{ $cat['label'] }}" class="w-full h-full object-contain">
                    </div>
                    <span class="text-[11px] sm:text-xs font-bold text-slate-700 leading-tight">{{ $cat['label'] }}</span>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- 3. Pencapaian Global & Quick Action Banner --}}
<section class="max-w-6xl mx-auto px-4 sm:px-6 py-4">
    <div class="dsrp-grad rounded-2xl p-6 sm:p-8 text-white shadow-lg grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
        <div class="lg:col-span-7 space-y-3">
            <span class="inline-block px-3 py-1 rounded-full bg-white/20 text-white text-xs font-bold">
                {{ $institutionName }} &bull; Transparan &amp; Amanah
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold leading-tight">
                Salurkan Zakat, Infaq, Shodaqoh &amp; Wakaf Terbaik Anda
            </h1>
            <p class="text-white/90 text-sm leading-relaxed">
                Terhubung langsung dengan jaringan relawan dan pembina halaqah di lapangan untuk penyaluran tepat sasaran dengan e-Invoice resmi seketika.
            </p>
            <div class="flex flex-wrap gap-2.5 pt-1">
                <a href="{{ route('public.campaigns.index') }}" class="px-5 py-2.5 rounded-xl dsrp-grad-orange text-white font-bold text-xs sm:text-sm shadow">
                    <i class="fas fa-hand-holding-heart mr-1.5"></i> Donasi Sekarang
                </a>
                <a href="{{ route('public.zakat') }}" class="px-5 py-2.5 rounded-xl bg-white text-[#1a5d1a] hover:bg-[#f1f8e9] font-bold text-xs sm:text-sm">
                    <i class="fas fa-calculator mr-1.5"></i> Hitung Zakat
                </a>
                <a href="{{ route('login') }}" class="px-4 py-2.5 rounded-xl bg-white/20 hover:bg-white/30 text-white font-bold text-xs sm:text-sm">
                    <i class="fas fa-users mr-1.5"></i> Portal Relawan
                </a>
            </div>
        </div>

        <div class="lg:col-span-5 bg-white text-slate-800 rounded-2xl p-5 shadow-md">
            <div class="flex items-center justify-between text-xs font-bold text-[#33691e] uppercase mb-1">
                <span>Pencapaian Penghimpunan Global</span>
                <span class="px-2 py-0.5 rounded-full bg-[#f1f8e9] text-[#689f38]">{{ $pct }}%</span>
            </div>
            <div class="text-2xl sm:text-3xl font-extrabold text-[#1a5d1a]">
                Rp {{ number_format($globalTotal, 0, ',', '.') }}
            </div>
            <p class="text-xs text-slate-500 mt-0.5 mb-3">
                Target Lembaga: Rp {{ number_format($globalTarget, 0, ',', '.') }}
            </p>
            <div class="w-full h-3.5 bg-slate-100 rounded-full overflow-hidden">
                <div class="h-full dsrp-grad rounded-full transition-all duration-700" style="width: {{ $pct }}%"></div>
            </div>
        </div>
    </div>
</section>

{{-- 4. Program Kebaikan Ramadhan / Pilihan (4-col desktop, 2-col tablet/mobile) --}}
<section class="max-w-6xl mx-auto px-4 sm:px-6 py-6">
    <div class="flex items-center justify-between mb-5">
        <div>
            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900">Program Kebaikan Pilihan</h2>
            <p class="text-xs sm:text-sm text-slate-500">Salurkan kepedulian Anda melalui program unggulan DSRP.</p>
        </div>
        <a href="{{ route('public.campaigns.index') }}" class="text-xs sm:text-sm font-bold text-[#689f38] hover:underline shrink-0">
            Lihat Semua &rarr;
        </a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        @foreach($campaigns->take(4) as $c)
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden flex flex-col justify-between hover:shadow-md transition">
                <div>
                    <a href="{{ route('public.campaigns.show', $c) }}" class="block aspect-[4/3] bg-[#f1f8e9] overflow-hidden">
                        @if($c->cover_image_url)
                            <img src="{{ $c->cover_image_url }}" alt="{{ $c->title }}" class="w-full h-full object-cover hover:scale-105 transition duration-300">
                        @else
                            <div class="w-full h-full flex items-center justify-center p-4 text-center font-bold text-[#33691e] text-sm">{{ $c->title }}</div>
                        @endif
                    </a>
                    <div class="p-4">
                        <h3 class="font-bold text-slate-900 text-sm sm:text-base mb-1.5 line-clamp-2">{{ $c->title }}</h3>
                        <p class="text-xs text-slate-500 line-clamp-2 mb-3">{{ $c->summary }}</p>
                        <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden mb-2">
                            <div class="h-full dsrp-grad rounded-full" style="width: {{ $c->progressPercentage() }}%"></div>
                        </div>
                        <div class="flex justify-between items-center text-[11px]">
                            <span class="font-bold text-[#33691e]">Rp {{ number_format($c->collected_amount, 0, ',', '.') }}</span>
                            <span class="text-slate-400">{{ $c->progressPercentage() }}%</span>
                        </div>
                    </div>
                </div>
                <div class="px-4 pb-4">
                    <a href="{{ route('public.campaigns.show', $c) }}" class="block text-center w-full py-2.5 rounded-xl dsrp-grad text-white text-xs font-bold shadow-xs hover:opacity-95 transition">
                        Tunaikan Sekarang
                    </a>
                </div>
            </div>
        @endforeach
    </div>
</section>

{{-- 5. Katalog Infografis Program ZISWAF & Artikel --}}
<section class="max-w-6xl mx-auto px-4 sm:px-6 py-4 pb-8">
    <div class="flex items-center justify-between mb-5">
        <div>
            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900">Kabar Penyaluran &amp; Edukasi</h2>
            <p class="text-xs sm:text-sm text-slate-500">Laporan kegiatan lapangan dan artikel seputar ZISWAF.</p>
        </div>
        <a href="{{ route('public.articles.index') }}" class="text-xs sm:text-sm font-bold text-[#689f38] hover:underline shrink-0">
            Semua Artikel &rarr;
        </a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        @foreach($articles as $article)
            <a href="{{ route('public.articles.show', $article) }}"
               class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden hover:border-[#8bc34a] transition flex flex-col">
                @if($article->cover_image_url)
                    <div class="h-44 bg-[#f1f8e9] overflow-hidden">
                        <img src="{{ $article->cover_image_url }}" alt="{{ $article->title }}" class="w-full h-full object-cover">
                    </div>
                @endif
                <div class="p-5 flex-1 flex flex-col justify-between">
                    <div>
                        <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#f1f8e9] text-[#33691e] text-[11px] font-bold mb-2">
                            {{ $article->category }}
                        </span>
                        <h3 class="font-bold text-slate-900 text-base mb-2 leading-snug">{{ $article->title }}</h3>
                        <p class="text-xs text-slate-600 line-clamp-3">{{ $article->excerpt }}</p>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-3 pt-3 border-t border-slate-100">
                        {{ optional($article->published_at)->format('d M Y') }}
                    </p>
                </div>
            </a>
        @endforeach
    </div>
</section>

@push('scripts')
<script>
let publicHeroIdx = 0;
const totalHeroSlides = {{ count($banners) }};
function updatePublicHero() {
    const track = document.getElementById('public-hero-track');
    if (!track) return;
    const perView = window.innerWidth >= 768 ? 2 : 1;
    const maxIdx = Math.max(0, totalHeroSlides - perView);
    if (publicHeroIdx > maxIdx) publicHeroIdx = 0;
    if (publicHeroIdx < 0) publicHeroIdx = maxIdx;
    track.style.transform = `translateX(-${publicHeroIdx * (100 / perView)}%)`;
    document.querySelectorAll('#public-hero-dots .hero-dot').forEach((dot, i) => {
        dot.classList.toggle('bg-[#1a5d1a]', i === publicHeroIdx);
        dot.classList.toggle('w-5', i === publicHeroIdx);
        dot.classList.toggle('bg-slate-300', i !== publicHeroIdx);
    });
}
function movePublicHero(step) { publicHeroIdx += step; updatePublicHero(); }
function setPublicHero(idx) { publicHeroIdx = idx; updatePublicHero(); }
setInterval(() => { publicHeroIdx++; updatePublicHero(); }, 4500);
window.addEventListener('resize', updatePublicHero);
</script>
@endpush
@endsection
