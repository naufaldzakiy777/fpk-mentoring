@php
    $matrixTitleId = $titleId ?? 'cash-dues-matrix-title';
    $totalPeriodsCount = $periods->count();
@endphp

@if ($periods->isEmpty())
    <div class="p-6 text-left space-y-1">
        <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa]">Belum ada periode kas mingguan yang dibuka.</p>
        <p class="text-xs text-neutral-600 dark:text-neutral-400">
            Setelah bendahara membuka periode kas mingguan <span class="tabular-nums">Rp {{ number_format($defaultDuesAmount, 0, ',', '.') }}</span>, status lunas dan tunggakan setiap anggota per bulan akan tampil di matriks ini.
        </p>
    </div>
@else
    {{-- Mobile compact member cards (< md): grouped by month (Juli, Agustus, September, Oktober, ...) --}}
    <div class="md:hidden divide-y divide-black/[0.08] dark:divide-white/10 text-left">
        @forelse ($matrixRows as $row)
            @php
                $m = $row['member'];
                $arrearsTotal = (int) ($row['arrears_total'] ?? 0);
            @endphp
            <article class="p-4 space-y-3.5">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-[#0a0a0a] dark:text-[#fafafa]">{{ $m->name }}</p>
                        <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">
                            Generasi {{ $m->generation }} &middot; {{ $m->division ?: ($m->position ?: 'Pengurus') }}
                        </p>
                    </div>
                    <div class="text-right shrink-0">
                        <p class="text-xs font-bold tabular-nums text-[#0a0a0a] dark:text-[#fafafa]">
                            {{ $row['paid_count'] }}/{{ $totalPeriodsCount }} pekan
                        </p>
                        <p class="text-xs font-semibold tabular-nums text-emerald-700 dark:text-emerald-400">
                            Rp {{ number_format($row['paid_total'], 0, ',', '.') }}
                        </p>
                        @if ($arrearsTotal > 0)
                            <p class="text-[11px] font-semibold tabular-nums text-rose-700 dark:text-rose-400">
                                Tunggakan Rp {{ number_format($arrearsTotal, 0, ',', '.') }}
                            </p>
                        @else
                            <p class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">
                                Lunas penuh
                            </p>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    @foreach ($periodGroups as $group)
                        <div class="fpk-subcard p-2.5 space-y-2">
                            <p class="text-[11px] font-bold text-neutral-700 dark:text-neutral-300 truncate">
                                {{ $group['month_name'] }}
                                @if ($group['year'] > 0)
                                    <span class="font-normal tabular-nums text-neutral-500 dark:text-neutral-400">{{ $group['year'] }}</span>
                                @endif
                            </p>
                            <div class="grid grid-cols-4 gap-1">
                                @foreach ($group['periods'] as $item)
                                    @php
                                        $period = $item['period'];
                                        $paid = array_key_exists($period->id, $row['paid_periods']);
                                    @endphp
                                    <a href="{{ route('finance.cash-dues.show', $period) }}"
                                       aria-label="{{ $m->name }} — {{ $period->name }}: {{ $paid ? 'Lunas' : 'Belum lunas' }}"
                                       title="{{ $period->name }} ({{ $paid ? 'Lunas' : 'Belum lunas' }})"
                                       class="min-h-8 rounded-lg border grid place-items-center text-[11px] font-bold tabular-nums transition-colors
                                              {{ $paid
                                                    ? 'bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-500/14 dark:text-emerald-300 dark:border-emerald-500/35'
                                                    : 'bg-rose-50 text-rose-800 border-rose-300 dark:bg-rose-500/14 dark:text-rose-300 dark:border-rose-500/35' }}">
                                        {{ $item['week_label'] }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </article>
        @empty
            <div class="p-5 space-y-1">
                <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa]">Tidak ada anggota yang sesuai filter matriks.</p>
                <p class="text-xs text-neutral-600 dark:text-neutral-400">Ubah pilihan generasi, status pelunasan, atau kata kunci nama anggota.</p>
            </div>
        @endforelse
    </div>

    {{-- Desktop monthly-grouped table (>= md) --}}
    <div tabindex="0" role="region" aria-labelledby="{{ $matrixTitleId }}" class="hidden md:block overflow-x-auto">
        <table class="w-full text-sm text-left border-separate border-spacing-0">
            <thead>
                <tr class="fpk-table-head">
                    <th scope="col"
                        rowspan="2"
                        class="sticky left-0 z-20 bg-[#f5f5f4] dark:bg-[#12141a] px-5 py-3 min-w-52 border-b border-r border-black/[0.08] dark:border-white/10 align-bottom">
                        Anggota FPK
                    </th>
                    <th scope="col"
                        rowspan="2"
                        class="px-3.5 py-3 whitespace-nowrap border-b border-black/[0.08] dark:border-white/10 align-bottom">
                        Lunas
                    </th>
                    <th scope="col"
                        rowspan="2"
                        class="px-3.5 py-3 text-right whitespace-nowrap border-b border-black/[0.08] dark:border-white/10 align-bottom">
                        Terbayar
                    </th>
                    <th scope="col"
                        rowspan="2"
                        class="px-3.5 py-3 text-right whitespace-nowrap border-b border-r border-black/[0.08] dark:border-white/10 align-bottom">
                        Tunggakan
                    </th>
                    @foreach ($periodGroups as $group)
                        <th scope="colgroup"
                            colspan="{{ count($group['periods']) }}"
                            class="px-3 py-2.5 text-center whitespace-nowrap border-b border-l border-black/[0.08] dark:border-white/10 text-xs font-bold text-[#0a0a0a] dark:text-[#fafafa]">
                            {{ $group['label'] }}
                        </th>
                    @endforeach
                </tr>
                <tr class="fpk-table-head">
                    @foreach ($periodGroups as $group)
                        @foreach ($group['periods'] as $pIdx => $item)
                            @php $period = $item['period']; @endphp
                            <th scope="col"
                                class="px-2 py-2 text-center whitespace-nowrap border-b border-black/[0.08] dark:border-white/10 {{ $pIdx === 0 ? 'border-l' : '' }}">
                                <a href="{{ route('finance.cash-dues.show', $period) }}"
                                   title="{{ $period->name }} ({{ $period->period_date?->format('d M Y') }})"
                                   class="inline-block px-1.5 py-0.5 rounded-md text-xs font-semibold tabular-nums text-neutral-700 dark:text-neutral-300 hover:text-[#854d0e] dark:hover:text-[#e1a91f] hover:underline">
                                    {{ $item['week_label'] }}
                                </a>
                            </th>
                        @endforeach
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-black/[0.08] dark:divide-white/10">
                @forelse ($matrixRows as $row)
                    @php
                        $m = $row['member'];
                        $arrearsTotal = (int) ($row['arrears_total'] ?? 0);
                    @endphp
                    <tr class="hover:bg-[#f5f5f5]/80 dark:hover:bg-white/[0.03] transition-colors">
                        <th scope="row"
                            class="sticky left-0 z-10 bg-white dark:bg-[#0e1015] px-5 py-3 font-normal border-b border-r border-black/[0.08] dark:border-white/10">
                            <p class="font-semibold text-[#0a0a0a] dark:text-[#fafafa] whitespace-nowrap">{{ $m->name }}</p>
                            <p class="text-xs text-neutral-600 dark:text-neutral-400 whitespace-nowrap">
                                Generasi {{ $m->generation }} &middot; {{ $m->division ?: ($m->position ?: 'Pengurus') }}
                            </p>
                        </th>
                        <td class="px-3.5 py-3 whitespace-nowrap border-b border-black/[0.08] dark:border-white/10">
                            <span class="text-xs font-bold tabular-nums text-[#0a0a0a] dark:text-[#fafafa]">
                                {{ $row['paid_count'] }}/{{ $totalPeriodsCount }}
                            </span>
                            <span class="text-[11px] text-neutral-600 dark:text-neutral-400">pekan</span>
                        </td>
                        <td class="px-3.5 py-3 text-right whitespace-nowrap border-b border-black/[0.08] dark:border-white/10 font-semibold tabular-nums text-emerald-700 dark:text-emerald-400">
                            Rp {{ number_format($row['paid_total'], 0, ',', '.') }}
                        </td>
                        <td class="px-3.5 py-3 text-right whitespace-nowrap border-b border-r border-black/[0.08] dark:border-white/10 font-bold tabular-nums {{ $arrearsTotal > 0 ? 'text-rose-700 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-400' }}">
                            @if ($arrearsTotal > 0)
                                Rp {{ number_format($arrearsTotal, 0, ',', '.') }}
                            @else
                                Lunas
                            @endif
                        </td>
                        @foreach ($periodGroups as $group)
                            @foreach ($group['periods'] as $pIdx => $item)
                                @php
                                    $period = $item['period'];
                                    $paid = array_key_exists($period->id, $row['paid_periods']);
                                @endphp
                                <td class="px-1.5 py-2.5 text-center whitespace-nowrap border-b border-black/[0.08] dark:border-white/10 {{ $pIdx === 0 ? 'border-l' : '' }}">
                                    <a href="{{ route('finance.cash-dues.show', $period) }}"
                                       title="{{ $m->name }} — {{ $period->name }}: {{ $paid ? 'Lunas' : 'Belum lunas' }}"
                                       aria-label="{{ $m->name }} — {{ $period->name }}: {{ $paid ? 'Lunas' : 'Belum lunas' }}"
                                       class="inline-flex items-center justify-center w-8 h-8 rounded-lg border transition-colors
                                              {{ $paid
                                                    ? 'bg-emerald-50 text-emerald-700 border-emerald-300/90 hover:bg-emerald-100 dark:bg-emerald-500/14 dark:text-emerald-300 dark:border-emerald-500/35 dark:hover:bg-emerald-500/24'
                                                    : 'bg-rose-50 text-rose-700 border-rose-300/90 hover:bg-rose-100 dark:bg-rose-500/14 dark:text-rose-300 dark:border-rose-500/35 dark:hover:bg-rose-500/24' }}">
                                        @if ($paid)
                                            <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            <span class="sr-only">Lunas</span>
                                        @else
                                            <svg class="w-3.5 h-3.5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 12h12"/>
                                            </svg>
                                            <span class="sr-only">Belum</span>
                                        @endif
                                    </a>
                                </td>
                            @endforeach
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 4 + $totalPeriodsCount }}" class="px-5 py-10 text-left">
                            <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa]">Tidak ada anggota yang sesuai filter matriks.</p>
                            <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-1">Ubah pilihan generasi, status pelunasan, atau kata kunci nama anggota.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endif
