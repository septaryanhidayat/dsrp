@extends('layouts.app')

@section('body_bg', View::getSection('public_body_bg', '#f5f9f2'))

@section('body')
@php
    $waNumber = \App\Models\Setting::getValue('institution_whatsapp', '6285384499599');
    $waDisplay = preg_replace('/^62/', '0', (string) $waNumber);
@endphp
<div class="min-h-screen flex flex-col pb-16 md:pb-0">
    {{-- Top Utility Bar (Desktop, matching old site header) --}}
    <div class="hidden md:block bg-[#1d1f1d] text-slate-200 text-xs">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-10 flex items-center justify-between">
            <div class="flex items-center gap-4 text-slate-300">
                <a href="{{ route('home') }}" aria-label="Facebook DSRP" class="hover:text-[#8bc34a] transition"><i class="fab fa-facebook-f"></i></a>
                <a href="{{ route('home') }}" aria-label="Instagram DSRP" class="hover:text-[#8bc34a] transition"><i class="fab fa-instagram"></i></a>
                <a href="{{ route('home') }}" aria-label="YouTube DSRP" class="hover:text-[#8bc34a] transition"><i class="fab fa-youtube"></i></a>
                <span class="text-slate-500 hidden lg:inline">|</span>
                <span class="hidden lg:inline text-slate-300">Dompet Sosial Robbani Peduli &bull; We Care We Share</span>
            </div>
            <div class="flex items-center gap-4">
                <a href="https://wa.me/{{ $waNumber }}" target="_blank" class="flex items-center gap-1.5 hover:text-[#8bc34a] font-medium">
                    <i class="fas fa-phone-alt text-[#8bc34a]"></i> {{ $waDisplay ?: '085384499599' }}
                </a>
                <a href="{{ route('public.campaigns.index') }}" class="px-3.5 py-1.5 rounded bg-[#4caf50] hover:bg-[#388e3c] text-white font-bold uppercase tracking-wide text-[11px] transition">
                    Donasi Sekarang
                </a>
            </div>
        </div>
    </div>

    {{-- Main Sticky Navbar --}}
    <header class="bg-white/95 backdrop-blur border-b border-slate-200 sticky top-0 z-40 shadow-[0_2px_12px_rgba(0,0,0,0.04)]">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 shrink-0">
                <img src="{{ asset('images/dsrp-logo.png') }}" alt="Dompet Sosial Robbani Peduli" class="h-10 sm:h-11 w-auto object-contain">
            </a>

            <nav class="hidden md:flex items-center gap-6 text-sm font-semibold text-slate-600">
                <a href="{{ route('home') }}" class="hover:text-[#689f38] transition {{ request()->routeIs('home') ? 'text-[#8bc34a] font-bold' : '' }}">Home</a>
                <a href="{{ route('public.about') }}" class="hover:text-[#689f38] transition {{ request()->routeIs('public.about') ? 'text-[#8bc34a] font-bold' : '' }}">Tentang Kami</a>
                <a href="{{ route('public.campaigns.index') }}" class="hover:text-[#689f38] transition {{ request()->routeIs('public.campaigns.*', 'public.donations.*') ? 'text-[#8bc34a] font-bold' : '' }}">Donasi</a>
                <a href="{{ route('public.zakat') }}" class="hover:text-[#689f38] transition {{ request()->routeIs('public.zakat') ? 'text-[#8bc34a] font-bold' : '' }}">Hitung Zakat</a>
                <a href="{{ route('public.articles.index') }}" class="hover:text-[#689f38] transition {{ request()->routeIs('public.articles.*') ? 'text-[#8bc34a] font-bold' : '' }}">Artikel</a>
                @auth
                    <a href="{{ auth()->user()->isAdmin() ? route('admin.rekap.index') : route('portal.dashboard') }}"
                       class="px-3.5 py-1.5 rounded-full dsrp-grad text-white text-xs font-bold shadow-sm hover:opacity-95 transition">
                        Rekap Portal
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="font-bold {{ request()->routeIs('login') ? 'text-[#ff9800]' : 'text-[#689f38] hover:text-[#ff9800]' }} transition">
                        Rekap
                    </a>
                @endauth
            </nav>

            <div class="flex md:hidden items-center gap-2">
                <button type="button" onclick="document.getElementById('mobile-public-menu').classList.toggle('hidden')"
                        aria-label="Menu Navigasi"
                        class="w-10 h-10 rounded-lg border-2 border-[#8bc34a] text-[#33691e] flex items-center justify-center cursor-pointer">
                    <i class="fas fa-bars text-lg"></i>
                </button>
            </div>
        </div>

        {{-- Mobile Dropdown Menu --}}
        <div id="mobile-public-menu" class="hidden md:hidden bg-white border-t border-slate-100 px-4 py-3 space-y-1 text-sm font-semibold text-slate-700 shadow-lg">
            <a href="{{ route('home') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('home') ? 'bg-[#f1f8e9] text-[#33691e]' : '' }}">Home</a>
            <a href="{{ route('public.about') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('public.about') ? 'bg-[#f1f8e9] text-[#33691e]' : '' }}">Tentang Kami</a>
            <a href="{{ route('public.campaigns.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('public.campaigns.*') ? 'bg-[#f1f8e9] text-[#33691e]' : '' }}">Program Donasi</a>
            <a href="{{ route('public.zakat') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('public.zakat') ? 'bg-[#f1f8e9] text-[#33691e]' : '' }}">Hitung Zakat</a>
            <a href="{{ route('public.articles.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('public.articles.*') ? 'bg-[#f1f8e9] text-[#33691e]' : '' }}">Artikel</a>
            <a href="{{ auth()->check() ? route('portal.dashboard') : route('login') }}" class="block px-3 py-2 rounded-lg bg-[#8bc34a] text-white text-center font-bold mt-2">
                {{ auth()->check() ? 'Portal Rekap Relawan' : 'Login Rekap Relawan' }}
            </a>
        </div>
    </header>

    <main class="flex-1">
        @yield('content')
    </main>

    {{-- Footer (hidden on fullscreen login if desired, kept clean everywhere else) --}}
    @unless(View::hasSection('hide_footer'))
    <footer class="bg-[#1b3a1b] text-slate-200 mt-12">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-10 grid grid-cols-1 md:grid-cols-3 gap-8 text-sm">
            <div>
                <div class="inline-block bg-white rounded-xl px-3 py-1.5 mb-3">
                    <img src="{{ asset('images/dsrp-logo.png') }}" alt="DSRP" class="h-8 w-auto object-contain">
                </div>
                <p class="text-slate-300 text-xs leading-relaxed">
                    Dompet Sosial Robbani Peduli adalah lembaga filantropi Islam yang menghimpun dan menyalurkan dana Zakat, Infaq, Sedekah, dan Wakaf (ZISWAF) secara amanah dan transparan.
                </p>
                <div class="mt-3 flex items-center gap-3">
                    <img src="{{ asset('images/yakesma-logo.png') }}" alt="Mitra Yakesma" class="h-7 bg-white rounded px-2 py-0.5 object-contain">
                    <img src="{{ asset('images/payment-icons.png') }}" alt="Metode Bayar" class="h-5 bg-white rounded px-2 py-0.5 object-contain">
                </div>
            </div>
            <div>
                <h4 class="text-white font-bold mb-3">Navigasi Cepat</h4>
                <ul class="space-y-2 text-xs text-slate-300">
                    <li><a href="{{ route('public.about') }}" class="hover:text-[#8bc34a]">Tentang Kami</a></li>
                    <li><a href="{{ route('public.campaigns.index') }}" class="hover:text-[#8bc34a]">Program Kebaikan</a></li>
                    <li><a href="{{ route('public.zakat') }}" class="hover:text-[#8bc34a]">Kalkulator Zakat</a></li>
                    <li><a href="{{ route('public.articles.index') }}" class="hover:text-[#8bc34a]">Kabar Penyaluran</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-[#8bc34a]">Portal Relawan &amp; Pembina</a></li>
                </ul>
            </div>
            <div>
                <h4 class="text-white font-bold mb-3">Sekretariat &amp; Rekening Resmi</h4>
                <p class="text-xs text-slate-300 leading-relaxed">
                    Jl. Sarjana Blok A, No. 25 Timbangan, Indralaya Utara, Ogan Ilir, 30862, Sumatera Selatan.<br>
                    <strong>BSI:</strong> 7303215284 a.n Dompet Sosial Robbani Peduli<br>
                    <strong>WhatsApp:</strong> {{ $waDisplay ?: '0853-8449-9599' }}
                </p>
            </div>
        </div>
        <div class="border-t border-white/10 py-4 text-center text-xs text-slate-400">
            &copy; {{ date('Y') }} Dompet Sosial Robbani Peduli (dsrp.or.id). Seluruh hak cipta dilindungi.
        </div>
    </footer>
    @endunless

    {{-- Mobile Bottom Navigation Bar (matching 11. Test Lighthouse.png) --}}
    <nav class="md:hidden fixed bottom-0 inset-x-0 bg-white border-t border-slate-200 z-40 h-16 px-2 flex items-center justify-around shadow-[0_-4px_15px_rgba(0,0,0,0.06)]">
        <a href="{{ route('home') }}" class="flex flex-col items-center justify-center text-[10px] font-semibold {{ request()->routeIs('home') ? 'text-[#689f38]' : 'text-slate-500' }}">
            <i class="fas fa-home text-base mb-0.5"></i>
            <span>Home</span>
        </a>
        <a href="{{ route('public.zakat') }}" class="flex flex-col items-center justify-center text-[10px] font-semibold {{ request()->routeIs('public.zakat') ? 'text-[#689f38]' : 'text-slate-500' }}">
            <i class="fas fa-calculator text-base mb-0.5"></i>
            <span>Hitung</span>
        </a>
        <a href="{{ route('public.campaigns.index') }}" class="relative -top-3 flex flex-col items-center justify-center">
            <span class="w-12 h-12 rounded-full dsrp-grad text-white flex items-center justify-center shadow-lg border-4 border-white">
                <i class="fas fa-hand-holding-heart text-lg"></i>
            </span>
            <span class="text-[10px] font-bold text-[#33691e] mt-0.5">Donasi</span>
        </a>
        <a href="{{ route('public.articles.index') }}" class="flex flex-col items-center justify-center text-[10px] font-semibold {{ request()->routeIs('public.articles.*') ? 'text-[#689f38]' : 'text-slate-500' }}">
            <i class="fas fa-newspaper text-base mb-0.5"></i>
            <span>Artikel</span>
        </a>
        <a href="{{ auth()->check() ? route('portal.dashboard') : route('login') }}" class="flex flex-col items-center justify-center text-[10px] font-semibold {{ request()->routeIs('login', 'portal.*', 'admin.*') ? 'text-[#689f38]' : 'text-slate-500' }}">
            <i class="fas fa-user-circle text-base mb-0.5"></i>
            <span>{{ auth()->check() ? 'Portal' : 'Akun' }}</span>
        </a>
    </nav>
</div>
@endsection
