@extends('layouts.admin')

@section('title', 'Manajemen User - Admin DSRP')
@section('admin_title', 'Manajemen User')
@section('admin_subtitle', 'Tambah akun manual, import CSV relawan, dan kelola hak akses')

@section('content')
@php $isEdit = isset($editUser) && $editUser !== null; @endphp

<div class="space-y-6">
    <div class="bg-white rounded-2xl border border-[#dce8d8] p-5 sm:p-6 shadow-xs">
        <h4 class="font-extrabold text-[#1a5d1a] text-base mb-4">Manajemen User</h4>

        @if($isEdit)
            <div class="bg-[#fff3e0] p-5 rounded-xl border border-[#ffe0b2]">
                <h5 class="font-bold text-[#e65100] text-sm mb-3">Edit User: {{ $editUser->name }}</h5>
                <form method="POST" action="{{ route('admin.users.update', $editUser) }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-sm">
                    @csrf @method('PUT')
                    <input type="text" name="name" value="{{ old('name', $editUser->name) }}" placeholder="Nama Lengkap" required class="rounded-lg border border-slate-300 bg-white px-3 py-2">
                    <input type="text" name="volunteer_code" value="{{ old('volunteer_code', $editUser->volunteer_code) }}" placeholder="ID Relawan (mis. DS24-43)" class="rounded-lg border border-slate-300 bg-white px-3 py-2">
                    <input type="email" name="email" value="{{ old('email', $editUser->email) }}" placeholder="Email" required class="rounded-lg border border-slate-300 bg-white px-3 py-2">
                    <input type="text" name="phone" value="{{ old('phone', $editUser->phone) }}" placeholder="No. HP / WA" class="rounded-lg border border-slate-300 bg-white px-3 py-2">
                    <select name="role" class="rounded-lg border border-slate-300 bg-white px-3 py-2">
                        <option value="relawan" @selected($editUser->role === 'relawan')>Relawan</option>
                        <option value="pembina" @selected($editUser->role === 'pembina')>Pembina</option>
                        <option value="admin" @selected($editUser->role === 'admin')>Administrator</option>
                    </select>
                    <select name="halaqah_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2">
                        <option value="">-- Tanpa Kelompok --</option>
                        @foreach($halaqahs as $h)
                            <option value="{{ $h->id }}" @selected($editUser->halaqah_id == $h->id)>{{ $h->name }}</option>
                        @endforeach
                    </select>
                    <input type="number" name="personal_target" value="{{ old('personal_target', $editUser->personal_target) }}" placeholder="Target Pribadi" class="rounded-lg border border-slate-300 bg-white px-3 py-2">
                    <input type="password" name="password" placeholder="Password Baru (Kosongkan jika tidak ubah)" class="rounded-lg border border-slate-300 bg-white px-3 py-2 sm:col-span-2">
                    <label class="flex items-center gap-2 text-xs font-bold text-slate-700 px-2">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked($editUser->is_active) class="rounded border-slate-300">
                        Akun Aktif
                    </label>
                    <div class="sm:col-span-full flex gap-2 pt-1">
                        <button type="submit" class="px-5 py-2 rounded-lg bg-[#ff9800] hover:bg-[#f57c00] text-white font-bold text-xs cursor-pointer">Simpan</button>
                        <a href="{{ route('admin.users.index') }}" class="px-5 py-2 rounded-lg bg-slate-200 text-slate-700 font-bold text-xs">Batal</a>
                    </div>
                </form>
            </div>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <div class="bg-[#f9f9f9] p-5 rounded-xl border border-slate-200">
                    <h5 class="font-bold text-slate-800 text-sm mb-3">Tambah Manual</h5>
                    <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-2.5 text-sm">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <input type="text" name="name" placeholder="Nama Lengkap" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2">
                            <input type="text" name="volunteer_code" placeholder="ID Relawan (opsional)" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2">
                            <input type="text" name="phone" placeholder="Nomor HP / WA" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2">
                        </div>
                        <input type="email" name="email" placeholder="Email" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <select name="role" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                                <option value="relawan">Relawan</option>
                                <option value="pembina">Pembina</option>
                                <option value="admin">Admin</option>
                            </select>
                            <select name="halaqah_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                                <option value="">-- Pilih Kelompok --</option>
                                @foreach($halaqahs as $h)
                                    <option value="{{ $h->id }}">{{ $h->name }}</option>
                                @endforeach
                            </select>
                            <input type="number" name="personal_target" value="2500000" placeholder="Target" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                        </div>
                        <input type="password" name="password" placeholder="Password" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2">
                        <button type="submit" class="w-full py-2.5 rounded-xl bg-gradient-to-r from-[#1a5d1a] to-[#4caf50] hover:opacity-95 text-white font-bold text-xs cursor-pointer">
                            Tambah User
                        </button>
                    </form>
                </div>

                <div class="bg-[#f9f9f9] p-5 rounded-xl border border-slate-200 flex flex-col justify-between">
                    <div>
                        <h5 class="font-bold text-slate-800 text-sm mb-3">Import CSV</h5>
                        <p class="text-xs text-slate-500 mb-3">Format: First, Last, Email, Pass (baris header dilewati otomatis).</p>
                    </div>
                    <form method="POST" action="{{ route('admin.users.import-csv') }}" enctype="multipart/form-data" class="space-y-3 text-sm">
                        @csrf
                        <input type="file" name="csv_file" accept=".csv,.txt" required class="w-full text-xs bg-white border border-slate-300 rounded-lg p-2">
                        <button type="submit" class="w-full py-2.5 rounded-xl bg-[#ff8a00] hover:bg-[#e67800] text-white font-bold text-xs cursor-pointer">
                            Upload CSV
                        </button>
                    </form>
                </div>
            </div>
        @endif
    </div>

    <div class="bg-white rounded-[15px] border border-slate-200 overflow-hidden shadow-xs">
        <div class="px-5 py-3.5 bg-[#fafafa] border-b border-slate-200 flex flex-wrap gap-2 justify-between items-center">
            <span class="font-bold text-sm text-slate-800">Daftar User</span>
            <form method="GET" class="flex flex-wrap gap-2 text-xs">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama / email..." class="rounded-lg border border-slate-300 bg-white px-3 py-1.5">
                <select name="role" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5">
                    <option value="">Semua Role</option>
                    <option value="admin" @selected(request('role') === 'admin')>Admin</option>
                    <option value="pembina" @selected(request('role') === 'pembina')>Pembina</option>
                    <option value="relawan" @selected(request('role') === 'relawan')>Relawan</option>
                </select>
                <button type="submit" class="px-3 py-1.5 bg-[#1a5d1a] hover:bg-[#134616] text-white rounded-lg font-bold cursor-pointer">Filter</button>
            </form>
        </div>

        <div class="overflow-x-auto max-h-[500px] overflow-y-auto">
            <table class="w-full min-w-[650px] border-collapse text-left text-xs sm:text-sm">
                <thead class="bg-[#f9f9f9] border-b-2 border-slate-200 text-slate-500 text-xs">
                    <tr>
                        <th class="p-3">ID</th>
                        <th class="p-3">Nama</th>
                        <th class="p-3">Email</th>
                        <th class="p-3">Kelompok Relawan</th>
                        <th class="p-3">Target</th>
                        <th class="p-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($users as $u)
                        <tr class="hover:bg-slate-50">
                            <td class="p-3 text-slate-500">
                                <span class="font-bold text-[#144D17] text-xs block">ID {{ $u->displayVolunteerCode() }}</span>
                                <span class="text-[10px] text-slate-400">#{{ $u->id }}</span>
                            </td>
                            <td class="p-3 font-semibold text-slate-800">
                                {{ $u->name }}
                                @if($u->role === 'pembina')
                                    <strong class="text-[#8bc34a] text-[10px] ml-1">(Pembina)</strong>
                                @elseif($u->role === 'admin')
                                    <strong class="text-[#ff9800] text-[10px] ml-1">(Admin)</strong>
                                @endif
                                @if(! $u->is_active)
                                    <span class="ml-1 px-2 py-0.5 rounded-full bg-red-50 border border-red-200 text-red-600 text-[10px] font-extrabold">Nonaktif</span>
                                @endif
                            </td>
                            <td class="p-3 text-slate-600">{{ $u->email }}</td>
                            <td class="p-3">
                                <span class="bg-slate-100 px-2 py-0.5 rounded text-[11px] font-medium">
                                    {{ $u->halaqah?->name ?? 'Tanpa Kelompok' }}
                                </span>
                            </td>
                            <td class="p-3 text-xs font-semibold">Rp {{ number_format($u->personal_target, 0, ',', '.') }}</td>
                            <td class="p-3 text-right whitespace-nowrap">
                                <div class="inline-flex gap-1.5">
                                    <a href="{{ route('admin.users.index', ['edit_user' => $u->id]) }}"
                                       class="px-2.5 py-1 rounded bg-[#ff9800] text-white text-[11px] font-bold">Edit</a>
                                    @if($u->id !== auth()->id())
                                        <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="inline"
                                              onsubmit="return confirm('PERINGATAN: Menghapus user ini akan menghapus data user secara permanen. Lanjutkan?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded bg-[#f44336] text-white text-[11px] font-bold cursor-pointer">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div>{{ $users->links() }}</div>
</div>
@endsection
