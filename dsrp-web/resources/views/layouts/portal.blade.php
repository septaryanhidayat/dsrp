@extends('layouts.app')

@section('body')
@php $user = auth()->user(); @endphp
<div class="min-h-screen flex flex-col lg:flex-row">
    {{-- Sidebar --}}
    <aside class="w-full lg:w-64 bg-emerald-900 text-white shrink-0 flex flex-col">
        <div class="p-5 border-b border-emerald-800 flex items-center justify-between">
            <div>
                <a href="{{ route('home') }}" class="inline-block bg-white rounded-xl px-2.5 py-1.5">
                    <img src="{{ asset('images/dsrp-logo.png') }}" alt="DSRP" class="h-8 w-auto object-contain">
                </a>
                <p class="text-xs text-emerald-200 mt-1.5">{{ ucfirst($user->role) }} Panel</p>
            </div>
            <button type="button" onclick="document.getElementById('sidebar-nav').classList.toggle('hidden')" class="lg:hidden px-2.5 py-1 rounded bg-emerald-800 text-xs">
                Menu
            </button>
        </div>

        <nav id="sidebar-nav" class="hidden lg:flex flex-col flex-1 p-3 space-y-1 text-sm">
            <p class="px-3 pt-2 pb-1 text-[11px] uppercase tracking-wider text-emerald-300 font-semibold">Portal Relawan</p>
            <a href="{{ route('portal.dashboard') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('portal.dashboard') ? 'bg-emerald-700 font-semibold' : 'hover:bg-emerald-800' }}">
                Dashboard &amp; Ranking
            </a>
            <a href="{{ route('portal.donations.create') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('portal.donations.create') ? 'bg-emerald-700 font-semibold' : 'hover:bg-emerald-800' }}">
                Input Donasi Multi-Item
            </a>
            <a href="{{ route('portal.history') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('portal.history') ? 'bg-emerald-700 font-semibold' : 'hover:bg-emerald-800' }}">
                Riwayat &amp; Invoice
            </a>

            @if($user->isAdmin() || $user->isPembina())
                <p class="px-3 pt-4 pb-1 text-[11px] uppercase tracking-wider text-emerald-300 font-semibold">Pembina Halaqah</p>
                <a href="{{ route('portal.pembina') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('portal.pembina') ? 'bg-emerald-700 font-semibold' : 'hover:bg-emerald-800' }}">
                    Dashboard Halaqah
                </a>
            @endif

            @if($user->isAdmin())
                <p class="px-3 pt-4 pb-1 text-[11px] uppercase tracking-wider text-emerald-300 font-semibold">Administrator</p>
                <a href="{{ route('admin.rekap.index') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('admin.rekap.*') ? 'bg-emerald-700 font-semibold' : 'hover:bg-emerald-800' }}">
                    Rekap &amp; Verifikasi Donasi
                </a>
                <a href="{{ route('admin.ai.index') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('admin.ai.*') ? 'bg-emerald-700 font-semibold' : 'hover:bg-emerald-800' }}">
                    Analisa AI Gemini
                </a>
                <a href="{{ route('admin.halaqahs.index') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('admin.halaqahs.*') ? 'bg-emerald-700 font-semibold' : 'hover:bg-emerald-800' }}">
                    Kelola Halaqah
                </a>
                <a href="{{ route('admin.users.index') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('admin.users.*') ? 'bg-emerald-700 font-semibold' : 'hover:bg-emerald-800' }}">
                    Kelola User &amp; Relawan
                </a>
                <a href="{{ route('admin.master.index') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('admin.master.*') ? 'bg-emerald-700 font-semibold' : 'hover:bg-emerald-800' }}">
                    Master Program &amp; Konten
                </a>
                <a href="{{ route('admin.logs.index') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('admin.logs.*') ? 'bg-emerald-700 font-semibold' : 'hover:bg-emerald-800' }}">
                    Log Aktivitas
                </a>
                <a href="{{ route('admin.settings.index') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('admin.settings.*') ? 'bg-emerald-700 font-semibold' : 'hover:bg-emerald-800' }}">
                    Pengaturan Sistem &amp; AI
                </a>
            @endif

            <div class="pt-4 mt-auto border-t border-emerald-800">
                <a href="{{ route('home') }}" class="block px-3 py-2 rounded-lg text-emerald-200 hover:bg-emerald-800 text-xs">
                    &larr; Lihat Website Publik
                </a>
                <form method="POST" action="{{ route('logout') }}" class="mt-1">
                    @csrf
                    <button type="submit" class="w-full text-left px-3 py-2 rounded-lg text-amber-300 hover:bg-emerald-800 text-xs font-semibold cursor-pointer">
                        Keluar ({{ $user->name }})
                    </button>
                </form>
            </div>
        </nav>
    </aside>

    {{-- Main Content --}}
    <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">@yield('heading', 'Dashboard')</h1>
                @hasSection('subheading')
                    <p class="text-sm text-slate-500 mt-0.5">@yield('subheading')</p>
                @endif
            </div>
            @yield('header_actions')
        </div>

        @if(session('success'))
            <div class="mb-4 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800 font-medium">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="mb-4 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800 font-medium">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-4 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</div>
@endsection
