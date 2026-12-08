@extends('layouts.public')

@section('title', 'Program Donasi - DSRP')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-7 sm:py-10">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <span class="inline-block px-3 py-1 rounded-full bg-[#f1f8e9] text-[#1a5d1a] border border-[#cde6be] text-xs font-bold mb-2">
                Katalog Program DSRP
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#1a5d1a]">Program Donasi Kebaikan</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Pilih program penyaluran resmi Dompet Sosial Robbani Peduli.</p>
        </div>

        <form method="GET" action="{{ route('public.campaigns.index') }}" class="flex items-center gap-2 w-full sm:w-auto">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari program kebaikan..."
                   class="flex-1 sm:w-64 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs sm:text-sm focus:border-[#4caf50] focus:outline-none">
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#1a5d1a] text-white text-xs font-bold cursor-pointer">
                <i class="fas fa-search"></i>
            </button>
            @if(request()->filled('search') || request()->filled('category'))
                <a href="{{ route('public.campaigns.index') }}" class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-600">Reset</a>
            @endif
        </form>
    </div>

    {{-- Always 2 columns left & right on mobile, 3 on tablet, 4 on desktop; zero image cropping --}}
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-5">
        @forelse($campaigns as $c)
            <div class="bg-white rounded-2xl border border-[#dce8d8] shadow-xs overflow-hidden flex flex-col justify-between hover:shadow-md hover:border-[#4caf50] transition">
                <div>
                    <a href="{{ route('public.campaigns.show', $c) }}" class="block aspect-[4/5] bg-white overflow-hidden border-b border-slate-100 p-1">
                        @if($c->cover_image_url)
                            <img src="{{ $c->cover_image_url }}" alt="{{ $c->title }}" loading="lazy"
                                 class="w-full h-full object-contain hover:scale-[1.02] transition duration-300">
                        @else
                            <div class="w-full h-full flex items-center justify-center p-4 text-center font-bold text-[#1a5d1a] bg-[#f1f8e9]">{{ $c->title }}</div>
                        @endif
                    </a>
                    <div class="p-3 sm:p-4">
                        <h2 class="font-bold text-slate-900 text-xs sm:text-base mb-1.5 line-clamp-2 min-h-[2.25rem]">{{ $c->title }}</h2>
                        <p class="hidden sm:block text-xs text-slate-500 line-clamp-2 mb-3">{{ \App\Support\RichText::plainSummary($c->summary ?: $c->content, 110) }}</p>
                        <div class="w-full h-1.5 sm:h-2 bg-[#eef5ec] rounded-full overflow-hidden mb-1.5">
                            <div class="h-full bg-gradient-to-r from-[#1a5d1a] to-[#4caf50] rounded-full" style="width: {{ $c->progressPercentage() }}%"></div>
                        </div>
                        <div class="flex flex-wrap justify-between items-center text-[10px] sm:text-xs gap-1">
                            <span class="font-extrabold text-[#1a5d1a]">Rp {{ number_format($c->collected_amount, 0, ',', '.') }}</span>
                            <span class="text-[#ff8a00] font-bold">{{ $c->progressPercentage() }}%</span>
                        </div>
                        <div class="hidden sm:block text-[11px] text-slate-400 mt-0.5">
                            Target Rp {{ number_format($c->target_amount, 0, ',', '.') }}
                        </div>
                    </div>
                </div>
                <div class="px-3 sm:px-4 pb-3 sm:pb-4">
                    <a href="{{ route('public.campaigns.show', $c) }}"
                       class="block text-center py-2 sm:py-2.5 rounded-xl bg-gradient-to-r from-[#1a5d1a] to-[#4caf50] text-white text-[11px] sm:text-xs font-bold shadow-xs hover:opacity-95 transition">
                        Donasi Sekarang
                    </a>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white rounded-2xl border border-[#dce8d8] p-10 text-center text-slate-400 text-sm">
                Program donasi tidak ditemukan.
            </div>
        @endforelse
    </div>

    <div class="mt-8">{{ $campaigns->links() }}</div>
</div>
@endsection
