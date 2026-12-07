<div class="flex flex-wrap gap-2.5 mb-6 overflow-x-auto pb-1">
    <a href="{{ route('admin.rekap.index') }}"
       class="px-5 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold border transition whitespace-nowrap {{ request()->routeIs('admin.rekap.*') ? 'bg-[#8bc34a] text-white border-[#8bc34a] shadow-[0_4px_10px_rgba(139,195,74,0.3)]' : 'bg-[#f0f0f0] text-slate-600 border-slate-200 hover:bg-slate-200/70' }}">
        Dashboard &amp; Donasi
    </a>
    <a href="{{ route('admin.halaqahs.index') }}"
       class="px-5 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold border transition whitespace-nowrap {{ request()->routeIs('admin.halaqahs.*') ? 'bg-[#8bc34a] text-white border-[#8bc34a] shadow-[0_4px_10px_rgba(139,195,74,0.3)]' : 'bg-[#f0f0f0] text-slate-600 border-slate-200 hover:bg-slate-200/70' }}">
        Manajemen Halaqah
    </a>
    <a href="{{ route('admin.users.index') }}"
       class="px-5 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold border transition whitespace-nowrap {{ request()->routeIs('admin.users.*') ? 'bg-[#8bc34a] text-white border-[#8bc34a] shadow-[0_4px_10px_rgba(139,195,74,0.3)]' : 'bg-[#f0f0f0] text-slate-600 border-slate-200 hover:bg-slate-200/70' }}">
        Manajemen User
    </a>
    <a href="{{ route('admin.master.index') }}"
       class="px-5 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold border transition whitespace-nowrap {{ request()->routeIs('admin.master.*') ? 'bg-[#8bc34a] text-white border-[#8bc34a] shadow-[0_4px_10px_rgba(139,195,74,0.3)]' : 'bg-[#f0f0f0] text-slate-600 border-slate-200 hover:bg-slate-200/70' }}">
        Master Konten
    </a>
    <a href="{{ route('admin.ai.index') }}"
       class="px-5 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold border transition whitespace-nowrap {{ request()->routeIs('admin.ai.*') ? 'bg-[#8bc34a] text-white border-[#8bc34a] shadow-[0_4px_10px_rgba(139,195,74,0.3)]' : 'bg-[#f0f0f0] text-slate-600 border-slate-200 hover:bg-slate-200/70' }}">
        Analisa AI
    </a>
    <a href="{{ route('admin.logs.index') }}"
       class="px-5 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold border transition whitespace-nowrap {{ request()->routeIs('admin.logs.*') ? 'bg-[#8bc34a] text-white border-[#8bc34a] shadow-[0_4px_10px_rgba(139,195,74,0.3)]' : 'bg-[#f0f0f0] text-slate-600 border-slate-200 hover:bg-slate-200/70' }}">
        Log Aktivitas
    </a>
    <a href="{{ route('admin.settings.index') }}"
       class="px-5 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold border transition whitespace-nowrap {{ request()->routeIs('admin.settings.*') ? 'bg-[#8bc34a] text-white border-[#8bc34a] shadow-[0_4px_10px_rgba(139,195,74,0.3)]' : 'bg-[#f0f0f0] text-slate-600 border-slate-200 hover:bg-slate-200/70' }}">
        Pengaturan
    </a>
</div>
