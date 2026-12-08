@props([
    'id' => 'filter-panel',
    'label' => 'Filter & Pencarian',
    'activeCount' => 0,
    'resetUrl' => null,
])

<div x-data="{ open: @js($activeCount > 0) }" class="space-y-3 lg:space-y-0">
    <div class="flex items-center gap-2 lg:hidden">
        <button type="button"
                @click="open = !open"
                :aria-expanded="open.toString()"
                aria-controls="{{ $id }}"
                class="flex-1 min-h-11 inline-flex items-center justify-between gap-2.5 px-4 py-2.5 rounded-xl text-sm font-semibold border border-black/[0.09] dark:border-white/14 bg-white/80 dark:bg-white/[0.06] text-[#0a0a0a] dark:text-[#fafafa] hover:border-[#e1a91f]/45 fpk-tactile">
            <span class="inline-flex items-center gap-2 min-w-0">
                <svg class="w-4 h-4 shrink-0 text-[#854d0e] dark:text-[#e1a91f]" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 4.5h18m-15 6h12m-9 6h6"/>
                </svg>
                <span class="truncate">{{ $label }}</span>
                @if ($activeCount > 0)
                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-bold tabular-nums bg-[#e1a91f]/20 text-[#854d0e] dark:text-[#e1a91f]">
                        {{ $activeCount }}
                    </span>
                @endif
            </span>
            <svg class="w-4 h-4 shrink-0 text-neutral-600 dark:text-neutral-400 transition-transform duration-200"
                 :class="open ? 'rotate-180' : ''"
                 aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
            </svg>
        </button>

        @if ($activeCount > 0 && $resetUrl)
            <a href="{{ $resetUrl }}" class="fpk-btn-secondary shrink-0 !px-3.5 !text-xs">
                Reset
            </a>
        @endif
    </div>

    <div id="{{ $id }}" :class="open ? 'block' : 'hidden lg:block'">
        {{ $slot }}
    </div>
</div>
