<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - Forum Programmer Kaputama</title>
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
    @stack('head')
</head>
<body class="font-sans text-[#0a0a0a] dark:text-[#fafafa] min-h-dvh antialiased">
<div class="fpk-ambient-canvas" aria-hidden="true"></div>

<div x-data="{
        openMobileNav() {
            const dlg = document.getElementById('mobile-nav-dialog');
            if (dlg && !dlg.open) dlg.showModal();
        },
        closeMobileNav() {
            const dlg = document.getElementById('mobile-nav-dialog');
            if (dlg && dlg.open) dlg.close();
        }
     }"
     class="flex min-h-dvh">
    @include('layouts.partials.sidebar')

    <div class="flex-1 flex flex-col min-w-0">
        @include('layouts.partials.navbar')

        <main class="flex-1 px-4 pt-5 pb-36 sm:px-6 sm:pt-6 lg:px-8 lg:pt-6 lg:pb-10 space-y-6 lg:space-y-7 max-w-7xl w-full mx-auto">
            @include('layouts.partials.flash')
            @include('layouts.partials.personal-dues-arrears')
            @yield('content')
        </main>

        <footer class="hidden lg:block px-8 py-4 text-xs text-neutral-600 dark:text-neutral-400 border-t border-black/[0.08] dark:border-white/10">
            <div class="max-w-7xl mx-auto flex items-center gap-2.5">
                <span class="fpk-brand-frame w-6 h-6 !p-[1.5px] !rounded-md shrink-0">
                    <span class="fpk-brand-plate !rounded-[4px]">
                        <img src="{{ asset('images/logofpk.jpg') }}" alt="Logo FPK" width="20" height="20">
                    </span>
                </span>
                <span>UKM Forum Programmer Kaputama, STMIK Kaputama (#fromzerotohero)</span>
            </div>
        </footer>
    </div>
</div>

@stack('scripts')
</body>
</html>
