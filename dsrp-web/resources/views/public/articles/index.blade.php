@extends('layouts.public')

@section('title', 'Artikel & Kabar Penyaluran - DSRP')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-8 sm:py-10">
    <div class="mb-7">
        <span class="inline-block px-3 py-1 rounded-full bg-[#f1f8e9] text-[#33691e] text-xs font-bold mb-2">Berita &amp; Edukasi</span>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Kabar Penyaluran &amp; Edukasi ZISWAF</h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-1">Berita kegiatan dan laporan penyaluran Dompet Sosial Robbani Peduli.</p>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-3 gap-3.5 sm:gap-6">
        @foreach($articles as $article)
            <a href="{{ route('public.articles.show', $article) }}" class="bg-white rounded-2xl border border-[#dce8d8] shadow-xs overflow-hidden hover:border-[#4caf50] transition flex flex-col">
                @if($article->cover_image_url)
                    <div class="aspect-video bg-[#f8faf7] overflow-hidden border-b border-slate-100 p-1.5">
                        <img src="{{ $article->cover_image_url }}" alt="{{ $article->title }}" loading="lazy" class="w-full h-full object-contain">
                    </div>
                @endif
                <div class="p-3.5 sm:p-5 flex-1 flex flex-col justify-between">
                    <div>
                        <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#f1f8e9] text-[#33691e] text-[11px] font-bold mb-2">{{ $article->category }}</span>
                        <h2 class="font-bold text-slate-900 text-sm sm:text-lg mb-2 leading-snug">{{ $article->title }}</h2>
                        <p class="text-xs text-slate-600 line-clamp-3">{{ \App\Support\RichText::plainSummary($article->excerpt ?: $article->content, 140) }}</p>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-3 pt-3 border-t border-slate-100">{{ optional($article->published_at)->format('d M Y') }}</p>
                </div>
            </a>
        @endforeach
    </div>
    <div class="mt-8">{{ $articles->links() }}</div>
</div>
@endsection
