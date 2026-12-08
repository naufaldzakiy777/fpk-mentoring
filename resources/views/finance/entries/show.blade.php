@extends('layouts.app')

@section('title', 'Detail Transaksi '.$entry->code)
@section('heading', 'Detail Transaksi '.$entry->code)
@section('subheading', 'Jejak audit buku besar dan bukti nota transaksi')

@section('content')
@include('finance.partials.subnav')

@php
    $canManage = auth()->user()?->canManageFinance() === true;
    $isReversed = $entry->isReversed();
    $isReversal = $entry->type === 'reversal';
    $signed = $entry->signedAmount();
@endphp

<div x-data="{
        voidSubmitting: false,
        openVoid() {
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
     class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('finance.entries.index') }}" class="fpk-btn-secondary">
            Kembali ke Buku Besar
        </a>

        @if ($canManage && ! $isReversal && ! $isReversed)
            <button type="button" @click="openVoid()" class="fpk-btn-danger">
                Void / Koreksi Transaksi
            </button>
        @endif
    </div>

    <div class="grid lg:grid-cols-12 gap-6">
        <section aria-labelledby="entry-detail-heading" class="lg:col-span-7 fpk-card p-5 sm:p-6 space-y-5 text-left fpk-enter">
            <div class="flex flex-wrap items-start justify-between gap-4 pb-4 border-b border-[#e5e5e5] dark:border-white/10">
                <div>
                    <p class="font-mono text-xs font-semibold text-[#854d0e] dark:text-[#e1a91f]">{{ $entry->code }}</p>
                    <h2 id="entry-detail-heading" class="mt-1 text-lg font-bold text-[#0a0a0a] dark:text-[#fafafa]">
                        {{ $entry->description }}
                    </h2>
                </div>
                <p class="text-2xl font-extrabold tabular-nums {{ $isReversed ? 'line-through opacity-75 text-neutral-600 dark:text-neutral-400' : ($signed >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400') }}">
                    {{ $signed >= 0 ? '+' : '-' }}Rp {{ number_format(abs($signed), 0, ',', '.') }}
                </p>
            </div>

            <dl class="grid sm:grid-cols-2 gap-4 text-sm">
                <div>
                    <dt class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">Tanggal Transaksi</dt>
                    <dd class="mt-1 font-semibold tabular-nums text-[#0a0a0a] dark:text-[#fafafa]">{{ $entry->entry_date?->format('d M Y') }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">Kategori</dt>
                    <dd class="mt-1 font-semibold text-[#0a0a0a] dark:text-[#fafafa]">
                        {{ $entry->category?->name ?? '-' }}
                        @if ($entry->category)
                            <span class="font-mono text-xs text-neutral-600 dark:text-neutral-400">({{ $entry->category->code }})</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">Dicatat Oleh</dt>
                    <dd class="mt-1 font-semibold text-[#0a0a0a] dark:text-[#fafafa]">
                        {{ $entry->creator?->name ?? '-' }}
                        @if ($entry->creator)
                            <span class="text-xs font-normal text-neutral-600 dark:text-neutral-400">({{ $entry->creator->roleLabel() }})</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">Status Audit</dt>
                    <dd class="mt-1">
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
                                Pemasukan Aktif
                            </span>
                        @else
                            <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-semibold bg-rose-50 text-rose-800 border-rose-300 dark:bg-rose-500/12 dark:text-rose-300 dark:border-rose-500/30">
                                Pengeluaran Aktif
                            </span>
                        @endif
                    </dd>
                </div>
            </dl>

            @if ($entry->reversesEntry)
                <div class="rounded-xl p-4 bg-amber-50 dark:bg-[#e1a91f]/12 border border-amber-300 dark:border-[#e1a91f]/35 text-sm">
                    <p class="font-semibold text-amber-900 dark:text-[#e1a91f]">Entri Koreksi Pembalik</p>
                    <p class="text-xs text-neutral-700 dark:text-neutral-300 mt-1">
                        Entri ini membalik transaksi asal
                        <a href="{{ route('finance.entries.show', $entry->reversesEntry) }}" class="font-mono font-semibold text-[#854d0e] dark:text-[#e1a91f] hover:underline">
                            {{ $entry->reversesEntry->code }}
                        </a>.
                    </p>
                </div>
            @endif

            @if ($entry->reversedByEntry)
                <div class="rounded-xl p-4 bg-rose-50 dark:bg-rose-500/12 border border-rose-300 dark:border-rose-500/30 text-sm">
                    <p class="font-semibold text-rose-800 dark:text-rose-300">Transaksi Telah Dibatalkan</p>
                    <p class="text-xs text-neutral-700 dark:text-neutral-300 mt-1">
                        Dibatalkan melalui entri koreksi
                        <a href="{{ route('finance.entries.show', $entry->reversedByEntry) }}" class="font-mono font-semibold text-[#854d0e] dark:text-[#e1a91f] hover:underline">
                            {{ $entry->reversedByEntry->code }}
                        </a>.
                    </p>
                </div>
            @endif
        </section>

        <section aria-labelledby="entry-receipt-heading" class="lg:col-span-5 fpk-card p-5 sm:p-6 space-y-4 text-left fpk-enter" style="--enter-delay: 70ms">
            <h2 id="entry-receipt-heading" class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">Bukti Nota</h2>
            @if ($entry->receipt_path)
                <div class="rounded-xl border border-[#e5e5e5] dark:border-white/10 bg-[#f5f5f5] dark:bg-[#050505] p-3">
                    <img src="{{ $entry->receiptUrl() }}"
                         alt="Bukti nota transaksi {{ $entry->code }}"
                         width="800"
                         height="600"
                         class="w-full max-h-96 object-contain rounded-lg">
                </div>
                <a href="{{ $entry->receiptUrl() }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="fpk-btn-secondary">
                    Buka Gambar Ukuran Penuh
                </a>
            @else
                <div class="rounded-xl border border-dashed border-neutral-300 dark:border-white/15 p-6 text-left">
                    <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa]">Tidak ada lampiran bukti nota.</p>
                    <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-1">Transaksi ini dicatat tanpa file foto nota.</p>
                </div>
            @endif
        </section>
    </div>

    @if ($canManage && ! $isReversal && ! $isReversed)
        <dialog x-ref="voidDialog"
                id="void-detail-dialog"
                closedby="closerequest"
                aria-labelledby="void-detail-title"
                class="fpk-dialog fpk-glass-surface m-auto w-[min(94vw,32rem)] rounded-2xl p-0 text-[#0a0a0a] dark:text-[#fafafa]">
            <div class="px-5 py-4 border-b border-[#e5e5e5] dark:border-white/10 text-left">
                <h2 id="void-detail-title" class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">
                    Konfirmasi Void {{ $entry->code }}
                </h2>
                <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-1">
                    Sistem akan menerbitkan entri koreksi sebesar <span class="tabular-nums font-semibold text-[#0a0a0a] dark:text-[#fafafa]">Rp {{ number_format($entry->amount, 0, ',', '.') }}</span> secara otomatis.
                </p>
            </div>
            <form method="POST" action="{{ route('finance.entries.reverse', $entry) }}" @submit="voidSubmitting = true" class="p-5 space-y-4 text-left">
                @csrf
                <div>
                    <label for="detail-void-reason" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">
                        Alasan Void / Koreksi <span aria-hidden="true" class="text-rose-700 dark:text-rose-400">*</span>
                    </label>
                    <textarea id="detail-void-reason" name="reason" rows="3" minlength="3" maxlength="300" required
                              placeholder="Tuliskan alasan pembatalan transaksi ini"
                              class="fpk-input w-full py-2.5"></textarea>
                </div>
                <div>
                    <label for="detail-void-date" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Tanggal Koreksi</label>
                    <input id="detail-void-date" type="date" name="entry_date" value="{{ now()->toDateString() }}"
                           class="fpk-input w-full tabular-nums">
                </div>
                <div class="flex justify-end gap-2.5 pt-2">
                    <button type="button" autofocus @click="closeVoid()" class="fpk-btn-secondary">
                        Batal
                    </button>
                    <button type="submit" :disabled="voidSubmitting"
                            class="min-h-11 px-4 py-2 rounded-xl text-sm font-semibold text-white bg-rose-700 hover:bg-rose-800 disabled:opacity-50 fpk-tactile">
                        <span x-text="voidSubmitting ? 'Memproses...' : 'Konfirmasi Void'">Konfirmasi Void</span>
                    </button>
                </div>
            </form>
        </dialog>
    @endif
</div>
@endsection
