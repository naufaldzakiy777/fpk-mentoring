@extends('layouts.app')

@section('title', 'Scan Absensi')
@section('heading', 'Scan QR & Input PIN')
@section('subheading', 'Arahkan kamera ke QR Code sesi atau masukkan PIN 6 digit dari pengurus')

@push('head')
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js" defer></script>
@endpush

@section('content')
<div class="max-w-2xl mx-auto space-y-6 text-left" x-data="scanPanel()">

    @if ($session)
        <section class="fpk-liquid-glass rounded-2xl p-5 border-emerald-500/40 dark:border-emerald-500/35 fpk-enter">
            <div class="inline-flex items-center gap-2 text-xs font-semibold text-emerald-700 dark:text-emerald-400">
                <span class="w-2 h-2 rounded-full bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                <span>Sesi Aktif</span>
            </div>
            <p class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa] mt-1">
                Pertemuan {{ $session->meeting_number }}: {{ $session->title }}
            </p>
            <p class="text-xs text-neutral-600 dark:text-neutral-400 tabular-nums mt-0.5">
                Dibuka {{ optional($session->opened_at)->format('d M Y H:i') }} &middot; Toleransi keterlambatan {{ $session->late_after_minutes }} menit
            </p>
        </section>
    @else
        <section class="fpk-liquid-glass rounded-2xl p-5 border-amber-500/40 fpk-enter">
            <p class="text-sm font-semibold text-[#854d0e] dark:text-[#e1a91f]">Belum ada sesi absensi aktif saat ini.</p>
            <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-1">Tunggu admin membuka sesi pertemuan agar QR Code dan PIN 6 digit dapat digunakan.</p>
        </section>
    @endif

    <section aria-labelledby="scan-camera-heading" class="fpk-card overflow-hidden fpk-enter" style="--enter-delay: 70ms">
        <div class="p-5 sm:p-6 space-y-4">
            <div>
                <h2 id="scan-camera-heading" class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">Scan QR Code</h2>
                <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">Gunakan kamera belakang untuk memindai QR Code yang tampil di layar admin.</p>
            </div>

            <div class="relative rounded-2xl overflow-hidden bg-[#f5f5f5] dark:bg-[#050505] border border-[#e5e5e5] dark:border-white/10 min-h-[260px]">
                <div id="reader" class="w-full min-h-[260px]"></div>

                {{-- Subtle viewfinder corners & GPU scan line when camera active --}}
                <div aria-hidden="true" class="pointer-events-none absolute inset-4 z-10">
                    <span class="absolute top-0 left-0 w-7 h-7 border-t-2 border-l-2 rounded-tl-lg transition-colors {{ $session ? 'border-[#e1a91f]' : 'border-neutral-400/60' }}"
                          :class="scanning ? 'fpk-scan-corner' : 'opacity-50'"></span>
                    <span class="absolute top-0 right-0 w-7 h-7 border-t-2 border-r-2 rounded-tr-lg transition-colors {{ $session ? 'border-[#e1a91f]' : 'border-neutral-400/60' }}"
                          :class="scanning ? 'fpk-scan-corner' : 'opacity-50'"></span>
                    <span class="absolute bottom-0 left-0 w-7 h-7 border-b-2 border-l-2 rounded-bl-lg transition-colors {{ $session ? 'border-[#e1a91f]' : 'border-neutral-400/60' }}"
                          :class="scanning ? 'fpk-scan-corner' : 'opacity-50'"></span>
                    <span class="absolute bottom-0 right-0 w-7 h-7 border-b-2 border-r-2 rounded-br-lg transition-colors {{ $session ? 'border-[#e1a91f]' : 'border-neutral-400/60' }}"
                          :class="scanning ? 'fpk-scan-corner' : 'opacity-50'"></span>

                    <div x-show="scanning" x-cloak class="absolute inset-x-3 inset-y-2 overflow-hidden">
                        <div class="fpk-scan-line h-0.5 w-full rounded-full bg-gradient-to-r from-transparent via-[#e1a91f] to-transparent"></div>
                    </div>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row gap-2.5">
                <button type="button" @click="startScanner()" x-show="!scanning" class="fpk-btn-primary flex-1">
                    Nyalakan Kamera QR
                </button>
                <button type="button" @click="stopScanner()" x-show="scanning" x-cloak class="fpk-btn-danger flex-1">
                    Hentikan Kamera
                </button>
            </div>
            <p role="status" class="text-xs font-medium text-neutral-600 dark:text-neutral-400" x-show="status" x-text="status"></p>
        </div>

        <div class="p-5 sm:p-6 border-t border-[#e5e5e5] dark:border-white/10 space-y-4">
            <div>
                <h2 class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">Input PIN 6 Digit</h2>
                <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">Alternatif bila kamera perangkat tidak tersedia.</p>
            </div>

            <form method="POST" action="{{ route('attendance.scan.checkin') }}" @submit="onSubmit($event)" class="space-y-3">
                @csrf
                <input type="hidden" name="session_id" :value="sessionId" value="{{ $session->id ?? '' }}">
                <input type="hidden" name="token" :value="token">

                <div>
                    <label for="scan-pin" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Kode PIN Sesi</label>
                    <input id="scan-pin" type="text" name="pin" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" placeholder="000000"
                           class="fpk-input w-full text-center text-2xl font-mono font-extrabold tabular-nums tracking-[0.45em] py-3">
                </div>

                <button type="submit" @disabled(! $session) class="fpk-btn-secondary w-full">
                    Kirim Absensi
                </button>
            </form>
        </div>

        @if ($session && $session->isOpen())
            <div class="p-5 sm:p-6 border-t border-[#e5e5e5] dark:border-white/10 space-y-3">
                <div>
                    <h2 class="text-sm font-bold text-[#0a0a0a] dark:text-[#fafafa]">Berhalangan Hadir? Ajukan Izin</h2>
                    <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">Pengajuan izin akan diteruskan ke panel konfirmasi admin sesi.</p>
                </div>
                <form method="POST" action="{{ route('attendance.permission', $session) }}" class="flex flex-col sm:flex-row gap-2.5">
                    @csrf
                    <label for="scan-permission-note" class="sr-only">Alasan izin</label>
                    <input id="scan-permission-note" type="text" name="note" required maxlength="255" placeholder="Tulis alasan izin..." class="fpk-input flex-1">
                    <button type="submit" class="fpk-btn-secondary shrink-0">Kirim Izin</button>
                </form>
            </div>
        @endif
    </section>
