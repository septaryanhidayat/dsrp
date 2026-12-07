@extends('layouts.app')

@section('title', 'Masuk Portal DSRP')

@section('body')
<div class="min-h-screen flex items-center justify-center bg-gradient-to-br from-emerald-800 via-emerald-700 to-emerald-900 p-4">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-xl p-8">
        <div class="text-center mb-6">
            <span class="inline-block px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-semibold mb-2">
                Dompet Sosial Robbani Peduli
            </span>
            <h1 class="text-2xl font-bold text-slate-900">Login Portal Relawan &amp; Admin</h1>
            <p class="text-sm text-slate-500 mt-1">Masuk untuk mencatat dan memantau penghimpunan ZISWAF.</p>
        </div>

        @if($errors->any())
            <div class="mb-4 rounded-xl bg-red-50 border border-red-200 p-3 text-sm text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus
                    class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-emerald-600 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Kata Sandi</label>
                <input type="password" name="password" required
                    class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-emerald-600 focus:outline-none">
            </div>
            <div class="flex items-center justify-between text-xs">
                <label class="flex items-center gap-2 text-slate-600">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-emerald-600">
                    Ingat saya
                </label>
                <a href="{{ route('home') }}" class="text-emerald-700 hover:underline font-medium">Kembali ke Beranda</a>
            </div>
            <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2.5 rounded-xl transition cursor-pointer">
                Masuk Sekarang
            </button>
        </form>
    </div>
</div>
@endsection
