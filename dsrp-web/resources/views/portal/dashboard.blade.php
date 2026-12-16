@extends('layouts.portal')

@section('title', 'Beranda Portal Relawan - DSRP')
@section('is_portal_home', '1')

@section('content')
@php
    $gStats = $summary['global_stats'] ?? ['total_collected' => 0, 'target' => 150000000, 'percentage' => 0];
    $uStats = $summary['user_stats'] ?? ['total_collected' => 0, 'target' => 2500000, 'percentage' => 0, 'rank' => '-', 'transaction_count' => 0];
    $recentDonations = $summary['recent_donations'] ?? collect();
    $topRelawans = ($summary['top_leaderboard'] ?? collect())->take(10);
    $gPct = min(100, (float) ($gStats['percentage'] ?? 0));
    $uPct = min(100, (float) ($uStats['percentage'] ?? 0));

    $banners = ($heroBanners ?? collect())->map(fn ($b) => [
        'img' => $b->image_url,
        'title' => $b->title,
        'url' => $b->resolvedLinkUrl(),
    ])->all();
    if ($banners === []) {
        $banners = [
            ['img' => asset('images/banners/banner-quran.webp'), 'title' => 'Cari Berkah Sedekah Al-Quran', 'url' => route('public.campaigns.index')],
            ['img' => asset('images/banners/banner-semeru.png'), 'title' => '#PeduliSemeru', 'url' => route('public.campaigns.index')],
            ['img' => asset('images/banners/banner-sumatera.webp'), 'title' => '#PeduliSumatera', 'url' => route('public.campaigns.index')],
            ['img' => asset('images/banners/banner-beasiswa.webp'), 'title' => 'Beasiswa Anak Negeri', 'url' => route('public.campaigns.index')],
            ['img' => asset('images/banners/banner-ifthar.webp'), 'title' => 'Ifthar Bahagia Ramadhan', 'url' => route('public.campaigns.index')],
        ];
    }

    $infos = ($campaigns ?? collect())->map(fn ($c) => [
        'title' => $c->title,
        'desc' => \App\Support\RichText::plainSummary($c->summary ?: $c->content, 95),
        'full' => \App\Support\RichText::plainSummary($c->content ?: $c->summary, 420),
        'img_url' => $c->cover_image_url ?: asset('images/programs/sembako-bahagia.jpg'),
    ])->all();

    if ($infos === []) {
        $infos = [
            [
                'title' => 'Mari Berbagi untuk Sesama',
                'desc' => 'Bantu penuhi kebutuhan pangan pokok keluarga dhuafa di sekitar kita.',
                'full' => 'Uluran tangan Anda melalui paket Sembako Bahagia Rp 100.000 sangat berarti bagi keluarga pra-sejahtera.',
                'img_url' => asset('images/programs/sembako-bahagia.jpg'),
            ],
            [
                'title' => 'Tunaikan Fidyah bagi Sesama',
                'desc' => 'Sempurnakan kewajiban dengan memberi makan fakir miskin secara amanah.',
                'full' => 'Bayar fidyah Anda dengan mudah dan amanah sebesar Rp 45.000/hari untuk kaum dhuafa.',
                'img_url' => asset('images/programs/fidyah.jpg'),
            ],
            [
                'title' => 'Zakat Fitrah untuk Sesama',
                'desc' => 'Sucikan hati dengan menyalurkan zakat fitrah tepat sasaran.',
                'full' => 'Salurkan zakat fitrah sebesar Rp 37.500 agar para mustahik ikut berbahagia di hari raya.',
                'img_url' => asset('images/programs/zakat-fitrah.jpg'),
            ],
            [
                'title' => 'Berbagi Buka untuk Sesama',
                'desc' => 'Sedekah hidangan berbuka dan sahur bagi santri & pejuang nafkah.',
                'full' => 'Indahnya berbagi paket Ifthar & Sahur Berkah mulai Rp 35.000 per porsi.',
                'img_url' => asset('images/programs/ifthar-sahur.jpg'),
            ],
        ];
    }
@endphp

