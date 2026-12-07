@extends('layouts.portal')

@section('title', 'Papan Peringkat Relawan - DSRP')

@section('content')
<div class="bg-white rounded-[20px] p-5 sm:p-7 shadow-[0_5px_20px_rgba(0,0,0,0.05)] border border-slate-100">
    <div class="text-center mb-5">
        <h3 class="text-lg sm:text-xl font-extrabold text-[#33691e]">Papan Peringkat</h3>
        <p class="text-xs sm:text-sm text-slate-400">Ranking Realtime Seluruh Relawan</p>
    </div>

    <div class="space-y-3">
        @forelse($leaderboard as $idx => $row)
            @php
                $isZero = ((int) $row['total_collected']) === 0;
                $bg = 'bg-white';
                $border = 'border-l-slate-200';
                $medal = '';
                if ($idx === 0 && ! $isZero) { $bg = 'bg-[#fffde7]'; $border = 'border-l-[#ffd700]'; $medal = '🥇'; }
                elseif ($idx === 1 && ! $isZero) { $bg = 'bg-[#f5f5f5]'; $border = 'border-l-[#c0c0c0]'; $medal = '🥈'; }
                elseif ($idx === 2 && ! $isZero) { $bg = 'bg-[#fff3e0]'; $border = 'border-l-[#cd7f32]'; $medal = '🥉'; }
                $isMe = $row['user_id'] === auth()->id();
            @endphp
            <div class="flex items-center gap-3.5 sm:gap-4 p-3.5 sm:p-4 rounded-xl border border-slate-200 border-l-[5px] {{ $bg }} {{ $border }} {{ $isZero ? 'opacity-75' : '' }} {{ $isMe ? 'ring-2 ring-[#8bc34a]/50' : '' }} transition hover:translate-x-1">
                <div class="w-9 h-9 rounded-full bg-slate-200/80 flex items-center justify-center font-extrabold text-sm text-slate-800 shrink-0">
                    {{ $row['rank'] }}
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-sm sm:text-base text-slate-800 truncate">
                            {{ $row['name'] }} {{ $medal }}
                        </span>
                        @if($isZero)
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-[#f44336] text-white shrink-0">Kosong</span>
                        @endif
                    </div>
                    <div class="flex items-center justify-between gap-2 mt-1">
                        <span class="font-extrabold text-[#8bc34a] text-sm sm:text-base">
                            Rp {{ number_format($row['total_collected'], 0, ',', '.') }}
                        </span>
                        <span class="text-[11px] font-semibold text-slate-600 bg-black/5 px-2 py-0.5 rounded">
                            {{ $row['percentage'] }}% Target
                        </span>
                    </div>
                    @if(! $isZero)
                        <div class="h-1.5 bg-slate-200 rounded-full overflow-hidden mt-2">
                            <div class="h-full bg-[#8bc34a] rounded-full" style="width: {{ min(100, $row['percentage']) }}%"></div>
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="text-center py-8 text-slate-400">Belum ada data relawan.</div>
        @endforelse
    </div>
</div>
@endsection
