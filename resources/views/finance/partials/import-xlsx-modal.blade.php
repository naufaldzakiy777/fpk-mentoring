@if (auth()->user()?->canManageFinance())
    @php
        $flashedImportResult = session('import_result');
        $shouldAutoOpenImport = $errors->has('file') || ! empty($flashedImportResult);
    @endphp
    <div x-data="{
            fileName: '',
            submitting: false,
            errorMessage: @js($errors->first('file') ?: ''),
            result: @js($flashedImportResult),
            openModal() {
                this.errorMessage = '';
                if (this.$refs.importDialog && !this.$refs.importDialog.open) {
                    this.$refs.importDialog.showModal();
                }
            },
            closeModal() {
                if (this.$refs.importDialog && this.$refs.importDialog.open) {
                    this.$refs.importDialog.close();
                }
            },
            formatRp(val) {
                const n = Math.abs(Math.round(Number(val) || 0));
                return (val < 0 ? '-Rp ' : 'Rp ') + n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            },
            async submitImport(event) {
                const form = event.target;
                const fileInput = this.$refs.fileInput;
                if (!fileInput || !fileInput.files || !fileInput.files.length) {
                    this.errorMessage = 'Pilih berkas Excel (.xlsx) terlebih dahulu.';
                    return;
                }
                this.submitting = true;
                this.errorMessage = '';
                this.result = null;

                try {
                    const formData = new FormData(form);
                    const csrf = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: formData,
                    });
                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        const fileErr = payload?.errors?.file?.[0];
                        this.errorMessage = fileErr || payload?.message || 'Gagal memproses berkas Excel (.xlsx).';
                        return;
                    }
                    this.result = payload;
                    fileInput.value = '';
                    this.fileName = '';
                } catch (_) {
                    this.errorMessage = 'Koneksi terputus saat mengunggah berkas. Silakan coba lagi.';
                } finally {
                    this.submitting = false;
                }
            }
         }"
         x-init="
            const dlg = $refs.importDialog;
            if (dlg && !('closedBy' in HTMLDialogElement.prototype)) {
                dlg.addEventListener('click', (e) => {
                    if (e.target !== dlg) return;
                    const rect = dlg.getBoundingClientRect();
                    const inside = rect.top <= e.clientY && e.clientY <= rect.top + rect.height
                        && rect.left <= e.clientX && e.clientX <= rect.left + rect.width;
                    if (!inside) dlg.close();
                });
            }
            if (@js($shouldAutoOpenImport)) {
                $nextTick(() => openModal());
            }
         "
         @open-import-xlsx.window="openModal()">
        <dialog x-ref="importDialog"
                id="import-xlsx-dialog"
                data-import-xlsx-modal
                closedby="any"
                aria-labelledby="import-xlsx-modal-title"
                class="fpk-dialog fpk-liquid-glass m-auto w-[min(94vw,38rem)] max-h-[90dvh] overflow-y-auto rounded-2xl p-0 text-left text-[#0a0a0a] dark:text-[#fafafa]">
            <div class="flex items-start justify-between gap-3 px-5 py-4 border-b border-black/[0.08] dark:border-white/10">
                <div class="min-w-0">
                    <h2 id="import-xlsx-modal-title" class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">
                        Import Excel Keuangan (.xlsx)
                    </h2>
                    <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">
                        Khusus Bendahara &amp; Superadmin. Impor idempotent dengan auto-rekonsiliasi buku besar.
                    </p>
                </div>
                <button type="button"
                        @click="closeModal()"
                        aria-label="Tutup modal impor Excel"
                        class="min-h-10 min-w-10 grid place-items-center rounded-xl text-neutral-600 dark:text-neutral-400 hover:bg-black/[0.05] dark:hover:bg-white/[0.08] shrink-0">
                    <svg class="w-4.5 h-4.5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="p-5 space-y-5">
                <div class="fpk-subcard p-3.5 space-y-1.5 text-xs text-neutral-700 dark:text-neutral-300">
                    <p class="font-bold text-[#0a0a0a] dark:text-[#fafafa]">Panduan Singkat Format (.xlsx)</p>
                    <ul class="list-disc pl-4 space-y-1 leading-relaxed">
                        <li>Sheet matriks iuran mingguan: daftar nama anggota aktif dan kolom bulan (Juli–Oktober, dst.) per Pekan 1–4.</li>
                        <li>Sheet pengeluaran &amp; saldo awal: kolom tanggal, kategori, uraian, dan nominal Rupiah (baris Total Excel diabaikan).</li>
                        <li>Aman dijalankan berulang: data yang sudah tercatat dilewati otomatis dan Saldo Kas Akhir direkonsiliasi langsung.</li>
                    </ul>
                </div>

                <form method="POST"
                      action="{{ route('finance.import-xlsx.store') }}"
                      enctype="multipart/form-data"
                      @submit.prevent="submitImport($event)"
                      class="space-y-4">
                    @csrf
                    <div>
                        <label for="modal-finance-xlsx-file" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">
                            Pilih Berkas Microsoft Excel (.xlsx) <span aria-hidden="true" class="text-rose-700 dark:text-rose-400">*</span>
                        </label>
                        <input x-ref="fileInput"
                               id="modal-finance-xlsx-file"
                               type="file"
                               name="file"
                               accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                               required
                               @change="fileName = $event.target.files[0]?.name || ''; errorMessage = ''"
                               class="fpk-input w-full file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#e1a91f]/20 file:text-[#854d0e] dark:file:text-[#e1a91f]">
                        <p x-show="fileName" x-cloak class="mt-1.5 text-xs font-semibold text-[#854d0e] dark:text-[#e1a91f]">
                            Berkas dipilih: <span x-text="fileName"></span>
                        </p>
                        <p x-show="errorMessage" x-cloak role="alert" class="mt-1.5 text-xs font-semibold text-rose-700 dark:text-rose-400" x-text="errorMessage"></p>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2.5">
                        <button type="button" @click="closeModal()" class="fpk-btn-secondary">
                            Tutup
                        </button>
                        <button type="submit" :disabled="submitting" class="fpk-btn-primary">
                            <svg class="w-4 h-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M16 8l-4-4m0 0L8 8m4-4v12"/>
                            </svg>
                            <span x-text="submitting ? 'Memproses & Rekonsiliasi...' : 'Impor & Rekonsiliasi'">Impor &amp; Rekonsiliasi</span>
                        </button>
                    </div>
                </form>

                <template x-if="result">
                    <div data-import-xlsx-result class="space-y-3.5 pt-4 border-t border-black/[0.08] dark:border-white/10">
                        <div class="rounded-xl border border-emerald-300/80 dark:border-emerald-500/35 bg-emerald-50/80 dark:bg-emerald-500/10 px-3.5 py-2.5 text-xs font-semibold text-emerald-900 dark:text-emerald-200"
                             x-text="result.message"></div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                            <div class="fpk-subcard p-3">
                                <p class="text-[11px] text-neutral-600 dark:text-neutral-400">Periode Baru</p>
                                <p class="mt-0.5 text-base font-extrabold tabular-nums text-[#0a0a0a] dark:text-[#fafafa]"
                                   x-text="result.summary?.periods_created ?? 0"></p>
                            </div>
                            <div class="fpk-subcard p-3">
                                <p class="text-[11px] text-neutral-600 dark:text-neutral-400">Lunas Baru</p>
                                <p class="mt-0.5 text-base font-extrabold tabular-nums text-emerald-700 dark:text-emerald-400"
                                   x-text="result.summary?.payments_created ?? 0"></p>
                            </div>
                            <div class="fpk-subcard p-3">
                                <p class="text-[11px] text-neutral-600 dark:text-neutral-400">Pengeluaran Baru</p>
                                <p class="mt-0.5 text-base font-extrabold tabular-nums text-rose-700 dark:text-rose-400"
                                   x-text="result.summary?.expenses_created ?? 0"></p>
                            </div>
                            <div class="fpk-subcard p-3">
                                <p class="text-[11px] text-neutral-600 dark:text-neutral-400">Saldo Akhir</p>
                                <p class="mt-0.5 text-sm font-extrabold tabular-nums text-[#854d0e] dark:text-[#e1a91f]"
                                   x-text="formatRp(result.reconciliation?.current_balance ?? 0)"></p>
                            </div>
                        </div>

                        <div class="fpk-subcard p-3.5 space-y-1.5 text-xs">
                            <p class="font-bold text-[#0a0a0a] dark:text-[#fafafa]">Hasil Auto-Rekonsiliasi Buku Besar</p>
                            <div class="flex justify-between gap-2">
                                <span class="text-neutral-600 dark:text-neutral-400">Saldo Awal (Carry-Over)</span>
                                <span class="font-semibold tabular-nums" x-text="formatRp(result.reconciliation?.carry_over_balance ?? 0)"></span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-neutral-600 dark:text-neutral-400">Pemasukan Kas Operasional</span>
                                <span class="font-semibold tabular-nums text-emerald-700 dark:text-emerald-400" x-text="'+' + formatRp(result.reconciliation?.net_income ?? 0)"></span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-neutral-600 dark:text-neutral-400">Total Pengeluaran</span>
                                <span class="font-semibold tabular-nums text-rose-700 dark:text-rose-400" x-text="'-' + formatRp(result.reconciliation?.net_expense ?? 0)"></span>
                            </div>
                            <div class="flex justify-between gap-2 pt-1.5 border-t border-black/[0.08] dark:border-white/10 font-bold">
                                <span>Saldo Kas Akhir</span>
                                <span class="tabular-nums text-[#0a0a0a] dark:text-[#fafafa]" x-text="formatRp(result.reconciliation?.current_balance ?? 0)"></span>
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <button type="button" onclick="window.location.reload()" class="fpk-btn-secondary !text-xs">
                                Muat Ulang Data Halaman
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </dialog>
    </div>
@endif
