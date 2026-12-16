@extends('layouts.public')

@section('title', 'Verifikasi Keaslian Tanda Terima - DSRP')

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 py-10">
    @if($isValid && $donation)
        @php
            $statusBadge = match ($donation->verification_status) {
                'verified' => [
                    'bg' => 'bg-gradient-to-br from-[#144d17] via-[#1a5d1a] to-[#4caf50]',
                    'pill' => 'bg-white text-[#144d17]',
                    'icon' => 'fa-circle-check',
                    'title' => 'TANDA TERIMA ASLI & TERVERIFIKASI',
                    'sub' => 'Dokumen kuitansi ini sah, tercatat resmi, dan telah terverifikasi di sistem ' . $institutionName . '.',
                ],
                'rejected' => [
                    'bg' => 'bg-gradient-to-br from-red-800 to-red-600',
                    'pill' => 'bg-white text-red-700',
                    'icon' => 'fa-circle-xmark',
                    'title' => 'TRANSAKSI DIBATALKAN / TIDAK DISETUJUI',
                    'sub' => 'Nomor kuitansi ini terdaftar, namun berstatus tidak disetujui dalam audit verifikasi admin.',
                ],
                default => [
                    'bg' => 'bg-gradient-to-br from-[#c75b00] to-[#ff8a00]',
                    'pill' => 'bg-white text-[#c75b00]',
                    'icon' => 'fa-clock',
                    'title' => 'TANDA TERIMA ASLI (MENUNGGU VERIFIKASI ADMIN)',
                    'sub' => 'Dokumen ini tercatat resmi di sistem DSRP dan sedang dalam antrean verifikasi bukti pembayaran.',
                ],
            };
            $receiverName = $donation->user?->name ?? $donation->relawan_name_snapshot ?? 'Layanan Resmi DSRP';
            $receiverCode = $donation->user?->displayVolunteerCode();
        @endphp

        <div class="bg-white rounded-[26px] border border-[#dce8d8] shadow-[0_14px_40px_rgba(20,77,23,0.10)] overflow-hidden">
            <div class="{{ $statusBadge['bg'] }} p-6 sm:p-8 text-white text-center relative overflow-hidden">
                <div class="pointer-events-none absolute -right-10 -top-10 w-36 h-36 rounded-full bg-white/10"></div>
                <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full {{ $statusBadge['pill'] }} text-xs font-extrabold uppercase tracking-wider shadow-xs mb-3">
                    <i class="fas {{ $statusBadge['icon'] }}"></i>
                    <span>Validasi Digital Resmi DSRP</span>
                </div>
                <h1 class="text-lg sm:text-xl font-extrabold tracking-tight">{{ $statusBadge['title'] }}</h1>
                <p class="text-xs sm:text-sm text-white/90 mt-1.5 max-w-lg mx-auto">{{ $statusBadge['sub'] }}</p>
            </div>

            <div class="p-6 sm:p-8 space-y-5">
                <div class="flex flex-col sm:flex-row items-center justify-between gap-4 p-4 rounded-2xl bg-[#f8faf7] border border-[#dce8d8]">
                    <div class="text-center sm:text-left">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Nomor Kuitansi Resmi</div>
                        <div class="text-base sm:text-lg font-extrabold text-[#144d17]">{{ $donation->invoice_number }}</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">
                            Kode Sidik Digital: <strong class="font-mono text-[#1a5d1a]">{{ strtoupper($donation->verificationCode()) }}</strong>
                        </div>
                    </div>
                    @if($qrDataUri)
                        <img src="{{ $qrDataUri }}" alt="QR Validasi" class="w-20 h-20 rounded-xl border border-[#cde6be] bg-white p-1 shrink-0">
                    @endif
                </div>

                <div class="divide-y divide-slate-100 text-sm">
                    <div class="py-3 flex justify-between gap-4">
                        <span class="text-slate-500">Tanggal Donasi</span>
                        <span class="font-bold text-slate-800 text-right">{{ $donation->donation_date->format('d F Y') }}</span>
                    </div>
                    <div class="py-3 flex justify-between gap-4">
                        <span class="text-slate-500">Sudah Terima Dari</span>
                        <span class="font-bold text-slate-800 text-right">{{ $donation->donor_name }}</span>
                    </div>
                    <div class="py-3 flex justify-between gap-4">
                        <span class="text-slate-500">Kontak Donatur</span>
                        <span class="font-semibold text-slate-700 text-right">{{ $maskedPhone }}</span>
                    </div>
                    <div class="py-3 flex justify-between gap-4">
                        <span class="text-slate-500">Metode Pembayaran</span>
                        <span class="font-bold text-slate-800 text-right">{{ $donation->payment_channel_name }}</span>
                    </div>
                    <div class="py-3 flex justify-between gap-4">
                        <span class="text-slate-500">Penerima / Petugas Pencatat</span>
                        <span class="font-bold text-[#144d17] text-right">
                            {{ $receiverName }}
                            @if($receiverCode)
                                <span class="ml-1 px-2 py-0.5 rounded-full bg-[#f1f8e9] border border-[#cde6be] text-[11px] font-extrabold">ID {{ $receiverCode }}</span>
                            @endif
                        </span>
                    </div>
                </div>

                <div class="rounded-2xl border border-[#dce8d8] overflow-hidden">
                    <div class="bg-[#f1f8e9] px-4 py-2.5 text-xs font-extrabold text-[#144d17] uppercase tracking-wider">
                        Rincian Program Kebaikan
                    </div>
                    <div class="divide-y divide-slate-100 px-4">
                        @forelse($donation->items as $item)
                            <div class="py-2.5 flex items-center justify-between gap-3 text-xs sm:text-sm">
                                <span class="font-semibold text-slate-700">{{ $item->item_name }} <span class="text-slate-400">(x{{ $item->qty }})</span></span>
                                <span class="font-bold text-slate-800">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                            </div>
                        @empty
                            <div class="py-2.5 flex items-center justify-between gap-3 text-xs sm:text-sm">
                                <span class="font-semibold text-slate-700">Donasi ZISWAF</span>
                                <span class="font-bold text-slate-800">Rp {{ number_format($donation->total_amount, 0, ',', '.') }}</span>
                            </div>
                        @endforelse
                    </div>
                    <div class="bg-[#144d17] text-white px-4 py-3 flex items-center justify-between font-extrabold text-sm sm:text-base">
                        <span>TOTAL TERCATAT</span>
                        <span>Rp {{ number_format($donation->total_amount, 0, ',', '.') }}</span>
                    </div>
                </div>

                <div class="text-center pt-2">
                    <a href="{{ route('home') }}"
                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#f1f8e9] hover:bg-[#e3f2da] text-[#144d17] font-bold text-xs transition">
                        <i class="fas fa-home"></i> Kembali ke Beranda {{ $institutionName }}
                    </a>
                </div>
            </div>
        </div>
    @else
        <div class="bg-white rounded-[26px] border-2 border-red-200 shadow-lg overflow-hidden text-center">
            <div class="bg-gradient-to-br from-red-700 to-red-500 p-7 text-white">
                <div class="w-14 h-14 mx-auto mb-3 rounded-2xl bg-white/15 flex items-center justify-center text-2xl">
                    <i class="fas fa-triangle-exclamation"></i>
                </div>
                <h1 class="text-lg sm:text-xl font-extrabold">Kuitansi Tidak Valid / Tidak Ditemukan</h1>
                <p class="text-xs sm:text-sm text-white/90 mt-1">
                    Nomor kuitansi <strong>{{ $invoiceNumber }}</strong> tidak ditemukan atau kode tanda tangan digital QR tidak cocok.
                </p>
            </div>
            <div class="p-6 sm:p-8 space-y-4 text-xs sm:text-sm text-slate-600">
                <p>Pastikan Anda memindai langsung QR Code resmi pada dokumen PDF Tanda Terima yang diterbitkan oleh sistem <strong>{{ $institutionName }}</strong>.</p>
                <a href="{{ route('home') }}"
                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#144d17] text-white font-bold text-xs">
                    <i class="fas fa-arrow-left"></i> Ke Beranda Utama DSRP
                </a>
            </div>
        </div>
    @endif
</div>
@endsection
