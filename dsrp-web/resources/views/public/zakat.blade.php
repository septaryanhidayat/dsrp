@extends('layouts.public')

@section('title', 'Kalkulator Zakat DSRP')

@section('content')
<div class="max-w-lg mx-auto px-4 py-8 sm:py-12">
    <div class="bg-white rounded-3xl shadow-xl border border-[#dcedc8] overflow-hidden">
        <div class="h-2 bg-gradient-to-r from-[#8bc34a] via-[#4caf50] to-[#ff9800]"></div>
        <div class="p-6 text-center border-b border-slate-100">
            <img src="{{ asset('images/dsrp-logo.png') }}" alt="Dompet Sosial Robbani Peduli" class="h-12 mx-auto mb-2 object-contain">
            <div class="flex items-center justify-center gap-2">
                <img src="{{ asset('images/icons/zakat.png') }}" alt="Zakat" class="w-7 h-7 object-contain">
                <h1 class="text-2xl font-extrabold text-[#1a5d1a]">Kalkulator Zakat DSRP</h1>
            </div>
            <p class="mt-2 inline-block px-3 py-1 rounded-full bg-[#f1f8e9] text-[#33691e] text-[11px] font-bold">
                Acuan: {{ $skReference }}
            </p>
        </div>

        <div class="flex border-b border-slate-100 bg-slate-50 text-xs font-bold">
            <button type="button" onclick="switchZakatTab('penghasilan')" id="ztab-penghasilan" class="ztab flex-1 py-3.5 text-[#33691e] border-b-2 border-[#ff9800] cursor-pointer">Penghasilan</button>
            <button type="button" onclick="switchZakatTab('perdagangan')" id="ztab-perdagangan" class="ztab flex-1 py-3.5 text-slate-500 cursor-pointer">Dagang</button>
            <button type="button" onclick="switchZakatTab('perusahaan')" id="ztab-perusahaan" class="ztab flex-1 py-3.5 text-slate-500 cursor-pointer">Badan</button>
            <button type="button" onclick="switchZakatTab('emas')" id="ztab-emas" class="ztab flex-1 py-3.5 text-slate-500 cursor-pointer">Emas</button>
        </div>

        <div class="p-6 space-y-4 text-sm">
            <div id="zpane-penghasilan" class="zpane space-y-3">
                <p class="text-xs bg-sky-50 text-sky-800 p-3 rounded-xl border border-sky-100">
                    Nisab Bulanan: <strong>Rp {{ number_format($monthlyNisab, 0, ',', '.') }}</strong>. Zakat 2,5% dari pendapatan bruto dikurangi hutang jatuh tempo.
                </p>
                <input type="number" id="zp_income" placeholder="Total Pendapatan Bulanan (Rp)" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
                <input type="number" id="zp_debt" placeholder="Hutang Jatuh Tempo (Rp, opsional)" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
                <button type="button" onclick="hitungZakat('penghasilan')" class="w-full dsrp-grad text-white font-bold py-3 rounded-xl cursor-pointer shadow-sm">Hitung Zakat Penghasilan</button>
            </div>

            <div id="zpane-perdagangan" class="zpane hidden space-y-3">
                <p class="text-xs bg-sky-50 text-sky-800 p-3 rounded-xl border border-sky-100">
                    Nisab Tahunan (85g emas): <strong>Rp {{ number_format($yearlyNisab, 0, ',', '.') }}</strong>.
                </p>
                <input type="number" id="zd_modal" placeholder="Modal Putar / Stok (Rp)" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                <input type="number" id="zd_cash" placeholder="Kas &amp; Bank (Rp)" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                <input type="number" id="zd_piutang" placeholder="Piutang Lancar (Rp)" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                <input type="number" id="zd_hutang" placeholder="Hutang Jatuh Tempo (Rp)" class="w-full rounded-xl border border-slate-300 px-3.5 py-2">
                <button type="button" onclick="hitungZakat('perdagangan')" class="w-full dsrp-grad-orange text-white font-bold py-3 rounded-xl cursor-pointer shadow-sm">Hitung Zakat Perdagangan</button>
            </div>

            <div id="zpane-perusahaan" class="zpane hidden space-y-3">
                <p class="text-xs bg-sky-50 text-sky-800 p-3 rounded-xl border border-sky-100">
                    Objek zakat = Aset Lancar - Kewajiban Jangka Pendek (Nisab: Rp {{ number_format($yearlyNisab, 0, ',', '.') }}).
                </p>
                <input type="number" id="zpt_aset" placeholder="Total Aset Lancar (Rp)" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
                <input type="number" id="zpt_kewajiban" placeholder="Kewajiban Jangka Pendek (Rp)" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
                <button type="button" onclick="hitungZakat('perusahaan')" class="w-full dsrp-grad text-white font-bold py-3 rounded-xl cursor-pointer shadow-sm">Hitung Zakat Perusahaan</button>
            </div>

            <div id="zpane-emas" class="zpane hidden space-y-3">
                <p class="text-xs bg-sky-50 text-sky-800 p-3 rounded-xl border border-sky-100">
                    Wajib zakat jika emas simpanan &ge; 85 gram selama 1 tahun.
                </p>
                <input type="number" id="ze_berat" placeholder="Berat Emas Murni (Gram)" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
                <input type="number" id="ze_harga" value="{{ $goldPrice }}" placeholder="Harga Emas / Gram (Rp)" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
                <button type="button" onclick="hitungZakat('emas')" class="w-full dsrp-grad-orange text-white font-bold py-3 rounded-xl cursor-pointer shadow-sm">Hitung Zakat Emas</button>
            </div>

            <div id="zakat-result" class="hidden pt-4 border-t border-dashed border-slate-200 text-center space-y-3">
                <p class="text-xs uppercase tracking-wider text-slate-500 font-semibold">Kewajiban Zakat Anda</p>
                <div id="zakat-amount" class="text-3xl font-extrabold text-[#1a5d1a]">Rp 0</div>
                <div id="zakat-note" class="hidden text-xs text-red-600 bg-red-50 rounded-full py-1 px-3 inline-block"></div>
                <div id="zakat-actions" class="hidden space-y-2">
                    @if($zakatCampaign)
                        <a id="btn-pay-web" href="{{ route('public.campaigns.show', $zakatCampaign) }}"
                           class="block w-full dsrp-grad-orange text-white font-bold py-2.5 rounded-xl text-xs shadow-sm">
                            Bayar Zakat Online Sekarang
                        </a>
                    @endif
                    <a id="btn-pay-wa" href="#" target="_blank"
                       class="block w-full dsrp-grad text-white font-bold py-2.5 rounded-xl text-xs shadow-sm">
                        Konfirmasi via WhatsApp Admin
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
const NISHAB_BULANAN = {{ $monthlyNisab }};
const NISHAB_TAHUNAN = {{ $yearlyNisab }};
const WA_NUMBER = "{{ $whatsapp }}";
const CAMPAIGN_URL = "{{ $zakatCampaign ? route('public.campaigns.show', $zakatCampaign) : route('public.campaigns.index') }}";

