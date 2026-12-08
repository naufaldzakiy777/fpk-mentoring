@extends('layouts.app')

@section('title', 'Laporan & LPJ Keuangan')
@section('heading', 'Laporan & LPJ Keuangan')
@section('subheading', 'Rekapitulasi kas per periode, rincian kategori, dan ekspor CSV LPJ')

@section('content')
@include('finance.partials.subnav')

@php
    $reportFilterCount = collect(['date_from', 'date_to', 'type', 'category_id', 'search'])
        ->filter(fn ($k) => request()->filled($k))->count();
@endphp

<section aria-labelledby="report-filter-heading" class="fpk-card p-5 sm:p-6 space-y-5 fpk-enter">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 text-left">
        <div>
            <h2 id="report-filter-heading" class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">Filter Laporan Pertanggungjawaban</h2>
            <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">
                Filter rentang tanggal, tipe, atau kategori. Berkas CSV LPJ mengikuti filter yang sedang aktif.
            </p>
        </div>

        <a href="{{ route('finance.reports.export', request()->query()) }}" class="fpk-btn-primary shrink-0">
            <svg class="w-4 h-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/>
            </svg>
            <span>Export CSV LPJ</span>
        </a>
    </div>

    <search>
        <x-collapsible-filter id="finance-report-filter"
                              label="Filter Laporan LPJ"
                              :active-count="$reportFilterCount"
                              :reset-url="route('finance.reports.index')">
            <form method="GET" action="{{ route('finance.reports.index') }}" class="grid sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end text-left">
                <div>
                    <label for="rep-date-from" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Dari Tanggal</label>
                    <input id="rep-date-from" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"
                           class="fpk-input w-full tabular-nums">
                </div>

                <div>
                    <label for="rep-date-to" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Sampai Tanggal</label>
                    <input id="rep-date-to" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}"
                           class="fpk-input w-full tabular-nums">
                </div>

                <div>
                    <label for="rep-type" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Tipe</label>
                    <select id="rep-type" name="type" class="fpk-input w-full">
                        <option value="">Semua Tipe</option>
                        <option value="income" @selected(($filters['type'] ?? '') === 'income')>Pemasukan</option>
                        <option value="expense" @selected(($filters['type'] ?? '') === 'expense')>Pengeluaran</option>
                        <option value="reversal" @selected(($filters['type'] ?? '') === 'reversal')>Koreksi / Reversal</option>
                    </select>
                </div>

                <div>
                    <label for="rep-category" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Kategori</label>
                    <select id="rep-category" name="category_id" class="fpk-input w-full">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="rep-search" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Kata Kunci</label>
                    <input id="rep-search" type="search" name="search" value="{{ $filters['search'] ?? '' }}"
                           placeholder="Kode / uraian"
                           class="fpk-input w-full">
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="fpk-btn-secondary flex-1">
                        Terapkan
                    </button>
                    @if ($reportFilterCount > 0)
                        <a href="{{ route('finance.reports.index') }}" class="fpk-btn-secondary">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </x-collapsible-filter>
    </search>
</section>

<section aria-labelledby="report-summary-heading" class="grid sm:grid-cols-2 xl:grid-cols-5 gap-4 text-left fpk-enter" style="--enter-delay: 50ms">
    <h2 id="report-summary-heading" class="sr-only">Ringkasan Angka Laporan</h2>
    <div class="fpk-card p-5">
        <p class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">Saldo Awal Periode</p>
        <p class="mt-1.5 text-xl font-extrabold tabular-nums text-[#0a0a0a] dark:text-[#fafafa]">
            Rp {{ number_format($summary['opening_balance'], 0, ',', '.') }}
        </p>
    </div>
    <div class="fpk-card p-5">
        <p class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">Pemasukan Bersih</p>
        <p class="mt-1.5 text-xl font-extrabold tabular-nums text-emerald-700 dark:text-emerald-400">
            +Rp {{ number_format($summary['net_income'], 0, ',', '.') }}
        </p>
        @if ($summary['income_reversal'] > 0)
            <p class="text-xs tabular-nums text-neutral-600 dark:text-neutral-400 mt-1">Koreksi: Rp {{ number_format($summary['income_reversal'], 0, ',', '.') }}</p>
        @endif
    </div>
    <div class="fpk-card p-5">
        <p class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">Pengeluaran Bersih</p>
        <p class="mt-1.5 text-xl font-extrabold tabular-nums text-rose-700 dark:text-rose-400">
            -Rp {{ number_format($summary['net_expense'], 0, ',', '.') }}
        </p>
        @if ($summary['expense_reversal'] > 0)
            <p class="text-xs tabular-nums text-neutral-600 dark:text-neutral-400 mt-1">Koreksi: Rp {{ number_format($summary['expense_reversal'], 0, ',', '.') }}</p>
        @endif
    </div>
    <div class="fpk-card p-5">
        <p class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">Perubahan Bersih</p>
        <p class="mt-1.5 text-xl font-extrabold tabular-nums {{ $summary['net_change'] >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' }}">
            {{ $summary['net_change'] >= 0 ? '+' : '-' }}Rp {{ number_format(abs($summary['net_change']), 0, ',', '.') }}
        </p>
    </div>
    <div class="fpk-liquid-glass rounded-2xl border-2 border-[#e1a91f]/60 p-5">
        <p class="text-xs font-semibold text-[#854d0e] dark:text-[#e1a91f]">Saldo Akhir Periode</p>
        <p class="mt-1.5 text-xl font-extrabold tabular-nums text-[#0a0a0a] dark:text-[#fafafa]">
            Rp {{ number_format($summary['closing_balance'], 0, ',', '.') }}
        </p>
    </div>
