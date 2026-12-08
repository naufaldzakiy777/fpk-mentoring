@extends('layouts.app')

@section('title', 'Kategori Keuangan')
@section('heading', 'Kategori Keuangan')
@section('subheading', 'Klasifikasi pos pemasukan dan pengeluaran buku besar FPK')

@section('content')
@include('finance.partials.subnav')

@php
    $canManage = auth()->user()?->canManageFinance() === true;
    $incomeCount = $categories->where('type', 'income')->count();
    $expenseCount = $categories->where('type', 'expense')->count();
    $catFilterCount = collect(['type', 'active'])->filter(fn ($k) => request()->filled($k))->count();
@endphp

<div x-data="{
        showCreate: @js($errors->any()),
        createType: @js(old('type', 'expense')),
        submitting: false,
        editUrl: '',
        editName: '',
        editCode: '',
        editSlug: '',
        editType: 'expense',
        editDescription: '',
        editIsSystem: false,
        editHasEntries: false,
        deleteUrl: '',
        deleteName: '',
        openEdit(cat) {
            this.editUrl = cat.url;
            this.editName = cat.name;
            this.editCode = cat.code;
            this.editSlug = cat.slug;
            this.editType = cat.type;
            this.editDescription = cat.description || '';
            this.editIsSystem = Boolean(cat.is_system);
            this.editHasEntries = Number(cat.entries_count) > 0;
            if (this.$refs.editDialog && !this.$refs.editDialog.open) {
                this.$refs.editDialog.showModal();
            }
        },
        closeEdit() {
            if (this.$refs.editDialog && this.$refs.editDialog.open) {
                this.$refs.editDialog.close();
            }
        },
        openDelete(cat) {
            this.deleteUrl = cat.url;
            this.deleteName = cat.name;
            if (this.$refs.deleteDialog && !this.$refs.deleteDialog.open) {
                this.$refs.deleteDialog.showModal();
            }
        },
        closeDelete() {
            if (this.$refs.deleteDialog && this.$refs.deleteDialog.open) {
                this.$refs.deleteDialog.close();
            }
        }
     }"
     class="space-y-6">

    <section class="fpk-liquid-glass rounded-3xl p-5 sm:p-6 fpk-enter">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="grid grid-cols-3 gap-4 sm:gap-8 text-left">
                <div>
                    <p class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">Total Kategori</p>
                    <p class="mt-1 text-2xl font-extrabold tabular-nums text-[#0a0a0a] dark:text-[#fafafa]">{{ $categories->count() }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">Pemasukan</p>
                    <p class="mt-1 text-2xl font-extrabold tabular-nums text-emerald-700 dark:text-emerald-400">{{ $incomeCount }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">Pengeluaran</p>
                    <p class="mt-1 text-2xl font-extrabold tabular-nums text-rose-700 dark:text-rose-400">{{ $expenseCount }}</p>
                </div>
            </div>

            @if ($canManage)
                <button type="button"
                        @click="showCreate = !showCreate"
                        :aria-expanded="showCreate.toString()"
                        aria-controls="create-category-panel"
                        class="fpk-btn-primary shrink-0">
                    <svg class="w-4 h-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span x-text="showCreate ? 'Tutup Form Kategori' : 'Tambah Kategori Baru'">Tambah Kategori Baru</span>
                </button>
            @endif
        </div>
    </section>

    @if ($canManage)
        <section id="create-category-panel"
                 x-show="showCreate"
                 x-cloak
                 aria-labelledby="create-category-heading"
                 class="fpk-card p-5 sm:p-6">
            <h2 id="create-category-heading" class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa] mb-4 text-left">
                Tambah Kategori Keuangan
            </h2>

            <form method="POST" action="{{ route('finance.categories.store') }}" @submit="submitting = true" class="space-y-4 text-left">
                @csrf

                <fieldset>
                    <legend class="text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-2">
                        Tipe Pos <span aria-hidden="true" class="text-rose-700 dark:text-rose-400">*</span>
                    </legend>
                    <div class="grid sm:grid-cols-2 gap-3 max-w-md">
                        <label for="cat-type-income"
                               class="min-h-11 flex items-center gap-3 px-4 py-2 rounded-xl border transition-colors"
                               :class="createType === 'income' ? 'border-emerald-600 bg-emerald-50 dark:bg-emerald-500/12 text-emerald-800 dark:text-emerald-300 font-semibold' : 'border-[#e5e5e5] dark:border-white/12 bg-[#fafafa] dark:bg-[#080808] text-neutral-700 dark:text-neutral-300'">
                            <input id="cat-type-income" type="radio" name="type" value="income" x-model="createType" required class="accent-emerald-700">
                            <span class="text-sm">Pemasukan</span>
                        </label>
                        <label for="cat-type-expense"
                               class="min-h-11 flex items-center gap-3 px-4 py-2 rounded-xl border transition-colors"
                               :class="createType === 'expense' ? 'border-rose-600 bg-rose-50 dark:bg-rose-500/12 text-rose-800 dark:text-rose-300 font-semibold' : 'border-[#e5e5e5] dark:border-white/12 bg-[#fafafa] dark:bg-[#080808] text-neutral-700 dark:text-neutral-300'">
                            <input id="cat-type-expense" type="radio" name="type" value="expense" x-model="createType" required class="accent-rose-700">
                            <span class="text-sm">Pengeluaran</span>
                        </label>
                    </div>
                </fieldset>

                <div class="grid md:grid-cols-3 gap-4">
                    <div>
                        <label for="cat-name" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">
                            Nama Kategori <span aria-hidden="true" class="text-rose-700 dark:text-rose-400">*</span>
                        </label>
                        <input id="cat-name" type="text" name="name" value="{{ old('name') }}" required minlength="2" maxlength="100"
                               placeholder="Contoh: Sewa Proyektor"
                               class="fpk-input w-full">
                    </div>
                    <div>
                        <label for="cat-code" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">
                            Kode Kategori (Opsional)
                        </label>
                        <input id="cat-code" type="text" name="code" value="{{ old('code') }}" maxlength="40"
                               autocorrect="off" autocapitalize="characters" spellcheck="false"
                               placeholder="Otomatis jika dikosongkan"
                               class="fpk-input w-full font-mono">
                    </div>
                    <div>
                        <label for="cat-desc" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">
                            Keterangan
                        </label>
                        <input id="cat-desc" type="text" name="description" value="{{ old('description') }}" maxlength="255"
                               placeholder="Penjelasan singkat penggunaan pos"
                               class="fpk-input w-full">
                    </div>
                </div>

                <div class="flex justify-end gap-2.5 pt-2">
                    <button type="button" @click="showCreate = false" class="fpk-btn-secondary">
                        Batal
                    </button>
                    <button type="submit" :disabled="submitting" class="fpk-btn-primary">
                        <span x-text="submitting ? 'Menyimpan...' : 'Simpan Kategori'">Simpan Kategori</span>
                    </button>
                </div>
            </form>
        </section>
    @endif

    <section aria-labelledby="categories-table-title" class="fpk-card overflow-hidden fpk-enter" style="--enter-delay: 70ms">
        <div class="p-5 sm:p-6 border-b border-[#e5e5e5] dark:border-white/10 flex flex-col md:flex-row md:items-end md:justify-between gap-4">
            <div class="text-left">
                <h2 id="categories-table-title" class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">Daftar Kategori Kas</h2>
                <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">Kategori sistem dan kategori yang sudah dipakai pada buku besar terlindungi dari penghapusan.</p>
            </div>

            <search class="w-full md:w-auto">
                <x-collapsible-filter id="categories-filter-panel"
                                      label="Filter Kategori"
                                      :active-count="$catFilterCount"
                                      :reset-url="route('finance.categories.index')">
                    <form method="GET" action="{{ route('finance.categories.index') }}" class="grid sm:grid-cols-3 md:flex md:flex-wrap items-end gap-2.5 text-left">
                        <div>
                            <label for="filter-cat-type" class="block text-xs font-semibold mb-1 text-neutral-700 dark:text-neutral-300">Tipe</label>
                            <select id="filter-cat-type" name="type" class="fpk-input w-full md:w-auto">
                                <option value="">Semua Tipe</option>
                                <option value="income" @selected(request('type') === 'income')>Pemasukan</option>
                                <option value="expense" @selected(request('type') === 'expense')>Pengeluaran</option>
                            </select>
                        </div>
                        <div>
                            <label for="filter-cat-active" class="block text-xs font-semibold mb-1 text-neutral-700 dark:text-neutral-300">Status</label>
                            <select id="filter-cat-active" name="active" class="fpk-input w-full md:w-auto">
                                <option value="">Semua Status</option>
                                <option value="1" @selected(request('active') === '1')>Aktif</option>
                                <option value="0" @selected(request('active') === '0')>Nonaktif</option>
                            </select>
                        </div>
                        <div class="flex gap-2">
                            <button type="submit" class="fpk-btn-secondary flex-1 md:flex-none">
                                Filter
                            </button>
                            @if ($catFilterCount > 0)
                                <a href="{{ route('finance.categories.index') }}" class="fpk-btn-secondary">
                                    Reset
                                </a>
                            @endif
                        </div>
                    </form>
                </x-collapsible-filter>
            </search>
        </div>

        {{-- Mobile category cards (< md) --}}
        <div class="md:hidden divide-y divide-black/[0.08] dark:divide-white/10 text-left">
            @forelse ($categories as $category)
                <article class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-semibold text-[#854d0e] dark:text-[#e1a91f]">{{ $category->code }}</span>
                                @if ($category->is_system)
                                    <span class="rounded-md px-2 py-0.5 text-[11px] font-semibold bg-neutral-100 text-neutral-700 border border-neutral-300 dark:bg-white/[0.06] dark:text-neutral-300 dark:border-white/15">Sistem</span>
                                @endif
                            </div>
                            <p class="text-sm font-bold text-[#0a0a0a] dark:text-[#fafafa] mt-1">{{ $category->name }}</p>
                            @if ($category->description)
                                <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">{{ $category->description }}</p>
                            @endif
                        </div>
                        <span class="shrink-0 text-xs font-semibold tabular-nums text-neutral-700 dark:text-neutral-300">
                            {{ number_format($category->entries_count, 0, ',', '.') }} entri
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if ($category->type === 'income')
                            <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-semibold bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-500/12 dark:text-emerald-300 dark:border-emerald-500/30">Pemasukan</span>
                        @else
                            <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-semibold bg-rose-50 text-rose-800 border-rose-300 dark:bg-rose-500/12 dark:text-rose-300 dark:border-rose-500/30">Pengeluaran</span>
                        @endif
                        <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-semibold {{ $category->is_active ? 'bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-500/12 dark:text-emerald-300 dark:border-emerald-500/30' : 'bg-neutral-100 text-neutral-700 border-neutral-300 dark:bg-white/[0.06] dark:text-neutral-300 dark:border-white/15' }}">
                            {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>

                    @if ($canManage)
                        <div class="flex flex-wrap gap-2 pt-1">
                            <button type="button"
                                    @click="openEdit({
                                        url: @js(route('finance.categories.update', $category)),
                                        name: @js($category->name),
                                        code: @js($category->code),
                                        slug: @js($category->slug),
                                        type: @js($category->type),
                                        description: @js($category->description),
                                        is_system: @js($category->is_system),
                                        entries_count: @js($category->entries_count)
                                    })"
                                    class="fpk-btn-secondary !px-3.5 !py-2 !text-xs">
                                Ubah
                            </button>
                            @if (! $category->is_system)
                                <form method="POST" action="{{ route('finance.categories.toggle', $category) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="fpk-btn-secondary !px-3.5 !py-2 !text-xs">
                                        {{ $category->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                                @if ($category->entries_count === 0)
                                    <button type="button"
                                            @click="openDelete({
                                                url: @js(route('finance.categories.destroy', $category)),
                                                name: @js($category->name)
                                            })"
                                            class="fpk-btn-danger !px-3.5 !py-2 !text-xs">
                                        Hapus
                                    </button>
                                @endif
                            @endif
                        </div>
                    @endif
                </article>
            @empty
                <p class="p-5 text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa]">Tidak ada kategori keuangan ditemukan.</p>
            @endforelse
        </div>

        <div tabindex="0" role="region" aria-labelledby="categories-table-title" class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead>
                    <tr class="fpk-table-head">
                        <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Kode</th>
                        <th scope="col" class="px-5 py-3.5">Nama & Keterangan</th>
                        <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Tipe</th>
                        <th scope="col" class="px-5 py-3.5 text-right whitespace-nowrap">Dipakai</th>
                        <th scope="col" class="px-5 py-3.5 whitespace-nowrap">Status</th>
                        @if ($canManage)
                            <th scope="col" class="px-5 py-3.5 text-right whitespace-nowrap">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e5e5e5] dark:divide-white/10">
                    @forelse ($categories as $category)
                        <tr class="hover:bg-[#f5f5f5]/80 dark:hover:bg-white/[0.03] transition-colors">
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold text-[#854d0e] dark:text-[#e1a91f] whitespace-nowrap">
                                {{ $category->code }}
                            </td>
                            <td class="px-5 py-3.5 min-w-60">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-semibold text-[#0a0a0a] dark:text-[#fafafa]">{{ $category->name }}</span>
                                    @if ($category->is_system)
                                        <span class="rounded-md px-2 py-0.5 text-[11px] font-semibold bg-neutral-100 text-neutral-700 border border-neutral-300 dark:bg-white/[0.06] dark:text-neutral-300 dark:border-white/15">
                                            Sistem
                                        </span>
                                    @endif
                                </div>
                                @if ($category->description)
                                    <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">{{ $category->description }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if ($category->type === 'income')
                                    <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-semibold bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-500/12 dark:text-emerald-300 dark:border-emerald-500/30">
                                        Pemasukan
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-semibold bg-rose-50 text-rose-800 border-rose-300 dark:bg-rose-500/12 dark:text-rose-300 dark:border-rose-500/30">
                                        Pengeluaran
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap font-semibold tabular-nums text-neutral-700 dark:text-neutral-300">
                                {{ number_format($category->entries_count, 0, ',', '.') }} entri
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-semibold {{ $category->is_active ? 'bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-500/12 dark:text-emerald-300 dark:border-emerald-500/30' : 'bg-neutral-100 text-neutral-700 border-neutral-300 dark:bg-white/[0.06] dark:text-neutral-300 dark:border-white/15' }}">
                                    {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            @if ($canManage)
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-2">
                                        <button type="button"
                                                @click="openEdit({
                                                    url: @js(route('finance.categories.update', $category)),
                                                    name: @js($category->name),
                                                    code: @js($category->code),
                                                    slug: @js($category->slug),
                                                    type: @js($category->type),
                                                    description: @js($category->description),
                                                    is_system: @js($category->is_system),
                                                    entries_count: @js($category->entries_count)
                                                })"
                                                class="fpk-btn-secondary !px-3 !py-2 !text-xs">
                                            Ubah
                                        </button>

                                        @if (! $category->is_system)
                                            <form method="POST" action="{{ route('finance.categories.toggle', $category) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="fpk-btn-secondary !px-3 !py-2 !text-xs">
                                                    {{ $category->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>

                                            @if ($category->entries_count === 0)
                                                <button type="button"
                                                        @click="openDelete({
                                                            url: @js(route('finance.categories.destroy', $category)),
                                                            name: @js($category->name)
                                                        })"
                                                        class="fpk-btn-danger !px-3 !py-2 !text-xs">
                                                    Hapus
                                                </button>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canManage ? 6 : 5 }}" class="px-5 py-10 text-left">
                                <p class="text-sm font-semibold text-[#0a0a0a] dark:text-[#fafafa]">Tidak ada kategori keuangan ditemukan.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if ($canManage)
        <dialog x-ref="editDialog"
                id="edit-category-dialog"
                closedby="any"
                aria-labelledby="edit-category-title"
                class="fpk-dialog fpk-glass-surface m-auto w-[min(94vw,32rem)] rounded-2xl p-0 text-[#0a0a0a] dark:text-[#fafafa]">
            <div class="px-5 py-4 border-b border-[#e5e5e5] dark:border-white/10 text-left">
                <h2 id="edit-category-title" class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">Ubah Kategori Keuangan</h2>
            </div>

            <form method="POST" :action="editUrl" class="p-5 space-y-4 text-left">
                @csrf
                @method('PUT')
                <input type="hidden" name="slug" :value="editSlug">

                <div>
                    <label for="edit-cat-name" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Nama Kategori *</label>
                    <input id="edit-cat-name" type="text" name="name" x-model="editName" required minlength="2" maxlength="100"
                           class="fpk-input w-full">
                </div>

                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label for="edit-cat-code" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Kode</label>
                        <input id="edit-cat-code" type="text" name="code" x-model="editCode" :readonly="editIsSystem" required maxlength="40"
                               class="fpk-input w-full font-mono read-only:opacity-65">
                    </div>
                    <div>
                        <label for="edit-cat-type" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Tipe</label>
                        <select id="edit-cat-type" name="type" x-model="editType" :disabled="editIsSystem || editHasEntries"
                                class="fpk-input w-full disabled:opacity-65">
                            <option value="income">Pemasukan</option>
                            <option value="expense">Pengeluaran</option>
                        </select>
                        <template x-if="editIsSystem || editHasEntries">
                            <input type="hidden" name="type" :value="editType">
                        </template>
                    </div>
                </div>

                <div>
                    <label for="edit-cat-desc" class="block text-xs font-semibold mb-1.5 text-neutral-700 dark:text-neutral-300">Keterangan</label>
                    <textarea id="edit-cat-desc" name="description" x-model="editDescription" rows="2" maxlength="255"
                              class="fpk-input w-full py-2.5"></textarea>
                </div>

                <div class="flex justify-end gap-2.5 pt-2">
                    <button type="button" @click="closeEdit()" class="fpk-btn-secondary">
                        Batal
                    </button>
                    <button type="submit" class="fpk-btn-primary">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </dialog>

        <dialog x-ref="deleteDialog"
                id="delete-category-dialog"
                closedby="closerequest"
                aria-labelledby="delete-category-title"
                class="fpk-dialog fpk-glass-surface m-auto w-[min(94vw,28rem)] rounded-2xl p-0 text-[#0a0a0a] dark:text-[#fafafa]">
            <div class="px-5 py-4 border-b border-[#e5e5e5] dark:border-white/10 text-left">
                <h2 id="delete-category-title" class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">Hapus Kategori</h2>
                <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-1">
                    Kategori <span class="font-semibold text-[#0a0a0a] dark:text-[#fafafa]" x-text="deleteName"></span> akan dihapus permanen.
                </p>
            </div>
            <form method="POST" :action="deleteUrl" class="p-5 flex justify-end gap-2.5">
                @csrf
                @method('DELETE')
                <button type="button" autofocus @click="closeDelete()" class="fpk-btn-secondary">
                    Batal
                </button>
                <button type="submit"
                        class="min-h-11 px-4 py-2 rounded-xl text-sm font-semibold text-white bg-rose-700 hover:bg-rose-800 transition-colors">
                    Hapus Kategori
                </button>
            </form>
        </dialog>
    @endif
</div>
@endsection
