@extends('layouts.portal')

@section('title', 'Riwayat Donasi - DSRP')
@section('heading', 'Riwayat Laporan Donasi')
@section('subheading', 'Daftar transaksi yang Anda input beserta bukti transfer dan cetak invoice PDF.')

@section('content')
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
    @forelse($donations as $donation)
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between text-xs text-slate-500 mb-2">
                    <span>{{ $donation->donation_date->format('d M Y') }}</span>
                    <span class="px-2 py-0.5 rounded-full font-semibold {{ $donation->verification_status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                        {{ $donation->payment_channel_name }} ({{ ucfirst($donation->verification_status) }})
                    </span>
                </div>
                <h3 class="font-bold text-slate-900 text-base">{{ $donation->donor_name }}</h3>
                <p class="text-xs text-slate-400 mb-3">{{ $donation->invoice_number }}</p>
                <div class="space-y-1 text-xs border-t border-slate-100 pt-2">
                    @foreach($donation->items as $item)
                        <div class="flex justify-between">
                            <span class="text-slate-600">{{ $item->item_name }} (x{{ $item->qty }})</span>
                            <span class="font-semibold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="border-t border-slate-100 mt-4 pt-3 flex items-center justify-between">
                <span class="font-bold text-emerald-700">Rp {{ number_format($donation->total_amount, 0, ',', '.') }}</span>
                <div class="flex items-center gap-2 text-xs font-semibold">
                    @if($donation->proof_image_url)
                        <a href="{{ $donation->proof_image_url }}" target="_blank" class="text-sky-600 hover:underline">Bukti</a>
                    @endif
                    <a href="{{ route('portal.invoice', $donation) }}" target="_blank" class="bg-emerald-600 text-white px-2.5 py-1 rounded-lg hover:bg-emerald-700">
                        Invoice PDF
                    </a>
                </div>
            </div>
        </div>
    @empty
        <div class="col-span-full bg-white rounded-2xl p-8 text-center text-slate-500 border border-slate-200">
            Belum ada riwayat laporan donasi.
        </div>
    @endforelse
</div>

<div class="mt-6">{{ $donations->links() }}</div>
@endsection
