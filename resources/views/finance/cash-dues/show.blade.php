@extends('layouts.app')

@section('title', 'Checklist '.$period->name)
@section('heading', $period->name)
@section('subheading', 'Checklist kas mingguan Rp '.number_format($period->amount, 0, ',', '.').' khusus anggota aktif FPK')

@section('content')
@include('finance.partials.subnav')

@php
    $canManage = auth()->user()?->canManageFinance() === true;
    $paidPct = $summary['total_members'] > 0
        ? (int) round(($summary['paid_count'] / $summary['total_members']) * 100)
        : 0;
    $checklistFilterCount = collect(['search', 'generation', 'payment_status'])
        ->filter(fn ($k) => request()->filled($k))->count();
@endphp

<div x-data="{
        genFilter: @js((string) request('generation', '')),
        statusFilter: @js((string) request('payment_status', '')),
        query: @js((string) request('search', '')),
        unpayUrl: '',
        unpayMemberName: '',
        unpaySubmitting: false,
        payingId: null,
        matches(gen, isPaid, searchText) {
            if (this.genFilter !== '' && String(gen) !== String(this.genFilter)) return false;
            if (this.statusFilter === 'paid' && !isPaid) return false;
            if (this.statusFilter === 'unpaid' && isPaid) return false;
            if (this.query.trim() !== '' && !searchText.includes(this.query.trim().toLowerCase())) return false;
            return true;
        },
        openUnpay(url, name) {
            this.unpayUrl = url;
            this.unpayMemberName = name;
            this.unpaySubmitting = false;
            if (this.$refs.unpayDialog && !this.$refs.unpayDialog.open) {
                this.$refs.unpayDialog.showModal();
            }
        },
        closeUnpay() {
            if (this.$refs.unpayDialog && this.$refs.unpayDialog.open) {
                this.$refs.unpayDialog.close();
            }
        },
        openEditPeriod() {
            if (this.$refs.editPeriodDialog && !this.$refs.editPeriodDialog.open) {
                this.$refs.editPeriodDialog.showModal();
            }
        },
        closeEditPeriod() {
            if (this.$refs.editPeriodDialog && this.$refs.editPeriodDialog.open) {
                this.$refs.editPeriodDialog.close();
            }
        },
        openClosePeriod() {
            if (this.$refs.closePeriodDialog && !this.$refs.closePeriodDialog.open) {
                this.$refs.closePeriodDialog.showModal();
            }
        },
        closeClosePeriod() {
            if (this.$refs.closePeriodDialog && this.$refs.closePeriodDialog.open) {
                this.$refs.closePeriodDialog.close();
            }
        }
     }"
     class="space-y-6">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('finance.cash-dues.index') }}" class="fpk-btn-secondary">
            Semua Periode Kas
        </a>

        @if ($canManage)
            <div class="flex flex-wrap items-center gap-2.5">
                @if ($period->isOpen())
                    <button type="button" @click="openEditPeriod()" class="fpk-btn-secondary">
                        Ubah Periode
                    </button>
                    <button type="button"
                            @click="openClosePeriod()"
                            class="min-h-11 px-4 py-2 rounded-xl text-sm font-semibold text-amber-900 dark:text-[#e1a91f] bg-amber-50 dark:bg-[#e1a91f]/12 hover:bg-amber-100 dark:hover:bg-[#e1a91f]/20 border border-amber-300 dark:border-[#e1a91f]/35 transition-colors">
                        Tutup Periode
                    </button>
                @else
                    <form method="POST" action="{{ route('finance.cash-dues.reopen', $period) }}">
                        @csrf
                        <button type="submit" class="fpk-btn-primary">
                            Buka Kembali Periode
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </div>

    <section aria-labelledby="period-summary-heading" class="fpk-liquid-glass rounded-3xl p-5 sm:p-6 space-y-4 text-left fpk-enter">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h2 id="period-summary-heading" class="text-sm font-semibold text-neutral-600 dark:text-neutral-400">Kas Terkumpul Periode Ini</h2>
                    <span class="inline-flex items-center rounded-md border px-2.5 py-0.5 text-xs font-semibold {{ $period->isOpen() ? 'bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-500/12 dark:text-emerald-300 dark:border-emerald-500/30' : 'bg-amber-50 text-amber-900 border-amber-300 dark:bg-[#e1a91f]/15 dark:text-[#e1a91f] dark:border-[#e1a91f]/35' }}">
                        {{ $period->isOpen() ? 'Periode Terbuka' : 'Periode Ditutup' }}
                    </span>
                </div>
                <p class="mt-1.5 text-3xl font-extrabold tracking-tight tabular-nums text-[#0a0a0a] dark:text-[#fafafa]">
                    Rp {{ number_format($summary['collected_total'], 0, ',', '.') }}
                    <span class="text-sm font-semibold text-neutral-600 dark:text-neutral-400">
                        / Rp {{ number_format($summary['expected_total'], 0, ',', '.') }}
                    </span>
                </p>
                <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-1 tabular-nums">
                    Tanggal: {{ $period->period_date?->format('d M Y') }}
                    @if ($period->due_date)
                        &middot; Jatuh tempo: {{ $period->due_date->format('d M Y') }}
                    @endif
                    &middot; Tarif: Rp {{ number_format($period->amount, 0, ',', '.') }}
                </p>
            </div>

            <div class="grid grid-cols-3 gap-4 sm:gap-6 shrink-0">
                <div>
                    <p class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">Lunas</p>
                    <p class="mt-1 text-2xl font-extrabold tabular-nums text-emerald-700 dark:text-emerald-400">{{ $summary['paid_count'] }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">Belum Bayar</p>
                    <p class="mt-1 text-2xl font-extrabold tabular-nums text-rose-700 dark:text-rose-400">{{ $summary['unpaid_count'] }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">Persentase</p>
                    <p class="mt-1 text-2xl font-extrabold tabular-nums text-[#0a0a0a] dark:text-[#fafafa]">{{ $paidPct }}%</p>
                </div>
            </div>
        </div>

        <div class="h-2.5 rounded-full bg-[#f5f5f5] dark:bg-white/10 overflow-hidden">
            <div class="h-full rounded-full bg-emerald-600 dark:bg-emerald-400" style="width: {{ $paidPct }}%"></div>
        </div>

        @if ($period->isClosed())
            <div class="rounded-xl p-3.5 bg-amber-50 dark:bg-[#e1a91f]/12 border border-amber-300 dark:border-[#e1a91f]/35 text-xs text-amber-900 dark:text-[#e1a91f]">
                Periode ini sudah ditutup{{ $period->closer ? ' oleh '.$period->closer->name : '' }}. Perubahan checklist dikunci hingga periode dibuka kembali.
            </div>
        @endif
    </section>

    <section aria-labelledby="checklist-table-title" class="fpk-card overflow-hidden fpk-enter" style="--enter-delay: 70ms">
        <div class="p-5 sm:p-6 border-b border-[#e5e5e5] dark:border-white/10 space-y-4">
            <div class="text-left">
                <h2 id="checklist-table-title" class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">
                    Checklist Pelunasan Anggota Aktif FPK
                </h2>
                <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">
                    Menandai lunas langsung mencatat pemasukan <span class="tabular-nums">Rp {{ number_format($period->amount, 0, ',', '.') }}</span> ke buku besar; membatalkan lunas menerbitkan reversal otomatis.
                </p>
            </div>

            <search>
                <x-collapsible-filter id="checklist-filter-panel"
                                      label="Filter Checklist Anggota"
                                      :active-count="$checklistFilterCount"
                                      :reset-url="route('finance.cash-dues.show', $period)">
                    <form method="GET" action="{{ route('finance.cash-dues.show', $period) }}" class="grid sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end text-left">
                        <div class="lg:col-span-2">
                            <label for="checklist-search" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Cari Anggota</label>
                            <input id="checklist-search" type="search" name="search" x-model="query" value="{{ request('search') }}"
                                   placeholder="Nama, jabatan, atau divisi"
                                   class="fpk-input w-full">
                        </div>

                        <div>
                            <label for="checklist-generation" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Generasi</label>
                            <select id="checklist-generation" name="generation" x-model="genFilter" class="fpk-input w-full">
                                <option value="">Semua Generasi</option>
                                @foreach ($generations as $gen)
                                    <option value="{{ $gen }}" @selected((string) request('generation') === (string) $gen)>Generasi {{ $gen }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="checklist-status" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Status Lunas</label>
                            <select id="checklist-status" name="payment_status" x-model="statusFilter" class="fpk-input w-full">
                                <option value="">Semua Status</option>
                                <option value="paid" @selected(request('payment_status') === 'paid')>Lunas</option>
                                <option value="unpaid" @selected(request('payment_status') === 'unpaid')>Belum Bayar</option>
                            </select>
                        </div>

                        <div class="flex gap-2">
                            <button type="submit" class="fpk-btn-secondary flex-1">
                                Terapkan
                            </button>
                            <a href="{{ route('finance.cash-dues.show', $period) }}" class="fpk-btn-secondary">
                                Reset
                            </a>
                        </div>
                    </form>
                </x-collapsible-filter>
            </search>
        </div>

        {{-- Mobile vertical cards (< md) --}}
        <div class="md:hidden divide-y divide-black/[0.08] dark:divide-white/10 text-left">
            @forelse ($filteredChecklist as $item)
                @php
                    $searchKey = mb_strtolower(implode(' ', array_filter([
                        $item['name'] ?? '',
                        $item['position'] ?? '',
                        $item['division'] ?? '',
                    ])));
                @endphp
                <article x-show="matches({{ (int) $item['generation'] }}, {{ $item['is_paid'] ? 'true' : 'false' }}, @js($searchKey))"
                         class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-[#0a0a0a] dark:text-[#fafafa]">{{ $item['name'] }}</p>
                            <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">
                                Generasi {{ $item['generation'] }} &middot; {{ $item['position'] ?: 'Anggota' }}
                                @if (! empty($item['division'])) &middot; {{ $item['division'] }} @endif
                            </p>
                        </div>
                        <p class="shrink-0 text-sm font-extrabold tabular-nums text-[#0a0a0a] dark:text-[#fafafa]">
                            Rp {{ number_format($item['amount'], 0, ',', '.') }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($item['is_paid'])
                                <span class="inline-flex items-center gap-1 rounded-md border px-2.5 py-1 text-xs font-semibold bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-500/12 dark:text-emerald-300 dark:border-emerald-500/30">
                                    Lunas
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 rounded-md border px-2.5 py-1 text-xs font-semibold bg-rose-50 text-rose-800 border-rose-300 dark:bg-rose-500/12 dark:text-rose-300 dark:border-rose-500/30">
                                    Belum Bayar
                                </span>
                            @endif

                            @if ($item['is_paid'] && $item['finance_entry_code'])
                                <span class="font-mono text-xs font-semibold text-[#854d0e] dark:text-[#e1a91f]">{{ $item['finance_entry_code'] }}</span>
                            @elseif ($item['reversal_entry_code'])
                                <span class="font-mono text-xs text-amber-800 dark:text-[#e1a91f]">Reversal {{ $item['reversal_entry_code'] }}</span>
                            @endif
                        </div>

                        @if ($canManage)
                            @if ($period->isClosed())
                                <span class="text-xs text-neutral-600 dark:text-neutral-400">Periode ditutup</span>
                            @elseif (! $item['is_paid'])
                                <form method="POST"
                                      action="{{ route('finance.cash-dues.pay', [$period->id, $item['fpk_member_id']]) }}"
                                      @submit="payingId = {{ (int) $item['fpk_member_id'] }}">
                                    @csrf
                                    <button type="submit"
                                            :disabled="payingId === {{ (int) $item['fpk_member_id'] }}"
                                            class="min-h-11 inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold text-white bg-emerald-700 hover:bg-emerald-800 disabled:opacity-80 fpk-tactile">
                                        <span x-text="payingId === {{ (int) $item['fpk_member_id'] }} ? 'Tercatat...' : 'Tandai Lunas'">Tandai Lunas</span>
                                    </button>
                                </form>
                            @else
                                <button type="button"
                                        @click="openUnpay(@js(route('finance.cash-dues.unpay', [$period->id, $item['fpk_member_id']])), @js($item['name']))"
                                        class="fpk-btn-danger !px-3.5 !py-2 !text-xs">
                                    Batalkan Lunas
                                </button>
                            @endif
                        @endif
                    </div>
                </article>
            @empty
                <div class="p-5">
                    <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa]">Tidak ada anggota yang sesuai filter checklist.</p>
                </div>
            @endforelse
        </div>

        {{-- Desktop table (>= md) --}}
        <div tabindex="0" role="region" aria-labelledby="checklist-table-title" class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead>
                    <tr class="fpk-table-head">
                        <th scope="col" class="px-5 py-3.5">Anggota FPK</th>
                        <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Generasi</th>
                        <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Status</th>
                        <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Kode Jurnal</th>
                        <th scope="col" class="px-5 py-3.5 text-right whitespace-nowrap">Nominal (Rp)</th>
                        @if ($canManage)
                            <th scope="col" class="px-5 py-3.5 text-right whitespace-nowrap">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e5e5e5] dark:divide-white/10">
                    @forelse ($filteredChecklist as $item)
                        @php
                            $searchKey = mb_strtolower(implode(' ', array_filter([
                                $item['name'] ?? '',
                                $item['position'] ?? '',
                                $item['division'] ?? '',
                            ])));
                        @endphp
                        <tr x-show="matches({{ (int) $item['generation'] }}, {{ $item['is_paid'] ? 'true' : 'false' }}, @js($searchKey))"
                            class="hover:bg-[#f5f5f5]/80 dark:hover:bg-white/[0.03] transition-colors">
                            <td class="px-5 py-3.5 min-w-56">
                                <p class="font-semibold text-[#0a0a0a] dark:text-[#fafafa]">{{ $item['name'] }}</p>
                                <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">
                                    {{ $item['position'] ?: 'Anggota' }} &middot; {{ $item['division'] ?: 'FPK' }}
                                </p>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-xs font-semibold tabular-nums text-neutral-700 dark:text-neutral-300">
                                Generasi {{ $item['generation'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if ($item['is_paid'])
                                    <span class="inline-flex items-center gap-1 rounded-md border px-2.5 py-1 text-xs font-semibold bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-500/12 dark:text-emerald-300 dark:border-emerald-500/30 fpk-check-pop">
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
                                        <span>Belum Bayar</span>
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-xs text-neutral-700 dark:text-neutral-300">
                                @if ($item['is_paid'] && $item['finance_entry_code'])
                                    <span class="text-[#854d0e] dark:text-[#e1a91f] font-semibold">{{ $item['finance_entry_code'] }}</span>
                                @elseif ($item['reversal_entry_code'])
                                    <span class="text-amber-800 dark:text-[#e1a91f]">Reversal {{ $item['reversal_entry_code'] }}</span>
                                @else
                                    <span class="text-neutral-500 dark:text-neutral-400">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap font-bold tabular-nums text-[#0a0a0a] dark:text-[#fafafa]">
                                Rp {{ number_format($item['amount'], 0, ',', '.') }}
                            </td>
                            @if ($canManage)
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    @if ($period->isClosed())
                                        <span class="text-xs text-neutral-600 dark:text-neutral-400">Periode ditutup</span>
                                    @elseif (! $item['is_paid'])
                                        <form method="POST"
                                              action="{{ route('finance.cash-dues.pay', [$period->id, $item['fpk_member_id']]) }}"
                                              @submit="payingId = {{ (int) $item['fpk_member_id'] }}"
                                              class="inline">
                                            @csrf
                                            <button type="submit"
                                                    :disabled="payingId === {{ (int) $item['fpk_member_id'] }}"
                                                    class="min-h-11 inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold text-white bg-emerald-700 hover:bg-emerald-800 disabled:opacity-80 fpk-tactile">
                                                <svg class="w-3.5 h-3.5 shrink-0"
                                                     :class="payingId === {{ (int) $item['fpk_member_id'] }} ? 'fpk-check-pop' : ''"
                                                     aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                                </svg>
                                                <span x-text="payingId === {{ (int) $item['fpk_member_id'] }} ? 'Tercatat...' : 'Tandai Lunas'">Tandai Lunas</span>
                                            </button>
                                        </form>
                                    @else
                                        <button type="button"
                                                @click="openUnpay(@js(route('finance.cash-dues.unpay', [$period->id, $item['fpk_member_id']])), @js($item['name']))"
                                                class="fpk-btn-danger !px-3.5 !py-2 !text-xs">
                                            Batalkan Lunas
                                        </button>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canManage ? 6 : 5 }}" class="px-5 py-10 text-left">
                                <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa]">Tidak ada anggota yang sesuai filter checklist.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if ($canManage)
        <dialog x-ref="unpayDialog"
                id="unpay-dues-dialog"
                closedby="closerequest"
                aria-labelledby="unpay-dialog-title"
                class="fpk-dialog fpk-glass-surface m-auto w-[min(94vw,30rem)] rounded-2xl p-0 text-[#0a0a0a] dark:text-[#fafafa]">
            <div class="px-5 py-4 border-b border-[#e5e5e5] dark:border-white/10 text-left">
                <h2 id="unpay-dialog-title" class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">
                    Batalkan Status Lunas
                </h2>
                <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-1">
                    Pembatalan kas mingguan untuk <span class="font-semibold text-[#0a0a0a] dark:text-[#fafafa]" x-text="unpayMemberName"></span> akan membuat entri reversal pada buku besar.
                </p>
            </div>
            <form method="POST" :action="unpayUrl" @submit="unpaySubmitting = true" class="p-5 space-y-4 text-left">
                @csrf
                <div>
                    <label for="unpay-reason" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">
                        Alasan Pembatalan
                    </label>
                    <textarea id="unpay-reason" name="reason" rows="2" maxlength="300"
                              placeholder="Contoh: Salah centang nama anggota"
                              class="fpk-input w-full py-2.5"></textarea>
                </div>
                <div class="flex justify-end gap-2.5 pt-1">
                    <button type="button" autofocus @click="closeUnpay()" class="fpk-btn-secondary">
                        Batal
                    </button>
                    <button type="submit" :disabled="unpaySubmitting"
                            class="min-h-11 px-4 py-2 rounded-xl text-sm font-semibold text-white bg-rose-700 hover:bg-rose-800 disabled:opacity-50 transition-colors">
                        <span x-text="unpaySubmitting ? 'Memproses...' : 'Ya, Batalkan Lunas'">Ya, Batalkan Lunas</span>
                    </button>
                </div>
            </form>
        </dialog>

        @if ($period->isOpen())
            <dialog x-ref="editPeriodDialog"
                    id="edit-period-dialog"
                    closedby="any"
                    aria-labelledby="edit-period-title"
                    class="fpk-dialog fpk-glass-surface m-auto w-[min(94vw,32rem)] rounded-2xl p-0 text-[#0a0a0a] dark:text-[#fafafa]">
                <div class="px-5 py-4 border-b border-[#e5e5e5] dark:border-white/10 text-left">
                    <h2 id="edit-period-title" class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">Ubah Detail Periode Kas</h2>
                </div>
                <form method="POST" action="{{ route('finance.cash-dues.update', $period) }}" class="p-5 space-y-4 text-left">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="edit-period-name" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Nama Periode *</label>
                        <input id="edit-period-name" type="text" name="name" value="{{ $period->name }}" required minlength="3" maxlength="120"
                               class="fpk-input w-full">
                    </div>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label for="edit-period-date" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Tanggal Periode *</label>
                            <input id="edit-period-date" type="date" name="period_date" value="{{ $period->period_date?->toDateString() }}" required
                                   class="fpk-input w-full tabular-nums">
                        </div>
                        <div>
                            <label for="edit-period-due" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Jatuh Tempo</label>
                            <input id="edit-period-due" type="date" name="due_date" value="{{ $period->due_date?->toDateString() }}"
                                   class="fpk-input w-full tabular-nums">
                        </div>
                    </div>
                    <div>
                        <label for="edit-period-amount" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Nominal (Rp)</label>
                        <input id="edit-period-amount" type="number" name="amount" value="{{ $period->amount }}" min="1" step="1"
                               @readonly($summary['paid_count'] > 0) required
                               class="fpk-input w-full tabular-nums read-only:opacity-65">
                        @if ($summary['paid_count'] > 0)
                            <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-1">Nominal terkunci karena sudah ada anggota yang melunasi periode ini.</p>
                        @endif
                    </div>
                    <div>
                        <label for="edit-period-notes" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Catatan</label>
                        <textarea id="edit-period-notes" name="notes" rows="2" maxlength="500"
                                  class="fpk-input w-full py-2.5">{{ $period->notes }}</textarea>
                    </div>
                    <div class="flex justify-end gap-2.5 pt-1">
                        <button type="button" @click="closeEditPeriod()" class="fpk-btn-secondary">
                            Batal
                        </button>
                        <button type="submit" class="fpk-btn-primary">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </dialog>

            <dialog x-ref="closePeriodDialog"
                    id="close-period-dialog"
                    closedby="closerequest"
                    aria-labelledby="close-period-title"
                    class="fpk-dialog fpk-glass-surface m-auto w-[min(94vw,28rem)] rounded-2xl p-0 text-[#0a0a0a] dark:text-[#fafafa]">
                <div class="px-5 py-4 border-b border-[#e5e5e5] dark:border-white/10 text-left">
                    <h2 id="close-period-title" class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">Tutup Periode Kas?</h2>
                    <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-1">
                        Setelah ditutup, centang lunas maupun pembatalan pada {{ $period->name }} akan dikunci sampai dibuka kembali.
                    </p>
                </div>
                <form method="POST" action="{{ route('finance.cash-dues.close', $period) }}" class="p-5 flex justify-end gap-2.5">
                    @csrf
                    <button type="button" autofocus @click="closeClosePeriod()" class="fpk-btn-secondary">
                        Batal
                    </button>
                    <button type="submit" class="fpk-btn-primary">
                        Tutup Periode
                    </button>
                </form>
            </dialog>
        @endif
    @endif
</div>
@endsection
