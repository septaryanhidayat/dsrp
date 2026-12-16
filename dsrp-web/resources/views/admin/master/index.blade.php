@extends('layouts.admin')

@section('title', 'Master Program & Konten - Admin DSRP')
@section('admin_title', 'Kelola Semua Konten Website & Master Data')
@section('admin_subtitle', 'Tambah, ubah, aktif/nonaktifkan, dan hapus banner hero, program donasi, rekening, campaign, artikel, kartu relawan, serta profil lembaga.')

@section('content')
@php
    $tabs = [
        ['id' => 'campaigns', 'label' => 'Campaign Donasi', 'icon' => 'fa-hand-holding-heart', 'count' => $campaigns->count()],
        ['id' => 'banners', 'label' => 'Banner Hero', 'icon' => 'fa-images', 'count' => $banners->count()],
        ['id' => 'packages', 'label' => 'Paket Donasi', 'icon' => 'fa-cubes', 'count' => $packages->count()],
        ['id' => 'channels', 'label' => 'Rekening / Kanal', 'icon' => 'fa-university', 'count' => $channels->count()],
        ['id' => 'articles', 'label' => 'Artikel Berita', 'icon' => 'fa-newspaper', 'count' => $articles->count()],
        ['id' => 'volunteers', 'label' => 'Kartu Relawan', 'icon' => 'fa-id-card', 'count' => $volunteers->count()],
        ['id' => 'about', 'label' => 'Tentang Kami', 'icon' => 'fa-building', 'count' => null],
    ];
@endphp

