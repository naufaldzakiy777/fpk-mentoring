@extends('layouts.app')

@section('title', 'Ringkasan P'.$session->meeting_number)
@section('heading', 'Ringkasan Pertemuan '.$session->meeting_number)
@section('subheading', $session->title)

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <a href="{{ route('admin.sessions.index') }}" class="fpk-btn-secondary text-xs">Kembali ke Daftar Sesi</a>
    <a href="{{ route('admin.reports.index') }}" class="fpk-btn-secondary text-xs">Laporan & LPJ Absensi</a>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 fpk-enter">
    <x-stat label="Hadir" :value="$counts->get('hadir', 0)" accent="emerald" icon="M20 6L9 17l-5-5" />
    <x-stat label="Terlambat" :value="$counts->get('terlambat', 0)" accent="amber" icon="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
    <x-stat label="Izin" :value="$counts->get('izin', 0)" accent="blue" icon="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
    <x-stat label="Alfa" :value="$counts->get('alfa', 0)" accent="rose" icon="M6 18L18 6M6 6l12 12" />
</div>

<div class="grid lg:grid-cols-3 gap-6 text-left fpk-enter" style="--enter-delay: 70ms">
    <div class="lg:col-span-2 space-y-6">
        <section class="fpk-card p-5 sm:p-6">
            <h2 class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa] mb-2">Jurnal Materi</h2>
            <p class="text-sm text-neutral-700 dark:text-neutral-300 whitespace-pre-line leading-relaxed max-w-prose">{{ $session->summary ?: 'Tidak ada ringkasan.' }}</p>
            <p class="mt-4 text-xs text-neutral-600 dark:text-neutral-400 tabular-nums">
                Dibuka {{ optional($session->opened_at)->format('d M Y H:i') }}
                @if ($session->closed_at) &middot; Ditutup {{ $session->closed_at->format('d M Y H:i') }} @endif
            </p>
        </section>

        @if ($session->documentation_photo)
            <section class="fpk-card p-5 sm:p-6">
                <h2 class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa] mb-3">Foto Dokumentasi</h2>
                <img src="{{ Storage::url($session->documentation_photo) }}" alt="Dokumentasi pertemuan {{ $session->meeting_number }}" width="960" height="540" class="rounded-xl w-full object-cover">
            </section>
        @endif
    </div>

    <section class="fpk-card overflow-hidden">
        <div class="px-5 py-4 border-b border-[#e5e5e5] dark:border-white/10">
            <h2 class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">Detail & Koreksi Kehadiran</h2>
        </div>
        <div class="divide-y divide-[#e5e5e5] dark:divide-white/10 max-h-[560px] overflow-y-auto">
            @forelse ($session->attendances->sortBy('user.name') as $att)
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-5 py-3.5">
                    <div class="flex items-center gap-3 min-w-0">
                        <img src="{{ $att->user->avatarUrl() }}" alt="{{ $att->user->name }}" width="36" height="36" class="w-9 h-9 rounded-full object-cover bg-white border border-[#e5e5e5] dark:border-white/15 shrink-0">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa] truncate">{{ $att->user->name }}</p>
                            <p class="text-xs text-neutral-600 dark:text-neutral-400 tabular-nums">
                                {{ $att->user->npm }}
                                @if ($att->checked_in_at) &middot; {{ $att->checked_in_at->format('H:i') }} @endif
                            </p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('admin.sessions.attendance.update', [$session, $att]) }}" class="flex items-center gap-2 shrink-0">
                        @csrf @method('PATCH')
                        <label for="corr-{{ $att->id }}" class="sr-only">Status kehadiran {{ $att->user->name }}</label>
                        <select id="corr-{{ $att->id }}" name="status" class="fpk-input py-1.5 text-xs">
                            @foreach (['hadir' => 'Hadir', 'terlambat' => 'Terlambat', 'izin' => 'Izin', 'alfa' => 'Alfa'] as $key => $label)
                                <option value="{{ $key }}" @selected($att->status === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="fpk-btn-secondary text-xs px-3">Simpan</button>
                    </form>
                </div>
            @empty
                <p class="px-5 py-8 text-sm text-neutral-600 dark:text-neutral-400">Tidak ada data kehadiran.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
