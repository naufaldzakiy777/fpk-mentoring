@props(['status'])

@php
    $cfg = config("mentoring.attendance_status.{$status}", [
        'label' => ucfirst($status),
        'classes' => 'bg-neutral-100 text-neutral-800 border-neutral-300 dark:bg-white/[0.06] dark:text-neutral-300 dark:border-white/15',
    ]);
@endphp

<span class="inline-flex items-center rounded-md border px-2.5 py-0.5 text-xs font-semibold {{ $cfg['classes'] }}">
    {{ $cfg['label'] }}
</span>
