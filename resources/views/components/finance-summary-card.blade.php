@props([
    'financeSummary',
    'openDuesPeriod' => null,
    'activeFpkCount' => 0,
    'emphasizeCta' => false,
])

@php
    $balance = (int) ($financeSummary['current_balance'] ?? 0);
    $carryOver = (int) ($financeSummary['carry_over_balance'] ?? 0);
    $netIncome = (int) ($financeSummary['net_income'] ?? 0);
    $netExpense = (int) ($financeSummary['net_expense'] ?? 0);
    $periodLabel = $financeSummary['operational_period_label'] ?? null;
    $entryCount = (int) ($financeSummary['entry_count'] ?? 0);
    $canManage = auth()->user()?->canManageFinance() === true;
    $primaryClass = $emphasizeCta ? 'fpk-btn-primary' : 'fpk-btn-secondary';
@endphp

<section aria-labelledby="dashboard-finance-heading" class="fpk-card p-5 sm:p-6">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
        <div class="space-y-2 text-left">
            <div class="flex items-center gap-2 text-xs font-semibold text-neutral-600 dark:text-neutral-400">
                <svg class="w-4 h-4 text-[#854d0e] dark:text-[#e1a91f] shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                </svg>
                <h2 id="dashboard-finance-heading">Saldo Kas Akhir FPK</h2>
            </div>

            <p class="text-2xl sm:text-3xl font-extrabold tracking-tight tabular-nums {{ $balance < 0 ? 'text-rose-700 dark:text-rose-400' : 'text-[#0a0a0a] dark:text-[#fafafa]' }}">
                Rp {{ number_format($balance, 0, ',', '.') }}
            </p>

            <div class="flex flex-wrap items-center gap-x-5 gap-y-2 pt-1 text-sm">
                @if ($carryOver > 0)
                    <div class="flex items-center gap-1.5">
                        <span class="text-neutral-600 dark:text-neutral-400">Saldo Awal (Carry-Over):</span>
                        <span class="font-bold tabular-nums text-[#0a0a0a] dark:text-[#fafafa]">
                            Rp {{ number_format($carryOver, 0, ',', '.') }}
                        </span>
                    </div>
                @endif
                <div class="flex items-center gap-1.5">
                    <span class="text-neutral-600 dark:text-neutral-400">Pemasukan Kas{{ $periodLabel ? ' ('.$periodLabel.')' : '' }}:</span>
                    <span class="font-bold tabular-nums text-emerald-700 dark:text-emerald-400">
                        +Rp {{ number_format($netIncome, 0, ',', '.') }}
                    </span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="text-neutral-600 dark:text-neutral-400">Total Pengeluaran:</span>
                    <span class="font-bold tabular-nums text-rose-700 dark:text-rose-400">
                        -Rp {{ number_format($netExpense, 0, ',', '.') }}
                    </span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="text-neutral-600 dark:text-neutral-400">Mutasi tercatat:</span>
                    <span class="font-semibold tabular-nums text-[#0a0a0a] dark:text-[#fafafa]">{{ number_format($entryCount, 0, ',', '.') }}</span>
                </div>
            </div>

            @if ($openDuesPeriod)
                <p class="text-xs text-neutral-600 dark:text-neutral-400 pt-1">
                    Kas mingguan aktif:
                    <span class="font-semibold text-[#0a0a0a] dark:text-[#fafafa]">{{ $openDuesPeriod->name }}</span>
                    (<span class="tabular-nums font-semibold">{{ $openDuesPeriod->paid_payments_count }}/{{ $activeFpkCount }}</span> anggota aktif lunas).
                </p>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            @if ($canManage)
                <a href="{{ route('finance.entries.index') }}" class="{{ $primaryClass }}">
                    Kelola Buku Besar
                </a>
                <a href="{{ route('finance.cash-dues.index') }}" class="fpk-btn-secondary">
                    Checklist Kas Mingguan
                </a>
                <a href="{{ route('finance.transparency') }}" class="fpk-btn-secondary">
                    Transparansi Kas
                </a>
            @else
                <a href="{{ route('finance.transparency') }}" class="{{ $primaryClass }}">
                    Lihat Transparansi Kas
                </a>
                <a href="{{ route('finance.reports.index') }}" class="fpk-btn-secondary">
                    Laporan & LPJ Kas
                </a>
            @endif
        </div>
    </div>
</section>
