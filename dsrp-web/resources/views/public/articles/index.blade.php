@extends('layouts.public')

@section('title', 'Artikel & Kabar Penyaluran - DSRP')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-10">
    <h1 class="text-3xl font-extrabold text-slate-900 mb-2">Kabar Penyaluran &amp; Edukasi ZISWAF</h1>
    <p class="text-sm text-slate-500 mb-8">Berita kegiatan dan laporan penyaluran Dompet Sosial Robbani Peduli.</p>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @foreach($articles as $article)
            <a href="{{ route('public.articles.show', $article) }}" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 hover:border-emerald-300 transition block">
                <span class="inline-block px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-semibold mb-2">{{ $article->category }}</span>
                <h2 class="font-bold text-slate-900 text-lg mb-2">{{ $article->title }}</h2>
                <p class="text-xs text-slate-600 line-clamp-3">{{ $article->excerpt }}</p>
                <p class="text-[11px] text-slate-400 mt-3">{{ optional($article->published_at)->format('d M Y') }}</p>
            </a>
        @endforeach
    </div>
    <div class="mt-8">{{ $articles->links() }}</div>
</div>
@endsection
