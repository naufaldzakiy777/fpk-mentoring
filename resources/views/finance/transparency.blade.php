@extends('layouts.app')

@section('title', 'Transparansi Keuangan FPK')
@section('heading', 'Transparansi Keuangan')
@section('subheading', 'Buku besar kas terbuka dan matriks iuran mingguan Rp 3.000 anggota FPK')

@section('content')
@include('finance.partials.subnav')

@php
    $canManageFinance = auth()->user()?->canManageFinance() === true;
    $ledgerFilterCount = collect(['search', 'type', 'category_id', 'date_from', 'date_to'])
        ->filter(fn ($k) => request()->filled($k))->count();
    $matrixFilterCount = collect(['generation', 'dues_status', 'member_search'])
        ->filter(fn ($k) => request()->filled($k))->count();
@endphp

<section aria-labelledby="transparency-summary-heading"
         class="grid lg:grid-cols-12 gap-4 sm:gap-6 fpk-enter">
    <div class="lg:col-span-5 fpk-liquid-glass rounded-3xl p-5 sm:p-6 flex flex-col justify-between gap-4 text-left">
        <div class="space-y-2">
            <h2 id="transparency-summary-heading" class="text-sm font-semibold text-neutral-600 dark:text-neutral-400">
                Saldo Kas Akhir
            </h2>
            <p class="text-3xl sm:text-4xl font-extrabold tracking-tight tabular-nums {{ $summary['current_balance'] < 0 ? 'text-rose-700 dark:text-rose-400' : 'text-[#0a0a0a] dark:text-[#fafafa]' }}">
                Rp {{ number_format($summary['current_balance'], 0, ',', '.') }}
            </p>
            <p class="text-xs text-neutral-600 dark:text-neutral-400 leading-relaxed max-w-prose">
                Dihitung langsung dari seluruh catatan buku besar yang bersifat permanen. Transaksi yang dibatalkan selalu dicatat dengan entri koreksi pembalik.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 pt-3 border-t border-[#e5e5e5] dark:border-white/10">
            @if ($canManageFinance)
                <a href="{{ route('finance.entries.index') }}" class="fpk-btn-primary">
                    Kelola Buku Besar
                </a>
                <a href="{{ route('finance.reports.index') }}" class="fpk-btn-secondary">
                    Lihat Laporan LPJ
                </a>
            @else
                <a href="{{ route('finance.reports.index') }}" class="fpk-btn-primary">
                    Lihat Laporan LPJ
                </a>
            @endif
        </div>
    </div>

    <div class="lg:col-span-7 grid sm:grid-cols-2 gap-4 sm:gap-6">
        <div class="fpk-card p-5 sm:p-6 text-left flex flex-col justify-between gap-3">
            <div class="space-y-1.5">
                <p class="text-sm font-semibold text-neutral-600 dark:text-neutral-400">Total Pemasukan</p>
                <p class="text-2xl sm:text-3xl font-extrabold tabular-nums text-emerald-700 dark:text-emerald-400">
                    +Rp {{ number_format($summary['net_income'], 0, ',', '.') }}
                </p>
            </div>
            <div class="text-xs text-neutral-600 dark:text-neutral-400 space-y-1.5 pt-3 border-t border-[#e5e5e5] dark:border-white/10">
                <div class="flex justify-between gap-2">
                    <span>Pemasukan kotor</span>
                    <span class="font-semibold tabular-nums text-[#0a0a0a] dark:text-[#fafafa]">Rp {{ number_format($summary['gross_income'], 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span>Koreksi pemasukan</span>
                    <span class="font-semibold tabular-nums text-amber-800 dark:text-[#e1a91f]">Rp {{ number_format($summary['income_reversal'], 0, ',', '.') }}</span>
                </div>
            </div>
        </div>

        <div class="fpk-card p-5 sm:p-6 text-left flex flex-col justify-between gap-3">
            <div class="space-y-1.5">
                <p class="text-sm font-semibold text-neutral-600 dark:text-neutral-400">Total Pengeluaran</p>
                <p class="text-2xl sm:text-3xl font-extrabold tabular-nums text-rose-700 dark:text-rose-400">
                    -Rp {{ number_format($summary['net_expense'], 0, ',', '.') }}
                </p>
            </div>
            <div class="text-xs text-neutral-600 dark:text-neutral-400 space-y-1.5 pt-3 border-t border-[#e5e5e5] dark:border-white/10">
                <div class="flex justify-between gap-2">
                    <span>Pengeluaran kotor</span>
                    <span class="font-semibold tabular-nums text-[#0a0a0a] dark:text-[#fafafa]">Rp {{ number_format($summary['gross_expense'], 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span>Koreksi pengeluaran</span>
                    <span class="font-semibold tabular-nums text-amber-800 dark:text-[#e1a91f]">Rp {{ number_format($summary['expense_reversal'], 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
    </div>
</section>

<section aria-label="Grafik arus kas transparansi keuangan" class="fpk-card p-5 sm:p-6 fpk-enter" style="--enter-delay: 45ms">
    <x-cashflow-chart :chart="$cashflowChart" id-prefix="transparency" />
</section>

<section aria-labelledby="transparency-ledger-title" class="fpk-card overflow-hidden fpk-enter" style="--enter-delay: 70ms">
    <div class="p-5 sm:p-6 border-b border-[#e5e5e5] dark:border-white/10 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-left">
            <div>
                <h2 id="transparency-ledger-title" class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">
                    Mutasi Buku Besar Kas
                </h2>
                <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">
                    Menampilkan seluruh pemasukan, pengeluaran, dan jejak pembatalan (void/reversal) beserta bukti nota.
                </p>
            </div>
            <p class="text-xs font-semibold tabular-nums text-neutral-600 dark:text-neutral-400 shrink-0">
                Total entri: {{ number_format($entries->total(), 0, ',', '.') }}
            </p>
        </div>

        <search>
            <x-collapsible-filter id="transparency-ledger-filter"
                                  label="Filter Mutasi Buku Besar"
                                  :active-count="$ledgerFilterCount"
                                  :reset-url="route('finance.transparency', request()->only(['generation', 'dues_status', 'member_search']))">
                <form method="GET" action="{{ route('finance.transparency') }}" class="grid sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end text-left">
                    @if (request()->filled('generation'))
                        <input type="hidden" name="generation" value="{{ request('generation') }}">
                    @endif
                    @if (request()->filled('dues_status'))
                        <input type="hidden" name="dues_status" value="{{ request('dues_status') }}">
                    @endif
                    @if (request()->filled('member_search'))
                        <input type="hidden" name="member_search" value="{{ request('member_search') }}">
                    @endif

                    <div class="lg:col-span-2">
                        <label for="ledger-search" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Cari Kode / Uraian</label>
                        <input id="ledger-search" type="search" name="search" value="{{ request('search') }}"
                               placeholder="Contoh: FIN-202612 atau Konsumsi"
                               class="fpk-input w-full">
                    </div>

                    <div>
                        <label for="ledger-type" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Tipe</label>
                        <select id="ledger-type" name="type" class="fpk-input w-full">
                            <option value="">Semua Tipe</option>
                            <option value="income" @selected(request('type') === 'income')>Pemasukan</option>
                            <option value="expense" @selected(request('type') === 'expense')>Pengeluaran</option>
                            <option value="reversal" @selected(request('type') === 'reversal')>Koreksi / Reversal</option>
                        </select>
                    </div>

                    <div>
                        <label for="ledger-category" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Kategori</label>
                        <select id="ledger-category" name="category_id" class="fpk-input w-full">
                            <option value="">Semua Kategori</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" @selected((string) request('category_id') === (string) $cat->id)>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-2 lg:col-span-2 flex flex-wrap gap-2">
                        <button type="submit" class="fpk-btn-secondary flex-1">
                            Terapkan Filter
                        </button>
                        @if ($ledgerFilterCount > 0)
                            <a href="{{ route('finance.transparency', request()->only(['generation', 'dues_status', 'member_search'])) }}"
                               class="fpk-btn-secondary">
                                Atur Ulang
                            </a>
                        @endif
                    </div>
                </form>
            </x-collapsible-filter>
        </search>
    </div>

    {{-- Mobile stacked cards (< md) --}}
    <div class="md:hidden divide-y divide-black/[0.08] dark:divide-white/10 text-left">
        @forelse ($entries as $entry)
            @php
                $isReversed = $entry->isReversed();
                $isReversal = $entry->type === 'reversal';
                $signed = $entry->signedAmount();
            @endphp
            <article class="p-4 space-y-3 {{ $isReversed ? 'bg-black/[0.02] dark:bg-white/[0.02]' : '' }}">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('finance.entries.show', $entry) }}"
                               class="font-mono text-xs font-semibold text-[#854d0e] dark:text-[#e1a91f] hover:underline">
                                {{ $entry->code }}
                            </a>
                            <span class="text-xs tabular-nums text-neutral-600 dark:text-neutral-400">
                                {{ $entry->entry_date?->format('d M Y') }}
                            </span>
                        </div>
                        <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa] {{ $isReversed ? 'line-through decoration-rose-500/70' : '' }}">
                            {{ $entry->description }}
                        </p>
                        <p class="text-xs text-neutral-600 dark:text-neutral-400">
                            {{ $entry->category?->name ?? '-' }} &middot; {{ $entry->creator?->name ?? '-' }}
                        </p>
                    </div>
                    <p class="shrink-0 text-sm font-extrabold tabular-nums {{ $isReversed ? 'line-through opacity-75 text-neutral-600 dark:text-neutral-400' : ($signed >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400') }}">
                        {{ $signed >= 0 ? '+' : '-' }}Rp {{ number_format(abs($signed), 0, ',', '.') }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                    <div>
                        @if ($isReversal)
                            <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-semibold bg-amber-50 text-amber-900 border-amber-300 dark:bg-[#e1a91f]/15 dark:text-[#e1a91f] dark:border-[#e1a91f]/35">
                                Koreksi / Reversal
                            </span>
                        @elseif ($isReversed)
                            <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-semibold bg-rose-50 text-rose-800 border-rose-300 dark:bg-rose-500/12 dark:text-rose-300 dark:border-rose-500/30">
                                Dibatalkan (Void)
                            </span>
                        @elseif ($entry->type === 'income')
                            <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-semibold bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-500/12 dark:text-emerald-300 dark:border-emerald-500/30">
                                Pemasukan
                            </span>
                        @else
                            <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-semibold bg-rose-50 text-rose-800 border-rose-300 dark:bg-rose-500/12 dark:text-rose-300 dark:border-rose-500/30">
                                Pengeluaran
                            </span>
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
            <div class="p-5 space-y-1">
                <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa]">Belum ada mutasi kas yang ditampilkan.</p>
                <p class="text-xs text-neutral-600 dark:text-neutral-400">
                    @if ($ledgerFilterCount > 0)
                        Tidak ditemukan entri yang sesuai filter aktif. Gunakan tombol Atur Ulang untuk melihat seluruh mutasi.
                    @else
                        Transaksi pemasukan dan pengeluaran yang dicatat bendahara akan langsung muncul di sini.
                    @endif
                </p>
            </div>
        @endforelse
    </div>

    {{-- Desktop table (>= md) --}}
    <div tabindex="0" role="region" aria-labelledby="transparency-ledger-title" class="hidden md:block overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead>
                <tr class="fpk-table-head">
                    <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Tanggal</th>
                    <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Kode Jurnal</th>
                    <th scope="col" class="px-5 py-3.5">Kategori & Uraian</th>
                    <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Status Audit</th>
                    <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Bukti Nota</th>
                    <th scope="col" class="px-5 py-3.5 text-right whitespace-nowrap">Nominal (Rp)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#e5e5e5] dark:divide-white/10">
                @forelse ($entries as $entry)
                    @php
                        $isReversed = $entry->isReversed();
                        $isReversal = $entry->type === 'reversal';
                        $signed = $entry->signedAmount();
                    @endphp
                    <tr class="hover:bg-[#f5f5f5]/80 dark:hover:bg-white/[0.03] transition-colors {{ $isReversed ? 'bg-[#f5f5f5]/60 dark:bg-white/[0.02]' : '' }}">
                        <td class="px-5 py-3.5 whitespace-nowrap tabular-nums text-neutral-700 dark:text-neutral-300">
                            {{ $entry->entry_date?->format('d M Y') }}
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            <a href="{{ route('finance.entries.show', $entry) }}"
                               class="font-mono text-xs font-semibold text-[#854d0e] dark:text-[#e1a91f] hover:underline">
                                {{ $entry->code }}
                            </a>
                        </td>
                        <td class="px-5 py-3.5 min-w-64">
                            <p class="font-semibold text-[#0a0a0a] dark:text-[#fafafa] {{ $isReversed ? 'line-through decoration-rose-500/70' : '' }}">
                                {{ $entry->description }}
                            </p>
                            <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">
                                {{ $entry->category?->name ?? '-' }} &middot; Dicatat oleh {{ $entry->creator?->name ?? '-' }}
                            </p>
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            @if ($isReversal)
                                <div class="space-y-1">
                                    <span class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-xs font-semibold bg-amber-50 text-amber-900 border-amber-300 dark:bg-[#e1a91f]/15 dark:text-[#e1a91f] dark:border-[#e1a91f]/35">
                                        Koreksi / Reversal
                                    </span>
                                    @if ($entry->reversesEntry)
                                        <p class="text-xs font-mono text-neutral-600 dark:text-neutral-400">
                                            Membalik {{ $entry->reversesEntry->code }}
                                        </p>
                                    @endif
                                </div>
                            @elseif ($isReversed)
                                <div class="space-y-1">
                                    <span class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-xs font-semibold bg-rose-50 text-rose-800 border-rose-300 dark:bg-rose-500/12 dark:text-rose-300 dark:border-rose-500/30">
                                        Dibatalkan (Void)
                                    </span>
                                    @if ($entry->reversedByEntry)
                                        <p class="text-xs font-mono text-neutral-600 dark:text-neutral-400">
                                            Oleh {{ $entry->reversedByEntry->code }}
                                        </p>
                                    @endif
                                </div>
                            @elseif ($entry->type === 'income')
                                <span class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-xs font-semibold bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-500/12 dark:text-emerald-300 dark:border-emerald-500/30">
                                    Pemasukan
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-xs font-semibold bg-rose-50 text-rose-800 border-rose-300 dark:bg-rose-500/12 dark:text-rose-300 dark:border-rose-500/30">
                                    Pengeluaran
                                </span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            @if ($entry->receipt_path)
                                <button type="button"
                                        @click="$dispatch('open-receipt', {
                                            url: @js($entry->receiptUrl()),
                                            code: @js($entry->code),
                                            description: @js($entry->description),
                                            amount: @js(number_format($entry->amount, 0, ',', '.'))
                                        })"
                                        class="fpk-btn-secondary !px-3 !py-1.5 !text-xs">
                                    <svg class="w-4 h-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    <span>Lihat Nota</span>
                                </button>
                            @else
                                <span class="text-xs text-neutral-600 dark:text-neutral-400">Tanpa nota</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap font-bold tabular-nums {{ $isReversed ? 'line-through opacity-75 text-neutral-600 dark:text-neutral-400' : ($signed >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400') }}">
                            {{ $signed >= 0 ? '+' : '-' }}Rp {{ number_format(abs($signed), 0, ',', '.') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-10 text-left">
                            <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa]">Belum ada mutasi kas yang ditampilkan.</p>
                            <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-1">
                                @if (request()->hasAny(['search', 'type', 'category_id', 'date_from', 'date_to']))
                                    Tidak ditemukan entri yang sesuai filter aktif. Gunakan tombol Atur Ulang untuk melihat seluruh mutasi.
                                @else
                                    Transaksi pemasukan dan pengeluaran yang dicatat bendahara akan langsung muncul pada tabel ini.
                                @endif
                            </p>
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

<section aria-labelledby="transparency-matrix-title" class="fpk-card overflow-hidden fpk-enter" style="--enter-delay: 120ms">
    <div class="p-5 sm:p-6 border-b border-[#e5e5e5] dark:border-white/10 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-left">
            <div>
                <h2 id="transparency-matrix-title" class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">
                    Matriks Kas Mingguan Anggota (<span class="tabular-nums">Rp {{ number_format($defaultDuesAmount, 0, ',', '.') }}</span> / pekan)
                </h2>
                <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">
                    Status pelunasan iuran kas mingguan setiap anggota aktif FPK lintas periode.
                </p>
            </div>
            <p class="text-xs font-semibold tabular-nums text-neutral-600 dark:text-neutral-400 shrink-0">
                {{ $matrixRows->count() }} anggota &middot; {{ $periods->count() }} periode
            </p>
        </div>

        <search>
            <x-collapsible-filter id="transparency-matrix-filter"
                                  label="Filter Matriks Kas"
                                  :active-count="$matrixFilterCount"
                                  :reset-url="route('finance.transparency', request()->only(['search', 'type', 'category_id', 'date_from', 'date_to']))">
                <form method="GET" action="{{ route('finance.transparency') }}" class="grid sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end text-left">
                    @foreach (request()->only(['search', 'type', 'category_id', 'date_from', 'date_to']) as $k => $v)
                        @if ($v !== null && $v !== '')
                            <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                        @endif
                    @endforeach

                    <div class="lg:col-span-2">
                        <label for="matrix-member-search" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Cari Anggota</label>
                        <input id="matrix-member-search" type="search" name="member_search" value="{{ request('member_search') }}"
                               placeholder="Nama, jabatan, atau divisi"
                               class="fpk-input w-full">
                    </div>

                    <div>
                        <label for="matrix-generation" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Generasi</label>
                        <select id="matrix-generation" name="generation" class="fpk-input w-full">
                            <option value="">Semua Generasi</option>
                            @foreach ($generations as $gen)
                                <option value="{{ $gen }}" @selected((string) request('generation') === (string) $gen)>Generasi {{ $gen }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="matrix-dues-status" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Status Pelunasan</label>
                        <select id="matrix-dues-status" name="dues_status" class="fpk-input w-full">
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
                            <a href="{{ route('finance.transparency', request()->only(['search', 'type', 'category_id', 'date_from', 'date_to'])) }}"
                               class="fpk-btn-secondary">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </x-collapsible-filter>
        </search>
    </div>

    @if ($periods->isEmpty())
        <div class="p-6 text-left space-y-1">
            <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa]">Belum ada periode kas mingguan yang dibuka.</p>
            <p class="text-xs text-neutral-600 dark:text-neutral-400">
                Setelah bendahara membuka periode kas mingguan <span class="tabular-nums">Rp {{ number_format($defaultDuesAmount, 0, ',', '.') }}</span>, status lunas dan belum bayar setiap anggota akan tampil di matriks ini.
            </p>
        </div>
    @else
        {{-- Mobile vertical member dues cards (< md) --}}
        <div class="md:hidden divide-y divide-black/[0.08] dark:divide-white/10 text-left">
            @forelse ($matrixRows as $row)
                @php $m = $row['member']; @endphp
                <article class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-[#0a0a0a] dark:text-[#fafafa]">{{ $m->name }}</p>
                            <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">
                                Generasi {{ $m->generation }} &middot; {{ $m->division ?: ($m->position ?: 'Pengurus') }}
                            </p>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="text-xs font-bold tabular-nums text-[#0a0a0a] dark:text-[#fafafa]">
                                {{ $row['paid_count'] }}/{{ $periods->count() }} pekan
                            </p>
                            <p class="text-xs font-semibold tabular-nums text-emerald-700 dark:text-emerald-400">
                                Rp {{ number_format($row['paid_total'], 0, ',', '.') }}
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($periods as $period)
                            @php $paid = array_key_exists($period->id, $row['paid_periods']); @endphp
                            <a href="{{ route('finance.cash-dues.show', $period) }}"
                               class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-xs font-semibold transition-colors
                                      {{ $paid
                                            ? 'bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-500/12 dark:text-emerald-300 dark:border-emerald-500/30'
                                            : 'bg-rose-50 text-rose-800 border-rose-300 dark:bg-rose-500/12 dark:text-rose-300 dark:border-rose-500/30' }}">
                                <span class="truncate max-w-[10rem]">{{ $period->name }}</span>
                                <span aria-hidden="true">&middot;</span>
                                <span>{{ $paid ? 'Lunas' : 'Belum' }}</span>
                            </a>
                        @endforeach
                    </div>
                </article>
            @empty
                <div class="p-5 space-y-1">
                    <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa]">Tidak ada anggota yang sesuai filter matriks.</p>
                    <p class="text-xs text-neutral-600 dark:text-neutral-400">Ubah pilihan generasi, status pelunasan, atau kata kunci nama anggota.</p>
                </div>
            @endforelse
        </div>

        {{-- Desktop matrix table (>= md) --}}
        <div tabindex="0" role="region" aria-labelledby="transparency-matrix-title" class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm text-left border-collapse">
                <thead>
                    <tr class="fpk-table-head">
                        <th scope="col" class="sticky left-0 z-10 bg-[#f5f5f5] dark:bg-[#141414] px-5 py-3.5 min-w-56 border-r border-[#e5e5e5] dark:border-white/10">
                            Anggota FPK
                        </th>
                        <th scope="col" class="px-4 py-3.5 whitespace-nowrap">Rekap Lunas</th>
                        @foreach ($periods as $period)
                            <th scope="col" class="px-3.5 py-3.5 whitespace-nowrap text-left">
                                <a href="{{ route('finance.cash-dues.show', $period) }}" class="hover:underline text-[#0a0a0a] dark:text-[#fafafa] block">
                                    {{ $period->name }}
                                </a>
                                <span class="block text-[11px] font-normal tabular-nums text-neutral-600 dark:text-neutral-400">
                                    {{ $period->period_date?->format('d M') }} &middot; Rp {{ number_format($period->amount, 0, ',', '.') }}
                                </span>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e5e5e5] dark:divide-white/10">
                    @forelse ($matrixRows as $row)
                        @php $m = $row['member']; @endphp
                        <tr class="hover:bg-[#f5f5f5]/80 dark:hover:bg-white/[0.03] transition-colors">
                            <th scope="row" class="sticky left-0 z-10 bg-white dark:bg-[#0e0e0e] px-5 py-3 font-normal border-r border-[#e5e5e5] dark:border-white/10">
                                <p class="font-semibold text-[#0a0a0a] dark:text-[#fafafa]">{{ $m->name }}</p>
                                <p class="text-xs text-neutral-600 dark:text-neutral-400">
                                    Generasi {{ $m->generation }} &middot; {{ $m->division ?: ($m->position ?: 'Pengurus') }}
                                </p>
                            </th>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <p class="text-xs font-bold tabular-nums text-[#0a0a0a] dark:text-[#fafafa]">
                                    {{ $row['paid_count'] }}/{{ $periods->count() }} pekan
                                </p>
                                <p class="text-xs tabular-nums text-emerald-700 dark:text-emerald-400">
                                    Rp {{ number_format($row['paid_total'], 0, ',', '.') }}
                                </p>
                            </td>
                            @foreach ($periods as $period)
                                @php $paid = array_key_exists($period->id, $row['paid_periods']); @endphp
                                <td class="px-3.5 py-3 whitespace-nowrap">
                                    @if ($paid)
                                        <span class="inline-flex items-center gap-1 rounded-md border px-2.5 py-1 text-xs font-semibold bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-500/12 dark:text-emerald-300 dark:border-emerald-500/30">
                                            <svg class="w-3.5 h-3.5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            <span>Lunas</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-md border px-2.5 py-1 text-xs font-semibold bg-rose-50 text-rose-800 border-rose-300 dark:bg-rose-500/12 dark:text-rose-300 dark:border-rose-500/30">
                                            <svg class="w-3.5 h-3.5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01"/>
                                            </svg>
                                            <span>Belum</span>
                                        </span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 2 + $periods->count() }}" class="px-5 py-10 text-left">
                                <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa]">Tidak ada anggota yang sesuai filter matriks.</p>
                                <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-1">Ubah pilihan generasi, status pelunasan, atau kata kunci nama anggota.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</section>

@include('finance.partials.receipt-modal')
@endsection
