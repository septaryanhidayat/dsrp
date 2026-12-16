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

        <p class="text-[#1a5d1a] font-bold text-sm sm:text-base">{{ $aboutHeadline }}</p>
        <div class="dsrp-prose text-sm sm:text-base">
            {!! \App\Support\RichText::renderRichContent($aboutDescription) !!}
        </div>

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

        @if(!empty($volunteersPreview))
            <div class="bg-[#f8faf7] rounded-2xl p-5 border border-[#dce8d8]">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <div>
                        <h3 class="font-extrabold text-[#1a5d1a] text-sm sm:text-base">Tim &amp; Relawan DSRP ({{ $volunteerTotalCount ?? count($volunteersPreview) }} Relawan)</h3>
                        <p class="text-xs text-slate-500">Para relawan resmi penghimpunan dan penyaluran ZISWAF Dompet Sosial Robbani Peduli.</p>
                    </div>
                    <a href="{{ route('public.volunteers') }}" class="px-3.5 py-1.5 rounded-xl bg-[#1a5d1a] text-white text-xs font-bold hover:opacity-95">
                        Lihat Semua Foto Relawan &rarr;
                    </a>
                </div>
                <div class="grid grid-cols-4 sm:grid-cols-6 md:grid-cols-12 gap-2.5">
                    @foreach($volunteersPreview as $vp)
                        <a href="{{ route('public.volunteers') }}" title="{{ $vp['name'] }} ({{ $vp['formatted_code'] }})" class="group block text-center">
                            @if(!empty($vp['avatar_image_url']) && ($vp['avatar_image_url'] !== ($vp['card_image_url'] ?? '')))
                                <img src="{{ $vp['avatar_image_url'] }}" alt="{{ $vp['name'] }}" loading="lazy"
                                     onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');"
                                     class="w-12 h-12 sm:w-14 sm:h-14 mx-auto rounded-full object-cover object-top border-2 border-[#4caf50] group-hover:scale-105 transition">
                                <div class="hidden w-12 h-12 sm:w-14 sm:h-14 mx-auto rounded-full bg-[#f1f8e9] border-2 border-[#4caf50] text-[#1a5d1a] flex items-center justify-center font-extrabold text-sm">
                                    {{ strtoupper(substr($vp['name'], 0, 1)) }}
                                </div>
                            @elseif(!empty($vp['avatar_image_url']))
                                <img src="{{ $vp['avatar_image_url'] }}" alt="{{ $vp['name'] }}" loading="lazy"
                                     onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');"
                                     class="w-12 h-12 sm:w-14 sm:h-14 mx-auto rounded-full object-cover object-top border-2 border-[#4caf50] group-hover:scale-105 transition">
                                <div class="hidden w-12 h-12 sm:w-14 sm:h-14 mx-auto rounded-full bg-[#f1f8e9] border-2 border-[#4caf50] text-[#1a5d1a] flex items-center justify-center font-extrabold text-sm">
                                    {{ strtoupper(substr($vp['name'], 0, 1)) }}
                                </div>
                            @else
                                <div class="w-12 h-12 sm:w-14 sm:h-14 mx-auto rounded-full bg-[#f1f8e9] border-2 border-[#4caf50] text-[#1a5d1a] flex items-center justify-center font-extrabold text-sm group-hover:scale-105 transition">
                                    {{ strtoupper(substr($vp['name'], 0, 1)) }}
                                </div>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        @php
            $showProgCard = $programCard['enabled'] ?? true;
            $showStratCard = $strategyCard['enabled'] ?? true;
        @endphp

        @if($showProgCard || $showStratCard)
            <div class="grid grid-cols-1 {{ ($showProgCard && $showStratCard) ? 'md:grid-cols-2' : '' }} gap-6 pt-2">
                @if($showProgCard)
                    <div class="bg-slate-50 rounded-2xl p-4 sm:p-5 border border-slate-100 space-y-3">
                        <h3 class="font-bold text-slate-800 text-sm sm:text-base">{{ $programCard['title'] ?? 'Daftar Program ZISWAF DSRP 1447 H' }}</h3>
                        <img src="{{ $programCard['image_url'] ?? asset('images/program-ziswaf-1447h.jpeg') }}"
                             alt="{{ $programCard['title'] ?? 'Program ZISWAF' }}"
                             class="w-full rounded-xl object-contain shadow-xs bg-white">
                        @if(!empty($programCard['description']))
                            <div class="dsrp-prose text-xs sm:text-sm text-slate-700 pt-1">
                                {!! \App\Support\RichText::renderRichContent($programCard['description']) !!}
                            </div>
                        @endif
                    </div>
                @endif

                @if($showStratCard)
                    <div class="bg-slate-50 rounded-2xl p-4 sm:p-5 border border-slate-100 flex flex-col justify-between gap-4">
                        <div class="space-y-3">
                            <h3 class="font-bold text-slate-800 text-sm sm:text-base">{{ $strategyCard['title'] ?? 'Strategi Pemenangan ZISWAF' }}</h3>
                            <img src="{{ $strategyCard['image_url'] ?? asset('images/info-grafis-2026.png') }}"
                                 alt="{{ $strategyCard['title'] ?? 'Infografis ZISWAF DSRP' }}"
                                 class="w-full rounded-xl object-contain shadow-xs bg-white">
                            @if(!empty($strategyCard['description']))
                                <div class="dsrp-prose text-xs sm:text-sm text-slate-700 pt-1">
                                    {!! \App\Support\RichText::renderRichContent($strategyCard['description']) !!}
                                </div>
                            @endif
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
                @endif
            </div>
        @endif
    </div>
</div>
@endsection
