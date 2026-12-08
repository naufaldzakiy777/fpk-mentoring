<div x-data="{
        url: '',
        code: '',
        description: '',
        amount: '',
        loading: false,
        failed: false,
        openReceipt(detail) {
            this.url = detail.url || '';
            this.code = detail.code || '';
            this.description = detail.description || '';
            this.amount = detail.amount || '';
            this.loading = true;
            this.failed = false;
            if (this.$refs.dialog && !this.$refs.dialog.open) {
                this.$refs.dialog.showModal();
            }
        },
        closeReceipt() {
            if (this.$refs.dialog && this.$refs.dialog.open) {
                this.$refs.dialog.close();
            }
        }
     }"
     @open-receipt.window="openReceipt($event.detail)">
    <dialog x-ref="dialog"
            id="receipt-preview-dialog"
            closedby="any"
            aria-labelledby="receipt-preview-title"
            class="fpk-dialog fpk-glass-surface m-auto w-[min(94vw,44rem)] max-h-[90dvh] rounded-2xl p-0 text-[#0a0a0a] dark:text-[#fafafa]">
        <div class="flex items-start justify-between gap-4 px-5 py-4 border-b border-[#e5e5e5] dark:border-white/10">
            <div class="min-w-0 text-left">
                <h2 id="receipt-preview-title" class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">
                    Bukti Nota <span class="font-mono text-sm text-[#854d0e] dark:text-[#e1a91f]" x-text="code"></span>
                </h2>
                <p class="mt-0.5 text-xs text-neutral-600 dark:text-neutral-400 truncate" x-text="description"></p>
            </div>
            <button type="button"
                    @click="closeReceipt()"
                    aria-label="Tutup pratinjau nota"
                    class="min-h-11 min-w-11 shrink-0 grid place-items-center rounded-xl text-neutral-600 dark:text-neutral-300 hover:bg-black/5 dark:hover:bg-white/[0.08] fpk-tactile">
                <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="p-5 space-y-4 overflow-y-auto max-h-[72dvh]">
            <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                <span class="text-neutral-600 dark:text-neutral-400">Nominal transaksi:</span>
                <span class="font-bold tabular-nums text-[#0a0a0a] dark:text-[#fafafa]" x-text="'Rp ' + amount"></span>
            </div>

            <div class="relative rounded-xl border border-[#e5e5e5] dark:border-white/10 bg-[#f5f5f5] dark:bg-[#050505] p-3 min-h-56 grid place-items-center">
                <p x-show="loading && !failed" role="status" class="text-sm font-medium text-neutral-600 dark:text-neutral-400">
                    Memuat gambar bukti nota...
                </p>

                <div x-show="failed" x-cloak class="text-left space-y-1.5 py-6 px-4 max-w-md">
                    <p class="text-sm font-semibold text-rose-700 dark:text-rose-400">Gambar bukti nota tidak dapat dimuat.</p>
                    <p class="text-xs text-neutral-600 dark:text-neutral-400">Periksa koneksi atau buka berkas asli melalui tombol di bawah.</p>
                </div>

                <template x-if="url">
                    <img :src="url"
                         :alt="'Bukti nota transaksi ' + code"
                         width="960"
                         height="720"
                         x-show="!failed"
                         @load="loading = false; failed = false"
                         x-on:error="loading = false; failed = true"
                         class="max-h-[58dvh] w-auto max-w-full rounded-lg object-contain">
                </template>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2.5 px-5 py-4 border-t border-[#e5e5e5] dark:border-white/10">
            <a :href="url"
               target="_blank"
               rel="noopener noreferrer"
               class="fpk-btn-secondary">
                Buka Ukuran Penuh
            </a>
            <button type="button"
                    @click="closeReceipt()"
                    class="fpk-btn-primary">
                Tutup
            </button>
        </div>
    </dialog>
</div>
