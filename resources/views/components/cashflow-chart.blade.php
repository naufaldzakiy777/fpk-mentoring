@props([
    'chart',
    'idPrefix' => 'desk',
])

@php
    $canManageFinance = auth()->user()?->canManageFinance() === true;
    $chartJson = \Illuminate\Support\Js::from($chart);
@endphp

<div x-data="{
        period: 'weekly',
        activeIndex: null,
        animKey: 0,
        data: {{ $chartJson }},
        get series() {
            return this.data[this.period] || { items: [], has_data: false, max_value: 1, total_income: 0, total_expense: 0 };
        },
        get activeItem() {
            if (this.activeIndex === null) return null;
            return this.series.items[this.activeIndex] || null;
        },
        setPeriod(next) {
            if (this.period === next) return;
            this.period = next;
            this.activeIndex = null;
            this.animKey++;
        },
        barHeight(value) {
            if (!value || value <= 0) return '0%';
            const pct = Math.round((value / this.series.max_value) * 100);
            return Math.max(10, Math.min(100, pct)) + '%';
        },
        formatRp(value) {
            const abs = Math.abs(Math.round(Number(value) || 0));
            const formatted = abs.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            return (value < 0 ? '-Rp ' : 'Rp ') + formatted;
        },
        formatCompact(value) {
            const n = Math.round(Number(value) || 0);
            if (n >= 1000000) return 'Rp ' + (n / 1000000).toFixed(1).replace('.0', '') + ' jt';
            if (n >= 1000) return 'Rp ' + Math.round(n / 1000) + ' rb';
            return 'Rp ' + n;
        }
    }"
    class="space-y-4 text-left">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="text-sm font-bold text-[#0a0a0a] dark:text-[#fafafa]">
                Perbandingan Pemasukan vs Pengeluaran
            </h3>
            <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5"
               x-text="period === 'weekly' ? 'Arus kas operasional 6 pekan (tanpa saldo awal carry-over)' : 'Arus kas operasional 6 bulan (tanpa saldo awal carry-over)'"></p>
        </div>

        {{-- Sliding glass pill period switcher --}}
        <div role="tablist" aria-label="Rentang grafik arus kas" class="fpk-segment-track">
            <span class="fpk-segment-indicator"
                  aria-hidden="true"
                  :style="period === 'monthly' ? 'transform: translateX(100%)' : 'transform: translateX(0%)'"></span>
            <button type="button"
                    role="tab"
                    id="{{ $idPrefix }}-tab-weekly"
                    :aria-selected="(period === 'weekly').toString()"
                    @click="setPeriod('weekly')"
                    class="relative z-10 min-h-11 sm:min-h-9 px-3.5 rounded-full text-xs font-semibold transition-colors"
                    :class="period === 'weekly' ? 'text-[#854d0e] dark:text-[#e1a91f]' : 'text-neutral-600 dark:text-neutral-400 hover:text-[#0a0a0a] dark:hover:text-[#fafafa]'">
                Mingguan
            </button>
            <button type="button"
                    role="tab"
                    id="{{ $idPrefix }}-tab-monthly"
                    :aria-selected="(period === 'monthly').toString()"
                    @click="setPeriod('monthly')"
                    class="relative z-10 min-h-11 sm:min-h-9 px-3.5 rounded-full text-xs font-semibold transition-colors"
                    :class="period === 'monthly' ? 'text-[#854d0e] dark:text-[#e1a91f]' : 'text-neutral-600 dark:text-neutral-400 hover:text-[#0a0a0a] dark:hover:text-[#fafafa]'">
                Bulanan
            </button>
        </div>
    </div>

    {{-- Legend & active period totals --}}
    <div class="flex flex-wrap items-center justify-between gap-3 text-xs">
        <div class="flex flex-wrap items-center gap-4">
            <span class="inline-flex items-center gap-1.5 font-semibold text-neutral-700 dark:text-neutral-300">
                <span class="w-3 h-3 rounded-sm fpk-bar-income inline-block" aria-hidden="true"></span>
                <span>Pemasukan:</span>
                <span class="font-bold tabular-nums text-emerald-700 dark:text-emerald-400" x-text="formatRp(series.total_income)"></span>
            </span>
            <span class="inline-flex items-center gap-1.5 font-semibold text-neutral-700 dark:text-neutral-300">
                <span class="w-3 h-3 rounded-sm fpk-bar-expense inline-block" aria-hidden="true"></span>
                <span>Pengeluaran:</span>
                <span class="font-bold tabular-nums text-rose-700 dark:text-rose-400" x-text="formatRp(series.total_expense)"></span>
            </span>
        </div>

        <span x-show="series.has_data"
              class="text-[11px] text-neutral-600 dark:text-neutral-400 tabular-nums"
              x-text="'Skala maks: ' + formatCompact(series.max_value)"></span>
    </div>

    {{-- Bar chart canvas --}}
    <template x-if="series.has_data">
        <div class="relative pt-2" @mouseleave="activeIndex = null">
            {{-- Frosted glass precision Rupiah tooltip --}}
            <div x-show="activeItem !== null"
                 x-cloak
                 role="status"
                 aria-live="polite"
                 class="mb-3 rounded-2xl px-4 py-3 fpk-liquid-glass flex flex-wrap items-center justify-between gap-x-4 gap-y-1.5 text-xs">
                <span class="font-bold text-[#0a0a0a] dark:text-[#fafafa]" x-text="activeItem ? activeItem.range : ''"></span>
                <div class="flex flex-wrap items-center gap-x-3.5 gap-y-1 tabular-nums">
                    <span class="font-semibold text-emerald-700 dark:text-emerald-400"
                          x-text="activeItem ? ('+' + formatRp(activeItem.income)) : ''"></span>
                    <span class="font-semibold text-rose-700 dark:text-rose-400"
                          x-text="activeItem ? ('-' + formatRp(activeItem.expense)) : ''"></span>
                    <span class="font-bold text-[#0a0a0a] dark:text-[#fafafa]"
                          x-text="activeItem ? ('Selisih: ' + formatRp(activeItem.net)) : ''"></span>
                </div>
            </div>

            <div class="relative rounded-2xl border border-black/[0.08] dark:border-white/10 bg-white/50 dark:bg-white/[0.025] px-3 pt-5 pb-3 sm:px-4">
                {{-- Subtle horizontal guide lines --}}
                <div class="pointer-events-none absolute inset-x-3 sm:inset-x-4 top-5 bottom-10 flex flex-col justify-between" aria-hidden="true">
                    <div class="border-t border-dashed border-neutral-300/80 dark:border-white/10"></div>
                    <div class="border-t border-dashed border-neutral-300/60 dark:border-white/[0.07]"></div>
                    <div class="border-t border-neutral-300 dark:border-white/15"></div>
                </div>

                <div class="relative z-10 grid grid-cols-6 gap-1.5 sm:gap-3 items-end" :data-anim-key="animKey">
                    <template x-for="(item, idx) in series.items" :key="period + '-' + animKey + '-' + item.key">
                        <button type="button"
                                @mouseenter="activeIndex = idx"
                                @focus="activeIndex = idx"
                                @click="activeIndex = (activeIndex === idx ? null : idx)"
                                :aria-pressed="(activeIndex === idx).toString()"
                                :aria-label="item.range + ': Pemasukan ' + formatRp(item.income) + ', Pengeluaran ' + formatRp(item.expense)"
                                class="group flex flex-col items-center gap-2 rounded-xl py-1.5 px-0.5 transition-colors focus-visible:outline-2"
                                :class="activeIndex === idx ? 'bg-black/[0.04] dark:bg-white/[0.06]' : 'hover:bg-black/[0.025] dark:hover:bg-white/[0.03]'">
                            <div class="h-40 sm:h-48 w-full flex items-end justify-center gap-1 sm:gap-2 px-0.5">
                                {{-- Income glass bar --}}
                                <div class="w-5 sm:w-7 max-w-[46%] rounded-t-xl fpk-bar-income fpk-bar-grow transition-opacity"
                                     :class="activeIndex !== null && activeIndex !== idx ? 'opacity-45' : 'opacity-100'"
                                     :style="`height: ${barHeight(item.income)}; --bar-delay: ${idx * 45}ms`"></div>
                                {{-- Expense glass bar --}}
                                <div class="w-5 sm:w-7 max-w-[46%] rounded-t-xl fpk-bar-expense fpk-bar-grow transition-opacity"
                                     :class="activeIndex !== null && activeIndex !== idx ? 'opacity-45' : 'opacity-100'"
                                     :style="`height: ${barHeight(item.expense)}; --bar-delay: ${idx * 45 + 35}ms`"></div>
                            </div>
                            <span class="text-xs font-semibold tabular-nums truncate max-w-full"
                                  :class="activeIndex === idx ? 'text-[#854d0e] dark:text-[#e1a91f]' : 'text-neutral-600 dark:text-neutral-400'"
                                  x-text="item.label"></span>
                        </button>
                    </template>
                </div>
            </div>

            <p class="mt-2 text-[11px] text-neutral-600 dark:text-neutral-400">
                Ketuk atau arahkan kursor pada batang untuk rincian nominal Rupiah.
            </p>
        </div>
    </template>

    {{-- Honest empty state when no finance entries exist in the selected period --}}
    <template x-if="!series.has_data">
        <div class="rounded-xl border border-dashed border-neutral-300 dark:border-white/15 bg-[#fafafa] dark:bg-white/[0.02] px-5 py-8 text-left space-y-2.5">
            <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa]">
                Belum ada transaksi kas pada periode ini
            </p>
            <p class="text-xs text-neutral-600 dark:text-neutral-400 max-w-md leading-relaxed">
                Grafik perbandingan Pemasukan dan Pengeluaran akan muncul otomatis setelah transaksi pertama dicatat ke buku besar FPK.
            </p>
            <div class="pt-1">
                @if ($canManageFinance)
                    <a href="{{ route('finance.entries.index') }}" class="fpk-btn-secondary text-xs min-h-10 px-3.5 py-2">
                        Catat Transaksi Kas
                    </a>
                @else
                    <a href="{{ route('finance.transparency') }}" class="fpk-btn-secondary text-xs min-h-10 px-3.5 py-2">
                        Buka Transparansi Kas
                    </a>
                @endif
            </div>
        </div>
    </template>
</div>
