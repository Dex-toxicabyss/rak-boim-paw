<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Rak Boim — SIM-Gudang Laundry')</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @fonts

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="titanium-backdrop text-[#1D1D1F] antialiased">
    {{-- High-Contrast Monochrome Light-Sculpture Backdrop --}}
    <div class="titanium-mesh fixed inset-0 -z-10 overflow-hidden pointer-events-none" aria-hidden="true">
        <div class="liquid-dot-grid"></div>
        <div class="liquid-ribbon liquid-ribbon-1"></div>
        <div class="liquid-ribbon liquid-ribbon-2"></div>
        <div class="liquid-ribbon liquid-ribbon-3"></div>
    </div>

    <div class="relative z-10 flex min-h-screen flex-col items-center justify-center px-4 py-8 sm:px-6">
        <main class="w-full @yield('container_width', 'max-w-md')">
            @yield('content')
            {{ $slot ?? '' }}
        </main>

        <footer class="mt-6 text-center text-xs font-medium text-[#52525B]">
            &copy; {{ date('Y') }} Rak Boim &middot; Sistem Manajemen Gudang Mr. Boim Laundry
        </footer>
    </div>
</body>
</html>
