@extends('layouts.public')

@section('title', 'Home - ' . $institutionName)

@section('content')
@php
    $pct = $globalTarget > 0 ? min(100, round(($globalTotal / $globalTarget) * 100, 1)) : 0;
    $resolvedBanners = ($banners ?? collect())->map(fn ($b) => [
        'img' => $b->image_url,
        'title' => $b->title,
        'url' => $b->resolvedLinkUrl(),
    ])->all();
    if ($resolvedBanners === []) {
        $resolvedBanners = [
            ['img' => asset('images/banners/banner-quran.webp'), 'title' => 'Cari Berkah Sedekah Al-Quran', 'url' => url('/program/sedekah-al-quran-pelosok')],
            ['img' => asset('images/banners/banner-semeru.png'), 'title' => '#PeduliSemeru Tanggap Bencana', 'url' => url('/program/peduli-bencana-kemanusiaan')],
            ['img' => asset('images/banners/banner-ifthar.webp'), 'title' => 'Ifthar Bahagia Buka Puasa Bersama', 'url' => url('/program/ifthar-sahur-berkah')],
            ['img' => asset('images/banners/banner-sumatera.webp'), 'title' => '#PeduliSumatera Banjir & Longsor', 'url' => url('/program/peduli-bencana-kemanusiaan')],
            ['img' => asset('images/banners/banner-beasiswa.webp'), 'title' => 'Beasiswa Anak Negeri', 'url' => url('/program/beasiswa-penghafal-quran')],
        ];
    }
    $categories = [
        ['icon' => 'images/icons/bencana.png', 'label' => 'Bencana Alam', 'url' => route('public.campaigns.index', ['category' => 'kemanusiaan'])],
        ['icon' => 'images/icons/panti-asuhan.png', 'label' => 'Panti Asuhan', 'url' => route('public.campaigns.index', ['search' => 'Yatim'])],
        ['icon' => 'images/icons/difabel.png', 'label' => 'Difabel', 'url' => route('public.campaigns.index', ['category' => 'sosial'])],
        ['icon' => 'images/icons/kemanusiaan.png', 'label' => 'Kemanusiaan', 'url' => route('public.campaigns.index', ['category' => 'kemanusiaan'])],
        ['icon' => 'images/icons/balita.png', 'label' => 'Anak Sakit', 'url' => route('public.campaigns.index', ['category' => 'sosial'])],
        ['icon' => 'images/icons/pendidikan.png', 'label' => 'Pendidikan', 'url' => route('public.campaigns.index', ['category' => 'pendidikan'])],
        ['icon' => 'images/icons/sosial.png', 'label' => 'Sosial', 'url' => route('public.campaigns.index', ['category' => 'sosial'])],
        ['icon' => 'images/icons/masjid.png', 'label' => 'Masjid', 'url' => route('public.campaigns.index', ['category' => 'infaq'])],
    ];
@endphp

