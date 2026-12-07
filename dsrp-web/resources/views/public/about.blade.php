@extends('layouts.public')

@section('title', 'Tentang Kami - ' . $institutionName)

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-12">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-8 space-y-5">
        <span class="inline-block px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-semibold">Profil Lembaga</span>
        <h1 class="text-3xl font-extrabold text-slate-900">{{ $institutionName }}</h1>
        <p class="text-slate-600 leading-relaxed text-sm sm:text-base">
            Dompet Sosial Robbani Peduli (DSRP) adalah lembaga sosial kemanusiaan yang menghimpun dan menyalurkan dana Zakat, Infaq, Sedekah, dan Wakaf (ZISWAF) melalui dukungan para relawan, kelompok halaqah, dan mitra kebaikan di lapangan.
        </p>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 text-sm">
            <div class="bg-slate-50 rounded-xl p-4 border border-slate-100">
                <h2 class="font-bold text-slate-800 mb-1">Alamat Sekretariat</h2>
                <p class="text-slate-600 text-xs leading-relaxed">{{ $institutionAddress }}</p>
            </div>
            <div class="bg-slate-50 rounded-xl p-4 border border-slate-100">
                <h2 class="font-bold text-slate-800 mb-1">Rekening Resmi &amp; Kontak</h2>
                <p class="text-slate-600 text-xs leading-relaxed">{{ $institutionBank }}<br>WhatsApp: {{ $institutionWhatsapp }}</p>
            </div>
        </div>
    </div>
</div>
@endsection
