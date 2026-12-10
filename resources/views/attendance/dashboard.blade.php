@extends('layouts.app')

@section('title', 'Dashboard Absensi')
@section('heading', 'Halo, '.auth()->user()->name)
@section('subheading', 'Pantau saldo kas, sesi pertemuan terbaru, dan absensi QR FPK')

@section('content')
    @php
        $hasOpenSession = $openSessions->isNotEmpty();
        $balance = (int) ($financeSummary['current_balance'] ?? 0);
        $carryOver = (int) ($financeSummary['carry_over_balance'] ?? 0);
        $netIncome = (int) ($financeSummary['net_income'] ?? 0);
        $netExpense = (int) ($financeSummary['net_expense'] ?? 0);
        $periodLabel = $financeSummary['operational_period_label'] ?? null;
        $entryCount = (int) ($financeSummary['entry_count'] ?? 0);
        $canManageFinance = auth()->user()->canManageFinance();
    @endphp

    {{-- MOBILE LAYOUT (< lg): Hero Liquid Glass -> 2 Compact Cards -> Chart -> Kehadiran & Mutasi --}}
    <div class="lg:hidden space-y-5 text-left">
        <section aria-labelledby="mob-att-balance-heading" class="fpk-liquid-glass rounded-3xl p-5 space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div class="space-y-1">
                    <p class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">Saldo Kas Akhir</p>
                    <h2 id="mob-att-balance-heading" class="sr-only">Ringkasan Saldo Kas FPK</h2>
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

            <a href="{{ route('attendance.scan') }}"
               class="w-full min-h-12 inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-full text-sm font-bold bg-[#e1a91f] text-[#3f2009] hover:bg-[#d49b15] shadow-sm fpk-tactile">
                <svg class="w-4 h-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5z"/>
                </svg>
                <span>Scan QR Absensi</span>
            </a>
        </section>

        {{-- 2 Compact cards: Kas Pekan Ini & Sesi Kegiatan --}}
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
                    <p class="text-[11px] text-neutral-600 dark:text-neutral-400">Periode kas mingguan</p>
                @endif
            </a>

            <a href="{{ route('attendance.recap') }}"
               class="fpk-card p-4 space-y-1.5 hover:border-[#e1a91f]/45 fpk-tactile">
                <p class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">Sesi Kegiatan</p>
                <p class="text-xl font-extrabold tracking-tight tabular-nums text-[#0a0a0a] dark:text-[#fafafa]">
                    {{ $totalSessionsCount }} <span class="text-xs font-semibold text-neutral-500 dark:text-neutral-400">sesi</span>
                </p>
                <p class="text-[11px] tabular-nums {{ $hasOpenSession ? 'font-semibold text-emerald-700 dark:text-emerald-400' : 'text-neutral-600 dark:text-neutral-400' }}">
                    {{ $hasOpenSession ? $openSessions->count().' sedang dibuka' : $stats['hadir'].' kali hadir' }}
                </p>
            </a>
        </section>

        @if ($hasOpenSession)
            <section aria-labelledby="mob-open-sessions-heading" class="fpk-card overflow-hidden">
                <div class="flex items-center gap-2 px-4 py-3 border-b border-[#e5e5e5] dark:border-white/10">
                    <span class="w-2 h-2 rounded-full bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                    <h2 id="mob-open-sessions-heading" class="text-sm font-bold text-[#0a0a0a] dark:text-[#fafafa]">
                        Sesi Absensi Sedang Dibuka
                    </h2>
                </div>
                <div class="p-4 space-y-3">
                    @foreach ($openSessions as $s)
                        @php $myAtt = $myOpenAttendances->get($s->id); @endphp
                        <div class="fpk-subcard p-3.5 space-y-3" x-data="{ izinOpen: false }">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-[#0a0a0a] dark:text-[#fafafa] truncate">
                                        P{{ $s->meeting_number }} &middot; {{ $s->title }}
                                    </p>
                                    <p class="text-xs text-neutral-600 dark:text-neutral-400 tabular-nums mt-0.5">
                                        Dibuka {{ optional($s->opened_at)->format('d M Y H:i') }}
                                    </p>
                                </div>
                                @if ($myAtt)
                                    <x-status :status="$myAtt->status" />
                                @endif
                            </div>

                            @if (! $myAtt)
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('attendance.scan', ['s' => $s->id]) }}" class="fpk-btn-primary text-xs min-h-10 flex-1">
                                        Scan QR / PIN
                                    </a>
                                    <button type="button" @click="izinOpen = !izinOpen" :aria-expanded="izinOpen.toString()" class="fpk-btn-secondary text-xs min-h-10">
                                        Ajukan Izin
                                    </button>
                                </div>

                                <form x-show="izinOpen" x-cloak method="POST" action="{{ route('attendance.permission', $s) }}" class="flex flex-col gap-2 pt-2 border-t border-[#e5e5e5] dark:border-white/10">
                                    @csrf
                                    <label for="mob-izin-{{ $s->id }}" class="sr-only">Alasan izin pertemuan {{ $s->meeting_number }}</label>
                                    <input id="mob-izin-{{ $s->id }}" type="text" name="note" required maxlength="255" placeholder="Tulis alasan berhalangan hadir..." class="fpk-input w-full">
                                    <button type="submit" class="fpk-btn-secondary w-full">Kirim Izin</button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <section aria-label="Grafik arus kas mobile" class="fpk-card p-4 sm:p-5">
            <x-cashflow-chart :chart="$cashflowChart" id-prefix="mob-att" />
        </section>

        <section aria-labelledby="mob-recent-att-heading" class="fpk-card overflow-hidden">
            <div class="flex items-center justify-between gap-3 px-4 py-3.5 border-b border-[#e5e5e5] dark:border-white/10">
                <h2 id="mob-recent-att-heading" class="text-base font-bold tracking-tight text-[#0a0a0a] dark:text-[#fafafa]">
                    Kehadiran Terbaru
                </h2>
                <a href="{{ route('attendance.history') }}" class="text-xs font-semibold text-[#854d0e] dark:text-[#e1a91f] hover:underline">
                    Riwayat saya
                </a>
            </div>
            <div class="divide-y divide-[#e5e5e5] dark:divide-white/10">
                @forelse ($recent->take(4) as $att)
                    <a href="{{ route('attendance.sessions.summary', $att->session) }}"
                       class="min-h-14 flex items-center gap-3 px-4 py-3 hover:bg-[#f5f5f5] dark:hover:bg-white/[0.03] transition-colors">
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa] truncate">
                                P{{ $att->session->meeting_number }} &middot; {{ $att->session->title }}
                            </p>
                            <p class="text-xs text-neutral-600 dark:text-neutral-400 tabular-nums mt-0.5">
                                {{ optional($att->session->opened_at)->format('d M Y H:i') }}
                            </p>
                        </div>
                        <x-status :status="$att->status" />
                    </a>
                @empty
                    <p class="px-4 py-8 text-sm text-neutral-600 dark:text-neutral-400">
                        Belum ada catatan kehadiran. Gunakan tombol Scan QR Absensi saat sesi pertemuan dibuka.
                    </p>
                @endforelse
            </div>
        </section>

        <x-recent-ledger-card :entries="$recentEntries" heading-id="mob-att-ledger-heading" />
    </div>

    {{-- DESKTOP LAYOUT (>= lg): Compact KPI Row -> Asymmetric 2-Column Grid --}}
    <div class="hidden lg:block space-y-6 text-left">
        <section aria-label="Ringkasan kehadiran saya" class="grid grid-cols-4 gap-4">
            <x-stat label="Hadir" :value="$stats['hadir']" accent="emerald" icon="M20 6L9 17l-5-5" />
            <x-stat label="Terlambat" :value="$stats['terlambat']" accent="amber" icon="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            <x-stat label="Izin" :value="$stats['izin']" accent="blue" icon="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            <x-stat label="Alfa" :value="$stats['alfa']" accent="rose" icon="M6 18L18 6M6 6l12 12" />
        </section>

        <div class="grid grid-cols-12 gap-6 items-start">
            {{-- Left column: Ikhtisar Keuangan + Chart + Quick Actions --}}
            <div class="col-span-7 space-y-6">
                <section aria-labelledby="desk-att-finance-heading" class="fpk-liquid-glass rounded-3xl p-6 space-y-6">
                    <div class="flex items-start justify-between gap-4">
                        <div class="space-y-1">
                            <p class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">
                                Saldo Kas Akhir
                            </p>
                            <h2 id="desk-att-finance-heading" class="sr-only">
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

                    <x-cashflow-chart :chart="$cashflowChart" id-prefix="desk-att" />

                    <div class="pt-4 border-t border-[#e5e5e5] dark:border-white/10 flex flex-wrap items-center gap-2.5">
                        @if ($canManageFinance)
                            <a href="{{ route('finance.entries.index') }}" class="fpk-btn-primary">
                                Kelola Buku Besar
                            </a>
                            <a href="{{ route('finance.cash-dues.index') }}" class="fpk-btn-secondary">
                                Checklist Kas Mingguan
                            </a>
                            <a href="{{ route('attendance.scan') }}" class="fpk-btn-secondary">
                                Scan QR Absensi
                            </a>
                            <a href="{{ route('finance.transparency') }}" class="fpk-btn-secondary">
                                Transparansi Kas
                            </a>
                        @else
                            <a href="{{ route('attendance.scan') }}" class="fpk-btn-primary">
                                Scan QR Absensi
                            </a>
                            <a href="{{ route('finance.transparency') }}" class="fpk-btn-secondary">
                                Lihat Transparansi Kas
                            </a>
                            <a href="{{ route('finance.reports.index') }}" class="fpk-btn-secondary">
                                Laporan &amp; LPJ Kas
                            </a>
                        @endif
                    </div>
                </section>
            </div>

            {{-- Right column: Sesi Pertemuan Terbaru + Mutasi Buku Besar Terbaru --}}
            <div class="col-span-5 space-y-6">
                <section aria-labelledby="desk-att-sessions-heading" class="fpk-card overflow-hidden">
                    <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-[#e5e5e5] dark:border-white/10">
                        <h2 id="desk-att-sessions-heading" class="text-base font-bold tracking-tight text-[#0a0a0a] dark:text-[#fafafa]">
                            Sesi Pertemuan Terbaru
                        </h2>
                        <a href="{{ route('attendance.recap') }}" class="min-h-10 inline-flex items-center px-1 text-xs font-semibold text-[#854d0e] dark:text-[#e1a91f] hover:underline">
                            Lihat rekap
                        </a>
                    </div>

                    @if ($hasOpenSession)
                        <div class="p-4 space-y-3 bg-emerald-50/60 dark:bg-emerald-500/[0.06] border-b border-emerald-200 dark:border-emerald-500/20">
                            @foreach ($openSessions as $s)
                                @php $myAtt = $myOpenAttendances->get($s->id); @endphp
                                <div class="space-y-2.5" x-data="{ izinOpen: false }">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <div class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-800 dark:text-emerald-300">
                                                <span class="w-2 h-2 rounded-full bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                                                <span>Sedang Dibuka &middot; P{{ $s->meeting_number }}</span>
                                            </div>
                                            <p class="text-sm font-bold text-[#0a0a0a] dark:text-[#fafafa] truncate mt-0.5">{{ $s->title }}</p>
                                            <p class="text-xs text-neutral-600 dark:text-neutral-400 tabular-nums mt-0.5">
                                                Batas telat {{ $s->late_after_minutes }} menit
                                            </p>
                                        </div>
                                        @if ($myAtt)
                                            <x-status :status="$myAtt->status" />
                                        @endif
                                    </div>

                                    @if (! $myAtt)
                                        <div class="flex flex-wrap items-center gap-2">
                                            <a href="{{ route('attendance.scan', ['s' => $s->id]) }}" class="fpk-btn-primary text-xs min-h-10 px-3.5">
                                                Scan QR / PIN
                                            </a>
                                            <button type="button" @click="izinOpen = !izinOpen" :aria-expanded="izinOpen.toString()" class="fpk-btn-secondary text-xs min-h-10 px-3.5">
                                                Ajukan Izin
                                            </button>
                                        </div>
                                        <form x-show="izinOpen" x-cloak method="POST" action="{{ route('attendance.permission', $s) }}" class="flex gap-2 pt-2 border-t border-emerald-200 dark:border-emerald-500/20">
                                            @csrf
                                            <label for="desk-izin-{{ $s->id }}" class="sr-only">Alasan izin pertemuan {{ $s->meeting_number }}</label>
                                            <input id="desk-izin-{{ $s->id }}" type="text" name="note" required maxlength="255" placeholder="Alasan berhalangan hadir..." class="fpk-input flex-1 min-h-10">
                                            <button type="submit" class="fpk-btn-secondary text-xs min-h-10 shrink-0">Kirim</button>
                                        </form>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="divide-y divide-[#e5e5e5] dark:divide-white/10">
                        @forelse ($recent->take(4) as $att)
                            <a href="{{ route('attendance.sessions.summary', $att->session) }}"
                               class="min-h-16 flex items-center gap-3 px-5 py-3.5 hover:bg-[#f5f5f5] dark:hover:bg-white/[0.03] transition-colors">
                                <div class="w-9 h-9 rounded-xl grid place-items-center text-xs font-bold tabular-nums shrink-0 bg-[#f5f5f5] dark:bg-[#161616] text-[#0a0a0a] dark:text-[#fafafa] border border-[#e5e5e5] dark:border-white/10">
                                    P{{ $att->session->meeting_number }}
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa] truncate">
                                        {{ $att->session->title }}
                                    </p>
                                    <p class="text-xs text-neutral-600 dark:text-neutral-400 tabular-nums mt-0.5">
                                        {{ optional($att->session->opened_at)->format('d M Y H:i') }}
                                    </p>
                                </div>
                                <x-status :status="$att->status" />
                            </a>
                        @empty
                            @forelse ($recentSessions->take(4) as $s)
                                <a href="{{ route('attendance.sessions.summary', $s) }}"
                                   class="min-h-16 flex items-center gap-3 px-5 py-3.5 hover:bg-[#f5f5f5] dark:hover:bg-white/[0.03] transition-colors">
                                    <div class="w-9 h-9 rounded-xl grid place-items-center text-xs font-bold tabular-nums shrink-0 bg-[#f5f5f5] dark:bg-[#161616] text-[#0a0a0a] dark:text-[#fafafa] border border-[#e5e5e5] dark:border-white/10">
                                        P{{ $s->meeting_number }}
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa] truncate">{{ $s->title }}</p>
                                        <p class="text-xs text-neutral-600 dark:text-neutral-400 tabular-nums mt-0.5">
                                            {{ optional($s->opened_at)->format('d M Y') }} &middot; {{ $s->attendances_count }} hadir
                                        </p>
                                    </div>
                                </a>
                            @empty
                                <div class="px-5 py-8 text-left space-y-1.5">
                                    <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa]">Belum ada sesi pertemuan.</p>
                                    <p class="text-xs text-neutral-600 dark:text-neutral-400">
                                        Catatan kehadiranmu akan tampil di sini setelah mengikuti pertemuan pertama.
                                    </p>
                                </div>
                            @endforelse
                        @endforelse
                    </div>
                </section>

                <x-recent-ledger-card :entries="$recentEntries" heading-id="desk-att-ledger-heading" />
            </div>
        </div>
    </div>
@endsection
