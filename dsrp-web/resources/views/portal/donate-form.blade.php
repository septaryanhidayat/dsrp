@extends(($adminEditMode ?? false) && auth()->user()?->isAdmin() ? 'layouts.admin' : 'layouts.portal')

@section('title', ($donation ? 'Edit Donasi ' . $donation->invoice_number : 'Input Donasi Multi-Item') . ' - DSRP')
@section('admin_title', $donation ? 'Edit Laporan Donasi ' . $donation->invoice_number : 'Input Donasi')

@section('content')
@php
    $isEdit = $donation !== null;
    $existingItems = $isEdit ? $donation->items : collect();
    $initialCount = max(1, $existingItems->count());
@endphp

<div class="bg-white rounded-[20px] p-5 sm:p-9 shadow-[0_10px_30px_rgba(0,0,0,0.05)] border border-slate-100">
    <h3 class="text-lg sm:text-xl font-extrabold text-slate-800 mb-5">
        {{ $isEdit ? 'Edit Laporan Donasi (' . $donation->invoice_number . ')' : 'Input Laporan Donasi (Multi Item)' }}
    </h3>

    @if($adminEditMode && $isEdit)
        <div class="mb-5 rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-800">
            Mode Admin: Mengedit data milik <strong>{{ $donation->user?->name ?? $donation->relawan_name_snapshot ?? 'Relawan' }}</strong>
        </div>
    @endif

    <form method="POST"
          action="{{ $isEdit ? route('portal.donations.update', $donation) : route('portal.donations.store') }}"
          enctype="multipart/form-data"
          class="space-y-5">
        @csrf
        @if($isEdit)
            @method('PUT')
            @if($adminEditMode)
                <input type="hidden" name="admin_edit" value="1">
            @endif
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
            <div>
                <label class="block text-sm font-bold text-slate-600 mb-2">Tanggal Input (WIB)</label>
                <input type="text"
                       value="{{ ($isEdit ? ($donation->input_at ?? $donation->created_at) : now())->timezone('Asia/Jakarta')->format('d F Y H:i') }} WIB"
                       disabled
                       class="w-full rounded-xl border-[1.5px] border-slate-200 bg-slate-100 text-slate-600 px-4 py-3.5 text-sm sm:text-base">
            </div>
            <div>
                <label class="block text-sm font-bold text-slate-600 mb-2">Tanggal Donasi</label>
                <input type="date"
                       name="donation_date"
                       value="{{ old('donation_date', $isEdit ? $donation->donation_date->toDateString() : now()->timezone('Asia/Jakarta')->toDateString()) }}"
                       required
                       class="w-full rounded-xl border-[1.5px] border-slate-200 bg-white px-4 py-3.5 text-sm sm:text-base focus:border-[#8bc34a] focus:outline-none">
            </div>
        </div>

        <div>
            <label class="block text-sm font-bold text-slate-600 mb-2">Sumber Donasi</label>
            @php $curSumber = old('sumber_donasi', $donation?->sumber_donasi ?? ''); @endphp
            <select name="sumber_donasi" required
                    class="w-full rounded-xl border-[1.5px] border-slate-200 bg-white px-4 py-3.5 text-sm sm:text-base font-bold text-[#689f38] focus:border-[#8bc34a] focus:outline-none">
                <option value="" disabled @selected($curSumber === '')>-- Pilih Sumber --</option>
                <option value="SDM" @selected($curSumber === 'SDM')>SDM (Guru/Staff)</option>
                <option value="Wali Siswa" @selected($curSumber === 'Wali Siswa')>Wali Siswa</option>
                <option value="Eksternal" @selected($curSumber === 'Eksternal')>Eksternal (Umum)</option>
            </select>
        </div>

        <div>
            <label class="block text-sm font-bold text-slate-700 mb-2.5">Rincian Donasi</label>
            <div id="items-container" class="space-y-2.5">
                @if($isEdit && $existingItems->isNotEmpty())
                    @foreach($existingItems as $idx => $item)
                        <div class="item-row flex flex-col sm:flex-row sm:items-center gap-2.5 bg-[#fafafa] p-3 rounded-xl border border-slate-200">
                            <select name="items[{{ $idx }}][donation_package_id]" onchange="onPackageChange(this)" required
                                    class="pkg-select w-full sm:flex-[2] rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
                                <option value="">-- Pilih Jenis --</option>
                                @foreach($packages as $pkg)
                                    <option value="{{ $pkg->id }}" data-price="{{ $pkg->default_price }}" @selected($item->donation_package_id == $pkg->id || $item->item_name === $pkg->name)>
                                        {{ $pkg->name }}
                                    </option>
                                @endforeach
                            </select>
                            <input type="number" name="items[{{ $idx }}][qty]" value="{{ $item->qty }}" min="1" oninput="recalcTotals()" required
                                   class="qty-input w-full sm:w-24 rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm" placeholder="Qty">
                            <input type="number" name="items[{{ $idx }}][unit_price]" value="{{ $item->unit_price }}" min="100" oninput="recalcTotals()" required
                                   class="price-input w-full sm:flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm" placeholder="Nominal">
                            <span class="subtotal-display font-bold text-sm text-slate-700 sm:min-w-[110px] text-right">
                                Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                            </span>
                            <button type="button" onclick="removeRow(this)"
                                    class="bg-[#f44336] hover:bg-red-600 text-white px-4 py-2.5 rounded-lg text-xs font-bold cursor-pointer">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    @endforeach
                @else
                    <div class="item-row flex flex-col sm:flex-row sm:items-center gap-2.5 bg-[#fafafa] p-3 rounded-xl border border-slate-200">
                        <select name="items[0][donation_package_id]" onchange="onPackageChange(this)" required
                                class="pkg-select w-full sm:flex-[2] rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
                            <option value="">-- Pilih Jenis --</option>
                            @foreach($packages as $pkg)
                                <option value="{{ $pkg->id }}" data-price="{{ $pkg->default_price }}">{{ $pkg->name }}</option>
                            @endforeach
                        </select>
                        <input type="number" name="items[0][qty]" value="1" min="1" oninput="recalcTotals()" required
                               class="qty-input w-full sm:w-24 rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm" placeholder="Qty">
                        <input type="number" name="items[0][unit_price]" min="100" oninput="recalcTotals()" required
                               class="price-input w-full sm:flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm" placeholder="Nominal">
                        <span class="subtotal-display font-bold text-sm text-slate-700 sm:min-w-[110px] text-right">Rp 0</span>
                        <button type="button" onclick="removeRow(this)"
                                class="bg-[#f44336] hover:bg-red-600 text-white px-4 py-2.5 rounded-lg text-xs font-bold cursor-pointer">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                @endif
            </div>

            <button type="button" onclick="addDonationRow()"
                    class="mt-3 inline-flex items-center gap-2 bg-[#ff8a00] hover:bg-[#e67800] text-white px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold shadow-xs cursor-pointer">
                <i class="fas fa-plus-circle"></i> Tambah Item Lain
            </button>

            <div class="mt-4 bg-[#f1f8e9] border border-[#cde8ba] rounded-xl px-5 py-4 text-right text-xl sm:text-2xl font-extrabold text-[#1a5d1a]">
                Total: <span id="grand-total">Rp {{ number_format($isEdit ? $donation->total_amount : 0, 0, ',', '.') }}</span>
            </div>
        </div>

        <div>
            <label class="block text-sm font-bold text-slate-600 mb-2">Tujuan Transfer / Pembayaran</label>
            @php $curChannelId = old('payment_channel_id', $donation?->payment_channel_id); @endphp
            <select name="payment_channel_id" required
                    class="w-full rounded-xl border-[1.5px] border-slate-200 bg-white px-4 py-3.5 text-sm sm:text-base focus:border-[#8bc34a] focus:outline-none">
                <option value="" disabled @selected(! $curChannelId)>-- Pilih Metode Pembayaran --</option>
                @foreach($channels as $ch)
                    <option value="{{ $ch->id }}" @selected($curChannelId == $ch->id || ($isEdit && ! $curChannelId && $donation->payment_channel_name === $ch->name))>
                        {{ $ch->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
            <div>
                <label class="block text-sm font-bold text-slate-600 mb-2">Nama Donatur</label>
                <input type="text" name="donor_name" value="{{ old('donor_name', $donation?->donor_name) }}" required
                       placeholder="Nama lengkap donatur"
                       class="w-full rounded-xl border-[1.5px] border-slate-200 bg-white px-4 py-3.5 text-sm sm:text-base focus:border-[#8bc34a] focus:outline-none">
            </div>
            <div>
                <label class="block text-sm font-bold text-slate-600 mb-2">Nomor HP / WA</label>
                <input type="text" name="donor_phone" value="{{ old('donor_phone', $donation?->donor_phone) }}"
                       placeholder="08xxxxxxxxxx"
                       class="w-full rounded-xl border-[1.5px] border-slate-200 bg-white px-4 py-3.5 text-sm sm:text-base focus:border-[#8bc34a] focus:outline-none">
            </div>
        </div>

        <div>
            <label class="block text-sm font-bold text-slate-600 mb-2">Keterangan</label>
            <textarea name="notes" rows="3"
                      class="w-full rounded-xl border-[1.5px] border-slate-200 bg-white px-4 py-3.5 text-sm sm:text-base focus:border-[#8bc34a] focus:outline-none">{{ old('notes', $donation?->notes) }}</textarea>
        </div>

        <div>
            <label class="block text-sm font-bold text-slate-600 mb-2">
                Bukti Transfer {{ $isEdit ? '(Opsional jika tidak ganti)' : '' }}
            </label>
            <input type="file" name="proof_image" accept="image/*"
                   class="w-full rounded-xl border-[1.5px] border-slate-200 bg-white px-4 py-3 text-sm">
            @if($isEdit && $donation->proof_image_url)
                <p class="mt-2 text-xs text-[#689f38] font-bold">
                    <i class="fas fa-check-circle"></i> Bukti tersimpan:
                    <a href="{{ $donation->proof_image_url }}" target="_blank" class="underline">Lihat Gambar</a>
                </p>
            @endif
        </div>

        <button type="submit"
                class="w-full bg-gradient-to-r from-[#1a5d1a] to-[#4caf50] hover:opacity-95 text-white font-extrabold py-4 rounded-[15px] text-base sm:text-lg shadow-md cursor-pointer uppercase tracking-wide transition">
            SIMPAN LAPORAN
        </button>
    </form>
</div>

@push('scripts')
<script>
let rowIdx = {{ $initialCount }};
function addDonationRow() {
    const container = document.getElementById('items-container');
    const first = container.querySelector('.item-row');
    const clone = first.cloneNode(true);
    clone.querySelectorAll('select, input').forEach(el => {
        el.name = el.name.replace(/\[\d+\]/, `[${rowIdx}]`);
        if (el.classList.contains('qty-input')) el.value = 1;
        else if (el.classList.contains('price-input')) el.value = '';
        else if (el.tagName === 'SELECT') el.selectedIndex = 0;
    });
    const sub = clone.querySelector('.subtotal-display');
    if (sub) sub.innerText = 'Rp 0';
    container.appendChild(clone);
    rowIdx++;
}
function removeRow(btn) {
    const rows = document.querySelectorAll('#items-container .item-row');
    if (rows.length <= 1) return;
    btn.closest('.item-row').remove();
    recalcTotals();
}
function onPackageChange(select) {
    const price = parseInt(select.selectedOptions[0]?.dataset?.price || '0', 10);
    const row = select.closest('.item-row');
    const priceInput = row.querySelector('.price-input');
    if (price > 0) priceInput.value = price;
    recalcTotals();
}
function recalcTotals() {
    let total = 0;
    document.querySelectorAll('#items-container .item-row').forEach(row => {
        const qty = Math.max(0, parseInt(row.querySelector('.qty-input').value || '0', 10));
        const price = Math.max(0, parseInt(row.querySelector('.price-input').value || '0', 10));
        const sub = qty * price;
        total += sub;
        const subEl = row.querySelector('.subtotal-display');
        if (subEl) subEl.innerText = 'Rp ' + sub.toLocaleString('id-ID');
    });
    document.getElementById('grand-total').innerText = 'Rp ' + total.toLocaleString('id-ID');
}
document.addEventListener('DOMContentLoaded', recalcTotals);
</script>
@endpush
@endsection
