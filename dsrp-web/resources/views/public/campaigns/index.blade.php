@extends('layouts.public')

@section('title', 'Program Donasi - DSRP')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-8 sm:py-10">
    <div class="mb-7">
        <span class="inline-block px-3 py-1 rounded-full bg-[#f1f8e9] text-[#33691e] text-xs font-bold mb-2">Katalog Program DSRP</span>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Program Donasi Kebaikan</h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-1">Pilih program penyaluran resmi Dompet Sosial Robbani Peduli.</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach($campaigns as $c)
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden flex flex-col justify-between hover:shadow-md transition">
                <div>
                    <a href="{{ route('public.campaigns.show', $c) }}" class="block aspect-[4/3] bg-[#f1f8e9] overflow-hidden">
                        @if($c->cover_image_url)
                            <img src="{{ $c->cover_image_url }}" alt="{{ $c->title }}" class="w-full h-full object-cover hover:scale-105 transition duration-300">
                        @else
                            <div class="w-full h-full flex items-center justify-center p-4 text-center font-bold text-[#33691e]">{{ $c->title }}</div>
                        @endif
                    </a>
                    <div class="p-5">
                        <h2 class="font-bold text-slate-900 text-lg mb-1.5">{{ $c->title }}</h2>
                        <p class="text-xs text-slate-600 line-clamp-3 mb-4">{{ $c->summary }}</p>
                        <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden mb-2">
                            <div class="h-full dsrp-grad rounded-full" style="width: {{ $c->progressPercentage() }}%"></div>
                        </div>
                        <div class="flex justify-between text-xs">
                            <span class="font-bold text-[#33691e]">Rp {{ number_format($c->collected_amount, 0, ',', '.') }}</span>
                            <span class="text-slate-400">Target Rp {{ number_format($c->target_amount, 0, ',', '.') }} ({{ $c->progressPercentage() }}%)</span>
                        </div>
                    </div>
                </div>
                <div class="px-5 pb-5">
                    <a href="{{ route('public.campaigns.show', $c) }}" class="block text-center py-2.5 rounded-xl dsrp-grad text-white text-xs font-bold shadow-xs hover:opacity-95 transition">
                        Donasi Sekarang
                    </a>
                </div>
            </div>
        @endforeach
    </div>
    <div class="mt-8">{{ $campaigns->links() }}</div>
</div>
@endsection
