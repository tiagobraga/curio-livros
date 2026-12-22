@php
    $user = Auth::user();
    $primaryLibrary = $user ? $user->primaryLibrary() : null;
    $activeLibrary = $primaryLibrary ?: (isset($library) && $library instanceof \App\Models\Library ? $library : null);
    $isPersonalMode = $user ? $user->isPersonalLibraryMode() : false;
    $colorTheme = $activeLibrary ? $activeLibrary->getColorTheme() : \App\Models\Library::getColorSchemes()['emerald'];
    $customLogo = ($activeLibrary && $activeLibrary->custom_logo_url) ? $activeLibrary->custom_logo_url : '/images/bibliologo.jpg';
    $customSubtitle = ($activeLibrary && $activeLibrary->subtitle) ? $activeLibrary->subtitle : ($isPersonalMode ? __('Minha Estante') : __('Biblioteca Inteligente'));
    $currentLocale = App::getLocale();
    $currentRoute = Route::currentRouteName() ?? '';
    $canStaff = $user && ($user->isAttendant() || $user->isCurator());
    $quickAddUrl = $canStaff ? route('catalog.create') : route('readings.create');
    $quickAddLabel = $canStaff ? __('+ Novo livro') : __('+ Registrar leitura');
    $shelfLabel = $isPersonalMode ? __('Minha Estante') : __('Catálogo');
    $shelfShortLabel = $isPersonalMode ? __('Estante') : __('Catálogo');
    $usersLabel = $isPersonalMode ? __('Amigos e Leitores') : __('Usuários');
    $userInitials = $user ? strtoupper(mb_substr(trim($user->name), 0, 1)) : 'B';
    $unreadNotificationsCount = $user ? $user->unreadNotificationsCount() : 0;
    $pendingBorrowRequestsNavCount = $canStaff
        ? \App\Models\BorrowRequest::whereIn('library_id', $user->getStaffLibraryIds())->where('status', 'pending')->count()
        : 0;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $currentLocale) }}" class="h-full bg-surface-subtle text-ink">
