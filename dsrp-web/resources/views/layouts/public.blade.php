@extends('layouts.app')

@section('body')
<div class="min-h-screen flex flex-col">
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2 font-extrabold text-emerald-700 text-lg tracking-tight">
                <span class="w-8 h-8 rounded-lg bg-emerald-600 text-white flex items-center justify-center text-sm">D</span>
                <span>DSRP</span>
            </a>

            <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-slate-600">
                <a href="{{ route('home') }}" class="hover:text-emerald-700 {{ request()->routeIs('home') ? 'text-emerald-700 font-semibold' : '' }}">Beranda</a>
                <a href="{{ route('public.about') }}" class="hover:text-emerald-700 {{ request()->routeIs('public.about') ? 'text-emerald-700 font-semibold' : '' }}">Tentang Kami</a>
                <a href="{{ route('public.campaigns.index') }}" class="hover:text-emerald-700 {{ request()->routeIs('public.campaigns.*') ? 'text-emerald-700 font-semibold' : '' }}">Program Donasi</a>
                <a href="{{ route('public.zakat') }}" class="hover:text-emerald-700 {{ request()->routeIs('public.zakat') ? 'text-emerald-700 font-semibold' : '' }}">Kalkulator Zakat</a>
                <a href="{{ route('public.articles.index') }}" class="hover:text-emerald-700 {{ request()->routeIs('public.articles.*') ? 'text-emerald-700 font-semibold' : '' }}">Artikel</a>
            </nav>

            <div class="flex items-center gap-2">
                @auth
                    <a href="{{ auth()->user()->isAdmin() ? route('admin.rekap.index') : route('portal.dashboard') }}"
                       class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                        Portal Saya
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                        Login Relawan
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-1">
        @yield('content')
    </main>

    <footer class="bg-slate-900 text-slate-300 mt-16">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-10 grid grid-cols-1 md:grid-cols-3 gap-8 text-sm">
            <div>
                <h3 class="text-white font-bold text-base mb-2">Dompet Sosial Robbani Peduli</h3>
                <p class="text-slate-400 text-xs leading-relaxed">
                    Lembaga sosial penghimpunan dan penyaluran dana Zakat, Infaq, Sedekah, dan Wakaf (ZISWAF) secara amanah dan transparan.
                </p>
            </div>
            <div>
                <h4 class="text-white font-semibold mb-2">Navigasi</h4>
                <ul class="space-y-1.5 text-xs text-slate-400">
                    <li><a href="{{ route('public.campaigns.index') }}" class="hover:text-white">Program Kebaikan</a></li>
                    <li><a href="{{ route('public.zakat') }}" class="hover:text-white">Kalkulator Zakat</a></li>
                    <li><a href="{{ route('public.articles.index') }}" class="hover:text-white">Kabar Penyaluran</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-white">Portal Relawan &amp; Pembina</a></li>
                </ul>
            </div>
            <div>
                <h4 class="text-white font-semibold mb-2">Sekretariat</h4>
                <p class="text-xs text-slate-400 leading-relaxed">
                    Jl. Sarjana Blok A, No. 25 Timbangan, Indralaya Utara, Ogan Ilir, 30862, Sumatera Selatan.<br>
                    WhatsApp: 0853-8449-9599
                </p>
            </div>
        </div>
        <div class="border-t border-slate-800 py-4 text-center text-xs text-slate-500">
            &copy; {{ date('Y') }} Dompet Sosial Robbani Peduli. Seluruh hak cipta dilindungi.
        </div>
    </footer>
</div>
@endsection
