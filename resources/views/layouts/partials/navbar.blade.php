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
        @if (auth()->check() && ! empty($personalCashDuesArrears['has_arrears']))
            <button type="button"
                    data-personal-arrears-bell
                    popovertarget="personal-arrears-popover"
                    aria-label="Notifikasi tunggakan kas pribadi ({{ $personalCashDuesArrears['unpaid_weeks_count'] }} pekan)"
                    title="Tunggakan kas pribadi"
                    class="relative min-h-11 min-w-11 grid place-items-center rounded-xl border border-rose-300/80 dark:border-rose-500/35 bg-rose-50/85 dark:bg-rose-500/12 text-rose-700 dark:text-rose-300 hover:border-rose-500/60 fpk-tactile">
                <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
                <span class="absolute -top-1 -right-1 min-w-5 h-5 px-1 rounded-full grid place-items-center text-[11px] font-extrabold tabular-nums bg-rose-600 text-white shadow-xs">
                    {{ $personalCashDuesArrears['unpaid_weeks_count'] }}
                </span>
            </button>

            <div id="personal-arrears-popover"
                 popover="auto"
                 data-personal-arrears-popover
                 aria-labelledby="personal-arrears-popover-title"
                 class="fpk-popover fpk-glass-surface w-[min(92vw,23rem)] rounded-2xl text-left text-[#0a0a0a] dark:text-[#fafafa]">
                <div class="flex items-start justify-between gap-3 px-4 py-3.5 border-b border-black/[0.08] dark:border-white/10">
                    <div class="min-w-0">
                        <h2 id="personal-arrears-popover-title" class="text-sm font-bold text-[#0a0a0a] dark:text-[#fafafa]">
                            Tunggakan Kas Pribadi
                        </h2>
                        <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5 tabular-nums">
                            {{ $personalCashDuesArrears['unpaid_weeks_count'] }} pekan belum lunas
                        </p>
                    </div>
                    <button type="button"
                            popovertarget="personal-arrears-popover"
                            popovertargetaction="hide"
                            aria-label="Tutup panel notifikasi"
                            class="min-h-9 min-w-9 grid place-items-center rounded-lg text-neutral-600 dark:text-neutral-400 hover:bg-black/[0.05] dark:hover:bg-white/[0.08]">
                        <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="px-4 py-3 bg-rose-50/75 dark:bg-rose-500/10 border-b border-rose-200/70 dark:border-rose-500/20 flex items-center justify-between gap-3">
                    <span class="text-xs font-semibold text-rose-900 dark:text-rose-200">Total Tunggakan</span>
                    <span class="text-base font-extrabold tabular-nums text-rose-700 dark:text-rose-400">
                        {{ $personalCashDuesArrears['formatted_total_arrears'] }}
                    </span>
                </div>

                <ul class="max-h-60 overflow-y-auto divide-y divide-black/[0.06] dark:divide-white/[0.08] px-4 py-1 text-xs">
                    @foreach ($personalCashDuesArrears['unpaid_periods'] as $unpaid)
                        <li class="py-2.5 flex items-center justify-between gap-3">
                            <span class="font-medium text-[#0a0a0a] dark:text-[#fafafa] truncate">{{ $unpaid['name'] }}</span>
                            <span class="font-bold tabular-nums text-rose-700 dark:text-rose-400 shrink-0">{{ $unpaid['formatted_amount'] }}</span>
                        </li>
                    @endforeach
                </ul>

                <div class="px-4 py-3 border-t border-black/[0.08] dark:border-white/10 flex items-center justify-between gap-2">
                    <span class="text-[11px] text-neutral-600 dark:text-neutral-400">Hilang otomatis saat lunas</span>
                    <a href="{{ route('finance.transparency') }}#transparency-matrix-title"
                       class="text-xs font-semibold text-[#854d0e] dark:text-[#e1a91f] hover:underline shrink-0">
                        Lihat Matriks
                    </a>
                </div>
            </div>
        @endif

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
