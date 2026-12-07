@extends('layouts.portal')

@section('title', 'Input Donasi Multi-Item - DSRP')
@section('heading', 'Input Laporan Donasi (Multi-Item)')
@section('subheading', 'Satu bukti transfer dapat dirinci ke lebih dari satu jenis program donasi.')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 max-w-3xl">
    <form method="POST" action="{{ route('portal.donations.store') }}" enctype="multipart/form-data" class="space-y-5">
        @csrf

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Tanggal Donasi</label>
                <input type="date" name="donation_date" value="{{ old('donation_date', now()->toDateString()) }}" required
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Sumber Donasi</label>
                <select name="sumber_donasi" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    @foreach(['Eksternal', 'Wali Siswa', 'SDM'] as $sumber)
                        <option value="{{ $sumber }}" @selected(old('sumber_donasi') === $sumber)>{{ $sumber }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <div class="flex items-center justify-between mb-2">
                <label class="text-xs font-semibold text-slate-600 uppercase">Rincian Item Donasi</label>
                <button type="button" onclick="addDonationRow()" class="text-xs bg-sky-600 hover:bg-sky-700 text-white px-3 py-1.5 rounded-lg font-semibold cursor-pointer">
                    + Tambah Item Lain
                </button>
            </div>
            <div id="items-container" class="space-y-2">
                <div class="item-row grid grid-cols-12 gap-2 items-center bg-slate-50 p-3 rounded-xl border border-slate-200">
                    <div class="col-span-12 sm:col-span-5">
                        <select name="items[0][donation_package_id]" onchange="onPackageChange(this)" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
                            <option value="">-- Pilih Jenis Donasi --</option>
                            @foreach($packages as $pkg)
                                <option value="{{ $pkg->id }}" data-price="{{ $pkg->default_price }}">{{ $pkg->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-4 sm:col-span-2">
                        <input type="number" name="items[0][qty]" value="1" min="1" oninput="recalcTotals()" required
                            class="qty-input w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm" placeholder="Qty">
                    </div>
                    <div class="col-span-6 sm:col-span-4">
                        <input type="number" name="items[0][unit_price]" min="100" oninput="recalcTotals()" required
                            class="price-input w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm" placeholder="Nominal (Rp)">
                    </div>
                    <div class="col-span-2 sm:col-span-1 text-right">
                        <button type="button" onclick="removeRow(this)" class="text-red-600 hover:text-red-800 text-xs font-bold cursor-pointer">Hapus</button>
                    </div>
                </div>
            </div>
            <div class="mt-2 text-right font-bold text-emerald-700 text-lg">
                Total: <span id="grand-total">Rp 0</span>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Tujuan Transfer / Pembayaran</label>
                <select name="payment_channel_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    @foreach($channels as $ch)
                        <option value="{{ $ch->id }}">{{ $ch->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Nama Donatur</label>
                <input type="text" name="donor_name" value="{{ old('donor_name') }}" required
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" placeholder="Nama lengkap donatur">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Nomor HP / WA Donatur</label>
                <input type="text" name="donor_phone" value="{{ old('donor_phone') }}"
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" placeholder="08xxxxxxxxxx">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Bukti Transfer (Gambar)</label>
                <input type="file" name="proof_image" accept="image/*"
                    class="w-full rounded-xl border border-slate-300 px-3 py-1.5 text-sm bg-white">
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Keterangan Tambahan</label>
            <textarea name="notes" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('notes') }}</textarea>
        </div>

        <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-3 rounded-xl shadow-sm cursor-pointer">
            SIMPAN LAPORAN DONASI
        </button>
    </form>
</div>

<script>
let rowIdx = 1;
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
    const priceInput = select.closest('.item-row').querySelector('.price-input');
    if (price > 0) priceInput.value = price;
    recalcTotals();
}
function recalcTotals() {
    let total = 0;
    document.querySelectorAll('#items-container .item-row').forEach(row => {
        const qty = parseInt(row.querySelector('.qty-input').value || '0', 10);
        const price = parseInt(row.querySelector('.price-input').value || '0', 10);
        total += Math.max(0, qty) * Math.max(0, price);
    });
    document.getElementById('grand-total').innerText = 'Rp ' + total.toLocaleString('id-ID');
}
</script>
@endsection
