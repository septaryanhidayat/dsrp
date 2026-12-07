@extends('layouts.portal')

@section('title', 'Kelola User & Relawan - Admin DSRP')
@section('heading', 'Manajemen User & Relawan')
@section('subheading', 'Kelola akun Admin, Pembina Halaqah, Relawan, target pribadi, serta import massal CSV.')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    {{-- Tambah User Manual --}}
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <h2 class="font-bold text-slate-800 mb-3 text-sm">Tambah User Baru</h2>
        <form method="POST" action="{{ route('admin.users.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
            @csrf
            <input type="text" name="name" placeholder="Nama lengkap" required class="rounded-xl border border-slate-300 px-3 py-2">
            <input type="email" name="email" placeholder="Email" required class="rounded-xl border border-slate-300 px-3 py-2">
            <input type="password" name="password" placeholder="Password min 6 karakter" required class="rounded-xl border border-slate-300 px-3 py-2">
            <input type="text" name="phone" placeholder="Nomor HP / WA" class="rounded-xl border border-slate-300 px-3 py-2">
            <select name="role" class="rounded-xl border border-slate-300 px-3 py-2">
                <option value="relawan">Relawan</option>
                <option value="pembina">Pembina Halaqah</option>
                <option value="admin">Administrator</option>
            </select>
            <select name="halaqah_id" class="rounded-xl border border-slate-300 px-3 py-2">
                <option value="">-- Tanpa Halaqah --</option>
                @foreach($halaqahs as $h)
                    <option value="{{ $h->id }}">{{ $h->name }}</option>
                @endforeach
            </select>
            <input type="number" name="personal_target" value="2500000" placeholder="Target Pribadi (Rp)" class="rounded-xl border border-slate-300 px-3 py-2">
            <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-xl px-4 py-2 cursor-pointer">
                Simpan User
            </button>
        </form>
    </div>

    {{-- Import CSV --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <h2 class="font-bold text-slate-800 mb-2 text-sm">Import Relawan via CSV</h2>
        <p class="text-xs text-slate-500 mb-3">Format kolom: <code>first_name, last_name, email, password</code> (baris header dilewati).</p>
        <form method="POST" action="{{ route('admin.users.import-csv') }}" enctype="multipart/form-data" class="space-y-3 text-sm">
            @csrf
            <input type="file" name="csv_file" accept=".csv,.txt" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
            <button type="submit" class="w-full bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-xl py-2 text-xs cursor-pointer">
                Import CSV
            </button>
        </form>
    </div>
</div>

{{-- Tabel Daftar User --}}
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="p-4 border-b border-slate-100 flex flex-wrap gap-2 justify-between items-center">
        <form method="GET" class="flex flex-wrap gap-2 text-xs">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama / email..." class="rounded-lg border border-slate-300 px-3 py-1.5">
            <select name="role" class="rounded-lg border border-slate-300 px-3 py-1.5">
                <option value="">Semua Role</option>
                <option value="admin" @selected(request('role') === 'admin')>Admin</option>
                <option value="pembina" @selected(request('role') === 'pembina')>Pembina</option>
                <option value="relawan" @selected(request('role') === 'relawan')>Relawan</option>
            </select>
            <button type="submit" class="px-3 py-1.5 bg-slate-800 text-white rounded-lg font-semibold cursor-pointer">Filter</button>
        </form>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 text-slate-600 uppercase">
                <tr>
                    <th class="px-4 py-3">Nama &amp; Email</th>
                    <th class="px-4 py-3">Role</th>
                    <th class="px-4 py-3">Halaqah</th>
                    <th class="px-4 py-3 text-right">Target Pribadi</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($users as $u)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-slate-900">{{ $u->name }}</div>
                            <div class="text-slate-500">{{ $u->email }}</div>
                        </td>
                        <td class="px-4 py-3 uppercase font-semibold">{{ $u->role }}</td>
                        <td class="px-4 py-3">{{ $u->halaqah?->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-right">Rp {{ number_format($u->personal_target, 0, ',', '.') }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full font-semibold {{ $u->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">
                                {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            @if($u->id !== auth()->id())
                                <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="inline" onsubmit="return confirm('Hapus user ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="px-2 py-1 rounded bg-red-50 text-red-700 font-semibold cursor-pointer">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $users->links() }}</div>
@endsection