function val(id) { return parseFloat(document.getElementById(id)?.value || '0') || 0; }
function fmtRp(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }

function switchZakatTab(tab) {
    document.querySelectorAll('.zpane').forEach(el => el.classList.add('hidden'));
    document.querySelectorAll('.ztab').forEach(el => {
        el.classList.remove('text-[#33691e]', 'border-b-2', 'border-[#ff9800]');
        el.classList.add('text-slate-500');
    });
    document.getElementById('zpane-' + tab).classList.remove('hidden');
    const active = document.getElementById('ztab-' + tab);
    active.classList.remove('text-slate-500');
    active.classList.add('text-[#33691e]', 'border-b-2', 'border-[#ff9800]');
    document.getElementById('zakat-result').classList.add('hidden');
}

function hitungZakat(type) {
    let wajib = false, nilai = 0, note = '', label = 'Zakat';
    if (type === 'penghasilan') {
        label = 'Zakat Penghasilan';
        const net = val('zp_income') - val('zp_debt');
        if (net >= NISHAB_BULANAN) { wajib = true; nilai = net * 0.025; }
        else note = 'Belum mencapai nisab bulanan (' + fmtRp(NISHAB_BULANAN) + ')';
    } else if (type === 'perdagangan') {
        label = 'Zakat Perdagangan';
        const net = val('zd_modal') + val('zd_cash') + val('zd_piutang') - val('zd_hutang');
        if (net >= NISHAB_TAHUNAN) { wajib = true; nilai = net * 0.025; }
        else note = 'Belum mencapai nisab tahunan (' + fmtRp(NISHAB_TAHUNAN) + ')';
    } else if (type === 'perusahaan') {
        label = 'Zakat Perusahaan';
        const net = val('zpt_aset') - val('zpt_kewajiban');
        if (net >= NISHAB_TAHUNAN) { wajib = true; nilai = net * 0.025; }
        else note = 'Belum mencapai nisab tahunan (' + fmtRp(NISHAB_TAHUNAN) + ')';
    } else if (type === 'emas') {
        label = 'Zakat Emas';
        const berat = val('ze_berat');
        if (berat >= 85) { wajib = true; nilai = berat * val('ze_harga') * 0.025; }
        else note = 'Minimal kepemilikan emas 85 gram.';
    }

    document.getElementById('zakat-result').classList.remove('hidden');
    const noteEl = document.getElementById('zakat-note');
    const actionsEl = document.getElementById('zakat-actions');

    if (wajib) {
        const rounded = Math.round(nilai);
        document.getElementById('zakat-amount').innerText = fmtRp(rounded);
        noteEl.classList.add('hidden');
        actionsEl.classList.remove('hidden');
        const payWeb = document.getElementById('btn-pay-web');
        if (payWeb) payWeb.href = CAMPAIGN_URL + '?amount=' + rounded;
        document.getElementById('btn-pay-wa').href = `https://wa.me/${WA_NUMBER}?text=${encodeURIComponent('Assalamualaikum Admin DSRP, saya ingin menunaikan ' + label + ' sebesar ' + fmtRp(rounded))}`;
    } else {
        document.getElementById('zakat-amount').innerText = 'Rp 0';
        noteEl.innerText = note;
        noteEl.classList.remove('hidden');
        actionsEl.classList.add('hidden');
    }
}
</script>
@endpush
@endsection
