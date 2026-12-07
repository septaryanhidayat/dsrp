@extends('layouts.public')

@section('title', 'Status Donasi ' . $donation->invoice_number)

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 py-10 sm:py-12">
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-8">
        @if(session('success'))
            <div class="mb-4 rounded-xl bg-[#f1f8e9] border border-[#c5e1a5] p-3 text-sm text-[#33691e] font-semibold">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="mb-4 rounded-xl bg-red-50 border border-red-200 p-3 text-sm text-red-700 font-semibold">{{ session('error') }}</div>
        @endif

        <p class="text-xs font-bold text-slate-400 uppercase">Invoice Donasi Publik</p>
        <h1 class="text-2xl font-extrabold text-slate-900 mt-1">{{ $donation->invoice_number }}</h1>

        <div class="mt-4 space-y-2.5 text-sm border-t border-slate-100 pt-4">
            <div class="flex justify-between"><span class="text-slate-500">Donatur</span><span class="font-bold">{{ $donation->donor_name }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Program</span><span class="font-semibold">{{ $donation->item_summary }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Nominal</span><span class="font-extrabold text-[#33691e]">Rp {{ number_format($donation->total_amount, 0, ',', '.') }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Kanal</span><span class="font-semibold">{{ $donation->payment_channel_name }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Status</span><span class="font-bold uppercase text-[#ff9800]">{{ $donation->verification_status }}</span></div>
        </div>

        <div class="mt-6 bg-[#f1f8e9] border border-[#c5e1a5] rounded-2xl p-4 text-xs text-[#1a5d1a] space-y-1">
            <p class="font-bold">Informasi Rekening Resmi:</p>
            <p>{{ $bankInfo }}</p>
            <p>Konfirmasi Admin WhatsApp: {{ $whatsapp }}</p>
        </div>
    </div>
</div>
@endsection
