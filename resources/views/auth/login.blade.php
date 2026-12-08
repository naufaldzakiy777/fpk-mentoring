<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <title>Login - Forum Programmer Kaputama</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        (function () {
            let saved = null;
            try { saved = localStorage.getItem('fpk-theme'); } catch (_) {}
            const dark = saved ? saved === 'dark' : true;
            document.documentElement.classList.toggle('dark', dark);
            const meta = document.querySelector('meta[name="color-scheme"]');
            if (meta) meta.setAttribute('content', dark ? 'dark' : 'light');
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans min-h-dvh relative text-[#0a0a0a] dark:text-[#fafafa] antialiased">
<div class="fpk-ambient-canvas" aria-hidden="true"></div>

{{-- Subtle translucent FPK ring silhouettes along viewport edges --}}
<div class="pointer-events-none fixed inset-0 overflow-hidden select-none" aria-hidden="true">
    <div class="absolute -top-28 -left-24 w-72 h-72 sm:w-96 sm:h-96 rounded-full border border-[#e1a91f]/20 dark:border-[#e1a91f]/15"></div>
    <div class="absolute -top-16 -left-12 w-48 h-48 sm:w-64 sm:h-64 rounded-full border border-neutral-400/20 dark:border-white/[0.06]"></div>
    <div class="absolute -bottom-32 -right-24 w-80 h-80 sm:w-[26rem] sm:h-[26rem] rounded-full border border-[#e1a91f]/18 dark:border-[#e1a91f]/14"></div>
    <div class="absolute -bottom-16 -right-10 w-52 h-52 sm:w-64 sm:h-64 rounded-full border border-neutral-400/18 dark:border-white/[0.05]"></div>
</div>

{{-- Top-right theme toggle --}}
<div class="fixed top-4 right-4 sm:top-6 sm:right-6 z-30">
    <button type="button"
            onclick="toggleTheme()"
            aria-label="Ganti tema gelap atau terang"
            title="Ganti tema"
            class="min-h-11 min-w-11 grid place-items-center rounded-full fpk-glass-surface text-neutral-800 dark:text-neutral-200 hover:border-[#e1a91f]/50 fpk-tactile">
        <svg class="w-5 h-5 dark:hidden" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>
        </svg>
        <svg class="w-5 h-5 hidden dark:block" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2m0 14v2m9-9h-2M5 12H3m15.36 6.36l-1.42-1.42M7.05 7.05L5.64 5.64m12.72 0l-1.42 1.42M7.05 16.95l-1.42 1.42M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
        </svg>
    </button>
</div>

<main class="relative z-10 min-h-dvh grid lg:grid-cols-2">
    {{-- Desktop left column: 3D-lit FPK Brand Stage --}}
    <section aria-label="Identitas Forum Programmer Kaputama"
             class="hidden lg:flex flex-col justify-between p-12 xl:p-16 bg-white/55 dark:bg-[#0b0c10]/65 backdrop-blur-xl border-r border-black/[0.08] dark:border-white/10 relative overflow-hidden">
        <div class="pointer-events-none absolute -top-24 -right-24 w-80 h-80 rounded-full border border-[#e1a91f]/20 dark:border-[#e1a91f]/15" aria-hidden="true"></div>
        <div class="pointer-events-none absolute bottom-10 left-10 w-64 h-64 rounded-full bg-[#e1a91f]/[0.09] dark:bg-[#e1a91f]/[0.08] blur-3xl" aria-hidden="true"></div>

        <div class="relative z-10 flex items-center gap-3">
            <div class="fpk-brand-frame w-10 h-10 shrink-0">
                <div class="fpk-brand-plate">
                    <img src="{{ asset('images/logofpk.jpg') }}"
                         alt="Logo resmi FPK"
                         width="40"
                         height="40">
                </div>
            </div>
            <div class="text-left">
                <p class="text-sm font-bold tracking-tight text-[#0a0a0a] dark:text-[#fafafa]">UKM Forum Programmer Kaputama</p>
                <p class="text-xs text-neutral-600 dark:text-neutral-400">STMIK Kaputama</p>
            </div>
        </div>

        <div class="relative z-10 my-auto py-10 max-w-md space-y-8 text-left">
            <div class="relative inline-block">
                <div class="pointer-events-none absolute -inset-4 rounded-[34px] bg-gradient-to-br from-[#e1a91f]/24 via-transparent to-[#c89c00]/12 blur-xl" aria-hidden="true"></div>
                <div class="fpk-logo-squircle w-32 h-32 xl:w-36 xl:h-36 relative">
                    <div class="fpk-logo-squircle-plate">
                        <img src="{{ asset('images/logofpk.jpg') }}"
                             alt="Logo UKM Forum Programmer Kaputama"
                             width="144"
                             height="144"
                             fetchpriority="high">
                    </div>
                </div>
            </div>

            <div class="space-y-3">
                <p class="text-xs font-semibold tracking-wide text-[#854d0e] dark:text-[#e1a91f]">#fromzerotohero</p>
                <h2 class="text-3xl xl:text-4xl font-extrabold tracking-tight leading-tight text-[#0a0a0a] dark:text-[#fafafa]">
                    Portal Operasional Absensi dan Kas FPK
                </h2>
                <p class="text-sm leading-relaxed text-neutral-600 dark:text-neutral-400">
                    Satu ruang kerja internal pengurus untuk absensi QR dinamis, rekap kehadiran kegiatan, dan pencatatan buku besar kas yang transparan.
                </p>
            </div>

            <dl class="grid grid-cols-3 gap-4 pt-4 border-t border-[#e5e5e5] dark:border-white/10">
                <div>
                    <dt class="text-xs text-neutral-600 dark:text-neutral-400">Absensi</dt>
                    <dd class="mt-1 text-sm font-bold text-[#0a0a0a] dark:text-[#fafafa]">QR &amp; PIN</dd>
                </div>
                <div>
                    <dt class="text-xs text-neutral-600 dark:text-neutral-400">Buku Besar</dt>
                    <dd class="mt-1 text-sm font-bold text-[#0a0a0a] dark:text-[#fafafa]">Immutable</dd>
                </div>
                <div>
                    <dt class="text-xs text-neutral-600 dark:text-neutral-400">Akses Peran</dt>
                    <dd class="mt-1 text-sm font-bold tabular-nums text-[#0a0a0a] dark:text-[#fafafa]">4 Role</dd>
                </div>
            </dl>
        </div>

        <p class="relative z-10 text-xs text-neutral-600 dark:text-neutral-400 text-left">
            Sistem internal pengurus UKM Forum Programmer Kaputama.
        </p>
    </section>

    {{-- Right column (and full cardless vertical flow on mobile) --}}
    <section class="flex flex-col justify-center px-6 py-16 sm:px-10 lg:px-14 xl:px-20">
        <div class="w-full max-w-sm mx-auto space-y-7 text-left">
            {{-- Mobile 3D-lit logo squircle above heading (and subtle brand badge on desktop) --}}
            <div class="space-y-5">
                <div class="lg:hidden">
                    <div class="relative inline-block">
                        <div class="pointer-events-none absolute -inset-3 rounded-[28px] bg-gradient-to-br from-[#e1a91f]/24 via-transparent to-[#c89c00]/12 blur-lg" aria-hidden="true"></div>
                        <div class="fpk-logo-squircle w-20 h-20 relative">
                            <div class="fpk-logo-squircle-plate">
                                <img src="{{ asset('images/logofpk.jpg') }}"
                                     alt="Logo UKM Forum Programmer Kaputama"
                                     width="80"
                                     height="80"
                                     fetchpriority="high">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <h1 class="text-3xl sm:text-[2rem] font-extrabold tracking-tight text-[#0a0a0a] dark:text-[#fafafa]">
                        Welcome Back
                    </h1>
                    <p class="text-sm text-neutral-600 dark:text-neutral-400">
                        Masuk dengan NPM atau email terdaftar untuk membuka portal FPK.
                    </p>
                </div>
            </div>

            @if (session('success'))
                <div role="status" class="rounded-xl px-4 py-3 text-sm bg-emerald-50 border border-emerald-300 text-emerald-900 dark:bg-emerald-500/12 dark:border-emerald-500/30 dark:text-emerald-300">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="rounded-xl px-4 py-3 text-sm bg-rose-50 border border-rose-300 text-rose-900 dark:bg-rose-500/12 dark:border-rose-500/30 dark:text-rose-300">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="space-y-5">
                @csrf

                <div class="space-y-1.5">
                    <label for="login-identity" class="block text-sm font-semibold text-[#0a0a0a] dark:text-neutral-200">
                        NPM atau Email
                    </label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-neutral-500 dark:text-neutral-400" aria-hidden="true">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                            </svg>
                        </span>
                        <input id="login-identity"
                               type="text"
                               name="identity"
                               value="{{ old('identity') }}"
                               required
                               autofocus
                               autocomplete="username"
                               placeholder="25440000 atau nama@fpk.id"
                               class="fpk-input w-full min-h-12 pl-11 pr-4 bg-white dark:bg-[#0e0e0e]">
                    </div>
                </div>

                <div x-data="{ show: false }" class="space-y-1.5">
                    <label for="login-password" class="block text-sm font-semibold text-[#0a0a0a] dark:text-neutral-200">
                        Password
                    </label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-neutral-500 dark:text-neutral-400" aria-hidden="true">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/>
                            </svg>
                        </span>
                        <input id="login-password"
                               :type="show ? 'text' : 'password'"
                               name="password"
                               required
                               autocomplete="current-password"
                               placeholder="Masukkan password akun"
                               class="fpk-input w-full min-h-12 pl-11 pr-12 bg-white dark:bg-[#0e0e0e]">
                        <button type="button"
                                @click="show = !show"
                                :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'"
                                :aria-pressed="show.toString()"
                                class="absolute right-0.5 top-1/2 -translate-y-1/2 min-h-11 min-w-11 grid place-items-center rounded-xl text-neutral-600 dark:text-neutral-400 hover:text-[#0a0a0a] dark:hover:text-[#fafafa] transition-colors">
                            <svg x-show="!show" class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            <svg x-show="show" x-cloak class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-3">
                    <label for="login-remember" class="min-h-11 inline-flex items-center gap-2.5 text-sm text-neutral-700 dark:text-neutral-300 select-none">
                        <input id="login-remember" type="checkbox" name="remember" class="w-4 h-4 rounded border-neutral-400 dark:border-white/25">
                        <span>Remember Me</span>
                    </label>

                    <button type="button"
                            onclick="document.getElementById('forgot-password-dialog').showModal()"
                            class="min-h-11 inline-flex items-center px-1 text-sm font-semibold text-[#854d0e] dark:text-[#e1a91f] hover:underline">
                        Lupa Password?
                    </button>
                </div>

                <button type="submit"
                        class="w-full min-h-12 inline-flex items-center justify-center gap-2.5 px-6 py-3 rounded-full text-sm font-bold bg-[#e1a91f] text-[#3f2009] hover:bg-[#d49b15] active:bg-[#c28d11] shadow-sm fpk-tactile">
                    <span>Login</span>
                    <svg class="w-4 h-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/>
                    </svg>
                </button>
            </form>

            <div class="pt-4 border-t border-[#e5e5e5] dark:border-white/10">
                <p class="text-xs text-neutral-600 dark:text-neutral-400">
                    Akun dikelola Superadmin FPK
                </p>
            </div>
        </div>
    </section>
</main>

{{-- Frosted glass dialog for password reset notice --}}
<dialog id="forgot-password-dialog"
        closedby="any"
        aria-labelledby="forgot-password-title"
        class="fpk-dialog fpk-liquid-glass m-auto w-[calc(100%-2rem)] max-w-sm rounded-2xl p-6 text-left text-[#0a0a0a] dark:text-[#fafafa]">
    <div class="space-y-4">
        <div class="flex items-start justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl grid place-items-center bg-[#e1a91f]/15 border border-[#e1a91f]/35 text-[#854d0e] dark:text-[#e1a91f] shrink-0">
                    <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z"/>
                    </svg>
                </div>
                <h2 id="forgot-password-title" class="text-base font-bold tracking-tight">
                    Reset Password
                </h2>
            </div>

            <button type="button"
                    onclick="document.getElementById('forgot-password-dialog').close()"
                    aria-label="Tutup dialog"
                    class="min-h-11 min-w-11 -mt-2 -mr-2 grid place-items-center rounded-xl text-neutral-600 dark:text-neutral-400 hover:bg-black/5 dark:hover:bg-white/[0.08] transition-colors">
                <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <p class="text-sm leading-relaxed text-neutral-700 dark:text-neutral-300">
            Hubungi Superadmin FPK untuk reset password.
        </p>

        <form method="dialog" class="pt-1">
            <button type="submit" class="fpk-btn-primary w-full rounded-full">
                Mengerti
            </button>
        </form>
    </div>
</dialog>

</body>
</html>
