@extends('layouts.public')

@section('title', 'Program Donasi - DSRP')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-10">
    <h1 class="text-3xl font-extrabold text-slate-900 mb-2">Program Donasi Kebaikan</h1>
    <p class="text-sm text-slate-500 mb-8">Pilih program penyaluran yang ingin Anda dukung hari ini.</p>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @foreach($campaigns as $c)
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-col justify-between">
                <div>
                    <h2 class="font-bold text-slate-900 text-lg mb-2">{{ $c->title }}</h2>
                    <p class="text-xs text-slate-600 mb-4">{{ $c->summary }}</p>
                    <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden mb-2">
                        <div class="h-full bg-emerald-600 rounded-full" style="width: {{ $c->progressPercentage() }}%"></div>
                    </div>
                    <div class="flex justify-between text-xs mb-4">
                        <span class="font-bold text-emerald-700">Rp {{ number_format($c->collected_amount, 0, ',', '.') }}</span>
                        <span class="text-slate-400">{{ $c->progressPercentage() }}%</span>
                    </div>
                </div>
                <a href="{{ route('public.campaigns.show', $c) }}" class="block text-center py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                    Donasi Sekarang
                </a>
            </div>
        @endforeach
    </div>
    <div class="mt-8">{{ $campaigns->links() }}</div>
</div>
@endsection
