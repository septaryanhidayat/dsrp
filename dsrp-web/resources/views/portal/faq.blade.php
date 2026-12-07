@extends('layouts.portal')

@section('title', 'FAQ Pertanyaan Sering Diajukan - DSRP')

@section('content')
@php
    $faqs = [
        ['q' => 'Bagaimana cara input donasi bebas?', 'a' => 'Pilih paket "Infaq / Shodaqoh" atau "Zakat Maal" pada pilihan jenis donasi, lalu ketikkan nominal donasi pada kolom Nominal.'],
        ['q' => 'Apakah bukti transfer wajib diunggah?', 'a' => 'Ya, bukti transfer sangat dianjurkan/wajib diunggah untuk verifikasi admin, kecuali transaksi yang ditandai sebagai Pending.'],
        ['q' => 'Bagaimana jika saya salah input data?', 'a' => 'Buka menu Riwayat, klik tombol Edit pada kartu transaksi yang ingin diperbaiki, ubah rinciannya, lalu simpan kembali.'],
        ['q' => 'Kapan target global diperbarui?', 'a' => 'Setiap kali relawan menyimpan laporan baru atau admin memverifikasi transaksi, capaian pribadi, ranking, dan target global langsung diperbarui secara real-time.'],
        ['q' => 'Bagaimana cara mengunduh Tanda Terima (Invoice)?', 'a' => 'Masuk ke menu Riwayat lalu klik tombol Invoice pada kartu transaksi untuk langsung mengunduh PDF Tanda Terima resmi.'],
    ];
@endphp

<div class="bg-white rounded-[25px] p-5 sm:p-8 shadow-[0_10px_30px_rgba(0,0,0,0.05)] border border-slate-100">
    <h3 class="text-xl sm:text-2xl font-extrabold text-[#33691e] mb-6">Pertanyaan Sering Diajukan</h3>

    <div class="space-y-4">
        @foreach($faqs as $idx => $faq)
            <details class="dsrp-acc rounded-xl border border-slate-200 bg-white overflow-hidden shadow-xs" @if($idx === 0) open @endif>
                <summary class="px-5 py-4 font-bold text-slate-800 cursor-pointer flex items-center justify-between gap-3 bg-[#f9f9f9] hover:bg-[#f1f8e9] transition text-sm sm:text-base">
                    <span>{{ $faq['q'] }}</span>
                    <i class="fas fa-chevron-down text-xs opacity-70 shrink-0"></i>
                </summary>
                <div class="px-5 py-4 bg-white border-t border-slate-100 text-sm text-slate-600 leading-relaxed">
                    {{ $faq['a'] }}
                </div>
            </details>
        @endforeach
    </div>
</div>
@endsection
