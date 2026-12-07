@extends('layouts.portal')

@section('title', 'Dashboard Relawan - DSRP')
@section('heading', 'Dashboard Capaian')
@section('subheading', 'Pantau capaian pribadi, target lembaga, dan peringkat relawan secara real-time.')

@section('header_actions')
    <a href="{{ route('portal.donations.create') }}" class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-4 py-2.5 rounded-xl shadow-sm">
        + Input Donasi Baru
    </a>
@endsection

@section('content')
@php
    $uStats = $summary['user_stats'];
    $gStats = $summary['global_stats'];
@endphp

<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
        <p class="text-xs font-semibold text-slate-500 uppercase">Capaian Pribadi</p>
        <p class="text-2xl font-bold text-emerald-700 mt-1">Rp {{ number_format($uStats['total_collected'], 0, ',', '.') }}</p>
        <p class="text-xs text-slate-500 mt-1">{{ $uStats['transaction_count'] }} transaksi tercatat</p>
    </div>
    <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
        <p class="text-xs font-semibold text-slate-500 uppercase">Persentase Target Pribadi</p>
        <p class="text-2xl font-bold text-amber-600 mt-1">{{ $uStats['percentage'] }}%</p>
        <p class="text-xs text-slate-500 mt-1">Target: Rp {{ number_format($uStats['target'], 0, ',', '.') }}</p>
    </div>
    <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
        <p class="text-xs font-semibold text-slate-500 uppercase">Peringkat Relawan</p>
        <p class="text-2xl font-bold text-slate-900 mt-1">#{{ $uStats['rank'] }}</p>
        <p class="text-xs text-slate-500 mt-1">Dari {{ $uStats['total_users'] }} pengguna aktif</p>
    </div>
</div>

<div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm mb-6">
    <div class="flex items-center justify-between mb-2">
        <h2 class="font-bold text-slate-800">Pencapaian Global DSRP</h2>
        <span class="text-sm font-bold text-emerald-700">{{ $gStats['percentage'] }}%</span>
    </div>
    <p class="text-sm text-slate-600 mb-3">
        Terkumpul <strong>Rp {{ number_format($gStats['total_collected'], 0, ',', '.') }}</strong>
        dari target Rp {{ number_format($gStats['target'], 0, ',', '.') }}
    </p>
    <div class="w-full h-3 bg-slate-100 rounded-full overflow-hidden">
        <div class="h-full bg-emerald-600 rounded-full" style="width: {{ min(100, $gStats['percentage']) }}%"></div>
    </div>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100">
        <h2 class="font-bold text-slate-800">Papan Peringkat Relawan (Leaderboard)</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                <tr>
                    <th class="px-4 py-3">Rank</th>
                    <th class="px-4 py-3">Nama Relawan</th>
                    <th class="px-4 py-3">Halaqah</th>
                    <th class="px-4 py-3 text-right">Capaian</th>
                    <th class="px-4 py-3 text-right">Target %</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($leaderboard as $row)
                    <tr class="{{ $row['user_id'] === auth()->id() ? 'bg-emerald-50/70 font-semibold' : '' }}">
                        <td class="px-4 py-3">#{{ $row['rank'] }}</td>
                        <td class="px-4 py-3">{{ $row['name'] }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $row['halaqah_name'] ?? '-' }}</td>
                        <td class="px-4 py-3 text-right">Rp {{ number_format($row['total_collected'], 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right">{{ $row['percentage'] }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
