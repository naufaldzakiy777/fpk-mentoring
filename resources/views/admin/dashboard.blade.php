@extends('layouts.app')

@section('title', 'Dashboard Admin')
@section('heading', 'Dashboard Admin')
@section('subheading', 'Ikhtisar kas, sesi absensi QR, dan operasional pengurus FPK')

@section('content')
    @php
        $openSession = $recentSessions->firstWhere('status', 'open');
        $balance = (int) ($financeSummary['current_balance'] ?? 0);
        $carryOver = (int) ($financeSummary['carry_over_balance'] ?? 0);
        $netIncome = (int) ($financeSummary['net_income'] ?? 0);
        $netExpense = (int) ($financeSummary['net_expense'] ?? 0);
        $periodLabel = $financeSummary['operational_period_label'] ?? null;
        $entryCount = (int) ($financeSummary['entry_count'] ?? 0);
        $canManageFinance = auth()->user()->canManageFinance();
        $canManageUsers = auth()->user()->canManageUsers();
    @endphp

    {{-- MOBILE LAYOUT (< lg): Hero Liquid Glass -> 2 Compact Cards -> Chart -> Sessions & Ledger --}}
    <div class="lg:hidden space-y-5 text-left">
        <section aria-labelledby="mob-admin-balance-heading" class="fpk-liquid-glass rounded-3xl p-5 space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div class="space-y-1">
                    <p class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">Saldo Kas Akhir</p>
                    <h2 id="mob-admin-balance-heading" class="sr-only">Ringkasan Saldo Kas FPK</h2>
                    <p class="text-3xl font-extrabold tracking-tight tabular-nums {{ $balance < 0 ? 'text-rose-700 dark:text-rose-400' : 'text-[#0a0a0a] dark:text-[#fafafa]' }}">
                        Rp {{ number_format($balance, 0, ',', '.') }}
                    </p>
                </div>
                <span class="shrink-0 inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-semibold bg-[#e1a91f]/16 text-[#854d0e] dark:text-[#e1a91f] border border-[#e1a91f]/35 tabular-nums">
                    {{ number_format($entryCount, 0, ',', '.') }} mutasi
                </span>
            </div>

            <div class="space-y-2.5 pt-2.5 border-t border-black/8 dark:border-white/10">
                @if ($carryOver > 0)
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="font-medium text-neutral-600 dark:text-neutral-400">Saldo Awal (Carry-Over)</span>
                        <span class="font-bold tabular-nums text-[#0a0a0a] dark:text-[#fafafa]">
                            Rp {{ number_format($carryOver, 0, ',', '.') }}
                        </span>
                    </div>
                @endif
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <p class="text-[11px] font-medium text-neutral-600 dark:text-neutral-400">
                            Pemasukan Kas{{ $periodLabel ? ' ('.$periodLabel.')' : '' }}
                        </p>
                        <p class="text-sm font-bold tabular-nums text-emerald-700 dark:text-emerald-400 mt-0.5">
                            +Rp {{ number_format($netIncome, 0, ',', '.') }}
                        </p>
                    </div>
                    <div>
                        <p class="text-[11px] font-medium text-neutral-600 dark:text-neutral-400">Total Pengeluaran</p>
                        <p class="text-sm font-bold tabular-nums text-rose-700 dark:text-rose-400 mt-0.5">
                            -Rp {{ number_format($netExpense, 0, ',', '.') }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2.5 pt-1">
                <a href="{{ route('attendance.scan') }}"
                   class="flex-1 min-h-12 inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-full text-sm font-bold bg-[#e1a91f] text-[#3f2009] hover:bg-[#d49b15] shadow-sm fpk-tactile">
                    <svg class="w-4 h-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5z"/>
                    </svg>
                    <span>Scan QR Absensi</span>
                </a>

                @if ($openSession)
                    <a href="{{ route('admin.sessions.show', $openSession) }}"
                       class="min-h-12 inline-flex items-center justify-center px-4 rounded-full text-xs font-bold border border-black/10 dark:border-white/15 bg-white/75 dark:bg-white/[0.08] text-[#0a0a0a] dark:text-[#fafafa] fpk-tactile">
                        QR &amp; PIN
                    </a>
                @else
                    <a href="{{ route('admin.sessions.index', ['open' => 1]) }}"
                       class="min-h-12 inline-flex items-center justify-center px-4 rounded-full text-xs font-bold border border-black/10 dark:border-white/15 bg-white/75 dark:bg-white/[0.08] text-[#0a0a0a] dark:text-[#fafafa] fpk-tactile">
                        Buka Sesi
                    </a>
                @endif
            </div>
        </section>

        {{-- 2 Compact summary cards --}}
        <section aria-label="Ringkasan kas pekan ini dan sesi kegiatan" class="grid grid-cols-2 gap-3">
            <a href="{{ $canManageFinance ? route('finance.cash-dues.index') : route('finance.transparency') }}"
               class="fpk-card p-4 space-y-1.5 hover:border-[#e1a91f]/45 fpk-tactile">
                <p class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">Kas Pekan Ini</p>
                @if ($openDuesPeriod)
                    <p class="text-xl font-extrabold tracking-tight tabular-nums text-[#0a0a0a] dark:text-[#fafafa]">
                        {{ $openDuesPeriod->paid_payments_count }}/{{ $activeFpkCount }}
                    </p>
                    <p class="text-[11px] text-neutral-600 dark:text-neutral-400 truncate">
                        {{ $openDuesPeriod->name }}
                    </p>
                @else
                    <p class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">Belum dibuka</p>
                    <p class="text-[11px] text-neutral-600 dark:text-neutral-400">Periode iuran mingguan</p>
                @endif
            </a>

            <a href="{{ route('admin.sessions.index') }}"
               class="fpk-card p-4 space-y-1.5 hover:border-[#e1a91f]/45 fpk-tactile">
                <p class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">Sesi Kegiatan</p>
                <p class="text-xl font-extrabold tracking-tight tabular-nums text-[#0a0a0a] dark:text-[#fafafa]">
                    {{ $stats['sessions'] }} <span class="text-xs font-semibold text-neutral-500 dark:text-neutral-400">sesi</span>
                </p>
                <p class="text-[11px] tabular-nums {{ $stats['open_sessions'] > 0 ? 'font-semibold text-emerald-700 dark:text-emerald-400' : 'text-neutral-600 dark:text-neutral-400' }}">
                    {{ $stats['open_sessions'] > 0 ? $stats['open_sessions'].' sesi sedang dibuka' : $stats['fpk_active'].' pengurus aktif' }}
                </p>
            </a>
        </section>

        @if ($openSession)
            <section class="fpk-card p-4 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 dark:text-emerald-400">
                        <span class="w-2 h-2 rounded-full bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                        <span>Sesi Aktif P{{ $openSession->meeting_number }}</span>
                    </div>
                    <p class="text-sm font-bold text-[#0a0a0a] dark:text-[#fafafa] truncate mt-0.5">{{ $openSession->title }}</p>
                    <p class="text-xs text-neutral-600 dark:text-neutral-400 font-mono tabular-nums mt-0.5">PIN: {{ $openSession->pin_code }}</p>
                </div>
                <a href="{{ route('admin.sessions.show', $openSession) }}" class="fpk-btn-secondary text-xs min-h-10 px-3 shrink-0">
                    Tampilkan
                </a>
            </section>
        @endif

        <section aria-label="Grafik arus kas mobile" class="fpk-card p-4 sm:p-5">
            <x-cashflow-chart :chart="$cashflowChart" id-prefix="mob-admin" />
        </section>

        <section aria-labelledby="mob-admin-sessions-heading" class="fpk-card overflow-hidden">
            <div class="flex items-center justify-between gap-3 px-4 py-3.5 border-b border-[#e5e5e5] dark:border-white/10">
                <h2 id="mob-admin-sessions-heading" class="text-base font-bold tracking-tight text-[#0a0a0a] dark:text-[#fafafa]">
                    Sesi Pertemuan Terbaru
                </h2>
                <a href="{{ route('admin.sessions.index') }}" class="text-xs font-semibold text-[#854d0e] dark:text-[#e1a91f] hover:underline">
                    Semua sesi
                </a>
            </div>
            <div class="divide-y divide-[#e5e5e5] dark:divide-white/10">
                @forelse ($recentSessions->take(4) as $s)
                    <a href="{{ $s->isOpen() ? route('admin.sessions.show', $s) : route('admin.sessions.summary', $s) }}"
                       class="min-h-14 flex items-center gap-3 px-4 py-3 hover:bg-[#f5f5f5] dark:hover:bg-white/[0.03] transition-colors">
                        <div class="w-9 h-9 rounded-xl grid place-items-center text-xs font-bold tabular-nums shrink-0
                                    {{ $s->isOpen()
                                        ? 'bg-[#e1a91f] text-[#3f2009]'
                                        : 'bg-[#f5f5f5] dark:bg-[#161616] text-[#0a0a0a] dark:text-[#fafafa] border border-[#e5e5e5] dark:border-white/10' }}">
                            P{{ $s->meeting_number }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa] truncate">{{ $s->title }}</p>
                            <p class="text-xs text-neutral-600 dark:text-neutral-400 tabular-nums mt-0.5">
                                {{ $s->attendances_count }} hadir/catatan &middot; {{ optional($s->opened_at)->format('d M Y') }}
                            </p>
                        </div>
                        <span class="shrink-0 inline-flex items-center rounded-md border px-2 py-0.5 text-[11px] font-semibold
                            {{ $s->isOpen()
                                ? 'bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-500/12 dark:text-emerald-300 dark:border-emerald-500/30'
                                : 'bg-neutral-100 text-neutral-700 border-neutral-300 dark:bg-white/[0.06] dark:text-neutral-300 dark:border-white/15' }}">
                            {{ $s->isOpen() ? 'Aktif' : 'Selesai' }}
                        </span>
                    </a>
                @empty
                    <div class="px-4 py-8">
                        <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa]">Belum ada sesi pertemuan.</p>
                        <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-1">Buka sesi baru untuk mulai mencatat kehadiran QR.</p>
                    </div>
                @endforelse
            </div>
        </section>

        <x-recent-ledger-card :entries="$recentEntries" heading-id="mob-admin-ledger-heading" />
    </div>

    {{-- DESKTOP LAYOUT (>= lg): Compact KPI Row -> Asymmetric 2-Column Grid --}}
    <div class="hidden lg:block space-y-6 text-left">
        {{-- Compact KPI strip --}}
        <section aria-label="Ringkasan operasional" class="grid grid-cols-4 gap-4">
            <x-stat label="Pengurus Aktif" :value="$stats['fpk_active']" accent="gold" icon="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87M12 12a4 4 0 100-8 4 4 0 000 8z" />
            <x-stat label="Sesi Terbuka" :value="$stats['open_sessions']" accent="emerald" icon="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            <x-stat label="Total Pertemuan" :value="$stats['sessions']" icon="M8 7V3m8 4V3M3 11h18M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
            <x-stat label="Total Kehadiran" :value="$stats['attendances']" icon="M9 17v-6h6v6m-9 4h12a2 2 0 002-2V5a2 2 0 00-2-2H6a2 2 0 00-2 2v14a2 2 0 002 2z" />
        </section>

        {{-- Asymmetric 2-column grid (7 / 5) --}}
        <div class="grid grid-cols-12 gap-6 items-start">
            {{-- Left column: Ikhtisar Keuangan + Bar Chart + Quick Actions --}}
            <div class="col-span-7 space-y-6">
                <section aria-labelledby="desk-finance-heading" class="fpk-liquid-glass rounded-3xl p-6 space-y-6">
                    <div class="flex items-start justify-between gap-4">
                        <div class="space-y-1">
                            <p class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">
                                Saldo Kas Akhir
                            </p>
                            <h2 id="desk-finance-heading" class="sr-only">
                                Ikhtisar Keuangan
                            </h2>
                            <p class="text-3xl xl:text-4xl font-extrabold tracking-tight tabular-nums pt-0.5 {{ $balance < 0 ? 'text-rose-700 dark:text-rose-400' : 'text-[#0a0a0a] dark:text-[#fafafa]' }}">
                                Rp {{ number_format($balance, 0, ',', '.') }}
                            </p>
                            <p class="text-xs text-neutral-600 dark:text-neutral-400">
                                Ikhtisar Keuangan FPK &middot; Saldo Awal + Pemasukan &minus; Pengeluaran
                            </p>
                        </div>

                        <div class="text-right space-y-1 shrink-0">
                            <p class="text-xs font-medium text-neutral-600 dark:text-neutral-400">Mutasi tercatat</p>
                            <p class="text-lg font-bold tabular-nums text-[#0a0a0a] dark:text-[#fafafa]">
                                {{ number_format($entryCount, 0, ',', '.') }}
                            </p>
                            @if ($openDuesPeriod)
                                <p class="text-xs text-neutral-600 dark:text-neutral-400 tabular-nums">
                                    Kas pekan ini: <span class="font-semibold text-[#854d0e] dark:text-[#e1a91f]">{{ $openDuesPeriod->paid_payments_count }}/{{ $activeFpkCount }}</span> lunas
                                </p>
                            @endif
                        </div>
                    </div>

                    <div class="grid {{ $carryOver > 0 ? 'grid-cols-3' : 'grid-cols-2' }} gap-3 p-3.5 fpk-subcard">
                        @if ($carryOver > 0)
                            <div>
                                <p class="text-xs text-neutral-600 dark:text-neutral-400">Saldo Awal (Carry-Over)</p>
                                <p class="mt-0.5 text-base font-bold tabular-nums text-[#0a0a0a] dark:text-[#fafafa]">
                                    Rp {{ number_format($carryOver, 0, ',', '.') }}
                                </p>
                            </div>
                        @endif
                        <div>
                            <p class="text-xs text-neutral-600 dark:text-neutral-400">
                                Pemasukan Kas{{ $periodLabel ? ' ('.$periodLabel.')' : '' }}
                            </p>
                            <p class="mt-0.5 text-base font-bold tabular-nums text-emerald-700 dark:text-emerald-400">
                                +Rp {{ number_format($netIncome, 0, ',', '.') }}
                            </p>
                        </div>
                        <div>
                            <p class="text-xs text-neutral-600 dark:text-neutral-400">Total Pengeluaran</p>
                            <p class="mt-0.5 text-base font-bold tabular-nums text-rose-700 dark:text-rose-400">
                                -Rp {{ number_format($netExpense, 0, ',', '.') }}
                            </p>
                        </div>
                    </div>

                    <x-cashflow-chart :chart="$cashflowChart" id-prefix="desk-admin" />

                    {{-- Quick Actions --}}
                    <div class="pt-4 border-t border-[#e5e5e5] dark:border-white/10 flex flex-wrap items-center gap-2.5">
                        @if ($openSession)
                            <a href="{{ route('admin.sessions.show', $openSession) }}" class="fpk-btn-primary">
                                Tampilkan QR &amp; PIN
                            </a>
                        @else
                            <a href="{{ route('admin.sessions.index', ['open' => 1]) }}" class="fpk-btn-primary">
                                Buat Sesi &amp; Generate Kode
                            </a>
                        @endif

                        @if ($canManageFinance)
                            <a href="{{ route('finance.entries.index') }}" class="fpk-btn-secondary">
                                Kelola Buku Besar
                            </a>
                            <a href="{{ route('finance.cash-dues.index') }}" class="fpk-btn-secondary">
                                Checklist Kas Mingguan
                            </a>
                        @else
                            <a href="{{ route('finance.transparency') }}" class="fpk-btn-secondary">
                                Transparansi Kas
                            </a>
                            <a href="{{ route('finance.reports.index') }}" class="fpk-btn-secondary">
                                Laporan &amp; LPJ Kas
                            </a>
                        @endif

                        <a href="{{ route('attendance.scan') }}" class="fpk-btn-secondary">
                            Scan QR Absensi
                        </a>

                        @if ($canManageUsers)
                            <a href="{{ route('admin.fpk-members.index') }}" class="fpk-btn-secondary">
                                Pengurus &amp; Akun
                            </a>
                        @endif
                    </div>
                </section>
            </div>

            {{-- Right column: Sesi Pertemuan Terbaru + Mutasi Buku Besar Terbaru --}}
            <div class="col-span-5 space-y-6">
                <section aria-labelledby="desk-recent-sessions-heading" class="fpk-card overflow-hidden">
                    <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-[#e5e5e5] dark:border-white/10">
                        <h2 id="desk-recent-sessions-heading" class="text-base font-bold tracking-tight text-[#0a0a0a] dark:text-[#fafafa]">
                            Sesi Pertemuan Terbaru
                        </h2>
                        <a href="{{ route('admin.sessions.index') }}" class="min-h-10 inline-flex items-center px-1 text-xs font-semibold text-[#854d0e] dark:text-[#e1a91f] hover:underline">
                            Kelola sesi
                        </a>
                    </div>

                    @if ($openSession)
                        <div class="px-5 py-3.5 bg-emerald-50/70 dark:bg-emerald-500/[0.08] border-b border-emerald-200 dark:border-emerald-500/20 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-800 dark:text-emerald-300">
                                    <span class="w-2 h-2 rounded-full bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                                    <span>Sedang Dibuka &middot; P{{ $openSession->meeting_number }}</span>
                                </div>
                                <p class="text-xs text-neutral-700 dark:text-neutral-300 font-mono tabular-nums mt-0.5">
                                    PIN: <strong class="text-[#0a0a0a] dark:text-[#fafafa]">{{ $openSession->pin_code }}</strong>
                                </p>
                            </div>
                            <a href="{{ route('admin.sessions.show', $openSession) }}" class="text-xs font-semibold text-emerald-800 dark:text-emerald-300 hover:underline shrink-0">
                                Buka QR
                            </a>
                        </div>
                    @endif

                    <div class="divide-y divide-[#e5e5e5] dark:divide-white/10">
                        @forelse ($recentSessions->take(5) as $s)
                            <a href="{{ $s->isOpen() ? route('admin.sessions.show', $s) : route('admin.sessions.summary', $s) }}"
                               class="min-h-16 flex items-center gap-3.5 px-5 py-3.5 hover:bg-[#f5f5f5] dark:hover:bg-white/[0.03] transition-colors">
                                <div class="w-10 h-10 rounded-xl grid place-items-center text-xs font-bold tabular-nums shrink-0
                                            {{ $s->isOpen()
                                                ? 'bg-[#e1a91f] text-[#3f2009]'
                                                : 'bg-[#f5f5f5] dark:bg-[#161616] text-[#0a0a0a] dark:text-[#fafafa] border border-[#e5e5e5] dark:border-white/10' }}">
                                    P{{ $s->meeting_number }}
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa] truncate">{{ $s->title }}</p>
                                    <p class="text-xs text-neutral-600 dark:text-neutral-400 tabular-nums mt-0.5">
                                        {{ $s->attendances_count }} catatan &middot; {{ optional($s->opened_at)->format('d M Y') }}
                                    </p>
                                </div>
                                <span class="shrink-0 inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-semibold
                                    {{ $s->isOpen()
                                        ? 'bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-500/12 dark:text-emerald-300 dark:border-emerald-500/30'
                                        : 'bg-neutral-100 text-neutral-700 border-neutral-300 dark:bg-white/[0.06] dark:text-neutral-300 dark:border-white/15' }}">
                                    {{ $s->isOpen() ? 'Aktif' : 'Ditutup' }}
                                </span>
                            </a>
                        @empty
                            <div class="px-5 py-8 text-left space-y-1.5">
                                <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa]">Belum ada sesi pertemuan.</p>
                                <p class="text-xs text-neutral-600 dark:text-neutral-400">
                                    Klik Buat Sesi &amp; Generate Kode untuk membuka absensi pertemuan pertama.
                                </p>
                            </div>
                        @endforelse
                    </div>
                </section>

                <x-recent-ledger-card :entries="$recentEntries" heading-id="desk-admin-ledger-heading" />
            </div>
        </div>
    </div>
@endsection
