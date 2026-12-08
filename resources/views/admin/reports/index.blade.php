@extends('layouts.app')

@section('title', 'Laporan Absensi')
@section('heading', 'Laporan & LPJ Absensi')
@section('subheading', 'Rekap kehadiran pertemuan, jurnal materi, dan ekspor CSV kegiatan FPK')

@section('content')
@php
    $adminReportFilterCount = collect(['search', 'meeting', 'date_from', 'date_to'])
        ->filter(fn ($k) => request()->filled($k))->count();
@endphp

<section aria-labelledby="admin-report-filter-heading" class="fpk-card p-5 sm:p-6 space-y-5 text-left fpk-enter">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 id="admin-report-filter-heading" class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">Filter Laporan Kehadiran</h2>
            <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">Ekspor CSV mengikuti filter pertemuan dan rentang tanggal yang sedang aktif.</p>
        </div>
        <a href="{{ route('admin.reports.export', request()->query()) }}" class="fpk-btn-primary shrink-0">
            <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/>
            </svg>
            <span>Export CSV / Excel</span>
        </a>
    </div>

    <x-collapsible-filter id="admin-report-filter-panel"
                          label="Filter Laporan Kehadiran"
                          :active-count="$adminReportFilterCount"
                          :reset-url="route('admin.reports.index')">
        <form method="GET" class="grid sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div>
                <label for="admin-rep-search" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Cari Judul</label>
                <input id="admin-rep-search" type="search" name="search" value="{{ request('search') }}" placeholder="Judul pertemuan" class="fpk-input w-full">
            </div>
            <div>
                <label for="admin-rep-meeting" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Pertemuan Ke-</label>
                <input id="admin-rep-meeting" type="number" name="meeting" value="{{ request('meeting') }}" min="1" class="fpk-input w-full tabular-nums">
            </div>
            <div>
                <label for="admin-rep-from" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Dari Tanggal</label>
                <input id="admin-rep-from" type="date" name="date_from" value="{{ request('date_from') }}" class="fpk-input w-full tabular-nums">
            </div>
            <div>
                <label for="admin-rep-to" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Sampai Tanggal</label>
                <input id="admin-rep-to" type="date" name="date_to" value="{{ request('date_to') }}" class="fpk-input w-full tabular-nums">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="fpk-btn-secondary flex-1">Filter</button>
                <a href="{{ route('admin.reports.index') }}" class="fpk-btn-secondary">Reset</a>
            </div>
        </form>
    </x-collapsible-filter>
</section>

<section aria-labelledby="admin-report-table-heading" class="fpk-card overflow-hidden fpk-enter" style="--enter-delay: 70ms">
    <h2 id="admin-report-table-heading" class="sr-only">Tabel Laporan Kehadiran</h2>

    {{-- Mobile vertical cards (< md) --}}
    <div class="md:hidden divide-y divide-black/[0.08] dark:divide-white/10 text-left">
        @forelse ($data as $s)
            <article class="p-4 space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <a href="{{ $s->isOpen() ? route('admin.sessions.show', $s) : route('admin.sessions.summary', $s) }}"
                           class="text-sm font-bold text-[#0a0a0a] dark:text-[#fafafa] hover:underline">
                            P{{ $s->meeting_number }} &middot; {{ $s->title }}
                        </a>
                        <p class="text-xs text-neutral-600 dark:text-neutral-400 tabular-nums mt-0.5">{{ optional($s->opened_at)->format('d M Y H:i') }}</p>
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
                        <dd class="font-bold text-emerald-700 dark:text-emerald-400">{{ $s->attendances->where('status', 'hadir')->count() }}</dd>
                    </div>
                    <div>
                        <dt class="text-neutral-600 dark:text-neutral-400">Telat</dt>
                        <dd class="font-bold text-amber-800 dark:text-[#e1a91f]">{{ $s->attendances->where('status', 'terlambat')->count() }}</dd>
                    </div>
                    <div>
                        <dt class="text-neutral-600 dark:text-neutral-400">Izin</dt>
                        <dd class="font-bold text-sky-800 dark:text-sky-400">{{ $s->attendances->where('status', 'izin')->count() }}</dd>
                    </div>
                    <div>
                        <dt class="text-neutral-600 dark:text-neutral-400">Alfa</dt>
                        <dd class="font-bold text-rose-700 dark:text-rose-400">{{ $s->attendances->where('status', 'alfa')->count() }}</dd>
                    </div>
                </dl>
            </article>
        @empty
            <p class="p-5 text-sm text-neutral-600 dark:text-neutral-400">Tidak ada data sesuai filter.</p>
        @endforelse
    </div>

    <div tabindex="0" role="region" aria-labelledby="admin-report-table-heading" class="hidden md:block overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead>
                <tr class="fpk-table-head">
                    <th scope="col" class="px-5 py-3.5">Pertemuan</th>
                    <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Status</th>
                    <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Tanggal</th>
                    <th scope="col" class="px-4 py-3.5 text-right whitespace-nowrap">Hadir</th>
                    <th scope="col" class="px-4 py-3.5 text-right whitespace-nowrap">Telat</th>
                    <th scope="col" class="px-4 py-3.5 text-right whitespace-nowrap">Izin</th>
                    <th scope="col" class="px-4 py-3.5 text-right whitespace-nowrap">Alfa</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#e5e5e5] dark:divide-white/10">
                @forelse ($data as $s)
                    <tr class="hover:bg-[#f5f5f5]/70 dark:hover:bg-white/[0.02] transition-colors">
                        <td class="px-5 py-3.5">
                            <a href="{{ $s->isOpen() ? route('admin.sessions.show', $s) : route('admin.sessions.summary', $s) }}"
                               class="font-semibold text-[#0a0a0a] dark:text-[#fafafa] hover:underline">
                                P{{ $s->meeting_number }} &middot; {{ $s->title }}
                            </a>
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            <span class="inline-flex items-center rounded-md border px-2.5 py-0.5 text-xs font-semibold
                                {{ $s->isOpen()
                                    ? 'bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-500/12 dark:text-emerald-300 dark:border-emerald-500/30'
                                    : 'bg-neutral-100 text-neutral-700 border-neutral-300 dark:bg-white/[0.06] dark:text-neutral-300 dark:border-white/15' }}">
                                {{ $s->isOpen() ? 'Aktif' : 'Ditutup' }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-xs text-neutral-600 dark:text-neutral-400 whitespace-nowrap tabular-nums">{{ optional($s->opened_at)->format('d M Y H:i') }}</td>
                        <td class="px-4 py-3.5 text-right font-bold tabular-nums text-emerald-700 dark:text-emerald-400">{{ $s->attendances->where('status', 'hadir')->count() }}</td>
                        <td class="px-4 py-3.5 text-right font-bold tabular-nums text-amber-800 dark:text-[#e1a91f]">{{ $s->attendances->where('status', 'terlambat')->count() }}</td>
                        <td class="px-4 py-3.5 text-right font-bold tabular-nums text-sky-800 dark:text-sky-400">{{ $s->attendances->where('status', 'izin')->count() }}</td>
                        <td class="px-4 py-3.5 text-right font-bold tabular-nums text-rose-700 dark:text-rose-400">{{ $s->attendances->where('status', 'alfa')->count() }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-10 text-left text-sm text-neutral-600 dark:text-neutral-400">Tidak ada data sesuai filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($data->hasPages())
        <div class="px-5 py-4 border-t border-[#e5e5e5] dark:border-white/10">{{ $data->links() }}</div>
    @endif
</section>
@endsection
