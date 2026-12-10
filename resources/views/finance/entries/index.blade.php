@extends('layouts.app')

@section('title', 'Buku Besar Kas')
@section('heading', 'Buku Besar Kas')
@section('subheading', 'Pencatatan transaksi pemasukan, pengeluaran, bukti nota, dan koreksi void permanen')

@section('content')
@include('finance.partials.subnav')

@php
    $canManage = auth()->user()?->canManageFinance() === true;
    $carryOver = (int) ($summary['carry_over_balance'] ?? 0);
    $periodLabel = $summary['operational_period_label'] ?? null;
    $hasCreateErrors = $errors->hasAny(['type', 'category_id', 'amount', 'entry_date', 'description', 'receipt']);
    $initialType = old('type', 'income');
    $entriesFilterCount = collect(['search', 'type', 'category_id', 'date_from', 'date_to'])
        ->filter(fn ($k) => request()->filled($k))->count();
    $categoryPayload = $categories->map(fn ($c) => [
        'id' => (string) $c->id,
        'type' => $c->type,
        'label' => $c->name.' ('.$c->code.')',
    ])->values();
@endphp

<div x-data="{
        showForm: @js($hasCreateErrors || request()->boolean('create')),
        txType: @js($initialType),
        selectedCategory: @js((string) old('category_id', '')),
        categories: @js($categoryPayload),
        submitting: false,
        receiptName: '',
        voidUrl: '',
        voidCode: '',
        voidDescription: '',
        voidAmount: '',
        voidSubmitting: false,
        get filteredCategories() {
            return this.categories.filter((c) => c.type === this.txType);
        },
        syncCategory() {
            const exists = this.filteredCategories.some((c) => c.id === String(this.selectedCategory));
            if (!exists) {
                this.selectedCategory = this.filteredCategories[0]?.id ?? '';
            }
        },
        openVoid(detail) {
            this.voidUrl = detail.url;
            this.voidCode = detail.code;
            this.voidDescription = detail.description;
            this.voidAmount = detail.amount;
            this.voidSubmitting = false;
            if (this.$refs.voidDialog && !this.$refs.voidDialog.open) {
                this.$refs.voidDialog.showModal();
            }
        },
        closeVoid() {
            if (this.$refs.voidDialog && this.$refs.voidDialog.open) {
                this.$refs.voidDialog.close();
            }
        }
     }"
     x-init="syncCategory(); $watch('txType', () => syncCategory())"
     class="space-y-6">

    <section aria-labelledby="entries-summary-heading" class="fpk-liquid-glass rounded-3xl p-5 sm:p-6 fpk-enter">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
            <div class="grid sm:grid-cols-2 {{ $carryOver > 0 ? 'lg:grid-cols-4' : 'lg:grid-cols-3' }} gap-4 sm:gap-5 flex-1 text-left">
                <div>
                    <h2 id="entries-summary-heading" class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">Saldo Kas Akhir</h2>
                    <p class="mt-1 text-2xl sm:text-3xl font-extrabold tracking-tight tabular-nums {{ $balance < 0 ? 'text-rose-700 dark:text-rose-400' : 'text-[#0a0a0a] dark:text-[#fafafa]' }}">
                        Rp {{ number_format($balance, 0, ',', '.') }}
                    </p>
                </div>
                @if ($carryOver > 0)
                    <div>
                        <p class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">Saldo Awal (Carry-Over)</p>
                        <p class="mt-1 text-xl font-bold tabular-nums text-[#0a0a0a] dark:text-[#fafafa]">
                            Rp {{ number_format($carryOver, 0, ',', '.') }}
                        </p>
                    </div>
                @endif
                <div>
                    <p class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">
                        Pemasukan Kas{{ $periodLabel ? ' ('.$periodLabel.')' : '' }}
                    </p>
                    <p class="mt-1 text-xl font-bold tabular-nums text-emerald-700 dark:text-emerald-400">
                        +Rp {{ number_format($summary['net_income'], 0, ',', '.') }}
                    </p>
                </div>
                <div>
                    <p class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">Total Pengeluaran</p>
                    <p class="mt-1 text-xl font-bold tabular-nums text-rose-700 dark:text-rose-400">
                        -Rp {{ number_format($summary['net_expense'], 0, ',', '.') }}
                    </p>
                </div>
            </div>

            @if ($canManage)
                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <button type="button"
                            @click="$dispatch('open-import-xlsx')"
                            data-open-import-xlsx
                            class="fpk-btn-secondary">
                        <svg class="w-4 h-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M16 8l-4-4m0 0L8 8m4-4v12"/>
                        </svg>
                        <span>Import Excel (.xlsx)</span>
                    </button>
                    <button type="button"
                            @click="showForm = !showForm"
                            :aria-expanded="showForm.toString()"
                            aria-controls="create-entry-panel"
                            class="fpk-btn-primary">
                        <svg class="w-4 h-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span x-text="showForm ? 'Tutup Form Transaksi' : 'Catat Transaksi Baru'">Catat Transaksi Baru</span>
                    </button>
                </div>
            @endif
        </div>
    </section>

    @if ($canManage)
        <section id="create-entry-panel"
                 x-show="showForm"
                 x-cloak
                 aria-labelledby="create-entry-heading"
                 class="fpk-card p-5 sm:p-6">
            <div class="mb-5 text-left">
                <h2 id="create-entry-heading" class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">
                    Catat Transaksi Pemasukan atau Pengeluaran
                </h2>
                <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">
                    Entri yang tersimpan bersifat permanen. Jika terjadi kesalahan pencatatan, gunakan tombol Void / Koreksi pada baris transaksi.
                </p>
            </div>

            <form method="POST"
                  action="{{ route('finance.entries.store') }}"
                  enctype="multipart/form-data"
                  @submit="submitting = true"
                  class="space-y-5 text-left">
                @csrf

                <fieldset>
                    <legend class="text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-2">
                        Tipe Transaksi <span aria-hidden="true" class="text-rose-700 dark:text-rose-400">*</span>
                    </legend>
                    <div class="grid sm:grid-cols-2 gap-3 max-w-md">
                        <label for="tx-type-income"
                               class="min-h-11 flex items-center gap-3 px-4 py-2.5 rounded-xl border transition-colors"
                               :class="txType === 'income' ? 'border-emerald-600 bg-emerald-50 dark:bg-emerald-500/12 text-emerald-800 dark:text-emerald-300 font-semibold' : 'border-[#e5e5e5] dark:border-white/12 bg-[#fafafa] dark:bg-[#080808] text-neutral-700 dark:text-neutral-300'">
                            <input id="tx-type-income" type="radio" name="type" value="income" x-model="txType" required class="accent-emerald-700">
                            <span class="text-sm">Pemasukan</span>
                        </label>
                        <label for="tx-type-expense"
                               class="min-h-11 flex items-center gap-3 px-4 py-2.5 rounded-xl border transition-colors"
                               :class="txType === 'expense' ? 'border-rose-600 bg-rose-50 dark:bg-rose-500/12 text-rose-800 dark:text-rose-300 font-semibold' : 'border-[#e5e5e5] dark:border-white/12 bg-[#fafafa] dark:bg-[#080808] text-neutral-700 dark:text-neutral-300'">
                            <input id="tx-type-expense" type="radio" name="type" value="expense" x-model="txType" required class="accent-rose-700">
                            <span class="text-sm">Pengeluaran</span>
                        </label>
                    </div>
                </fieldset>

                <div class="grid md:grid-cols-3 gap-4">
                    <div>
                        <label for="tx-category" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">
                            Kategori <span aria-hidden="true" class="text-rose-700 dark:text-rose-400">*</span>
                        </label>
                        <select id="tx-category"
                                name="category_id"
                                x-model="selectedCategory"
                                required
                                class="fpk-input w-full">
                            <template x-for="cat in filteredCategories" :key="cat.id">
                                <option :value="cat.id" x-text="cat.label" :selected="cat.id === String(selectedCategory)"></option>
                            </template>
                        </select>
                        @error('category_id')
                            <p class="text-xs text-rose-700 dark:text-rose-400 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="tx-amount" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">
                            Nominal (Rp) <span aria-hidden="true" class="text-rose-700 dark:text-rose-400">*</span>
                        </label>
                        <input id="tx-amount"
                               type="number"
                               name="amount"
                               inputmode="numeric"
                               min="1"
                               step="1"
                               required
                               value="{{ old('amount') }}"
                               placeholder="Contoh: 25000"
                               aria-describedby="tx-amount-hint"
                               class="fpk-input w-full tabular-nums">
                        <p id="tx-amount-hint" class="text-xs text-neutral-600 dark:text-neutral-400 mt-1">Bilangan bulat Rupiah tanpa titik atau koma.</p>
                        @error('amount')
                            <p class="text-xs text-rose-700 dark:text-rose-400 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="tx-date" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">
                            Tanggal Transaksi <span aria-hidden="true" class="text-rose-700 dark:text-rose-400">*</span>
                        </label>
                        <input id="tx-date"
                               type="date"
                               name="entry_date"
                               required
                               value="{{ old('entry_date', now()->toDateString()) }}"
                               class="fpk-input w-full tabular-nums">
                        @error('entry_date')
                            <p class="text-xs text-rose-700 dark:text-rose-400 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid md:grid-cols-2 gap-4">
                    <div>
                        <label for="tx-description" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">
                            Uraian Transaksi <span aria-hidden="true" class="text-rose-700 dark:text-rose-400">*</span>
                        </label>
                        <textarea id="tx-description"
                                  name="description"
                                  rows="3"
                                  minlength="3"
                                  maxlength="500"
                                  required
                                  placeholder="Contoh: Pembelian konsumsi rapat koordinasi pengurus FPK"
                                  class="fpk-input w-full py-2.5">{{ old('description') }}</textarea>
                        @error('description')
                            <p class="text-xs text-rose-700 dark:text-rose-400 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="tx-receipt" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">
                            Foto Bukti Nota (Opsional)
                        </label>
                        <input id="tx-receipt"
                               type="file"
                               name="receipt"
                               accept="image/jpeg,image/png,image/webp"
                               aria-describedby="tx-receipt-hint"
                               @change="receiptName = $event.target.files[0]?.name || ''"
                               class="fpk-input w-full file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-amber-50 file:text-[#854d0e] dark:file:bg-[#e1a91f]/15 dark:file:text-[#e1a91f]">
                        <p id="tx-receipt-hint" class="text-xs text-neutral-600 dark:text-neutral-400 mt-1">
                            Format JPG, PNG, atau WEBP maksimal 4 MB. Disimpan di penyimpanan privat.
                        </p>
                        <p x-show="receiptName" x-cloak class="text-xs font-semibold text-[#854d0e] dark:text-[#e1a91f] mt-1">
                            Berkas dipilih: <span x-text="receiptName"></span>
                        </p>
                        @error('receipt')
                            <p class="text-xs text-rose-700 dark:text-rose-400 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-3 pt-3 border-t border-[#e5e5e5] dark:border-white/10">
                    <button type="button" @click="showForm = false" class="fpk-btn-secondary">
                        Batal
                    </button>
                    <button type="submit" :disabled="submitting" class="fpk-btn-primary">
                        <span x-text="submitting ? 'Menyimpan...' : 'Simpan ke Buku Besar'">Simpan ke Buku Besar</span>
                    </button>
                </div>
            </form>
        </section>
    @endif

    <section aria-label="Grafik arus kas buku besar" class="fpk-card p-5 sm:p-6 fpk-enter" style="--enter-delay: 45ms">
        <x-cashflow-chart :chart="$cashflowChart" id-prefix="entries" />
    </section>

    <section aria-labelledby="entries-table-title" class="fpk-card overflow-hidden fpk-enter" style="--enter-delay: 70ms">
        <div class="p-5 sm:p-6 border-b border-[#e5e5e5] dark:border-white/10 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-left">
                <div>
                    <h2 id="entries-table-title" class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">Daftar Mutasi Buku Besar</h2>
                    <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">
                        @if ($canManage)
                            Gunakan filter di bawah untuk menelusuri mutasi atau melakukan void pada entri yang keliru.
                        @else
                            Tampilan baca-saja daftar mutasi buku besar kas FPK.
                        @endif
                    </p>
                </div>
                <p class="text-xs font-semibold tabular-nums text-neutral-600 dark:text-neutral-400 shrink-0">
                    {{ number_format($entries->total(), 0, ',', '.') }} entri
                </p>
            </div>

            <search>
                <x-collapsible-filter id="entries-filter-panel"
                                      label="Filter Mutasi Buku Besar"
                                      :active-count="$entriesFilterCount"
                                      :reset-url="route('finance.entries.index')">
                    <form method="GET" action="{{ route('finance.entries.index') }}" class="grid sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end text-left">
                        <div class="lg:col-span-2">
                            <label for="filter-entry-search" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Cari Kode / Uraian</label>
                            <input id="filter-entry-search" type="search" name="search" value="{{ request('search') }}"
                                   placeholder="FIN-... atau keterangan"
                                   class="fpk-input w-full">
                        </div>

                        <div>
                            <label for="filter-entry-type" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Tipe</label>
                            <select id="filter-entry-type" name="type" class="fpk-input w-full">
                                <option value="">Semua Tipe</option>
                                <option value="income" @selected(request('type') === 'income')>Pemasukan</option>
                                <option value="expense" @selected(request('type') === 'expense')>Pengeluaran</option>
                                <option value="reversal" @selected(request('type') === 'reversal')>Koreksi / Reversal</option>
                            </select>
                        </div>

                        <div>
                            <label for="filter-entry-from" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Dari Tanggal</label>
                            <input id="filter-entry-from" type="date" name="date_from" value="{{ request('date_from') }}"
                                   class="fpk-input w-full tabular-nums">
                        </div>

                        <div>
                            <label for="filter-entry-to" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Sampai Tanggal</label>
                            <input id="filter-entry-to" type="date" name="date_to" value="{{ request('date_to') }}"
                                   class="fpk-input w-full tabular-nums">
                        </div>

                        <div class="flex gap-2">
                            <button type="submit" class="fpk-btn-secondary flex-1">
                                Filter
                            </button>
                            @if ($entriesFilterCount > 0)
                                <a href="{{ route('finance.entries.index') }}" class="fpk-btn-secondary">
                                    Reset
                                </a>
                            @endif
                        </div>
                    </form>
                </x-collapsible-filter>
            </search>
        </div>

        {{-- Mobile vertical cards (< md) --}}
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

                        <div class="flex flex-wrap items-center gap-2">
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
                            @if ($canManage && ! $isReversal && ! $isReversed)
                                <button type="button"
                                        @click="openVoid({
                                            url: @js(route('finance.entries.reverse', $entry)),
                                            code: @js($entry->code),
                                            description: @js($entry->description),
                                            amount: @js(number_format($entry->amount, 0, ',', '.'))
                                        })"
                                        class="fpk-btn-danger !min-h-10 !px-3 !py-1.5 !text-xs">
                                    Void / Koreksi
                                </button>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="p-5 space-y-1">
                    <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa]">Belum ada transaksi pada buku besar.</p>
                    <p class="text-xs text-neutral-600 dark:text-neutral-400">
                        @if ($canManage)
                            Klik tombol Catat Transaksi Baru di atas untuk mulai mencatat pemasukan atau pengeluaran kas.
                        @else
                            Transaksi yang dicatat bendahara akan muncul di halaman ini.
                        @endif
                    </p>
                </div>
            @endforelse
        </div>

        {{-- Desktop table (>= md) --}}
        <div tabindex="0" role="region" aria-labelledby="entries-table-title" class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead>
                    <tr class="fpk-table-head">
                        <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Tanggal</th>
                        <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Kode</th>
                        <th scope="col" class="px-5 py-3.5">Kategori & Uraian</th>
                        <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Status</th>
                        <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Nota</th>
                        <th scope="col" class="px-5 py-3.5 text-right whitespace-nowrap">Nominal (Rp)</th>
                        @if ($canManage)
                            <th scope="col" class="px-5 py-3.5 text-right whitespace-nowrap">Aksi</th>
                        @endif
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
                            <td class="px-5 py-3.5 min-w-60">
                                <p class="font-semibold text-[#0a0a0a] dark:text-[#fafafa] {{ $isReversed ? 'line-through decoration-rose-500/70' : '' }}">
                                    {{ $entry->description }}
                                </p>
                                <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">
                                    {{ $entry->category?->name ?? '-' }} &middot; {{ $entry->creator?->name ?? '-' }}
                                </p>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if ($isReversal)
                                    <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-semibold bg-amber-50 text-amber-900 border-amber-300 dark:bg-[#e1a91f]/15 dark:text-[#e1a91f] dark:border-[#e1a91f]/35">
                                        Koreksi / Reversal
                                    </span>
                                    @if ($entry->reversesEntry)
                                        <p class="text-xs font-mono text-neutral-600 dark:text-neutral-400 mt-1">Balik {{ $entry->reversesEntry->code }}</p>
                                    @endif
                                @elseif ($isReversed)
                                    <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-semibold bg-rose-50 text-rose-800 border-rose-300 dark:bg-rose-500/12 dark:text-rose-300 dark:border-rose-500/30">
                                        Dibatalkan (Void)
                                    </span>
                                    @if ($entry->reversedByEntry)
                                        <p class="text-xs font-mono text-neutral-600 dark:text-neutral-400 mt-1">Oleh {{ $entry->reversedByEntry->code }}</p>
                                    @endif
                                @elseif ($entry->type === 'income')
                                    <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-semibold bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-500/12 dark:text-emerald-300 dark:border-emerald-500/30">
                                        Pemasukan
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-semibold bg-rose-50 text-rose-800 border-rose-300 dark:bg-rose-500/12 dark:text-rose-300 dark:border-rose-500/30">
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
                                        Lihat Nota
                                    </button>
                                @else
                                    <span class="text-xs text-neutral-600 dark:text-neutral-400">Tanpa nota</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap font-bold tabular-nums {{ $isReversed ? 'line-through opacity-75 text-neutral-600 dark:text-neutral-400' : ($signed >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400') }}">
                                {{ $signed >= 0 ? '+' : '-' }}Rp {{ number_format(abs($signed), 0, ',', '.') }}
                            </td>
                            @if ($canManage)
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    @if (! $isReversal && ! $isReversed)
                                        <button type="button"
                                                @click="openVoid({
                                                    url: @js(route('finance.entries.reverse', $entry)),
                                                    code: @js($entry->code),
                                                    description: @js($entry->description),
                                                    amount: @js(number_format($entry->amount, 0, ',', '.'))
                                                })"
                                                class="fpk-btn-danger !px-3.5 !py-2 !text-xs">
                                            Void / Koreksi
                                        </button>
                                    @else
                                        <span class="text-xs text-neutral-600 dark:text-neutral-400">Terkunci</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canManage ? 7 : 6 }}" class="px-5 py-10 text-left">
                                <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa]">Belum ada transaksi pada buku besar.</p>
                                <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-1">
                                    @if ($canManage)
                                        Klik tombol Catat Transaksi Baru di atas untuk mulai mencatat pemasukan atau pengeluaran kas.
                                    @else
                                        Transaksi yang dicatat bendahara akan muncul di halaman ini.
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

    @if ($canManage)
        <dialog x-ref="voidDialog"
                id="void-entry-dialog"
                closedby="closerequest"
                aria-labelledby="void-dialog-title"
                class="fpk-dialog fpk-glass-surface m-auto w-[min(94vw,32rem)] rounded-2xl p-0 text-[#0a0a0a] dark:text-[#fafafa]">
            <div class="px-5 py-4 border-b border-[#e5e5e5] dark:border-white/10 text-left">
                <h2 id="void-dialog-title" class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">
                    Konfirmasi Void / Koreksi Transaksi
                </h2>
                <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-1">
                    Entri <span class="font-mono font-semibold text-[#0a0a0a] dark:text-[#fafafa]" x-text="voidCode"></span>
                    senilai <span class="font-bold tabular-nums text-[#0a0a0a] dark:text-[#fafafa]" x-text="'Rp ' + voidAmount"></span>
                    akan dibalik dengan entri koreksi permanen.
                </p>
            </div>

            <form method="POST" :action="voidUrl" @submit="voidSubmitting = true" class="p-5 space-y-4 text-left">
                @csrf
                <div class="fpk-subcard p-3 text-xs text-neutral-700 dark:text-neutral-300">
                    <span class="font-semibold">Uraian asal:</span>
                    <span x-text="voidDescription"></span>
                </div>

                <div>
                    <label for="void-reason" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">
                        Alasan Void / Koreksi <span aria-hidden="true" class="text-rose-700 dark:text-rose-400">*</span>
                    </label>
                    <textarea id="void-reason"
                              name="reason"
                              rows="3"
                              minlength="3"
                              maxlength="300"
                              required
                              placeholder="Jelaskan alasan pembatalan, misalnya salah nominal atau duplikat input"
                              class="fpk-input w-full py-2.5"></textarea>
                </div>

                <div>
                    <label for="void-date" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">
                        Tanggal Pencatatan Koreksi
                    </label>
                    <input id="void-date"
                           type="date"
                           name="entry_date"
                           value="{{ now()->toDateString() }}"
                           class="fpk-input w-full tabular-nums">
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2.5 pt-2">
                    <button type="button" autofocus @click="closeVoid()" class="fpk-btn-secondary">
                        Batal
                    </button>
                    <button type="submit"
                            :disabled="voidSubmitting"
                            class="min-h-11 px-4 py-2 rounded-xl text-sm font-semibold text-white bg-rose-700 hover:bg-rose-800 disabled:opacity-50 fpk-tactile">
                        <span x-text="voidSubmitting ? 'Memproses...' : 'Konfirmasi Void'">Konfirmasi Void</span>
                    </button>
                </div>
            </form>
        </dialog>
    @endif
</div>

@include('finance.partials.receipt-modal')
@include('finance.partials.import-xlsx-modal')
@endsection
