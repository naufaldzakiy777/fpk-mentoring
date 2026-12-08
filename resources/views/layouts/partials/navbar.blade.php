<header class="sticky top-0 z-20 min-h-16 flex items-center gap-3 px-4 sm:px-6 lg:px-8 py-2
               fpk-glass-surface !rounded-none !border-x-0 !border-t-0">

    {{-- Official FPK brand emblem in mobile header (framed medallion, no duplicate Menu button) --}}
    <a href="{{ auth()->user()->dashboardRoute() }}"
       aria-label="Beranda Portal FPK"
       class="lg:hidden fpk-brand-frame w-10 h-10 shrink-0 fpk-tactile">
        <span class="fpk-brand-plate">
            <img src="{{ asset('images/logofpk.jpg') }}"
                 alt="Logo FPK"
                 width="36"
                 height="36">
        </span>
    </a>

    <div class="flex-1 min-w-0 text-left">
        <h1 class="text-base sm:text-lg font-bold tracking-tight text-[#0a0a0a] dark:text-[#fafafa] truncate">@yield('heading', 'Dashboard')</h1>
        <p class="text-xs text-neutral-600 dark:text-neutral-400 truncate hidden sm:block">@yield('subheading', 'Portal Operasional Absensi & Keuangan FPK')</p>
    </div>

    <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
        <button type="button"
                onclick="toggleTheme()"
                aria-label="Ganti tema tampilan"
                title="Ganti tema"
                class="min-h-11 min-w-11 grid place-items-center rounded-xl border border-black/[0.09] dark:border-white/12 bg-white/75 dark:bg-white/[0.06] text-neutral-700 dark:text-neutral-200 hover:border-[#e1a91f]/50 fpk-tactile">
            <svg class="w-5 h-5 dark:hidden" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>
            </svg>
            <svg class="w-5 h-5 hidden dark:block" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2m0 14v2m9-9h-2M5 12H3m15.36 6.36l-1.42-1.42M7.05 7.05L5.64 5.64m12.72 0l-1.42 1.42M7.05 16.95l-1.42 1.42M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
            </svg>
        </button>

        <form method="POST" action="{{ route('logout') }}" class="hidden sm:block">
            @csrf
            <button type="submit"
                    class="min-h-11 px-3.5 text-sm font-semibold rounded-xl text-rose-700 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/12 fpk-tactile">
                Keluar
            </button>
        </form>
    </div>
</header>