</div>
@endsection

@push('scripts')
<script>
    function scanPanel() {
        return {
            scanning: false,
            status: '',
            token: '',
            sessionId: '{{ $session->id ?? '' }}',
            scanner: null,

            async startScanner() {
                if (this.scanner) return;
                if (typeof Html5Qrcode === 'undefined') {
                    this.status = 'Modul kamera belum siap. Muat ulang halaman atau gunakan PIN 6 digit.';
                    return;
                }
                this.status = 'Meminta izin kamera...';
                this.scanner = new Html5Qrcode('reader');

                try {
                    await this.scanner.start(
                        { facingMode: 'environment' },
                        { fps: 10, qrbox: { width: 240, height: 240 } },
                        (text) => this.onScan(text),
                        () => {}
                    );
                    this.scanning = true;
                    this.status = 'Arahkan kamera ke QR Code resmi dari layar admin.';
                } catch (e) {
                    this.status = 'Gagal membuka kamera: ' + (e.message || e);
                    this.scanner = null;
                }
            },

            async stopScanner() {
                if (! this.scanner) return;
                try { await this.scanner.stop(); this.scanner.clear(); } catch (_) {}
                this.scanner = null;
                this.scanning = false;
                this.status = '';
            },

            onScan(text) {
                try {
                    const payload = JSON.parse(text);
                    if (! payload.s || ! payload.t) throw new Error('format');
                    this.sessionId = String(payload.s);
                    this.token = payload.t;
                    this.status = 'QR terbaca, mengirim absensi...';
                    this.stopScanner().then(() => this.$root.querySelector('form').requestSubmit());
                } catch (_) {
                    this.status = 'QR tidak dikenali, gunakan QR resmi dari admin.';
                }
            },

            onSubmit(e) {
                if (! this.sessionId) {
                    e.preventDefault();
                    this.status = 'Sesi tidak diketahui. Buka tautan dari admin.';
                }
            }
        };
    }
</script>
@endpush
