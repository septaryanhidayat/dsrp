@extends('layouts.public')

@section('title', 'Status Donasi ' . $donation->invoice_number)

@section('content')
@php
    $tripay = is_array($donation->tripay_payload) ? $donation->tripay_payload : [];
    $checkoutUrl = $tripay['checkout_url'] ?? null;
    $payCode = $tripay['pay_code'] ?? null;
    $qrUrl = $tripay['qr_url'] ?? null;

    $rawWa = preg_replace('/\D+/', '', (string) $whatsapp) ?: '6285384499599';
    $waAdmin = str_starts_with($rawWa, '0') ? ('62' . substr($rawWa, 1)) : $rawWa;
    $waText = "Assalamualaikum Admin DSRP, saya telah melakukan donasi online dengan Invoice {$donation->invoice_number} atas nama {$donation->donor_name} sebesar Rp " . number_format($donation->total_amount, 0, ',', '.') . '. Mohon bantuannya untuk verifikasi.';

    $phoneRaw = (string) ($donation->donor_phone ?? '');
    $maskedPhone = strlen($phoneRaw) > 6
        ? substr($phoneRaw, 0, 4) . '••••' . substr($phoneRaw, -3)
        : ($phoneRaw ?: '-');

    $statusBadge = match ($donation->verification_status) {
        'verified' => ['label' => 'Terverifikasi', 'cls' => 'bg-[#f1f8e9] text-[#144d17] border-[#a5d67a]'],
        'rejected' => ['label' => 'Perlu Konfirmasi Ulang', 'cls' => 'bg-red-50 text-red-700 border-red-200'],
        default => ['label' => 'Menunggu Verifikasi', 'cls' => 'bg-[#fff8ed] text-[#e65100] border-[#ffcc80]'],
    };
