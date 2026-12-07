@extends('layouts.portal')

@section('title', 'Dashboard Pembina Kelompok - DSRP')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <h3 class="text-lg sm:text-xl font-extrabold text-slate-800 m-0">Dashboard Pembina</h3>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('portal.pembina.pdf') }}" target="_blank"
           class="inline-flex items-center gap-1.5 bg-[#1a5d1a] hover:bg-[#144714] text-white px-4 py-2 rounded-lg text-xs font-bold shadow-xs transition">
            <i class="fas fa-file-pdf"></i> Download
        </a>
        @if($geminiEnabled)
            <form method="POST" action="{{ route('portal.pembina.ai') }}">
                @csrf
                <button type="submit"
                        class="inline-flex items-center gap-1.5 bg-[#ff9800] hover:bg-[#f57c00] text-white px-4 py-2 rounded-lg text-xs font-bold shadow-xs transition cursor-pointer">
                    <i class="fas fa-magic"></i> Analisa AI Gemini
                </button>
            </form>
        @endif
    </div>
</div>

@if(session('ai_insight'))
    <div class="mb-6 bg-amber-50 border border-amber-200 rounded-2xl p-5 shadow-xs">
        <h4 class="font-extrabold text-amber-900 text-sm mb-2">
            Insight Strategi Halaqah — Gemini AI ({{ session('ai_model') }})
        </h4>
        <div class="text-xs sm:text-sm text-slate-800 whitespace-pre-line leading-relaxed">{{ session('ai_insight') }}</div>
    </div>
@endif

<div class="space-y-6">
    @forelse($groups as $group)
        <div class="bg-white rounded-[15px] border border-slate-200 shadow-sm p-5 sm:p-6">
            <div class="border-b-2 border-slate-100 pb-3 mb-4">
                <h4 class="font-extrabold text-[#689f38] text-base sm:text-lg m-0">{{ $group['name'] }}</h4>
                <div class="text-xs text-slate-500 mt-1">
                    Pembina: <strong>{{ $group['pembina_name'] }}</strong> &bull;
                    Target Group: <strong>Rp {{ number_format($group['target_amount'], 0, ',', '.') }}</strong> ({{ $group['member_count'] }} Anggota)
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[540px] border-collapse text-left">
                    <thead>
                        <tr class="bg-[#f9f9f9] border-b-2 border-slate-200 text-xs text-slate-500">
                            <th class="p-3 font-bold">Nama Anggota</th>
                            <th class="p-3 font-bold">Capaian (Rp)</th>
                            <th class="p-3 font-bold w-1/3">Progress</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs sm:text-sm">
                        @foreach($group['members'] as $m)
                            <tr class="{{ $m['is_pembina'] ? 'bg-[#f1f8e9]' : '' }}">
                                <td class="p-3">
                                    <strong class="text-slate-800">{{ $m['name'] }}</strong>
                                    @if($m['is_pembina'])
                                        <span class="ml-1.5 bg-[#8bc34a] text-white text-[10px] font-bold px-2 py-0.5 rounded">PEMBINA</span>
                                    @endif
                                </td>
                                <td class="p-3 font-semibold text-slate-700">Rp {{ number_format($m['total_collected'], 0, ',', '.') }}</td>
                                <td class="p-3">
                                    <div class="flex items-center gap-2.5">
                                        <div class="flex-1 h-2 bg-slate-200 rounded overflow-hidden">
                                            <div class="h-full rounded {{ $m['percentage'] >= 100 ? 'bg-[#8bc34a]' : 'bg-[#ff9800]' }}"
                                                 style="width: {{ min(100, $m['percentage']) }}%"></div>
                                        </div>
                                        <span class="text-xs font-bold w-12 text-right">{{ $m['percentage'] }}%</span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="bg-[#333333] text-white text-xs sm:text-sm">
                            <td class="p-3 font-extrabold">TOTAL KELOMPOK</td>
                            <td colspan="2" class="p-3">
                                <strong>Rp {{ number_format($group['total_collected'], 0, ',', '.') }}</strong>
                                ({{ $group['percentage'] }}% dari Target)
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @empty
        <div class="bg-white rounded-2xl p-8 text-center text-slate-400 border border-slate-200">
            Anda belum terdaftar sebagai pembina kelompok manapun.
        </div>
    @endforelse
</div>
@endsection
