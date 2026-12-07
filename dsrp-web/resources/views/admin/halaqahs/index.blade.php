@extends('layouts.portal')

@section('title', 'Kelola Kelompok Halaqah - Admin DSRP')
@section('heading', 'Manajemen Kelompok Halaqah')
@section('subheading', 'Atur pembina, target kelompok, dan daftar anggota relawan pada setiap halaqah.')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 h-fit">
        <h2 class="font-bold text-slate-800 mb-3 text-sm">Buat Kelompok Halaqah Baru</h2>
        <form method="POST" action="{{ route('admin.halaqahs.store') }}" class="space-y-3 text-sm">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Halaqah</label>
                <input type="text" name="name" required placeholder="Contoh: MUDA - IKHWAN 2" class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Pembina Kelompok</label>
                <select name="pembina_id" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    <option value="">-- Pilih Pembina --</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->role }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Target Kelompok (Rp, 0 = otomatis sum anggota)</label>
                <input type="number" name="target_amount" value="0" min="0" class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Pilih Anggota Relawan</label>
                <div class="max-h-48 overflow-y-auto border border-slate-200 rounded-xl p-2 space-y-1 text-xs">
                    @foreach($users as $u)
                        <label class="flex items-center gap-2 py-0.5">
                            <input type="checkbox" name="member_ids[]" value="{{ $u->id }}" class="rounded border-slate-300">
                            <span>{{ $u->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2.5 rounded-xl cursor-pointer">
                Simpan Kelompok
            </button>
        </form>
    </div>

    <div class="lg:col-span-2 space-y-4">
        @foreach($halaqahs as $h)
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
                <div class="flex items-start justify-between gap-2 mb-3">
                    <div>
                        <h3 class="font-bold text-slate-900 text-base">{{ $h->name }}</h3>
                        <p class="text-xs text-slate-500">
                            Pembina: <strong>{{ $h->pembina?->name ?? '-' }}</strong> &bull;
                            Anggota: {{ $h->members->count() }} orang &bull;
                            Target Efektif: Rp {{ number_format($h->effectiveTarget(), 0, ',', '.') }}
                        </p>
                    </div>
                    <form method="POST" action="{{ route('admin.halaqahs.destroy', $h) }}" onsubmit="return confirm('Hapus kelompok ini?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="px-3 py-1 rounded-lg bg-red-50 text-red-700 text-xs font-semibold cursor-pointer">Hapus</button>
                    </form>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    @forelse($h->members as $m)
                        <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-800 text-xs font-medium border border-emerald-100">
                            {{ $m->name }}
                        </span>
                    @empty
                        <span class="text-xs text-slate-400">Belum ada anggota.</span>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
