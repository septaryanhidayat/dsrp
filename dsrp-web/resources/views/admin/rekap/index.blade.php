@extends('layouts.admin')

@section('title', 'Dashboard Admin & Rekap Donasi - DSRP')
@section('admin_title', 'Dashboard & Rekap Donasi')
@section('admin_subtitle', 'Monitoring real-time penghimpunan ZISWAF, verifikasi donasi, dan performa relawan')

@section('content')
@php
    $pctTotal = $globalTarget > 0 ? min(100, round(($globalTotal / $globalTarget) * 100, 1)) : 0;
    $pctTotalDisplay = $globalTarget > 0 ? round(($globalTotal / $globalTarget) * 100, 1) : 0;
    $pctRealDisplay = $globalTarget > 0 ? round(($realTotal / $globalTarget) * 100, 1) : 0;
@endphp

<div class="space-y-6">
    {{-- 1. 4 KPI Summary Cards (Pure DSRP Palette: Forest Green, Leaf Green, Orange) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-[#dce8d8] shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#1a5d1a]">Total Masuk</span>
                <span class="w-9 h-9 rounded-xl bg-[#f1f8e9] text-[#1a5d1a] flex items-center justify-center">
                    <i class="fas fa-wallet"></i>
                </span>
            </div>
            <div class="mt-3 text-xl sm:text-2xl font-extrabold text-[#1a5d1a]">
                Rp {{ number_format($globalTotal, 0, ',', '.') }}
            </div>
            <div class="mt-2 flex items-center gap-2 text-xs">
                <span class="px-2.5 py-0.5 rounded-full bg-[#e5f5d9] text-[#1a5d1a] font-bold">{{ $pctTotalDisplay }}%</span>
                <span class="text-slate-500">dari target lembaga</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-[#dce8d8] shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#3b8a23]">Dana Real (Verified)</span>
                <span class="w-9 h-9 rounded-xl bg-[#eefae6] text-[#4caf50] flex items-center justify-center">
                    <i class="fas fa-check-double"></i>
                </span>
            </div>
            <div class="mt-3 text-xl sm:text-2xl font-extrabold text-[#2e7d32]">
                Rp {{ number_format($realTotal, 0, ',', '.') }}
            </div>
            <div class="mt-2 flex items-center gap-2 text-xs">
                <span class="px-2.5 py-0.5 rounded-full bg-[#dcf5d4] text-[#2e7d32] font-bold">{{ $pctRealDisplay }}%</span>
                <span class="text-slate-500">terverifikasi cair</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-[#ffe0b2] shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#e65100]">Menunggu (Pending)</span>
                <span class="w-9 h-9 rounded-xl bg-[#fff3e0] text-[#ff8a00] flex items-center justify-center">
                    <i class="fas fa-clock"></i>
                </span>
            </div>
            <div class="mt-3 text-xl sm:text-2xl font-extrabold text-[#e65100]">
                Rp {{ number_format($pendingTotal, 0, ',', '.') }}
            </div>
            <div class="mt-2 flex items-center gap-2 text-xs">
                <span class="px-2.5 py-0.5 rounded-full bg-[#fff3e0] text-[#e65100] font-bold">{{ $pendingDonations->count() }} antrean</span>
                <span class="text-slate-500">menunggu cek bukti</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-[#dce8d8] shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#1a5d1a]">Status Relawan</span>
                <span class="w-9 h-9 rounded-xl bg-[#f1f8e9] text-[#4caf50] flex items-center justify-center">
                    <i class="fas fa-users"></i>
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-3">
                <span class="text-2xl font-extrabold text-[#1a5d1a]">{{ $activeVolunteers->count() }}</span>
                <span class="text-xs font-bold text-[#4caf50]">Aktif</span>
                <span class="text-slate-300">/</span>
                <span class="text-lg font-extrabold text-[#ff8a00]">{{ $inactiveVolunteers->count() }}</span>
                <span class="text-xs font-semibold text-slate-500">Belum setor</span>
            </div>
            <div class="mt-2 text-xs text-slate-500">
                <a href="{{ route('portal.pembina.pdf') }}" target="_blank" class="font-bold text-[#1a5d1a] hover:text-[#4caf50]">
                    <i class="fas fa-file-pdf mr-1"></i> Unduh Rekap Lengkap PDF
                </a>
            </div>
        </div>
    </div>

    {{-- 2. PROGRESS PENGHIMPUNAN Bar Card --}}
    <div class="bg-white rounded-2xl p-5 sm:p-6 border border-[#dce8d8] shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <div>
                <h2 class="text-sm sm:text-base font-extrabold text-[#1a5d1a] tracking-wide">PROGRESS PENGHIMPUNAN</h2>
                <p class="text-xs text-slate-500">Target Global Lembaga: <strong class="text-slate-700">Rp {{ number_format($globalTarget, 0, ',', '.') }}</strong></p>
            </div>
            <span class="px-3 py-1 rounded-full bg-gradient-to-r from-[#1a5d1a] to-[#4caf50] text-white text-xs font-extrabold">
                {{ $pctTotalDisplay }}% Tercapai
            </span>
        </div>
        <div class="h-3.5 bg-[#eef5ec] rounded-full overflow-hidden shadow-inner">
            <div class="h-full bg-gradient-to-r from-[#1a5d1a] via-[#4caf50] to-[#7ed321] rounded-full transition-all duration-700"
                 style="width: {{ $pctTotal }}%"></div>
        </div>
    </div>

    {{-- 3. Tren Harian Chart + Statistik Jenis Donasi --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 bg-white rounded-2xl p-5 sm:p-6 border border-[#dce8d8] shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <div>
                    <h3 class="font-extrabold text-[#1a5d1a] text-sm sm:text-base">Tren Penghimpunan Harian</h3>
                    <p class="text-xs text-slate-500">Grafik total donasi harian berdasarkan bulan terpilih</p>
                </div>
                <form method="GET" action="{{ route('admin.rekap.index') }}" id="chartMonthForm">
                    @foreach(request()->except('c_month') as $k => $v)
                        @if(is_scalar($v))
                            <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                        @endif
                    @endforeach
                    <select name="c_month" onchange="document.getElementById('chartMonthForm').submit()"
                            class="rounded-xl border border-[#cde0c8] px-3 py-2 text-xs font-bold text-[#1a5d1a] bg-[#f8faf7]">
                        @foreach($monthOptions as $mo)
                            <option value="{{ $mo['value'] }}" @selected($selectedMonth === $mo['value'])>{{ $mo['label'] }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
            <div class="h-64">
                <canvas id="dailyChart"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-[#dce8d8] shadow-xs">
            <h3 class="font-extrabold text-[#1a5d1a] text-sm sm:text-base mb-1">Statistik Jenis Donasi</h3>
            <p class="text-xs text-slate-500 mb-4">Sebaran donasi per program &amp; paket</p>
            <div class="max-h-64 overflow-y-auto pr-1 space-y-3.5">
                @forelse($programStats as $ps)
                    @php $share = $globalTotal > 0 ? round(($ps->total / $globalTotal) * 100, 1) : 0; @endphp
                    <div>
                        <div class="flex justify-between items-baseline text-xs font-bold text-slate-700 mb-1 gap-2">
                            <span class="truncate">{{ $ps->item_name }} <span class="font-normal text-slate-400">({{ $ps->qty }}x)</span></span>
                            <span class="whitespace-nowrap">
                                <span class="text-[#1a5d1a]">Rp {{ number_format($ps->total, 0, ',', '.') }}</span>
                                <small class="text-slate-400 font-normal">({{ $share }}%)</small>
                            </span>
                        </div>
                        <div class="h-2 bg-[#eef5ec] rounded-full overflow-hidden">
                            <div class="h-full bg-gradient-to-r from-[#4caf50] to-[#7ed321] rounded-full" style="width: {{ min(100, $share) }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 py-8 text-center">Belum ada data donasi.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- 4. Konfirmasi Dana Pending --}}
    <div class="bg-white rounded-2xl border border-[#ffe0b2] overflow-hidden shadow-xs">
        <div class="px-5 py-3.5 bg-[#fff8ed] border-b border-[#ffe0b2] text-[#e65100] font-extrabold text-sm flex items-center justify-between">
            <span><i class="fas fa-clock mr-1.5 text-[#ff8a00]"></i> Antrean Konfirmasi Dana Pending ({{ $pendingDonations->count() }})</span>
            <span class="text-xs font-bold text-[#ff8a00]">Perlu Verifikasi</span>
        </div>
        <div class="overflow-x-auto max-h-72 overflow-y-auto">
            <table class="w-full min-w-[620px] border-collapse text-left text-xs sm:text-sm">
                <thead class="bg-[#fcfdfb] border-b border-slate-200 text-slate-500 text-xs">
                    <tr>
                        <th class="p-3">Tanggal</th>
                        <th class="p-3">Relawan</th>
                        <th class="p-3">Donatur</th>
                        <th class="p-3">Nominal</th>
                        <th class="p-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($pendingDonations as $pl)
                        <tr class="hover:bg-[#f8faf7]">
                            <td class="p-3 whitespace-nowrap">{{ $pl->donation_date->format('d M Y') }}</td>
                            <td class="p-3 font-medium">{{ $pl->user?->name ?? $pl->relawan_name_snapshot ?? 'Publik Web' }}</td>
                            <td class="p-3 font-semibold text-slate-800">{{ $pl->donor_name }}</td>
                            <td class="p-3 font-extrabold text-[#e65100] whitespace-nowrap">Rp {{ number_format($pl->total_amount, 0, ',', '.') }}</td>
                            <td class="p-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    @if($pl->proof_image_url)
                                        <button type="button" title="Lihat Bukti"
                                                data-dsrp-popup="1"
                                                data-popup-title="Bukti Transfer ({{ $pl->invoice_number }})"
                                                data-popup-msg="Donatur: {{ $pl->donor_name }} — Rp {{ number_format($pl->total_amount, 0, ',', '.') }}"
                                                data-popup-img="{{ $pl->proof_image_url }}"
                                                class="px-2.5 py-1 rounded-lg bg-[#64b620] hover:bg-[#529a19] text-white text-[11px] font-bold cursor-pointer">
                                            <i class="fas fa-image"></i> Bukti
                                        </button>
                                    @endif
                                    @if($geminiEnabled && $pl->proof_image_path)
                                        <form method="POST" action="{{ route('admin.rekap.analyze-proof', $pl) }}"
                                              data-ai-loader="1"
                                              data-ai-title="Membaca Foto Bukti Transfer..."
                                              data-ai-desc="Mohon tunggu sebentar, sistem sedang memeriksa nominal, tanggal, dan bank pengirim dari bukti transfer."
                                              data-ai-seconds="15"
                                              class="inline">
                                            @csrf
                                            <button type="submit" title="Cek Bukti Otomatis" class="px-2.5 py-1 rounded-lg bg-[#fff3e0] text-[#e65100] border border-[#ffcc80] text-[11px] font-bold cursor-pointer">
                                                <i class="fas fa-robot"></i>
                                            </button>
                                        </form>
                                    @endif
                                    <a href="{{ route('portal.donations.edit', [$pl, 'admin_edit' => 1]) }}"
                                       class="px-2.5 py-1 rounded-lg bg-[#ff8a00] hover:bg-[#e67800] text-white text-[11px] font-bold">Proses</a>
                                    <form method="POST" action="{{ route('admin.rekap.verify', $pl) }}" class="inline">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="verification_status" value="verified">
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-[#4caf50] hover:bg-[#3d9441] text-white text-[11px] font-bold cursor-pointer">Verifikasi</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.rekap.verify', $pl) }}" class="inline" onsubmit="return confirm('Tolak laporan donasi ini?')">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="verification_status" value="rejected">
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-red-600 hover:bg-red-700 text-white text-[11px] font-bold cursor-pointer">Tolak</button>
                                    </form>
                                    <a href="{{ route('portal.invoice', $pl) }}" target="_blank"
                                       class="px-2.5 py-1 rounded-lg bg-[#1a5d1a] hover:bg-[#134616] text-white text-[11px] font-bold">
                                        <i class="fas fa-file-pdf"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-6 text-center text-slate-400">Tidak ada dana pending saat ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- 5. Status Relawan Accordion + Peringkat Terbaik --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-[#dce8d8] overflow-hidden shadow-xs">
            <div class="px-5 py-3.5 bg-[#f8faf7] border-b border-[#e5efe2] flex items-center justify-between font-extrabold text-sm text-[#1a5d1a]">
                <span><i class="fas fa-user-check mr-1.5 text-[#4caf50]"></i> Keaktifan Relawan</span>
                <span class="text-xs font-semibold text-slate-500">Total {{ $activeVolunteers->count() + $inactiveVolunteers->count() }}</span>
            </div>
            <div class="p-5 space-y-3">
                <details class="dsrp-acc rounded-xl border border-[#dce8d8] overflow-hidden">
                    <summary class="px-4 py-2.5 bg-[#f1f8e9] text-xs font-extrabold text-[#1a5d1a] cursor-pointer flex justify-between items-center">
                        <span>Relawan Aktif ({{ $activeVolunteers->count() }})</span>
                        <i class="fas fa-chevron-down text-[10px]"></i>
                    </summary>
                    <div class="p-3 bg-white max-h-48 overflow-y-auto text-xs space-y-1 text-slate-600">
                        @forelse($activeVolunteers as $v)
                            <div class="flex justify-between py-0.5">
                                <span>{{ $v['name'] }}</span>
                                <strong class="text-[#1a5d1a]">Rp {{ number_format($v['total_collected'], 0, ',', '.') }}</strong>
                            </div>
                        @empty
                            <div class="text-slate-400">Belum ada relawan aktif.</div>
                        @endforelse
                    </div>
                </details>
                <details class="dsrp-acc rounded-xl border border-[#ffe0b2] overflow-hidden">
                    <summary class="px-4 py-2.5 bg-[#fff8ed] text-xs font-extrabold text-[#e65100] cursor-pointer flex justify-between items-center">
                        <span>Relawan Belum Menyetor ({{ $inactiveVolunteers->count() }})</span>
                        <i class="fas fa-chevron-down text-[10px]"></i>
                    </summary>
                    <div class="p-3 bg-white max-h-48 overflow-y-auto text-xs space-y-1 text-slate-600">
                        @forelse($inactiveVolunteers as $v)
                            <div>- {{ $v['name'] }}</div>
                        @empty
                            <div class="text-slate-400">Semua relawan sudah memiliki capaian!</div>
                        @endforelse
                    </div>
                </details>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-[#dce8d8] shadow-xs max-h-[360px] overflow-y-auto">
            <h3 class="font-extrabold text-[#1a5d1a] text-sm sm:text-base mb-3 flex items-center gap-2">
                <i class="fas fa-trophy text-[#ff8a00]"></i> Peringkat Terbaik
            </h3>
            <div class="divide-y divide-slate-100">
                @forelse($leaderboard->where('total_collected', '>', 0)->take(50) as $row)
                    <div class="flex items-center gap-3 py-2.5">
                        <div class="w-9 h-9 rounded-full flex items-center justify-center font-extrabold text-xs {{ $row['rank'] <= 3 ? 'bg-[#fff3e0] text-[#e65100] border border-[#ffcc80]' : 'bg-[#f1f8e9] text-[#1a5d1a]' }}">
                            #{{ $row['rank'] }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="font-bold text-sm text-slate-800 truncate">{{ $row['name'] }}</div>
                            <div class="text-xs font-bold text-[#4caf50]">Rp {{ number_format($row['total_collected'], 0, ',', '.') }}</div>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 py-6 text-center">Belum ada transaksi terverifikasi.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- 6. Rekap Laporan Table & Filter --}}
    <div class="bg-white rounded-2xl border border-[#dce8d8] overflow-hidden shadow-xs">
        <div class="px-5 py-4 bg-[#f8faf7] border-b border-[#e5efe2] flex flex-wrap items-center justify-between gap-3">
            <span class="font-extrabold text-sm text-[#1a5d1a]">
                <i class="fas fa-file-invoice-dollar mr-1.5 text-[#4caf50]"></i> Rekap Laporan Transaksi
            </span>
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="bg-[#f1f8e9] text-[#1a5d1a] text-xs font-extrabold px-3 py-1.5 rounded-xl border border-[#a5d67a]">
                    Total Filter: Rp {{ number_format($filteredTotal, 0, ',', '.') }}
                </span>
                <a href="{{ route('admin.rekap.export-csv', request()->query()) }}"
                   class="inline-flex items-center gap-1.5 bg-[#1a5d1a] hover:bg-[#134616] text-white px-4 py-2 rounded-xl text-xs font-bold shadow-xs transition">
                    <i class="fas fa-file-csv"></i> Download CSV
                </a>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.rekap.index') }}" class="p-4 border-b border-slate-200 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 text-xs">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari donatur / invoice..."
                   class="rounded-xl border border-slate-200 px-3 py-2 focus:border-[#4caf50] focus:outline-none">
            <select name="user_id" class="rounded-xl border border-slate-200 px-3 py-2 bg-white">
                <option value="">-- Relawan --</option>
                @foreach($relawans as $r)
                    <option value="{{ $r->id }}" @selected(request('user_id') == $r->id)>{{ $r->name }}</option>
                @endforeach
            </select>
            <select name="package" class="rounded-xl border border-slate-200 px-3 py-2 bg-white">
                <option value="">-- Jenis Donasi --</option>
                @foreach($packages as $pkg)
                    <option value="{{ $pkg }}" @selected(request('package') === $pkg)>{{ $pkg }}</option>
                @endforeach
            </select>
            <select name="sumber" class="rounded-xl border border-slate-200 px-3 py-2 bg-white">
                <option value="">-- Sumber --</option>
                @foreach(['SDM', 'Wali Siswa', 'Eksternal', 'Publik Web'] as $s)
                    <option value="{{ $s }}" @selected(request('sumber') === $s)>{{ $s }}</option>
                @endforeach
            </select>
            <select name="channel" class="rounded-xl border border-slate-200 px-3 py-2 bg-white">
                <option value="">-- Tujuan --</option>
                @foreach($channels as $ch)
                    <option value="{{ $ch }}" @selected(request('channel') === $ch)>{{ $ch }}</option>
                @endforeach
            </select>
            <select name="status" class="rounded-xl border border-[#ffcc80] px-3 py-2 bg-[#fff8ed] text-[#e65100] font-bold">
                <option value="">Semua Status</option>
                <option value="verified" @selected(request('status') === 'verified')>Verified</option>
                <option value="pending" @selected(request('status') === 'pending')>Pending</option>
                <option value="rejected" @selected(request('status') === 'rejected')>Rejected</option>
            </select>
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="rounded-xl border border-slate-200 px-3 py-2" title="Dari tanggal">
            <div class="flex gap-2">
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="flex-1 rounded-xl border border-slate-200 px-3 py-2" title="Sampai tanggal">
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#1a5d1a] hover:bg-[#134616] text-white font-bold cursor-pointer">
                    <i class="fas fa-search"></i>
                </button>
                <a href="{{ route('admin.rekap.index') }}" class="px-3 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 font-bold flex items-center">Reset</a>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[780px] border-collapse text-left text-xs sm:text-sm">
                <thead class="bg-[#f8faf7] border-b border-slate-200 text-slate-500 text-xs">
                    <tr>
                        <th class="p-3">Waktu Input</th>
                        <th class="p-3">Relawan / Donatur</th>
                        <th class="p-3">Detail</th>
                        <th class="p-3">Sumber / Tujuan</th>
                        <th class="p-3">Total</th>
                        <th class="p-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($donations as $d)
                        <tr class="hover:bg-[#f8faf7]">
                            <td class="p-3 text-xs whitespace-nowrap">
                                <strong class="text-slate-800">{{ $d->donation_date->format('d/m/Y') }}</strong><br>
                                <span class="text-slate-400">{{ optional($d->input_at ?? $d->created_at)->format('H:i') }} WIB</span><br>
                                <span class="text-[10px] text-slate-400">{{ $d->invoice_number }}</span>
                            </td>
                            <td class="p-3 text-xs">
                                <strong class="text-slate-800">{{ $d->user?->name ?? $d->relawan_name_snapshot ?? 'Publik Web' }}</strong><br>
                                <span class="text-slate-500">Dari: {{ $d->donor_name }}</span>
                                @if($d->ai_ocr_result)
                                    <div class="mt-0.5 text-[10px] font-bold {{ ($d->ai_ocr_result['amount_matches'] ?? false) ? 'text-[#2e7d32]' : 'text-[#ff8a00]' }}">
                                        AI OCR: Rp {{ number_format((int) ($d->ai_ocr_result['detected_amount'] ?? 0), 0, ',', '.') }}
                                    </div>
                                @endif
                            </td>
                            <td class="p-3 text-xs">
                                <ul class="list-disc pl-4 space-y-0.5 text-slate-700 m-0">
                                    @foreach($d->items as $item)
                                        <li>{{ $item->item_name }} ({{ $item->qty }})</li>
                                    @endforeach
                                </ul>
                            </td>
                            <td class="p-3 text-xs">
                                <div class="text-slate-600">Src: {{ $d->sumber_donasi ?: '-' }}</div>
                                <div class="font-bold text-[#1a5d1a]">Via: {{ $d->payment_channel_name }}</div>
                                <span class="inline-block mt-0.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $d->verification_status === 'verified' ? 'bg-[#f1f8e9] text-[#1a5d1a]' : ($d->verification_status === 'pending' ? 'bg-[#fff3e0] text-[#e65100]' : 'bg-red-50 text-red-600') }}">
                                    {{ ucfirst($d->verification_status) }}
                                </span>
                            </td>
                            <td class="p-3 font-extrabold text-[#1a5d1a] whitespace-nowrap">
                                Rp {{ number_format($d->total_amount, 0, ',', '.') }}
                            </td>
                            <td class="p-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('portal.donations.edit', [$d, 'admin_edit' => 1]) }}" title="Edit"
                                       class="px-2 py-1.5 rounded-lg bg-[#ff8a00] hover:bg-[#e67800] text-white text-[11px] font-bold"><i class="fas fa-edit"></i></a>
                                    @if($d->verification_status !== 'verified')
                                        <form method="POST" action="{{ route('admin.rekap.verify', $d) }}" class="inline">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="verification_status" value="verified">
                                            <button type="submit" title="Verifikasi" class="px-2 py-1.5 rounded-lg bg-[#4caf50] hover:bg-[#3d9441] text-white text-[11px] font-bold cursor-pointer"><i class="fas fa-check"></i></button>
                                        </form>
                                    @endif
                                    @if($d->verification_status !== 'rejected')
                                        <form method="POST" action="{{ route('admin.rekap.verify', $d) }}" class="inline" onsubmit="return confirm('Tolak transaksi {{ $d->invoice_number }} ini?')">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="verification_status" value="rejected">
                                            <button type="submit" title="Tolak" class="px-2 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-[11px] font-bold cursor-pointer"><i class="fas fa-ban"></i></button>
                                        </form>
                                    @endif
                                    @if($geminiEnabled && $d->proof_image_path)
                                        <form method="POST" action="{{ route('admin.rekap.analyze-proof', $d) }}" class="inline">
                                            @csrf
                                            <button type="submit" title="Cek AI" class="px-2 py-1.5 rounded-lg bg-[#fff3e0] text-[#e65100] border border-[#ffcc80] text-[11px] font-bold cursor-pointer"><i class="fas fa-robot"></i></button>
                                        </form>
                                    @endif
                                    @if($d->proof_image_url)
                                        <button type="button" title="Lihat Bukti"
                                                data-dsrp-popup="1"
                                                data-popup-title="Bukti Transfer ({{ $d->invoice_number }})"
                                                data-popup-msg="Donatur: {{ $d->donor_name }} — Rp {{ number_format($d->total_amount, 0, ',', '.') }}"
                                                data-popup-img="{{ $d->proof_image_url }}"
                                                class="px-2 py-1.5 rounded-lg bg-[#64b620] hover:bg-[#529a19] text-white text-[11px] font-bold cursor-pointer"><i class="fas fa-image"></i></button>
                                    @endif
                                    <a href="{{ route('portal.invoice', $d) }}" target="_blank" title="Invoice PDF"
                                       class="px-2 py-1.5 rounded-lg bg-[#1a5d1a] hover:bg-[#134616] text-white text-[11px] font-bold"><i class="fas fa-file-pdf"></i></a>
                                    <form method="POST" action="{{ route('admin.rekap.destroy', $d) }}" class="inline" onsubmit="return confirm('Hapus transaksi ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" title="Hapus" class="px-2 py-1.5 rounded-lg bg-red-600 hover:bg-red-700 text-white text-[11px] font-bold cursor-pointer"><i class="fas fa-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-8 text-center text-slate-400">Data tidak ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>{{ $donations->links() }}</div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const el = document.getElementById('dailyChart');
    if (!el || typeof Chart === 'undefined') return;
    new Chart(el.getContext('2d'), {
        type: 'bar',
        data: {
            labels: @json($dailyChartLabels),
            datasets: [{
                label: 'Donasi',
                data: @json($dailyChartValues),
                backgroundColor: '#4caf50',
                hoverBackgroundColor: '#1a5d1a',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true } },
            plugins: { legend: { display: false } }
        }
    });
});
</script>
@endpush
@endsection