<head>
    <meta charset="UTF-8">
    <x-ui.pwa-head :theme-color="$colorTheme['primary']" />
    <title>@yield('title', __('Início')) — Biblió: {{ $customSubtitle }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Outfit', sans-serif; }
        :root {
            --color-primary: {{ $colorTheme['primary'] }};
            --color-primary-hover: {{ $colorTheme['primary_hover'] }};
        }
        .bg-primary { background-color: {{ $colorTheme['primary'] }} !important; }
        .hover\:bg-primary-hover:hover { background-color: {{ $colorTheme['primary_hover'] }} !important; }
        .text-primary { color: {{ $colorTheme['primary'] }} !important; }
        .border-primary { border-color: {{ $colorTheme['primary'] }} !important; }
        .border-primary-hover { border-color: {{ $colorTheme['border'] }} !important; }
        .text-emerald-200 { color: {{ $colorTheme['light_text'] }} !important; }
    </style>
    @yield('head')
</head>
<body class="h-full flex flex-col md:flex-row bg-surface-subtle text-ink relative overflow-x-hidden">

    <!-- DESKTOP SIDEBAR -->
    <aside class="hidden md:flex md:flex-col md:w-64 bg-primary text-emerald-50 border-r border-primary-hover z-20 flex-shrink-0 shadow-xl">
        <!-- Brand / Header -->
        <div class="flex flex-col items-center justify-center px-4 py-5 border-b border-primary-hover text-center">
            <img src="{{ $customLogo }}" alt="Logo {{ $activeLibrary->name ?? 'Biblió' }}" class="w-32 max-w-full h-auto max-h-20 object-contain rounded-xl bg-white p-1.5 shadow-sm mb-2.5">
            <span class="font-bold text-sm tracking-wide text-white block leading-tight">{{ $customSubtitle }}</span>
        </div>

        <!-- Quick Action Button -->
        <div class="px-4 pt-4">
            <a href="{{ $quickAddUrl }}"
               class="flex items-center justify-center gap-2 w-full bg-white text-primary hover:bg-surface-subtle font-bold text-xs py-2.5 px-3 rounded-xl shadow-sm transition">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" class="w-4 h-4">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.75-7.75h-15" />
                </svg>
                {{ $quickAddLabel }}
            </a>
        </div>

        <!-- Library Context -->
        @if($user->libraries->count() > 0)
            <div class="px-5 py-3 mt-3 bg-black/15 border-y border-primary-hover">
                <span class="block text-[10px] uppercase tracking-wider text-emerald-200 font-bold mb-1">
                    {{ $user->libraries->count() > 1 ? __('Suas Estantes') : ($isPersonalMode ? __('Sua Estante') : __('Sua Biblioteca')) }}
                </span>
                <div class="space-y-1">
                    @foreach($user->libraries as $lib)
                        <div class="flex items-center justify-between gap-2 text-xs text-white font-medium truncate">
                            <div class="flex items-center gap-2 truncate min-w-0">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-200 flex-shrink-0"></span>
                                <span class="truncate">{{ $lib->name }}</span>
                            </div>
                            @if($user->isCurator() || $user->isManagerOf($lib->id))
                                <a href="{{ route('libraries.edit', $lib->id) }}" class="text-[10px] text-emerald-200/90 hover:text-white hover:underline flex-shrink-0">{{ __('editar') }}</a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @else
            <div class="px-5 py-3 mt-3 bg-black/15 border-y border-primary-hover">
                <span class="block text-[10px] uppercase tracking-wider text-emerald-200 font-bold mb-0.5">{{ __('Acesso Global') }}</span>
                <span class="text-xs text-amber-300 font-semibold truncate block">{{ __('Curadoria Central') }}</span>
            </div>
        @endif

        <!-- Menu Navigation -->
        <nav class="flex-1 px-3 py-3 space-y-1 overflow-y-auto">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ $currentRoute === 'dashboard' ? 'bg-primary-hover text-white font-semibold shadow-inner border-l-4 border-emerald-200' : 'text-emerald-100/90 hover:bg-primary-hover/60 hover:text-white' }}">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="w-5 h-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                </svg>
                {{ __('Início') }}
            </a>

            <a href="{{ route('catalog.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ str_starts_with($currentRoute, 'catalog') && $currentRoute !== 'catalog.suggested_edits' ? 'bg-primary-hover text-white font-semibold shadow-inner border-l-4 border-emerald-200' : 'text-emerald-100/90 hover:bg-primary-hover/60 hover:text-white' }}">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="w-5 h-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                </svg>
                {{ $shelfLabel }}
            </a>

            <a href="{{ route('readings.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ str_starts_with($currentRoute, 'readings') ? 'bg-primary-hover text-white font-semibold shadow-inner border-l-4 border-emerald-200' : 'text-emerald-100/90 hover:bg-primary-hover/60 hover:text-white' }}">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="w-5 h-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.593 3.322c1.1.128 1.907 1.077 1.907 2.185V21L12 17.25 4.5 21V5.507c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0 1 11.186 0Z" />
                </svg>
                {{ __('Minhas Leituras') }}
            </a>

            <a href="{{ route('loans.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ str_starts_with($currentRoute, 'loans') ? 'bg-primary-hover text-white font-semibold shadow-inner border-l-4 border-emerald-200' : 'text-emerald-100/90 hover:bg-primary-hover/60 hover:text-white' }}">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="w-5 h-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0-4.5 4.5M21 7.5H7.5" />
                </svg>
                {{ $canStaff ? __('Empréstimos') : __('Meus Empréstimos') }}
            </a>

            <!-- Social Network Links -->
            <div class="pt-2 mt-2 border-t border-white/10 space-y-1">
                <span class="block px-3.5 pb-1 text-[10px] uppercase tracking-wider text-emerald-200/80 font-bold">{{ __('Comunidade') }}</span>

                <a href="{{ route('feed.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ str_starts_with($currentRoute, 'feed.') ? 'bg-primary-hover text-white font-semibold shadow-inner border-l-4 border-emerald-200' : 'text-emerald-100/90 hover:bg-primary-hover/60 hover:text-white' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="w-5 h-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5h1.5m-1.5 3h1.5m-7.5 3h7.5m-7.5 3h7.5m3-9h3.375c.621 0 1.125.504 1.125 1.125V18a2.25 2.25 0 0 1-2.25 2.25M16.5 7.5V18a2.25 2.25 0 0 0 2.25 2.25M16.5 7.5V4.875c0-.621-.504-1.125-1.125-1.125H4.125C3.504 3.75 3 4.254 3 4.875V18a2.25 2.25 0 0 0 2.25 2.25h13.5M6 7.5h3v3H6v-3Z" />
                    </svg>
                    {{ __('Feed da Rede') }}
                </a>

                <a href="{{ route('explore.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ str_starts_with($currentRoute, 'explore.') ? 'bg-primary-hover text-white font-semibold shadow-inner border-l-4 border-emerald-200' : 'text-emerald-100/90 hover:bg-primary-hover/60 hover:text-white' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="w-5 h-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                    {{ __('Explorar') }}
                </a>

                <a href="{{ route('clubs.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ str_starts_with($currentRoute, 'clubs.') ? 'bg-primary-hover text-white font-semibold shadow-inner border-l-4 border-emerald-200' : 'text-emerald-100/90 hover:bg-primary-hover/60 hover:text-white' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="w-5 h-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 0 1-.825-.242m9.345-8.334a2.126 2.126 0 0 0-.476-.095 48.64 48.64 0 0 0-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0 0 11.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155" />
                    </svg>
                    {{ __('Clubes de Leitura') }}
                </a>

                <a href="{{ route('borrow_requests.index') }}" class="flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ str_starts_with($currentRoute, 'borrow_requests.') ? 'bg-primary-hover text-white font-semibold shadow-inner border-l-4 border-emerald-200' : 'text-emerald-100/90 hover:bg-primary-hover/60 hover:text-white' }}">
                    <span class="flex items-center gap-3 min-w-0">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="w-5 h-5 flex-shrink-0">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 13.5h3.86a2.25 2.25 0 0 1 2.012 1.244l.256.512a2.25 2.25 0 0 0 2.013 1.244h3.218a2.25 2.25 0 0 0 2.013-1.244l.256-.512a2.25 2.25 0 0 1 2.013-1.244h3.859m-19.5.338V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18v-4.162c0-.224-.034-.447-.1-.661L19.24 5.338a2.25 2.25 0 0 0-2.15-1.588H6.911a2.25 2.25 0 0 0-2.15 1.588L2.35 13.177a2.25 2.25 0 0 0-.1.661Z" />
                        </svg>
                        <span class="truncate">{{ __('Pedidos') }}</span>
                    </span>
                    @if($pendingBorrowRequestsNavCount > 0)
                        <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-amber-400 text-amber-950 flex-shrink-0">{{ $pendingBorrowRequestsNavCount }}</span>
                    @endif
                </a>

                <a href="{{ route('notifications.index') }}" class="flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ str_starts_with($currentRoute, 'notifications.') ? 'bg-primary-hover text-white font-semibold shadow-inner border-l-4 border-emerald-200' : 'text-emerald-100/90 hover:bg-primary-hover/60 hover:text-white' }}">
                    <span class="flex items-center gap-3 min-w-0">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="w-5 h-5 flex-shrink-0">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                        </svg>
                        <span class="truncate">{{ __('Notificações') }}</span>
                    </span>
                    @if($unreadNotificationsCount > 0)
                        <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-red-500 text-white flex-shrink-0">{{ $unreadNotificationsCount > 99 ? '99+' : $unreadNotificationsCount }}</span>
                    @endif
                </a>
            </div>

            @if($canStaff)
                <a href="{{ route('users.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ str_starts_with($currentRoute, 'users') ? 'bg-primary-hover text-white font-semibold shadow-inner border-l-4 border-emerald-200' : 'text-emerald-100/90 hover:bg-primary-hover/60 hover:text-white' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="w-5 h-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" />
                    </svg>
                    {{ $usersLabel }}
                </a>
            @endif

            @if($user->isCurator())
                <a href="{{ route('catalog.suggested_edits') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ $currentRoute === 'catalog.suggested_edits' ? 'bg-primary-hover text-white font-semibold shadow-inner border-l-4 border-emerald-200' : 'text-emerald-100/90 hover:bg-primary-hover/60 hover:text-white' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="w-5 h-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    {{ __('Moderação') }}
                </a>

                <a href="{{ route('libraries.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ str_starts_with($currentRoute, 'libraries') ? 'bg-primary-hover text-white font-semibold shadow-inner border-l-4 border-emerald-200' : 'text-emerald-100/90 hover:bg-primary-hover/60 hover:text-white' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="w-5 h-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.5M4.5 21V10.5" />
                    </svg>
                    {{ __('Bibliotecas') }}
                </a>
            @endif
        </nav>

        <!-- Language Selector -->
        <div class="px-4 py-3 border-t border-primary-hover bg-black/20">
            <div class="flex items-center justify-center gap-2 text-xs text-emerald-100/85">
                <label for="language-select-desktop" class="font-bold text-emerald-200 whitespace-nowrap">{{ __('Idioma') }}:</label>
                <select id="language-select-desktop" onchange="window.location.href='/language/' + this.value"
                    class="bg-black/40 text-white text-xs border border-white/20 rounded-lg px-2 py-1 focus:outline-none cursor-pointer">
                    <option value="pt_BR" class="text-black bg-white" {{ $currentLocale === 'pt_BR' ? 'selected' : '' }}>Português</option>
                    <option value="en_US" class="text-black bg-white" {{ $currentLocale === 'en_US' ? 'selected' : '' }}>English</option>
                    <option value="es" class="text-black bg-white" {{ $currentLocale === 'es' ? 'selected' : '' }}>Español</option>
                </select>
            </div>
        </div>

        <!-- Profile Footer -->
        <div class="p-3.5 border-t border-primary-hover flex items-center justify-between gap-2 bg-black/30">
            <a href="{{ $user->username ? route('profile.public', $user->username) : route('profile.edit') }}" class="flex items-center gap-2.5 min-w-0 hover:opacity-90 transition">
                @if($user->avatar_url)
                    <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-8 h-8 rounded-full object-cover border border-white/25 flex-shrink-0">
                @else
                    <span class="w-8 h-8 rounded-full bg-white/15 border border-white/25 text-white text-xs font-bold flex items-center justify-center flex-shrink-0">
                        {{ $userInitials }}
                    </span>
                @endif
                <div class="min-w-0">
                    <span class="block text-sm font-semibold text-white truncate">{{ $user->name }}</span>
                    <span class="block text-[11px] text-emerald-200/80">{{ $user->username ? ('@' . $user->username) : __('Meu perfil') }}</span>
                </div>
            </a>
            <form action="{{ route('logout') }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="p-2 text-emerald-200 hover:text-red-300 rounded-lg hover:bg-black/40 transition cursor-pointer" title="{{ __('Sair do Sistema') }}" aria-label="{{ __('Sair do Sistema') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="w-5 h-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15M19 12H9m10 0-4-4m4 4-4 4" />
                    </svg>
                </button>
            </form>
        </div>

        <div class="px-4 py-2 bg-black/50 border-t border-primary-hover text-center text-[10px] text-emerald-200/70 leading-tight">
            {{ __('Uma iniciativa open source do grupo de pesquisa') }}
            <a href="https://curio.ia.br" target="_blank" rel="noopener noreferrer" class="hover:text-white font-semibold underline underline-offset-2">Curió</a>
            · CC-BY
        </div>
    </aside>

    <!-- MOBILE TOP BAR -->
    <header class="flex md:hidden items-center justify-between px-3.5 h-14 bg-primary text-white border-b border-primary-hover z-30 flex-shrink-0 shadow-sm sticky top-0">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0">
            <img src="{{ $customLogo }}" alt="Logo {{ $activeLibrary->name ?? 'Biblió' }}" class="h-8 w-auto object-contain rounded-lg bg-white p-0.5 shadow-xs flex-shrink-0">
            <span class="font-bold text-sm tracking-wide text-white truncate">{{ $activeLibrary->name ?? 'Biblió' }}</span>
        </a>
        <div class="flex items-center gap-2 flex-shrink-0">
            <a href="{{ route('notifications.index') }}"
               aria-label="{{ __('Notificações') }}"
               class="relative p-2 rounded-full bg-white/15 hover:bg-white/25 border border-white/20 text-white transition">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-4 h-4">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                </svg>
                @if($unreadNotificationsCount > 0)
                    <span class="absolute -top-0.5 -right-0.5 min-w-[16px] h-4 px-1 rounded-full bg-red-500 text-white text-[9px] font-bold flex items-center justify-center border border-primary">
                        {{ $unreadNotificationsCount > 9 ? '9+' : $unreadNotificationsCount }}
                    </span>
                @endif
            </a>
            <button type="button"
                    onclick="window.__biblioToggleMobileMenu && window.__biblioToggleMobileMenu(true)"
                    aria-label="{{ __('Abrir menu e perfil') }}"
                    class="flex items-center gap-2 pl-1.5 pr-2 py-1 rounded-full bg-white/15 hover:bg-white/25 border border-white/20 text-white transition cursor-pointer flex-shrink-0">
                @if($user->avatar_url)
                    <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-7 h-7 rounded-full object-cover">
                @else
                    <span class="w-7 h-7 rounded-full bg-white text-primary text-xs font-bold flex items-center justify-center">
                        {{ $userInitials }}
                    </span>
                @endif
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                </svg>
            </button>
        </div>
    </header>

    <!-- MOBILE MENU & PROFILE DRAWER -->
    <div id="mobile-menu-drawer" class="fixed inset-0 z-50 hidden md:hidden" role="dialog" aria-modal="true" aria-label="{{ __('Menu e Perfil') }}">
        <div class="absolute inset-0 bg-black/50 backdrop-blur-xs" onclick="window.__biblioToggleMobileMenu && window.__biblioToggleMobileMenu(false)"></div>
        <div class="absolute inset-y-0 right-0 w-[82%] max-w-xs bg-surface border-l border-border-subtle shadow-2xl flex flex-col justify-between pb-safe">
            <div class="flex flex-col min-h-0 overflow-y-auto">
                <div class="p-4 border-b border-border-subtle flex items-center justify-between gap-2">
                    <div class="flex items-center gap-3 min-w-0">
                        @if($user->avatar_url)
                            <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-10 h-10 rounded-full object-cover border border-border-subtle flex-shrink-0">
                        @else
                            <span class="w-10 h-10 rounded-full bg-primary text-white font-bold flex items-center justify-center flex-shrink-0">{{ $userInitials }}</span>
                        @endif
                        <div class="min-w-0">
                            <span class="block text-sm font-bold text-ink truncate">{{ $user->name }}</span>
                            <span class="block text-xs text-ink-muted truncate">{{ $user->email }}</span>
                        </div>
                    </div>
                    <button type="button" onclick="window.__biblioToggleMobileMenu && window.__biblioToggleMobileMenu(false)" aria-label="{{ __('Fechar') }}" class="p-2 rounded-xl text-ink-muted hover:bg-surface-muted cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="p-3 space-y-1">
                    @if($user->username)
                        <a href="{{ route('profile.public', $user->username) }}" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-semibold text-ink hover:bg-surface-muted transition">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="w-5 h-5 text-primary">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                            </svg>
                            {{ __('Ver meu perfil') }}
                        </a>
                    @endif

                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-semibold text-ink hover:bg-surface-muted transition">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="w-5 h-5 text-primary">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0 0 12 15.75a7.488 7.488 0 0 0-5.982 2.975m11.963 0a9 9 0 1 0-11.963 0m11.963 0A8.966 8.966 0 0 1 12 21a8.966 8.966 0 0 1-5.982-2.275M15 9.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                        {{ __('Meu Perfil') }}
                    </a>

                    <a href="{{ route('loans.index') }}" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-semibold text-ink hover:bg-surface-muted transition">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="w-5 h-5 text-primary">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0-4.5 4.5M21 7.5H7.5" />
                        </svg>
                        {{ $canStaff ? __('Empréstimos') : __('Meus Empréstimos') }}
                    </a>

                    <a href="{{ route('explore.index') }}" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-semibold text-ink hover:bg-surface-muted transition">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="w-5 h-5 text-primary">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                        {{ __('Explorar') }}
                    </a>

                    <a href="{{ route('clubs.index') }}" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-semibold text-ink hover:bg-surface-muted transition">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="w-5 h-5 text-primary">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 0 1-.825-.242m9.345-8.334a2.126 2.126 0 0 0-.476-.095 48.64 48.64 0 0 0-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0 0 11.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155" />
                        </svg>
                        {{ __('Clubes de Leitura') }}
                    </a>

                    <a href="{{ route('borrow_requests.index') }}" class="flex items-center justify-between gap-2 px-3 py-3 rounded-xl text-sm font-semibold text-ink hover:bg-surface-muted transition">
                        <span class="flex items-center gap-3">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="w-5 h-5 text-primary">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 13.5h3.86a2.25 2.25 0 0 1 2.012 1.244l.256.512a2.25 2.25 0 0 0 2.013 1.244h3.218a2.25 2.25 0 0 0 2.013-1.244l.256-.512a2.25 2.25 0 0 1 2.013-1.244h3.859m-19.5.338V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18v-4.162c0-.224-.034-.447-.1-.661L19.24 5.338a2.25 2.25 0 0 0-2.15-1.588H6.911a2.25 2.25 0 0 0-2.15 1.588L2.35 13.177a2.25 2.25 0 0 0-.1.661Z" />
                            </svg>
                            {{ __('Pedidos') }}
                        </span>
                        @if($pendingBorrowRequestsNavCount > 0)
                            <x-ui.badge tone="warning" size="xs">{{ $pendingBorrowRequestsNavCount }}</x-ui.badge>
                        @endif
                    </a>

                    <a href="{{ route('notifications.index') }}" class="flex items-center justify-between gap-2 px-3 py-3 rounded-xl text-sm font-semibold text-ink hover:bg-surface-muted transition">
                        <span class="flex items-center gap-3">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="w-5 h-5 text-primary">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                            </svg>
                            {{ __('Notificações') }}
                        </span>
                        @if($unreadNotificationsCount > 0)
                            <x-ui.badge tone="danger" size="xs">{{ $unreadNotificationsCount }}</x-ui.badge>
                        @endif
                    </a>

                    @if($canStaff)
                        <a href="{{ route('users.index') }}" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-semibold text-ink hover:bg-surface-muted transition">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="w-5 h-5 text-primary">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" />
                            </svg>
                            {{ $usersLabel }}
                        </a>
                        <a href="{{ route('readings.create') }}" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-semibold text-ink hover:bg-surface-muted transition">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="w-5 h-5 text-primary">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.593 3.322c1.1.128 1.907 1.077 1.907 2.185V21L12 17.25 4.5 21V5.507c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0 1 11.186 0Z" />
                            </svg>
                            {{ __('Registrar leitura fora da estante') }}
                        </a>
                    @endif

                    @if($activeLibrary && ($user->isCurator() || $user->isManagerOf($activeLibrary->id)))
                        <a href="{{ route('libraries.edit', $activeLibrary->id) }}" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-semibold text-ink hover:bg-surface-muted transition">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="w-5 h-5 text-primary">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>
                            {{ __('Configurações da Estante') }}
                        </a>
                        @if($activeLibrary->is_public_page && $activeLibrary->share_code)
                            <a href="{{ route('catalog.shared', $activeLibrary->share_code) }}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-semibold text-ink hover:bg-surface-muted transition">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="w-5 h-5 text-primary">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                                </svg>
                                {{ __('Abrir página pública') }}
                            </a>
                        @endif
                    @endif

                    @if($user->isCurator())
                        <a href="{{ route('catalog.suggested_edits') }}" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-semibold text-ink hover:bg-surface-muted transition">
                            {{ __('Moderação') }}
                        </a>
                        <a href="{{ route('libraries.index') }}" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-semibold text-ink hover:bg-surface-muted transition">
                            {{ __('Bibliotecas') }}
                        </a>
                    @endif
                </div>

                <!-- Language Switcher inside drawer -->
                <div class="px-4 py-3 border-t border-border-subtle">
                    <label for="language-select-mobile" class="block text-[11px] uppercase font-bold text-ink-muted mb-1.5">{{ __('Idioma') }}</label>
                    <select id="language-select-mobile" onchange="window.location.href='/language/' + this.value"
                        class="w-full bg-surface-subtle border border-border-subtle rounded-xl px-3 py-2.5 text-sm text-ink cursor-pointer">
                        <option value="pt_BR" {{ $currentLocale === 'pt_BR' ? 'selected' : '' }}>Português (Brasil)</option>
                        <option value="en_US" {{ $currentLocale === 'en_US' ? 'selected' : '' }}>English (US)</option>
                        <option value="es" {{ $currentLocale === 'es' ? 'selected' : '' }}>Español</option>
                    </select>
                </div>
            </div>

            <div class="p-4 border-t border-border-subtle space-y-3">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <x-ui.button type="submit" variant="danger-outline" :full-width="true">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-4 h-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15M19 12H9m10 0-4-4m4 4-4 4" />
                        </svg>
                        {{ __('Sair do Sistema') }}
                    </x-ui.button>
                </form>
                <p class="text-center text-[10px] text-ink-muted">
                    {{ __('Uma iniciativa open source do grupo de pesquisa') }}
                    <a href="https://curio.ia.br" target="_blank" rel="noopener noreferrer" class="underline font-semibold text-primary">Curió</a> · CC-BY
                </p>
            </div>
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <main class="flex-1 flex flex-col min-h-0 overflow-y-auto z-10 pb-24 md:pb-0">
        <div class="flex-1 p-4 sm:p-6 md:p-8 max-w-6xl w-full mx-auto">
            @if(session('success'))
                <x-ui.alert type="success" class="mb-5">{{ session('success') }}</x-ui.alert>
            @endif

            @if(session('error'))
                <x-ui.alert type="error" class="mb-5">{{ session('error') }}</x-ui.alert>
            @endif

            @if(session('info'))
                <x-ui.alert type="info" class="mb-5">{{ session('info') }}</x-ui.alert>
            @endif

            @yield('content')
        </div>
    </main>

    <!-- MOBILE BOTTOM TAB BAR (5 balanced items + safe-area) -->
    <nav aria-label="{{ __('Navegação principal') }}" class="flex md:hidden fixed bottom-0 left-0 right-0 bg-surface/95 backdrop-blur-lg border-t border-border-subtle z-30 pb-safe shadow-lg">
        <div class="grid grid-cols-5 items-center w-full h-16 px-1">
            <a href="{{ route('dashboard') }}" class="flex flex-col items-center justify-center py-1 text-[10px] font-semibold transition {{ $currentRoute === 'dashboard' ? 'text-primary' : 'text-ink-muted' }}">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="{{ $currentRoute === 'dashboard' ? '2.2' : '1.6' }}" stroke="currentColor" class="w-5 h-5 mb-0.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                </svg>
                <span class="truncate">{{ __('Início') }}</span>
            </a>

            <a href="{{ route('feed.index') }}" class="flex flex-col items-center justify-center py-1 text-[10px] font-semibold transition {{ in_array(explode('.', $currentRoute)[0], ['feed', 'explore', 'clubs', 'borrow_requests'], true) ? 'text-primary' : 'text-ink-muted' }}">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="{{ str_starts_with($currentRoute, 'feed.') ? '2.2' : '1.6' }}" stroke="currentColor" class="w-5 h-5 mb-0.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5h1.5m-1.5 3h1.5m-7.5 3h7.5m-7.5 3h7.5m3-9h3.375c.621 0 1.125.504 1.125 1.125V18a2.25 2.25 0 0 1-2.25 2.25M16.5 7.5V18a2.25 2.25 0 0 0 2.25 2.25M16.5 7.5V4.875c0-.621-.504-1.125-1.125-1.125H4.125C3.504 3.75 3 4.254 3 4.875V18a2.25 2.25 0 0 0 2.25 2.25h13.5M6 7.5h3v3H6v-3Z" />
                </svg>
                <span class="truncate">{{ __('Rede') }}</span>
            </a>

            <!-- Elevated Center Action Button -->
            <div class="flex items-center justify-center">
                <a href="{{ $quickAddUrl }}"
                   aria-label="{{ $canStaff ? __('Adicionar livro ou leitura') : __('Registrar leitura') }}"
                   class="flex items-center justify-center w-12 h-12 -mt-4 rounded-2xl bg-primary hover:bg-primary-hover text-white shadow-lg shadow-primary/30 border-4 border-surface transition active:scale-95">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-6 h-6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.75-7.75h-15" />
                    </svg>
                </a>
            </div>

            <a href="{{ route('catalog.index') }}" class="flex flex-col items-center justify-center py-1 text-[10px] font-semibold transition {{ str_starts_with($currentRoute, 'catalog') && $currentRoute !== 'catalog.suggested_edits' && $currentRoute !== 'catalog.create' ? 'text-primary' : 'text-ink-muted' }}">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="{{ str_starts_with($currentRoute, 'catalog') && $currentRoute !== 'catalog.create' ? '2.2' : '1.6' }}" stroke="currentColor" class="w-5 h-5 mb-0.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                </svg>
                <span class="truncate">{{ $shelfShortLabel }}</span>
            </a>

            <a href="{{ route('readings.index') }}" class="flex flex-col items-center justify-center py-1 text-[10px] font-semibold transition {{ str_starts_with($currentRoute, 'readings') ? 'text-primary' : 'text-ink-muted' }}">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="{{ str_starts_with($currentRoute, 'readings') ? '2.2' : '1.6' }}" stroke="currentColor" class="w-5 h-5 mb-0.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.593 3.322c1.1.128 1.907 1.077 1.907 2.185V21L12 17.25 4.5 21V5.507c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0 1 11.186 0Z" />
                </svg>
                <span class="truncate">{{ __('Leituras') }}</span>
            </a>
        </div>
    </nav>

    <script>
        window.__biblioToggleMobileMenu = function (open) {
            const drawer = document.getElementById('mobile-menu-drawer');
            if (!drawer) return;
            drawer.classList.toggle('hidden', !open);
            document.body.classList.toggle('overflow-hidden', Boolean(open));
        };
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                window.__biblioToggleMobileMenu && window.__biblioToggleMobileMenu(false);
            }
        });
    </script>

    @yield('scripts')
</body>
</html>
