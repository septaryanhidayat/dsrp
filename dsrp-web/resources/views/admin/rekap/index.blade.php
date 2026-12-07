@extends('layouts.portal')

@section('title', 'Rekap & Verifikasi Donasi - Admin DSRP')
@section('heading', 'Rekap Laporan Donasi')
@section('subheading', 'Filter transaksi lintas relawan, verifikasi bukti transfer, analisa OCR Gemini, dan export CSV auto-split.')

@section('header_actions')
    <a href="{{ route('admin.rekap.export-csv', request()->query()) }}"
       class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-4 py-2.5 rounded-xl shadow-sm">
        Export CSV (Auto-Split)
    </a>
@endsection

@section('content')
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
        <p class="text-xs font-semibold text-slate-500 uppercase">Total Penghimpunan Global</p>
        <p class="text-2xl font-bold text-emerald-700 mt-1">Rp {{ number_format($globalTotal, 0, ',', '.') }}</p>
    </div>
    <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
        <p class="text-xs font-semibold text-slate-500 uppercase">Total Sesuai Filter</p>
        <p class="text-2xl font-bold text-slate-900 mt-1">Rp {{ number_format($filteredTotal, 0, ',', '.') }}</p>
    </div>
    <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
        <p class="text-xs font-semibold text-slate-500 uppercase">Transaksi Status Pending</p>
        <p class="text-2xl font-bold text-amber-600 mt-1">Rp {{ number_format($pendingTotal, 0, ',', '.') }}</p>
    </div>
</div>

{{-- Program Breakdown --}}
@if($programStats->isNotEmpty())
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 mb-6">
    <h2 class="font-bold text-slate-800 text-sm mb-3">Ringkasan Perolehan per Program Donasi</h2>
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 text-xs">
        @foreach($programStats as $ps)
            <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
                <p class="font-semibold text-slate-700 truncate" title="{{ $ps->item_name }}">{{ $ps->item_name }}</p>
                <p class="text-emerald-700 font-bold text-sm mt-1">Rp {{ number_format($ps->total, 0, ',', '.') }}</p>
                <p class="text-slate-400">{{ $ps->qty }} item</p>
            </div>
        @endforeach
    </div>
</div>
@endif

{{-- Filter Form --}}
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 mb-6">
    <form method="GET" action="{{ route('admin.rekap.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-sm">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari donatur / invoice..."
            class="rounded-xl border border-slate-300 px-3 py-2">
        <select name="user_id" class="rounded-xl border border-slate-300 px-3 py-2">
            <option value="">-- Semua Relawan --</option>
            @foreach($relawans as $r)
                <option value="{{ $r->id }}" @selected(request('user_id') == $r->id)>{{ $r->name }}</option>
            @endforeach
        </select>
        <select name="package" class="rounded-xl border border-slate-300 px-3 py-2">
            <option value="">-- Semua Jenis Donasi --</option>
            @foreach($packages as $pkg)
                <option value="{{ $pkg }}" @selected(request('package') === $pkg)>{{ $pkg }}</option>
            @endforeach
        </select>
        <select name="channel" class="rounded-xl border border-slate-300 px-3 py-2">
            <option value="">-- Semua Kanal Bayar --</option>
            @foreach($channels as $ch)
                <option value="{{ $ch }}" @selected(request('channel') === $ch)>{{ $ch }}</option>
            @endforeach
        </select>
        <select name="sumber" class="rounded-xl border border-slate-300 px-3 py-2">
            <option value="">-- Semua Sumber --</option>
            @foreach(['SDM', 'Wali Siswa', 'Eksternal', 'Publik Web'] as $s)
                <option value="{{ $s }}" @selected(request('sumber') === $s)>{{ $s }}</option>
            @endforeach
        </select>
        <select name="status" class="rounded-xl border border-slate-300 px-3 py-2">
            <option value="">-- Semua Status --</option>
            <option value="verified" @selected(request('status') === 'verified')>Verified</option>
            <option value="pending" @selected(request('status') === 'pending')>Pending</option>
            <option value="rejected" @selected(request('status') === 'rejected')>Rejected</option>
        </select>
        <input type="date" name="date_from" value="{{ request('date_from') }}" class="rounded-xl border border-slate-300 px-3 py-2" title="Dari tanggal">
        <input type="date" name="date_to" value="{{ request('date_to') }}" class="rounded-xl border border-slate-300 px-3 py-2" title="Sampai tanggal">

        <div class="sm:col-span-2 lg:col-span-4 flex flex-wrap items-center justify-between gap-3 pt-1">
            <label class="flex items-center gap-2 text-xs text-slate-600">
                <input type="checkbox" name="exclude_pending" value="1" @checked(request('exclude_pending')) class="rounded border-slate-300">
                Kecualikan status Pending
            </label>
            <div class="flex gap-2">
                <a href="{{ route('admin.rekap.index') }}" class="px-4 py-2 rounded-xl border border-slate-300 text-slate-600 text-xs font-semibold">Reset</a>
                <button type="submit" class="px-5 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold cursor-pointer">Terapkan Filter</button>
            </div>
        </div>
    </form>