<div class="space-y-6 pb-4">
    {{-- 1. Hero Banner Carousel (full-bleed rounded cards matching main website) --}}
    <div class="relative">
        <div class="overflow-hidden rounded-[20px]">
            <div class="relative overflow-hidden rounded-[18px]">
                <div id="portal-slides" class="flex transition-transform duration-500 ease-out">
                    @foreach($banners as $b)
                        <div class="min-w-full md:min-w-[50%] px-0 md:px-1.5 box-border">
                            <a href="{{ $b['url'] }}" class="block aspect-[1280/669] rounded-[18px] overflow-hidden bg-white border border-[#dce8d8] shadow-[0_6px_22px_rgba(26,93,26,0.08)]">
                                <img src="{{ $b['img'] }}" alt="{{ $b['title'] }}" class="w-full h-full object-contain hover:scale-[1.01] transition duration-300 block">
                            </a>
                        </div>
                    @endforeach
                </div>

                <button type="button" onclick="movePortalSlide(-1)" aria-label="Slide sebelumnya"
                        class="absolute left-2.5 top-1/2 -translate-y-1/2 w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-black/30 hover:bg-black/50 text-white flex items-center justify-center transition cursor-pointer">
                    <i class="fas fa-chevron-left text-xs"></i>
                </button>
                <button type="button" onclick="movePortalSlide(1)" aria-label="Slide berikutnya"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-black/30 hover:bg-black/50 text-white flex items-center justify-center transition cursor-pointer">
                    <i class="fas fa-chevron-right text-xs"></i>
                </button>
            </div>

            @if(($geminiEnabled ?? false) || session('ai_coaching'))
                <div class="bg-[#fff8ed] rounded-[20px] p-5 sm:p-6 border border-[#ffcc80] shadow-xs">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <span class="w-9 h-9 rounded-xl bg-[#ff8a00] text-white flex items-center justify-center shrink-0">
                                <i class="fas fa-wand-magic-sparkles text-sm"></i>
                            </span>
                            <div>
                                <h2 class="text-sm sm:text-base font-extrabold text-[#c75b00]">Evaluasi &amp; Saran Strategi Saya</h2>
                                <p class="text-[11px] text-slate-600">Tips praktis otomatis untuk mencapai target penghimpunan pribadi Anda</p>
                            </div>
                        </div>
                        @if($geminiEnabled ?? false)
                            <form method="POST" action="{{ route('portal.ai.coaching') }}">
                                @csrf
                                @if(session('ai_coaching'))
                                    <input type="hidden" name="refresh" value="1">
                                @endif
                                <button type="submit"
                                        class="px-3.5 py-2 rounded-xl bg-[#ff8a00] hover:bg-[#e67800] text-white text-xs font-extrabold shadow-xs transition cursor-pointer">
                                    <i class="fas fa-bolt mr-1"></i> {{ session('ai_coaching') ? 'Perbarui Saran' : 'Minta Saran Strategi' }}
                                </button>
                            </form>
                        @endif
                    </div>
                    @if(session('ai_coaching'))
                        <div class="mt-4 pt-3.5 border-t border-[#ffe0b2] dsrp-prose text-xs sm:text-sm text-slate-800">
                            {!! \App\Support\RichText::renderAiMarkdown(session('ai_coaching')) !!}
                        </div>
                    @endif
                </div>
            @endif
        </div>
        <div id="portal-dots" class="flex justify-center gap-1.5 mt-2.5">
            @foreach($banners as $idx => $b)
                <button type="button" onclick="goPortalSlide({{ $idx }})" aria-label="Slide {{ $idx + 1 }}"
                        class="h-2 rounded-full transition-all cursor-pointer {{ $idx === 0 ? 'w-5 bg-[#1a5d1a]' : 'w-2 bg-slate-300' }}"></button>
            @endforeach
        </div>
    </div>

    {{-- 2. Quick Menu Card (Bold, Thick, Balanced Green + Orange SVG Icons matching DSRP Main Website) --}}
    @php
        $canMonitor = auth()->user()->isAdmin() || auth()->user()->isPembina();
        $quickMenus = [
            [
                'label' => 'Input Donasi',
                'href' => route('portal.donations.create'),
                'svg' => '<svg viewBox="0 0 40 40" class="w-9 h-9" fill="none"><rect x="4" y="6" width="23" height="27" rx="5" fill="#2E7D32"/><rect x="8" y="11" width="15" height="3.2" rx="1.6" fill="#FFFFFF"/><rect x="8" y="17" width="10" height="3.2" rx="1.6" fill="#A5D67A"/><rect x="8" y="23" width="8" height="3.2" rx="1.6" fill="#A5D67A"/><circle cx="28" cy="26" r="9" fill="#FF8A00" stroke="#FFFFFF" stroke-width="2"/><path d="M24 26.2l2.6 2.6 5.2-5.4" stroke="#FFFFFF" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/></svg>',
            ],
            [
                'label' => 'Riwayat',
                'href' => route('portal.history'),
                'svg' => '<svg viewBox="0 0 40 40" class="w-9 h-9" fill="none"><circle cx="21" cy="20" r="14" fill="#4CAF50"/><circle cx="21" cy="20" r="9.5" fill="#FFFFFF"/><path d="M21 13v7.5l5.5 3.2" stroke="#1A5D1A" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/><path d="M9.5 11.5C6.5 15.5 6 21 8 25.5" stroke="#FF8A00" stroke-width="3.6" stroke-linecap="round"/><path d="M5 10.5l5.8-1 1 5.6-6.8-4.6z" fill="#FF8A00"/><circle cx="29" cy="29" r="6.5" fill="#FF8A00" stroke="#FFFFFF" stroke-width="1.8"/><rect x="26.3" y="27.8" width="5.4" height="2.4" rx="1.2" fill="#FFFFFF"/></svg>',
            ],
            [
                'label' => 'Peringkat',
                'href' => route('portal.ranking'),
                'svg' => '<svg viewBox="0 0 40 40" class="w-9 h-9" fill="none"><path d="M8 9h5v8c0 2.5-1.8 4-5 3.5V9zM32 9h-5v8c0 2.5 1.8 4 5 3.5V9z" fill="#1A5D1A"/><path d="M11 6h18v11a9 9 0 0 1-18 0V6z" fill="#FF8A00"/><path d="M16 33h8l-1.5-7h-5L16 33z" fill="#2E7D32"/><rect x="11" y="32.5" width="18" height="4" rx="2" fill="#1A5D1A"/><path d="M20 9.5l1.6 3.2 3.5.5-2.5 2.4.6 3.5-3.2-1.7-3.2 1.7.6-3.5-2.5-2.4 3.5-.5L20 9.5z" fill="#FFFFFF"/></svg>',
            ],
        ];
        if ($canMonitor) {
            $quickMenus[] = [
                'label' => 'Kelompok',
                'href' => route('portal.pembina'),
                'svg' => '<svg viewBox="0 0 40 40" class="w-9 h-9" fill="none"><circle cx="10.5" cy="14" r="4.5" fill="#4CAF50"/><path d="M3 31c0-5 3.3-8.5 7.5-8.5s7.5 3.5 7.5 8.5H3z" fill="#1A5D1A"/><circle cx="29.5" cy="14" r="4.5" fill="#4CAF50"/><path d="M22 31c0-5 3.3-8.5 7.5-8.5S37 26 37 31H22z" fill="#1A5D1A"/><circle cx="20" cy="12" r="5.5" fill="#FF8A00" stroke="#FFFFFF" stroke-width="1.6"/><path d="M10.5 33.5c0-6 4.2-10 9.5-10s9.5 4 9.5 10H10.5z" fill="#FF8A00" stroke="#FFFFFF" stroke-width="1.6"/></svg>',
            ];
        }
        $quickMenus = array_merge($quickMenus, [
            [
                'label' => 'Profil Saya',
                'href' => route('portal.profile'),
                'svg' => '<svg viewBox="0 0 40 40" class="w-9 h-9" fill="none"><rect x="3" y="7" width="34" height="26" rx="5" fill="#2E7D32"/><circle cx="13.5" cy="16.5" r="4.2" fill="#FF8A00"/><path d="M7.5 28c.8-3.8 3.1-5.8 6-5.8s5.2 2 6 5.8H7.5z" fill="#FF8A00"/><rect x="22" y="14" width="11" height="3.2" rx="1.6" fill="#FFFFFF"/><rect x="22" y="20" width="9" height="3" rx="1.5" fill="#A5D67A"/><rect x="22" y="25.5" width="7" height="3" rx="1.5" fill="#FFB74D"/></svg>',
            ],
            [
                'label' => 'Hitung Zakat',
                'href' => route('public.zakat'),
                'svg' => '<svg viewBox="0 0 40 40" class="w-9 h-9" fill="none"><rect x="7" y="4" width="26" height="32" rx="5" fill="#1A5D1A"/><rect x="11" y="8" width="18" height="7" rx="2" fill="#FF8A00"/><rect x="11" y="18" width="4.8" height="4.5" rx="1.2" fill="#7ED321"/><rect x="17.6" y="18" width="4.8" height="4.5" rx="1.2" fill="#7ED321"/><rect x="24.2" y="18" width="4.8" height="4.5" rx="1.2" fill="#FFB74D"/><rect x="11" y="24.5" width="4.8" height="4.5" rx="1.2" fill="#FFFFFF"/><rect x="17.6" y="24.5" width="4.8" height="4.5" rx="1.2" fill="#FFFFFF"/><rect x="24.2" y="24.5" width="4.8" height="8" rx="1.2" fill="#FF8A00"/></svg>',
            ],
            [
                'label' => 'Relawan',
                'href' => route('public.volunteers'),
                'svg' => '<svg viewBox="0 0 40 40" class="w-9 h-9" fill="none"><path d="M12 24l-2 12 10-4.5L30 36l-2-12H12z" fill="#FF8A00"/><circle cx="20" cy="16" r="12" fill="#2E7D32" stroke="#FFFFFF" stroke-width="1.6"/><circle cx="20" cy="13.5" r="3.8" fill="#FFFFFF"/><path d="M13.5 22.5c.8-3 3.2-4.6 6.5-4.6s5.7 1.6 6.5 4.6" fill="#FFB74D"/></svg>',
            ],
            [
                'label' => 'Info',
                'onclick' => 'showAppInfo()',
                'svg' => '<svg viewBox="0 0 40 40" class="w-9 h-9" fill="none"><circle cx="20" cy="20" r="15" fill="#2E7D32"/><circle cx="20" cy="12.5" r="2.8" fill="#FF8A00"/><rect x="17.5" y="17.5" width="5" height="12" rx="2.5" fill="#FFFFFF"/><circle cx="31" cy="9" r="5" fill="#FF8A00" stroke="#FFFFFF" stroke-width="1.8"/></svg>',
            ],
            [
                'label' => 'Panduan',
                'href' => route('portal.faq'),
                'svg' => '<svg viewBox="0 0 40 40" class="w-9 h-9" fill="none"><path d="M6 10a5 5 0 0 1 5-5h18a5 5 0 0 1 5 5v14a5 5 0 0 1-5 5H16l-7.5 6v-6H11a5 5 0 0 1-5-5V10z" fill="#2E7D32"/><path d="M15.8 14.2a4.3 4.3 0 0 1 8.4 1.2c0 2.6-4.2 3-4.2 5.4" stroke="#FF8A00" stroke-width="3.4" stroke-linecap="round"/><circle cx="20" cy="25.2" r="2.1" fill="#FFB74D"/></svg>',
            ],
        ]);
    @endphp
    <section class="bg-white rounded-[20px] p-4 sm:p-5 border border-[#dce8d8] shadow-[0_6px_22px_rgba(26,93,26,0.05)]">
        <div class="grid {{ $canMonitor ? 'grid-cols-3 sm:grid-cols-5 lg:grid-cols-9' : 'grid-cols-4 lg:grid-cols-8' }} gap-2.5 sm:gap-3">
            @foreach($quickMenus as $qm)
                @if(!empty($qm['onclick']))
                    <button type="button" onclick="{{ $qm['onclick'] }}"
                            class="group p-2 rounded-2xl hover:bg-[#f1f8e9] text-center transition block w-full cursor-pointer">
                        <div class="w-13 h-13 sm:w-14 sm:h-14 mx-auto mb-1.5 rounded-[15px] bg-white border-2 border-[#66c21a] shadow-[0_3px_10px_rgba(26,93,26,0.08)] flex items-center justify-center group-hover:scale-105 group-hover:border-[#ff8a00] transition">
                            {!! $qm['svg'] !!}
                        </div>
                        <span class="text-xs font-bold text-slate-700 group-hover:text-[#1a5d1a] block truncate">{{ $qm['label'] }}</span>
                    </button>
                @else
                    <a href="{{ $qm['href'] }}"
                       class="group p-2 rounded-2xl hover:bg-[#f1f8e9] text-center transition block">
                        <div class="w-13 h-13 sm:w-14 sm:h-14 mx-auto mb-1.5 rounded-[15px] bg-white border-2 border-[#66c21a] shadow-[0_3px_10px_rgba(26,93,26,0.08)] flex items-center justify-center group-hover:scale-105 group-hover:border-[#ff8a00] transition">
                            {!! $qm['svg'] !!}
                        </div>
                        <span class="text-xs font-bold text-slate-700 group-hover:text-[#1a5d1a] block truncate">{{ $qm['label'] }}</span>
                    </a>
                @endif
            @endforeach
        </div>
    </section>

    {{-- 3. Global & Personal Progress + Top 5 Relawan / Recent Donations --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-7 space-y-5">
            {{-- Pencapaian Global Card --}}
            <div class="bg-white rounded-[20px] p-5 sm:p-6 border border-[#dce8d8] shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <div>
                        <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#4caf50]">Penghimpunan Bersama</span>
                        <h2 class="text-base sm:text-lg font-extrabold text-[#1a5d1a]">Progress Global DSRP</h2>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-[#f1f8e9] border border-[#a5d67a] text-[#1a5d1a] text-xs font-extrabold">
                        {{ $gStats['percentage'] ?? 0 }}% Tercapai
                    </span>
                </div>
                <div class="flex flex-wrap items-baseline justify-between gap-2 mb-3">
                    <div class="text-2xl sm:text-3xl font-extrabold text-[#1a5d1a]">
                        Rp {{ number_format($gStats['total_collected'] ?? 0, 0, ',', '.') }}
                    </div>
                    <div class="text-xs sm:text-sm font-semibold text-slate-500">
                        Target Rp {{ number_format($gStats['target'] ?? 0, 0, ',', '.') }}
                    </div>
                </div>
                <div class="h-3.5 bg-[#eef5ec] rounded-full overflow-hidden mb-4">
                    <div class="h-full bg-gradient-to-r from-[#1a5d1a] via-[#4caf50] to-[#7ed321] rounded-full transition-all duration-700"
                         style="width: {{ $gPct }}%"></div>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-100 text-xs">
                    <div class="text-slate-600">
                        Capaian Pribadi: <strong class="text-[#1a5d1a]">Rp {{ number_format($uStats['total_collected'] ?? 0, 0, ',', '.') }}</strong>
                        ({{ $uStats['transaction_count'] ?? 0 }} transaksi &bull; {{ $uPct }}%)
                    </div>
                    <a href="{{ route('portal.donations.create') }}"
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-gradient-to-r from-[#1a5d1a] to-[#4caf50] text-white font-bold shadow-xs hover:opacity-95 transition">
                        <i class="fas fa-plus"></i> Input Donasi
                    </a>
                </div>
            </div>

            {{-- Transaksi Terbaru Saya --}}
            <div class="bg-white rounded-[20px] p-5 sm:p-6 border border-[#dce8d8] shadow-xs">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <h2 class="text-base font-extrabold text-[#1a5d1a]">Setoran Terbaru Saya</h2>
                    <a href="{{ route('portal.history') }}" class="text-xs font-bold text-[#4caf50] hover:underline">Lihat Semua &rarr;</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($recentDonations as $rd)
                        <div class="py-2.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="font-bold text-sm text-slate-800 truncate">{{ $rd->donor_name }}</div>
                                <div class="text-[11px] text-slate-500">
                                    {{ $rd->donation_date->format('d M Y') }} &bull; {{ $rd->payment_channel_name }}
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="font-extrabold text-sm text-[#1a5d1a]">Rp {{ number_format($rd->total_amount, 0, ',', '.') }}</div>
                                @php
                                    $rdBadge = match ($rd->verification_status) {
                                        'pending' => ['cls' => 'bg-[#fff3e0] text-[#e65100]', 'lbl' => 'Pending'],
                                        'rejected' => ['cls' => 'bg-red-50 text-red-600', 'lbl' => 'Ditolak'],
                                        default => ['cls' => 'bg-[#f1f8e9] text-[#1a5d1a]', 'lbl' => 'Verified'],
                                    };
                                @endphp
                                <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold {{ $rdBadge['cls'] }}">
                                    {{ $rdBadge['lbl'] }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 py-5 text-center">Belum ada transaksi pribadi tercatat.</p>
                    @endforelse
                </div>
            </div>

            @if(($geminiEnabled ?? false) || session('ai_coaching'))
                <div class="bg-[#fff8ed] rounded-[20px] p-5 sm:p-6 border border-[#ffcc80] shadow-xs">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <span class="w-9 h-9 rounded-xl bg-[#ff8a00] text-white flex items-center justify-center shrink-0">
                                <i class="fas fa-wand-magic-sparkles text-sm"></i>
                            </span>
                            <div>
                                <h2 class="text-sm sm:text-base font-extrabold text-[#c75b00]">Evaluasi &amp; Saran Strategi Saya</h2>
                                <p class="text-[11px] text-slate-600">Tips praktis otomatis untuk mencapai target penghimpunan pribadi Anda</p>
                            </div>
                        </div>
                        @if($geminiEnabled ?? false)
                            <form method="POST" action="{{ route('portal.ai.coaching') }}">
                                @csrf
                                @if(session('ai_coaching'))
                                    <input type="hidden" name="refresh" value="1">
                                @endif
                                <button type="submit"
                                        class="px-3.5 py-2 rounded-xl bg-[#ff8a00] hover:bg-[#e67800] text-white text-xs font-extrabold shadow-xs transition cursor-pointer">
                                    <i class="fas fa-bolt mr-1"></i> {{ session('ai_coaching') ? 'Perbarui Saran' : 'Minta Saran Strategi' }}
                                </button>
                            </form>
                        @endif
                    </div>
                    @if(session('ai_coaching'))
                        <div class="mt-4 pt-3.5 border-t border-[#ffe0b2] dsrp-prose text-xs sm:text-sm text-slate-800">
                            {!! \App\Support\RichText::renderAiMarkdown(session('ai_coaching')) !!}
                        </div>
                    @endif
                </div>
            @endif
        </div>

        {{-- Top 10 Relawan Leaderboard Card (with real imported photos) --}}
        <div class="lg:col-span-5 bg-white rounded-[20px] p-5 sm:p-6 border border-[#dce8d8] shadow-xs flex flex-col">
            <div class="flex items-center justify-between gap-2 mb-3">
                <div>
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#ff8a00]">Peringkat Realtime</span>
                    <h2 class="text-base sm:text-lg font-extrabold text-[#1a5d1a]">Top 10 Relawan DSRP</h2>
                </div>
                <a href="{{ route('portal.ranking') }}" class="text-xs font-bold text-[#4caf50] hover:underline">Lengkap &rarr;</a>
            </div>
            <div class="divide-y divide-slate-100 flex-1">
                @forelse($topRelawans as $row)
                    <div class="py-2.5 flex items-center gap-3">
                        <div class="w-7 text-center font-extrabold text-xs {{ $row['rank'] === 1 ? 'text-[#ff8a00]' : 'text-slate-500' }}">
                            #{{ $row['rank'] }}
                        </div>
                        @if(!empty($row['profile_photo_url']))
                            <img src="{{ $row['profile_photo_url'] }}" alt="{{ $row['name'] }}"
                                 onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');"
                                 class="w-10 h-10 rounded-full object-cover border border-[#8bc34a] shrink-0">
                            <div class="hidden w-10 h-10 rounded-full bg-[#f1f8e9] border border-[#cde6be] text-[#1a5d1a] flex items-center justify-center font-extrabold text-xs shrink-0">
                                {{ strtoupper(substr($row['name'], 0, 1)) }}
                            </div>
                        @else
                            <div class="w-10 h-10 rounded-full bg-[#f1f8e9] border border-[#cde6be] text-[#1a5d1a] flex items-center justify-center font-extrabold text-xs shrink-0">
                                {{ strtoupper(substr($row['name'], 0, 1)) }}
                            </div>
                        @endif
                        <div class="min-w-0 flex-1">
                            <div class="font-bold text-sm text-slate-800 truncate">{{ $row['name'] }}</div>
                            <div class="text-[11px] text-slate-400 truncate">ID {{ $row['volunteer_code'] ?? '-' }} &bull; {{ $row['transaction_count'] ?? 0 }} transaksi</div>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="font-extrabold text-xs sm:text-sm text-[#1a5d1a]">Rp {{ number_format($row['total_collected'], 0, ',', '.') }}</div>
                            <div class="text-[10px] font-bold text-[#4caf50]">{{ $row['percentage'] }}%</div>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 py-8 text-center">Belum ada data leaderboard.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- 4. Informasi Terkini (styled like Program Kebaikan Bulan Ini on main website) --}}
    <section>
        <div class="flex items-center justify-between gap-2 mb-3.5">
            <h3 class="text-base sm:text-lg font-extrabold text-slate-800">Informasi Terkini</h3>
            <a href="{{ route('public.campaigns.index') }}" class="text-xs font-bold text-[#4caf50] hover:underline">Semua Program &rarr;</a>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-5">
            @foreach($infos as $info)
                <button type="button"
                        data-dsrp-popup="1"
                        data-popup-title="{{ $info['title'] }}"
                        data-popup-msg="{{ $info['full'] }}"
                        data-popup-img="{{ $info['img_url'] }}"
                        class="text-left bg-white rounded-2xl overflow-hidden border border-[#e3ece0] shadow-xs hover:shadow-md hover:-translate-y-0.5 transition cursor-pointer flex flex-col">
                    <div class="aspect-[4/5] w-full overflow-hidden bg-white border-b border-slate-100 p-1.5">
                        <img src="{{ $info['img_url'] }}" alt="{{ $info['title'] }}" class="w-full h-full object-contain">
                    </div>
                    <div class="p-3.5 flex-1 flex flex-col justify-between">
                        <div>
                            <h4 class="text-xs sm:text-sm font-extrabold text-slate-800 line-clamp-2 leading-snug mb-1">{{ $info['title'] }}</h4>
                            <p class="text-[11px] sm:text-xs text-slate-500 line-clamp-2">{{ $info['desc'] }}</p>
                        </div>
                        <span class="mt-2.5 text-[11px] font-bold text-[#4caf50]">Lihat Flyer &rarr;</span>
                    </div>
                </button>
            @endforeach
        </div>
    </section>
</div>

@push('scripts')
<script>
let portalSlideIdx = 0;
const portalTotalSlides = {{ count($banners) }};
function updatePortalSlideUI() {
    const track = document.getElementById('portal-slides');
    if (!track || portalTotalSlides === 0) return;
    const perView = window.innerWidth >= 768 ? 2 : 1;
    const maxIdx = Math.max(0, portalTotalSlides - perView);
    if (portalSlideIdx > maxIdx) portalSlideIdx = 0;
    if (portalSlideIdx < 0) portalSlideIdx = maxIdx;
    track.style.transform = `translateX(-${portalSlideIdx * (100 / perView)}%)`;
    document.querySelectorAll('#portal-dots button').forEach((dot, idx) => {
        dot.className = 'h-2 rounded-full transition-all cursor-pointer ' + (idx === portalSlideIdx ? 'w-5 bg-[#1a5d1a]' : 'w-2 bg-slate-300');
    });
}
function movePortalSlide(delta) {
    portalSlideIdx += delta;
    updatePortalSlideUI();
}
function goPortalSlide(idx) {
    portalSlideIdx = idx;
    updatePortalSlideUI();
}
setInterval(() => movePortalSlide(1), 5000);
window.addEventListener('resize', updatePortalSlideUI);
</script>
@endpush
@endsection
