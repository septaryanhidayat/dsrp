@extends('layouts.public')

@section('title', 'Tentang Kami - ' . $institutionName)

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 py-8 sm:py-12 space-y-8">
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-10 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-5">
            <div>
                <span class="inline-block px-3 py-1 rounded-full bg-[#f1f8e9] text-[#33691e] text-xs font-bold mb-2">Profil Lembaga</span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ $institutionName }}</h1>
            </div>
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/dsrp-logo.png') }}" alt="DSRP" class="h-10 object-contain">
                <img src="{{ asset('images/yakesma-logo.png') }}" alt="Mitra Yakesma" class="h-10 object-contain">
            </div>
        </div>

        <p class="text-slate-600 leading-relaxed text-sm sm:text-base">
            Dompet Sosial Robbani Peduli (DSRP) adalah lembaga sosial kemanusiaan yang menghimpun dan menyalurkan dana Zakat, Infaq, Sedekah, dan Wakaf (ZISWAF) melalui dukungan para relawan, kelompok halaqah, serta mitra sinergi seperti Yakesma Sumatera Selatan demi terwujudnya pemberdayaan umat yang amanah dan transparan.
        </p>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
            <div class="bg-[#f1f8e9]/70 rounded-2xl p-5 border border-[#dcedc8]">
                <h2 class="font-bold text-[#1a5d1a] mb-1.5 flex items-center gap-2">
                    <i class="fas fa-map-marker-alt text-[#689f38]"></i> Alamat Sekretariat
                </h2>
                <p class="text-slate-700 text-xs sm:text-sm leading-relaxed">{{ $institutionAddress }}</p>
            </div>
            <div class="bg-[#f1f8e9]/70 rounded-2xl p-5 border border-[#dcedc8]">
                <h2 class="font-bold text-[#1a5d1a] mb-1.5 flex items-center gap-2">
                    <i class="fas fa-university text-[#689f38]"></i> Rekening Resmi &amp; Narahubung
                </h2>
                <p class="text-slate-700 text-xs sm:text-sm leading-relaxed">
                    {{ $institutionBank }}<br>
                    WhatsApp Admin: <strong>{{ $institutionWhatsapp }}</strong>
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2">
            <div class="bg-slate-50 rounded-2xl p-4 border border-slate-100">
                <h3 class="font-bold text-slate-800 text-sm mb-3">Daftar Program ZISWAF DSRP 1447 H</h3>
                <img src="{{ asset('images/program-ziswaf-1447h.jpeg') }}" alt="Program ZISWAF 1447 H" class="w-full rounded-xl object-contain shadow-xs">
            </div>
            <div class="bg-slate-50 rounded-2xl p-4 border border-slate-100 flex flex-col justify-between">
                <div>
                    <h3 class="font-bold text-slate-800 text-sm mb-3">Strategi Pemenangan ZISWAF</h3>
                    <img src="{{ asset('images/info-grafis-2026.png') }}" alt="Infografis ZISWAF DSRP" class="w-full rounded-xl object-contain shadow-xs mb-4">
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('public.campaigns.index') }}" class="flex-1 text-center py-2.5 rounded-xl dsrp-grad text-white font-bold text-xs shadow-xs">
                        Salurkan Donasi
                    </a>
                    <a href="{{ route('public.zakat') }}" class="flex-1 text-center py-2.5 rounded-xl bg-white border border-[#8bc34a] text-[#33691e] font-bold text-xs">
                        Hitung Zakat
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