<div class="space-y-5">
    {{-- Modern Pill Tab Navigation --}}
    <div class="bg-white rounded-2xl border border-[#dce8d8] p-2 shadow-xs overflow-x-auto">
        <div class="flex items-center gap-1.5 min-w-max">
            @foreach($tabs as $t)
                @php $isActive = $activeTab === $t['id']; @endphp
                <button type="button"
                        data-tab="{{ $t['id'] }}"
                        onclick="switchMasterTab('{{ $t['id'] }}')"
                        class="master-tab-btn px-3.5 py-2.5 rounded-xl text-xs font-extrabold flex items-center gap-2 transition cursor-pointer {{ $isActive ? 'bg-gradient-to-r from-[#144d17] to-[#4caf50] text-white shadow-xs' : 'text-slate-600 hover:bg-[#f1f8e9] hover:text-[#144d17]' }}">
                    <i class="fas {{ $t['icon'] }}"></i>
                    <span>{{ $t['label'] }}</span>
                    @if($t['count'] !== null)
                        <span class="px-1.5 py-0.5 rounded-md text-[10px] {{ $isActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                            {{ $t['count'] }}
                        </span>
                    @endif
                </button>
            @endforeach
        </div>
    </div>

    {{-- TAB 1: CAMPAIGN PUBLIK --}}
    <section id="tab-campaigns" class="master-tab-panel {{ $activeTab === 'campaigns' ? '' : 'hidden' }} space-y-5">
        <div class="bg-white rounded-2xl border {{ $editCampaign ? 'border-[#ff9800] bg-[#fffaf2]' : 'border-[#dce8d8]' }} p-5 shadow-xs">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-extrabold text-sm sm:text-base {{ $editCampaign ? 'text-[#e65100]' : 'text-[#144d17]' }}">
                    {{ $editCampaign ? 'Edit Campaign: ' . $editCampaign->title : 'Tambah Campaign Donasi Baru' }}
                </h2>
                @if($editCampaign)
                    <a href="{{ route('admin.master.index', ['tab' => 'campaigns']) }}" class="text-xs font-bold text-slate-500 hover:underline">Batal Edit</a>
                @endif
            </div>

            <form method="POST"
                  action="{{ $editCampaign ? route('admin.master.campaigns.update', $editCampaign) : route('admin.master.campaigns.store') }}"
                  enctype="multipart/form-data"
                  class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs sm:text-sm">
                @csrf
                @if($editCampaign) @method('PUT') @endif

                <input type="text" name="title" value="{{ old('title', $editCampaign?->title) }}" placeholder="Judul Campaign" required
                       class="rounded-xl border border-slate-300 bg-white px-3 py-2.5">
                <select name="donation_package_id" class="rounded-xl border border-slate-300 bg-white px-3 py-2.5">
                    <option value="">-- Kaitkan Paket Donasi (Opsional) --</option>
                    @foreach($packages as $p)
                        <option value="{{ $p->id }}" @selected(old('donation_package_id', $editCampaign?->donation_package_id) == $p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>
                <input type="number" name="target_amount" value="{{ old('target_amount', $editCampaign?->target_amount) }}" min="0" placeholder="Target Dana (Rp)" required
                       class="rounded-xl border border-slate-300 bg-white px-3 py-2.5">
                <input type="number" name="collected_amount" value="{{ old('collected_amount', $editCampaign?->collected_amount ?? 0) }}" min="0" placeholder="Terkumpul Awal (Rp)"
                       class="rounded-xl border border-slate-300 bg-white px-3 py-2.5">
                <div class="md:col-span-2">
                    <x-rich-editor name="summary"
                                   label="Ringkasan Singkat Campaign"
                                   placeholder="Tulis ringkasan singkat campaign..."
                                   minHeight="95px"
                                   :value="old('summary', $editCampaign?->summary)" />
                </div>
                <div class="md:col-span-2">
                    <x-rich-editor name="content"
                                   label="Narasi Lengkap Campaign (Bold, Italic, Underline, Rata Kiri/Tengah/Kanan/Penuh, List)"
                                   placeholder="Tulis detail lengkap program kebaikan, tujuan penyaluran, dan ajakan donasi..."
                                   minHeight="170px"
                                   :value="old('content', $editCampaign?->content)" />
                </div>

                <div class="flex flex-wrap items-center gap-4">
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $editCampaign?->is_featured)) class="rounded border-slate-300">
                        Tampilkan Unggulan
                    </label>
                    @if($editCampaign)
                        <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $editCampaign->is_active)) class="rounded border-slate-300">
                            Campaign Aktif
                        </label>
                    @endif
                </div>
                <div>
                    <input type="file" name="cover_image" accept="image/*" class="w-full text-xs bg-white border border-slate-300 rounded-xl p-2">
                    @if($editCampaign?->cover_image_url)
                        <span class="text-[11px] text-slate-500 mt-1 block">Cover saat ini tersedia; upload baru jika ingin mengganti.</span>
                    @endif
                </div>

                <div class="md:col-span-2 flex gap-2">
                    <button type="submit" class="px-5 py-2.5 rounded-xl {{ $editCampaign ? 'bg-[#ff8a00] hover:bg-[#e67800]' : 'bg-gradient-to-r from-[#144d17] to-[#4caf50]' }} text-white font-bold text-xs cursor-pointer">
                        {{ $editCampaign ? 'Simpan Perubahan Campaign' : 'Publikasikan Campaign' }}
                    </button>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-[#dce8d8] overflow-hidden shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[700px] text-left text-xs">
                    <thead class="bg-[#f8faf7] border-b border-slate-200 text-slate-500 uppercase">
                        <tr>
                            <th class="p-3.5">Poster &amp; Judul</th>
                            <th class="p-3.5">Paket</th>
                            <th class="p-3.5">Terkumpul / Target</th>
                            <th class="p-3.5">Status</th>
                            <th class="p-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($campaigns as $c)
                            <tr class="hover:bg-slate-50">
                                <td class="p-3.5">
                                    <div class="flex items-center gap-3">
                                        @if($c->cover_image_url)
                                            <img src="{{ $c->cover_image_url }}" alt="{{ $c->title }}" class="w-10 h-12 rounded-lg object-contain bg-slate-50 border border-slate-200 shrink-0">
                                        @endif
                                        <div>
                                            <div class="font-bold text-slate-800">{{ $c->title }}</div>
                                            <div class="text-[11px] text-slate-400">/{{ $c->slug }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="p-3.5 text-slate-600">{{ $c->donationPackage?->name ?? '-' }}</td>
                                <td class="p-3.5 font-bold text-[#144d17]">
                                    Rp {{ number_format($c->collected_amount, 0, ',', '.') }}
                                    <span class="block text-[11px] font-normal text-slate-400">Target Rp {{ number_format($c->target_amount, 0, ',', '.') }}</span>
                                </td>
                                <td class="p-3.5">
                                    <form method="POST" action="{{ route('admin.master.campaigns.toggle', $c) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg font-bold cursor-pointer {{ $c->is_active ? 'bg-[#f1f8e9] text-[#144d17] border border-[#c5e1a5]' : 'bg-slate-100 text-slate-500' }}">
                                            {{ $c->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </button>
                                    </form>
                                </td>
                                <td class="p-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex gap-1.5">
                                        <a href="{{ route('admin.master.index', ['tab' => 'campaigns', 'edit_campaign' => $c->id]) }}"
                                           class="px-2.5 py-1 rounded-lg bg-[#ff8a00] text-white font-bold">Edit</a>
                                        <form method="POST" action="{{ route('admin.master.campaigns.destroy', $c) }}" onsubmit="return confirm('Hapus campaign {{ addslashes($c->title) }}?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-red-600 text-white font-bold cursor-pointer">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- TAB 2: HERO BANNERS --}}
    <section id="tab-banners" class="master-tab-panel {{ $activeTab === 'banners' ? '' : 'hidden' }} space-y-5">
        <div class="bg-white rounded-2xl border {{ $editBanner ? 'border-[#ff9800] bg-[#fffaf2]' : 'border-[#dce8d8]' }} p-5 shadow-xs">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-extrabold text-sm sm:text-base {{ $editBanner ? 'text-[#e65100]' : 'text-[#144d17]' }}">
                    {{ $editBanner ? 'Edit Banner: ' . $editBanner->title : 'Tambah Banner Slider Hero' }}
                </h2>
                @if($editBanner)
                    <a href="{{ route('admin.master.index', ['tab' => 'banners']) }}" class="text-xs font-bold text-slate-500 hover:underline">Batal Edit</a>
                @endif
            </div>

            <form method="POST"
                  action="{{ $editBanner ? route('admin.master.banners.update', $editBanner) : route('admin.master.banners.store') }}"
                  enctype="multipart/form-data"
                  class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs sm:text-sm">
                @csrf
                @if($editBanner) @method('PUT') @endif

                <input type="text" name="title" value="{{ old('title', $editBanner?->title) }}" placeholder="Judul Banner" required class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                <input type="text" name="link_url" value="{{ old('link_url', $editBanner?->link_url) }}" placeholder="Slug Campaign / URL tujuan" class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                <input type="number" name="sort_order" value="{{ old('sort_order', $editBanner?->sort_order ?? ($banners->count() + 1)) }}" min="0" placeholder="Urutan" class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                <input type="file" name="image" accept="image/*" {{ $editBanner ? '' : 'required' }} class="rounded-xl border border-slate-300 bg-white p-2 text-xs">

                @if($editBanner)
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $editBanner->is_active)) class="rounded border-slate-300">
                        Banner Aktif
                    </label>
                @endif

                <div class="sm:col-span-full">
                    <button type="submit" class="px-5 py-2.5 rounded-xl {{ $editBanner ? 'bg-[#ff8a00]' : 'bg-gradient-to-r from-[#144d17] to-[#4caf50]' }} text-white font-bold text-xs cursor-pointer">
                        {{ $editBanner ? 'Simpan Banner' : 'Upload Banner' }}
                    </button>
                </div>
            </form>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($banners as $b)
                <div class="bg-white rounded-2xl border border-[#dce8d8] overflow-hidden shadow-xs flex flex-col justify-between">
                    <div class="aspect-[1280/669] bg-white overflow-hidden border-b border-slate-100">
                        <img src="{{ $b->image_url }}" alt="{{ $b->title }}" class="w-full h-full object-contain">
                    </div>
                    <div class="p-4 space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="font-bold text-sm text-slate-800">{{ $b->title }}</div>
                                <div class="text-[11px] text-slate-400">Urutan #{{ $b->sort_order }} &middot; Link: {{ $b->link_url ?: '-' }}</div>
                            </div>
                            <form method="POST" action="{{ route('admin.master.banners.toggle', $b) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="px-2 py-0.5 rounded-lg text-[11px] font-bold cursor-pointer {{ $b->is_active ? 'bg-[#f1f8e9] text-[#144d17] border border-[#c5e1a5]' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $b->is_active ? 'Aktif' : 'Nonaktif' }}
                                </button>
                            </form>
                        </div>
                        <div class="flex gap-2 pt-1">
                            <a href="{{ route('admin.master.index', ['tab' => 'banners', 'edit_banner' => $b->id]) }}"
                               class="flex-1 text-center py-1.5 rounded-lg bg-[#ff8a00] text-white text-xs font-bold">Edit</a>
                            <form method="POST" action="{{ route('admin.master.banners.destroy', $b) }}" class="flex-1" onsubmit="return confirm('Hapus banner {{ addslashes($b->title) }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="w-full py-1.5 rounded-lg bg-red-600 text-white text-xs font-bold cursor-pointer">Hapus</button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- TAB 3: DONATION PACKAGES --}}
    <section id="tab-packages" class="master-tab-panel {{ $activeTab === 'packages' ? '' : 'hidden' }} space-y-5">
        <div class="bg-white rounded-2xl border {{ $editPackage ? 'border-[#ff9800] bg-[#fffaf2]' : 'border-[#dce8d8]' }} p-5 shadow-xs">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-extrabold text-sm sm:text-base {{ $editPackage ? 'text-[#e65100]' : 'text-[#144d17]' }}">
                    {{ $editPackage ? 'Edit Paket Donasi: ' . $editPackage->name : 'Tambah Jenis / Paket Donasi' }}
                </h2>
                @if($editPackage)
                    <a href="{{ route('admin.master.index', ['tab' => 'packages']) }}" class="text-xs font-bold text-slate-500 hover:underline">Batal Edit</a>
                @endif
            </div>

            <form method="POST"
                  action="{{ $editPackage ? route('admin.master.packages.update', $editPackage) : route('admin.master.packages.store') }}"
                  class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs sm:text-sm">
                @csrf
                @if($editPackage) @method('PUT') @endif

                <input type="text" name="name" value="{{ old('name', $editPackage?->name) }}" placeholder="Nama Paket Donasi" required class="rounded-xl border border-slate-300 bg-white px-3 py-2 lg:col-span-2">
                <input type="number" name="default_price" value="{{ old('default_price', $editPackage?->default_price ?? 0) }}" min="0" placeholder="Nominal Default (Rp)" required class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                <input type="text" name="category" value="{{ old('category', $editPackage?->category ?? 'program') }}" placeholder="Kategori" required class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                <input type="number" name="sort_order" value="{{ old('sort_order', $editPackage?->sort_order ?? ($packages->count() + 1)) }}" min="0" placeholder="Urutan" class="rounded-xl border border-slate-300 bg-white px-3 py-2">

                <div class="sm:col-span-2 lg:col-span-5">
                    <x-rich-editor name="description"
                                   label="Deskripsi / Ketentuan Kategori Donasi (Bold, Italic, Underline, Alignment &amp; List)"
                                   placeholder="Tulis penjelasan atau ketentuan penyaluran untuk kategori donasi ini (opsional)..."
                                   minHeight="110px"
                                   :value="old('description', $editPackage?->description)" />
                </div>

                @if($editPackage)
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $editPackage->is_active)) class="rounded border-slate-300">
                        Paket Aktif
                    </label>
                @endif

                <div class="sm:col-span-full">
                    <button type="submit" class="px-5 py-2.5 rounded-xl {{ $editPackage ? 'bg-[#ff8a00]' : 'bg-gradient-to-r from-[#144d17] to-[#4caf50]' }} text-white font-bold text-xs cursor-pointer">
                        {{ $editPackage ? 'Simpan Perubahan Paket' : 'Tambah Paket Donasi' }}
                    </button>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-[#dce8d8] overflow-hidden shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[600px] text-left text-xs">
                    <thead class="bg-[#f8faf7] border-b border-slate-200 text-slate-500 uppercase">
                        <tr>
                            <th class="p-3.5">Urutan</th>
                            <th class="p-3.5">Nama Paket</th>
                            <th class="p-3.5">Kategori</th>
                            <th class="p-3.5">Nominal Default</th>
                            <th class="p-3.5">Status</th>
                            <th class="p-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($packages as $p)
                            <tr class="hover:bg-slate-50">
                                <td class="p-3.5 text-slate-500">#{{ $p->sort_order }}</td>
                                <td class="p-3.5 font-bold text-slate-800">{{ $p->name }}</td>
                                <td class="p-3.5"><span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-semibold">{{ $p->category }}</span></td>
                                <td class="p-3.5 font-semibold text-[#144d17]">Rp {{ number_format($p->default_price, 0, ',', '.') }}</td>
                                <td class="p-3.5">
                                    <form method="POST" action="{{ route('admin.master.packages.toggle', $p) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg font-bold cursor-pointer {{ $p->is_active ? 'bg-[#f1f8e9] text-[#144d17] border border-[#c5e1a5]' : 'bg-slate-100 text-slate-500' }}">
                                            {{ $p->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </button>
                                    </form>
                                </td>
                                <td class="p-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex gap-1.5">
                                        <a href="{{ route('admin.master.index', ['tab' => 'packages', 'edit_package' => $p->id]) }}" class="px-2.5 py-1 rounded-lg bg-[#ff8a00] text-white font-bold">Edit</a>
                                        <form method="POST" action="{{ route('admin.master.packages.destroy', $p) }}" onsubmit="return confirm('Hapus paket {{ addslashes($p->name) }}?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-red-600 text-white font-bold cursor-pointer">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- TAB 4: PAYMENT CHANNELS --}}
    <section id="tab-channels" class="master-tab-panel {{ $activeTab === 'channels' ? '' : 'hidden' }} space-y-5">
        <div class="bg-white rounded-2xl border {{ $editChannel ? 'border-[#ff9800] bg-[#fffaf2]' : 'border-[#dce8d8]' }} p-5 shadow-xs">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-extrabold text-sm sm:text-base {{ $editChannel ? 'text-[#e65100]' : 'text-[#144d17]' }}">
                    {{ $editChannel ? 'Edit Rekening: ' . $editChannel->name : 'Tambah Kanal Pembayaran / Rekening' }}
                </h2>
                @if($editChannel)
                    <a href="{{ route('admin.master.index', ['tab' => 'channels']) }}" class="text-xs font-bold text-slate-500 hover:underline">Batal Edit</a>
                @endif
            </div>

            <form method="POST"
                  action="{{ $editChannel ? route('admin.master.channels.update', $editChannel) : route('admin.master.channels.store') }}"
                  class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs sm:text-sm">
                @csrf
                @if($editChannel) @method('PUT') @endif

                <input type="text" name="name" value="{{ old('name', $editChannel?->name) }}" placeholder="Nama Bank / Kanal" required class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                <input type="text" name="code" value="{{ old('code', $editChannel?->code) }}" placeholder="Kode (bsi / dana)" required class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                <input type="text" name="account_number" value="{{ old('account_number', $editChannel?->account_number) }}" placeholder="Nomor Rekening" class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                <input type="text" name="account_name" value="{{ old('account_name', $editChannel?->account_name) }}" placeholder="Atas Nama Rekening" class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                <input type="number" name="sort_order" value="{{ old('sort_order', $editChannel?->sort_order ?? ($channels->count() + 1)) }}" min="0" placeholder="Urutan" class="rounded-xl border border-slate-300 bg-white px-3 py-2">

                <div class="sm:col-span-full flex flex-wrap items-center gap-4">
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_pending_status" value="1" @checked(old('is_pending_status', $editChannel?->is_pending_status)) class="rounded border-slate-300">
                        Status Awal Pending
                    </label>
                    @if($editChannel)
                        <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $editChannel->is_active)) class="rounded border-slate-300">
                            Kanal Aktif
                        </label>
                    @endif
                    <button type="submit" class="px-5 py-2.5 rounded-xl {{ $editChannel ? 'bg-[#ff8a00]' : 'bg-gradient-to-r from-[#144d17] to-[#4caf50]' }} text-white font-bold text-xs cursor-pointer">
                        {{ $editChannel ? 'Simpan Rekening' : 'Tambah Rekening' }}
                    </button>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-[#dce8d8] overflow-hidden shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[600px] text-left text-xs">
                    <thead class="bg-[#f8faf7] border-b border-slate-200 text-slate-500 uppercase">
                        <tr>
                            <th class="p-3.5">Nama Kanal</th>
                            <th class="p-3.5">Kode</th>
                            <th class="p-3.5">Rekening</th>
                            <th class="p-3.5">Status</th>
                            <th class="p-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($channels as $ch)
                            <tr class="hover:bg-slate-50">
                                <td class="p-3.5 font-bold text-slate-800">{{ $ch->name }}</td>
                                <td class="p-3.5 font-mono text-slate-500">{{ $ch->code }}</td>
                                <td class="p-3.5">{{ $ch->account_number ?: '-' }} <span class="text-slate-400">{{ $ch->account_name ? "({$ch->account_name})" : '' }}</span></td>
                                <td class="p-3.5">
                                    <form method="POST" action="{{ route('admin.master.channels.toggle', $ch) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg font-bold cursor-pointer {{ $ch->is_active ? 'bg-[#f1f8e9] text-[#144d17] border border-[#c5e1a5]' : 'bg-slate-100 text-slate-500' }}">
                                            {{ $ch->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </button>
                                    </form>
                                </td>
                                <td class="p-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex gap-1.5">
                                        <a href="{{ route('admin.master.index', ['tab' => 'channels', 'edit_channel' => $ch->id]) }}" class="px-2.5 py-1 rounded-lg bg-[#ff8a00] text-white font-bold">Edit</a>
                                        <form method="POST" action="{{ route('admin.master.channels.destroy', $ch) }}" onsubmit="return confirm('Hapus kanal {{ addslashes($ch->name) }}?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-red-600 text-white font-bold cursor-pointer">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- TAB 5: ARTICLES --}}
    <section id="tab-articles" class="master-tab-panel {{ $activeTab === 'articles' ? '' : 'hidden' }} space-y-5">
        <div class="bg-white rounded-2xl border {{ $editArticle ? 'border-[#ff9800] bg-[#fffaf2]' : 'border-[#dce8d8]' }} p-5 shadow-xs">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-extrabold text-sm sm:text-base {{ $editArticle ? 'text-[#e65100]' : 'text-[#144d17]' }}">
                    {{ $editArticle ? 'Edit Artikel: ' . $editArticle->title : 'Terbitkan Artikel & Berita Penyaluran' }}
                </h2>
                @if($editArticle)
                    <a href="{{ route('admin.master.index', ['tab' => 'articles']) }}" class="text-xs font-bold text-slate-500 hover:underline">Batal Edit</a>
                @endif
            </div>

            <form method="POST"
                  action="{{ $editArticle ? route('admin.master.articles.update', $editArticle) : route('admin.master.articles.store') }}"
                  enctype="multipart/form-data"
                  class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs sm:text-sm">
                @csrf
                @if($editArticle) @method('PUT') @endif

                <input type="text" name="title" value="{{ old('title', $editArticle?->title) }}" placeholder="Judul Artikel" required class="rounded-xl border border-slate-300 bg-white px-3 py-2.5">
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="category" value="{{ old('category', $editArticle?->category ?? 'Berita') }}" placeholder="Kategori" required class="rounded-xl border border-slate-300 bg-white px-3 py-2.5">
                    <select name="status" class="rounded-xl border border-slate-300 bg-white px-3 py-2.5">
                        <option value="published" @selected(old('status', $editArticle?->status ?? 'published') === 'published')>Published</option>
                        <option value="draft" @selected(old('status', $editArticle?->status) === 'draft')>Draft</option>
                    </select>
                </div>
                <input type="text" name="excerpt" value="{{ old('excerpt', $editArticle?->excerpt) }}" placeholder="Ringkasan pendek (opsional)" class="md:col-span-2 rounded-xl border border-slate-300 bg-white px-3 py-2">
                <div class="md:col-span-2">
                    <x-rich-editor name="content"
                                   label="Isi Artikel &amp; Berita (Bold, Italic, Underline, Rata Kiri/Tengah/Kanan/Penuh, List)"
                                   placeholder="Tulis isi artikel & kabar penyaluran lengkap di sini..."
                                   minHeight="210px"
                                   :required="true"
                                   :value="old('content', $editArticle?->content)" />
                </div>
                <input type="file" name="cover_image" accept="image/*" class="text-xs bg-white border border-slate-300 rounded-xl p-2">
                <div class="flex justify-end items-center">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#ff8a00] hover:bg-[#e67800] text-white font-bold text-xs cursor-pointer">
                        {{ $editArticle ? 'Simpan Artikel' : 'Terbitkan Artikel' }}
                    </button>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-[#dce8d8] overflow-hidden shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[600px] text-left text-xs">
                    <thead class="bg-[#f8faf7] border-b border-slate-200 text-slate-500 uppercase">
                        <tr>
                            <th class="p-3.5">Judul Artikel</th>
                            <th class="p-3.5">Kategori</th>
                            <th class="p-3.5">Status</th>
                            <th class="p-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($articles as $a)
                            <tr class="hover:bg-slate-50">
                                <td class="p-3.5 font-bold text-slate-800">{{ $a->title }}</td>
                                <td class="p-3.5 text-slate-600">{{ $a->category }}</td>
                                <td class="p-3.5">
                                    <form method="POST" action="{{ route('admin.master.articles.toggle', $a) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg font-bold cursor-pointer {{ $a->status === 'published' ? 'bg-[#f1f8e9] text-[#144d17] border border-[#c5e1a5]' : 'bg-slate-100 text-slate-500' }}">
                                            {{ strtoupper($a->status) }}
                                        </button>
                                    </form>
                                </td>
                                <td class="p-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex gap-1.5">
                                        <a href="{{ route('admin.master.index', ['tab' => 'articles', 'edit_article' => $a->id]) }}" class="px-2.5 py-1 rounded-lg bg-[#ff8a00] text-white font-bold">Edit</a>
                                        <form method="POST" action="{{ route('admin.master.articles.destroy', $a) }}" onsubmit="return confirm('Hapus artikel {{ addslashes($a->title) }}?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-red-600 text-white font-bold cursor-pointer">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- TAB 6: VOLUNTEER CARDS GALLERY --}}
    <section id="tab-volunteers" class="master-tab-panel {{ $activeTab === 'volunteers' ? '' : 'hidden' }} space-y-5">
        <div class="bg-white rounded-2xl border {{ $editVolunteer ? 'border-[#ff9800] bg-[#fffaf2]' : 'border-[#dce8d8]' }} p-5 shadow-xs">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-extrabold text-sm sm:text-base {{ $editVolunteer ? 'text-[#e65100]' : 'text-[#144d17]' }}">
                    {{ $editVolunteer ? 'Edit Kartu Relawan: ' . $editVolunteer->name : 'Tambah Kartu Resmi Relawan (/relawan)' }}
                </h2>
                @if($editVolunteer)
                    <a href="{{ route('admin.master.index', ['tab' => 'volunteers']) }}" class="text-xs font-bold text-slate-500 hover:underline">Batal Edit</a>
                @endif
            </div>

            <form method="POST"
                  action="{{ $editVolunteer ? route('admin.master.volunteers.update', $editVolunteer) : route('admin.master.volunteers.store') }}"
                  enctype="multipart/form-data"
                  class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs sm:text-sm">
                @csrf
                @if($editVolunteer) @method('PUT') @endif

                <input type="text" name="name" value="{{ old('name', $editVolunteer?->name) }}" placeholder="Nama Lengkap & Gelar" required class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                <input type="text" name="volunteer_code" value="{{ old('volunteer_code', $editVolunteer?->volunteer_code) }}" placeholder="ID Relawan (mis. DS25-67)" required class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                <input type="text" name="role_label" value="{{ old('role_label', $editVolunteer?->role_label ?? 'Relawan Robbani Peduli') }}" placeholder="Jabatan / Peran" class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                <input type="number" name="sort_order" value="{{ old('sort_order', $editVolunteer?->sort_order ?? ($volunteers->count() + 1)) }}" min="0" placeholder="Urutan" class="rounded-xl border border-slate-300 bg-white px-3 py-2">

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Foto Kartu ID {{ $editVolunteer ? '(Opsional)' : '(Wajib)' }}</label>
                    <input type="file" name="card_image" accept="image/*" {{ $editVolunteer ? '' : 'required' }} class="w-full text-xs bg-white border border-slate-300 rounded-xl p-1.5">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Avatar Wajah Bulat (Opsional)</label>
                    <input type="file" name="avatar_image" accept="image/*" class="w-full text-xs bg-white border border-slate-300 rounded-xl p-1.5">
                </div>

                @if($editVolunteer)
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $editVolunteer->is_active)) class="rounded border-slate-300">
                        Tampilkan di Publik
                    </label>
                @endif

                <div class="sm:col-span-full">
                    <button type="submit" class="px-5 py-2.5 rounded-xl {{ $editVolunteer ? 'bg-[#ff8a00]' : 'bg-gradient-to-r from-[#144d17] to-[#4caf50]' }} text-white font-bold text-xs cursor-pointer">
                        {{ $editVolunteer ? 'Simpan Kartu Relawan' : 'Tambah Kartu Relawan' }}
                    </button>
                </div>
            </form>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
            @foreach($volunteers as $v)
                <div class="bg-white rounded-2xl border border-[#dce8d8] overflow-hidden shadow-xs flex flex-col justify-between">
                    <div class="aspect-[440/710] bg-white overflow-hidden relative border-b border-slate-100">
                        <img src="{{ $v->card_image_url }}" alt="{{ $v->name }}" loading="lazy" class="w-full h-full object-contain">
                        <span class="absolute top-2 left-2 px-2 py-0.5 rounded bg-black/60 text-white text-[10px] font-bold">{{ $v->formattedCode() }}</span>
                    </div>
                    <div class="p-3 space-y-2">
                        <div class="font-bold text-xs text-slate-800 truncate">{{ $v->name }}</div>
                        <div class="flex items-center justify-between gap-1">
                            <form method="POST" action="{{ route('admin.master.volunteers.toggle', $v) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="px-2 py-0.5 rounded text-[10px] font-bold cursor-pointer {{ $v->is_active ? 'bg-[#f1f8e9] text-[#144d17]' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $v->is_active ? 'Aktif' : 'Draft' }}
                                </button>
                            </form>
                            <div class="flex gap-1">
                                <a href="{{ route('admin.master.index', ['tab' => 'volunteers', 'edit_volunteer' => $v->id]) }}" class="px-2 py-0.5 rounded bg-[#ff8a00] text-white text-[10px] font-bold">Edit</a>
                                <form method="POST" action="{{ route('admin.master.volunteers.destroy', $v) }}" onsubmit="return confirm('Hapus kartu {{ addslashes($v->name) }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="px-2 py-0.5 rounded bg-red-600 text-white text-[10px] font-bold cursor-pointer">Hapus</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- TAB 7: TENTANG KAMI / PROFIL LEMBAGA --}}
    <section id="tab-about" class="master-tab-panel {{ $activeTab === 'about' ? '' : 'hidden' }}">
        <div class="bg-white rounded-2xl border border-[#dce8d8] p-6 shadow-xs max-w-5xl">
            <h2 class="font-extrabold text-[#144d17] text-base mb-1">Konten Halaman Tentang Kami &amp; Footer Website</h2>
            <p class="text-xs text-slate-500 mb-5">Perubahan langsung tampil di halaman publik Tentang Kami, termasuk kartu Daftar Program ZISWAF dan Strategi Pemenangan ZISWAF.</p>

            <form method="POST" action="{{ route('admin.master.about.update') }}" enctype="multipart/form-data" class="space-y-5 text-sm">
                @csrf @method('PATCH')
                <input type="hidden" name="about_cards_present" value="1">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Nama Lembaga</label>
                        <input type="text" name="institution_name" value="{{ old('institution_name', $aboutSettings['institution_name']) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">WhatsApp Admin</label>
                        <input type="text" name="institution_whatsapp" value="{{ old('institution_whatsapp', $aboutSettings['institution_whatsapp']) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Headline Tentang Kami</label>
                    <input type="text" name="about_headline" value="{{ old('about_headline', $aboutSettings['about_headline']) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5">
                </div>
                <div>
                    <x-rich-editor name="about_description"
                                   label="Deskripsi Profil Lembaga"
                                   placeholder="Tulis profil Dompet Sosial Robbani Peduli..."
                                   minHeight="140px"
                                   :required="true"
                                   :value="old('about_description', $aboutSettings['about_description'])" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Alamat Kantor / Sekretariat</label>
                        <input type="text" name="institution_address" value="{{ old('institution_address', $aboutSettings['institution_address']) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Rekening Resmi Utama</label>
                        <input type="text" name="institution_bank_info" value="{{ old('institution_bank_info', $aboutSettings['institution_bank_info']) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5">
                    </div>
                </div>

                {{-- 2 Kartu Poster/Infografis Bawah Halaman Tentang Kami --}}
                <div class="pt-4 border-t border-slate-200">
                    <h3 class="font-extrabold text-[#144d17] text-sm mb-1">Kartu Poster &amp; Infografis Halaman Tentang Kami</h3>
                    <p class="text-xs text-slate-500 mb-4">Kelola judul, gambar poster/infografis, keterangan tambahan, atau sembunyikan kartu di bagian bawah halaman Tentang Kami.</p>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                        {{-- Kartu Kiri: Daftar Program ZISWAF --}}
                        <div class="rounded-2xl border border-[#dce8d8] bg-[#f8faf7] p-4 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-extrabold uppercase tracking-wider text-[#144d17]">Kartu 1 (Kiri)</span>
                                <label class="inline-flex items-center gap-2 text-xs font-bold text-[#144d17] cursor-pointer">
                                    <input type="checkbox" name="about_program_card_enabled" value="1"
                                           @checked(old('about_program_card_enabled', $aboutSettings['about_program_card_enabled'] ?? '1') !== '0')
                                           class="rounded border-slate-300 text-[#4caf50]">
                                    Tampilkan di Publik
                                </label>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">Judul Kartu 1</label>
                                <input type="text" name="about_program_card_title"
                                       value="{{ old('about_program_card_title', $aboutSettings['about_program_card_title']) }}"
                                       placeholder="Daftar Program ZISWAF DSRP 1447 H"
                                       class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2">
                            </div>
                            <div class="bg-white rounded-xl border border-slate-200 p-2.5 space-y-2">
                                <div class="text-[11px] font-bold text-slate-500">Gambar Saat Ini:</div>
                                <img src="{{ $aboutSettings['about_program_card_image_url'] }}" alt="Preview Kartu 1" class="max-h-44 mx-auto rounded-lg object-contain">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Ganti Gambar Poster (Opsional, JPG/PNG/WebP)</label>
                                    <input type="file" name="about_program_card_image_file" accept="image/jpeg,image/png,image/webp"
                                           class="w-full text-xs bg-[#f8faf7] border border-slate-300 rounded-lg p-1.5">
                                </div>
                                <label class="inline-flex items-center gap-1.5 text-[11px] text-slate-500 cursor-pointer">
                                    <input type="checkbox" name="reset_program_card_image" value="1" class="rounded border-slate-300">
                                    Kembalikan ke gambar bawaan
                                </label>
                            </div>
                            <div>
                                <x-rich-editor name="about_program_card_description"
                                               label="Keterangan / Rincian Tambahan Kartu 1 (Opsional)"
                                               placeholder="Tambahkan penjelasan daftar program bila diperlukan..."
                                               minHeight="100px"
                                               :value="old('about_program_card_description', $aboutSettings['about_program_card_description'])" />
                            </div>
                        </div>

                        {{-- Kartu Kanan: Strategi Pemenangan ZISWAF --}}
                        <div class="rounded-2xl border border-[#dce8d8] bg-[#f8faf7] p-4 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-extrabold uppercase tracking-wider text-[#e65100]">Kartu 2 (Kanan)</span>
                                <label class="inline-flex items-center gap-2 text-xs font-bold text-[#144d17] cursor-pointer">
                                    <input type="checkbox" name="about_strategy_card_enabled" value="1"
                                           @checked(old('about_strategy_card_enabled', $aboutSettings['about_strategy_card_enabled'] ?? '1') !== '0')
                                           class="rounded border-slate-300 text-[#4caf50]">
                                    Tampilkan di Publik
                                </label>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">Judul Kartu 2</label>
                                <input type="text" name="about_strategy_card_title"
                                       value="{{ old('about_strategy_card_title', $aboutSettings['about_strategy_card_title']) }}"
                                       placeholder="Strategi Pemenangan ZISWAF"
                                       class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2">
                            </div>
                            <div class="bg-white rounded-xl border border-slate-200 p-2.5 space-y-2">
                                <div class="text-[11px] font-bold text-slate-500">Gambar Saat Ini:</div>
                                <img src="{{ $aboutSettings['about_strategy_card_image_url'] }}" alt="Preview Kartu 2" class="max-h-44 mx-auto rounded-lg object-contain">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Ganti Gambar Infografis (Opsional, JPG/PNG/WebP)</label>
                                    <input type="file" name="about_strategy_card_image_file" accept="image/jpeg,image/png,image/webp"
                                           class="w-full text-xs bg-[#f8faf7] border border-slate-300 rounded-lg p-1.5">
                                </div>
                                <label class="inline-flex items-center gap-1.5 text-[11px] text-slate-500 cursor-pointer">
                                    <input type="checkbox" name="reset_strategy_card_image" value="1" class="rounded border-slate-300">
                                    Kembalikan ke gambar bawaan
                                </label>
                            </div>
                            <div>
                                <x-rich-editor name="about_strategy_card_description"
                                               label="Keterangan / Rincian Tambahan Kartu 2 (Opsional)"
                                               placeholder="Tambahkan penjelasan strategi pemenangan ZISWAF bila diperlukan..."
                                               minHeight="100px"
                                               :value="old('about_strategy_card_description', $aboutSettings['about_strategy_card_description'])" />
                            </div>
                        </div>
                    </div>
                </div>

                <button type="submit" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-[#144d17] to-[#4caf50] text-white font-bold text-xs cursor-pointer">
                    Simpan Konten Tentang Kami
                </button>
            </form>
        </div>
    </section>
</div>

@push('scripts')
<script>
function switchMasterTab(tabId) {
    document.querySelectorAll('.master-tab-panel').forEach(p => {
        p.classList.toggle('hidden', p.id !== 'tab-' + tabId);
    });
    document.querySelectorAll('.master-tab-btn').forEach(btn => {
        const active = btn.dataset.tab === tabId;
        btn.className = active
            ? 'master-tab-btn px-3.5 py-2.5 rounded-xl text-xs font-extrabold flex items-center gap-2 transition cursor-pointer bg-gradient-to-r from-[#144d17] to-[#4caf50] text-white shadow-xs'
            : 'master-tab-btn px-3.5 py-2.5 rounded-xl text-xs font-extrabold flex items-center gap-2 transition cursor-pointer text-slate-600 hover:bg-[#f1f8e9] hover:text-[#144d17]';
    });
}
</script>
@endpush
@endsection
