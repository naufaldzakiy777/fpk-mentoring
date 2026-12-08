<?php

return [
    'qr_ttl' => (int) env('MENTORING_QR_TTL', 20),

    'prodi_list' => [
        'Sistem Informasi (S1)',
        'Teknik Informatika (S1)',
        'Manajemen Informatika (D3)',
        'Komputerisasi Akuntansi (D3)',
        'Bisnis Digital (S1)',
    ],

    'badge_colors' => [
        'gold' => ['label' => 'Gold', 'classes' => 'bg-amber-50 text-[#854d0e] border-amber-300 dark:bg-[#e1a91f]/15 dark:text-[#e1a91f] dark:border-[#e1a91f]/35'],
        'blue' => ['label' => 'Blue', 'classes' => 'bg-sky-50 text-sky-900 border-sky-300 dark:bg-sky-500/12 dark:text-sky-300 dark:border-sky-500/30'],
        'indigo' => ['label' => 'Indigo', 'classes' => 'bg-indigo-50 text-indigo-900 border-indigo-300 dark:bg-indigo-500/12 dark:text-indigo-300 dark:border-indigo-500/30'],
        'emerald' => ['label' => 'Emerald', 'classes' => 'bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-500/12 dark:text-emerald-300 dark:border-emerald-500/30'],
        'amber' => ['label' => 'Amber', 'classes' => 'bg-amber-50 text-amber-900 border-amber-300 dark:bg-[#e1a91f]/15 dark:text-[#e1a91f] dark:border-[#e1a91f]/35'],
        'rose' => ['label' => 'Rose', 'classes' => 'bg-rose-50 text-rose-800 border-rose-300 dark:bg-rose-500/12 dark:text-rose-300 dark:border-rose-500/30'],
        'violet' => ['label' => 'Violet', 'classes' => 'bg-violet-50 text-violet-900 border-violet-300 dark:bg-violet-500/12 dark:text-violet-300 dark:border-violet-500/30'],
        'cyan' => ['label' => 'Cyan', 'classes' => 'bg-cyan-50 text-cyan-900 border-cyan-300 dark:bg-cyan-500/12 dark:text-cyan-300 dark:border-cyan-500/30'],
        'fuchsia' => ['label' => 'Fuchsia', 'classes' => 'bg-fuchsia-50 text-fuchsia-900 border-fuchsia-300 dark:bg-fuchsia-500/12 dark:text-fuchsia-300 dark:border-fuchsia-500/30'],
        'teal' => ['label' => 'Teal', 'classes' => 'bg-teal-50 text-teal-900 border-teal-300 dark:bg-teal-500/12 dark:text-teal-300 dark:border-teal-500/30'],
        'slate' => ['label' => 'Neutral', 'classes' => 'bg-neutral-100 text-neutral-800 border-neutral-300 dark:bg-white/[0.06] dark:text-neutral-300 dark:border-white/15'],
    ],

    'attendance_status' => [
        'hadir' => ['label' => 'Hadir', 'classes' => 'bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-500/12 dark:text-emerald-300 dark:border-emerald-500/30'],
        'terlambat' => ['label' => 'Terlambat', 'classes' => 'bg-amber-50 text-amber-900 border-amber-300 dark:bg-[#e1a91f]/15 dark:text-[#e1a91f] dark:border-[#e1a91f]/35'],
        'izin' => ['label' => 'Izin', 'classes' => 'bg-sky-50 text-sky-900 border-sky-300 dark:bg-sky-500/12 dark:text-sky-300 dark:border-sky-500/30'],
        'alfa' => ['label' => 'Alfa', 'classes' => 'bg-rose-50 text-rose-800 border-rose-300 dark:bg-rose-500/12 dark:text-rose-300 dark:border-rose-500/30'],
    ],

    'roles' => [
        'superadmin' => ['label' => 'Superadmin', 'classes' => 'bg-amber-50 text-[#854d0e] border-amber-300 dark:bg-[#e1a91f]/15 dark:text-[#e1a91f] dark:border-[#e1a91f]/35'],
        'admin' => ['label' => 'Admin', 'classes' => 'bg-sky-50 text-sky-900 border-sky-300 dark:bg-sky-500/12 dark:text-sky-300 dark:border-sky-500/30'],
        'bendahara' => ['label' => 'Bendahara', 'classes' => 'bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-500/12 dark:text-emerald-300 dark:border-emerald-500/30'],
        'viewer' => ['label' => 'Viewer', 'classes' => 'bg-neutral-100 text-neutral-800 border-neutral-300 dark:bg-white/[0.06] dark:text-neutral-300 dark:border-white/15'],
    ],
];
