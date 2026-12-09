@extends('layouts.public')

@section('title', $campaign->title . ' - DSRP')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 py-8 sm:py-10 grid grid-cols-1 lg:grid-cols-5 gap-8">
    <div class="lg:col-span-3 space-y-5">
        @if($campaign->cover_image_url)
            <div class="rounded-2xl overflow-hidden bg-white border border-slate-200 shadow-sm">
                <img src="{{ $campaign->cover_image_url }}" alt="{{ $campaign->title }}" class="w-full max-h-[420px] object-contain bg-[#f8fbf4]">
            </div>
        @endif

        <span class="inline-block px-3 py-1 rounded-full bg-[#f1f8e9] text-[#33691e] text-xs font-bold">
            {{ $campaign->donationPackage?->name ?? 'Program Kebaikan' }}
        </span>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ $campaign->title }}</h1>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="w-full h-3 bg-slate-100 rounded-full overflow-hidden mb-2.5">
                <div class="h-full dsrp-grad rounded-full" style="width: {{ $campaign->progressPercentage() }}%"></div>
            </div>
            <div class="flex justify-between text-sm">
                <span class="font-bold text-[#33691e]">Terkumpul Rp {{ number_format($campaign->collected_amount, 0, ',', '.') }}</span>
                <span class="text-slate-500">Target Rp {{ number_format($campaign->target_amount, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 dsrp-prose text-sm sm:text-base">
            {!! \App\Support\RichText::renderRichContent($campaign->content ?: $campaign->summary) !!}
        </div>

        @if($campaign->donationPackage && !empty($campaign->donationPackage->description))
            <div class="bg-[#f8faf7] rounded-2xl border border-[#dce8d8] p-5">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#144d17] mb-2">Keterangan Kategori: {{ $campaign->donationPackage->name }}</h3>
                <div class="dsrp-prose text-xs sm:text-sm">
                    {!! \App\Support\RichText::renderRichContent($campaign->donationPackage->description) !!}
                </div>
            </div>
        @endif
    </div>

    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm p-6 h-fit sticky top-20">
        <h2 class="font-extrabold text-slate-900 text-lg mb-4">Form Donasi Online</h2>

        @if($errors->any())
            <div class="mb-4 rounded-xl bg-red-50 border border-red-200 p-3 text-xs text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('public.donations.store', $campaign) }}" enctype="multipart/form-data" class="space-y-3.5 text-sm">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Nominal Donasi (Rp)</label>
                <input id="pub-amount-input" type="number" name="amount" min="10000" value="{{ old('amount', request('amount', $campaign->donationPackage?->default_price ?: 100000)) }}" required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-extrabold text-base text-[#144d17] focus:border-[#4caf50] focus:outline-none">
                <div class="grid grid-cols-5 gap-1.5 mt-2">
                    @foreach([25000 => '25rb', 50000 => '50rb', 100000 => '100rb', 250000 => '250rb', 500000 => '500rb'] as $presetVal => $presetLbl)
                        <button type="button" onclick="document.getElementById('pub-amount-input').value = {{ $presetVal }}"
                                class="py-1.5 rounded-lg border border-[#cde6be] bg-[#f8faf7] hover:bg-[#f1f8e9] text-[#144d17] text-[11px] font-bold cursor-pointer transition">
                            {{ $presetLbl }}
                        </button>
                    @endforeach
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Nama Donatur</label>
                <input type="text" name="donor_name" value="{{ old('donor_name') }}" required placeholder="Hamba Allah / Nama Anda" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 focus:border-[#4caf50] focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Nomor HP / WhatsApp</label>
                <input type="text" name="donor_phone" value="{{ old('donor_phone') }}" required placeholder="08..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2 focus:border-[#4caf50] focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Email (Opsional)</label>
                <input type="email" name="donor_email" value="{{ old('donor_email') }}" placeholder="email@contoh.com" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 focus:border-[#4caf50] focus:outline-none">
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="block text-xs font-bold text-slate-600">Metode Pembayaran</label>
                    @if($tripayEnabled && count($tripayChannels) > 0)
                        <span class="px-2 py-0.5 rounded-full bg-[#f1f8e9] border border-[#c5e1a5] text-[#144d17] text-[10px] font-extrabold">
                            <i class="fas fa-bolt text-[#ff8a00]"></i> Bayar Otomatis Tersedia
                        </span>
                    @endif
                </div>
                <select id="pub-payment-select" name="payment_method" required onchange="toggleProofUploadVisibility()"
                        class="w-full rounded-xl border-[1.5px] border-[#4caf50] bg-[#f8faf7] px-3.5 py-2.5 font-semibold text-slate-800 focus:outline-none">
                    @if($tripayEnabled && count($tripayChannels) > 0)
                        <optgroup label="Pembayaran Otomatis Instant (Payment Gateway Tripay)">
                            @foreach($tripayChannels as $tc)
                                <option value="tripay:{{ $tc['code'] }}" @selected(old('payment_method') === 'tripay:' . $tc['code'] || (!old('payment_method') && $loop->first))>
                                    {{ $tc['name'] }} (Otomatis Terverifikasi)
                                </option>
                            @endforeach
                        </optgroup>
                    @endif
                    <optgroup label="Transfer Bank Manual / E-Wallet">
                        @foreach($manualChannels as $mc)
                            <option value="{{ $mc->name }}" @selected(old('payment_method') === $mc->name)>
                                {{ $mc->name }} {{ $mc->account_number ? '(' . $mc->account_number . ')' : '' }}
                            </option>
                        @endforeach
                    </optgroup>
                </select>
                @if($tripayEnabled && count($tripayChannels) > 0)
                    <p id="tripay-gateway-hint" class="text-[11px] text-[#144d17] mt-1.5 font-medium">
                        <i class="fas fa-shield-check text-[#4caf50]"></i> Setelah klik <strong>Lanjutkan Donasi</strong>, Anda langsung diarahkan ke halaman checkout resmi Tripay.
                    </p>
                @endif
            </div>

            <div id="manual-proof-wrap" class="{{ ($tripayEnabled && count($tripayChannels) > 0) ? 'hidden' : '' }}">
                <label class="block text-xs font-bold text-slate-600 mb-1">Bukti Transfer (Transfer Manual)</label>
                <input type="file" name="proof_image" accept="image/*" class="w-full text-xs bg-white border border-slate-200 rounded-xl p-2">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Doa / Catatan</label>
                <textarea name="notes" rows="2" placeholder="Semoga menjadi amal jariyah..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2 focus:border-[#4caf50] focus:outline-none">{{ old('notes') }}</textarea>
            </div>
            <button type="submit" class="w-full dsrp-grad-orange hover:opacity-95 text-white font-extrabold py-3.5 rounded-xl shadow-sm cursor-pointer uppercase tracking-wide">
                Lanjutkan Donasi
            </button>
        </form>
    </div>
</div>

@push('scripts')
<script>
function toggleProofUploadVisibility() {
    const sel = document.getElementById('pub-payment-select');
    const proofWrap = document.getElementById('manual-proof-wrap');
    const hint = document.getElementById('tripay-gateway-hint');
    if (!sel || !proofWrap) return;
    const isTripay = sel.value.startsWith('tripay:');
    proofWrap.classList.toggle('hidden', isTripay);
    if (hint) hint.classList.toggle('hidden', !isTripay);
}
document.addEventListener('DOMContentLoaded', toggleProofUploadVisibility);
</script>
@endpush
@endsection