</section>

<section aria-labelledby="report-breakdown-title" class="fpk-card overflow-hidden fpk-enter" style="--enter-delay: 90ms">
    <div class="px-5 py-4 border-b border-[#e5e5e5] dark:border-white/10 text-left">
        <h2 id="report-breakdown-title" class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">Rekapitulasi per Kategori</h2>
    </div>
    {{-- Mobile category cards (< md) --}}
    <div class="md:hidden divide-y divide-black/[0.08] dark:divide-white/10 text-left">
        @forelse ($breakdown as $row)
            <article class="p-4 space-y-2.5">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-mono text-xs font-semibold text-[#854d0e] dark:text-[#e1a91f]">{{ $row['code'] }}</p>
                        <p class="text-sm font-bold text-[#0a0a0a] dark:text-[#fafafa]">{{ $row['name'] }}</p>
                    </div>
                    <span class="shrink-0 inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-semibold {{ $row['type'] === 'income' ? 'bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-500/12 dark:text-emerald-300 dark:border-emerald-500/30' : 'bg-rose-50 text-rose-800 border-rose-300 dark:bg-rose-500/12 dark:text-rose-300 dark:border-rose-500/30' }}">
                        {{ $row['type'] === 'income' ? 'Pemasukan' : 'Pengeluaran' }}
                    </span>
                </div>
                <dl class="grid grid-cols-3 gap-2 pt-1 text-xs tabular-nums">
                    <div>
                        <dt class="text-neutral-600 dark:text-neutral-400">Kotor</dt>
                        <dd class="font-semibold text-[#0a0a0a] dark:text-[#fafafa]">Rp {{ number_format($row['gross_amount'], 0, ',', '.') }}</dd>
                    </div>
                    <div>
                        <dt class="text-neutral-600 dark:text-neutral-400">Koreksi</dt>
                        <dd class="font-semibold text-amber-800 dark:text-[#e1a91f]">Rp {{ number_format($row['reversal_amount'], 0, ',', '.') }}</dd>
                    </div>
                    <div class="text-right">
                        <dt class="text-neutral-600 dark:text-neutral-400">Bersih ({{ number_format($row['entry_count'], 0, ',', '.') }})</dt>
                        <dd class="font-bold text-[#0a0a0a] dark:text-[#fafafa]">Rp {{ number_format($row['net_amount'], 0, ',', '.') }}</dd>
                    </div>
                </dl>
            </article>
        @empty
            <p class="p-5 text-sm text-neutral-600 dark:text-neutral-400">Belum ada transaksi pada rentang laporan ini.</p>
        @endforelse
    </div>

    <div tabindex="0" role="region" aria-labelledby="report-breakdown-title" class="hidden md:block overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead>
                <tr class="fpk-table-head">
                    <th scope="col" class="px-5 py-3 whitespace-nowrap">Kode</th>
                    <th scope="col" class="px-5 py-3">Kategori</th>
                    <th scope="col" class="px-5 py-3 whitespace-nowrap">Tipe</th>
                    <th scope="col" class="px-5 py-3 text-right whitespace-nowrap">Entri</th>
                    <th scope="col" class="px-5 py-3 text-right whitespace-nowrap">Kotor (Rp)</th>
                    <th scope="col" class="px-5 py-3 text-right whitespace-nowrap">Koreksi (Rp)</th>
                    <th scope="col" class="px-5 py-3 text-right whitespace-nowrap">Bersih (Rp)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#e5e5e5] dark:divide-white/10">
                @forelse ($breakdown as $row)
                    <tr class="hover:bg-[#f5f5f5]/80 dark:hover:bg-white/[0.03] transition-colors">
                        <td class="px-5 py-3 font-mono text-xs font-semibold text-[#854d0e] dark:text-[#e1a91f] whitespace-nowrap">{{ $row['code'] }}</td>
                        <td class="px-5 py-3 font-semibold text-[#0a0a0a] dark:text-[#fafafa]">{{ $row['name'] }}</td>
                        <td class="px-5 py-3 whitespace-nowrap">
                            <span class="inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-semibold {{ $row['type'] === 'income' ? 'bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-500/12 dark:text-emerald-300 dark:border-emerald-500/30' : 'bg-rose-50 text-rose-800 border-rose-300 dark:bg-rose-500/12 dark:text-rose-300 dark:border-rose-500/30' }}">
                                {{ $row['type'] === 'income' ? 'Pemasukan' : 'Pengeluaran' }}
                            </span>
                        </td>
                        <td class="px-5 py-3 text-right tabular-nums text-neutral-700 dark:text-neutral-300">{{ number_format($row['entry_count'], 0, ',', '.') }}</td>
                        <td class="px-5 py-3 text-right tabular-nums text-neutral-700 dark:text-neutral-300">Rp {{ number_format($row['gross_amount'], 0, ',', '.') }}</td>
                        <td class="px-5 py-3 text-right tabular-nums text-amber-800 dark:text-[#e1a91f]">Rp {{ number_format($row['reversal_amount'], 0, ',', '.') }}</td>
                        <td class="px-5 py-3 text-right font-bold tabular-nums text-[#0a0a0a] dark:text-[#fafafa]">Rp {{ number_format($row['net_amount'], 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-8 text-left text-sm text-neutral-600 dark:text-neutral-400">
                            Belum ada transaksi pada rentang laporan ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<section aria-labelledby="report-entries-title" class="fpk-card overflow-hidden fpk-enter" style="--enter-delay: 130ms">
    <div class="px-5 py-4 border-b border-[#e5e5e5] dark:border-white/10 flex items-center justify-between gap-2 text-left">
        <h2 id="report-entries-title" class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">Rincian Mutasi Terfilter</h2>
        <span class="text-xs font-semibold tabular-nums text-neutral-600 dark:text-neutral-400">{{ number_format($entries->total(), 0, ',', '.') }} entri</span>
    </div>

    {{-- Mobile filtered entries cards (< md) --}}
    <div class="md:hidden divide-y divide-black/[0.08] dark:divide-white/10 text-left">
        @forelse ($entries as $entry)
            @php
                $isReversed = $entry->isReversed();
                $isReversal = $entry->type === 'reversal';
                $signed = $entry->signedAmount();
            @endphp
            <article class="p-4 space-y-2.5">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('finance.entries.show', $entry) }}" class="font-mono text-xs font-semibold text-[#854d0e] dark:text-[#e1a91f] hover:underline">
                                {{ $entry->code }}
                            </a>
                            <span class="text-xs tabular-nums text-neutral-600 dark:text-neutral-400">{{ $entry->entry_date?->format('d M Y') }}</span>
                        </div>
                        <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa] {{ $isReversed ? 'line-through decoration-rose-500/70' : '' }}">{{ $entry->description }}</p>
                        <p class="text-xs text-neutral-600 dark:text-neutral-400">{{ $entry->category?->name ?? '-' }} &middot; {{ $entry->creator?->name ?? '-' }}</p>
                    </div>
                    <p class="shrink-0 text-sm font-extrabold tabular-nums {{ $isReversed ? 'line-through opacity-75 text-neutral-600 dark:text-neutral-400' : ($signed >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400') }}">
                        {{ $signed >= 0 ? '+' : '-' }}Rp {{ number_format(abs($signed), 0, ',', '.') }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        @if ($isReversal)
                            <span class="inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-semibold bg-amber-50 text-amber-900 border-amber-300 dark:bg-[#e1a91f]/15 dark:text-[#e1a91f] dark:border-[#e1a91f]/35">Koreksi</span>
                        @elseif ($isReversed)
                            <span class="inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-semibold bg-rose-50 text-rose-800 border-rose-300 dark:bg-rose-500/12 dark:text-rose-300 dark:border-rose-500/30">Dibatalkan</span>
                        @elseif ($entry->type === 'income')
                            <span class="inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-semibold bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-500/12 dark:text-emerald-300 dark:border-emerald-500/30">Pemasukan</span>
                        @else
                            <span class="inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-semibold bg-rose-50 text-rose-800 border-rose-300 dark:bg-rose-500/12 dark:text-rose-300 dark:border-rose-500/30">Pengeluaran</span>
                        @endif
                    </div>
                    @if ($entry->receipt_path)
                        <button type="button"
                                @click="$dispatch('open-receipt', {
                                    url: @js($entry->receiptUrl()),
                                    code: @js($entry->code),
                                    description: @js($entry->description),
                                    amount: @js(number_format($entry->amount, 0, ',', '.'))
                                })"
                                class="fpk-btn-secondary !min-h-10 !px-3 !py-1.5 !text-xs">
                            Lihat Nota
                        </button>
                    @endif
                </div>
            </article>
        @empty
            <p class="p-5 text-sm text-neutral-600 dark:text-neutral-400">Tidak ada data mutasi yang cocok dengan filter laporan.</p>
        @endforelse
    </div>

    <div tabindex="0" role="region" aria-labelledby="report-entries-title" class="hidden md:block overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead>
                <tr class="fpk-table-head">
                    <th scope="col" class="px-5 py-3 whitespace-nowrap">Tanggal</th>
                    <th scope="col" class="px-5 py-3 whitespace-nowrap">Kode</th>
                    <th scope="col" class="px-5 py-3">Kategori & Uraian</th>
                    <th scope="col" class="px-5 py-3 whitespace-nowrap">Status</th>
                    <th scope="col" class="px-5 py-3 whitespace-nowrap">Nota</th>
                    <th scope="col" class="px-5 py-3 text-right whitespace-nowrap">Nominal (Rp)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#e5e5e5] dark:divide-white/10">
                @forelse ($entries as $entry)
                    @php
                        $isReversed = $entry->isReversed();
                        $isReversal = $entry->type === 'reversal';
                        $signed = $entry->signedAmount();
                    @endphp
                    <tr class="hover:bg-[#f5f5f5]/80 dark:hover:bg-white/[0.03] transition-colors">
                        <td class="px-5 py-3 whitespace-nowrap tabular-nums text-neutral-700 dark:text-neutral-300">{{ $entry->entry_date?->format('d M Y') }}</td>
                        <td class="px-5 py-3 whitespace-nowrap">
                            <a href="{{ route('finance.entries.show', $entry) }}" class="font-mono text-xs font-semibold text-[#854d0e] dark:text-[#e1a91f] hover:underline">
                                {{ $entry->code }}
                            </a>
                        </td>
                        <td class="px-5 py-3 min-w-60">
                            <p class="font-semibold text-[#0a0a0a] dark:text-[#fafafa] {{ $isReversed ? 'line-through decoration-rose-500/70' : '' }}">{{ $entry->description }}</p>
                            <p class="text-xs text-neutral-600 dark:text-neutral-400">{{ $entry->category?->name ?? '-' }} &middot; {{ $entry->creator?->name ?? '-' }}</p>
                        </td>
                        <td class="px-5 py-3 whitespace-nowrap">
                            @if ($isReversal)
                                <span class="inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-semibold bg-amber-50 text-amber-900 border-amber-300 dark:bg-[#e1a91f]/15 dark:text-[#e1a91f] dark:border-[#e1a91f]/35">Koreksi</span>
                            @elseif ($isReversed)
                                <span class="inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-semibold bg-rose-50 text-rose-800 border-rose-300 dark:bg-rose-500/12 dark:text-rose-300 dark:border-rose-500/30">Dibatalkan</span>
                            @elseif ($entry->type === 'income')
                                <span class="inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-semibold bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-500/12 dark:text-emerald-300 dark:border-emerald-500/30">Pemasukan</span>
                            @else
                                <span class="inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-semibold bg-rose-50 text-rose-800 border-rose-300 dark:bg-rose-500/12 dark:text-rose-300 dark:border-rose-500/30">Pengeluaran</span>
                            @endif
                        </td>
                        <td class="px-5 py-3 whitespace-nowrap">
                            @if ($entry->receipt_path)
                                <button type="button"
                                        @click="$dispatch('open-receipt', {
                                            url: @js($entry->receiptUrl()),
                                            code: @js($entry->code),
                                            description: @js($entry->description),
                                            amount: @js(number_format($entry->amount, 0, ',', '.'))
                                        })"
                                        class="fpk-btn-secondary !px-3 !py-1.5 !text-xs">
                                    Lihat Nota
                                </button>
                            @else
                                <span class="text-xs text-neutral-600 dark:text-neutral-400">-</span>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-right whitespace-nowrap font-bold tabular-nums {{ $isReversed ? 'line-through opacity-75 text-neutral-600 dark:text-neutral-400' : ($signed >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400') }}">
                            {{ $signed >= 0 ? '+' : '-' }}Rp {{ number_format(abs($signed), 0, ',', '.') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-8 text-left text-sm text-neutral-600 dark:text-neutral-400">
                            Tidak ada data mutasi yang cocok dengan filter laporan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($entries->hasPages())
        <div class="px-5 py-4 border-t border-[#e5e5e5] dark:border-white/10">
            {{ $entries->links() }}
        </div>
    @endif
</section>

@include('finance.partials.receipt-modal')
@endsection