{{-- 1. Hero Slider (2 side-by-side cards on desktop, 1 white-framed card on mobile) --}}
<section class="max-w-6xl mx-auto px-4 sm:px-6 pt-4 sm:pt-6 pb-2">
    <div class="bg-white md:bg-transparent rounded-2xl md:rounded-none p-2 md:p-0 shadow-[0_2px_16px_rgba(0,0,0,0.05)] md:shadow-none">
        <div class="relative overflow-hidden rounded-xl md:rounded-none">
            <div id="public-hero-track" class="flex transition-transform duration-500 ease-in-out">
                @foreach($resolvedBanners as $b)
                    <div class="min-w-full md:min-w-[50%] md:px-2 box-border">
                        <a href="{{ $b['url'] }}" class="block overflow-hidden rounded-xl aspect-[1280/669] bg-white border border-[#e3ece0] shadow-xs">
                            <img src="{{ $b['img'] }}" alt="{{ $b['title'] }}" class="w-full h-full object-contain hover:scale-[1.01] transition duration-300">
                        </a>
                    </div>
                @endforeach
            </div>

            <button type="button" onclick="movePublicHero(-1)" aria-label="Slide sebelumnya"
                    class="flex absolute left-2 md:left-4 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full text-white/90 hover:text-white bg-black/15 hover:bg-black/30 items-center justify-center cursor-pointer transition">
                <i class="fas fa-chevron-left text-sm"></i>
            </button>
            <button type="button" onclick="movePublicHero(1)" aria-label="Slide berikutnya"
                    class="flex absolute right-2 md:right-4 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full text-white/90 hover:text-white bg-black/15 hover:bg-black/30 items-center justify-center cursor-pointer transition">
                <i class="fas fa-chevron-right text-sm"></i>
            </button>
        </div>

        <div class="flex items-center justify-center gap-2 pt-3 pb-1" id="public-hero-dots">
            @for($i = 0; $i < count($resolvedBanners); $i++)
                <button type="button" onclick="setPublicHero({{ $i }})" aria-label="Slide {{ $i + 1 }}"
                        class="hero-dot w-1.5 h-1.5 rounded-full {{ $i === 0 ? 'bg-slate-800' : 'bg-slate-300' }} transition-all cursor-pointer"></button>
            @endfor
        </div>
    </div>
</section>

{{-- 2. White 8-Icon Category Card Strip (8 cols desktop, 4x2 mobile) --}}
<section class="max-w-6xl mx-auto px-4 sm:px-6 py-3 sm:py-4">
    <div class="bg-white rounded-2xl shadow-[0_3px_18px_rgba(0,0,0,0.04)] border border-slate-100/80 px-3 sm:px-6 py-4 sm:py-5">
        <div class="grid grid-cols-4 md:grid-cols-8 gap-3 sm:gap-2 text-center">
            @foreach($categories as $cat)
                <a href="{{ $cat['url'] }}" class="group flex flex-col items-center gap-2 p-1.5 rounded-xl hover:bg-[#f1f8e9] transition">
                    <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-[14px] border-[1.75px] border-[#66c21a] bg-white p-1 flex items-center justify-center shrink-0 group-hover:scale-105 transition">
                        <img src="{{ asset($cat['icon']) }}" alt="{{ $cat['label'] }}" class="w-full h-full object-contain">
                    </div>
                    <span class="text-[11px] sm:text-xs font-semibold text-slate-700 leading-tight">{{ $cat['label'] }}</span>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- 3. Program Kebaikan Bulan Ini (2-col mobile, 4-col desktop matching reference) --}}
