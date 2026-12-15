@extends('layouts.portal')

@section('title', 'Profil & Kartu Identitas Relawan - DSRP')

@section('content')
@php
    $collected = (int) ($stats['total_collected'] ?? 0);
    $target = max(1, (int) ($user->personal_target ?: 2500000));
    $pct = min(100, (float) ($stats['percentage'] ?? 0));
@endphp

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 max-w-5xl mx-auto">
    {{-- Left Column: Digital Volunteer ID Card & Performance Summary --}}
    <div class="lg:col-span-5 space-y-5">
        <div class="bg-white rounded-[24px] border border-[#dce8d8] shadow-xs overflow-hidden">
            {{-- Gradient Header Emblem --}}
            <div class="relative overflow-hidden bg-gradient-to-br from-[#144d17] via-[#1a5d1a] to-[#4caf50] px-6 pt-6 pb-16 text-white">
                <div class="pointer-events-none absolute -right-10 -top-10 w-36 h-36 rounded-full bg-white/10"></div>
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#ff8a00] text-white text-[10px] font-extrabold uppercase tracking-wider">
                        <i class="fas fa-id-card"></i> Kartu Relawan
                    </span>
                    <div class="bg-white rounded-xl px-2.5 py-1 shadow-xs">
                        <img src="{{ asset('images/dsrp-logo.png') }}" alt="DSRP" class="h-5 w-auto object-contain">
                    </div>
                </div>
            </div>

            <div class="px-6 pb-6 -mt-12 relative z-10 text-center">
                <div class="w-28 h-28 mx-auto mb-3 rounded-full p-1 bg-white shadow-lg border-2 border-[#4caf50]">
                    @if($user->profile_photo_url)
                        <img src="{{ $user->profile_photo_url }}" alt="{{ $user->name }}"
                             onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');"
                             class="w-full h-full rounded-full object-cover object-top">
                        <div class="hidden w-full h-full bg-gradient-to-br from-[#144d17] to-[#4caf50] rounded-full flex items-center justify-center text-white text-3xl font-extrabold">
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        </div>
                    @else
                        <div class="w-full h-full bg-gradient-to-br from-[#144d17] to-[#4caf50] rounded-full flex items-center justify-center text-white text-3xl font-extrabold">
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        </div>
                    @endif
                </div>

                <h2 class="text-lg font-extrabold text-[#144d17] leading-tight">{{ $user->name }}</h2>
                <p class="text-xs text-slate-500 mt-0.5">{{ $user->email }}</p>

                <div class="flex flex-wrap items-center justify-center gap-1.5 mt-3">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#144d17] text-white text-xs font-extrabold">
                        <i class="fas fa-id-badge text-[#7ed321]"></i> ID {{ $user->displayVolunteerCode() }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#f1f8e9] border border-[#c5e1a5] text-[#1a5d1a] text-xs font-bold">
                        <i class="fas fa-users"></i> {{ $user->halaqah?->name ?? 'Relawan Umum' }}
                    </span>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-[#fff8ed] border border-[#ffcc80] text-[#e65100] text-[11px] font-extrabold uppercase">
                        {{ $user->role }}
                    </span>
                </div>

                {{-- Upload / Delete Photo Actions --}}
                <div class="flex flex-wrap items-center justify-center gap-2 mt-4 pt-4 border-t border-slate-100">
                    <form method="POST" action="{{ route('portal.profile.photo') }}" enctype="multipart/form-data">
                        @csrf
                        <label for="p_pic" class="cursor-pointer bg-[#f1f8e9] hover:bg-[#e3f2da] border border-[#cde6be] px-3.5 py-2 rounded-xl text-xs font-bold text-[#144d17] inline-flex items-center gap-1.5 transition">
                            <i class="fas fa-camera"></i> Ganti Foto
                        </label>
                        <input type="file" name="profile_photo" id="p_pic" class="hidden" accept="image/*" onchange="this.form.submit()">
                    </form>
                    @if($user->profile_photo_url)
                        <form method="POST" action="{{ route('portal.profile.photo.delete') }}" onsubmit="return confirm('Hapus foto profil saat ini?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="cursor-pointer bg-red-50 hover:bg-red-100 border border-red-200 px-3.5 py-2 rounded-xl text-xs font-bold text-red-600 inline-flex items-center gap-1.5 transition">
                                <i class="fas fa-trash-alt"></i> Hapus Foto
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        {{-- Target Progress + 3 KPI Tiles --}}
        <div class="bg-white rounded-[22px] border border-[#dce8d8] p-5 shadow-xs space-y-4">
            <div>
                <div class="flex items-center justify-between text-xs font-bold mb-1.5">
                    <span class="text-slate-600">Progress Target Pribadi</span>
                    <span class="text-[#144d17]">{{ $stats['percentage'] ?? 0 }}%</span>
                </div>
                <div class="h-3 bg-[#eef5ec] rounded-full overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-[#144d17] via-[#4caf50] to-[#7ed321] rounded-full" style="width: {{ $pct }}%"></div>
                </div>
                <div class="flex justify-between text-[11px] text-slate-400 mt-1">
                    <span>Rp {{ number_format($collected, 0, ',', '.') }}</span>
                    <span>Target Rp {{ number_format($target, 0, ',', '.') }}</span>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-2.5 text-center">
                <div class="bg-[#f1f8e9] p-3 rounded-2xl border border-[#cde6be]">
                    <div class="text-[10px] font-bold uppercase text-[#144d17]">TOTAL</div>
                    <div class="font-extrabold text-xs text-[#144d17] mt-1">Rp {{ number_format($collected, 0, ',', '.') }}</div>
                </div>
                <div class="bg-[#eefae6] p-3 rounded-2xl border border-[#a5d67a]">
                    <div class="text-[10px] font-bold uppercase text-[#2e7d32]">TRANSAKSI</div>
                    <div class="font-extrabold text-sm text-[#144d17] mt-1">{{ $stats['transaction_count'] ?? 0 }}x</div>
                </div>
                <div class="bg-[#fff8ed] p-3 rounded-2xl border border-[#ffcc80]">
                    <div class="text-[10px] font-bold uppercase text-[#e65100]">RANKING</div>
                    <div class="font-extrabold text-sm text-[#e65100] mt-1">#{{ $stats['rank'] ?? '-' }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Right Column: Self-Service Account Editor --}}
    <div class="lg:col-span-7 bg-white rounded-[24px] p-6 sm:p-8 shadow-xs border border-[#dce8d8]">
        <div class="flex items-center gap-3 pb-4 mb-5 border-b border-slate-100">
            <span class="w-10 h-10 rounded-xl bg-[#f1f8e9] border border-[#cde6be] text-[#144d17] flex items-center justify-center shrink-0">
                <i class="fas fa-user-pen"></i>
            </span>
            <div>
                <h1 class="text-lg font-extrabold text-[#144d17]">Pengaturan Profil &amp; Akun</h1>
                <p class="text-xs text-slate-500">Perbarui nama tampilan, email, nomor WhatsApp, dan kata sandi akun Anda secara mandiri.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('portal.profile.update') }}" class="space-y-5">
            @csrf

            <div class="space-y-4">
                <div class="text-xs font-extrabold uppercase tracking-wider text-[#4caf50]">Informasi Pribadi</div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Nama Lengkap / Tampilan</label>
                    <div class="relative">
                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"><i class="fas fa-user"></i></span>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                               class="w-full rounded-xl border-[1.5px] border-slate-200 bg-[#f8faf7] focus:bg-white pl-10 pr-4 py-3 text-sm focus:border-[#4caf50] focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1.5">Email Akun</label>
                        <div class="relative">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"><i class="fas fa-envelope"></i></span>
                            <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                                   class="w-full rounded-xl border-[1.5px] border-slate-200 bg-[#f8faf7] focus:bg-white pl-10 pr-4 py-3 text-sm focus:border-[#4caf50] focus:outline-none">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1.5">Nomor HP / WhatsApp</label>
                        <div class="relative">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"><i class="fas fa-phone"></i></span>
                            <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="08..."
                                   class="w-full rounded-xl border-[1.5px] border-slate-200 bg-[#f8faf7] focus:bg-white pl-10 pr-4 py-3 text-sm focus:border-[#4caf50] focus:outline-none">
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 space-y-4">
                <div class="text-xs font-extrabold uppercase tracking-wider text-[#ff8a00]">Ganti Kata Sandi (Opsional)</div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Kata Sandi Saat Ini (Wajib diisi jika mengganti kata sandi)</label>
                    <div class="relative">
                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"><i class="fas fa-key"></i></span>
                        <input id="prof-cur-pass" type="password" name="current_password" autocomplete="current-password" placeholder="Masukkan kata sandi lama bila ingin ganti sandi"
                               class="w-full rounded-xl border-[1.5px] border-slate-200 bg-[#f8faf7] focus:bg-white pl-10 pr-10 py-3 text-sm focus:border-[#4caf50] focus:outline-none">
                        <button type="button" onclick="toggleProfPass('prof-cur-pass', 'prof-eye-0')" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-[#144d17] cursor-pointer">
                            <i id="prof-eye-0" class="fas fa-eye text-xs"></i>
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1.5">Password Baru</label>
                        <div class="relative">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"><i class="fas fa-lock"></i></span>
                            <input id="prof-pass" type="password" name="password" placeholder="Kosongkan jika tetap"
                                   class="w-full rounded-xl border-[1.5px] border-slate-200 bg-[#f8faf7] focus:bg-white pl-10 pr-10 py-3 text-sm focus:border-[#4caf50] focus:outline-none">
                            <button type="button" onclick="toggleProfPass('prof-pass', 'prof-eye-1')" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-[#144d17] cursor-pointer">
                                <i id="prof-eye-1" class="fas fa-eye text-xs"></i>
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1.5">Ulangi Password Baru</label>
                        <div class="relative">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"><i class="fas fa-shield-halved"></i></span>
                            <input id="prof-pass-confirm" type="password" name="password_confirmation" placeholder="Konfirmasi password"
                                   class="w-full rounded-xl border-[1.5px] border-slate-200 bg-[#f8faf7] focus:bg-white pl-10 pr-10 py-3 text-sm focus:border-[#4caf50] focus:outline-none">
                            <button type="button" onclick="toggleProfPass('prof-pass-confirm', 'prof-eye-2')" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-[#144d17] cursor-pointer">
                                <i id="prof-eye-2" class="fas fa-eye text-xs"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <button type="submit"
                    class="w-full bg-gradient-to-r from-[#144d17] via-[#1a5d1a] to-[#4caf50] hover:opacity-95 text-white font-extrabold py-3.5 rounded-xl text-sm uppercase tracking-wide shadow-[0_6px_18px_rgba(26,93,26,0.22)] cursor-pointer transition flex items-center justify-center gap-2">
                <i class="fas fa-check-circle"></i>
                <span>SIMPAN PERUBAHAN</span>
            </button>
        </form>

        <div class="mt-5 pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div class="text-xs text-slate-600">
                <span class="font-extrabold text-[#144d17]"><i class="fab fa-android text-[#4caf50] mr-1"></i> Aplikasi Android Relawan:</span>
                Unduh pemasang APK resmi terbaru langsung dari server DSRP.
            </div>
            <a href="{{ route('public.apk.download') }}"
               class="px-3.5 py-2 rounded-xl bg-[#ff8a00] hover:bg-[#e67a00] text-white text-xs font-extrabold inline-flex items-center gap-1.5 shadow-sm transition">
                <i class="fas fa-download"></i> Unduh APK Terbaru
            </a>
        </div>
    </div>
</div>

@push('scripts')
<script>
function toggleProfPass(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon = document.getElementById(iconId);
    if (!input || !icon) return;
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    icon.classList.toggle('fa-eye', !show);
    icon.classList.toggle('fa-eye-slash', show);
}
</script>
@endpush
@endsection
