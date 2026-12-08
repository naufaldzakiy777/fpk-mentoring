@props(['label', 'value', 'accent' => 'neutral', 'icon' => null])

@php
    $accents = [
        'neutral' => 'text-neutral-600 dark:text-neutral-400',
        'gold' => 'text-[#854d0e] dark:text-[#e1a91f]',
        'emerald' => 'text-emerald-700 dark:text-emerald-400',
        'amber' => 'text-amber-800 dark:text-[#e1a91f]',
        'rose' => 'text-rose-700 dark:text-rose-400',
        'blue' => 'text-sky-800 dark:text-sky-400',
    ];
    $iconClass = $accents[$accent] ?? $accents['neutral'];
@endphp

<div class="fpk-card p-5 text-left">
    @if ($icon)
        <svg class="w-5 h-5 mb-3 {{ $iconClass }}" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/>
        </svg>
    @endif
    <p class="text-xs font-medium text-neutral-600 dark:text-neutral-400">{{ $label }}</p>
    <p class="mt-1 text-2xl font-extrabold tracking-tight tabular-nums text-[#0a0a0a] dark:text-[#fafafa]">{{ $value }}</p>
</div>
