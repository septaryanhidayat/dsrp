@extends('layouts.portal')

@section('title', 'Profil Relawan - DSRP')

@section('content')
<div class="bg-white rounded-[22px] p-6 sm:p-10 shadow-xs border border-[#dce8d8] max-w-3xl mx-auto">
    <div class="text-center">
        <div class="w-28 h-28 mx-auto mb-4">
            @if($user->profile_photo_url)
                <img src="{{ $user->profile_photo_url }}" alt="{{ $user->name }}"
                     class="w-full h-full rounded-full object-cover border-4 border-[#4caf50] shadow-md">
            @else
                <div class="w-full h-full bg-gradient-to-br from-[#1a5d1a] to-[#4caf50] rounded-full flex items-center justify-center text-white text-4xl border-4 border-white shadow-md">
                    <i class="fas fa-user"></i>
                </div>
            @endif
        </div>

        <div class="flex flex-wrap items-center justify-center gap-2 mb-6">
            <form method="POST" action="{{ route('portal.profile.photo') }}" enctype="multipart/form-data">
                @csrf
                <label for="p_pic" class="cursor-pointer bg-[#f1f8e9] hover:bg-[#e3f2da] border border-[#cde6be] px-4 py-2 rounded-full text-xs font-bold text-[#1a5d1a] inline-flex items-center gap-2 transition">
                    <i class="fas fa-camera"></i> Ganti Foto Profil
                </label>
                <input type="file" name="profile_photo" id="p_pic" class="hidden" accept="image/*" onchange="this.form.submit()">
            </form>
            @if($user->profile_photo_url)
                <form method="POST" action="{{ route('portal.profile.photo.delete') }}" onsubmit="return confirm('Hapus foto profil saat ini?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="cursor-pointer bg-red-50 hover:bg-red-100 border border-red-200 px-4 py-2 rounded-full text-xs font-bold text-red-600 inline-flex items-center gap-1.5 transition">
                        <i class="fas fa-trash-alt"></i> Hapus Foto
                    </button>
                </form>
            @endif
        </div>

        <div class="flex flex-wrap items-center justify-center gap-2 mb-5">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#144d17] text-white text-xs font-extrabold">
                <i class="fas fa-id-badge text-[#7ed321]"></i> ID {{ $user->displayVolunteerCode() }}
            </span>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#f1f8e9] border border-[#c5e1a5] text-[#1a5d1a] text-xs font-bold">
                <i class="fas fa-users"></i> {{ $user->halaqah?->name ?? 'Relawan Umum' }}
            </span>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#fff8ed] border border-[#ffcc80] text-[#e65100] text-xs font-bold uppercase">
                {{ $user->role }}
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-6">
            <div class="bg-[#f1f8e9] p-4 rounded-2xl border border-[#cde6be]">
                <div class="text-[11px] font-bold uppercase text-[#1a5d1a]">TOTAL</div>
                <div class="font-extrabold text-base text-[#1a5d1a] mt-1">Rp {{ number_format($stats['total_collected'] ?? 0, 0, ',', '.') }}</div>
            </div>
            <div class="bg-[#eefae6] p-4 rounded-2xl border border-[#a5d67a]">
                <div class="text-[11px] font-bold uppercase text-[#2e7d32]">CAPAIAN</div>
                <div class="font-extrabold text-base text-[#1a5d1a] mt-1">{{ $stats['percentage'] ?? 0 }}%</div>
            </div>
            <div class="bg-[#fff8ed] p-4 rounded-2xl border border-[#ffcc80]">
                <div class="text-[11px] font-bold uppercase text-[#e65100]">RANKING</div>
                <div class="font-extrabold text-base text-[#e65100] mt-1">#{{ $stats['rank'] ?? '-' }}</div>
            </div>
        </div>
    </div>

    <hr class="border-slate-100 my-6">

    <form method="POST" action="{{ route('portal.profile.update') }}" class="space-y-4">
        @csrf
        <div>
            <label class="block text-sm font-bold text-slate-600 mb-1.5">Nama Tampilan</label>
            <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                   class="w-full rounded-xl border-[1.5px] border-slate-200 px-4 py-3.5 text-sm sm:text-base focus:border-[#8bc34a] focus:outline-none">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-bold text-slate-600 mb-1.5">Email</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                       class="w-full rounded-xl border-[1.5px] border-slate-200 px-4 py-3.5 text-sm sm:text-base focus:border-[#8bc34a] focus:outline-none">
            </div>
            <div>
                <label class="block text-sm font-bold text-slate-600 mb-1.5">Nomor HP / WA</label>
                <input type="text" name="phone" value="{{ old('phone', $user->phone) }}"
                       class="w-full rounded-xl border-[1.5px] border-slate-200 px-4 py-3.5 text-sm sm:text-base focus:border-[#8bc34a] focus:outline-none">
            </div>
        </div>
        <div>
            <label class="block text-sm font-bold text-slate-600 mb-1.5">Password Baru (Opsional)</label>
            <input type="password" name="password" placeholder="Biarkan kosong jika tidak diubah"
                   class="w-full rounded-xl border-[1.5px] border-slate-200 px-4 py-3.5 text-sm sm:text-base focus:border-[#8bc34a] focus:outline-none">
        </div>
        <div>
            <label class="block text-sm font-bold text-slate-600 mb-1.5">Ulangi Password</label>
            <input type="password" name="password_confirmation" placeholder="Konfirmasi password baru"
                   class="w-full rounded-xl border-[1.5px] border-slate-200 px-4 py-3.5 text-sm sm:text-base focus:border-[#8bc34a] focus:outline-none">
        </div>
        <button type="submit"
                class="w-full bg-gradient-to-r from-[#1a5d1a] to-[#4caf50] hover:opacity-95 text-white font-extrabold py-4 rounded-[15px] text-sm sm:text-base uppercase tracking-wide shadow-sm cursor-pointer transition">
            SIMPAN PERUBAHAN
        </button>
    </form>
</div>
@endsection
