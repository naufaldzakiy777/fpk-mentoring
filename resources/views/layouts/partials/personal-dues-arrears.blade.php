@if (auth()->check() && ! empty($personalCashDuesArrears['has_arrears']))
    <section data-personal-arrears-banner
             aria-labelledby="personal-arrears-heading"
             x-data="{ showDetails: false }"
             class="fpk-glass-surface rounded-2xl border-rose-300/80 dark:border-rose-500/35 px-4 py-3.5 sm:px-5 sm:py-4 text-left">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-start gap-3 min-w-0">
                <span class="w-9 h-9 rounded-xl grid place-items-center shrink-0 bg-rose-500/12 border border-rose-500/25 text-rose-700 dark:text-rose-400">
                    <svg class="w-4.5 h-4.5"
                         aria-hidden="true"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.75"
                         viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                </span>
                <div class="space-y-0.5 min-w-0">
                    <h2 id="personal-arrears-heading" class="text-sm font-bold text-[#0a0a0a] dark:text-[#fafafa]">
                        Pengingat Tunggakan Kas Pribadi
                    </h2>
                    <p class="text-xs sm:text-sm text-neutral-700 dark:text-neutral-300 leading-relaxed">
                        Belum lunas
                        <span class="font-bold tabular-nums text-rose-700 dark:text-rose-400">{{ $personalCashDuesArrears['unpaid_weeks_count'] }} pekan</span>
                        dengan total
                        <span class="font-extrabold tabular-nums text-rose-700 dark:text-rose-400">{{ $personalCashDuesArrears['formatted_total_arrears'] }}</span>.
                        Banner ini otomatis tersembunyi setelah dilunasi ke Bendahara.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <button type="button"
                        @click="showDetails = !showDetails"
                        :aria-expanded="showDetails.toString()"
                        aria-controls="personal-arrears-period-list"
                        class="min-h-11 px-3.5 py-2 rounded-xl text-xs font-semibold border border-rose-300/80 dark:border-rose-500/35 bg-rose-50/70 dark:bg-rose-500/12 text-rose-800 dark:text-rose-200 hover:bg-rose-100/80 dark:hover:bg-rose-500/20 fpk-tactile">
                    <span x-text="showDetails ? 'Sembunyikan Rincian' : 'Rincian {{ $personalCashDuesArrears['unpaid_weeks_count'] }} Periode'">
                        Rincian {{ $personalCashDuesArrears['unpaid_weeks_count'] }} Periode
                    </span>
                </button>
            </div>
        </div>

        <div id="personal-arrears-period-list"
             x-show="showDetails"
             x-cloak
             class="mt-3 pt-3 border-t border-black/[0.08] dark:border-white/10">
            <ul class="grid sm:grid-cols-2 lg:grid-cols-4 gap-2 text-xs">
                @foreach ($personalCashDuesArrears['unpaid_periods'] as $unpaid)
                    <li class="flex items-center justify-between gap-2 rounded-xl px-3 py-2 bg-white/75 dark:bg-white/[0.04] border border-black/[0.08] dark:border-white/10">
                        <span class="font-medium text-[#0a0a0a] dark:text-[#fafafa] truncate">{{ $unpaid['name'] }}</span>
                        <span class="font-bold tabular-nums text-rose-700 dark:text-rose-400 shrink-0">{{ $unpaid['formatted_amount'] }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
