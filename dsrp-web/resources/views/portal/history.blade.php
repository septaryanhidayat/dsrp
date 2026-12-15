@extends('layouts.portal')

@section('title', 'Riwayat Laporan - DSRP')

@section('header_actions')
    <a href="{{ route('portal.donations.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-gradient-to-r from-[#1a5d1a] to-[#4caf50] text-white text-xs sm:text-sm font-bold shadow-xs">
        <i class="fas fa-plus"></i> Input Baru
    </a>
@endsection

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
    <h3 class="text-xl font-extrabold text-[#1a5d1a]">Riwayat Laporan</h3>

    <form method="GET" action="{{ route('portal.history') }}" class="flex flex-wrap items-center gap-2 text-xs">
        <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari donatur / invoice / jenis..."
               class="rounded-xl border border-[#dce8d8] bg-white px-3.5 py-2 focus:border-[#4caf50] focus:outline-none min-w-[200px]">
        <select name="status" onchange="this.form.submit()" class="rounded-xl border border-[#dce8d8] bg-white px-3 py-2 font-bold text-slate-700">
            <option value="">Semua Status</option>
            <option value="verified" @selected(request('status') === 'verified')>Terverifikasi</option>
            <option value="pending" @selected(request('status') === 'pending')>Pending</option>
            <option value="rejected" @selected(request('status') === 'rejected')>Ditolak</option>
        </select>
        <button type="submit" class="px-3.5 py-2 rounded-xl bg-[#1a5d1a] text-white font-bold cursor-pointer">
            <i class="fas fa-search"></i>
        </button>
        @if(request()->filled('search') || request()->filled('status'))
            <a href="{{ route('portal.history') }}" class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-slate-600 font-bold">Reset</a>
        @endif
    </form>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
    @forelse($donations as $donation)
        @php
            $locked = $donation->isLockedForRelawan() && ! auth()->user()->isAdmin();
            $statusBadge = match ($donation->verification_status) {
                'pending' => ['cls' => 'bg-amber-50 text-[#e65100] border-amber-200', 'lbl' => 'Pending'],
                'rejected' => ['cls' => 'bg-red-50 text-red-600 border-red-200', 'lbl' => 'Ditolak'],
                default => ['cls' => 'bg-[#f1f8e9] text-[#1a5d1a] border-[#c5e1a5]', 'lbl' => 'Terverifikasi'],
            };
        @endphp
        <div class="bg-white rounded-[18px] p-5 border-l-[5px] {{ $donation->verification_status === 'rejected' ? 'border-l-red-500' : ($donation->verification_status === 'pending' ? 'border-l-[#ff8a00]' : 'border-l-[#4caf50]') }} border border-[#dce8d8] shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-2 mb-1.5">
                    <span class="text-xs font-bold text-slate-400">{{ $donation->donation_date->format('d F Y') }}</span>
                    <span class="text-[11px] font-extrabold px-2.5 py-0.5 rounded-full border {{ $statusBadge['cls'] }}">
                        {{ $statusBadge['lbl'] }}
                    </span>
                </div>
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-[11px] font-mono text-slate-400">{{ $donation->invoice_number }}</span>
                    <span class="text-[11px] font-bold text-[#144d17]">{{ $donation->payment_channel_name }}</span>
                </div>

                <div class="font-extrabold text-base sm:text-lg text-slate-800 mb-2">
                    {{ $donation->donor_name }}
                </div>

                <div class="bg-[#f9f9f9] rounded-xl p-3 mb-3 space-y-1 text-xs sm:text-sm text-slate-700">
                    @foreach($donation->items as $item)
                        <div class="flex justify-between gap-2">
                            <span>{{ $item->item_name }} <small class="text-slate-400">(x{{ $item->qty }})</small></span>
                            <span class="font-semibold whitespace-nowrap">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div>
                <div class="flex justify-between items-center mb-3.5">
                    <span class="text-xs sm:text-sm text-slate-500">Total Donasi:</span>
                    <span class="font-extrabold text-base sm:text-lg text-[#1a5d1a]">Rp {{ number_format($donation->total_amount, 0, ',', '.') }}</span>
                </div>

                <div class="flex items-center gap-2 border-t border-slate-100 pt-3 text-xs font-bold">
                    @if(! $locked)
                        <a href="{{ route('portal.donations.edit', $donation) }}" class="flex-1 text-center text-[#ff8a00] hover:underline">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <form method="POST" action="{{ route('portal.donations.destroy', $donation) }}" class="flex-1 text-center"
                              onsubmit="return confirm('Hapus laporan donasi {{ $donation->invoice_number }} ini?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-red-600 hover:underline cursor-pointer">
                                <i class="fas fa-trash"></i> Hapus
                            </button>
                        </form>
                    @else
                        <span class="flex-1 text-center text-slate-400" title="Telah diaudit & dikunci oleh Admin">
                            <i class="fas fa-lock"></i> Terkunci
                        </span>
                    @endif
                    @if($donation->proof_image_url)
                        <button type="button"
                                data-dsrp-popup="1"
                                data-popup-title="Bukti Transfer"
                                data-popup-msg="Donatur: {{ $donation->donor_name }} ({{ $donation->invoice_number }})"
                                data-popup-img="{{ $donation->proof_image_url }}"
                                class="flex-1 text-center text-[#4caf50] hover:underline cursor-pointer">
                            <i class="fas fa-image"></i> Bukti
                        </button>
                    @endif
                    <a href="{{ route('portal.invoice', $donation) }}" target="_blank" class="flex-1 text-center text-[#1a5d1a] hover:underline">
                        <i class="fas fa-file-pdf"></i> Invoice
                    </a>
                </div>
            </div>
        </div>
    @empty
        <div class="col-span-full bg-white rounded-[20px] p-10 text-center text-slate-400 border border-slate-100">
            Belum ada riwayat donasi yang sesuai filter.
        </div>
    @endforelse
</div>

<div class="mt-6">{{ $donations->links() }}</div>
@endsection
