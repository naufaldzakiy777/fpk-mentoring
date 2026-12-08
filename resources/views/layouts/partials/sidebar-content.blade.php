<div class="h-16 flex items-center justify-between gap-3 px-4 border-b border-black/[0.08] dark:border-white/10 shrink-0">
    <a href="{{ $u->dashboardRoute() }}" class="flex items-center gap-3 min-w-0">
        <div class="fpk-brand-frame w-10 h-10 shrink-0">
            <div class="fpk-brand-plate">
                <img src="{{ asset('images/logofpk.jpg') }}"
                     alt="Logo resmi FPK"
                     width="36"
                     height="36">
            </div>
        </div>
        <div class="leading-tight min-w-0 text-left">
            <p class="font-bold text-[#0a0a0a] dark:text-[#fafafa] text-sm tracking-tight truncate">Portal FPK</p>
            <p class="text-xs text-neutral-600 dark:text-neutral-400 truncate">#fromzerotohero</p>
        </div>
    </a>

    @if (! empty($isMobileDialog))
        <button type="button"
                autofocus
                @click="closeMobileNav()"
                aria-label="Tutup menu navigasi"
                class="min-h-11 min-w-11 grid place-items-center rounded-xl text-neutral-700 dark:text-neutral-300 hover:bg-[#f5f5f5] dark:hover:bg-white/[0.06] transition-colors">
            <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    @endif
</div>

<nav class="flex-1 overflow-y-auto p-3 space-y-5 text-left">
    @foreach ($navGroups as $group)
        <div>
            <p class="px-3 mb-1.5 text-xs font-semibold text-neutral-600 dark:text-neutral-400">{{ $group['title'] }}</p>
            <div class="space-y-1">
                @foreach ($group['items'] as $item)
                    @php $active = request()->routeIs($item['match']); @endphp
                    <a href="{{ route($item['route']) }}"
                       @if ($active) aria-current="page" @endif
                       class="min-h-11 flex items-center gap-3 px-3 py-2 rounded-xl text-sm fpk-tactile
                              {{ $active
                                    ? 'bg-[#e1a91f]/16 text-[#854d0e] dark:text-[#e1a91f] font-semibold border border-[#e1a91f]/40'
                                    : 'text-neutral-700 dark:text-neutral-300 font-medium border border-transparent hover:bg-black/[0.04] dark:hover:bg-white/[0.06] hover:text-[#0a0a0a] dark:hover:text-[#fafafa]' }}">
                        <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                        </svg>
                        <span class="flex-1 truncate">{{ $item['label'] }}</span>
                        @if (! empty($item['badge']))
                            <span class="shrink-0 min-w-5 h-5 px-1.5 grid place-items-center rounded-md text-xs font-bold tabular-nums text-white bg-rose-700">{{ $item['badge'] }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    @endforeach
</nav>

<div class="p-3 border-t border-[#e5e5e5] dark:border-white/10 shrink-0 space-y-1.5">
    <a href="{{ route('profile.edit') }}"
       @if (request()->routeIs('profile.*')) aria-current="page" @endif
       class="min-h-11 flex items-center gap-3 px-2.5 py-2 rounded-xl border transition-colors
              {{ request()->routeIs('profile.*')
                    ? 'bg-[#e1a91f]/15 border-[#e1a91f]/40'
                    : 'border-transparent hover:bg-black/[0.04] dark:hover:bg-white/[0.06]' }}">
        <img src="{{ $u->avatarUrl() }}" alt="{{ $u->name }}" width="36" height="36"
             class="w-9 h-9 rounded-full object-cover bg-white shrink-0 border border-[#e5e5e5] dark:border-white/15">
        <div class="flex-1 min-w-0 text-left">
            <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa] truncate">{{ $u->name }}</p>
            <p class="text-xs text-neutral-600 dark:text-neutral-400 truncate">{{ $u->roleLabel() }} &middot; Profil</p>
        </div>
        <svg class="w-4 h-4 text-neutral-500 dark:text-neutral-400 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
        </svg>
    </a>

    @if (! empty($isMobileDialog))
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                    class="min-h-11 w-full inline-flex items-center justify-center gap-2 px-3 rounded-xl text-sm font-semibold text-rose-700 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/10 transition-colors">
                <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/>
                </svg>
                <span>Keluar Akun</span>
            </button>
        </form>
    @endif
</div>
