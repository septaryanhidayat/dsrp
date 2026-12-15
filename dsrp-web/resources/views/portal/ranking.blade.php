@extends('layouts.portal')

@section('title', 'Papan Peringkat Relawan - DSRP')

@section('content')
@php
    $topThree = $leaderboard->take(3);
@endphp

<div class="space-y-6">
    {{-- 1. Modern Podium Top 3 Showcase --}}
    <div class="bg-white rounded-[20px] p-5 sm:p-7 border border-[#dce8d8] shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-6">
            <div>
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#ff8a00]">Leaderboard ZISWAF</span>
                <h2 class="text-lg sm:text-xl font-extrabold text-[#1a5d1a]">Papan Peringkat</h2>
                <p class="text-xs text-slate-500">Ranking Realtime Seluruh Relawan Dompet Sosial Robbani Peduli</p>
            </div>
            <span class="px-3 py-1 rounded-full bg-[#f1f8e9] border border-[#a5d67a] text-[#1a5d1a] text-xs font-bold">
                {{ $leaderboard->count() }} Relawan Terdaftar
            </span>
        </div>

        @if($topThree->isNotEmpty())
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                @foreach($topThree as $idx => $top)
                    @php
                        $isZero = ((int) $top['total_collected']) === 0;
                        $ringClass = $idx === 0 ? 'border-[#ff9800] bg-gradient-to-b from-[#fffaf0] to-white' : ($idx === 1 ? 'border-[#4caf50] bg-gradient-to-b from-[#f4faf2] to-white' : 'border-[#cde6be] bg-white');
                        $badgeColor = $idx === 0 ? 'bg-[#ff8a00] text-white' : ($idx === 1 ? 'bg-[#4caf50] text-white' : 'bg-[#1a5d1a] text-white');
                        $medal = $idx === 0 && !$isZero ? '🥇' : ($idx === 1 && !$isZero ? '🥈' : ($idx === 2 && !$isZero ? '🥉' : ''));
                    @endphp
                    <div class="rounded-2xl border-2 {{ $ringClass }} p-5 text-center shadow-xs flex flex-col items-center">
                        <span class="px-3 py-0.5 rounded-full text-[11px] font-extrabold {{ $badgeColor }} mb-3">
                            Peringkat #{{ $top['rank'] }} {{ $medal }}
                        </span>
                        @if(!empty($top['profile_photo_url']))
                            <img src="{{ $top['profile_photo_url'] }}" alt="{{ $top['name'] }}"
                                 onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');"
                                 class="w-16 h-16 rounded-full object-cover border-[3px] border-white ring-2 ring-[#4caf50] mb-3 shadow-sm">
                            <div class="hidden w-16 h-16 rounded-full bg-[#f1f8e9] border-2 border-[#7ed321] text-[#1a5d1a] flex items-center justify-center font-extrabold text-xl mb-3">
                                {{ strtoupper(substr($top['name'], 0, 1)) }}
                            </div>
                        @else
                            <div class="w-16 h-16 rounded-full bg-[#f1f8e9] border-2 border-[#7ed321] text-[#1a5d1a] flex items-center justify-center font-extrabold text-xl mb-3">
                                {{ strtoupper(substr($top['name'], 0, 1)) }}
                            </div>
                        @endif
                        <h3 class="font-extrabold text-sm sm:text-base text-slate-800 line-clamp-1">{{ $top['name'] }}</h3>
                        <p class="text-[11px] text-slate-500 mb-2 truncate max-w-full">{{ $top['halaqah_name'] ?? 'Umum' }}</p>
                        <div class="text-lg font-extrabold text-[#1a5d1a]">Rp {{ number_format($top['total_collected'], 0, ',', '.') }}</div>
                        <div class="mt-2 inline-flex items-center gap-2 text-[11px] font-bold text-[#4caf50] bg-[#f1f8e9] px-2.5 py-0.5 rounded-full">
                            <span>{{ $top['percentage'] }}% Target</span>
                            <span>&bull;</span>
                            <span>{{ $top['transaction_count'] ?? 0 }}x</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- 2. Full Leaderboard List with Volunteer Photos --}}
        <div class="space-y-2.5">
            @forelse($leaderboard as $idx => $row)
                @php
                    $isZero = ((int) $row['total_collected']) === 0;
                    $isMe = $row['user_id'] === auth()->id();
                @endphp
                <div class="flex items-center gap-3 sm:gap-4 p-3.5 sm:p-4 rounded-2xl border {{ $isMe ? 'border-[#4caf50] bg-[#f4faf2] ring-2 ring-[#4caf50]/25' : 'border-slate-200 bg-white hover:bg-[#f8faf7]' }} {{ $isZero ? 'opacity-75' : '' }} transition">
                    <div class="w-9 h-9 rounded-xl {{ $idx < 3 && !$isZero ? 'bg-[#fff3e0] text-[#e65100] border border-[#ffcc80]' : 'bg-[#f1f8e9] text-[#1a5d1a]' }} flex items-center justify-center font-extrabold text-xs shrink-0">
                        #{{ $row['rank'] }}
                    </div>

                    @if(!empty($row['profile_photo_url']))
                        <img src="{{ $row['profile_photo_url'] }}" alt="{{ $row['name'] }}"
                             onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');"
                             class="w-11 h-11 rounded-full object-cover border border-[#8bc34a] shrink-0">
                        <div class="hidden w-11 h-11 rounded-full bg-[#f1f8e9] border border-[#cde6be] text-[#1a5d1a] flex items-center justify-center font-extrabold text-sm shrink-0">
                            {{ strtoupper(substr($row['name'], 0, 1)) }}
                        </div>
                    @else
                        <div class="w-11 h-11 rounded-full bg-[#f1f8e9] border border-[#cde6be] text-[#1a5d1a] flex items-center justify-center font-extrabold text-sm shrink-0">
                            {{ strtoupper(substr($row['name'], 0, 1)) }}
                        </div>
                    @endif

                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <span class="font-bold text-sm sm:text-base text-slate-800 truncate">{{ $row['name'] }}</span>
                                @if($isMe)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#1a5d1a] text-white shrink-0">Saya</span>
                                @endif
                            </div>
                            @if($isZero)
                                <span class="text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-red-50 text-red-600 border border-red-200 shrink-0">Belum Setor</span>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 mt-1">
                            <span class="text-[11px] text-slate-500">
                                {{ $row['halaqah_name'] ?? 'Non-Halaqah' }} &bull; {{ $row['transaction_count'] ?? 0 }} transaksi
                            </span>
                            <div class="flex items-center gap-2">
                                <span class="font-extrabold text-[#1a5d1a] text-sm sm:text-base">
                                    Rp {{ number_format($row['total_collected'], 0, ',', '.') }}
                                </span>
                                <span class="text-[11px] font-bold text-[#4caf50] bg-[#f1f8e9] px-2 py-0.5 rounded-full">
                                    {{ $row['percentage'] }}%
                                </span>
                            </div>
                        </div>

                        @if(! $isZero)
                            <div class="h-1.5 bg-[#eef5ec] rounded-full overflow-hidden mt-2">
                                <div class="h-full bg-gradient-to-r from-[#1a5d1a] to-[#4caf50] rounded-full" style="width: {{ min(100, $row['percentage']) }}%"></div>
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-center py-8 text-slate-400">Belum ada data relawan.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
