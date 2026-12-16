@extends(($adminEditMode ?? false) && auth()->user()?->isAdmin() ? 'layouts.admin' : 'layouts.portal')

@section('title', ($donation ? 'Edit Donasi ' . $donation->invoice_number : 'Input Donasi Multi-Item') . ' - DSRP')
@section('admin_title', $donation ? 'Edit Laporan Donasi ' . $donation->invoice_number : 'Input Donasi')

@section('content')
@php
    $isEdit = $donation !== null;
    $oldItems = old('items');
    if (is_array($oldItems) && $oldItems !== []) {
        $formItems = collect(array_values($oldItems))->map(fn ($r) => [
            'donation_package_id' => $r['donation_package_id'] ?? null,
            'item_name' => $r['item_name'] ?? '',
            'qty' => (int) ($r['qty'] ?? 1),
            'unit_price' => (int) ($r['unit_price'] ?? 0),
            'subtotal' => ((int) ($r['qty'] ?? 1)) * ((int) ($r['unit_price'] ?? 0)),
        ]);
    } elseif ($isEdit && $donation->items->isNotEmpty()) {
        $formItems = $donation->items->map(fn ($it) => [
            'donation_package_id' => $it->donation_package_id,
            'item_name' => $it->item_name,
            'qty' => (int) $it->qty,
            'unit_price' => (int) $it->unit_price,
            'subtotal' => (int) $it->subtotal,
        ]);
    } else {
        $formItems = collect([[
            'donation_package_id' => null,
            'item_name' => '',
            'qty' => 1,
            'unit_price' => '',
            'subtotal' => 0,
        ]]);
    }
    $initialCount = max(1, $formItems->count());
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
                @foreach($formItems as $idx => $item)
                    <div class="item-row flex flex-col sm:flex-row sm:items-center gap-2.5 bg-[#fafafa] p-3 rounded-xl border border-slate-200">
                        <select name="items[{{ $idx }}][donation_package_id]" onchange="onPackageChange(this)" required
                                class="pkg-select w-full sm:flex-[2] rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
                            <option value="">-- Pilih Jenis --</option>
                            @foreach($packages as $pkg)
                                <option value="{{ $pkg->id }}" data-price="{{ $pkg->default_price }}" @selected(($item['donation_package_id'] ?? null) == $pkg->id || ($item['item_name'] ?? '') === $pkg->name)>
                                    {{ $pkg->name }}
                                </option>
                            @endforeach
                        </select>
                        <input type="number" name="items[{{ $idx }}][qty]" value="{{ $item['qty'] ?: 1 }}" min="1" max="1000" oninput="recalcTotals()" required
                               class="qty-input w-full sm:w-24 rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm" placeholder="Qty">
                        <input type="number" name="items[{{ $idx }}][unit_price]" value="{{ $item['unit_price'] !== 0 ? $item['unit_price'] : '' }}" min="100" oninput="recalcTotals()" required
                               class="price-input w-full sm:flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm" placeholder="Nominal">
                        <span class="subtotal-display font-bold text-sm text-slate-700 sm:min-w-[110px] text-right">
                            Rp {{ number_format((int) ($item['subtotal'] ?? 0), 0, ',', '.') }}
                        </span>
                        <button type="button" onclick="removeRow(this)" aria-label="Hapus baris"
                                class="bg-[#f44336] hover:bg-red-600 text-white px-4 py-2.5 rounded-lg text-xs font-bold cursor-pointer">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                @endforeach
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
            <select id="donate-channel-select" name="payment_channel_id" required onchange="onChannelChange()"
                    class="w-full rounded-xl border-[1.5px] border-slate-200 bg-white px-4 py-3.5 text-sm sm:text-base focus:border-[#8bc34a] focus:outline-none">
                <option value="" disabled @selected(! $curChannelId)>-- Pilih Metode Pembayaran --</option>
                @foreach($channels as $ch)
                    <option value="{{ $ch->id }}"
                            data-name="{{ $ch->name }}"
                            data-account="{{ $ch->account_number }}"
                            data-holder="{{ $ch->account_name }}"
                            @selected($curChannelId == $ch->id || ($isEdit && ! $curChannelId && $donation->payment_channel_name === $ch->name))>
                        {{ $ch->name }}{{ $ch->account_number ? ' — ' . $ch->account_number : '' }}
                    </option>
                @endforeach
            </select>
            <div id="channel-account-hint" class="hidden mt-2 rounded-xl bg-[#f1f8e9] border border-[#cde6be] px-3.5 py-2 text-xs text-[#144d17]"></div>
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
            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                <label class="block text-sm font-bold text-slate-600">
                    Bukti Transfer {{ $isEdit ? '(Opsional jika tidak ganti)' : '' }}
                </label>
                @if($geminiEnabled ?? false)
                    <button type="button" id="btn-ocr-proof" onclick="runDraftProofOcr()"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#fff8ed] hover:bg-[#ff8a00] text-[#c75b00] hover:text-white border border-[#ffcc80] text-xs font-extrabold transition cursor-pointer">
                        <i class="fas fa-wand-magic-sparkles"></i> Baca Otomatis dari Foto Bukti
                    </button>
                @endif
            </div>
            <input type="file" id="donate-proof-input" name="proof_image" accept="image/jpeg,image/png,image/webp"
                   class="w-full rounded-xl border-[1.5px] border-slate-200 bg-white px-4 py-3 text-sm">
            <div id="ocr-result-box" class="hidden mt-3 rounded-xl border p-3.5 text-xs space-y-2"></div>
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
    priceInput.value = price > 0 ? price : '';
    recalcTotals();
}
function currentGrandTotal() {
    let total = 0;
    document.querySelectorAll('#items-container .item-row').forEach(row => {
        const qty = Math.max(0, parseInt(row.querySelector('.qty-input').value || '0', 10));
        const price = Math.max(0, parseInt(row.querySelector('.price-input').value || '0', 10));
        total += qty * price;
    });
    return total;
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
function onChannelChange() {
    const sel = document.getElementById('donate-channel-select');
    const hint = document.getElementById('channel-account-hint');
    if (!sel || !hint) return;
    const opt = sel.selectedOptions[0];
    const acc = opt?.dataset?.account || '';
    const holder = opt?.dataset?.holder || '';
    if (acc) {
        hint.textContent = 'Rekening / Nomor Tujuan: ' + acc + (holder ? (' a.n. ' + holder) : '');
        hint.classList.remove('hidden');
    } else {
        hint.textContent = '';
        hint.classList.add('hidden');
    }
}
let lastOcrData = null;
let ocrCountdownTimer = null;
async function runDraftProofOcr() {
    const fileInput = document.getElementById('donate-proof-input');
    const box = document.getElementById('ocr-result-box');
    const btn = document.getElementById('btn-ocr-proof');
    if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
        alert('Pilih foto bukti transfer terlebih dahulu.');
        return;
    }
    const fd = new FormData();
    fd.append('proof_image', fileInput.files[0]);
    const expected = currentGrandTotal();
    if (expected > 0) fd.append('expected_amount', String(expected));

    const totalSec = 15;
    let elapsed = 0;
    if (btn) btn.disabled = true;

    box.className = 'mt-3 rounded-2xl border-2 border-[#ffcc80] bg-[#fff8ed] p-4 text-xs text-[#c75b00] space-y-2.5 shadow-xs';
    box.textContent = '';
    const headRow = document.createElement('div');
    headRow.className = 'flex items-center justify-between gap-2 font-extrabold';
    const headLeft = document.createElement('span');
    headLeft.className = 'inline-flex items-center gap-2 text-[#144d17]';
    const spinIcon = document.createElement('i');
    spinIcon.className = 'fas fa-circle-notch fa-spin text-[#ff8a00] text-sm';
    const headText = document.createElement('span');
    headText.textContent = 'Membaca rincian otomatis dari foto bukti...';
    headLeft.appendChild(spinIcon);
    headLeft.appendChild(headText);

    const timerBadge = document.createElement('span');
    timerBadge.className = 'px-2.5 py-0.5 rounded-full bg-white border border-[#ffcc80] text-[#c75b00] text-[11px] font-extrabold shrink-0';
    headRow.appendChild(headLeft);
    headRow.appendChild(timerBadge);

    const barTrack = document.createElement('div');
    barTrack.className = 'h-2 w-full bg-white rounded-full overflow-hidden border border-[#ffe0b2]';
    const barFill = document.createElement('div');
    barFill.className = 'h-full bg-gradient-to-r from-[#144d17] via-[#4caf50] to-[#ff8a00] rounded-full transition-all duration-700';
    barFill.style.width = '10%';
    barTrack.appendChild(barFill);

    const subNote = document.createElement('div');
    subNote.className = 'text-[11px] text-slate-600';
    subNote.textContent = 'Mohon tunggu beberapa detik hingga pembacaan nominal, tanggal, dan metode pembayaran selesai.';

    box.appendChild(headRow);
    box.appendChild(barTrack);
    box.appendChild(subNote);
    box.classList.remove('hidden');

    const tickOcr = function () {
        const rem = totalSec - elapsed;
        timerBadge.textContent = rem > 0 ? ('Hitung mundur ' + rem + ' dtk') : ('Merapikan (' + elapsed + ' dtk)');
        barFill.style.width = (rem > 0 ? Math.min(92, Math.max(12, Math.round(((elapsed + 1) / totalSec) * 90))) : 95) + '%';
        if (btn) {
            btn.textContent = rem > 0 ? ('Membaca Foto (' + rem + ' dtk)...') : 'Menyelesaikan...';
        }
        elapsed++;
    };
    if (ocrCountdownTimer) clearInterval(ocrCountdownTimer);
    tickOcr();
    ocrCountdownTimer = setInterval(tickOcr, 1000);

    try {
        const res = await fetch('{{ route("portal.donations.ocr") }}', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: fd
        });
        const json = await res.json();
        if (!res.ok || !json.ok) {
            throw new Error(json.message || 'Gagal membaca bukti transfer.');
        }
        lastOcrData = json.data || {};
        box.className = 'mt-3 rounded-xl border border-[#a5d67a] bg-[#f1f8e9] p-3.5 text-xs text-[#144d17] space-y-2';
        box.textContent = '';

        const summary = document.createElement('div');
        summary.className = 'font-bold';
        const amt = lastOcrData.detected_amount ? ('Rp ' + Number(lastOcrData.detected_amount).toLocaleString('id-ID')) : 'Tidak terbaca';
        summary.textContent = 'Terbaca: ' + amt
            + (lastOcrData.payment_channel ? (' • ' + lastOcrData.payment_channel) : '')
            + (lastOcrData.transfer_date ? (' • ' + lastOcrData.transfer_date) : '')
            + (lastOcrData.sender_name ? (' • Pengirim: ' + lastOcrData.sender_name) : '');
        box.appendChild(summary);

        const applyBtn = document.createElement('button');
        applyBtn.type = 'button';
        applyBtn.className = 'px-3 py-1.5 rounded-lg bg-[#1a5d1a] hover:bg-[#134616] text-white font-bold text-xs cursor-pointer';
        applyBtn.textContent = 'Gunakan Hasil Baca ke Formulir';
        applyBtn.onclick = applyOcrToForm;
        box.appendChild(applyBtn);
    } catch (err) {
        box.className = 'mt-3 rounded-xl border border-red-200 bg-red-50 p-3.5 text-xs text-red-700';
        box.textContent = err.message || 'Terjadi kesalahan jaringan.';
    } finally {
        if (ocrCountdownTimer) {
            clearInterval(ocrCountdownTimer);
            ocrCountdownTimer = null;
        }
        if (btn) {
            btn.disabled = false;
            btn.textContent = '';
            const ic = document.createElement('i');
            ic.className = 'fas fa-wand-magic-sparkles';
            btn.appendChild(ic);
            btn.appendChild(document.createTextNode(' Baca Otomatis dari Foto Bukti'));
        }
    }
}
function applyOcrToForm() {
    if (!lastOcrData) return;
    if (lastOcrData.transfer_date && /^\d{4}-\d{2}-\d{2}$/.test(lastOcrData.transfer_date)) {
        const dateInput = document.querySelector('input[name="donation_date"]');
        if (dateInput) dateInput.value = lastOcrData.transfer_date;
    }
    if (lastOcrData.sender_name) {
        const donorInput = document.querySelector('input[name="donor_name"]');
        if (donorInput && !donorInput.value.trim()) donorInput.value = lastOcrData.sender_name;
    }
    if (lastOcrData.payment_channel) {
        const sel = document.getElementById('donate-channel-select');
        const target = String(lastOcrData.payment_channel).toLowerCase();
        if (sel) {
            Array.from(sel.options).forEach(opt => {
                const name = (opt.dataset.name || '').toLowerCase();
                if (name && (name.includes(target) || target.includes(name))) {
                    sel.value = opt.value;
                    onChannelChange();
                }
            });
        }
    }
    if (lastOcrData.detected_amount && Number(lastOcrData.detected_amount) >= 100) {
        const rows = document.querySelectorAll('#items-container .item-row');
        if (rows.length === 1) {
            const priceInput = rows[0].querySelector('.price-input');
            const qtyInput = rows[0].querySelector('.qty-input');
            const pkgSelect = rows[0].querySelector('.pkg-select');
            const fixedPrice = parseInt(pkgSelect?.selectedOptions[0]?.dataset?.price || '0', 10);
            if (priceInput && (fixedPrice === 0 || !priceInput.value)) {
                if (qtyInput) qtyInput.value = 1;
                priceInput.value = Number(lastOcrData.detected_amount);
                recalcTotals();
            }
        }
    }
}
document.addEventListener('DOMContentLoaded', function () {
    recalcTotals();
    onChannelChange();
});
</script>
@endpush
@endsection
