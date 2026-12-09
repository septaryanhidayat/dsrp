@extends('layouts.admin')

@section('title', 'Pengaturan Sistem & Gemini AI - Admin DSRP')
@section('admin_title', 'Pengaturan Sistem, Zakat, Gemini AI & Tripay')
@section('admin_subtitle', 'Seluruh API Key (Gemini & Tripay) disimpan terenkripsi menggunakan AES-256 Laravel Crypt.')

@section('content')
<form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-6 max-w-4xl">
    @csrf

    {{-- 1. Pengaturan Gemini AI --}}
    <div class="bg-white rounded-2xl border-2 border-[#ffcc80] shadow-xs p-6">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <div>
                <h2 class="font-extrabold text-[#1a5d1a] text-lg">Integrasi Analisa AI — Google Gemini API</h2>
                <p class="text-xs text-slate-500">API Key hanya disimpan di server Laravel (terenkripsi) dan tidak pernah dikirim ke aplikasi mobile.</p>
            </div>
            <label class="inline-flex items-center gap-2 bg-[#fff8ed] px-3 py-1.5 rounded-xl border border-[#ffcc80] text-xs font-bold text-[#c75b00] cursor-pointer">
                <input type="checkbox" name="gemini_enabled" value="1" @checked($settings['gemini_enabled'] === '1') class="rounded border-[#ff9800]">
                Aktifkan Fitur Gemini AI
            </label>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">
                    Gemini API Key
                    @if($hasGeminiKey)
                        <span class="ml-1 text-[#2e7d32] normal-case font-semibold">(Sudah tersimpan terenkripsi)</span>
                    @endif
                </label>
                <div class="flex flex-col sm:flex-row gap-2">
                    <input type="password" id="gemini_api_key" name="gemini_api_key"
                        placeholder="{{ $hasGeminiKey ? 'Kosongkan jika tidak ingin mengganti API Key tersimpan' : 'Masukkan API Key Google AI Studio (AIza...)' }}"
                        class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <button type="button" onclick="testGeminiConnection()"
                        class="bg-[#ff8a00] hover:bg-[#e67800] text-white text-xs font-bold px-4 py-2 rounded-xl cursor-pointer shrink-0">
                        Test Koneksi &amp; Cek Model
                    </button>
                </div>
                @if($hasGeminiKey)
                    <label class="inline-flex items-center gap-1.5 text-xs text-red-600 mt-1.5">
                        <input type="checkbox" name="clear_gemini_key" value="1" class="rounded border-red-300">
                        Hapus API Key tersimpan
                    </label>
                @endif
                <div id="gemini-test-status" class="hidden mt-2 text-xs rounded-xl p-3"></div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Model Gemini Aktif (Otomatis Fallback jika High Demand)</label>
                <input type="text" id="gemini_model" name="gemini_model" value="{{ old('gemini_model', $settings['gemini_model']) }}" required
                    list="gemini-models-datalist" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                <datalist id="gemini-models-datalist">
                    <option value="gemini-3.6-flash">
                    <option value="gemini-3.5-flash">
                    <option value="gemini-3.5-flash-lite">
                    <option value="gemini-flash-lite-latest">
                    <option value="gemini-3-flash-preview">
                    <option value="gemini-3.8-flash">
                    <option value="gemini-4-hydrogen">
                </datalist>
                <p class="text-[11px] text-slate-500 mt-1">Rekomendasi stabil: <strong>gemini-3.6-flash</strong> / <strong>gemini-3.5-flash</strong>. Jika model utama sibuk (503/429), sistem otomatis beralih ke model fallback.</p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Batas Panggilan AI per Hari</label>
                <input type="number" name="gemini_daily_limit" value="{{ old('gemini_daily_limit', $settings['gemini_daily_limit']) }}" min="1" max="5000" required
                    class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
        </div>
    </div>

    {{-- 2. Lembaga & Target --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
        <h2 class="font-bold text-slate-900 text-base mb-4">Profil Lembaga &amp; Target Penghimpunan</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Nama Lembaga</label>
                <input type="text" name="institution_name" value="{{ old('institution_name', $settings['institution_name']) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">WhatsApp Admin</label>
                <input type="text" name="institution_whatsapp" value="{{ old('institution_whatsapp', $settings['institution_whatsapp']) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Headline Halaman Tentang Kami</label>
                <input type="text" name="about_headline" value="{{ old('about_headline', $settings['about_headline']) }}" class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Deskripsi Profil Tentang Kami</label>
                <textarea name="about_description" rows="3" class="w-full rounded-xl border border-slate-300 px-3 py-2">{{ old('about_description', $settings['about_description']) }}</textarea>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Alamat Kantor</label>
                <input type="text" name="institution_address" value="{{ old('institution_address', $settings['institution_address']) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Info Rekening pada Invoice</label>
                <input type="text" name="institution_bank_info" value="{{ old('institution_bank_info', $settings['institution_bank_info']) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Target Default Relawan (Rp)</label>
                <input type="number" name="default_personal_target" value="{{ old('default_personal_target', $settings['default_personal_target']) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Target Global DSRP (Rp)</label>
                <input type="number" name="global_target" value="{{ old('global_target', $settings['global_target']) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
        </div>
    </div>

    {{-- 3. Kalkulator Zakat --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
        <h2 class="font-bold text-slate-900 text-base mb-4">Parameter Kalkulator Zakat</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Referensi SK BAZNAS</label>
                <input type="text" name="zakat_sk_reference" value="{{ old('zakat_sk_reference', $settings['zakat_sk_reference']) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Harga Emas per Gram (Rp)</label>
                <input type="number" name="zakat_gold_price_per_gram" value="{{ old('zakat_gold_price_per_gram', $settings['zakat_gold_price_per_gram']) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Nisab Bulanan (Rp)</label>
                <input type="number" name="zakat_monthly_nisab" value="{{ old('zakat_monthly_nisab', $settings['zakat_monthly_nisab']) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Nisab Tahunan 85g (Rp)</label>
                <input type="number" name="zakat_yearly_nisab" value="{{ old('zakat_yearly_nisab', $settings['zakat_yearly_nisab']) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
        </div>
    </div>

    {{-- 4. Payment Gateway Tripay --}}
    @php
        $tripayCredsSaved = ($settings['tripay_merchant_code'] !== '' && $hasTripayApiKey && $hasTripayPrivateKey);
    @endphp
    <div class="bg-white rounded-2xl border-2 {{ $settings['tripay_enabled'] === '1' ? 'border-[#a5d67a]' : 'border-[#ffcc80]' }} shadow-xs p-6">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <div>
                <h2 class="font-extrabold text-[#1a5d1a] text-lg">Integrasi Payment Gateway Tripay (Donasi Publik)</h2>
                <p class="text-xs text-slate-500">URL Callback Tripay: <code class="px-1.5 py-0.5 bg-slate-100 rounded text-[#144d17]">{{ url('/api/tripay/callback') }}</code></p>
            </div>
            <label class="inline-flex items-center gap-2 {{ $settings['tripay_enabled'] === '1' ? 'bg-[#f1f8e9] border-[#a5d67a] text-[#144d17]' : 'bg-[#fff8ed] border-[#ffcc80] text-[#c75b00]' }} px-3.5 py-1.5 rounded-xl border text-xs font-extrabold cursor-pointer">
                <input id="tripay_enabled_cb" type="checkbox" name="tripay_enabled" value="1" @checked($settings['tripay_enabled'] === '1') class="rounded border-[#4caf50]">
                Aktifkan Tripay
            </label>
        </div>

        @if($tripayCredsSaved && $settings['tripay_enabled'] !== '1')
            <div class="mb-4 rounded-xl bg-[#fff8ed] border border-[#ffcc80] p-3 text-xs text-[#c75b00] font-semibold">
                <i class="fas fa-exclamation-triangle mr-1"></i>
                Kredensial Tripay sudah tersimpan, tetapi centang <strong>Aktifkan Tripay</strong> masih mati! Centang kotak di kanan atas kartu ini lalu klik <strong>Simpan Semua Pengaturan</strong> agar form donasi publik diarahkan ke Tripay.
            </div>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Mode</label>
                <select id="tripay_mode" name="tripay_mode" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    <option value="sandbox" @selected($settings['tripay_mode'] === 'sandbox')>Sandbox (Testing)</option>
                    <option value="production" @selected($settings['tripay_mode'] === 'production')>Production (Live)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Merchant Code</label>
                <input id="tripay_merchant_code" type="text" name="tripay_merchant_code" value="{{ old('tripay_merchant_code', $settings['tripay_merchant_code']) }}" oninput="autoEnableTripay()" placeholder="T0001" class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">
                    Tripay API Key @if($hasTripayApiKey) <span class="text-emerald-700 normal-case">(Tersimpan)</span> @endif
                </label>
                <input id="tripay_api_key" type="password" name="tripay_api_key" oninput="autoEnableTripay()" placeholder="Kosongkan jika tidak diubah" class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">
                    Tripay Private Key @if($hasTripayPrivateKey) <span class="text-emerald-700 normal-case">(Tersimpan)</span> @endif
                </label>
                <input id="tripay_private_key" type="password" name="tripay_private_key" oninput="autoEnableTripay()" placeholder="Kosongkan jika tidak diubah" class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div class="sm:col-span-2">
                <button type="button" onclick="testTripayConnection()"
                    class="bg-[#ff8a00] hover:bg-[#e67800] text-white text-xs font-bold px-4 py-2.5 rounded-xl cursor-pointer inline-flex items-center gap-2">
                    <i class="fas fa-plug"></i> Test Koneksi &amp; Cek Channel Tripay
                </button>
                <div id="tripay-test-status" class="hidden mt-2 text-xs rounded-xl p-3"></div>
            </div>
        </div>
    </div>

    <button type="submit" class="bg-gradient-to-r from-[#1a5d1a] to-[#4caf50] hover:opacity-95 text-white font-bold px-6 py-3 rounded-xl shadow-xs cursor-pointer">
        Simpan Semua Pengaturan
    </button>
</form>

<script>
function autoEnableTripay() {
    const mc = document.getElementById('tripay_merchant_code')?.value.trim();
    const ak = document.getElementById('tripay_api_key')?.value.trim();
    const pk = document.getElementById('tripay_private_key')?.value.trim();
    const cb = document.getElementById('tripay_enabled_cb');
    if (cb && mc && ak && pk) {
        cb.checked = true;
    }
}

async function testTripayConnection() {
    const statusBox = document.getElementById('tripay-test-status');
    const mode = document.getElementById('tripay_mode')?.value || 'sandbox';
    const merchantCode = document.getElementById('tripay_merchant_code')?.value || '';
    const apiKey = document.getElementById('tripay_api_key')?.value || '';

    statusBox.className = 'mt-2 text-xs rounded-xl p-3 bg-slate-100 text-slate-700';
    statusBox.innerText = 'Menghubungi server Tripay (' + mode.toUpperCase() + ')...';
    statusBox.classList.remove('hidden');

    try {
        const res = await fetch('{{ route("admin.settings.test-tripay") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({ mode, merchant_code: merchantCode, api_key: apiKey })
        });
        const data = await res.json();
        statusBox.className = 'mt-2 text-xs rounded-xl p-3 ' + (data.ok ? 'bg-[#f1f8e9] text-[#1a5d1a] border border-[#a5d67a]' : 'bg-red-50 text-red-700 border border-red-200');
        let msg = data.message || 'Gagal menguji koneksi Tripay.';
        if (data.ok && Array.isArray(data.channels) && data.channels.length > 0) {
            msg += ' Channel: ' + data.channels.slice(0, 8).map(c => c.code).join(', ');
        }
        statusBox.innerText = msg;
    } catch (err) {
        statusBox.className = 'mt-2 text-xs rounded-xl p-3 bg-red-50 text-red-700 border border-red-200';
        statusBox.innerText = 'Kesalahan jaringan saat menguji Tripay: ' + err.message;
    }
}
async function testGeminiConnection() {
    const statusBox = document.getElementById('gemini-test-status');
    const apiKey = document.getElementById('gemini_api_key').value;
    const datalist = document.getElementById('gemini-models-datalist');

    statusBox.className = 'mt-2 text-xs rounded-xl p-3 bg-slate-100 text-slate-700';
    statusBox.innerText = 'Menghubungi Google Gemini API...';
    statusBox.classList.remove('hidden');

    try {
        const res = await fetch('{{ route("admin.settings.test-gemini") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({ api_key: apiKey })
        });
        const data = await res.json();
        statusBox.className = 'mt-2 text-xs rounded-xl p-3 ' + (data.ok ? 'bg-[#f1f8e9] text-[#1a5d1a] border border-[#a5d67a]' : 'bg-red-50 text-red-700 border border-red-200');
        statusBox.innerText = data.message || 'Gagal menguji koneksi.';

        if (data.ok && Array.isArray(data.models) && data.models.length > 0) {
            datalist.innerHTML = '';
            data.models.forEach(m => {
                const opt = document.createElement('option');
                opt.value = m.id;
                opt.textContent = m.display_name;
                datalist.appendChild(opt);
            });
        }
    } catch (err) {
        statusBox.className = 'mt-2 text-xs rounded-xl p-3 bg-red-50 text-red-700 border border-red-200';
        statusBox.innerText = 'Kesalahan jaringan saat menguji koneksi: ' + err.message;
    }
}
</script>
@endsection