</div>

{{-- Table --}}
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 text-slate-600 uppercase">
                <tr>
                    <th class="px-4 py-3">Tanggal &amp; Invoice</th>
                    <th class="px-4 py-3">Relawan / Sumber</th>
                    <th class="px-4 py-3">Donatur</th>
                    <th class="px-4 py-3">Rincian Item</th>
                    <th class="px-4 py-3 text-right">Total</th>
                    <th class="px-4 py-3">Status &amp; Bukti</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($donations as $d)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3 whitespace-nowrap">
                            <div class="font-semibold text-slate-800">{{ $d->donation_date->format('d M Y') }}</div>
                            <div class="text-slate-400">{{ $d->invoice_number }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-semibold">{{ $d->user?->name ?? $d->relawan_name_snapshot ?? 'Publik Web' }}</div>
                            <div class="text-slate-500">{{ $d->sumber_donasi }} &bull; {{ $d->payment_channel_name }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-slate-800">{{ $d->donor_name }}</div>
                            <div class="text-slate-500">{{ $d->donor_phone ?: '-' }}</div>
                        </td>
                        <td class="px-4 py-3">
                            @foreach($d->items as $item)
                                <div>{{ $item->item_name }} (x{{ $item->qty }}) &mdash; Rp {{ number_format($item->subtotal, 0, ',', '.') }}</div>
                            @endforeach
                        </td>
                        <td class="px-4 py-3 text-right font-bold text-emerald-700 whitespace-nowrap">
                            Rp {{ number_format($d->total_amount, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-block px-2 py-0.5 rounded-full font-semibold mb-1
                                {{ $d->verification_status === 'verified' ? 'bg-emerald-100 text-emerald-800' : ($d->verification_status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-800') }}">
                                {{ ucfirst($d->verification_status) }}
                            </span>
                            @if($d->proof_image_url)
                                <div>
                                    <a href="{{ $d->proof_image_url }}" target="_blank" class="text-sky-600 hover:underline font-semibold">Lihat Bukti</a>
                                </div>
                            @endif
                            @if($d->ai_ocr_result)
                                <div class="mt-1 text-[10px] {{ ($d->ai_ocr_result['amount_matches'] ?? false) ? 'text-emerald-700' : 'text-amber-700' }}">
                                    AI OCR: Rp {{ number_format((int) ($d->ai_ocr_result['detected_amount'] ?? 0), 0, ',', '.') }}
                                    ({{ ($d->ai_ocr_result['amount_matches'] ?? null) === true ? 'Cocok' : 'Cek' }})
                                </div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right space-y-1 whitespace-nowrap">
                            <div class="flex justify-end gap-1">
                                <a href="{{ route('portal.invoice', $d) }}" target="_blank" class="px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 font-semibold">PDF</a>
                                @if($d->verification_status !== 'verified')
                                    <form method="POST" action="{{ route('admin.rekap.verify', $d) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="verification_status" value="verified">
                                        <button type="submit" class="px-2 py-1 rounded bg-emerald-600 text-white font-semibold cursor-pointer">Verifikasi</button>
                                    </form>
                                @endif
                                @if($geminiEnabled && $d->proof_image_path)
                                    <form method="POST" action="{{ route('admin.rekap.analyze-proof', $d) }}">
                                        @csrf
                                        <button type="submit" class="px-2 py-1 rounded bg-amber-500 text-white font-semibold cursor-pointer">Cek AI</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('admin.rekap.destroy', $d) }}" onsubmit="return confirm('Hapus transaksi ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="px-2 py-1 rounded bg-red-50 text-red-700 font-semibold cursor-pointer">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-slate-500">Tidak ada transaksi sesuai filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $donations->links() }}</div>
@endsection