<section class="max-w-6xl mx-auto px-4 sm:px-6 py-4 sm:py-6">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg sm:text-xl font-extrabold text-slate-800">Program Kebaikan Bulan Ini</h2>
        <a href="{{ route('public.campaigns.index') }}" class="text-xs sm:text-sm font-bold text-[#1a5d1a] hover:text-[#4caf50]">
            Lihat Semua &rarr;
        </a>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-5">
        @foreach($campaigns as $c)
            <a href="{{ route('public.campaigns.show', $c) }}"
               class="bg-white rounded-[16px] border border-[#dce8d8] shadow-[0_3px_14px_rgba(26,93,26,0.05)] overflow-hidden flex flex-col justify-between hover:shadow-md hover:border-[#4caf50] transition">
                <div>
                    <div class="aspect-[4/5] bg-white overflow-hidden border-b border-slate-100 p-1">
                        @if($c->cover_image_url)
                            <img src="{{ $c->cover_image_url }}" alt="{{ $c->title }}" loading="lazy" class="w-full h-full object-contain">
                        @else
                            <div class="w-full h-full flex items-center justify-center p-3 text-center text-xs font-bold text-[#1a5d1a] bg-[#f1f8e9]">{{ $c->title }}</div>
                        @endif
                    </div>
                    <div class="p-2.5 sm:p-4">
                        <h3 class="font-bold text-slate-800 text-xs sm:text-sm leading-snug mb-2 line-clamp-2 min-h-[2.25rem]">{{ $c->title }}</h3>
                        <div class="w-full h-1.5 sm:h-2 bg-slate-100 rounded-full overflow-hidden mb-1.5">
                            <div class="h-full bg-gradient-to-r from-[#1a5d1a] to-[#4caf50] rounded-full" style="width: {{ $c->progressPercentage() }}%"></div>
                        </div>
                        <div class="flex justify-between items-center text-[10px] sm:text-xs gap-1">
                            <span class="font-bold text-[#1a5d1a] truncate">Rp {{ number_format($c->collected_amount, 0, ',', '.') }}</span>
                            <span class="text-[#ff8a00] font-bold shrink-0">{{ $c->progressPercentage() }}%</span>
                        </div>
                    </div>
                </div>
                <div class="px-2.5 sm:px-4 pb-2.5 sm:pb-4">
                    <span class="block text-center w-full py-1.5 sm:py-2 rounded-xl bg-gradient-to-r from-[#1a5d1a] to-[#4caf50] text-white text-[11px] sm:text-xs font-bold">
                        Donasi Sekarang
                    </span>
                </div>
            </a>
        @endforeach
    </div>
</section>

{{-- 4. Pencapaian Global & Zakat Strip (using clean white card + DSRP logo palette) --}}
<section class="max-w-6xl mx-auto px-4 sm:px-6 py-3">
    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-xs p-5 sm:p-6 grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
        <div class="lg:col-span-7 space-y-2">
            <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#f1f8e9] text-[#1a5d1a] text-[11px] font-bold">
                {{ $institutionName }}
            </span>
            <h2 class="text-lg sm:text-xl font-extrabold text-slate-900">
                Pencapaian Penghimpunan ZISWAF Terverifikasi
            </h2>
            <p class="text-xs sm:text-sm text-slate-500">
                Terkumpul <strong class="text-[#1a5d1a]">Rp {{ number_format($globalTotal, 0, ',', '.') }}</strong> dari target Rp {{ number_format($globalTarget, 0, ',', '.') }} ({{ $pct }}%).
            </p>
            <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden pt-0">
                <div class="h-full bg-gradient-to-r from-[#1a5d1a] to-[#4caf50] rounded-full" style="width: {{ $pct }}%"></div>
            </div>
        </div>
        <div class="lg:col-span-5 flex flex-wrap sm:justify-end gap-2.5">
            <a href="{{ route('public.zakat') }}" class="px-4 py-2.5 rounded-xl bg-[#ff8a00] hover:bg-[#e67c00] text-white text-xs sm:text-sm font-bold shadow-xs">
                <i class="fas fa-calculator mr-1.5"></i> Hitung Zakat
            </a>
            <a href="{{ route('public.volunteers') }}" class="px-4 py-2.5 rounded-xl bg-[#f1f8e9] hover:bg-[#e3f2da] text-[#1a5d1a] border border-[#cde6be] text-xs sm:text-sm font-bold shadow-xs">
                <i class="fas fa-id-badge mr-1.5"></i> Galeri Relawan
            </a>
            <a href="{{ auth()->check() ? route('portal.dashboard') : route('login') }}" class="px-4 py-2.5 rounded-xl bg-[#1a5d1a] hover:bg-[#134713] text-white text-xs sm:text-sm font-bold shadow-xs">
                <i class="fas fa-users mr-1.5"></i> Portal Relawan
            </a>
        </div>
    </div>
</section>

