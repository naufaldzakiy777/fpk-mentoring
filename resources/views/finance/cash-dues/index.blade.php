@extends('layouts.app')

@section('title', 'Kas Mingguan FPK')
@section('heading', 'Kas Mingguan')
@section('subheading', 'Periode iuran wajib mingguan Rp 3.000 per anggota aktif FPK')

@section('content')
@include('finance.partials.subnav')

@php
    $canManage = auth()->user()?->canManageFinance() === true;
    $defaultAmount = \App\Models\CashDuesPeriod::DEFAULT_AMOUNT;
    $matrixFilterCount = collect(['generation', 'dues_status', 'member_search'])
        ->filter(fn ($k) => request()->filled($k))->count();
@endphp

<div x-data="{
        showCreate: @js($errors->hasAny(['name', 'period_date', 'due_date', 'amount', 'notes'])),
        submitting: false
     }"
     class="space-y-6">

    <section class="fpk-liquid-glass rounded-3xl p-5 sm:p-6 fpk-enter">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="grid sm:grid-cols-3 gap-4 sm:gap-8 text-left">
                <div>
                    <p class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">Anggota Aktif FPK</p>
                    <p class="mt-1 text-2xl font-extrabold tabular-nums text-[#0a0a0a] dark:text-[#fafafa]">{{ number_format($activeMembersCount, 0, ',', '.') }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">Tarif Kas Standar</p>
                    <p class="mt-1 text-2xl font-extrabold tabular-nums text-emerald-700 dark:text-emerald-400">
                        Rp {{ number_format($defaultAmount, 0, ',', '.') }}
                    </p>
                </div>
                <div>
                    <p class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">Target per Pekan</p>
                    <p class="mt-1 text-2xl font-extrabold tabular-nums text-[#0a0a0a] dark:text-[#fafafa]">
                        Rp {{ number_format($activeMembersCount * $defaultAmount, 0, ',', '.') }}
                    </p>
                </div>
            </div>

            @if ($canManage)
                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <button type="button"
                            @click="$dispatch('open-import-xlsx')"
                            data-open-import-xlsx
                            class="fpk-btn-secondary shrink-0">
                        <svg class="w-4 h-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M16 8l-4-4m0 0L8 8m4-4v12"/>
                        </svg>
                        <span>Import Excel (.xlsx)</span>
                    </button>
                    <button type="button"
                            @click="showCreate = !showCreate"
                            :aria-expanded="showCreate.toString()"
                            aria-controls="create-period-panel"
                            class="fpk-btn-primary shrink-0">
                        <svg class="w-4 h-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span x-text="showCreate ? 'Tutup Form Periode' : 'Buat Periode Kas'">Buat Periode Kas</span>
                    </button>
                </div>
            @endif
        </div>
    </section>

    @if ($canManage)
        <section id="create-period-panel"
                 x-show="showCreate"
                 x-cloak
                 aria-labelledby="create-period-heading"
                 class="fpk-card p-5 sm:p-6">
            <h2 id="create-period-heading" class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa] mb-4 text-left">
                Buat Periode Kas Mingguan Baru
            </h2>

            <form method="POST" action="{{ route('finance.cash-dues.store') }}" @submit="submitting = true" class="space-y-4 text-left">
                @csrf
                <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="lg:col-span-2">
                        <label for="period-name" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">
                            Nama Periode <span aria-hidden="true" class="text-rose-700 dark:text-rose-400">*</span>
                        </label>
                        <input id="period-name" type="text" name="name" value="{{ old('name') }}" required minlength="3" maxlength="120"
                               placeholder="Contoh: Kas Minggu Ke-1 Desember 2026"
                               class="fpk-input w-full">
                    </div>
                    <div>
                        <label for="period-date" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">
                            Tanggal Periode <span aria-hidden="true" class="text-rose-700 dark:text-rose-400">*</span>
                        </label>
                        <input id="period-date" type="date" name="period_date" value="{{ old('period_date', now()->toDateString()) }}" required
                               class="fpk-input w-full tabular-nums">
                    </div>
                    <div>
                        <label for="period-amount" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">
                            Nominal per Anggota (Rp) <span aria-hidden="true" class="text-rose-700 dark:text-rose-400">*</span>
                        </label>
                        <input id="period-amount" type="number" name="amount" inputmode="numeric" min="1" step="1"
                               value="{{ old('amount', $defaultAmount) }}" required
                               class="fpk-input w-full tabular-nums">
                    </div>
                </div>

                <div class="grid md:grid-cols-3 gap-4">
                    <div>
                        <label for="period-due-date" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">
                            Jatuh Tempo (Opsional)
                        </label>
                        <input id="period-due-date" type="date" name="due_date" value="{{ old('due_date') }}"
                               class="fpk-input w-full tabular-nums">
                    </div>
                    <div class="md:col-span-2">
                        <label for="period-notes" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">
                            Catatan Periode (Opsional)
                        </label>
                        <input id="period-notes" type="text" name="notes" value="{{ old('notes') }}" maxlength="500"
                               placeholder="Catatan tambahan untuk periode kas ini"
                               class="fpk-input w-full">
                    </div>
                </div>

                <div class="flex justify-end gap-2.5 pt-2">
                    <button type="button" @click="showCreate = false" class="fpk-btn-secondary">
                        Batal
                    </button>
                    <button type="submit" :disabled="submitting" class="fpk-btn-primary">
                        <span x-text="submitting ? 'Membuat...' : 'Simpan Periode Kas'">Simpan Periode Kas</span>
                    </button>
                </div>
            </form>
        </section>
    @endif

    <section aria-labelledby="periods-list-title" class="fpk-card overflow-hidden fpk-enter" style="--enter-delay: 70ms">
        <div class="p-5 sm:p-6 border-b border-[#e5e5e5] dark:border-white/10 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
            <div class="text-left">
                <h2 id="periods-list-title" class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">Daftar Periode Kas Mingguan</h2>
                <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">Buka salah satu periode untuk mengelola atau memantau checklist pelunasan khusus anggota aktif.</p>
            </div>

            <search>
                <form method="GET" action="{{ route('finance.cash-dues.index') }}" class="flex items-end gap-2 text-left">
                    <div>
                        <label for="filter-period-status" class="block text-xs font-semibold mb-1 text-neutral-700 dark:text-neutral-300">Status</label>
                        <select id="filter-period-status" name="status" class="fpk-input">
                            <option value="">Semua Status</option>
                            <option value="open" @selected(request('status') === 'open')>Terbuka</option>
                            <option value="closed" @selected(request('status') === 'closed')>Ditutup</option>
                        </select>
                    </div>
                    <button type="submit" class="fpk-btn-secondary">
                        Filter
                    </button>
                </form>
            </search>
        </div>

        {{-- Mobile period cards (< md) --}}
        <div class="md:hidden divide-y divide-black/[0.08] dark:divide-white/10 text-left">
            @forelse ($periods as $period)
                @php
                    $paidCount = (int) $period->paid_payments_count;
                    $collected = (int) ($period->paid_payments_sum_amount ?? 0);
                    $pct = $activeMembersCount > 0 ? min(100, (int) round(($paidCount / $activeMembersCount) * 100)) : 0;
                @endphp
                <article class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-[#0a0a0a] dark:text-[#fafafa]">{{ $period->name }}</p>
                            <p class="text-xs text-neutral-600 dark:text-neutral-400 tabular-nums mt-0.5">
                                {{ $period->period_date?->format('d M Y') }} &middot; Tarif Rp {{ number_format($period->amount, 0, ',', '.') }}
                            </p>
                            @if ($period->notes)
                                <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">{{ $period->notes }}</p>
                            @endif
                        </div>
                        @if ($period->isOpen())
                            <span class="shrink-0 inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-semibold bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-500/12 dark:text-emerald-300 dark:border-emerald-500/30">
                                Terbuka
                            </span>
                        @else
                            <span class="shrink-0 inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-semibold bg-amber-50 text-amber-900 border-amber-300 dark:bg-[#e1a91f]/15 dark:text-[#e1a91f] dark:border-[#e1a91f]/35">
                                Ditutup
                            </span>
                        @endif
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between text-xs tabular-nums">
                            <span class="font-semibold text-[#0a0a0a] dark:text-[#fafafa]">{{ $paidCount }}/{{ $activeMembersCount }} anggota ({{ $pct }}%)</span>
                            <span class="font-bold text-emerald-700 dark:text-emerald-400">Rp {{ number_format($collected, 0, ',', '.') }}</span>
                        </div>
                        <div class="h-2 rounded-full bg-black/[0.06] dark:bg-white/10 overflow-hidden">
                            <div class="h-full rounded-full bg-emerald-600 dark:bg-emerald-400" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>

                    <a href="{{ route('finance.cash-dues.show', $period) }}" class="fpk-btn-secondary w-full !text-xs">
                        Buka Checklist
                    </a>
                </article>
            @empty
                <div class="p-5 space-y-1">
                    <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa]">Belum ada periode kas mingguan.</p>
                    <p class="text-xs text-neutral-600 dark:text-neutral-400">Buat periode baru untuk mulai mencatat iuran mingguan anggota.</p>
                </div>
            @endforelse
        </div>

        <div tabindex="0" role="region" aria-labelledby="periods-list-title" class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead>
                    <tr class="fpk-table-head">
                        <th scope="col" class="px-5 py-3.5">Periode</th>
                        <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Tanggal</th>
                        <th scope="col" class="px-5 py-3.5 text-right whitespace-nowrap">Tarif</th>
                        <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Progres Lunas</th>
                        <th scope="col" class="px-5 py-3.5 text-right whitespace-nowrap">Terkumpul (Rp)</th>
                        <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Status</th>
                        <th scope="col" class="px-5 py-3.5 text-right whitespace-nowrap">Checklist</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e5e5e5] dark:divide-white/10">
                    @forelse ($periods as $period)
                        @php
                            $paidCount = (int) $period->paid_payments_count;
                            $collected = (int) ($period->paid_payments_sum_amount ?? 0);
                            $pct = $activeMembersCount > 0 ? min(100, (int) round(($paidCount / $activeMembersCount) * 100)) : 0;
                        @endphp
                        <tr class="hover:bg-[#f5f5f5]/80 dark:hover:bg-white/[0.03] transition-colors">
                            <td class="px-5 py-3.5 min-w-52">
                                <p class="font-semibold text-[#0a0a0a] dark:text-[#fafafa]">{{ $period->name }}</p>
                                @if ($period->notes)
                                    <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">{{ $period->notes }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap tabular-nums text-neutral-700 dark:text-neutral-300">
                                <p>{{ $period->period_date?->format('d M Y') }}</p>
                                @if ($period->due_date)
                                    <p class="text-xs text-neutral-600 dark:text-neutral-400">Tempo: {{ $period->due_date->format('d M Y') }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap font-semibold tabular-nums text-[#0a0a0a] dark:text-[#fafafa]">
                                Rp {{ number_format($period->amount, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-3.5 min-w-44">
                                <div class="flex items-center justify-between text-xs mb-1">
                                    <span class="font-semibold tabular-nums text-[#0a0a0a] dark:text-[#fafafa]">{{ $paidCount }}/{{ $activeMembersCount }} anggota</span>
                                    <span class="tabular-nums text-neutral-600 dark:text-neutral-400">{{ $pct }}%</span>
                                </div>
                                <div class="h-2 rounded-full bg-[#f5f5f5] dark:bg-white/10 overflow-hidden">
                                    <div class="h-full rounded-full bg-emerald-600 dark:bg-emerald-400" style="width: {{ $pct }}%"></div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap font-bold tabular-nums text-emerald-700 dark:text-emerald-400">
                                Rp {{ number_format($collected, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if ($period->isOpen())
                                    <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-semibold bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-500/12 dark:text-emerald-300 dark:border-emerald-500/30">
                                        Terbuka
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-semibold bg-amber-50 text-amber-900 border-amber-300 dark:bg-[#e1a91f]/15 dark:text-[#e1a91f] dark:border-[#e1a91f]/35">
                                        Ditutup
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <a href="{{ route('finance.cash-dues.show', $period) }}"
                                   class="fpk-btn-secondary !px-4 !py-2 !text-xs">
                                    Buka Checklist
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-left">
                                <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa]">Belum ada periode kas mingguan.</p>
                                <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-1">
                                    @if ($canManage)
                                        Klik tombol Buat Periode Kas di atas untuk membuka pekan kas <span class="tabular-nums">Rp {{ number_format($defaultAmount, 0, ',', '.') }}</span>.
                                    @else
                                        Periode kas mingguan akan tampil di sini setelah dibuat oleh bendahara.
                                    @endif
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($periods->hasPages())
            <div class="px-5 py-4 border-t border-[#e5e5e5] dark:border-white/10">
                {{ $periods->links() }}
            </div>
        @endif
    </section>

    <section aria-labelledby="cash-dues-matrix-title" class="fpk-card overflow-hidden fpk-enter" style="--enter-delay: 110ms">
        <div class="p-5 sm:p-6 border-b border-[#e5e5e5] dark:border-white/10 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-left">
                <div>
                    <h2 id="cash-dues-matrix-title" class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">
                        Matriks Kas Mingguan per Bulan (<span class="tabular-nums">Rp {{ number_format($defaultAmount, 0, ',', '.') }}</span> / pekan)
                    </h2>
                    <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">
                        Pengelompokan otomatis per bulan (Pekan 1–4) beserta jumlah pekan lunas, nominal terbayar, dan total tunggakan per anggota.
                    </p>
                </div>
                <p class="text-xs font-semibold tabular-nums text-neutral-600 dark:text-neutral-400 shrink-0">
                    {{ $matrixRows->count() }} anggota &middot; {{ $matrixPeriods->count() }} periode
                </p>
            </div>

            <search>
                <x-collapsible-filter id="cash-dues-matrix-filter"
                                      label="Filter Matriks Kas"
                                      :active-count="$matrixFilterCount"
                                      :reset-url="route('finance.cash-dues.index', request()->only(['status']))">
                    <form method="GET" action="{{ route('finance.cash-dues.index') }}" class="grid sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end text-left">
                        @if (request()->filled('status'))
                            <input type="hidden" name="status" value="{{ request('status') }}">
                        @endif

                        <div class="lg:col-span-2">
                            <label for="dues-matrix-search" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Cari Anggota</label>
                            <input id="dues-matrix-search" type="search" name="member_search" value="{{ request('member_search') }}"
                                   placeholder="Nama, jabatan, atau divisi"
                                   class="fpk-input w-full">
                        </div>

                        <div>
                            <label for="dues-matrix-generation" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Generasi</label>
                            <select id="dues-matrix-generation" name="generation" class="fpk-input w-full">
                                <option value="">Semua Generasi</option>
                                @foreach ($generations as $gen)
                                    <option value="{{ $gen }}" @selected((string) request('generation') === (string) $gen)>Generasi {{ $gen }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="dues-matrix-status" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Status Pelunasan</label>
                            <select id="dues-matrix-status" name="dues_status" class="fpk-input w-full">
                                <option value="">Semua Status</option>
                                <option value="complete" @selected(request('dues_status') === 'complete')>Lunas Semua Pekan</option>
                                <option value="arrears" @selected(request('dues_status') === 'arrears')>Ada Belum Bayar</option>
                            </select>
                        </div>

                        <div class="flex gap-2">
                            <button type="submit" class="fpk-btn-secondary flex-1">
                                Filter Matriks
                            </button>
                            @if ($matrixFilterCount > 0)
                                <a href="{{ route('finance.cash-dues.index', request()->only(['status'])) }}"
                                   class="fpk-btn-secondary">
                                    Reset
                                </a>
                            @endif
                        </div>
                    </form>
                </x-collapsible-filter>
            </search>
        </div>

        @include('finance.partials.cash-dues-matrix', [
            'periodGroups' => $periodGroups,
            'periods' => $matrixPeriods,
            'matrixRows' => $matrixRows,
            'defaultDuesAmount' => $defaultAmount,
            'titleId' => 'cash-dues-matrix-title',
        ])
    </section>
</div>

@include('finance.partials.import-xlsx-modal')
@endsection
