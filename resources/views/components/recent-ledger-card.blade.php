@props([
    'entries',
    'headingId' => 'recent-ledger-heading',
])

@php
    $canManage = auth()->user()?->canManageFinance() === true;
    $targetRoute = $canManage ? route('finance.entries.index') : route('finance.transparency');
    $targetLabel = $canManage ? 'Buka buku besar' : 'Lihat transparansi';
@endphp

<section aria-labelledby="{{ $headingId }}" class="fpk-card overflow-hidden text-left">
    <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-[#e5e5e5] dark:border-white/10">
        <h2 id="{{ $headingId }}" class="text-base font-bold tracking-tight text-[#0a0a0a] dark:text-[#fafafa]">
            Mutasi Buku Besar Terbaru
        </h2>
        <a href="{{ $targetRoute }}" class="min-h-10 inline-flex items-center px-1 text-xs font-semibold text-[#854d0e] dark:text-[#e1a91f] hover:underline shrink-0">
            {{ $targetLabel }}
        </a>
    </div>

    <div class="divide-y divide-[#e5e5e5] dark:divide-white/10">
        @forelse ($entries as $entry)
            @php
                $signed = $entry->signedAmount();
                $isPositive = $signed >= 0;
                $isReversal = $entry->type === 'reversal';
                $isVoided = ! $isReversal && $entry->isReversed();
            @endphp
            <a href="{{ route('finance.entries.show', $entry) }}"
               class="min-h-16 flex items-center justify-between gap-3 px-5 py-3.5 hover:bg-[#f5f5f5] dark:hover:bg-white/[0.03] transition-colors">
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2">
                        <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa] truncate">
                            {{ $entry->description }}
                        </p>
                        @if ($isReversal)
                            <span class="shrink-0 inline-flex items-center rounded-md border px-1.5 py-0.5 text-[11px] font-semibold bg-amber-50 text-amber-900 border-amber-300 dark:bg-[#e1a91f]/15 dark:text-[#e1a91f] dark:border-[#e1a91f]/35">
                                Reversal
                            </span>
                        @elseif ($isVoided)
                            <span class="shrink-0 inline-flex items-center rounded-md border px-1.5 py-0.5 text-[11px] font-semibold bg-neutral-100 text-neutral-700 border-neutral-300 dark:bg-white/[0.06] dark:text-neutral-400 dark:border-white/15">
                                Void
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5 truncate tabular-nums">
                        {{ $entry->category?->name ?? 'Kas FPK' }} &middot; {{ optional($entry->entry_date)->format('d M Y') }}
                    </p>
                </div>

                <div class="text-right shrink-0">
                    <p class="text-sm font-bold tabular-nums {{ $isPositive ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' }}">
                        {{ $isPositive ? '+' : '-' }}Rp {{ number_format(abs($signed), 0, ',', '.') }}
                    </p>
                    <p class="text-[11px] font-mono text-neutral-500 dark:text-neutral-400 tabular-nums mt-0.5">
                        {{ $entry->code }}
                    </p>
                </div>
            </a>
        @empty
            <div class="px-5 py-8 text-left space-y-1.5">
                <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa]">Belum ada mutasi kas tercatat.</p>
                <p class="text-xs text-neutral-600 dark:text-neutral-400">
                    Setiap pemasukan, pengeluaran, dan iuran kas mingguan yang dicatat akan tampil otomatis di sini.
                </p>
            </div>
        @endforelse
    </div>
</section>
