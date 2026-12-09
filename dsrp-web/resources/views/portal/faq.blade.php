@extends('layouts.portal')

@section('title', 'FAQ Pertanyaan Sering Diajukan - DSRP')

@section('content')
@php
    $faqs = $faqs ?? app(\App\Services\DonationService::class)->getFaqs();
@endphp

<div class="bg-white rounded-[22px] p-5 sm:p-8 shadow-xs border border-[#dce8d8]">
    <h3 class="text-xl sm:text-2xl font-extrabold text-[#1a5d1a] mb-6">Pertanyaan Sering Diajukan</h3>

    <div class="space-y-4">
        @foreach($faqs as $idx => $faq)
            <details class="dsrp-acc rounded-xl border border-slate-200 bg-white overflow-hidden shadow-xs" @if($idx === 0) open @endif>
                <summary class="px-5 py-4 font-bold text-slate-800 cursor-pointer flex items-center justify-between gap-3 bg-[#f9f9f9] hover:bg-[#f1f8e9] transition text-sm sm:text-base">
                    <span>{{ $faq['q'] }}</span>
                    <i class="fas fa-chevron-down text-xs opacity-70 shrink-0"></i>
                </summary>
                <div class="px-5 py-4 bg-white border-t border-slate-100 text-sm text-slate-600 leading-relaxed">
                    {{ $faq['a'] }}
                </div>
            </details>
        @endforeach
    </div>
</div>
@endsection
