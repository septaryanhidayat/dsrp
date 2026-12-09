@extends('layouts.public')

@section('title', 'Status Donasi ' . $donation->invoice_number)

@section('content')
@php
    $tripay = is_array($donation->tripay_payload) ? $donation->tripay_payload : [];
    $checkoutUrl = $tripay['checkout_url'] ?? null;
    $payCode = $tripay['pay_code'] ?? null;
    $qrUrl = $tripay['qr_url'] ?? null;
@endphp
<div class="max-w-2xl mx-auto px-4 sm:px-6 py-10 sm:py-12">
    <div class="bg-white rounded-3xl border border-[#dce8d8] shadow-sm p-6 sm:p-8 space-y-5">
        @if(session('success'))
            <div class="rounded-xl bg-[#f1f8e9] border border-[#c5e1a5] p-3.5 text-sm text-[#144d17] font-semibold">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="rounded-xl bg-red-50 border border-red-200 p-3.5 text-sm text-red-700 font-semibold">{{ session('error') }}</div>
        @endif

        <div>
            <p class="text-xs font-bold text-slate-400 uppercase">Invoice Donasi Publik</p>
            <h1 class="text-2xl font-extrabold text-[#144d17] mt-1">{{ $donation->invoice_number }}</h1>
        </div>

        <div class="space-y-2.5 text-sm border-t border-slate-100 pt-4">
            <div class="flex justify-between"><span class="text-slate-500">Donatur</span><span class="font-bold">{{ $donation->donor_name }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Program</span><span class="font-semibold">{{ $donation->item_summary }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Nominal</span><span class="font-extrabold text-[#144d17]">Rp {{ number_format($donation->total_amount, 0, ',', '.') }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Kanal</span><span class="font-semibold">{{ $donation->payment_channel_name }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Status</span><span class="font-bold uppercase text-[#ff8a00]">{{ $donation->verification_status }}</span></div>
        </div>

        @if($checkoutUrl || $payCode || $qrUrl)
            <div class="rounded-2xl bg-[#fff8ed] border-2 border-[#ffcc80] p-5 space-y-3 text-center">
                <div class="text-xs font-extrabold uppercase tracking-wider text-[#e65100]">Pembayaran Payment Gateway Tripay</div>
                @if($payCode)
                    <div>
                        <div class="text-xs text-slate-500">Kode Pembayaran / Nomor Virtual Account</div>
                        <div class="text-xl font-black tracking-wider text-[#144d17] select-all mt-0.5">{{ $payCode }}</div>
                    </div>
                @endif
                @if($qrUrl)
                    <img src="{{ $qrUrl }}" alt="QRIS Pembayaran Tripay" class="w-48 h-48 mx-auto rounded-xl border border-slate-200 bg-white p-2 object-contain">
                @endif
                @if($checkoutUrl)
                    <a href="{{ $checkoutUrl }}"
                       class="inline-flex items-center justify-center gap-2 w-full py-3 rounded-xl bg-gradient-to-r from-[#144d17] to-[#4caf50] text-white font-extrabold text-sm shadow-xs hover:opacity-95">
                        <i class="fas fa-external-link-alt"></i> Buka Halaman Pembayaran Tripay
                    </a>
                @endif
            </div>
        @else
            <div class="bg-[#f1f8e9] border border-[#c5e1a5] rounded-2xl p-4 text-xs text-[#144d17] space-y-1">
                <p class="font-bold">Informasi Rekening Resmi:</p>
                <p>{{ $bankInfo }}</p>
                <p>Konfirmasi Admin WhatsApp: {{ $whatsapp }}</p>
            </div>
        @endif
    </div>
</div>
@endsection
