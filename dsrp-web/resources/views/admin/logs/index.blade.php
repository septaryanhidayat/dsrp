@extends('layouts.admin')

@section('title', 'Log Aktivitas - Admin DSRP')
@section('admin_title', 'Log Aktivitas Sistem')
@section('admin_subtitle', 'Jejak audit login, input/edit transaksi donasi, verifikasi, dan perubahan pengaturan.')

@section('content')
<div class="bg-white rounded-2xl border border-[#dce8d8] shadow-xs overflow-hidden">
    <div class="p-4 bg-[#f8faf7] border-b border-[#e5efe2]">
        <form method="GET" class="flex gap-2 max-w-md text-xs">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama user, aksi, atau deskripsi..."
                class="flex-1 rounded-xl border border-slate-300 bg-white px-3 py-2">
            <button type="submit" class="px-4 py-2 bg-[#1a5d1a] hover:bg-[#134616] text-white rounded-xl font-bold cursor-pointer">Cari</button>
        </form>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-[#f8faf7] text-[#1a5d1a] uppercase font-bold">
                <tr>
                    <th class="px-4 py-3">Waktu</th>
                    <th class="px-4 py-3">Pengguna</th>
                    <th class="px-4 py-3">Aksi</th>
                    <th class="px-4 py-3">Deskripsi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($logs as $log)
                    @php
                        $actLabel = ucwords(str_replace('_', ' ', (string) $log->action));
                    @endphp
                    <tr class="hover:bg-[#f8faf7]">
                        <td class="px-4 py-3 whitespace-nowrap text-slate-500">{{ optional($log->logged_at)->format('d M Y H:i:s') }}</td>
                        <td class="px-4 py-3 font-semibold">{{ $log->username }}</td>
                        <td class="px-4 py-3"><span class="px-2.5 py-0.5 rounded-lg bg-[#f1f8e9] text-[#1a5d1a] font-bold">{{ $actLabel }}</span></td>
                        <td class="px-4 py-3 text-slate-700">{{ $log->description }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $logs->links() }}</div>
@endsection
