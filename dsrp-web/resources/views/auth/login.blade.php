@extends('layouts.public')

@section('title', 'Login Relawan - Dompet Sosial Robbani Peduli')
@section('hide_footer', '1')

@section('content')
<div class="min-h-[calc(100vh-4rem)] md:min-h-[calc(100vh-6.5rem)] dsrp-grad flex items-center justify-center p-4 sm:p-8">
    <div class="w-full max-w-[400px] bg-white/95 backdrop-blur-md rounded-[22px] shadow-[0_20px_50px_rgba(0,0,0,0.18)] border border-white/60 p-7 sm:p-10 text-center">
        <img src="{{ asset('images/dsrp-logo.png') }}" alt="Dompet Sosial Robbani Peduli" class="h-12 sm:h-14 mx-auto mb-3 object-contain">
        <h1 class="text-xl sm:text-2xl font-extrabold text-[#1a5d1a] tracking-tight mb-6">LOGIN RELAWAN</h1>

        @if($errors->any())
            <div class="mb-4 rounded-xl bg-red-50 border border-red-200 p-3 text-xs sm:text-sm text-red-700 text-left font-medium">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
            @csrf
            <div class="text-left">
                <label class="block text-sm font-semibold text-slate-600 mb-1.5 text-center">Username / Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="nama@dsrp.or.id"
                    class="w-full rounded-[10px] border-[1.5px] border-slate-200 bg-[#f9f9f9] focus:bg-white focus:border-[#8bc34a] focus:outline-none px-4 py-3 text-sm sm:text-base transition">
            </div>

            <div class="text-left">
                <label class="block text-sm font-semibold text-slate-600 mb-1.5 text-center">Password</label>
                <input type="password" name="password" required placeholder="••••••••"
                    class="w-full rounded-[10px] border-[1.5px] border-slate-200 bg-[#f9f9f9] focus:bg-white focus:border-[#8bc34a] focus:outline-none px-4 py-3 text-sm sm:text-base transition">
            </div>

            <label class="inline-flex items-center justify-center gap-2 text-sm text-slate-600 cursor-pointer pt-1">
                <input type="checkbox" name="remember" class="w-4 h-4 rounded border-slate-300 text-[#689f38] focus:ring-[#8bc34a]">
                <span>Ingat Saya</span>
            </label>

            <button type="submit"
                class="w-full dsrp-grad hover:opacity-95 text-white font-extrabold text-sm sm:text-base py-3.5 rounded-[12px] shadow-[0_6px_18px_rgba(139,195,74,0.45)] transition transform active:scale-[0.99] cursor-pointer tracking-wide uppercase">
                MASUK SEKARANG
            </button>
        </form>

        <div class="mt-5 pt-4 border-t border-slate-100 text-xs text-slate-500">
            <a href="{{ route('home') }}" class="text-[#33691e] hover:text-[#689f38] font-semibold">
                &larr; Kembali ke Beranda {{ config('app.name') }}
            </a>
        </div>
    </div>
</div>
@endsection
