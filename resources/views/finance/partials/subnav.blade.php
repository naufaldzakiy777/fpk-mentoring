@php
    $canManage = auth()->user()?->canManageFinance() === true;
    $tabs = [
        ['label' => 'Transparansi Kas', 'route' => 'finance.transparency', 'match' => 'finance.transparency', 'show' => true],
        ['label' => $canManage ? 'Buku Besar & Input' : 'Mutasi Buku Besar', 'route' => 'finance.entries.index', 'match' => 'finance.entries.*', 'show' => $canManage || request()->routeIs('finance.entries.*')],
        ['label' => 'Kas Mingguan', 'route' => 'finance.cash-dues.index', 'match' => 'finance.cash-dues.*', 'show' => $canManage || request()->routeIs('finance.cash-dues.*')],
        ['label' => 'Kategori Kas', 'route' => 'finance.categories.index', 'match' => 'finance.categories.*', 'show' => $canManage || request()->routeIs('finance.categories.*')],
        ['label' => 'Laporan & LPJ', 'route' => 'finance.reports.index', 'match' => 'finance.reports.*', 'show' => true],
    ];
@endphp

<nav aria-label="Navigasi modul keuangan"
     class="flex items-center gap-2 overflow-x-auto pb-1 border-b border-black/[0.08] dark:border-white/10">
    @foreach ($tabs as $tab)
        @if ($tab['show'])
            @php $isActive = request()->routeIs($tab['match']); @endphp
            <a href="{{ route($tab['route']) }}"
               @if ($isActive) aria-current="page" @endif
               class="min-h-11 shrink-0 inline-flex items-center px-4 py-2 rounded-t-xl text-sm fpk-tactile border-b-2
                      {{ $isActive
                            ? 'border-[#e1a91f] text-[#854d0e] dark:text-[#e1a91f] font-semibold bg-white/80 dark:bg-white/[0.07]'
                            : 'border-transparent text-neutral-600 dark:text-neutral-400 font-medium hover:text-[#0a0a0a] dark:hover:text-[#fafafa] hover:bg-white/60 dark:hover:bg-white/[0.04]' }}">
                {{ $tab['label'] }}
            </a>
        @endif
    @endforeach
</nav>
