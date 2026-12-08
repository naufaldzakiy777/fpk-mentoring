@php
    $u = auth()->user();
    $navGroups = [];

    $financeItems = [
        ['label' => 'Transparansi Kas', 'route' => 'finance.transparency', 'match' => 'finance.transparency', 'icon' => 'M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7zM15 12a3 3 0 11-6 0 3 3 0 016 0z'],
    ];

    if ($u->canManageFinance()) {
        $financeItems[] = ['label' => 'Buku Besar Kas', 'route' => 'finance.entries.index', 'match' => 'finance.entries.*', 'icon' => 'M4 6h16M4 10h16M4 14h10M4 18h7'];
        $financeItems[] = ['label' => 'Kas Mingguan', 'route' => 'finance.cash-dues.index', 'match' => 'finance.cash-dues.*', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'];
        $financeItems[] = ['label' => 'Kategori Kas', 'route' => 'finance.categories.index', 'match' => 'finance.categories.*', 'icon' => 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z'];
    }

    $financeItems[] = ['label' => 'Laporan & LPJ Kas', 'route' => 'finance.reports.index', 'match' => 'finance.reports.*', 'icon' => 'M9 17v-6h6v6m-9 4h12a2 2 0 002-2V5a2 2 0 00-2-2H6a2 2 0 00-2 2v14a2 2 0 002 2z'];

    if ($u->canManageAttendance()) {
        $adminItems = [
            ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'match' => 'admin.dashboard', 'icon' => 'M3 12l9-9 9 9M5 10v10h14V10'],
            ['label' => 'Sesi Absensi', 'route' => 'admin.sessions.index', 'match' => 'admin.sessions.*', 'icon' => 'M8 7V3m8 4V3M3 11h18M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
            ['label' => 'Laporan Absensi', 'route' => 'admin.reports.index', 'match' => 'admin.reports.*', 'icon' => 'M9 17v-6h6v6m-9 4h12a2 2 0 002-2V5a2 2 0 00-2-2H6a2 2 0 00-2 2v14a2 2 0 002 2z'],
        ];

        if ($u->canManageUsers()) {
            $adminItems[] = ['label' => 'Pengurus & Akun FPK', 'route' => 'admin.fpk-members.index', 'match' => 'admin.fpk-members.*', 'icon' => 'M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87M12 12a4 4 0 100-8 4 4 0 000 8z'];
        }

        $navGroups = [
            ['title' => 'Administrasi FPK', 'items' => $adminItems],
            ['title' => 'Keuangan FPK', 'items' => $financeItems],
            ['title' => 'Kehadiran Saya', 'items' => [
                ['label' => 'Absensi Saya', 'route' => 'attendance.dashboard', 'match' => 'attendance.dashboard', 'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
                ['label' => 'Scan QR / PIN', 'route' => 'attendance.scan', 'match' => 'attendance.scan*', 'icon' => 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z'],
                ['label' => 'Rekap Absensi', 'route' => 'attendance.recap', 'match' => 'attendance.recap', 'icon' => 'M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z'],
            ]],
        ];

        $mobileLeft = [
            ['label' => 'Beranda', 'route' => 'admin.dashboard', 'match' => 'admin.dashboard', 'icon' => 'M3 12l9-9 9 9M5 10v10h14V10'],
            ['label' => 'Sesi', 'route' => 'admin.sessions.index', 'match' => 'admin.sessions.*', 'icon' => 'M8 7V3m8 4V3M3 11h18M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
        ];
        $mobileRightPrimary = ['label' => 'Kas FPK', 'route' => 'finance.transparency', 'match' => 'finance.*', 'icon' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z'];
    } else {
        $navGroups = [
            ['title' => 'Kehadiran Kegiatan', 'items' => [
                ['label' => 'Dashboard', 'route' => 'attendance.dashboard', 'match' => 'attendance.dashboard', 'icon' => 'M3 12l9-9 9 9M5 10v10h14V10'],
                ['label' => 'Scan QR / PIN', 'route' => 'attendance.scan', 'match' => 'attendance.scan*', 'icon' => 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z'],
                ['label' => 'Riwayat Saya', 'route' => 'attendance.history', 'match' => 'attendance.history', 'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
                ['label' => 'Rekap Absensi', 'route' => 'attendance.recap', 'match' => 'attendance.recap', 'icon' => 'M9 17v-6h6v6m-9 4h12a2 2 0 002-2V5a2 2 0 00-2-2H6a2 2 0 00-2 2v14a2 2 0 002 2z'],
            ]],
            ['title' => 'Keuangan FPK', 'items' => $financeItems],
        ];

        if ($u->canManageFinance()) {
            $mobileLeft = [
                ['label' => 'Beranda', 'route' => 'attendance.dashboard', 'match' => 'attendance.dashboard', 'icon' => 'M3 12l9-9 9 9M5 10v10h14V10'],
                ['label' => 'Kas Pekan', 'route' => 'finance.cash-dues.index', 'match' => 'finance.cash-dues.*', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'],
            ];
            $mobileRightPrimary = ['label' => 'Buku Besar', 'route' => 'finance.entries.index', 'match' => 'finance.entries.*', 'icon' => 'M4 6h16M4 10h16M4 14h10M4 18h7'];
        } else {
            $mobileLeft = [
                ['label' => 'Beranda', 'route' => 'attendance.dashboard', 'match' => 'attendance.dashboard', 'icon' => 'M3 12l9-9 9 9M5 10v10h14V10'],
                ['label' => 'Riwayat', 'route' => 'attendance.history', 'match' => 'attendance.history', 'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
            ];
            $mobileRightPrimary = ['label' => 'Kas FPK', 'route' => 'finance.transparency', 'match' => 'finance.*', 'icon' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z'];
        }
    }

    $scanActive = request()->routeIs('attendance.scan*');
    $moreActive = request()->routeIs('admin.reports.*', 'admin.fpk-members.*', 'profile.*', 'attendance.recap');
@endphp

{{-- Mobile slide-over drawer dialog (opened via Lainnya in bottom dock) --}}
<dialog id="mobile-nav-dialog"
        closedby="any"
        aria-label="Menu navigasi lengkap"
        class="fpk-dialog fpk-glass-surface lg:hidden m-0 mr-auto h-dvh max-h-dvh w-72 max-w-[85vw] p-0 !rounded-none !border-y-0 !border-l-0 text-[#0a0a0a] dark:text-[#fafafa]">
    <div class="h-full flex flex-col">
        @include('layouts.partials.sidebar-content', ['navGroups' => $navGroups, 'u' => $u, 'isMobileDialog' => true])
    </div>
</dialog>

{{-- Desktop floating thin glass sidebar --}}
<aside aria-label="Navigasi utama"
       class="hidden lg:flex lg:sticky lg:top-4 lg:h-[calc(100dvh-2rem)] lg:ml-4 lg:my-4 z-30 w-64 shrink-0 flex-col rounded-2xl fpk-glass-surface overflow-hidden">
    @include('layouts.partials.sidebar-content', ['navGroups' => $navGroups, 'u' => $u, 'isMobileDialog' => false])
</aside>

{{-- Mobile floating liquid glass bottom navigation dock with elevated center Scan QR --}}
<div class="lg:hidden fixed bottom-0 inset-x-0 z-30 pointer-events-none px-3 pt-2 pb-[max(0.75rem,env(safe-area-inset-bottom,0px))]">
    <nav aria-label="Navigasi cepat mobile"
         class="pointer-events-auto mx-auto max-w-md rounded-[26px] fpk-liquid-glass px-2 pt-2 pb-2.5 overflow-visible">
        <div class="grid grid-cols-5 items-end gap-1">
            @foreach ($mobileLeft as $item)
                @php $active = request()->routeIs($item['match']); @endphp
                <a href="{{ route($item['route']) }}"
                   @if ($active) aria-current="page" @endif
                   class="min-h-12 flex flex-col items-center justify-end gap-1 rounded-2xl px-1 py-1 text-[11px] font-semibold fpk-tactile
                          {{ $active
                                ? 'bg-[#e1a91f]/18 text-[#854d0e] dark:text-[#e1a91f]'
                                : 'text-neutral-700 dark:text-neutral-300 hover:text-[#0a0a0a] dark:hover:text-[#fafafa]' }}">
                    <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                    </svg>
                    <span class="truncate max-w-full leading-tight">{{ $item['label'] }}</span>
                </a>
            @endforeach

            {{-- Prominent elevated center Scan QR action (negative top margin only so label never clips bottom edge) --}}
            <a href="{{ route('attendance.scan') }}"
               @if ($scanActive) aria-current="page" @endif
               aria-label="Scan QR Absensi"
               class="flex flex-col items-center justify-end gap-1 px-1 pb-1 rounded-2xl fpk-tactile">
                <span class="-mt-7 w-[52px] h-[52px] rounded-full grid place-items-center bg-[#e1a91f] text-[#3f2009] border-[3px] border-[#f5f5f4] dark:border-[#0a0c10] shadow-[0_10px_22px_-6px_rgba(225,169,31,0.58)]
                             {{ $scanActive ? 'ring-2 ring-[#e1a91f] ring-offset-2 ring-offset-[#f5f5f4] dark:ring-offset-[#0a0c10]' : '' }}">
                    <svg class="w-6 h-6" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5zM13.5 14.625h2.25v2.25H13.5v-2.25zM18 14.625h2.25v2.25H18v-2.25zM15.75 16.875H18v2.25h-2.25v-2.25zM18 19.125h2.25V21H18v-1.875zM13.5 19.125h2.25V21H13.5v-1.875z"/>
                    </svg>
                </span>
                <span class="text-[11px] font-bold tracking-tight leading-tight text-[#854d0e] dark:text-[#e1a91f] whitespace-nowrap">Scan QR</span>
            </a>

            @php $rightActive = request()->routeIs($mobileRightPrimary['match']); @endphp
            <a href="{{ route($mobileRightPrimary['route']) }}"
               @if ($rightActive) aria-current="page" @endif
               class="min-h-12 flex flex-col items-center justify-end gap-1 rounded-2xl px-1 py-1 text-[11px] font-semibold fpk-tactile
                      {{ $rightActive
                            ? 'bg-[#e1a91f]/18 text-[#854d0e] dark:text-[#e1a91f]'
                            : 'text-neutral-700 dark:text-neutral-300 hover:text-[#0a0a0a] dark:hover:text-[#fafafa]' }}">
                <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $mobileRightPrimary['icon'] }}"/>
                </svg>
                <span class="truncate max-w-full leading-tight">{{ $mobileRightPrimary['label'] }}</span>
            </a>

            {{-- Full navigation drawer trigger (replaces duplicate header Menu button) --}}
            <button type="button"
                    @click="openMobileNav()"
                    aria-controls="mobile-nav-dialog"
                    aria-label="Buka menu navigasi lainnya"
                    class="min-h-12 flex flex-col items-center justify-end gap-1 rounded-2xl px-1 py-1 text-[11px] font-semibold fpk-tactile
                           {{ $moreActive
                                ? 'bg-[#e1a91f]/18 text-[#854d0e] dark:text-[#e1a91f]'
                                : 'text-neutral-700 dark:text-neutral-300 hover:text-[#0a0a0a] dark:hover:text-[#fafafa]' }}">
                <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10"/>
                </svg>
                <span class="truncate max-w-full leading-tight">Lainnya</span>
            </button>
        </div>
    </nav>
</div>
