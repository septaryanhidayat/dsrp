@extends('layouts.admin')

@section('title', 'Analisa AI Gemini - Admin DSRP')
@section('admin_title', 'Analisa Cerdas Gemini AI')
@section('admin_subtitle', 'Ringkasan eksekutif performa kelompok relawan, tren penghimpunan, dan riwayat log analisa AI.')

@section('content')
<div class="bg-white rounded-2xl border border-[#dce8d8] shadow-xs p-5 mb-6">
    @if(! $geminiEnabled)
        <div class="rounded-xl bg-[#fff8ed] border border-[#ffe0b2] p-4 text-sm text-[#c75b00]">
            Integrasi Gemini AI belum aktif atau API Key belum diisi. Silakan aktifkan terlebih dahulu di
            <a href="{{ route('admin.settings.index') }}" class="font-bold underline">Pengaturan Sistem &amp; AI</a>.
        </div>
    @else
        <form method="POST" action="{{ route('admin.ai.generate') }}"
              data-ai-loader="1"
              data-ai-title="Menjalankan Analisa Strategis DSRP..."
              data-ai-desc="Mohon tunggu sebentar, sedang mengolah tren penghimpunan, kanal pembayaran, dan performa kelompok relawan."
              data-ai-seconds="20"
              class="flex flex-wrap items-end gap-4 text-sm">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Cakupan Analisa</label>
                <select name="halaqah_id" class="rounded-xl border border-slate-300 px-3 py-2">
                    <option value="">Seluruh Lembaga DSRP</option>
                    @foreach($halaqahs as $h)
                        <option value="{{ $h->id }}">{{ $h->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Rentang Waktu</label>
                <select name="days" class="rounded-xl border border-slate-300 px-3 py-2">
                    <option value="7">7 Hari Terakhir</option>
                    <option value="30" selected>30 Hari Terakhir</option>
                    <option value="90">90 Hari Terakhir</option>
                </select>
            </div>
            <label class="flex items-center gap-2 text-xs text-slate-600 pb-2">
                <input type="checkbox" name="refresh" value="1" class="rounded border-slate-300">
                Paksa analisa ulang (abaikan cache)
            </label>
            <button type="submit" class="bg-[#ff8a00] hover:bg-[#e67800] text-white font-bold px-5 py-2.5 rounded-xl cursor-pointer">
                Jalankan Analisa ({{ $activeModel }})
            </button>
        </form>
    @endif
</div>

<div class="space-y-4">
    @forelse($logs as $log)
        @php
            $aiTypeLabel = match ($log->analysis_type) {
                'halaqah_summary' => 'Evaluasi Kelompok & Lembaga',
                'volunteer_coaching' => 'Saran Strategi Relawan',
                'transfer_ocr' => 'Pembacaan Bukti Transfer',
                default => ucwords(str_replace('_', ' ', (string) $log->analysis_type)),
            };
        @endphp
        <div class="bg-white rounded-2xl border border-[#dce8d8] shadow-xs p-5">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3 mb-3 text-xs">
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full font-bold bg-[#f1f8e9] text-[#1a5d1a]">{{ $aiTypeLabel }}</span>
                    <span class="font-bold text-[#4caf50]">{{ $log->model_name }}</span>
                    @if($log->halaqah)
                        <span class="text-slate-500">&bull; {{ $log->halaqah->name }}</span>
                    @endif
                </div>
                <div class="text-slate-400">
                    {{ $log->created_at->format('d M Y H:i') }}
                    @if($log->tokens_used) &bull; {{ $log->tokens_used }} tokens @endif
                </div>
            </div>
            @if($log->status === 'failed')
                <p class="text-sm text-red-600">{{ $log->error_message }}</p>
            @else
                <div class="dsrp-prose text-sm">{!! \App\Support\RichText::renderAiMarkdown($log->response_text) !!}</div>
            @endif
        </div>
    @empty
        <div class="bg-white rounded-2xl p-8 text-center text-slate-500 border border-slate-200">
            Belum ada riwayat analisa Gemini AI.
        </div>
    @endforelse
</div>
<div class="mt-4">{{ $logs->links() }}</div>
@endsection
