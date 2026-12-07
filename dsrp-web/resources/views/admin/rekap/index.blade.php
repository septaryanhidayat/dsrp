@extends('layouts.portal')

@section('title', 'Dashboard Admin & Rekap Donasi - DSRP')

@section('content')
@php
    $pctTotal = $globalTarget > 0 ? min(100, round(($globalTotal / $globalTarget) * 100, 1)) : 0;
    $pctTotalDisplay = $globalTarget > 0 ? round(($globalTotal / $globalTarget) * 100, 1) : 0;
    $pctRealDisplay = $globalTarget > 0 ? round(($realTotal / $globalTarget) * 100, 1) : 0;
@endphp

<div class="space-y-6">
    {{-- 1. PROGRESS PENGHIMPUNAN (matching 9. Dashboard Admin 1.png) --}}
    <div class="bg-white rounded-[20px] p-5 sm:p-8 shadow-[0_10px_30px_rgba(0,0,0,0.05)] border border-slate-100">
        <div class="text-center font-extrabold text-slate-600 text-sm sm:text-base mb-3 tracking-wide">
            PROGRESS PENGHIMPUNAN
        </div>
        <div class="h-4 bg-slate-100 rounded-full overflow-hidden mb-5 shadow-inner">
            <div class="h-full dsrp-grad rounded-full transition-all duration-700" style="width: {{ $pctTotal }}%"></div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-center">
            <div class="bg-[#f1f8e9] p-4 rounded-2xl border border-[#c5e1a5]">
                <small class="block text-[11px] font-bold uppercase text-[#558b2f]">Total Masuk</small>
                <div class="text-xl sm:text-2xl font-extrabold text-[#33691e] mt-1">
                    Rp {{ number_format($globalTotal, 0, ',', '.') }}
                </div>
                <span class="inline-block mt-1 text-xs bg-[#dcfce7] text-[#166534] px-2.5 py-0.5 rounded-full font-bold">
                    {{ $pctTotalDisplay }}%
                </span>
            </div>

            <div class="bg-[#fff3e0] p-4 rounded-2xl border border-[#ffe0b2]">
                <small class="block text-[11px] font-bold uppercase text-[#ef6c00]">Menunggu (Pending)</small>
                <div class="text-xl sm:text-2xl font-extrabold text-[#e65100] mt-1">
                    Rp {{ number_format($pendingTotal, 0, ',', '.') }}
                </div>
                <span class="inline-block mt-1 text-xs text-[#ef6c00] font-semibold">(Belum Cair)</span>
            </div>

            <div class="bg-[#e0f2f1] p-4 rounded-2xl border border-[#b2dfdb]">
                <small class="block text-[11px] font-bold uppercase text-[#00695c]">Dana Real (Diterima)</small>
                <div class="text-xl sm:text-2xl font-extrabold text-[#004d40] mt-1">
                    Rp {{ number_format($realTotal, 0, ',', '.') }}
                </div>
                <span class="inline-block mt-1 text-xs bg-[#ccfbf1] text-[#0f766e] px-2.5 py-0.5 rounded-full font-bold">
                    {{ $pctRealDisplay }}%
                </span>
            </div>
        </div>
    </div>

    {{-- 2. Konfirmasi Dana Pending --}}
    <div class="bg-white rounded-[15px] border border-slate-200 overflow-hidden shadow-xs">
        <div class="px-5 py-3.5 bg-[#fff3e0] border-b border-[#ffe0b2] text-[#e65100] font-bold text-sm flex items-center justify-between">
            <span><i class="fas fa-clock mr-1.5"></i> Konfirmasi Dana Pending ({{ $pendingDonations->count() }})</span>
        </div>
        <div class="overflow-x-auto max-h-72 overflow-y-auto">
            <table class="w-full min-w-[600px] border-collapse text-left text-xs sm:text-sm">
                <thead class="bg-[#f9f9f9] border-b-2 border-slate-100 text-slate-500 text-xs">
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
                        <tr class="hover:bg-slate-50">
                            <td class="p-3 whitespace-nowrap">{{ $pl->donation_date->format('d M Y') }}</td>
                            <td class="p-3 font-medium">{{ $pl->user?->name ?? $pl->relawan_name_snapshot ?? 'Publik Web' }}</td>
                            <td class="p-3 font-semibold text-slate-800">{{ $pl->donor_name }}</td>
                            <td class="p-3 font-bold text-[#e65100] whitespace-nowrap">Rp {{ number_format($pl->total_amount, 0, ',', '.') }}</td>
                            <td class="p-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('portal.donations.edit', [$pl, 'admin_edit' => 1]) }}"
                                       class="px-2.5 py-1 rounded bg-[#ff9800] text-white text-[11px] font-bold">Proses</a>
                                    <form method="POST" action="{{ route('admin.rekap.verify', $pl) }}" class="inline">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="verification_status" value="verified">
                                        <button type="submit" class="px-2.5 py-1 rounded bg-[#8bc34a] text-white text-[11px] font-bold cursor-pointer">Verifikasi</button>
                                    </form>
                                    <a href="{{ route('portal.invoice', $pl) }}" target="_blank"
                                       class="px-2.5 py-1 rounded bg-[#1a5d1a] text-white text-[11px] font-bold">
                                        <i class="fas fa-file-pdf"></i> Invoice
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-6 text-center text-slate-400">Tidak ada dana pending.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- 3. Status Relawan + Peringkat Terbaik --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-[15px] border border-slate-200 overflow-hidden shadow-xs">
            <div class="px-5 py-3.5 bg-[#fafafa] border-b border-slate-200 flex items-center justify-between font-bold text-sm text-slate-700">
                <span><i class="fas fa-users mr-1.5"></i> Status Relawan</span>
                <a href="{{ route('portal.pembina.pdf') }}" target="_blank"
                   class="px-3 py-1 rounded bg-[#1a5d1a] text-white text-[11px] font-bold">
                    <i class="fas fa-file-pdf mr-1"></i> PDF Lengkap
                </a>
            </div>
            <div class="grid grid-cols-2 gap-3 p-5">
                <div class="bg-[#f0fdf4] p-4 rounded-xl border border-[#bbf7d0] text-center">
                    <span class="text-[11px] font-bold text-[#166534]">AKTIF</span>
                    <div class="text-2xl font-extrabold text-[#15803d] mt-1">{{ $activeVolunteers->count() }}</div>
                </div>
                <div class="bg-[#fef2f2] p-4 rounded-xl border border-[#fecaca] text-center">
                    <span class="text-[11px] font-bold text-[#991b1b]">NON-AKTIF</span>
                    <div class="text-2xl font-extrabold text-[#b91c1c] mt-1">{{ $inactiveVolunteers->count() }}</div>
                </div>
            </div>
            <div class="px-5 pb-5 space-y-2.5">
                <details class="dsrp-acc rounded-lg border border-slate-200 overflow-hidden">
                    <summary class="px-4 py-2.5 bg-[#f9f9f9] text-xs font-bold text-slate-700 cursor-pointer flex justify-between items-center">
                        <span>Lihat Daftar Aktif ({{ $activeVolunteers->count() }})</span>
                        <i class="fas fa-chevron-down text-[10px]"></i>
                    </summary>
                    <div class="p-3 bg-white max-h-48 overflow-y-auto text-xs space-y-1 text-slate-600">
                        @forelse($activeVolunteers as $v)
                            <div>- {{ $v['name'] }} (Rp {{ number_format($v['total_collected'], 0, ',', '.') }})</div>
                        @empty
                            <div class="text-slate-400">Belum ada relawan aktif.</div>
                        @endforelse
                    </div>
                </details>
                <details class="dsrp-acc rounded-lg border border-slate-200 overflow-hidden">
                    <summary class="px-4 py-2.5 bg-[#f9f9f9] text-xs font-bold text-red-600 cursor-pointer flex justify-between items-center">
                        <span>Lihat Daftar Non-Aktif ({{ $inactiveVolunteers->count() }})</span>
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

        <div class="bg-white rounded-[20px] p-5 sm:p-6 border border-slate-200 shadow-xs max-h-[380px] overflow-y-auto">
            <h4 class="font-extrabold text-slate-800 text-sm sm:text-base mb-3">Peringkat Terbaik</h4>
            <div class="divide-y divide-slate-100">
                @forelse($leaderboard->where('total_collected', '>', 0)->take(50) as $row)
                    <div class="flex items-center gap-3 py-2.5">
                        <div class="w-10 text-center font-extrabold text-sm text-slate-700">#{{ $row['rank'] }}</div>
                        <div class="flex-1 min-w-0">
                            <div class="font-bold text-sm text-slate-800 truncate">{{ $row['name'] }}</div>
                            <div class="text-xs font-semibold text-[#689f38]">Rp {{ number_format($row['total_collected'], 0, ',', '.') }}</div>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 py-4 text-center">Belum ada transaksi terverifikasi.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- 4. Tren Harian Chart + Statistik Jenis Donasi (matching 9. Dashboard Admin 1.png) --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-[20px] p-5 sm:p-6 border border-slate-200 shadow-xs">
            <div class="flex items-center justify-between gap-3 mb-4">
                <h4 class="font-extrabold text-slate-800 text-sm sm:text-base">Tren Harian</h4>
                <form method="GET" action="{{ route('admin.rekap.index') }}" id="chartMonthForm">
                    @foreach(request()->except('c_month') as $k => $v)
                        @if(is_scalar($v))
                            <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                        @endif
                    @endforeach
                    <select name="c_month" onchange="document.getElementById('chartMonthForm').submit()"
                            class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white">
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

        <div class="bg-white rounded-[20px] p-5 sm:p-6 border border-slate-200 shadow-xs">
            <h4 class="font-extrabold text-slate-800 text-sm sm:text-base mb-4">Statistik Jenis Donasi</h4>
            <div class="max-h-72 overflow-y-auto pr-1 space-y-3.5">
                @forelse($programStats as $ps)
                    @php $share = $globalTotal > 0 ? round(($ps->total / $globalTotal) * 100, 1) : 0; @endphp
                    <div>
                        <div class="flex justify-between items-baseline text-xs font-bold text-slate-700 mb-1 gap-2">
                            <span class="truncate">{{ $ps->item_name }} <span class="font-normal text-slate-400">({{ $ps->qty }}x)</span></span>
                            <span class="whitespace-nowrap">
                                <span class="text-[#689f38]">Rp {{ number_format($ps->total, 0, ',', '.') }}</span>
                                <small class="text-slate-400 font-normal">({{ $share }}%)</small>
                            </span>
                        </div>
                        <div class="h-1.5 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full dsrp-grad rounded-full" style="width: {{ min(100, $share) }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Belum ada data.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- 5. Rekap Laporan Table & Filter --}}
    <div class="bg-white rounded-[15px] border border-slate-200 overflow-hidden shadow-xs">
        <div class="px-5 py-4 bg-[#fafafa] border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <span class="font-bold text-sm text-slate-800">
                <i class="fas fa-file-invoice-dollar mr-1.5 text-[#689f38]"></i> Rekap Laporan
            </span>
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="bg-[#f1f8e9] text-[#689f38] text-xs font-bold px-3 py-1.5 rounded-lg border border-[#8bc34a]">
                    Total Filter: Rp {{ number_format($filteredTotal, 0, ',', '.') }}
                </span>
                <a href="{{ route('admin.rekap.export-csv', request()->query()) }}"
                   class="inline-flex items-center gap-1.5 bg-[#059669] hover:bg-emerald-700 text-white px-4 py-2 rounded-lg text-xs font-bold shadow-xs">
                    <i class="fas fa-file-csv"></i> Download CSV
                </a>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.rekap.index') }}" class="p-4 border-b border-slate-200 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 text-xs">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari donatur / invoice..."
                   class="rounded-lg border border-slate-200 px-3 py-2">
            <select name="user_id" class="rounded-lg border border-slate-200 px-3 py-2">
                <option value="">-- Relawan --</option>
                @foreach($relawans as $r)
                    <option value="{{ $r->id }}" @selected(request('user_id') == $r->id)>{{ $r->name }}</option>
                @endforeach
            </select>
            <select name="package" class="rounded-lg border border-slate-200 px-3 py-2">
                <option value="">-- Jenis Donasi --</option>
                @foreach($packages as $pkg)
                    <option value="{{ $pkg }}" @selected(request('package') === $pkg)>{{ $pkg }}</option>
                @endforeach
            </select>
            <select name="sumber" class="rounded-lg border border-slate-200 px-3 py-2">
                <option value="">-- Sumber --</option>
                @foreach(['SDM', 'Wali Siswa', 'Eksternal', 'Publik Web'] as $s)
                    <option value="{{ $s }}" @selected(request('sumber') === $s)>{{ $s }}</option>
                @endforeach
            </select>
            <select name="channel" class="rounded-lg border border-slate-200 px-3 py-2">
                <option value="">-- Tujuan --</option>
                @foreach($channels as $ch)
                    <option value="{{ $ch }}" @selected(request('channel') === $ch)>{{ $ch }}</option>
                @endforeach
            </select>
            <select name="status" class="rounded-lg border border-slate-200 px-3 py-2 bg-[#fff3e0] text-[#e65100] font-semibold">
                <option value="">Semua Status</option>
                <option value="verified" @selected(request('status') === 'verified')>Verified</option>
                <option value="pending" @selected(request('status') === 'pending')>Pending</option>
                <option value="rejected" @selected(request('status') === 'rejected')>Rejected</option>
            </select>
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="rounded-lg border border-slate-200 px-3 py-2" title="Dari tanggal">
            <div class="flex gap-2">
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="flex-1 rounded-lg border border-slate-200 px-3 py-2" title="Sampai tanggal">
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#333333] hover:bg-black text-white font-bold cursor-pointer">
                    <i class="fas fa-search"></i>
                </button>
                <a href="{{ route('admin.rekap.index') }}" class="px-3 py-2 rounded-lg border border-slate-200 text-slate-500 font-bold flex items-center">Reset</a>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[780px] border-collapse text-left text-xs sm:text-sm">
                <thead class="bg-[#f9f9f9] border-b-2 border-slate-200 text-slate-500 text-xs">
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
                        <tr class="hover:bg-slate-50/70">
                            <td class="p-3 text-xs whitespace-nowrap">
                                <strong class="text-slate-800">{{ $d->donation_date->format('d/m/Y') }}</strong><br>
                                <span class="text-slate-400">{{ optional($d->input_at ?? $d->created_at)->format('H:i') }} WIB</span><br>
                                <span class="text-[10px] text-slate-400">{{ $d->invoice_number }}</span>
                            </td>
                            <td class="p-3 text-xs">
                                <strong class="text-slate-800">{{ $d->user?->name ?? $d->relawan_name_snapshot ?? 'Publik Web' }}</strong><br>
                                <span class="text-slate-500">Dari: {{ $d->donor_name }}</span>
                                @if($d->ai_ocr_result)
                                    <div class="mt-0.5 text-[10px] font-bold {{ ($d->ai_ocr_result['amount_matches'] ?? false) ? 'text-[#689f38]' : 'text-[#ff9800]' }}">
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
                                <div class="font-bold text-[#689f38]">Via: {{ $d->payment_channel_name }}</div>
                                <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full text-[10px] font-bold {{ $d->verification_status === 'verified' ? 'bg-[#f1f8e9] text-[#33691e]' : ($d->verification_status === 'pending' ? 'bg-[#fff3e0] text-[#e65100]' : 'bg-red-50 text-red-600') }}">
                                    {{ ucfirst($d->verification_status) }}
                                </span>
                            </td>
                            <td class="p-3 font-extrabold text-[#689f38] whitespace-nowrap">
                                Rp {{ number_format($d->total_amount, 0, ',', '.') }}
                            </td>
                            <td class="p-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('portal.donations.edit', [$d, 'admin_edit' => 1]) }}" title="Edit"
                                       class="px-2 py-1.5 rounded bg-[#ff9800] text-white text-[11px] font-bold"><i class="fas fa-edit"></i></a>
                                    @if($d->verification_status !== 'verified')
                                        <form method="POST" action="{{ route('admin.rekap.verify', $d) }}" class="inline">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="verification_status" value="verified">
                                            <button type="submit" title="Verifikasi" class="px-2 py-1.5 rounded bg-[#8bc34a] text-white text-[11px] font-bold cursor-pointer"><i class="fas fa-check"></i></button>
                                        </form>
                                    @endif
                                    @if($geminiEnabled && $d->proof_image_path)
                                        <form method="POST" action="{{ route('admin.rekap.analyze-proof', $d) }}" class="inline">
                                            @csrf
                                            <button type="submit" title="Cek AI" class="px-2 py-1.5 rounded bg-amber-500 text-white text-[11px] font-bold cursor-pointer"><i class="fas fa-robot"></i></button>
                                        </form>
                                    @endif
                                    @if($d->proof_image_url)
                                        <button type="button" title="Lihat Bukti"
                                                onclick="dsrpPopup('Bukti Transfer', 'Donatur: {{ addslashes($d->donor_name) }}', '{{ $d->proof_image_url }}')"
                                                class="px-2 py-1.5 rounded bg-[#2196f3] text-white text-[11px] font-bold cursor-pointer"><i class="fas fa-image"></i></button>
                                    @endif
                                    <a href="{{ route('portal.invoice', $d) }}" target="_blank" title="Invoice PDF"
                                       class="px-2 py-1.5 rounded bg-[#1a5d1a] text-white text-[11px] font-bold"><i class="fas fa-file-pdf"></i></a>
                                    <form method="POST" action="{{ route('admin.rekap.destroy', $d) }}" class="inline" onsubmit="return confirm('Hapus transaksi ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" title="Hapus" class="px-2 py-1.5 rounded bg-[#f44336] text-white text-[11px] font-bold cursor-pointer"><i class="fas fa-trash"></i></button>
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
                backgroundColor: '#8bc34a',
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
