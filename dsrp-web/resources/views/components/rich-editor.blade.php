@props([
    'name',
    'value' => '',
    'label' => '',
    'placeholder' => 'Tulis konten di sini...',
    'minHeight' => '170px',
    'required' => false,
])
@php
    $editorId = 'rich_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $name) . '_' . substr(md5($name . uniqid('', true)), 0, 6);
@endphp

<div class="dsrp-rich-wrap rounded-xl border border-slate-300 bg-white overflow-hidden focus-within:border-[#4caf50] focus-within:ring-2 focus-within:ring-[#4caf50]/15 transition"
     data-rich-wrap="{{ $editorId }}">
    @if($label !== '')
        <div class="px-3 py-1.5 bg-[#f8faf7] border-b border-slate-200 text-[11px] font-extrabold text-[#144d17] uppercase tracking-wider">
            {{ $label }}
        </div>
    @endif

    {{-- Word-processor formatting toolbar --}}
    <div class="px-2 py-1.5 bg-[#fafafa] border-b border-slate-200 flex flex-wrap items-center gap-1 text-slate-700">
        <select title="Format Paragraf"
                onchange="dsrpRichBlock('{{ $editorId }}', this.value); this.value=''"
                class="h-7 px-2 rounded-lg border border-slate-200 bg-white text-[11px] font-bold text-slate-700 cursor-pointer">
            <option value="">Format Teks</option>
            <option value="P">Paragraf Normal</option>
            <option value="H2">Judul Besar (H2)</option>
            <option value="H3">Subjudul (H3)</option>
            <option value="BLOCKQUOTE">Kutipan</option>
        </select>

        <span class="w-px h-5 bg-slate-200 mx-0.5"></span>

        <button type="button" title="Tebal (Bold)" onmousedown="event.preventDefault(); dsrpRichCmd('{{ $editorId }}', 'bold')"
                class="w-7 h-7 rounded-lg hover:bg-[#f1f8e9] hover:text-[#144d17] flex items-center justify-center font-black text-xs cursor-pointer">
            B
        </button>
        <button type="button" title="Miring (Italic)" onmousedown="event.preventDefault(); dsrpRichCmd('{{ $editorId }}', 'italic')"
                class="w-7 h-7 rounded-lg hover:bg-[#f1f8e9] hover:text-[#144d17] flex items-center justify-center italic font-serif font-bold text-xs cursor-pointer">
            I
        </button>
        <button type="button" title="Garis Bawah (Underline)" onmousedown="event.preventDefault(); dsrpRichCmd('{{ $editorId }}', 'underline')"
                class="w-7 h-7 rounded-lg hover:bg-[#f1f8e9] hover:text-[#144d17] flex items-center justify-center underline font-bold text-xs cursor-pointer">
            U
        </button>
        <button type="button" title="Coret (Strikethrough)" onmousedown="event.preventDefault(); dsrpRichCmd('{{ $editorId }}', 'strikeThrough')"
                class="w-7 h-7 rounded-lg hover:bg-[#f1f8e9] hover:text-[#144d17] flex items-center justify-center line-through font-bold text-xs cursor-pointer">
            S
        </button>

        <span class="w-px h-5 bg-slate-200 mx-0.5"></span>

        <button type="button" title="Rata Kiri" onmousedown="event.preventDefault(); dsrpRichCmd('{{ $editorId }}', 'justifyLeft')"
                class="w-7 h-7 rounded-lg hover:bg-[#f1f8e9] hover:text-[#144d17] flex items-center justify-center text-xs cursor-pointer">
            <i class="fas fa-align-left"></i>
        </button>
        <button type="button" title="Rata Tengah" onmousedown="event.preventDefault(); dsrpRichCmd('{{ $editorId }}', 'justifyCenter')"
                class="w-7 h-7 rounded-lg hover:bg-[#f1f8e9] hover:text-[#144d17] flex items-center justify-center text-xs cursor-pointer">
            <i class="fas fa-align-center"></i>
        </button>
        <button type="button" title="Rata Kanan" onmousedown="event.preventDefault(); dsrpRichCmd('{{ $editorId }}', 'justifyRight')"
                class="w-7 h-7 rounded-lg hover:bg-[#f1f8e9] hover:text-[#144d17] flex items-center justify-center text-xs cursor-pointer">
            <i class="fas fa-align-right"></i>
        </button>
        <button type="button" title="Rata Kiri &amp; Kanan (Penuh)" onmousedown="event.preventDefault(); dsrpRichCmd('{{ $editorId }}', 'justifyFull')"
                class="w-7 h-7 rounded-lg hover:bg-[#f1f8e9] hover:text-[#144d17] flex items-center justify-center text-xs cursor-pointer">
            <i class="fas fa-align-justify"></i>
        </button>

        <span class="w-px h-5 bg-slate-200 mx-0.5"></span>

        <button type="button" title="Daftar Poin (Bullet List)" onmousedown="event.preventDefault(); dsrpRichCmd('{{ $editorId }}', 'insertUnorderedList')"
                class="w-7 h-7 rounded-lg hover:bg-[#f1f8e9] hover:text-[#144d17] flex items-center justify-center text-xs cursor-pointer">
            <i class="fas fa-list-ul"></i>
        </button>
        <button type="button" title="Daftar Bernomor (Numbered List)" onmousedown="event.preventDefault(); dsrpRichCmd('{{ $editorId }}', 'insertOrderedList')"
                class="w-7 h-7 rounded-lg hover:bg-[#f1f8e9] hover:text-[#144d17] flex items-center justify-center text-xs cursor-pointer">
            <i class="fas fa-list-ol"></i>
        </button>

        <span class="w-px h-5 bg-slate-200 mx-0.5"></span>

        <button type="button" title="Bersihkan Format" onmousedown="event.preventDefault(); dsrpRichCmd('{{ $editorId }}', 'removeFormat')"
                class="px-2 h-7 rounded-lg hover:bg-red-50 hover:text-red-600 flex items-center gap-1 text-[11px] font-bold cursor-pointer">
            <i class="fas fa-eraser"></i>
            <span class="hidden sm:inline">Reset Format</span>
        </button>
    </div>

    {{-- Editable rich area + hidden synced textarea --}}
    <div id="{{ $editorId }}_surface"
         contenteditable="true"
         data-placeholder="{{ $placeholder }}"
         style="min-height: {{ $minHeight }};"
         class="dsrp-editor-surface dsrp-prose p-3.5 text-xs sm:text-sm max-h-96 overflow-y-auto bg-white">{!! \App\Support\RichText::renderRichContent((string) $value) !!}</div>

    <textarea id="{{ $editorId }}_input"
              name="{{ $name }}"
              {{ $required ? 'required' : '' }}
              class="sr-only"
              tabindex="-1">{{ $value }}</textarea>
</div>

@once
<script>
function dsrpRichSync(id) {
    const surface = document.getElementById(id + '_surface');
    const input = document.getElementById(id + '_input');
    if (!surface || !input) return;
    const html = surface.innerHTML.trim();
    const textOnly = (surface.textContent || '').replace(/\u00a0/g, '').trim();
    input.value = textOnly === '' ? '' : html;
}
function dsrpRichCmd(id, command, val = null) {
    const surface = document.getElementById(id + '_surface');
    if (!surface) return;
    surface.focus();
    document.execCommand(command, false, val);
    dsrpRichSync(id);
}
function dsrpRichBlock(id, tag) {
    if (!tag) return;
    dsrpRichCmd(id, 'formatBlock', '<' + tag + '>');
}
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-rich-wrap]').forEach(wrap => {
        const id = wrap.getAttribute('data-rich-wrap');
        const surface = document.getElementById(id + '_surface');
        if (!surface) return;
        surface.addEventListener('input', () => dsrpRichSync(id));
        surface.addEventListener('blur', () => dsrpRichSync(id));
        const form = wrap.closest('form');
        if (form) {
            form.addEventListener('submit', () => dsrpRichSync(id));
        }
        dsrpRichSync(id);
    });
});
</script>
@endonce