{{-- 4.5 Relawan Kebaikan DSRP Showcase (photos & ID cards from old public site) --}}
@if(!empty($volunteersPreview))
<section class="max-w-6xl mx-auto px-4 sm:px-6 py-4">
    <div class="bg-white rounded-2xl border border-[#dce8d8] p-5 sm:p-6 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <div>
                <h2 class="text-base sm:text-lg font-extrabold text-[#1a5d1a]">Relawan Dompet Sosial Robbani Peduli</h2>
                <p class="text-xs text-slate-500">Para pejuang kebaikan yang menghimpun dan menyalurkan amanah donatur secara resmi ({{ $volunteerTotalCount ?? count($volunteersPreview) }} Relawan).</p>
            </div>
            <a href="{{ route('public.volunteers') }}" class="text-xs sm:text-sm font-bold text-[#4caf50] hover:text-[#1a5d1a]">
                Lihat Semua Relawan &rarr;
            </a>
        </div>

        <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-3 sm:gap-4">
            @foreach($volunteersPreview as $vp)
                <a href="{{ route('public.volunteers') }}" class="group text-center block">
                    <div class="aspect-[440/710] rounded-xl overflow-hidden border border-[#dce8d8] bg-white shadow-xs group-hover:border-[#4caf50] group-hover:-translate-y-0.5 transition">
                        <img src="{{ $vp['card_image_url'] }}" alt="{{ $vp['name'] }}" loading="lazy" class="w-full h-full object-contain">
                    </div>
                    <div class="mt-1.5 text-[11px] font-bold text-slate-700 truncate group-hover:text-[#1a5d1a]">{{ $vp['name'] }}</div>
                    <div class="text-[10px] font-bold text-[#4caf50] truncate">{{ $vp['formatted_code'] }}</div>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- 5. Kabar Penyaluran & Artikel --}}
<section class="max-w-6xl mx-auto px-4 sm:px-6 py-5 pb-8">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg sm:text-xl font-extrabold text-slate-800">Kabar Penyaluran &amp; Edukasi</h2>
        <a href="{{ route('public.articles.index') }}" class="text-xs sm:text-sm font-bold text-[#1a5d1a] hover:text-[#4caf50]">
            Semua Artikel &rarr;
        </a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        @foreach($articles as $article)
            <a href="{{ route('public.articles.show', $article) }}"
               class="bg-white rounded-2xl border border-[#dce8d8] shadow-xs overflow-hidden hover:border-[#4caf50] transition flex flex-col">
                @if($article->cover_image_url)
                    <div class="aspect-video bg-[#f8faf7] overflow-hidden border-b border-slate-100 p-1.5">
                        <img src="{{ $article->cover_image_url }}" alt="{{ $article->title }}" loading="lazy" class="w-full h-full object-contain">
                    </div>
                @endif
                <div class="p-4 sm:p-5 flex-1 flex flex-col justify-between">
                    <div>
                        <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#f1f8e9] text-[#1a5d1a] text-[11px] font-bold mb-2">
                            {{ $article->category }}
                        </span>
                        <h3 class="font-bold text-slate-800 text-sm sm:text-base mb-1.5 leading-snug">{{ $article->title }}</h3>
                        <p class="text-xs text-slate-500 line-clamp-2">{{ \App\Support\RichText::plainSummary($article->excerpt ?: $article->content, 120) }}</p>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-3 pt-2 border-t border-slate-100">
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
const totalHeroSlides = {{ count($resolvedBanners) }};
function updatePublicHero() {
    const track = document.getElementById('public-hero-track');
    if (!track) return;
    const perView = window.innerWidth >= 768 ? 2 : 1;
    const maxIdx = Math.max(0, totalHeroSlides - perView);
    if (publicHeroIdx > maxIdx) publicHeroIdx = 0;
    if (publicHeroIdx < 0) publicHeroIdx = maxIdx;
    track.style.transform = `translateX(-${publicHeroIdx * (100 / perView)}%)`;
    document.querySelectorAll('#public-hero-dots .hero-dot').forEach((dot, i) => {
        dot.classList.toggle('bg-slate-800', i === publicHeroIdx);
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
