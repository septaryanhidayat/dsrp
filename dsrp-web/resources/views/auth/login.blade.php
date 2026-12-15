@extends('layouts.public')

@section('title', 'Login Relawan - Dompet Sosial Robbani Peduli')
@section('hide_footer', '1')

@section('content')
@php
    $rawWa = preg_replace('/\D+/', '', (string) \App\Models\Setting::getValue('institution_whatsapp', '6285384499599')) ?: '6285384499599';
    $waAdmin = str_starts_with($rawWa, '0') ? ('62' . substr($rawWa, 1)) : $rawWa;
@endphp
<div class="min-h-[calc(100vh-4rem)] bg-gradient-to-br from-[#f1f8e9] via-[#f8faf8] to-[#fff8ed] flex items-center justify-center p-4 sm:p-8">
    <div class="w-full max-w-4xl bg-white rounded-[28px] shadow-[0_20px_60px_rgba(20,77,23,0.12)] border border-[#dce8d8] overflow-hidden grid grid-cols-1 md:grid-cols-12">

        {{-- Left Brand Showcase Panel --}}
        <div class="md:col-span-5 relative overflow-hidden bg-gradient-to-br from-[#144d17] via-[#1a5d1a] to-[#4caf50] text-white p-7 sm:p-9 flex flex-col justify-between">
            <div class="pointer-events-none absolute -right-12 -top-12 w-48 h-48 rounded-full bg-white/10"></div>
            <div class="pointer-events-none absolute -left-10 -bottom-16 w-44 h-44 rounded-full bg-[#ff8a00]/20"></div>

            <div class="relative z-10 space-y-5">
                <div class="inline-flex items-center bg-white rounded-2xl px-4 py-2.5 shadow-md">
                    <img src="{{ asset('images/dsrp-logo.png') }}" alt="Dompet Sosial Robbani Peduli" class="h-10 w-auto object-contain">
                </div>

                <div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#ff8a00] text-white text-[10px] font-extrabold uppercase tracking-wider mb-3">
                        <i class="fas fa-shield-heart"></i> Portal Resmi DSRP
                    </span>
                    <h2 class="text-xl sm:text-2xl font-extrabold leading-snug">
                        Menghimpun Amanah, Meluaskan Manfaat
                    </h2>
                    <p class="text-white/85 text-xs sm:text-sm mt-2 leading-relaxed">
                        Akses dashboard pelaporan ZISWAF, pantau peringkat kontribusi relawan, dan kelola profil akun Anda secara real-time.
                    </p>
                </div>

                <ul class="hidden md:block space-y-2.5 text-xs text-white/90 pt-2">
                    <li class="flex items-center gap-2.5">
                        <span class="w-6 h-6 rounded-lg bg-white/15 flex items-center justify-center shrink-0"><i class="fas fa-paper-plane text-[#7ed321] text-[11px]"></i></span>
                        <span>Input &amp; cetak kuitansi PDF donasi instan</span>
                    </li>
                    <li class="flex items-center gap-2.5">
                        <span class="w-6 h-6 rounded-lg bg-white/15 flex items-center justify-center shrink-0"><i class="fas fa-trophy text-[#ff8a00] text-[11px]"></i></span>
                        <span>Peringkat &amp; monitor kelompok relawan transparan</span>
                    </li>
                    <li class="flex items-center gap-2.5">
                        <span class="w-6 h-6 rounded-lg bg-white/15 flex items-center justify-center shrink-0"><i class="fas fa-wand-magic-sparkles text-[#7ed321] text-[11px]"></i></span>
                        <span>Rekomendasi strategi cerdas berbasis data real-time</span>
                    </li>
                </ul>
            </div>

            <div class="relative z-10 hidden md:flex items-center justify-between gap-3 pt-6 mt-6 border-t border-white/15">
                <span class="text-[11px] text-white/75 font-medium">Mitra Sinergi Resmi</span>
                <div class="bg-white rounded-xl px-2.5 py-1 shadow-xs">
                    <img src="{{ asset('images/yakesma-logo.png') }}" alt="Yakesma" class="h-6 w-auto object-contain">
                </div>
            </div>
        </div>

        {{-- Right Modern Login Form --}}
        <div class="md:col-span-7 p-7 sm:p-10 flex flex-col justify-center">
            <div class="mb-6">
                <div class="h-1 w-12 rounded-full bg-gradient-to-r from-[#144d17] to-[#ff8a00] mb-3"></div>
                <h1 class="text-2xl font-extrabold text-[#144d17] tracking-tight">LOGIN RELAWAN</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Masuk sebagai Relawan, Pembina Kelompok, atau Administrator</p>
            </div>

            @if($errors->any())
                <div class="mb-5 rounded-xl bg-red-50 border border-red-200 p-3.5 text-xs sm:text-sm text-red-700 font-medium flex items-start gap-2.5">
                    <i class="fas fa-circle-exclamation mt-0.5 shrink-0"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Email atau ID Relawan</label>
                    <div class="relative">
                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-[#1a5d1a] text-sm">
                            <i class="fas fa-id-badge"></i>
                        </span>
                        <input type="text" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="nama@dsrp.or.id atau DS22-04"
                               class="w-full rounded-xl border-[1.5px] border-slate-200 bg-[#f8faf7] focus:bg-white focus:border-[#4caf50] focus:outline-none pl-10 pr-4 py-3 text-sm sm:text-base transition">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Kata Sandi</label>
                    <div class="relative">
                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-[#1a5d1a] text-sm">
                            <i class="fas fa-lock"></i>
                        </span>
                        <input id="login-password-input" type="password" name="password" required placeholder="••••••••"
                               class="w-full rounded-xl border-[1.5px] border-slate-200 bg-[#f8faf7] focus:bg-white focus:border-[#4caf50] focus:outline-none pl-10 pr-11 py-3 text-sm sm:text-base transition">
                        <button type="button" onclick="toggleLoginPassword()" aria-label="Lihat Kata Sandi"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-[#144d17] p-1 cursor-pointer">
                            <i id="login-eye-icon" class="fas fa-eye text-sm"></i>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-1">
                    <label class="inline-flex items-center gap-2 text-xs sm:text-sm text-slate-600 cursor-pointer font-medium">
                        <input type="checkbox" name="remember" class="w-4 h-4 rounded border-slate-300 text-[#4caf50] focus:ring-[#4caf50]">
                        <span>Ingat Sesi Saya</span>
                    </label>
                    <a href="{{ route('public.volunteers') }}" class="text-xs font-bold text-[#ff8a00] hover:underline">
                        Cek ID Relawan &rarr;
                    </a>
                </div>

                <button type="submit"
                        class="w-full bg-gradient-to-r from-[#144d17] via-[#1a5d1a] to-[#4caf50] hover:opacity-95 text-white font-extrabold text-sm sm:text-base py-3.5 rounded-xl shadow-[0_8px_20px_rgba(26,93,26,0.28)] transition transform active:scale-[0.99] cursor-pointer tracking-wide uppercase flex items-center justify-center gap-2">
                    <i class="fas fa-right-to-bracket"></i>
                    <span>MASUK SEKARANG</span>
                </button>
            </form>

            <div class="mt-5 p-3 rounded-xl bg-[#f1f8e9] border border-[#cde6be] flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="w-8 h-8 rounded-lg bg-white border border-[#cde6be] text-[#144d17] flex items-center justify-center shrink-0">
                        <i class="fab fa-android text-base text-[#4caf50]"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="text-xs font-extrabold text-[#144d17] truncate">Aplikasi Android Relawan DSRP</div>
                        <div class="text-[11px] text-slate-600 truncate">Unduh langsung dari server resmi DSRP</div>
                    </div>
                </div>
                <a href="{{ route('public.apk.download') }}"
                   class="shrink-0 px-3 py-1.5 rounded-lg bg-[#ff8a00] hover:bg-[#e67a00] text-white text-xs font-extrabold inline-flex items-center gap-1.5 shadow-sm transition">
                    <i class="fas fa-download text-[11px]"></i> Unduh APK
                </a>
            </div>

            <div class="mt-4 pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                <a href="{{ route('home') }}" class="text-[#144d17] hover:text-[#4caf50] font-bold inline-flex items-center gap-1.5">
                    <i class="fas fa-arrow-left text-[11px]"></i> Kembali ke Beranda
                </a>
                <a href="https://wa.me/{{ $waAdmin }}?text={{ urlencode('Assalamualaikum Admin DSRP, saya membutuhkan bantuan reset kata sandi akun Relawan DSRP.') }}"
                   target="_blank" rel="noopener"
                   class="text-[#2e7d32] hover:underline font-semibold inline-flex items-center gap-1">
                    <i class="fab fa-whatsapp"></i> Lupa Sandi? Hubungi Admin
                </a>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function toggleLoginPassword() {
    const input = document.getElementById('login-password-input');
    const icon = document.getElementById('login-eye-icon');
    if (!input || !icon) return;
    const isPass = input.type === 'password';
    input.type = isPass ? 'text' : 'password';
    icon.classList.toggle('fa-eye', !isPass);
    icon.classList.toggle('fa-eye-slash', isPass);
}
</script>
@endpush
@endsection
