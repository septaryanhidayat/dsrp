@extends('layouts.public')

@section('title', $campaign->title . ' - DSRP')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 py-10 grid grid-cols-1 lg:grid-cols-5 gap-8">
    <div class="lg:col-span-3 space-y-4">
        <span class="inline-block px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-semibold">
            {{ $campaign->donationPackage?->name ?? 'Program Kebaikan' }}
        </span>
        <h1 class="text-3xl font-extrabold text-slate-900">{{ $campaign->title }}</h1>
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="w-full h-3 bg-slate-100 rounded-full overflow-hidden mb-2">
                <div class="h-full bg-emerald-600 rounded-full" style="width: {{ $campaign->progressPercentage() }}%"></div>
            </div>
            <div class="flex justify-between text-sm">
                <span class="font-bold text-emerald-700">Terkumpul Rp {{ number_format($campaign->collected_amount, 0, ',', '.') }}</span>
                <span class="text-slate-500">Target Rp {{ number_format($campaign->target_amount, 0, ',', '.') }}</span>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-6 text-sm text-slate-700 leading-relaxed whitespace-pre-line">
            {{ $campaign->content }}
        </div>
    </div>

    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm p-6 h-fit">
        <h2 class="font-bold text-slate-900 text-lg mb-4">Form Donasi Online</h2>

        @if($errors->any())
            <div class="mb-4 rounded-xl bg-red-50 border border-red-200 p-3 text-xs text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('public.donations.store', $campaign) }}" enctype="multipart/form-data" class="space-y-3 text-sm">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Nominal Donasi (Rp)</label>
                <input type="number" name="amount" min="10000" value="{{ old('amount', request('amount', 100000)) }}" required
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 font-bold text-emerald-700">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Donatur</label>
                <input type="text" name="donor_name" value="{{ old('donor_name') }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Nomor HP / WhatsApp</label>
                <input type="text" name="donor_phone" value="{{ old('donor_phone') }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Email (Opsional)</label>
                <input type="email" name="donor_email" value="{{ old('donor_email') }}" class="w-full rounded-xl border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Metode Pembayaran</label>
                <select name="payment_method" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    @if($tripayEnabled && count($tripayChannels) > 0)
                        <optgroup label="Pembayaran Otomatis (Tripay)">
                            @foreach($tripayChannels as $tc)
                                <option value="tripay:{{ $tc['code'] }}">{{ $tc['name'] }}</option>
                            @endforeach
                        </optgroup>
                    @endif
                    <optgroup label="Transfer Manual / E-Wallet">
                        @foreach($manualChannels as $mc)
                            <option value="{{ $mc->name }}">{{ $mc->name }} {{ $mc->account_number ? '(' . $mc->account_number . ')' : '' }}</option>
                        @endforeach
                    </optgroup>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Bukti Transfer (Jika Transfer Manual)</label>
                <input type="file" name="proof_image" accept="image/*" class="w-full text-xs">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Doa / Catatan</label>
                <textarea name="notes" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2"></textarea>
            </div>
            <button type="submit" class="w-full bg-amber-500 hover:bg-amber-600 text-white font-bold py-3 rounded-xl shadow-sm cursor-pointer">
                Lanjutkan Donasi
            </button>
        </form>
    </div>
</div>
@endsection
