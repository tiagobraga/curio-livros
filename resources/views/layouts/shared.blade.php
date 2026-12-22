@php
    $sharedLibrary = isset($targetLibrary) && $targetLibrary ? $targetLibrary : null;
    $sharedTheme = $sharedLibrary ? $sharedLibrary->getColorTheme() : null;
    $sharedLogo = $sharedLibrary && $sharedLibrary->custom_logo_url ? $sharedLibrary->custom_logo_url : '/images/curiologo.png';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', App::getLocale()) }}" class="h-full bg-brand-creme text-brand-text">
<head>
    <meta charset="UTF-8">
    <x-ui.pwa-head :theme-color="$sharedTheme['primary'] ?? '#1E4D2B'" />
    <title>@yield('title', 'Biblió')</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Tailwind and Vite Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body {
            font-family: 'Outfit', sans-serif;
        }
        @if($sharedTheme)
        :root {
            --color-primary: {{ $sharedTheme['primary'] }};
            --color-primary-hover: {{ $sharedTheme['primary_hover'] }};
        }
        .bg-primary { background-color: {{ $sharedTheme['primary'] }} !important; }
        .hover\:bg-primary-hover:hover { background-color: {{ $sharedTheme['primary_hover'] }} !important; }
        .text-primary { color: {{ $sharedTheme['primary'] }} !important; }
        .border-primary { border-color: {{ $sharedTheme['primary'] }} !important; }
        @endif
    </style>
    @yield('head')
</head>
<body class="min-h-full flex flex-col bg-brand-creme text-brand-text relative overflow-x-hidden">
    <!-- Top Bar -->
    <header class="bg-primary text-emerald-50 py-3.5 shadow-md z-20">
        <div class="max-w-4xl w-full mx-auto px-6 md:px-8 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                @if($sharedLibrary && $sharedLibrary->is_public_page)
                    <a href="{{ route('catalog.shared', $sharedLibrary->share_code) }}" class="flex items-center gap-3 min-w-0 hover:opacity-90 transition">
                        <div class="w-10 h-8 rounded-md overflow-hidden border border-white/20 bg-white flex-shrink-0 p-1 flex items-center justify-center">
                            <img src="{{ $sharedLogo }}" alt="Logo {{ $sharedLibrary->name }}" class="h-full object-contain">
                        </div>
                        <div class="min-w-0">
                            <span class="font-bold text-sm tracking-wide text-white truncate block">{{ $sharedLibrary->name }}</span>
                            <span class="text-[10px] text-white/80 block leading-tight">&larr; {{ __('Voltar ao catálogo público') }}</span>
                        </div>
                    </a>
                @else
                    <div class="w-16 h-8 rounded-md overflow-hidden border border-emerald-700 bg-white flex-shrink-0 p-1 flex items-center justify-center">
                        <img src="/images/curiologo.png" alt="Logo Curió" class="h-full object-contain">
                    </div>
                    <span class="font-bold text-sm tracking-wide text-white">Biblió</span>
                @endif
            </div>
            <div class="flex-shrink-0">
                <a href="{{ route('home') }}" class="text-xs font-semibold text-white/90 hover:text-white transition duration-150">
                    Entre na comunidade Biblió!
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content Container -->
    <main class="flex-1 max-w-4xl w-full mx-auto p-6 md:p-8">
        @yield('content')
    </main>

    @yield('scripts')
</body>
</html>
