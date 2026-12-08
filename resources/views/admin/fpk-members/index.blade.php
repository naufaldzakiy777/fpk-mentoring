@extends('layouts.app')

@section('title', 'Pengurus & Akun FPK')
@section('heading', 'Pengurus & Akun FPK')
@section('subheading', 'Panel Superadmin terpusat untuk direktori pengurus per generasi, status aktif kas, akun login, dan role')

@section('content')
@php
    $memberFilterCount = collect(['search', 'generation', 'division', 'active', 'role'])
        ->filter(fn ($k) => request()->filled($k))->count();
@endphp

<div x-data="{
        withAccount: false,
        editMember: { action: '', name: '', generation: 3, position: '', division: '', is_active: 1 },
        accountModal: { action: '', deleteAction: '', hasAccount: false, memberName: '', npm: '', email: '', role: 'viewer', prodi: '', phone: '' },
        editUser: { action: '', npm: '', name: '', email: '', role: 'viewer', prodi: '', phone: '' },
        confirmDelete: { action: '', title: '', message: '' },
        openDialog(refName) {
            const dlg = this.$refs[refName];
            if (dlg && !dlg.open) dlg.showModal();
        },
        closeDialog(refName) {
            const dlg = this.$refs[refName];
            if (dlg && dlg.open) dlg.close();
        },
        openEditMember(data) {
            this.editMember = data;
            this.openDialog('editMemberDialog');
        },
        openAccountModal(data) {
            this.accountModal = data;
            this.openDialog('accountDialog');
        },
        openEditUser(data) {
            this.editUser = data;
            this.openDialog('editUserDialog');
        },
        openConfirmDelete(action, title, message) {
            this.confirmDelete = { action, title, message };
            this.openDialog('confirmDeleteDialog');
        }
     }"
     class="space-y-6 text-left">

    <section aria-label="Filter generasi dan ringkasan akun" class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 fpk-enter">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.fpk-members.index') }}"
               class="fpk-pill {{ ! request()->hasAny(['generation', 'active']) ? 'fpk-pill-active' : 'fpk-pill-idle' }}">
                Semua <span class="tabular-nums">({{ $countsByGeneration->sum() }})</span>
            </a>
            @foreach ([3 => 'Generasi 3', 2 => 'Generasi 2', 1 => 'Generasi 1'] as $gen => $label)
                <a href="{{ route('admin.fpk-members.index', ['generation' => $gen]) }}"
                   class="fpk-pill {{ (string) request('generation') === (string) $gen ? 'fpk-pill-active' : 'fpk-pill-idle' }}">
                    {{ $label }} <span class="tabular-nums">({{ $countsByGeneration->get($gen, 0) }})</span>
                </a>
            @endforeach
            <a href="{{ route('admin.fpk-members.index', ['active' => 1]) }}"
               class="fpk-pill {{ request('active') === '1' ? 'fpk-pill-active' : 'fpk-pill-idle' }}">
                Aktif Kas <span class="tabular-nums">({{ $activeCount }})</span>
            </a>
        </div>

        <div class="fpk-glass-surface rounded-2xl px-4 py-2.5 text-xs text-neutral-700 dark:text-neutral-300 tabular-nums shrink-0">
            Total akun: <strong class="text-[#0a0a0a] dark:text-[#fafafa]">{{ array_sum($roleCounts) }}</strong>
            &middot; SA {{ $roleCounts['superadmin'] }}
            &middot; Adm {{ $roleCounts['admin'] }}
            &middot; Bnd {{ $roleCounts['bendahara'] }}
            &middot; Vw {{ $roleCounts['viewer'] }}
        </div>
    </section>

    <section aria-labelledby="members-directory-heading" class="fpk-card overflow-hidden fpk-enter" style="--enter-delay: 60ms">
        <div class="flex flex-col lg:flex-row gap-3 lg:items-end justify-between p-5 border-b border-black/[0.08] dark:border-white/10">
            <div class="flex-1 min-w-0">
                <x-collapsible-filter id="fpk-members-filter"
                                      label="Filter Pengurus & Akun"
                                      :active-count="$memberFilterCount"
                                      :reset-url="route('admin.fpk-members.index')">
                    <form method="GET" class="grid sm:grid-cols-2 lg:flex lg:flex-wrap gap-2.5 flex-1 items-end">
                        <div class="sm:col-span-2 lg:flex-1 lg:min-w-[200px]">
                            <label for="member-search" class="block text-xs font-semibold mb-1 text-neutral-700 dark:text-neutral-300">Cari Pengurus / Akun</label>
                            <input id="member-search" type="search" name="search" value="{{ request('search') }}"
                                   placeholder="Nama, jabatan, divisi, NPM, atau email"
                                   class="fpk-input w-full">
                        </div>
                        <div>
                            <label for="member-gen" class="block text-xs font-semibold mb-1 text-neutral-700 dark:text-neutral-300">Generasi</label>
                            <select id="member-gen" name="generation" onchange="this.form.submit()" class="fpk-input w-full lg:w-auto">
                                <option value="">Semua Generasi</option>
                                @foreach ($countsByGeneration->keys() as $gen)
                                    <option value="{{ $gen }}" @selected((string) request('generation') === (string) $gen)>Generasi {{ $gen }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="member-div" class="block text-xs font-semibold mb-1 text-neutral-700 dark:text-neutral-300">Divisi</label>
                            <select id="member-div" name="division" onchange="this.form.submit()" class="fpk-input w-full lg:w-auto">
                                <option value="">Semua Divisi</option>
                                @foreach ($divisions as $div)
                                    <option value="{{ $div }}" @selected(request('division') === $div)>{{ $div }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="member-active" class="block text-xs font-semibold mb-1 text-neutral-700 dark:text-neutral-300">Status Kas</label>
                            <select id="member-active" name="active" onchange="this.form.submit()" class="fpk-input w-full lg:w-auto">
                                <option value="">Semua Status</option>
                                <option value="1" @selected(request('active') === '1')>Aktif</option>
                                <option value="0" @selected(request('active') === '0')>Nonaktif</option>
                            </select>
                        </div>
                        <div>
                            <label for="member-role" class="block text-xs font-semibold mb-1 text-neutral-700 dark:text-neutral-300">Role</label>
                            <select id="member-role" name="role" onchange="this.form.submit()" class="fpk-input w-full lg:w-auto">
                                <option value="">Semua Role</option>
                                @foreach (config('mentoring.roles') as $key => $cfg)
                                    <option value="{{ $key }}" @selected(request('role') === $key)>{{ $cfg['label'] }}</option>
                                @endforeach
                                <option value="unlinked" @selected(request('role') === 'unlinked')>Tanpa Akun</option>
                            </select>
                        </div>
                        <div class="flex gap-2">
                            <button type="submit" class="fpk-btn-secondary flex-1 lg:flex-none">Filter</button>
                            @if ($memberFilterCount > 0)
                                <a href="{{ route('admin.fpk-members.index') }}" class="fpk-btn-secondary">Reset</a>
                            @endif
                        </div>
                    </form>
                </x-collapsible-filter>
            </div>

            <button type="button" @click="openDialog('createMemberDialog')" class="fpk-btn-primary shrink-0">
                Tambah Pengurus
            </button>
        </div>

        <h2 id="members-directory-heading" class="sr-only">Direktori Pengurus FPK</h2>

        {{-- Mobile vertical member cards (< md) --}}
        <div class="md:hidden divide-y divide-black/[0.08] dark:divide-white/10 text-left">
            @forelse ($fpkMembers as $fm)
                @php $roleCfg = $fm->user ? config("mentoring.roles.{$fm->user->role}") : null; @endphp
                <article class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-[#0a0a0a] dark:text-[#fafafa]">{{ $fm->name }}</p>
                            <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">
                                {{ $fm->generationLabel() }} &middot; {{ $fm->position ?: '-' }}
                                @if ($fm->division) &middot; {{ $fm->division }} @endif
                            </p>
                        </div>
                        <form method="POST" action="{{ route('admin.fpk-members.toggle', $fm) }}" class="shrink-0">
                            @csrf @method('PATCH')
                            <button type="submit"
                                    aria-pressed="{{ $fm->is_active ? 'true' : 'false' }}"
                                    class="min-h-10 inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-semibold border fpk-tactile
                                           {{ $fm->is_active
                                               ? 'bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-500/12 dark:text-emerald-300 dark:border-emerald-500/30'
                                               : 'bg-neutral-100 text-neutral-700 border-neutral-300 dark:bg-white/[0.05] dark:text-neutral-300 dark:border-white/15' }}">
                                <span aria-hidden="true"
                                      class="relative inline-flex h-4 w-7 shrink-0 items-center rounded-full {{ $fm->is_active ? 'bg-emerald-600 dark:bg-emerald-400' : 'bg-neutral-400 dark:bg-neutral-600' }}">
                                    <span class="inline-block h-3 w-3 rounded-full bg-white shadow-xs transition-transform {{ $fm->is_active ? 'translate-x-3.5' : 'translate-x-0.5' }}"></span>
                                </span>
                                <span>{{ $fm->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </button>
                        </form>
                    </div>

                    <div class="fpk-subcard px-3 py-2.5 text-xs">
                        @if ($fm->user)
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center rounded-md border px-2 py-0.5 font-semibold {{ $roleCfg['classes'] ?? 'bg-neutral-100 text-neutral-800 border-neutral-300 dark:bg-white/[0.06] dark:text-neutral-300 dark:border-white/15' }}">
                                    {{ $roleCfg['label'] ?? $fm->user->role }}
                                </span>
                                <span class="font-mono text-neutral-700 dark:text-neutral-300 break-all">{{ $fm->user->email }}</span>
                            </div>
                            <p class="font-mono tabular-nums text-neutral-600 dark:text-neutral-400 mt-1">NPM: {{ $fm->user->npm }}</p>
                        @else
                            <span class="text-neutral-600 dark:text-neutral-400">Belum terhubung akun login</span>
                        @endif
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button type="button"
                                @click="openAccountModal({
                                    action: '{{ route('admin.fpk-members.account.upsert', $fm) }}',
                                    deleteAction: '{{ route('admin.fpk-members.account.destroy', $fm) }}',
                                    hasAccount: {{ $fm->user ? 'true' : 'false' }},
                                    memberName: @js($fm->name),
                                    npm: @js($fm->user?->npm ?? ''),
                                    email: @js($fm->user?->email ?? ''),
                                    role: @js($fm->user?->role ?? 'viewer'),
                                    prodi: @js($fm->user?->prodi ?? ''),
                                    phone: @js($fm->user?->phone ?? '')
                                })"
                                class="fpk-btn-secondary flex-1 !text-xs !px-3">
                            {{ $fm->user ? 'Akun & Role' : '+ Akun' }}
                        </button>
                        <button type="button"
                                @click="openEditMember({
                                    action: '{{ route('admin.fpk-members.update', $fm) }}',
                                    name: @js($fm->name),
                                    generation: {{ $fm->generation }},
                                    position: @js($fm->position ?? ''),
                                    division: @js($fm->division ?? ''),
                                    is_active: {{ $fm->is_active ? 1 : 0 }}
                                })"
                                class="fpk-btn-secondary !text-xs !px-3.5">
                            Edit
                        </button>
                        <button type="button"
                                @click="openConfirmDelete(@js(route('admin.fpk-members.destroy', $fm)), 'Hapus Pengurus', @js('Hapus data pengurus ' . $fm->name . ' dari direktori FPK?'))"
                                class="fpk-btn-danger !text-xs !px-3.5">
                            Hapus
                        </button>
                    </div>
                </article>
            @empty
                <p class="p-5 text-sm text-neutral-600 dark:text-neutral-400">Belum ada data pengurus FPK.</p>
            @endforelse
        </div>

        <div tabindex="0" role="region" aria-labelledby="members-directory-heading" class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead>
                    <tr class="fpk-table-head">
                        <th scope="col" class="px-5 py-3.5">Pengurus</th>
                        <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Generasi</th>
                        <th scope="col" class="px-5 py-3.5">Jabatan & Divisi</th>
                        <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Status Aktif Kas</th>
                        <th scope="col" class="px-5 py-3.5">Akun Login & Role</th>
                        <th scope="col" class="px-5 py-3.5 text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e5e5e5] dark:divide-white/10">
                    @forelse ($fpkMembers as $fm)
                        @php $roleCfg = $fm->user ? config("mentoring.roles.{$fm->user->role}") : null; @endphp
                        <tr class="hover:bg-[#f5f5f5]/70 dark:hover:bg-white/[0.02] transition-colors">
                            <td class="px-5 py-3.5 min-w-48">
                                <p class="font-semibold text-[#0a0a0a] dark:text-[#fafafa]">{{ $fm->name }}</p>
                                <p class="text-xs font-mono text-neutral-600 dark:text-neutral-400">{{ $fm->slug }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-xs font-semibold text-neutral-700 dark:text-neutral-300 whitespace-nowrap">
                                {{ $fm->generationLabel() }}
                            </td>
                            <td class="px-5 py-3.5 min-w-44">
                                <p class="text-sm text-[#0a0a0a] dark:text-neutral-200">{{ $fm->position ?: '-' }}</p>
                                <p class="text-xs text-neutral-600 dark:text-neutral-400">{{ $fm->division ?: '-' }}</p>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <form method="POST" action="{{ route('admin.fpk-members.toggle', $fm) }}">
                                    @csrf @method('PATCH')
                                    <button type="submit"
                                            aria-pressed="{{ $fm->is_active ? 'true' : 'false' }}"
                                            class="min-h-11 inline-flex items-center gap-2.5 rounded-full px-3.5 py-2 text-xs font-semibold border fpk-tactile
                                                   {{ $fm->is_active
                                                       ? 'bg-emerald-50 text-emerald-800 border-emerald-300 hover:bg-emerald-100 dark:bg-emerald-500/12 dark:text-emerald-300 dark:border-emerald-500/30 dark:hover:bg-emerald-500/20'
                                                       : 'bg-neutral-100 text-neutral-700 border-neutral-300 hover:bg-neutral-200 dark:bg-white/[0.05] dark:text-neutral-300 dark:border-white/15 dark:hover:bg-white/[0.10]' }}">
                                        <span aria-hidden="true"
                                              class="relative inline-flex h-4 w-7 shrink-0 items-center rounded-full transition-colors {{ $fm->is_active ? 'bg-emerald-600 dark:bg-emerald-400' : 'bg-neutral-400 dark:bg-neutral-600' }}">
                                            <span class="inline-block h-3 w-3 rounded-full bg-white shadow-xs transition-transform {{ $fm->is_active ? 'translate-x-3.5' : 'translate-x-0.5' }}"></span>
                                        </span>
                                        <span>{{ $fm->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                    </button>
                                </form>
                            </td>
                            <td class="px-5 py-3.5 min-w-52">
                                @if ($fm->user)
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="inline-flex items-center rounded-md border px-2.5 py-0.5 text-xs font-semibold {{ $roleCfg['classes'] ?? 'bg-neutral-100 text-neutral-800 border-neutral-300 dark:bg-white/[0.06] dark:text-neutral-300 dark:border-white/15' }}">
                                            {{ $roleCfg['label'] ?? $fm->user->role }}
                                        </span>
                                        <span class="text-xs font-mono text-neutral-700 dark:text-neutral-300">{{ $fm->user->email }}</span>
                                    </div>
                                    <p class="text-xs font-mono tabular-nums text-neutral-600 dark:text-neutral-400 mt-1">NPM: {{ $fm->user->npm }}</p>
                                @else
                                    <span class="text-xs text-neutral-600 dark:text-neutral-400">Belum ada akun</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="flex items-center justify-end gap-2">
                                    <button type="button"
                                            @click="openAccountModal({
                                                action: '{{ route('admin.fpk-members.account.upsert', $fm) }}',
                                                deleteAction: '{{ route('admin.fpk-members.account.destroy', $fm) }}',
                                                hasAccount: {{ $fm->user ? 'true' : 'false' }},
                                                memberName: @js($fm->name),
                                                npm: @js($fm->user?->npm ?? ''),
                                                email: @js($fm->user?->email ?? ''),
                                                role: @js($fm->user?->role ?? 'viewer'),
                                                prodi: @js($fm->user?->prodi ?? ''),
                                                phone: @js($fm->user?->phone ?? '')
                                            })"
                                            class="fpk-btn-secondary text-xs px-3">
                                        {{ $fm->user ? 'Akun & Role' : '+ Akun' }}
                                    </button>
                                    <button type="button"
                                            @click="openEditMember({
                                                action: '{{ route('admin.fpk-members.update', $fm) }}',
                                                name: @js($fm->name),
                                                generation: {{ $fm->generation }},
                                                position: @js($fm->position ?? ''),
                                                division: @js($fm->division ?? ''),
                                                is_active: {{ $fm->is_active ? 1 : 0 }}
                                            })"
                                            class="fpk-btn-secondary text-xs px-3">
                                        Edit
                                    </button>
                                    <button type="button"
                                            @click="openConfirmDelete(@js(route('admin.fpk-members.destroy', $fm)), 'Hapus Pengurus', @js('Hapus data pengurus ' . $fm->name . ' dari direktori FPK?'))"
                                            class="fpk-btn-danger text-xs px-3">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-left text-sm text-neutral-600 dark:text-neutral-400">Belum ada data pengurus FPK.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($fpkMembers->hasPages())
            <div class="px-5 py-4 border-t border-[#e5e5e5] dark:border-white/10">{{ $fpkMembers->links() }}</div>
        @endif
    </section>

    <section aria-labelledby="unlinked-users-heading" class="fpk-card overflow-hidden fpk-enter" style="--enter-delay: 110ms">
        <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 border-b border-[#e5e5e5] dark:border-white/10">
            <div>
                <h2 id="unlinked-users-heading" class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">Akun Sistem Tanpa Tautan Pengurus</h2>
                <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">Akun login yang belum tertaut ke baris direktori pengurus FPK</p>
            </div>
            <button type="button" @click="openDialog('createUserDialog')" class="fpk-btn-secondary text-xs">
                + Akun Mandiri
            </button>
        </div>
        <div class="divide-y divide-[#e5e5e5] dark:divide-white/10">
            @forelse ($unlinkedUsers as $u)
                @php $uRoleCfg = config("mentoring.roles.{$u->role}"); @endphp
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-5 py-3.5">
                    <div>
                        <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa]">{{ $u->name }}</p>
                        <p class="text-xs font-mono tabular-nums text-neutral-600 dark:text-neutral-400">{{ $u->npm }} &middot; {{ $u->email }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-md border px-2.5 py-0.5 text-xs font-semibold {{ $uRoleCfg['classes'] ?? '' }}">
                            {{ $uRoleCfg['label'] ?? $u->role }}
                        </span>
                        <button type="button"
                                @click="openEditUser({
                                    action: '{{ route('admin.fpk-members.users.update', $u) }}',
                                    npm: @js($u->npm),
                                    name: @js($u->name),
                                    email: @js($u->email),
                                    role: @js($u->role),
                                    prodi: @js($u->prodi ?? ''),
                                    phone: @js($u->phone ?? '')
                                })"
                                class="fpk-btn-secondary text-xs px-3">
                            Edit
                        </button>
                        @if ($u->id !== auth()->id())
                            <button type="button"
                                    @click="openConfirmDelete(@js(route('admin.fpk-members.users.destroy', $u)), 'Hapus Akun Mandiri', @js('Hapus akun login ' . $u->name . ' secara permanen?'))"
                                    class="fpk-btn-danger text-xs px-3">
                                Hapus
                            </button>
                        @endif
                    </div>
                </div>
            @empty
                <p class="px-5 py-6 text-sm text-neutral-600 dark:text-neutral-400">Seluruh akun login saat ini sudah tertaut ke direktori pengurus FPK.</p>
            @endforelse
        </div>
    </section>

    <dialog x-ref="createMemberDialog" id="create-member-dialog" closedby="any" aria-labelledby="create-member-title"
            class="fpk-dialog fpk-glass-surface m-auto w-[min(94vw,32rem)] rounded-2xl p-0 text-[#0a0a0a] dark:text-[#fafafa]">
        <div class="px-6 py-4 border-b border-[#e5e5e5] dark:border-white/10">
            <h2 id="create-member-title" class="text-base font-bold">Tambah Pengurus FPK</h2>
        </div>
        <form method="POST" action="{{ route('admin.fpk-members.store') }}" class="p-6 space-y-4">
            @csrf
            <div>
                <label for="cm-name" class="block text-xs font-semibold mb-1.5">Nama Lengkap</label>
                <input id="cm-name" type="text" name="name" required autofocus placeholder="Nama lengkap pengurus" class="fpk-input w-full">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="cm-gen" class="block text-xs font-semibold mb-1.5">Generasi</label>
                    <input id="cm-gen" type="number" name="generation" min="1" max="20" value="3" required class="fpk-input w-full tabular-nums">
                </div>
                <div>
                    <label for="cm-active" class="block text-xs font-semibold mb-1.5">Status Kas</label>
                    <select id="cm-active" name="is_active" class="fpk-input w-full">
                        <option value="1">Aktif (Ditagih Kas)</option>
                        <option value="0">Nonaktif (Arsip)</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="cm-pos" class="block text-xs font-semibold mb-1.5">Jabatan</label>
                    <input id="cm-pos" type="text" name="position" placeholder="Mis. Humas" class="fpk-input w-full">
                </div>
                <div>
                    <label for="cm-div" class="block text-xs font-semibold mb-1.5">Divisi</label>
                    <input id="cm-div" type="text" name="division" placeholder="Mis. BPH Inti" class="fpk-input w-full">
                </div>
            </div>
            <label for="cm-with-acc" class="min-h-11 inline-flex items-center gap-2.5 text-sm font-medium">
                <input id="cm-with-acc" type="checkbox" name="with_account" value="1" x-model="withAccount" class="w-4 h-4 rounded">
                <span>Sekaligus buatkan akun login sistem</span>
            </label>
            <div x-show="withAccount" x-cloak class="space-y-3 pt-3 border-t border-[#e5e5e5] dark:border-white/10">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="cm-npm" class="block text-xs font-semibold mb-1">NPM / Username</label>
                        <input id="cm-npm" type="text" name="npm" :required="withAccount" class="fpk-input w-full tabular-nums">
                    </div>
                    <div>
                        <label for="cm-role" class="block text-xs font-semibold mb-1">Role</label>
                        <select id="cm-role" name="role" :required="withAccount" class="fpk-input w-full">
                            @foreach (config('mentoring.roles') as $key => $cfg)
                                <option value="{{ $key }}" @selected($key === 'viewer')>{{ $cfg['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label for="cm-email" class="block text-xs font-semibold mb-1">Email Login</label>
                    <input id="cm-email" type="email" name="email" :required="withAccount" class="fpk-input w-full">
                </div>
                <div>
                    <label for="cm-pass" class="block text-xs font-semibold mb-1">Password Awal</label>
                    <input id="cm-pass" type="password" name="password" :required="withAccount" minlength="6" placeholder="Minimal 6 karakter" class="fpk-input w-full">
                </div>
            </div>
            <div class="flex gap-2.5 pt-2">
                <button type="button" @click="closeDialog('createMemberDialog')" class="fpk-btn-secondary flex-1">Batal</button>
                <button type="submit" class="fpk-btn-primary flex-1">Simpan Pengurus</button>
            </div>
        </form>
    </dialog>

    <dialog x-ref="editMemberDialog" id="edit-member-dialog" closedby="any" aria-labelledby="edit-member-title"
            class="fpk-dialog fpk-glass-surface m-auto w-[min(94vw,32rem)] rounded-2xl p-0 text-[#0a0a0a] dark:text-[#fafafa]">
        <div class="px-6 py-4 border-b border-[#e5e5e5] dark:border-white/10">
            <h2 id="edit-member-title" class="text-base font-bold">Edit Data Pengurus</h2>
        </div>
        <form method="POST" :action="editMember.action" class="p-6 space-y-4">
            @csrf @method('PUT')
            <div>
                <label for="em-name" class="block text-xs font-semibold mb-1.5">Nama Lengkap</label>
                <input id="em-name" type="text" name="name" x-model="editMember.name" required class="fpk-input w-full">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="em-gen" class="block text-xs font-semibold mb-1.5">Generasi</label>
                    <input id="em-gen" type="number" name="generation" x-model="editMember.generation" min="1" max="20" required class="fpk-input w-full tabular-nums">
                </div>
                <div>
                    <label for="em-active" class="block text-xs font-semibold mb-1.5">Status Kas</label>
                    <select id="em-active" name="is_active" x-model="editMember.is_active" class="fpk-input w-full">
                        <option value="1">Aktif</option>
                        <option value="0">Nonaktif</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="em-pos" class="block text-xs font-semibold mb-1.5">Jabatan</label>
                    <input id="em-pos" type="text" name="position" x-model="editMember.position" class="fpk-input w-full">
                </div>
                <div>
                    <label for="em-div" class="block text-xs font-semibold mb-1.5">Divisi</label>
                    <input id="em-div" type="text" name="division" x-model="editMember.division" class="fpk-input w-full">
                </div>
            </div>
            <div class="flex gap-2.5 pt-2">
                <button type="button" @click="closeDialog('editMemberDialog')" class="fpk-btn-secondary flex-1">Batal</button>
                <button type="submit" class="fpk-btn-primary flex-1">Simpan Perubahan</button>
            </div>
        </form>
    </dialog>

    <dialog x-ref="accountDialog" id="account-member-dialog" closedby="any" aria-labelledby="account-dialog-title"
            class="fpk-dialog fpk-glass-surface m-auto w-[min(94vw,32rem)] rounded-2xl p-0 text-[#0a0a0a] dark:text-[#fafafa]">
        <div class="px-6 py-4 border-b border-[#e5e5e5] dark:border-white/10">
            <h2 id="account-dialog-title" class="text-base font-bold" x-text="'Akun Login & Role: ' + accountModal.memberName"></h2>
        </div>
        <form method="POST" :action="accountModal.action" class="p-6 space-y-4">
            @csrf @method('PUT')
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="am-npm" class="block text-xs font-semibold mb-1.5">NPM / Username</label>
                    <input id="am-npm" type="text" name="npm" x-model="accountModal.npm" required class="fpk-input w-full tabular-nums">
                </div>
                <div>
                    <label for="am-role" class="block text-xs font-semibold mb-1.5">Role</label>
                    <select id="am-role" name="role" x-model="accountModal.role" required class="fpk-input w-full">
                        @foreach (config('mentoring.roles') as $key => $cfg)
                            <option value="{{ $key }}">{{ $cfg['label'] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label for="am-email" class="block text-xs font-semibold mb-1.5">Email Login</label>
                <input id="am-email" type="email" name="email" x-model="accountModal.email" required class="fpk-input w-full">
            </div>
            <div>
                <label for="am-prodi" class="block text-xs font-semibold mb-1.5">Program Studi (Opsional)</label>
                <select id="am-prodi" name="prodi" x-model="accountModal.prodi" class="fpk-input w-full">
                    <option value="">Pilih prodi</option>
                    @foreach ($prodiList as $p)
                        <option value="{{ $p }}">{{ $p }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="am-pass" class="block text-xs font-semibold mb-1.5">Password</label>
                <input id="am-pass" type="password" name="password" :required="!accountModal.hasAccount" minlength="6"
                       :placeholder="accountModal.hasAccount ? 'Kosongkan jika tidak diganti' : 'Password awal (min. 6 karakter)'"
                       class="fpk-input w-full">
            </div>
            <div class="flex gap-2.5 pt-2">
                <button type="button" @click="closeDialog('accountDialog')" class="fpk-btn-secondary flex-1">Batal</button>
                <button type="submit" class="fpk-btn-primary flex-1">Simpan Akun</button>
            </div>
        </form>
        <div x-show="accountModal.hasAccount" class="px-6 pb-6">
            <button type="button"
                    @click="closeDialog('accountDialog'); openConfirmDelete(accountModal.deleteAction, 'Hapus / Putus Akun Login', 'Hapus atau putus tautan akun login untuk ' + accountModal.memberName + '?')"
                    class="fpk-btn-danger w-full text-xs">
                Hapus / Putus Akun Login
            </button>
        </div>
    </dialog>

    <dialog x-ref="createUserDialog" id="create-user-dialog" closedby="any" aria-labelledby="create-user-title"
            class="fpk-dialog fpk-glass-surface m-auto w-[min(94vw,32rem)] rounded-2xl p-0 text-[#0a0a0a] dark:text-[#fafafa]">
        <div class="px-6 py-4 border-b border-[#e5e5e5] dark:border-white/10">
            <h2 id="create-user-title" class="text-base font-bold">Tambah Akun Mandiri</h2>
        </div>
        <form method="POST" action="{{ route('admin.fpk-members.users.store') }}" class="p-6 space-y-4">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="cu-npm" class="block text-xs font-semibold mb-1.5">NPM / Username</label>
                    <input id="cu-npm" type="text" name="npm" required class="fpk-input w-full tabular-nums">
                </div>
                <div>
                    <label for="cu-role" class="block text-xs font-semibold mb-1.5">Role</label>
                    <select id="cu-role" name="role" required class="fpk-input w-full">
                        @foreach (config('mentoring.roles') as $key => $cfg)
                            <option value="{{ $key }}">{{ $cfg['label'] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label for="cu-name" class="block text-xs font-semibold mb-1.5">Nama Lengkap</label>
                <input id="cu-name" type="text" name="name" required class="fpk-input w-full">
            </div>
            <div>
                <label for="cu-email" class="block text-xs font-semibold mb-1.5">Email</label>
                <input id="cu-email" type="email" name="email" required class="fpk-input w-full">
            </div>
            <div>
                <label for="cu-pass" class="block text-xs font-semibold mb-1.5">Password</label>
                <input id="cu-pass" type="password" name="password" required minlength="6" placeholder="Minimal 6 karakter" class="fpk-input w-full">
            </div>
            <div class="flex gap-2.5 pt-2">
                <button type="button" @click="closeDialog('createUserDialog')" class="fpk-btn-secondary flex-1">Batal</button>
                <button type="submit" class="fpk-btn-primary flex-1">Simpan Akun</button>
            </div>
        </form>
    </dialog>

    <dialog x-ref="editUserDialog" id="edit-user-dialog" closedby="any" aria-labelledby="edit-user-title"
            class="fpk-dialog fpk-glass-surface m-auto w-[min(94vw,32rem)] rounded-2xl p-0 text-[#0a0a0a] dark:text-[#fafafa]">
        <div class="px-6 py-4 border-b border-[#e5e5e5] dark:border-white/10">
            <h2 id="edit-user-title" class="text-base font-bold">Edit Akun & Role</h2>
        </div>
        <form method="POST" :action="editUser.action" class="p-6 space-y-4">
            @csrf @method('PUT')
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="eu-npm" class="block text-xs font-semibold mb-1.5">NPM / Username</label>
                    <input id="eu-npm" type="text" name="npm" x-model="editUser.npm" required class="fpk-input w-full tabular-nums">
                </div>
                <div>
                    <label for="eu-role" class="block text-xs font-semibold mb-1.5">Role</label>
                    <select id="eu-role" name="role" x-model="editUser.role" required class="fpk-input w-full">
                        @foreach (config('mentoring.roles') as $key => $cfg)
                            <option value="{{ $key }}">{{ $cfg['label'] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label for="eu-name" class="block text-xs font-semibold mb-1.5">Nama Lengkap</label>
                <input id="eu-name" type="text" name="name" x-model="editUser.name" required class="fpk-input w-full">
            </div>
            <div>
                <label for="eu-email" class="block text-xs font-semibold mb-1.5">Email</label>
                <input id="eu-email" type="email" name="email" x-model="editUser.email" required class="fpk-input w-full">
            </div>
            <div>
                <label for="eu-pass" class="block text-xs font-semibold mb-1.5">Password Baru (Opsional)</label>
                <input id="eu-pass" type="password" name="password" minlength="6" placeholder="Kosongkan jika tidak diganti" class="fpk-input w-full">
            </div>
            <div class="flex gap-2.5 pt-2">
                <button type="button" @click="closeDialog('editUserDialog')" class="fpk-btn-secondary flex-1">Batal</button>
                <button type="submit" class="fpk-btn-primary flex-1">Simpan Perubahan</button>
            </div>
        </form>
    </dialog>

    <dialog x-ref="confirmDeleteDialog" id="confirm-delete-dialog" closedby="closerequest" aria-labelledby="confirm-delete-title"
            class="fpk-dialog fpk-glass-surface m-auto w-[min(94vw,28rem)] rounded-2xl p-0 text-[#0a0a0a] dark:text-[#fafafa]">
        <div class="px-6 py-4 border-b border-[#e5e5e5] dark:border-white/10 text-left">
            <h2 id="confirm-delete-title" class="text-base font-bold" x-text="confirmDelete.title">Konfirmasi Hapus</h2>
            <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-1" x-text="confirmDelete.message"></p>
        </div>
        <form method="POST" :action="confirmDelete.action" class="p-6 flex justify-end gap-2.5">
            @csrf @method('DELETE')
            <button type="button" autofocus @click="closeDialog('confirmDeleteDialog')" class="fpk-btn-secondary">Batal</button>
            <button type="submit" class="fpk-btn-danger">Ya, Hapus</button>
        </form>
    </dialog>
</div>
@endsection
