@extends('layouts.portal')

@section('title', 'Dashboard Pembina Halaqah - DSRP')
@section('heading', 'Dashboard Pembina Halaqah')
@section('subheading', 'Pantau progres anggota kelompok binaan dan dapatkan ringkasan analisa AI Gemini.')

@section('header_actions')
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('portal.pembina.pdf') }}" target="_blank" class="bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold px-4 py-2 rounded-xl">
            Download Laporan PDF
        </a>
        @if($geminiEnabled)
            <form method="POST" action="{{ route('portal.pembina.ai') }}">
                @csrf
                <button type="submit" class="bg-amber-500 hover:bg-amber-600 text-white text-sm font-semibold px-4 py-2 rounded-xl cursor-pointer">
                    Analisa AI Gemini
                </button>
            </form>
        @endif
    </div>
@endsection

@section('content')
@if(session('ai_insight'))
    <div class="mb-6 bg-amber-50 border border-amber-200 rounded-2xl p-5">
        <div class="flex items-center justify-between mb-2">
            <h2 class="font-bold text-amber-900">Insight Strategi Halaqah — Gemini AI ({{ session('ai_model') }})</h2>
        </div>
        <div class="prose prose-sm max-w-none text-slate-800 whitespace-pre-line">{{ session('ai_insight') }}</div>
    </div>
@endif

<div class="space-y-6">
    @forelse($groups as $group)
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="bg-emerald-700 text-white px-5 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="font-bold text-lg">{{ $group['name'] }}</h2>
                    <p class="text-xs text-emerald-100">
                        Pembina: {{ $group['pembina_name'] }} &bull; {{ $group['member_count'] }} anggota &bull;
                        Target Kelompok: Rp {{ number_format($group['target_amount'], 0, ',', '.') }}
                    </p>
                </div>
                <div class="text-right">
                    <span class="text-lg font-bold">Rp {{ number_format($group['total_collected'], 0, ',', '.') }}</span>
                    <span class="ml-2 px-2 py-0.5 rounded bg-white/20 text-xs font-semibold">{{ $group['percentage'] }}%</span>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                        <tr>
                            <th class="px-4 py-3">Nama Anggota</th>
                            <th class="px-4 py-3 text-right">Transaksi</th>
                            <th class="px-4 py-3 text-right">Capaian</th>
                            <th class="px-4 py-3 w-48">Progress Target</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($group['members'] as $m)
                            <tr>
                                <td class="px-4 py-3 font-medium">
                                    {{ $m['name'] }}
                                    @if($m['is_pembina'])
                                        <span class="ml-1 px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold">PEMBINA</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">{{ $m['transaction_count'] }}</td>
                                <td class="px-4 py-3 text-right font-semibold">Rp {{ number_format($m['total_collected'], 0, ',', '.') }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <div class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden">
                                            <div class="h-full bg-emerald-600 rounded-full" style="width: {{ min(100, $m['percentage']) }}%"></div>
                                        </div>
                                        <span class="text-xs font-semibold w-12 text-right">{{ $m['percentage'] }}%</span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @empty
        <div class="bg-white rounded-2xl p-8 text-center text-slate-500 border border-slate-200">
            Belum ada kelompok halaqah yang dibina.
        </div>
    @endforelse
</div>
@endsection
