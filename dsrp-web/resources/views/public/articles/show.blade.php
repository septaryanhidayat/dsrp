@extends('layouts.public')

@section('title', $article->title . ' - DSRP')

@section('content')
<article class="max-w-3xl mx-auto px-4 sm:px-6 py-12">
    <a href="{{ route('public.articles.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">&larr; Semua Artikel</a>
    <div class="mt-4 bg-white rounded-2xl border border-slate-200 shadow-sm p-8">
        <span class="inline-block px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-semibold mb-3">{{ $article->category }}</span>
        <h1 class="text-3xl font-extrabold text-slate-900 mb-2">{{ $article->title }}</h1>
        <p class="text-xs text-slate-400 mb-6">Diterbitkan {{ optional($article->published_at)->format('d M Y') }}</p>
        <div class="text-slate-700 text-sm sm:text-base leading-relaxed whitespace-pre-line">
            {{ $article->content }}
        </div>
    </div>
</article>
@endsection
