@extends('layouts.app')

@section('title', 'Sesi P'.$session->meeting_number)
@section('heading', 'Pertemuan '.$session->meeting_number.': '.$session->title)
@section('subheading', 'Layar tampil QR Code dinamis, PIN 6 digit, persetujuan izin, dan koreksi kehadiran')

@section('content')
@php
    $isOpen = $session->isOpen();
    $pending = $session->attendances->filter(fn ($a) => $a->status === 'izin' && str_contains((string) $a->note, 'menunggu konfirmasi admin'));
@endphp

<div class="flex flex-wrap items-center justify-between gap-3">
    <a href="{{ route('admin.sessions.index') }}" class="fpk-btn-secondary text-xs">
        Kembali ke Daftar Sesi
    </a>
    <span class="inline-flex items-center gap-2 rounded-md border px-3 py-1.5 text-xs font-semibold
        {{ $isOpen
            ? 'bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-500/12 dark:text-emerald-300 dark:border-emerald-500/30'
            : 'bg-neutral-100 text-neutral-700 border-neutral-300 dark:bg-white/[0.06] dark:text-neutral-300 dark:border-white/15' }}">
        <span class="w-2 h-2 rounded-full {{ $isOpen ? 'bg-emerald-600 dark:bg-emerald-400' : 'bg-neutral-400' }}" aria-hidden="true"></span>
        <span>{{ $isOpen ? 'Sesi Aktif' : 'Sesi Ditutup' }}</span>
    </span>
</div>

