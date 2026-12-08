@extends('layouts.admin')

@section('title', 'Master Program & Konten - Admin DSRP')
@section('admin_title', 'Master Data & Konten Website')
@section('admin_subtitle', 'Kelola program donasi, kanal pembayaran, campaign donasi publik, dan artikel berita DSRP.')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    {{-- Paket Donasi --}}
    <div class="bg-white rounded-2xl border border-[#dce8d8] shadow-xs p-5">
        <h2 class="font-extrabold text-[#1a5d1a] mb-3 text-sm">Master Jenis / Paket Donasi</h2>
        <form method="POST" action="{{ route('admin.master.packages.store') }}" class="grid grid-cols-12 gap-2 mb-4 text-xs">
            @csrf
            <input type="text" name="name" placeholder="Nama paket" required class="col-span-5 rounded-xl border border-slate-300 px-2.5 py-2">
            <input type="number" name="default_price" value="0" min="0" placeholder="Harga default" required class="col-span-3 rounded-xl border border-slate-300 px-2.5 py-2">
            <input type="text" name="category" value="program" placeholder="Kategori" required class="col-span-2 rounded-xl border border-slate-300 px-2.5 py-2">
            <button type="submit" class="col-span-2 bg-[#4caf50] hover:bg-[#3d9441] text-white font-bold rounded-xl cursor-pointer">Tambah</button>
        </form>
        <div class="max-h-64 overflow-y-auto divide-y divide-slate-100 text-xs">
            @foreach($packages as $p)
                <div class="py-2 flex items-center justify-between">
                    <div>
                        <span class="font-semibold">{{ $p->name }}</span>
                        <span class="text-slate-400 ml-1">(Rp {{ number_format($p->default_price, 0, ',', '.') }})</span>
                    </div>
                    <form method="POST" action="{{ route('admin.master.packages.toggle', $p) }}">
                        @csrf @method('PATCH')
                        <button type="submit" class="px-2.5 py-0.5 rounded-lg font-bold cursor-pointer {{ $p->is_active ? 'bg-[#f1f8e9] text-[#1a5d1a] border border-[#c5e1a5]' : 'bg-slate-100 text-slate-500' }}">
                            {{ $p->is_active ? 'Aktif' : 'Nonaktif' }}
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Kanal Pembayaran --}}
    <div class="bg-white rounded-2xl border border-[#dce8d8] shadow-xs p-5">
        <h2 class="font-extrabold text-[#1a5d1a] mb-3 text-sm">Kanal Pembayaran / Rekening</h2>
        <form method="POST" action="{{ route('admin.master.channels.store') }}" class="grid grid-cols-12 gap-2 mb-4 text-xs">
            @csrf
            <input type="text" name="name" placeholder="Nama (mis. Bank Mandiri)" required class="col-span-4 rounded-xl border border-slate-300 px-2.5 py-2">
            <input type="text" name="code" placeholder="Kode (mandiri)" required class="col-span-3 rounded-xl border border-slate-300 px-2.5 py-2">
            <input type="text" name="account_number" placeholder="No. Rekening" class="col-span-3 rounded-xl border border-slate-300 px-2.5 py-2">
            <button type="submit" class="col-span-2 bg-[#4caf50] hover:bg-[#3d9441] text-white font-bold rounded-xl cursor-pointer">Tambah</button>
        </form>
        <div class="max-h-64 overflow-y-auto divide-y divide-slate-100 text-xs">
            @foreach($channels as $ch)
                <div class="py-2 flex justify-between">
                    <span class="font-semibold">{{ $ch->name }} <span class="text-slate-400">({{ $ch->code }})</span></span>
                    <span class="text-slate-500">{{ $ch->account_number ?: '-' }}</span>
                </div>
            @endforeach
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    {{-- Campaign Publik --}}
    <div class="bg-white rounded-2xl border border-[#dce8d8] shadow-xs p-5">
        <h2 class="font-extrabold text-[#1a5d1a] mb-3 text-sm">Campaign Donasi Publik</h2>
        <form method="POST" action="{{ route('admin.master.campaigns.store') }}" enctype="multipart/form-data" class="space-y-2.5 mb-4 text-xs">
            @csrf
            <input type="text" name="title" placeholder="Judul Campaign" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
            <div class="grid grid-cols-2 gap-2">
                <select name="donation_package_id" class="rounded-xl border border-slate-300 px-2.5 py-2 bg-white">
                    <option value="">-- Kaitkan Paket (Opsional) --</option>
                    @foreach($packages as $p)
                        <option value="{{ $p->id }}">{{ $p->name }}</option>
                    @endforeach
                </select>
                <input type="number" name="target_amount" placeholder="Target Dana (Rp)" required class="rounded-xl border border-slate-300 px-2.5 py-2">
            </div>
            <textarea name="summary" rows="2" placeholder="Ringkasan campaign..." class="w-full rounded-xl border border-slate-300 px-3 py-2"></textarea>
            <input type="file" name="cover_image" accept="image/*" class="w-full text-xs">
            <button type="submit" class="bg-gradient-to-r from-[#1a5d1a] to-[#4caf50] text-white font-bold px-4 py-2 rounded-xl cursor-pointer">Terbitkan Campaign</button>
        </form>
        <div class="divide-y divide-slate-100 text-xs">
            @foreach($campaigns as $c)
                <div class="py-2 flex justify-between">
                    <span class="font-semibold">{{ $c->title }}</span>
                    <span class="text-[#1a5d1a] font-bold">Rp {{ number_format($c->collected_amount, 0, ',', '.') }} / {{ number_format($c->target_amount, 0, ',', '.') }}</span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Artikel Publik --}}
    <div class="bg-white rounded-2xl border border-[#dce8d8] shadow-xs p-5">
        <h2 class="font-extrabold text-[#1a5d1a] mb-3 text-sm">Artikel &amp; Berita Penyaluran</h2>
        <form method="POST" action="{{ route('admin.master.articles.store') }}" enctype="multipart/form-data" class="space-y-2.5 mb-4 text-xs">
            @csrf
            <input type="text" name="title" placeholder="Judul Artikel" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
            <input type="text" name="category" value="Berita" placeholder="Kategori" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
            <textarea name="content" rows="3" placeholder="Isi artikel..." required class="w-full rounded-xl border border-slate-300 px-3 py-2"></textarea>
            <input type="file" name="cover_image" accept="image/*" class="w-full text-xs">
            <button type="submit" class="bg-[#ff8a00] hover:bg-[#e67800] text-white font-bold px-4 py-2 rounded-xl cursor-pointer">Terbitkan Artikel</button>
        </form>
        <div class="divide-y divide-slate-100 text-xs">
            @foreach($articles as $a)
                <div class="py-2 flex justify-between">
                    <span class="font-semibold">{{ $a->title }}</span>
                    <span class="text-slate-400">{{ $a->category }}</span>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
