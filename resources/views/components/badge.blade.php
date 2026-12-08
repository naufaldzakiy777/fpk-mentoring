@props(['color' => 'slate', 'label' => null])

@php
    $classes = config("mentoring.badge_colors.{$color}.classes", config('mentoring.badge_colors.slate.classes'));
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-md border px-2.5 py-0.5 text-xs font-semibold {$classes}"]) }}>
    {{ $label ?? $slot }}
</span>
