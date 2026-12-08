@extends('layouts.app')

@section('title', 'Sesi Absensi')
@section('heading', 'Sesi Absensi')
@section('subheading', 'Buat sesi kegiatan dan tampilkan QR Code dinamis beserta PIN 6 digit')

@section('content')
@php
    $sessionFilterCount = collect(['search', 'status'])->filter(fn ($k) => request()->filled($k))->count();
@endphp

<div x-data="{
        openCreateDialog() {
            if (this.$refs.openSessionDialog && !this.$refs.openSessionDialog.open) {
                this.$refs.openSessionDialog.showModal();
            }
        },
        closeCreateDialog() {
            if (this.$refs.openSessionDialog && this.$refs.openSessionDialog.open) {
                this.$refs.openSessionDialog.close();
            }
        }
     }"
     x-init="@if (($errors->any() || request()->boolean('open')) && $activeSession === null) $nextTick(() => openCreateDialog()) @endif"
     class="space-y-6">

    @if ($activeSession)
        <section aria-labelledby="active-session-heading"
                 class="fpk-liquid-glass rounded-2xl p-5 sm:p-6 border-emerald-500/40 dark:border-emerald-500/35 flex flex-col sm:flex-row sm:items-center justify-between gap-4 text-left fpk-enter">
            <div>
                <div class="inline-flex items-center gap-2 text-xs font-semibold text-emerald-700 dark:text-emerald-400">
                    <span class="w-2 h-2 rounded-full bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                    <span>Sesi Sedang Aktif</span>
                </div>
                <h2 id="active-session-heading" class="text-base sm:text-lg font-bold text-[#0a0a0a] dark:text-[#fafafa] mt-1">
                    Pertemuan {{ $activeSession->meeting_number }}: {{ $activeSession->title }}
                </h2>
                <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-1 tabular-nums">
                    PIN: <span class="font-mono font-bold text-[#0a0a0a] dark:text-[#fafafa]">{{ $activeSession->pin_code }}</span>
                    &middot; Dibuka {{ optional($activeSession->opened_at)->format('d M Y H:i') }}
                </p>
            </div>
            <a href="{{ route('admin.sessions.show', $activeSession) }}" class="fpk-btn-primary shrink-0">
                Tampilkan QR & PIN
            </a>
        </section>
    @endif

    <section aria-labelledby="sessions-table-heading" class="fpk-card overflow-hidden fpk-enter" style="--enter-delay: 70ms">
        <div class="flex flex-col lg:flex-row gap-3 lg:items-end justify-between p-5 border-b border-black/[0.08] dark:border-white/10">
            <div class="flex-1 min-w-0">
                <x-collapsible-filter id="sessions-filter-panel"
                                      label="Filter Sesi Absensi"
                                      :active-count="$sessionFilterCount"
                                      :reset-url="route('admin.sessions.index')">
                    <form method="GET" class="grid sm:grid-cols-3 lg:flex lg:flex-wrap gap-2.5 flex-1 items-end text-left">
                        <div class="sm:col-span-2 lg:flex-1 lg:min-w-[200px]">
                            <label for="session-search" class="block text-xs font-semibold mb-1 text-neutral-700 dark:text-neutral-300">Cari Pertemuan</label>
                            <input id="session-search" type="search" name="search" value="{{ request('search') }}" placeholder="Judul pertemuan" class="fpk-input w-full">
                        </div>
                        <div>
                            <label for="session-status" class="block text-xs font-semibold mb-1 text-neutral-700 dark:text-neutral-300">Status</label>
                            <select id="session-status" name="status" onchange="this.form.submit()" class="fpk-input w-full lg:w-auto">
                                <option value="">Semua Status</option>
                                <option value="open" @selected(request('status') === 'open')>Aktif (Open)</option>
                                <option value="closed" @selected(request('status') === 'closed')>Ditutup (Closed)</option>
                            </select>
                        </div>
                        <div class="flex gap-2">
                            <button type="submit" class="fpk-btn-secondary flex-1 lg:flex-none">Filter</button>
                            @if ($sessionFilterCount > 0)
                                <a href="{{ route('admin.sessions.index') }}" class="fpk-btn-secondary">Reset</a>
                            @endif
                        </div>
                    </form>
                </x-collapsible-filter>
            </div>

            <button type="button"
                    @click="openCreateDialog()"
                    @disabled($activeSession !== null)
                    class="{{ $activeSession === null ? 'fpk-btn-primary' : 'fpk-btn-secondary' }} shrink-0">
                Buat Sesi & Generate Kode
            </button>
        </div>

        <h2 id="sessions-table-heading" class="sr-only">Daftar Sesi Absensi</h2>

        {{-- Mobile vertical session cards (< md) --}}
        <div class="md:hidden divide-y divide-black/[0.08] dark:divide-white/10 text-left">
            @forelse ($sessions as $s)
                <article class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-[#0a0a0a] dark:text-[#fafafa]">P{{ $s->meeting_number }} &middot; {{ $s->title }}</p>
                            <p class="text-xs text-neutral-600 dark:text-neutral-400 tabular-nums mt-0.5">
                                {{ optional($s->opened_at)->format('d M Y H:i') }} &middot; Toleransi {{ $s->late_after_minutes }} mnt
                            </p>
                        </div>
                        <span class="shrink-0 inline-flex items-center rounded-md border px-2.5 py-0.5 text-xs font-semibold
                            {{ $s->isOpen()
                                ? 'bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-500/12 dark:text-emerald-300 dark:border-emerald-500/30'
                                : 'bg-neutral-100 text-neutral-700 border-neutral-300 dark:bg-white/[0.06] dark:text-neutral-300 dark:border-white/15' }}">
                            {{ $s->isOpen() ? 'Aktif' : 'Ditutup' }}
                        </span>
                    </div>

                    <dl class="grid grid-cols-4 gap-2 fpk-subcard px-3 py-2 text-xs tabular-nums">
                        <div>
                            <dt class="text-neutral-600 dark:text-neutral-400">Hadir</dt>
                            <dd class="font-bold text-emerald-700 dark:text-emerald-400">{{ $s->hadir_count }}</dd>
                        </div>
                        <div>
                            <dt class="text-neutral-600 dark:text-neutral-400">Telat</dt>
                            <dd class="font-bold text-amber-800 dark:text-[#e1a91f]">{{ $s->terlambat_count }}</dd>
                        </div>
                        <div>
                            <dt class="text-neutral-600 dark:text-neutral-400">Izin</dt>
                            <dd class="font-bold text-sky-800 dark:text-sky-400">{{ $s->izin_count }}</dd>
                        </div>
                        <div>
                            <dt class="text-neutral-600 dark:text-neutral-400">Alfa</dt>
                            <dd class="font-bold text-rose-700 dark:text-rose-400">{{ $s->alfa_count }}</dd>
                        </div>
                    </dl>

                    <a href="{{ $s->isOpen() ? route('admin.sessions.show', $s) : route('admin.sessions.summary', $s) }}"
                       class="fpk-btn-secondary w-full !text-xs">
                        {{ $s->isOpen() ? 'Panel QR & Izin' : 'Ringkasan' }}
                    </a>
                </article>
            @empty
                <div class="p-5 space-y-1">
                    <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa]">Belum ada sesi absensi.</p>
                    <p class="text-xs text-neutral-600 dark:text-neutral-400">Klik tombol Buat Sesi & Generate Kode untuk membuka pertemuan pertama.</p>
                </div>
            @endforelse
        </div>

        <div tabindex="0" role="region" aria-labelledby="sessions-table-heading" class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead>
                    <tr class="fpk-table-head">
                        <th scope="col" class="px-5 py-3.5">Pertemuan</th>
                        <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Status</th>
                        <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Waktu Dibuka</th>
                        <th scope="col" class="px-4 py-3.5 text-right whitespace-nowrap">Hadir</th>
                        <th scope="col" class="px-4 py-3.5 text-right whitespace-nowrap">Telat</th>
                        <th scope="col" class="px-4 py-3.5 text-right whitespace-nowrap">Izin</th>
                        <th scope="col" class="px-4 py-3.5 text-right whitespace-nowrap">Alfa</th>
                        <th scope="col" class="px-5 py-3.5 text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e5e5e5] dark:divide-white/10">
                    @forelse ($sessions as $s)
                        <tr class="hover:bg-[#f5f5f5]/70 dark:hover:bg-white/[0.02] transition-colors">
                            <td class="px-5 py-3.5 min-w-56">
                                <p class="font-semibold text-[#0a0a0a] dark:text-[#fafafa]">P{{ $s->meeting_number }} &middot; {{ $s->title }}</p>
                                <p class="text-xs text-neutral-600 dark:text-neutral-400 tabular-nums mt-0.5">
                                    Toleransi {{ $s->late_after_minutes }} menit
                                    @if ($s->creator) &middot; oleh {{ $s->creator->name }} @endif
                                </p>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center rounded-md border px-2.5 py-0.5 text-xs font-semibold
                                    {{ $s->isOpen()
                                        ? 'bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-500/12 dark:text-emerald-300 dark:border-emerald-500/30'
                                        : 'bg-neutral-100 text-neutral-700 border-neutral-300 dark:bg-white/[0.06] dark:text-neutral-300 dark:border-white/15' }}">
                                    {{ $s->isOpen() ? 'Aktif' : 'Ditutup' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-neutral-600 dark:text-neutral-400 whitespace-nowrap tabular-nums">
                                {{ optional($s->opened_at)->format('d M Y H:i') }}
                            </td>
                            <td class="px-4 py-3.5 text-right font-bold tabular-nums text-emerald-700 dark:text-emerald-400">{{ $s->hadir_count }}</td>
                            <td class="px-4 py-3.5 text-right font-bold tabular-nums text-amber-800 dark:text-[#e1a91f]">{{ $s->terlambat_count }}</td>
                            <td class="px-4 py-3.5 text-right font-bold tabular-nums text-sky-800 dark:text-sky-400">{{ $s->izin_count }}</td>
                            <td class="px-4 py-3.5 text-right font-bold tabular-nums text-rose-700 dark:text-rose-400">{{ $s->alfa_count }}</td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <a href="{{ $s->isOpen() ? route('admin.sessions.show', $s) : route('admin.sessions.summary', $s) }}"
                                   class="fpk-btn-secondary text-xs px-3.5">
                                    {{ $s->isOpen() ? 'Panel QR & Izin' : 'Ringkasan' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-10 text-left">
                                <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa]">Belum ada sesi absensi.</p>
                                <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-1">Klik tombol Buat Sesi & Generate Kode untuk membuka pertemuan pertama.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($sessions->hasPages())
            <div class="px-5 py-4 border-t border-[#e5e5e5] dark:border-white/10">{{ $sessions->links() }}</div>
        @endif
    </section>

    <dialog x-ref="openSessionDialog"
            id="open-session-dialog"
            closedby="any"
            aria-labelledby="open-session-title"
            class="fpk-dialog fpk-glass-surface m-auto w-[min(94vw,32rem)] rounded-2xl p-0 text-[#0a0a0a] dark:text-[#fafafa]">
        <div class="px-6 py-4 border-b border-[#e5e5e5] dark:border-white/10 text-left">
            <h2 id="open-session-title" class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">Buat Sesi Absensi Baru</h2>
            <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">QR Code dinamis dan PIN 6 digit langsung aktif begitu sesi dibuka.</p>
        </div>
        <form method="POST" action="{{ route('admin.sessions.open') }}" class="p-6 space-y-4 text-left">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="meeting_number" class="block text-xs font-semibold mb-1.5 text-[#0a0a0a] dark:text-neutral-200">Pertemuan Ke-</label>
                    <input id="meeting_number" type="number" name="meeting_number" min="1" max="999" required
                           value="{{ old('meeting_number', $nextMeetingNumber) }}"
                           class="fpk-input w-full tabular-nums">
                </div>
                <div>
                    <label for="late_after_minutes" class="block text-xs font-semibold mb-1.5 text-[#0a0a0a] dark:text-neutral-200">Batas Telat (Menit)</label>
                    <input id="late_after_minutes" type="number" name="late_after_minutes" min="0" max="180" required
                           value="{{ old('late_after_minutes', 15) }}"
                           class="fpk-input w-full tabular-nums">
                </div>
            </div>
            <div>
                <label for="title" class="block text-xs font-semibold mb-1.5 text-[#0a0a0a] dark:text-neutral-200">Judul / Agenda Pertemuan</label>
                <input id="title" type="text" name="title" required maxlength="150" autofocus value="{{ old('title') }}"
                       placeholder="Contoh: Rapat Koordinasi Pengurus Rutin"
                       class="fpk-input w-full">
            </div>
            <div class="flex gap-2.5 pt-2">
                <button type="button" @click="closeCreateDialog()" class="fpk-btn-secondary flex-1">Batal</button>
                <button type="submit" class="fpk-btn-primary flex-1">Buka & Generate Kode</button>
            </div>
        </form>
    </dialog>
</div>
@endsection
