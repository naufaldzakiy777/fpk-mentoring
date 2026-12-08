@extends('layouts.app')

@section('title', 'Riwayat Kehadiran')
@section('heading', 'Riwayat Kehadiran')
@section('subheading', 'Catatan absensi dan ringkasan materi pertemuan yang kamu ikuti')

@section('content')
<section aria-labelledby="history-table-heading" class="fpk-card overflow-hidden fpk-enter">
    <h2 id="history-table-heading" class="sr-only">Tabel Riwayat Kehadiran</h2>
    {{-- Mobile vertical history cards (< md) --}}
    <div class="md:hidden divide-y divide-black/[0.08] dark:divide-white/10 text-left">
        @forelse ($attendances as $att)
            <article class="p-4 space-y-2.5">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <a href="{{ route('attendance.sessions.summary', $att->session) }}" class="text-sm font-bold text-[#0a0a0a] dark:text-[#fafafa] hover:underline">
                            P{{ $att->session->meeting_number }} &middot; {{ $att->session->title }}
                        </a>
                        <p class="text-xs text-neutral-600 dark:text-neutral-400 tabular-nums mt-0.5">
                            {{ optional($att->session->opened_at)->format('d M Y') }}
                            @if ($att->checked_in_at) &middot; Masuk {{ $att->checked_in_at->format('H:i') }} @endif
                        </p>
                    </div>
                    <x-status :status="$att->status" />
                </div>
                @if ($att->session->summary)
                    <p class="text-xs text-neutral-600 dark:text-neutral-400 leading-relaxed">
                        {{ Str::limit($att->session->summary, 120) }}
                    </p>
                @endif
            </article>
        @empty
            <p class="p-5 text-sm text-neutral-600 dark:text-neutral-400">Belum ada riwayat kehadiran.</p>
        @endforelse
    </div>

    <div tabindex="0" role="region" aria-labelledby="history-table-heading" class="hidden md:block overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead>
                <tr class="fpk-table-head">
                    <th scope="col" class="px-5 py-3.5">Pertemuan</th>
                    <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Tanggal</th>
                    <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Status</th>
                    <th scope="col" class="px-5 py-3.5">Ringkasan Materi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#e5e5e5] dark:divide-white/10">
                @forelse ($attendances as $att)
                    <tr class="hover:bg-[#f5f5f5]/70 dark:hover:bg-white/[0.02] align-top transition-colors">
                        <td class="px-5 py-3.5">
                            <a href="{{ route('attendance.sessions.summary', $att->session) }}" class="hover:underline">
                                <p class="font-semibold text-[#0a0a0a] dark:text-[#fafafa]">P{{ $att->session->meeting_number }} &middot; {{ $att->session->title }}</p>
                            </a>
                        </td>
                        <td class="px-5 py-3.5 text-xs text-neutral-600 dark:text-neutral-400 whitespace-nowrap tabular-nums">
                            {{ optional($att->session->opened_at)->format('d M Y') }}
                            @if ($att->checked_in_at)
                                <br><span>Masuk {{ $att->checked_in_at->format('H:i') }}</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap"><x-status :status="$att->status" /></td>
                        <td class="px-5 py-3.5 text-xs text-neutral-600 dark:text-neutral-400 max-w-sm">
                            {{ Str::limit($att->session->summary, 100) ?: '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-5 py-10 text-left text-sm text-neutral-600 dark:text-neutral-400">Belum ada riwayat kehadiran.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($attendances->hasPages())
        <div class="px-5 py-4 border-t border-[#e5e5e5] dark:border-white/10">{{ $attendances->links() }}</div>
    @endif
</section>
@endsection
