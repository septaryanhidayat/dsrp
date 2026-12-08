@extends('layouts.portal')

@section('title', 'Riwayat Laporan - DSRP')

@section('header_actions')
    <a href="{{ route('portal.donations.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-gradient-to-r from-[#1a5d1a] to-[#4caf50] text-white text-xs sm:text-sm font-bold shadow-xs">
        <i class="fas fa-plus"></i> Input Baru
    </a>
@endsection

@section('content')
<h3 class="text-xl font-extrabold text-[#1a5d1a] mb-5">Riwayat Laporan</h3>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
    @forelse($donations as $donation)
        <div class="bg-white rounded-[18px] p-5 border-l-[5px] border-l-[#4caf50] border border-[#dce8d8] shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-2 mb-2.5">
                    <span class="text-xs font-bold text-slate-400">{{ $donation->donation_date->format('d F Y') }}</span>
                    <span class="text-xs font-bold px-2.5 py-1 rounded-lg {{ $donation->verification_status === 'pending' ? 'bg-amber-50 text-[#ff9800]' : ($donation->verification_status === 'rejected' ? 'bg-red-50 text-red-600' : 'bg-[#f1f8e9] text-[#689f38]') }}">
                        {{ $donation->payment_channel_name }}
                    </span>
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

                <div class="flex items-center gap-2 border-t border-slate-100 pt-3 text-xs sm:text-sm font-bold">
                    <a href="{{ route('portal.donations.edit', $donation) }}" class="flex-1 text-center text-[#ff8a00] hover:underline">
                        <i class="fas fa-edit"></i> Edit
                    </a>
                    @if($donation->proof_image_url)
                        <button type="button"
                                onclick="dsrpPopup('Bukti Transfer', 'Untuk: {{ addslashes($donation->donor_name) }} ({{ $donation->invoice_number }})', '{{ $donation->proof_image_url }}')"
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
            Belum ada riwayat donasi.
        </div>
    @endforelse
</div>

<div class="mt-6">{{ $donations->links() }}</div>
@endsection