@endphp
<div class="max-w-2xl mx-auto px-4 sm:px-6 py-10 sm:py-12">
    <div class="bg-white rounded-3xl border border-[#dce8d8] shadow-sm p-6 sm:p-8 space-y-5">
        @if(session('success'))
            <div class="rounded-xl bg-[#f1f8e9] border border-[#c5e1a5] p-3.5 text-sm text-[#144d17] font-semibold flex items-center gap-2">
                <i class="fas fa-check-circle text-[#4caf50]"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="rounded-xl bg-red-50 border border-red-200 p-3.5 text-sm text-red-700 font-semibold flex items-center gap-2">
                <i class="fas fa-circle-exclamation"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif
        @if($errors->any())
            <div class="rounded-xl bg-red-50 border border-red-200 p-3.5 text-xs text-red-700 font-semibold">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase">Invoice Donasi Publik</p>
                <h1 class="text-2xl font-extrabold text-[#144d17] mt-1">{{ $donation->invoice_number }}</h1>
            </div>
            <span class="px-3.5 py-1.5 rounded-full border text-xs font-extrabold {{ $statusBadge['cls'] }}">
                {{ $statusBadge['label'] }}
            </span>
        </div>

        <div class="space-y-2.5 text-sm border-t border-slate-100 pt-4">
            <div class="flex justify-between gap-3"><span class="text-slate-500">Donatur</span><span class="font-bold text-right">{{ $donation->donor_name }}</span></div>
            <div class="flex justify-between gap-3"><span class="text-slate-500">Kontak</span><span class="font-semibold text-slate-700">{{ $maskedPhone }}</span></div>
            <div class="flex justify-between gap-3"><span class="text-slate-500">Program</span><span class="font-semibold text-right">{{ $donation->item_summary }}</span></div>
            <div class="flex justify-between gap-3"><span class="text-slate-500">Nominal</span><span class="font-extrabold text-[#144d17]">Rp {{ number_format($donation->total_amount, 0, ',', '.') }}</span></div>
            <div class="flex justify-between gap-3"><span class="text-slate-500">Metode Pembayaran</span><span class="font-semibold">{{ $donation->payment_channel_name }}</span></div>
        </div>

        @if($donation->verification_status === 'verified')
            <div class="rounded-2xl bg-[#f1f8e9] border border-[#a5d67a] p-5 text-center space-y-3">
                <div class="text-sm font-extrabold text-[#144d17]">
                    <i class="fas fa-circle-check text-[#4caf50] mr-1"></i> Jazakumullahu Khairan! Donasi Anda Telah Terverifikasi
                </div>
                <p class="text-xs text-slate-600">Anda dapat mengunduh Tanda Terima resmi dari Dompet Sosial Robbani Peduli melalui tombol di bawah ini.</p>
                <a href="{{ route('public.donations.invoice', $donation->invoice_number) }}" target="_blank"
                   class="inline-flex items-center justify-center gap-2 w-full py-3 rounded-xl bg-gradient-to-r from-[#144d17] to-[#4caf50] text-white font-extrabold text-sm shadow-xs hover:opacity-95">
                    <i class="fas fa-file-pdf"></i> Unduh Kuitansi Resmi (PDF)
                </a>
            </div>
        @elseif($checkoutUrl || $payCode || $qrUrl)
            <div class="rounded-2xl bg-[#fff8ed] border-2 border-[#ffcc80] p-5 space-y-3 text-center">
                <div class="text-xs font-extrabold uppercase tracking-wider text-[#e65100]">Pembayaran Otomatis</div>
                @if($payCode)
                    <div>
                        <div class="text-xs text-slate-500">Kode Pembayaran / Nomor Virtual Account</div>
                        <div class="text-xl font-black tracking-wider text-[#144d17] select-all mt-0.5">{{ $payCode }}</div>
                    </div>
                @endif
                @if($qrUrl)
                    <img src="{{ $qrUrl }}" alt="QRIS Pembayaran" class="w-48 h-48 mx-auto rounded-xl border border-slate-200 bg-white p-2 object-contain">
                @endif
                @if($checkoutUrl)
                    <a href="{{ $checkoutUrl }}"
                       class="inline-flex items-center justify-center gap-2 w-full py-3 rounded-xl bg-gradient-to-r from-[#144d17] to-[#4caf50] text-white font-extrabold text-sm shadow-xs hover:opacity-95">
                        <i class="fas fa-external-link-alt"></i> Buka Halaman Pembayaran
                    </a>
                @endif
            </div>
        @else
            <div class="bg-[#f1f8e9] border border-[#c5e1a5] rounded-2xl p-4 text-xs text-[#144d17] space-y-2">
                <p class="font-extrabold text-sm">Petunjuk Transfer Donasi:</p>
                <p class="font-semibold">{{ $bankInfo }}</p>
                @if(!empty($manualChannels) && $manualChannels->isNotEmpty())
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                        @foreach($manualChannels as $mc)
                            <div class="bg-white/90 rounded-xl px-3 py-2 border border-[#dce8d8]">
                                <div class="font-extrabold text-[#144d17]">{{ $mc->name }}</div>
                                <div class="font-mono font-bold text-slate-800 select-all">{{ $mc->account_number }}</div>
                                @if($mc->account_name)
                                    <div class="text-[11px] text-slate-500">a.n. {{ $mc->account_name }}</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="rounded-2xl border border-[#dce8d8] bg-[#f8faf7] p-4 sm:p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-extrabold text-[#144d17]">
                        <i class="fas fa-upload text-[#4caf50] mr-1"></i>
                        {{ $donation->proof_image_path ? 'Perbarui Bukti Transfer' : 'Unggah Bukti Transfer' }}
                    </h2>
                    @if($donation->proof_image_path)
                        <span class="px-2.5 py-0.5 rounded-full bg-[#e5f5d9] text-[#144d17] text-[11px] font-bold">
                            Bukti Sudah Terlampir
                        </span>
                    @endif
                </div>
                <form method="POST" action="{{ route('public.donations.upload-proof', $donation->invoice_number) }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <input type="file" name="proof_image" accept="image/jpeg,image/png,image/webp" required
                           class="w-full text-xs bg-white border border-slate-200 rounded-xl p-2.5">
                    <button type="submit"
                            class="w-full py-2.5 rounded-xl bg-gradient-to-r from-[#144d17] to-[#4caf50] hover:opacity-95 text-white font-extrabold text-xs uppercase tracking-wide cursor-pointer">
                        Simpan Bukti Transfer
                    </button>
                </form>
            </div>
        @endif

        <div class="flex flex-col sm:flex-row gap-2.5 pt-1">
            <a href="https://wa.me/{{ $waAdmin }}?text={{ urlencode($waText) }}" target="_blank" rel="noopener"
               class="flex-1 inline-flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl bg-[#ff8a00] hover:bg-[#e67800] text-white font-bold text-xs shadow-xs">
                <i class="fab fa-whatsapp text-sm"></i> Konfirmasi via WhatsApp Admin
            </a>
            @if($donation->campaign)
                <a href="{{ route('public.campaigns.show', $donation->campaign) }}"
                   class="inline-flex items-center justify-center gap-1.5 py-2.5 px-4 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 font-bold text-xs">
                    Kembali ke Program
                </a>
            @endif
        </div>
    </div>
</div>
@endsection
