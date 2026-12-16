@extends('layouts.portal')

@section('title', 'Monitor Kelompok Relawan - DSRP')

@section('content')
@php
    $totalHalaqah = $groups->count();
    $totalAnggota = $groups->sum('member_count');
    $totalTerkumpul = $groups->sum('total_collected');
    $totalTarget = $groups->sum('target_amount');
    $overallPct = $totalTarget > 0 ? round(($totalTerkumpul / $totalTarget) * 100, 1) : 0;
@endphp

<div class="space-y-6">
    {{-- 1. Header & Summary Strip --}}
    <div class="bg-white rounded-[20px] p-5 sm:p-6 border border-[#dce8d8] shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#4caf50]">Dashboard Pembina &amp; Monitoring</span>
                <h2 class="text-lg sm:text-xl font-extrabold text-[#1a5d1a]">Monitor Kelompok Relawan</h2>
                <p class="text-xs text-slate-500 mt-0.5">Pantau capaian setiap anggota kelompok secara real-time beserta evaluasi performa.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('portal.pembina.pdf') }}" target="_blank"
                   class="inline-flex items-center gap-1.5 bg-[#1a5d1a] hover:bg-[#134616] text-white px-4 py-2.5 rounded-xl text-xs font-bold shadow-xs transition">
                    <i class="fas fa-file-pdf"></i> Download Laporan PDF
                </a>
                @if($geminiEnabled && $groups->isNotEmpty())
                    <form method="POST" action="{{ route('portal.pembina.ai') }}"
                          data-ai-loader="1"
                          data-ai-title="Menganalisa Kinerja Kelompok Relawan..."
                          data-ai-desc="Mohon tunggu sebentar, sedang merangkum data setoran anggota kelompok dan rekomendasi strategi."
                          data-ai-seconds="18"
                          class="flex flex-wrap items-center gap-2">
                        @csrf
                        @if(auth()->user()->isAdmin() || $groups->count() > 1)
                            <select name="halaqah_id" class="rounded-xl border border-[#dce8d8] bg-[#f8faf7] px-3 py-2 text-xs font-bold text-[#144d17]">
                                @if(auth()->user()->isAdmin())
                                    <option value="">Seluruh Kelompok DSRP</option>
                                @endif
                                @foreach($groups as $gOpt)
                                    <option value="{{ $gOpt['id'] }}">{{ $gOpt['name'] }}</option>
                                @endforeach
                            </select>
                        @else
                            <input type="hidden" name="halaqah_id" value="{{ $groups->first()['id'] }}">
                        @endif
                        @if(session('ai_insight'))
                            <input type="hidden" name="refresh" value="1">
                        @endif
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 bg-[#ff8a00] hover:bg-[#e67800] text-white px-4 py-2.5 rounded-xl text-xs font-bold shadow-xs transition cursor-pointer">
                            <i class="fas fa-wand-magic-sparkles"></i> {{ session('ai_insight') ? 'Perbarui Analisa' : 'Analisa Cerdas Kelompok' }}
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mt-5 pt-5 border-t border-slate-100">
            <div class="rounded-2xl bg-[#f8faf7] border border-[#dce8d8] p-3.5">
                <div class="text-[11px] font-bold uppercase text-slate-500">Kelompok Binaan</div>
                <div class="text-xl font-extrabold text-[#1a5d1a] mt-0.5">{{ $totalHalaqah }} Kelompok</div>
            </div>
            <div class="rounded-2xl bg-[#f8faf7] border border-[#dce8d8] p-3.5">
                <div class="text-[11px] font-bold uppercase text-slate-500">Total Anggota</div>
                <div class="text-xl font-extrabold text-[#1a5d1a] mt-0.5">{{ $totalAnggota }} Relawan</div>
            </div>
            <div class="rounded-2xl bg-[#f1f8e9] border border-[#a5d67a] p-3.5">
                <div class="text-[11px] font-bold uppercase text-[#2e7d32]">Dana Kelompok</div>
                <div class="text-lg sm:text-xl font-extrabold text-[#1a5d1a] mt-0.5">Rp {{ number_format($totalTerkumpul, 0, ',', '.') }}</div>
            </div>
            <div class="rounded-2xl bg-[#fff8ed] border border-[#ffcc80] p-3.5">
                <div class="text-[11px] font-bold uppercase text-[#e65100]">Capaian Target</div>
                <div class="text-xl font-extrabold text-[#e65100] mt-0.5">{{ $overallPct }}%</div>
            </div>
        </div>
    </div>

    @if(session('ai_insight'))
        <div class="bg-[#fff8ed] border-2 border-[#ffcc80] rounded-[20px] p-5 sm:p-6 shadow-xs">
            <div class="flex items-center gap-2 mb-2.5">
                <span class="w-8 h-8 rounded-xl bg-[#ff8a00] text-white flex items-center justify-center">
                    <i class="fas fa-robot text-sm"></i>
                </span>
                <div>
                    <h4 class="font-extrabold text-[#c75b00] text-sm">Ringkasan Analisa Cerdas Kelompok</h4>
                    <span class="text-[11px] text-slate-500">Rekomendasi otomatis berdasarkan data setoran kelompok</span>
                </div>
            </div>
            <div class="dsrp-prose text-xs sm:text-sm text-slate-800">{!! \App\Support\RichText::renderAiMarkdown(session('ai_insight')) !!}</div>
        </div>
    @endif

    {{-- 2. Daftar Halaqah Cards with Member Photos & Progress Bars --}}
    <div class="space-y-6">
        @forelse($groups as $group)
            @php
                $grpPct = min(100, (float) ($group['percentage'] ?? 0));
            @endphp
            <div class="bg-white rounded-[20px] border border-[#dce8d8] shadow-xs overflow-hidden">
                {{-- Group Card Header --}}
                <div class="p-5 sm:p-6 bg-gradient-to-r from-[#f1f8e9] via-[#f8faf7] to-white border-b border-[#e3ece0]">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-3.5 min-w-0">
                            @if(!empty($group['pembina_photo_url']))
                                <img src="{{ $group['pembina_photo_url'] }}" alt="{{ $group['pembina_name'] }}"
                                     onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');"
                                     class="w-12 h-12 rounded-2xl object-cover border-2 border-[#4caf50] bg-white shrink-0">
                                <div class="hidden w-12 h-12 rounded-2xl bg-[#1a5d1a] text-white flex items-center justify-center font-extrabold text-base shrink-0">
                                    {{ strtoupper(substr($group['pembina_name'] ?: $group['name'], 0, 1)) }}
                                </div>
                            @else
                                <div class="w-12 h-12 rounded-2xl bg-[#1a5d1a] text-white flex items-center justify-center font-extrabold text-base shrink-0">
                                    {{ strtoupper(substr($group['pembina_name'] ?: $group['name'], 0, 1)) }}
                                </div>
                            @endif
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-extrabold text-[#1a5d1a] text-base sm:text-lg truncate">{{ $group['name'] }}</h3>
                                    <span class="px-2.5 py-0.5 rounded-full bg-white border border-[#cde6be] text-[#1a5d1a] text-[10px] font-extrabold">
                                        {{ $group['member_count'] }} Anggota
                                    </span>
                                </div>
                                <div class="text-xs text-slate-600 mt-0.5">
                                    Pembina: <strong class="text-slate-800">{{ $group['pembina_name'] }}</strong> &bull;
                                    Target: <strong>Rp {{ number_format($group['target_amount'], 0, ',', '.') }}</strong>
                                </div>
                            </div>
                        </div>

                        <div class="sm:text-right shrink-0">
                            <div class="text-lg font-extrabold text-[#1a5d1a]">
                                Rp {{ number_format($group['total_collected'], 0, ',', '.') }}
                            </div>
                            <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-extrabold {{ $group['percentage'] >= 100 ? 'bg-[#dcf5d4] text-[#1a5d1a]' : 'bg-[#fff3e0] text-[#e65100]' }}">
                                {{ $group['percentage'] }}% dari Target Kelompok
                            </span>
                        </div>
                    </div>

                    <div class="mt-4 h-2.5 bg-white border border-[#dce8d8] rounded-full overflow-hidden">
                        <div class="h-full bg-gradient-to-r from-[#1a5d1a] via-[#4caf50] to-[#7ed321] rounded-full transition-all duration-700"
                             style="width: {{ $grpPct }}%"></div>
                    </div>
                </div>

                {{-- Member Performance Table --}}
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[620px] border-collapse text-left">
                        <thead>
                            <tr class="bg-[#fcfdfb] border-b border-slate-200 text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                                <th class="py-3 px-5">Anggota</th>
                                <th class="py-3 px-4 text-center">Setoran</th>
                                <th class="py-3 px-4">Capaian (Rp)</th>
                                <th class="py-3 px-5 w-1/3">Progress Target</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs sm:text-sm">
                            @forelse($group['members'] as $m)
                                @php
                                    $barColor = $m['percentage'] >= 100 ? 'bg-[#4caf50]' : ($m['percentage'] >= 50 ? 'bg-[#1a5d1a]' : 'bg-[#ff8a00]');
                                @endphp
                                <tr class="{{ $m['is_pembina'] ? 'bg-[#f8fcf6]' : 'hover:bg-[#f8faf7]' }} transition">
                                    <td class="py-3 px-5">
                                        <div class="flex items-center gap-3">
                                            @if(!empty($m['profile_photo_url']))
                                                <img src="{{ $m['profile_photo_url'] }}" alt="{{ $m['name'] }}"
                                                     onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');"
                                                     class="w-9 h-9 rounded-full object-cover border border-[#8bc34a] shrink-0">
                                                <div class="hidden w-9 h-9 rounded-full bg-[#f1f8e9] border border-[#cde6be] text-[#1a5d1a] flex items-center justify-center font-extrabold text-xs shrink-0">
                                                    {{ strtoupper(substr($m['name'], 0, 1)) }}
                                                </div>
                                            @else
                                                <div class="w-9 h-9 rounded-full bg-[#f1f8e9] border border-[#cde6be] text-[#1a5d1a] flex items-center justify-center font-extrabold text-xs shrink-0">
                                                    {{ strtoupper(substr($m['name'], 0, 1)) }}
                                                </div>
                                            @endif
                                            <div class="min-w-0">
                                                <div class="font-bold text-slate-800 flex items-center gap-1.5">
                                                    <span class="truncate">{{ $m['name'] }}</span>
                                                    @if($m['is_pembina'])
                                                        <span class="bg-[#4caf50] text-white text-[9px] font-extrabold px-2 py-0.5 rounded-full">PEMBINA</span>
                                                    @endif
                                                </div>
                                                <div class="text-[11px] text-slate-400">Target Rp {{ number_format($m['target'] ?? 0, 0, ',', '.') }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-center font-bold text-slate-600">
                                        {{ $m['transaction_count'] ?? 0 }}x
                                    </td>
                                    <td class="py-3 px-4 font-extrabold text-[#1a5d1a] whitespace-nowrap">
                                        Rp {{ number_format($m['total_collected'], 0, ',', '.') }}
                                    </td>
                                    <td class="py-3 px-5">
                                        <div class="flex items-center gap-2.5">
                                            <div class="flex-1 h-2 bg-[#eef5ec] rounded-full overflow-hidden">
                                                <div class="h-full rounded-full {{ $barColor }}" style="width: {{ min(100, $m['percentage']) }}%"></div>
                                            </div>
                                            <span class="text-xs font-extrabold w-12 text-right {{ $m['percentage'] >= 50 ? 'text-[#1a5d1a]' : 'text-[#e65100]' }}">
                                                {{ $m['percentage'] }}%
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="p-6 text-center text-slate-400 text-xs">Belum ada anggota di kelompok ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Forest Green Footer --}}
                <div class="bg-[#144d17] text-white px-5 py-3.5 flex flex-wrap items-center justify-between gap-2 text-xs sm:text-sm">
                    <span class="font-extrabold tracking-wide">TOTAL KELOMPOK {{ $group['name'] }}</span>
                    <span>
                        <strong>Rp {{ number_format($group['total_collected'], 0, ',', '.') }}</strong>
                        <span class="text-[#b9e6a8] font-semibold ml-1">({{ $group['percentage'] }}% dari Target)</span>
                    </span>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-[20px] p-10 text-center text-slate-400 border border-[#dce8d8]">
                Anda belum terdaftar sebagai pembina kelompok manapun.
            </div>
        @endforelse
    </div>
</div>
@endsection