<div class="grid lg:grid-cols-5 gap-6 items-start">
    @if ($isOpen)
        <section aria-labelledby="qr-stage-heading"
                 class="lg:col-span-2 fpk-liquid-glass rounded-3xl p-6 space-y-5 text-left fpk-enter"
                 x-data="qrPanel({{ $session->id }}, @js($scanUrl))"
                 x-init="start()">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 id="qr-stage-heading" class="text-base font-bold tracking-tight text-[#0a0a0a] dark:text-[#fafafa]">Scan QR Absensi</h2>
                    <p class="text-xs text-neutral-600 dark:text-neutral-400 tabular-nums mt-0.5">
                        Rotasi token tiap <span x-text="ttl"></span> detik
                    </p>
                </div>
                <span class="shrink-0 inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-semibold tabular-nums bg-[#e1a91f]/16 text-[#854d0e] dark:text-[#e1a91f] border border-[#e1a91f]/35"
                      role="status"
                      x-text="loading ? 'Memperbarui...' : remaining + ' dtk'">
                </span>
            </div>

            {{-- Solid white QR contrast stage inside liquid glass frame --}}
            <div class="space-y-3">
                <div class="mx-auto w-72 h-72 max-w-full rounded-2xl bg-white grid place-items-center p-4 border border-black/10 shadow-sm">
                    <img :src="qrUrl" alt="QR Code Absensi Pertemuan {{ $session->meeting_number }}" width="288" height="288" class="w-full h-full object-contain" x-show="!loading">
                    <div x-show="loading" class="text-neutral-700 text-sm font-medium">Memuat QR Code...</div>
                </div>

                <div class="mx-auto w-72 max-w-full space-y-1.5" aria-label="Hitung mundur rotasi token QR">
                    <div class="flex items-center justify-between text-[11px] font-medium text-neutral-600 dark:text-neutral-400 tabular-nums">
                        <span>Masa berlaku token</span>
                        <span x-text="remaining + ' / ' + ttl + ' detik'"></span>
                    </div>
                    <div class="h-1.5 w-full rounded-full bg-black/10 dark:bg-white/12 overflow-hidden">
                        <div class="h-full w-full rounded-full bg-[#e1a91f] fpk-qr-progress transition-transform duration-100 ease-linear"
                             :style="'transform: scaleX(' + progress + ')'"></div>
                    </div>
                </div>
            </div>

            <div class="fpk-subcard p-4 text-left space-y-1">
                <p class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">PIN Cadangan 6 Digit</p>
                <p class="text-4xl sm:text-5xl font-mono font-extrabold tracking-[0.28em] tabular-nums text-[#854d0e] dark:text-[#e1a91f]" x-text="pin"></p>
            </div>

            <div class="space-y-2">
                <p class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">Tautan Halaman Scan</p>
                <div class="fpk-subcard p-3 font-mono text-xs break-all text-neutral-700 dark:text-neutral-300">
                    {{ $scanUrl }}
                </div>
                <button type="button" @click="copyLink()" class="fpk-btn-secondary w-full text-xs">
                    <span x-text="copied ? 'Tautan Scan Disalin' : 'Salin Tautan Scan'">Salin Tautan Scan</span>
                </button>
            </div>
        </section>
    @else
        <section class="lg:col-span-2 fpk-card p-6 text-left space-y-4 fpk-enter">
            <h2 class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">Sesi Sudah Ditutup</h2>
            <p class="text-sm text-neutral-600 dark:text-neutral-400">
                QR Code dan PIN tidak lagi aktif. Buka ringkasan pertemuan untuk melihat jurnal materi dan daftar hadir akhir.
            </p>
            <a href="{{ route('admin.sessions.summary', $session) }}" class="fpk-btn-primary">
                Lihat Ringkasan Pertemuan
            </a>
        </section>
    @endif

    <div class="lg:col-span-3 space-y-6">
        @if ($pending->count() && $isOpen)
            <section aria-labelledby="pending-permission-heading" class="fpk-card border-[#e1a91f]/50 overflow-hidden text-left fpk-enter" style="--enter-delay: 50ms">
                <div class="px-5 py-4 border-b border-[#e5e5e5] dark:border-white/10">
                    <h2 id="pending-permission-heading" class="text-base font-bold text-[#854d0e] dark:text-[#e1a91f] tabular-nums">
                        Pengajuan Izin Menunggu ({{ $pending->count() }})
                    </h2>
                </div>
                <div class="divide-y divide-[#e5e5e5] dark:divide-white/10">
                    @foreach ($pending as $att)
                        <div class="flex flex-col sm:flex-row sm:items-center gap-3 px-5 py-3.5">
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa]">{{ $att->user->name }}</p>
                                <p class="text-xs text-neutral-600 dark:text-neutral-400 tabular-nums mt-0.5">
                                    {{ $att->user->npm }} &middot; {{ explode(' | ', (string) $att->note)[0] }}
                                </p>
                            </div>
                            <div class="flex gap-2 shrink-0">
                                <form method="POST" action="{{ route('admin.sessions.attendance.decide', [$session, $att]) }}">
                                    @csrf
                                    <input type="hidden" name="decision" value="approve">
                                    <button type="submit" class="min-h-11 px-4 py-2 rounded-xl text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-300 hover:bg-emerald-100 dark:bg-emerald-500/12 dark:text-emerald-300 dark:border-emerald-500/30 fpk-tactile">
                                        Setujui
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.sessions.attendance.decide', [$session, $att]) }}">
                                    @csrf
                                    <input type="hidden" name="decision" value="reject">
                                    <button type="submit" class="fpk-btn-danger text-xs px-4">
                                        Tolak
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <section aria-labelledby="manual-attendance-heading" class="fpk-card overflow-hidden text-left fpk-enter" style="--enter-delay: 90ms">
            <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-[#e5e5e5] dark:border-white/10">
                <h2 id="manual-attendance-heading" class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">Daftar Kehadiran & Edit Manual</h2>
                <span class="text-xs font-semibold text-neutral-600 dark:text-neutral-400 tabular-nums">{{ $participants->count() }} akun aktif</span>
            </div>

            <div class="divide-y divide-[#e5e5e5] dark:divide-white/10 max-h-[560px] overflow-y-auto" id="attendanceList">
                @forelse ($participants as $member)
                    @php $att = $attended->get($member->id); @endphp
                    <div class="flex flex-col sm:flex-row sm:items-center gap-3 px-5 py-3.5">
                        <div class="flex items-center gap-3 flex-1 min-w-0">
                            <img src="{{ $member->avatarUrl() }}" alt="{{ $member->name }}" width="36" height="36" class="w-9 h-9 rounded-full object-cover bg-white border border-[#e5e5e5] dark:border-white/15 shrink-0">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa] truncate">{{ $member->name }}</p>
                                <p class="text-xs text-neutral-600 dark:text-neutral-400 tabular-nums">
                                    {{ $member->npm }} &middot; {{ $member->roleLabel() }}
                                    @if ($member->fpkMember?->division) &middot; {{ $member->fpkMember->division }} @endif
                                    @if ($att?->checked_in_at) &middot; {{ $att->checked_in_at->format('H:i:s') }} @endif
                                </p>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('admin.sessions.member.attendance', [$session, $member]) }}" class="flex items-center gap-2 shrink-0">
                            @csrf @method('PUT')
                            <label for="status-member-{{ $member->id }}" class="sr-only">Status kehadiran {{ $member->name }}</label>
                            <select id="status-member-{{ $member->id }}" name="status" class="fpk-input py-1.5 text-xs">
                                @foreach (['hadir' => 'Hadir', 'terlambat' => 'Terlambat', 'izin' => 'Izin', 'alfa' => 'Alfa'] as $key => $label)
                                    <option value="{{ $key }}" @selected(($att->status ?? '') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="fpk-btn-secondary text-xs px-3.5">Simpan</button>
                        </form>
                    </div>
                @empty
                    <p class="px-5 py-8 text-sm text-neutral-600 dark:text-neutral-400">Belum ada akun peserta aktif.</p>
                @endforelse
            </div>
        </section>

        @if ($isOpen)
            <section class="fpk-card p-5 text-left"
                     x-data="{
                        openClose() { if (this.$refs.closeSessionDialog && !this.$refs.closeSessionDialog.open) this.$refs.closeSessionDialog.showModal(); },
                        cancelClose() { if (this.$refs.closeSessionDialog && this.$refs.closeSessionDialog.open) this.$refs.closeSessionDialog.close(); }
                     }">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h2 class="text-sm font-bold text-[#0a0a0a] dark:text-[#fafafa]">Akhiri Sesi Pertemuan</h2>
                        <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">Anggota yang belum absen otomatis dicatat alfa saat sesi ditutup.</p>
                    </div>
                    <button type="button" @click="openClose()" class="fpk-btn-danger shrink-0">
                        Tutup Sesi & Isi Ringkasan
                    </button>
                </div>

                <dialog x-ref="closeSessionDialog"
                        id="close-session-dialog"
                        closedby="closerequest"
                        aria-labelledby="close-session-title"
                        class="fpk-dialog fpk-glass-surface m-auto w-[min(94vw,32rem)] rounded-2xl p-0 text-[#0a0a0a] dark:text-[#fafafa]">
                    <div class="px-6 py-4 border-b border-[#e5e5e5] dark:border-white/10 text-left">
                        <h2 id="close-session-title" class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">Tutup Sesi Pertemuan</h2>
                        <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">Anggota yang belum check-in akan otomatis berstatus alfa.</p>
                    </div>
                    <form method="POST" action="{{ route('admin.sessions.close', $session) }}" enctype="multipart/form-data" class="p-6 space-y-4 text-left">
                        @csrf
                        <div>
                            <label for="close-summary" class="block text-xs font-semibold mb-1.5 text-[#0a0a0a] dark:text-neutral-200">Ringkasan Materi</label>
                            <textarea id="close-summary" name="summary" rows="4" required placeholder="Tulis ringkasan hasil pertemuan..." class="fpk-input w-full py-2.5"></textarea>
                        </div>
                        <div>
                            <label for="close-doc-photo" class="block text-xs font-semibold mb-1.5 text-[#0a0a0a] dark:text-neutral-200">Foto Dokumentasi (Opsional)</label>
                            <input id="close-doc-photo" type="file" name="documentation_photo" accept="image/*"
                                   class="fpk-input w-full file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#e1a91f]/20 file:text-[#854d0e] dark:file:text-[#e1a91f]">
                        </div>
                        <div class="flex gap-2.5 pt-2">
                            <button type="button" autofocus @click="cancelClose()" class="fpk-btn-secondary flex-1">Batal</button>
                            <button type="submit" class="fpk-btn-danger flex-1">Tutup Sesi</button>
                        </div>
                    </form>
                </dialog>
            </section>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    function qrPanel(sessionId, scanUrl) {
        const defaultTtl = {{ config('mentoring.qr_ttl') }};
        return {
            loading: true,
            copied: false,
            ttl: defaultTtl,
            remaining: defaultTtl,
            progress: 1,
            expiresAt: Date.now() + defaultTtl * 1000,
            pin: '{{ $session->pin_code }}',
            qrUrl: '',
            timer: null,
            ticker: null,
            resetCountdown() {
                const durationMs = Math.max(1, Number(this.ttl) || defaultTtl) * 1000;
                this.expiresAt = Date.now() + durationMs;
                this.remaining = Math.ceil(durationMs / 1000);
                this.progress = 1;
            },
            tickCountdown() {
                const durationMs = Math.max(1, Number(this.ttl) || defaultTtl) * 1000;
                const leftMs = Math.max(0, this.expiresAt - Date.now());
                this.remaining = Math.ceil(leftMs / 1000);
                this.progress = Math.max(0, Math.min(1, leftMs / durationMs));
            },
            async refresh() {
                try {
                    const res = await fetch(`/admin/sessions/${sessionId}/token`, {
                        headers: { 'Accept': 'application/json' }
                    });

                    if (res.status === 409) {
                        clearInterval(this.timer);
                        clearInterval(this.ticker);
                        location.reload();
                        return;
                    }

                    const data = await res.json();
                    this.pin = data.pin;
                    this.ttl = Number(data.ttl) || defaultTtl;
                    this.qrUrl = `/admin/sessions/${sessionId}/qr?t=${Date.now()}`;
                    this.loading = false;
                    this.resetCountdown();
                } catch (_) {
                    this.loading = false;
                }
            },
            async copyLink() {
                try {
                    await navigator.clipboard.writeText(scanUrl);
                    this.copied = true;
                    setTimeout(() => { this.copied = false; }, 2200);
                } catch (_) {}
            },
            start() {
                this.refresh();
                this.timer = setInterval(() => this.refresh(), this.ttl * 1000);
                this.ticker = setInterval(() => this.tickCountdown(), 100);
            }
        };
    }
</script>
@endpush
