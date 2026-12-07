@extends('layouts.public')

@section('title', 'Dompet Sosial Robbani Peduli - Beranda')

@section('content')
<section class="bg-gradient-to-br from-emerald-800 via-emerald-700 to-emerald-900 text-white py-16">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 grid grid-cols-1 lg:grid-cols-2 gap-10 items-center">
        <div>
            <span class="inline-block px-3 py-1 rounded-full bg-white/15 text-emerald-100 text-xs font-semibold mb-4">
                Lembaga ZISWAF Terpercaya &amp; Transparan
            </span>
            <h1 class="text-3xl sm:text-4xl font-extrabold leading-tight mb-4">
                Salurkan Zakat, Infaq, &amp; Sedekah Terbaik Anda Bersama {{ $institutionName }}
            </h1>
            <p class="text-emerald-100 text-sm sm:text-base leading-relaxed mb-6">
                Terhubung langsung dengan jaringan relawan dan pembina halaqah di lapangan untuk penyaluran yang cepat, terukur, dan akuntabel.
            </p>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('public.campaigns.index') }}" class="px-5 py-3 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold text-sm shadow-sm">
                    Donasi Sekarang
                </a>
                <a href="{{ route('public.zakat') }}" class="px-5 py-3 rounded-xl bg-white text-emerald-800 hover:bg-emerald-50 font-bold text-sm">
                    Hitung Zakat Saya
                </a>
            </div>
        </div>

        <div class="bg-white/10 backdrop-blur-sm border border-white/20 rounded-2xl p-6">
            <p class="text-xs uppercase tracking-wider text-emerald-200 font-semibold">Capaian Penghimpunan Terverifikasi</p>
            <p class="text-3xl font-extrabold mt-2">Rp {{ number_format($globalTotal, 0, ',', '.') }}</p>
            <p class="text-xs text-emerald-100 mt-1 mb-4">
                Dari target Rp {{ number_format($globalTarget, 0, ',', '.') }}
            </p>
            @php $pct = $globalTarget > 0 ? min(100, round(($globalTotal / $globalTarget) * 100, 1)) : 0; @endphp
            <div class="w-full h-3 bg-white/20 rounded-full overflow-hidden">
                <div class="h-full bg-amber-400 rounded-full" style="width: {{ $pct }}%"></div>
            </div>
            <p class="text-right text-xs font-semibold text-amber-300 mt-2">{{ $pct }}% tercapai</p>
        </div>
    </div>
</section>

<section class="max-w-6xl mx-auto px-4 sm:px-6 py-12">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-2xl font-bold text-slate-900">Program Kebaikan Pilihan</h2>
            <p class="text-sm text-slate-500">Salurkan kepedulian Anda melalui program unggulan DSRP.</p>
        </div>
        <a href="{{ route('public.campaigns.index') }}" class="text-sm font-semibold text-emerald-700 hover:underline">Lihat Semua &rarr;</a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @foreach($campaigns as $c)
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col justify-between">
                <div>
                    <div class="h-40 bg-emerald-50 flex items-center justify-center overflow-hidden">
                        @if($c->cover_image_url)
                            <img src="{{ $c->cover_image_url }}" alt="{{ $c->title }}" class="w-full h-full object-cover">
                        @else
                            <span class="text-emerald-700 font-bold text-sm px-4 text-center">{{ $c->title }}</span>
                        @endif
                    </div>
                    <div class="p-5">
                        <h3 class="font-bold text-slate-900 text-base mb-2">{{ $c->title }}</h3>
                        <p class="text-xs text-slate-600 line-clamp-3 mb-4">{{ $c->summary }}</p>
                        <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden mb-2">
                            <div class="h-full bg-emerald-600 rounded-full" style="width: {{ $c->progressPercentage() }}%"></div>
                        </div>
                        <div class="flex justify-between text-xs">
                            <span class="font-bold text-emerald-700">Rp {{ number_format($c->collected_amount, 0, ',', '.') }}</span>
                            <span class="text-slate-400">Target Rp {{ number_format($c->target_amount, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
                <div class="px-5 pb-5">
                    <a href="{{ route('public.campaigns.show', $c) }}" class="block text-center w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                        Tunaikan Sekarang
                    </a>
                </div>
            </div>
        @endforeach
    </div>
</section>

<section class="max-w-6xl mx-auto px-4 sm:px-6 pb-8">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-2xl font-bold text-slate-900">Kabar Penyaluran &amp; Edukasi</h2>
            <p class="text-sm text-slate-500">Laporan kegiatan lapangan dan artikel seputar ZISWAF.</p>
        </div>
        <a href="{{ route('public.articles.index') }}" class="text-sm font-semibold text-emerald-700 hover:underline">Semua Artikel &rarr;</a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @foreach($articles as $article)
            <a href="{{ route('public.articles.show', $article) }}" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 hover:border-emerald-300 transition block">
                <span class="inline-block px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-semibold mb-2">
                    {{ $article->category }}
                </span>
                <h3 class="font-bold text-slate-900 text-base mb-2">{{ $article->title }}</h3>
                <p class="text-xs text-slate-600 line-clamp-3">{{ $article->excerpt }}</p>
                <p class="text-[11px] text-slate-400 mt-3">{{ optional($article->published_at)->format('d M Y') }}</p>
            </a>
        @endforeach
    </div>
</section>
@endsection
