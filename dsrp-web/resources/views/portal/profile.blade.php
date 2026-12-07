@extends('layouts.portal')

@section('title', 'Profil Relawan - DSRP')

@section('content')
<div class="bg-white rounded-[25px] sm:rounded-[30px] p-6 sm:p-10 shadow-[0_15px_40px_rgba(0,0,0,0.05)] border border-slate-100 max-w-3xl mx-auto">
    <div class="text-center">
        <div class="w-28 h-28 mx-auto mb-4">
            @if($user->profile_photo_url)
                <img src="{{ $user->profile_photo_url }}" alt="{{ $user->name }}"
                     class="w-full h-full rounded-full object-cover border-4 border-[#8bc34a] shadow-md">
            @else
                <div class="w-full h-full dsrp-grad rounded-full flex items-center justify-center text-white text-4xl border-4 border-white shadow-md">
                    <i class="fas fa-user"></i>
                </div>
            @endif
        </div>

        <form method="POST" action="{{ route('portal.profile.photo') }}" enctype="multipart/form-data" class="mb-6">
            @csrf
            <label for="p_pic" class="cursor-pointer bg-[#f0f4f0] hover:bg-[#e2ece2] px-4 py-2 rounded-full text-xs font-bold text-slate-700 inline-flex items-center gap-2 transition">
                <i class="fas fa-camera"></i> Ganti Foto
            </label>
            <input type="file" name="profile_photo" id="p_pic" class="hidden" accept="image/*" onchange="this.form.submit()">
        </form>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-6">
            <div class="bg-[#f0fdf4] p-4 rounded-2xl border border-[#bbf7d0]">
                <div class="text-[11px] font-bold uppercase text-[#15803d]">TOTAL</div>
                <div class="font-extrabold text-base text-[#166534] mt-1">Rp {{ number_format($stats['total_collected'] ?? 0, 0, ',', '.') }}</div>
            </div>
            <div class="bg-[#ecfdf5] p-4 rounded-2xl border border-[#a7f3d0]">
                <div class="text-[11px] font-bold uppercase text-[#047857]">CAPAIAN</div>
                <div class="font-extrabold text-base text-[#065f46] mt-1">{{ $stats['percentage'] ?? 0 }}%</div>
            </div>
            <div class="bg-[#fff7ed] p-4 rounded-2xl border border-[#fed7aa]">
                <div class="text-[11px] font-bold uppercase text-[#c2410c]">RANKING</div>
                <div class="font-extrabold text-base text-[#9a3412] mt-1">#{{ $stats['rank'] ?? '-' }}</div>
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
                class="w-full bg-[#333333] hover:bg-black text-white font-extrabold py-4 rounded-[15px] text-sm sm:text-base uppercase tracking-wide shadow-sm cursor-pointer transition">
            SIMPAN PERUBAHAN
        </button>
    </form>
</div>
@endsection
