@extends('layouts.public')

@section('title', $article->title . ' - DSRP')

@section('content')
<article class="max-w-3xl mx-auto px-4 sm:px-6 py-8 sm:py-12">
    <a href="{{ route('public.articles.index') }}" class="text-xs font-bold text-[#33691e] hover:underline">&larr; Semua Artikel</a>
    <div class="mt-4 bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
        @if($article->cover_image_url)
            <div class="bg-[#f8faf7] p-3 border-b border-slate-100 flex justify-center">
                <img src="{{ $article->cover_image_url }}" alt="{{ $article->title }}" class="max-h-[460px] w-auto object-contain rounded-xl">
            </div>
        @endif
        <div class="p-6 sm:p-8">
            <span class="inline-block px-3 py-1 rounded-full bg-[#f1f8e9] text-[#33691e] text-xs font-bold mb-3">{{ $article->category }}</span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mb-2">{{ $article->title }}</h1>
            <p class="text-xs text-slate-400 mb-6">Diterbitkan {{ optional($article->published_at)->format('d M Y') }}</p>
            <div class="dsrp-prose text-sm sm:text-base">
                {!! \App\Support\RichText::renderRichContent($article->content) !!}
            </div>
        </div>
    </div>
</article>
@endsection
