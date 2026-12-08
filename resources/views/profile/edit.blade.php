@extends('layouts.app')

@section('title', 'Profil Saya')
@section('heading', 'Profil Saya')
@section('subheading', 'Kelola informasi akun, foto profil, dan password')

@section('content')
<form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data"
      class="max-w-3xl space-y-6 text-left" x-data="{ show: false, preview: null }">
    @csrf @method('PUT')

    <div class="fpk-liquid-glass rounded-3xl p-6 fpk-enter">
        <div class="flex flex-col sm:flex-row sm:items-center gap-5">
            <div class="relative shrink-0">
                <template x-if="preview">
                    <img :src="preview" alt="Pratinjau foto profil" width="80" height="80"
                         class="w-20 h-20 rounded-full object-cover bg-white ring-2 ring-[#e1a91f]">
                </template>
                <div x-show="!preview" class="w-20 h-20 rounded-full overflow-hidden bg-white border border-[#e5e5e5] dark:border-white/15">
                    <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" width="80" height="80" class="w-full h-full object-cover">
                </div>
            </div>

            <div class="flex-1 min-w-0">
                <p class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">{{ $user->name }}</p>
                <p class="text-xs text-neutral-600 dark:text-neutral-400 tabular-nums mb-3">{{ $user->roleLabel() }} &middot; {{ $user->npm }}</p>

                <div class="flex flex-wrap gap-2.5">
                    <label for="profile-photo-input" class="fpk-btn-secondary text-xs">
                        <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9V7a2 2 0 012-2h2l1-2h8l1 2h2a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V9zm9 7a4 4 0 100-8 4 4 0 000 8z"/>
                        </svg>
                        <span>{{ $user->photo ? 'Ganti Foto' : 'Pilih Foto' }}</span>
                        <input id="profile-photo-input" type="file" name="photo" accept="image/png,image/jpeg,image/jpg,image/svg+xml,image/webp" class="sr-only"
                               @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null">
                    </label>
                </div>
                <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-2">Format JPG, PNG, WEBP, atau SVG maksimal 2 MB.</p>
            </div>
        </div>
    </div>

    <div class="fpk-card p-6 space-y-4 fpk-enter" style="--enter-delay: 60ms">
        <h2 class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">Data Akun</h2>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label for="profile-name" class="block text-sm font-semibold mb-1.5 text-[#0a0a0a] dark:text-neutral-200">Nama Lengkap</label>
                <input id="profile-name" type="text" name="name" value="{{ old('name', $user->name) }}" required class="fpk-input w-full">
            </div>
            <div>
                <label for="profile-email" class="block text-sm font-semibold mb-1.5 text-[#0a0a0a] dark:text-neutral-200">Email / Username</label>
                <input id="profile-email" type="text" name="email" value="{{ old('email', $user->email) }}" required class="fpk-input w-full">
            </div>
            <div class="sm:col-span-2">
                <label for="profile-phone" class="block text-sm font-semibold mb-1.5 text-[#0a0a0a] dark:text-neutral-200">No. WhatsApp</label>
                <input id="profile-phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="fpk-input w-full tabular-nums">
            </div>
        </div>
    </div>

    <div class="fpk-card p-6 space-y-4 fpk-enter" style="--enter-delay: 110ms">
        <div>
            <h2 class="text-base font-bold text-[#0a0a0a] dark:text-[#fafafa]">Ubah Password</h2>
            <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-0.5">Kosongkan seluruh kolom di bawah jika tidak ingin mengganti password.</p>
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
                <label for="profile-current-password" class="block text-sm font-semibold mb-1.5 text-[#0a0a0a] dark:text-neutral-200">Password Saat Ini</label>
                <input id="profile-current-password" :type="show ? 'text' : 'password'" name="current_password" autocomplete="current-password" class="fpk-input w-full">
            </div>
            <div>
                <label for="profile-new-password" class="block text-sm font-semibold mb-1.5 text-[#0a0a0a] dark:text-neutral-200">Password Baru</label>
                <input id="profile-new-password" :type="show ? 'text' : 'password'" name="password" autocomplete="new-password" placeholder="Minimal 6 karakter" class="fpk-input w-full">
            </div>
            <div>
                <label for="profile-confirm-password" class="block text-sm font-semibold mb-1.5 text-[#0a0a0a] dark:text-neutral-200">Konfirmasi Password Baru</label>
                <input id="profile-confirm-password" :type="show ? 'text' : 'password'" name="password_confirmation" autocomplete="new-password" class="fpk-input w-full">
            </div>
        </div>

        <label for="profile-show-pass" class="min-h-11 inline-flex items-center gap-2.5 text-sm text-neutral-700 dark:text-neutral-300 select-none">
            <input id="profile-show-pass" type="checkbox" @change="show = !show" class="w-4 h-4 rounded">
            <span>Tampilkan password</span>
        </label>
    </div>

    <div class="flex flex-col sm:flex-row gap-3">
        <button type="submit" class="fpk-btn-primary flex-1">
            Simpan Perubahan
        </button>
        @if ($user->photo)
            <button type="button" onclick="document.getElementById('del-photo').submit()" class="fpk-btn-danger">
                Hapus Foto
            </button>
        @endif
    </div>
</form>

@if ($user->photo)
    <form id="del-photo" method="POST" action="{{ route('profile.photo.remove') }}" class="hidden">
        @csrf @method('DELETE')
    </form>
@endif
@endsection
