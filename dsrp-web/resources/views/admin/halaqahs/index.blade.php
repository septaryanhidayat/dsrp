@extends('layouts.admin')

@section('title', 'Manajemen Kelompok Relawan - Admin DSRP')
@section('admin_title', 'Manajemen Kelompok Relawan')
@section('admin_subtitle', 'Atur pembina, target kelompok, dan keanggotaan relawan')

@section('content')
@php
    $isEdit = isset($editHalaqah) && $editHalaqah !== null;
    $editMemberIds = $isEdit ? $editHalaqah->members->pluck('id')->all() : [];
@endphp

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    {{-- Form Buat / Edit Halaqah (matching 9. Dashboard Admin Kelompok.png) --}}
    <div class="bg-white rounded-2xl border border-[#dce8d8] p-5 shadow-xs">
        <h4 class="font-extrabold text-[#1a5d1a] text-base border-b border-slate-100 pb-3 mb-4">
            {{ $isEdit ? 'Edit Kelompok: ' . $editHalaqah->name : 'Buat Kelompok Relawan Baru' }}
        </h4>

        <form method="POST"
              action="{{ $isEdit ? route('admin.halaqahs.update', $editHalaqah) : route('admin.halaqahs.store') }}"
              class="space-y-4 text-sm">
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Nama Kelompok Relawan</label>
                <input type="text" name="name" value="{{ old('name', $editHalaqah?->name) }}" required
                       placeholder="Contoh: KELOMPOK IKHWAN 1"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Pilih Pembina</label>
                <select name="pembina_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5 bg-white">
                    <option value="">-- Pilih Pembina --</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" @selected(old('pembina_id', $editHalaqah?->pembina_id) == $u->id)>
                            {{ $u->name }} ({{ ucfirst($u->role) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Target Kelompok (Rp, 0 = otomatis sum anggota)</label>
                <input type="number" name="target_amount" value="{{ old('target_amount', $editHalaqah?->target_amount ?? 0) }}" min="0"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Anggota (Relawan)</label>
                <div class="max-h-56 overflow-y-auto border border-slate-200 rounded-lg p-3 bg-[#f9f9f9] space-y-1.5 text-xs">
                    @foreach($users as $u)
                        @php
                            $inThis = in_array($u->id, $editMemberIds, true);
                            $available = ! $u->halaqah_id || ($isEdit && $u->halaqah_id === $editHalaqah->id);
                        @endphp
                        @if($available || $inThis)
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="member_ids[]" value="{{ $u->id }}" @checked($inThis)
                                       class="rounded border-slate-300 text-[#689f38]">
                                <span>{{ $u->name }}</span>
                            </label>
                        @endif
                    @endforeach
                </div>
            </div>

            <div class="flex gap-2">
                <button type="submit" class="flex-1 py-2.5 rounded-xl bg-gradient-to-r from-[#1a5d1a] to-[#4caf50] hover:opacity-95 text-white font-bold cursor-pointer">
                    Simpan
                </button>
                @if($isEdit)
                    <a href="{{ route('admin.halaqahs.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-200 text-slate-800 font-bold text-xs flex items-center">
                        Batal
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Daftar Halaqah (Accordion style matching 9. Dashboard Admin Kelompok.png) --}}
    <div class="lg:col-span-2 bg-white rounded-2xl border border-[#dce8d8] overflow-hidden shadow-xs">
        <div class="px-5 py-3.5 bg-[#f8faf7] border-b border-[#e5efe2] flex items-center justify-between font-extrabold text-sm text-[#1a5d1a]">
            <span><i class="fas fa-users mr-1.5 text-[#4caf50]"></i> Daftar Kelompok Relawan</span>
            <a href="{{ route('portal.pembina.pdf') }}" target="_blank"
               class="inline-flex items-center gap-1.5 bg-[#1a5d1a] hover:bg-[#134616] text-white px-3 py-1.5 rounded-xl text-xs font-bold">
                <i class="fas fa-file-pdf"></i> Download PDF
            </a>
        </div>

        <div class="p-4 sm:p-5 space-y-3">
            @forelse($halaqahs as $h)
                @php
                    $sum = $groupsSummary->get($h->id);
                    $gTotal = $sum['total_collected'] ?? 0;
                    $gTarget = $sum['target_amount'] ?? $h->effectiveTarget();
                    $gPct = $sum['percentage'] ?? 0;
                    $members = $sum['members'] ?? collect();
                @endphp
                <details class="dsrp-acc rounded-xl border border-slate-200 overflow-hidden shadow-xs">
                    <summary class="px-4 py-3.5 bg-[#f9f9f9] hover:bg-[#f1f8e9] cursor-pointer flex flex-wrap justify-between items-center gap-2 font-bold text-sm">
                        <span>
                            {{ $h->name }}
                            <small class="font-normal text-slate-500 ml-1">(Pembina: {{ $h->pembina?->name ?? '-' }})</small>
                        </span>
                        <span class="text-xs font-extrabold text-[#689f38]">
                            Rp {{ number_format($gTotal, 0, ',', '.') }} ({{ $gPct }}%)
                        </span>
                    </summary>
                    <div class="p-4 bg-white border-t border-slate-100">
                        <div class="flex flex-wrap justify-between items-center gap-2 mb-3 text-xs text-slate-500">
                            <span>Target: <strong>Rp {{ number_format($gTarget, 0, ',', '.') }}</strong></span>
                            <div class="flex items-center gap-3 font-bold">
                                <a href="{{ route('admin.halaqahs.index', ['edit_group' => $h->id]) }}" class="text-[#ff9800] hover:underline">Edit</a>
                                <span>|</span>
                                <form method="POST" action="{{ route('admin.halaqahs.destroy', $h) }}" class="inline" onsubmit="return confirm('Hapus kelompok ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:underline cursor-pointer">Hapus</button>
                                </form>
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left border-collapse">
                                <thead>
                                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-500">
                                        <th class="p-2.5">Anggota</th>
                                        <th class="p-2.5">Capaian</th>
                                        <th class="p-2.5 text-right">%</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($members as $m)
                                        <tr>
                                            <td class="p-2.5 font-medium">
                                                {{ $m['name'] }}
                                                @if($m['is_pembina'])
                                                    <strong class="text-[#689f38] text-[10px]">(Pembina)</strong>
                                                @endif
                                            </td>
                                            <td class="p-2.5">Rp {{ number_format($m['total_collected'], 0, ',', '.') }}</td>
                                            <td class="p-2.5 text-right font-bold {{ $m['percentage'] < 50 ? 'text-red-600' : 'text-green-600' }}">{{ $m['percentage'] }}%</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </details>
            @empty
                <div class="p-6 text-center text-slate-400 text-sm">Belum ada kelompok relawan.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
