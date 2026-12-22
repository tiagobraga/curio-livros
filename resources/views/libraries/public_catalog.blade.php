@php
    $colorTheme = $library->getColorTheme();
    $customLogo = $library->custom_logo_url ?: '/images/bibliologo.jpg';
    $customSubtitle = $library->subtitle ?: __('Biblioteca Inteligente');
    $currentLocale = App::getLocale();
    $shortUrl = $shortUrl ?? route('catalog.shared', $library->share_code);
    $ogImageMeta = $ogImageMeta ?? \App\Support\ShareHelper::resolveOgImage($library->custom_logo_url);
    $ogDescription = $ogDescription ?? \App\Support\ShareHelper::buildLibraryOgDescription($library, $copies->count());
    $shareText = $shareText ?? ($library->name . ' — ' . __('Catálogo Público') . ' (Biblió)');
    $shareLinks = $shareLinks ?? \App\Support\ShareHelper::buildShareUrls($shortUrl, $shareText, $library->name);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $currentLocale) }}" class="h-full bg-brand-creme text-brand-text">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Catálogo Público') }} — {{ $library->name }}</title>
    <meta name="description" content="{{ $ogDescription }}" />
    <link rel="canonical" href="{{ $shortUrl }}" />

    <!-- Open Graph (WhatsApp, Facebook, LinkedIn, Slack, etc.) -->
    <meta property="og:site_name" content="Biblió" />
    <meta property="og:locale" content="{{ str_replace('-', '_', $currentLocale) }}" />
    <meta property="og:title" content="{{ $library->name }} — {{ __('Catálogo Público') }}" />
    <meta property="og:description" content="{{ $ogDescription }}" />
    <meta property="og:type" content="website" />
    <meta property="og:url" content="{{ $shortUrl }}" />
    <meta property="og:image" content="{{ $ogImageMeta['url'] }}" />
    @if(!empty($ogImageMeta['secure_url']))
        <meta property="og:image:secure_url" content="{{ $ogImageMeta['secure_url'] }}" />
    @endif
    @if(!empty($ogImageMeta['type']))
        <meta property="og:image:type" content="{{ $ogImageMeta['type'] }}" />
    @endif
    @if(!empty($ogImageMeta['width']) && !empty($ogImageMeta['height']))
        <meta property="og:image:width" content="{{ $ogImageMeta['width'] }}" />
        <meta property="og:image:height" content="{{ $ogImageMeta['height'] }}" />
    @endif
    <meta property="og:image:alt" content="{{ $library->name }}" />

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" content="{{ $library->name }} — {{ __('Catálogo Público') }}" />
    <meta name="twitter:description" content="{{ $ogDescription }}" />
    <meta name="twitter:image" content="{{ $ogImageMeta['url'] }}" />
    <meta name="twitter:image:alt" content="{{ $library->name }}" />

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
        :root {
            --color-primary: {{ $colorTheme['primary'] }};
            --color-primary-hover: {{ $colorTheme['primary_hover'] }};
        }
        .bg-primary { background-color: {{ $colorTheme['primary'] }} !important; }
        .hover\:bg-primary-hover:hover { background-color: {{ $colorTheme['primary_hover'] }} !important; }
        .text-primary { color: {{ $colorTheme['primary'] }} !important; }
        .border-primary { border-color: {{ $colorTheme['primary'] }} !important; }
    </style>
</head>
<body class="min-h-full flex flex-col justify-between bg-brand-creme relative overflow-x-hidden pt-1.5 px-6 pb-6">

    <!-- Top Accent Line -->
    <div class="h-1.5 bg-primary w-full absolute top-0 left-0 z-50"></div>

    <!-- Main Container -->
    <div class="w-full max-w-5xl mx-auto flex-1 py-10 z-10 space-y-8">
        
        <!-- Header / Library Details Card -->
        <div class="bg-white border border-brand-border rounded-3xl p-6 md:p-8 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="flex flex-col sm:flex-row items-start sm:items-center gap-5 max-w-2xl">
                <img src="{{ $customLogo }}" alt="Logo {{ $library->name }}" class="w-24 h-auto max-h-24 object-contain rounded-2xl bg-white border border-brand-border p-1 shadow-sm flex-shrink-0">
                <div class="space-y-2">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-[10px] bg-primary/10 text-primary border border-primary/20 px-2.5 py-1 rounded-full font-bold uppercase tracking-wider">
                            {{ $library->library_type ?: 'Pública' }}
                        </span>
                        <span class="text-[10px] bg-emerald-500/10 text-emerald-700 border border-emerald-500/20 px-2.5 py-1 rounded-full font-bold uppercase tracking-wider">
                            {{ __('Catálogo Público') }}
                        </span>
                    </div>
                    <h1 class="text-2xl md:text-3xl font-bold tracking-tight text-slate-900">{{ $library->name }}</h1>
                    <p class="text-xs font-semibold text-primary/80">{{ $customSubtitle }}</p>
                    @if($library->description)
                        <p class="text-xs text-slate-500 leading-relaxed">{{ $library->description }}</p>
                    @endif
                    @if($library->address)
                        <div class="flex items-center gap-2 text-xs text-slate-400">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4 text-slate-400 flex-shrink-0">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25s-7.5-4.108-7.5-11.25a7.5 7.5 0 1 1 15 0Z" />
                            </svg>
                            <span>{{ $library->address }}</span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Share URL Clipboard & Social Widget -->
            <div class="bg-brand-creme/50 border border-brand-border/60 rounded-2xl p-4 flex flex-col justify-center gap-2.5 min-w-[260px]">
                <span class="text-[10px] uppercase font-bold text-slate-500 tracking-wider block">{{ __('Link de Compartilhamento') }}</span>
                <div class="flex gap-2">
                    <input type="text" id="catalog-public-link-input" readonly value="{{ $shortUrl }}"
                        class="bg-white border border-brand-border/80 rounded-xl px-3 py-1.5 text-xs text-slate-600 focus:outline-none flex-1 truncate font-mono">
                    <button type="button" onclick="copyPublicCatalogLink()" id="btn-copy"
                        class="bg-primary hover:bg-primary-hover text-white rounded-xl px-3.5 py-1.5 text-xs font-bold transition flex items-center gap-1 active:scale-95 shadow-sm cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5" id="copy-icon">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H5.25m11.9-3.664A2.251 2.251 0 0 0 15 2.25h-1.5a2.251 2.251 0 0 0-2.15 1.586m5.8 0c.065.21.1.433.1.664v.75h-6V4.5c0-.231.035-.454.1-.664M6.75 7.5h.008v.008H6.75V7.5Zm0 3h.008v.008H6.75v-.008Zm0 3h.008v.008H6.75v-.008Z" />
                        </svg>
                        <span id="copy-text">{{ __('Copiar Link') }}</span>
                    </button>
                </div>
                <div class="flex gap-2">
                    <a href="{{ $shareLinks['whatsapp'] }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="flex-1 text-white rounded-xl px-3 py-1.5 text-xs font-bold transition flex items-center justify-center gap-1.5 hover:opacity-95 active:scale-95 shadow-sm"
                       style="background-color: #25D366;">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24">
                            <path fill="currentColor" d="M12.031 2a9.978 9.978 0 0 0-9.969 9.97c0 1.96.562 3.79 1.53 5.34l-1.02 3.72 3.82-1.002a9.92 9.92 0 0 0 4.64 1.162h.004a9.977 9.977 0 0 0 9.969-9.97A9.977 9.977 0 0 0 12.03 2m0 1.5a8.478 8.478 0 0 1 8.469 8.47 8.478 8.478 0 0 1-8.469 8.47 8.43 8.43 0 0 1-4.09-1.05l-.29-.17-2.31.6.61-2.22-.19-.3A8.44 8.44 0 0 1 3.53 11.97 8.478 8.478 0 0 1 12.03 3.5m-3.4 3.71c-.13 0-.32.05-.49.24-.17.18-.67.66-.67 1.6s.69 1.86.79 2c.09.13 1.35 2.06 3.28 2.89.46.2 1.02.32 1.37.37.5.07.96.05 1.32-.01.4-.06 1.23-.5 1.4-1 .17-.49.17-.91.12-1-.05-.08-.18-.13-.38-.23s-1.2-.59-1.39-.65-.32-.1-.46.1c-.14.2-.55.7-.68.85-.12.14-.25.16-.45.06-.2-.1-1.07-.4-2.04-1.26-.75-.67-1.25-1.5-1.4-1.74-.15-.24-.02-.37.1-.5.11-.11.25-.29.38-.44.13-.15.17-.25.26-.41.09-.17.04-.32-.02-.45s-.62-1.5-.85-2.04c-.23-.55-.49-.47-.67-.48Z"/>
                        </svg>
                        <span>WhatsApp</span>
                    </a>
                    <button type="button"
                            onclick="openBiblioShareFromElement(this)"
                            data-share-heading="{{ __('Compartilhar Catálogo') }}"
                            data-share-title="{{ $library->name }}"
                            data-share-text="{{ $shareText }}"
                            data-share-url="{{ $shortUrl }}"
                            class="flex-1 bg-white hover:bg-slate-50 text-slate-700 border border-brand-border rounded-xl px-3 py-1.5 text-xs font-bold transition flex items-center justify-center gap-1.5 active:scale-95 shadow-sm cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7.217 10.907a2.25 2.25 0 1 0 0 2.186m0-2.186.003-.004c.007-.008.016-.017.027-.027m-.03.031a2.25 2.25 0 0 1 2.244-2.077H17.25a2.25 2.25 0 1 1-2.244 2.077H9.461m.827-1.977a2.25 2.25 0 1 0-2.243-2.077m0 2.077.001.002.002.003m-2.244-2.078c.07.03.14.062.21.095m0 0A2.25 2.25 0 1 1 5.922 14.1c-.07-.033-.14-.065-.21-.095m0 0a2.25 2.25 0 1 0 2.244 2.077H17.25a2.25 2.25 0 1 0-2.244-2.077H9.461" />
                        </svg>
                        <span>{{ __('Compartilhar nas redes') }}</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Search Bar & Statistics -->
        <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="relative w-full sm:max-w-md">
                <input type="text" id="catalog-search" oninput="filterBooks()" placeholder="{{ __('Buscar') }}..."
                    class="w-full bg-white border border-brand-border rounded-2xl pl-10 pr-4 py-2.5 text-sm text-slate-800 focus:outline-none focus:border-primary transition duration-150 shadow-sm" />
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.602 10.602Z" />
                </svg>
            </div>
            <div class="text-xs text-slate-500 font-medium">
                {{ __('Catálogo') }}: <strong class="text-primary text-sm font-bold" id="total-copies-count">{{ $copies->count() }}</strong> exemplares
            </div>
        </div>

        <!-- Books Grid -->
        <div id="books-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($copies as $copy)
                @php
                    $item = $copy->centralItem;
                    $meta = $item->metadata;
                    $author = $meta['author'] ?? 'Autor desconhecido';
                    $publisher = $meta['publisher'] ?? 'N/A';
                    $year = $meta['publication_year'] ?? 'N/A';
                    $cover = $meta['cover_url'] ?? null;
                    $subjects = $meta['subjects'] ?? [];
                    $ownerReview = $item->reviews
                        ->whereIn('user_id', $managerUserIds ?? [])
                        ->filter(fn ($r) => !empty($r->comment))
                        ->sortByDesc('updated_at')
                        ->first();
                @endphp
                <div class="book-card bg-white border border-brand-border rounded-3xl overflow-hidden shadow-sm hover:shadow-md transition duration-300 flex flex-col justify-between"
                     data-title="{{ strtolower($item->title) }}" data-author="{{ strtolower($author) }}" data-subjects="{{ strtolower(implode(' ', $subjects)) }}">
                    
                    <div class="p-5 space-y-4">
                        <!-- Cover & Details -->
                        <div class="flex gap-4">
                            <!-- Cover Book -->
                            <div class="w-20 h-28 bg-slate-100 rounded-xl overflow-hidden border border-brand-border/60 flex-shrink-0 flex items-center justify-center p-1">
                                @if($cover)
                                    <img src="{{ $cover }}" alt="Capa" class="w-full h-full object-cover rounded-lg">
                                @else
                                    <div class="flex flex-col items-center justify-center h-full text-center p-2 text-slate-400">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-8 h-8 mb-1">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                                        </svg>
                                        <span class="text-[8px] font-bold uppercase tracking-wider">Sem capa</span>
                                    </div>
                                @endif
                            </div>

                            <div class="space-y-1 truncate-3-lines">
                                <h3 class="font-bold text-slate-800 text-sm line-clamp-2" title="{{ $item->title }}">{{ $item->title }}</h3>
                                <p class="text-xs text-slate-500 font-semibold">{{ $author }}</p>
                                <p class="text-[10px] text-slate-400">{{ $publisher }} • {{ $year }}</p>
                                
                                @if($copy->call_number)
                                    <div class="pt-2">
                                        <span class="text-[9px] font-mono bg-slate-100 text-slate-600 px-2 py-0.5 rounded-lg border border-slate-200">
                                            Call: {{ $copy->call_number }}
                                        </span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Subjects / Tags -->
                        @if(!empty($subjects))
                            <div class="flex flex-wrap gap-1">
                                @foreach(array_slice($subjects, 0, 3) as $subject)
                                    <span class="text-[9px] bg-slate-150 text-slate-600 px-2 py-0.5 rounded-md font-medium">
                                        {{ $subject }}
                                    </span>
                                @endforeach
                            </div>
                        @endif

                        <!-- Highlighted comment from library owner/manager -->
                        @if($ownerReview)
                            <div class="p-3 rounded-2xl bg-brand-creme/70 border border-brand-border/80 space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[9px] uppercase font-bold tracking-wider text-primary">{{ __('Nota da Biblioteca') }}</span>
                                    <div class="flex text-amber-400">
                                        @for($i = 1; $i <= 5; $i++)
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-3 h-3 {{ $i <= $ownerReview->rating ? 'text-amber-400' : 'text-slate-300' }}">
                                                <path fill-rule="evenodd" d="M10.788 3.21c.448-1.077 1.976-1.077 2.424 0l2.082 5.006 5.404.434c1.164.093 1.636 1.545.749 2.305l-4.117 3.527 1.257 5.273c.271 1.136-.964 2.033-1.96 1.425L12 18.354 7.373 21.18c-.996.608-2.231-.29-1.96-1.425l1.257-5.273-4.117-3.527c-.887-.76-.415-2.212.749-2.305l5.404-.434 2.082-5.005Z" clip-rule="evenodd" />
                                            </svg>
                                        @endfor
                                    </div>
                                </div>
                                <p class="text-[11px] text-slate-600 italic leading-snug">"{{ \Illuminate\Support\Str::limit($ownerReview->comment, 140) }}"</p>
                            </div>
                        @endif
                    </div>

                    <!-- Card Footer Detail Link -->
                    @php
                        $bookShareUrl = route('catalog.shared', ['code' => $item->share_code, 'lib' => $library->share_code]);
                        $bookShareText = \App\Support\ShareHelper::buildBookShareText($item->title, $author, $library->name);
                    @endphp
                    <div class="px-5 py-3 border-t border-brand-border/60 bg-slate-50/50 flex justify-between items-center gap-2">
                        <span class="text-xs font-semibold text-emerald-700 bg-emerald-500/10 px-2.5 py-1 rounded-full border border-emerald-500/20">
                            Disponível ({{ $copy->quantity }})
                        </span>
                        <div class="flex items-center gap-2">
                            <button type="button"
                                    onclick="openBiblioShareFromElement(this)"
                                    data-share-heading="{{ __('Compartilhar Obra') }}"
                                    data-share-title="{{ $item->title }}"
                                    data-share-text="{{ $bookShareText }}"
                                    data-share-url="{{ $bookShareUrl }}"
                                    title="{{ __('Compartilhar') }}"
                                    aria-label="{{ __('Compartilhar') }} {{ $item->title }}"
                                    class="p-1.5 rounded-lg bg-white hover:bg-slate-100 text-slate-500 hover:text-primary border border-brand-border transition cursor-pointer">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7.217 10.907a2.25 2.25 0 1 0 0 2.186m0-2.186.003-.004c.007-.008.016-.017.027-.027m-.03.031a2.25 2.25 0 0 1 2.244-2.077H17.25a2.25 2.25 0 1 1-2.244 2.077H9.461m.827-1.977a2.25 2.25 0 1 0-2.243-2.077m0 2.077.001.002.002.003m-2.244-2.078c.07.03.14.062.21.095m0 0A2.25 2.25 0 1 1 5.922 14.1c-.07-.033-.14-.065-.21-.095m0 0a2.25 2.25 0 1 0 2.244 2.077H17.25a2.25 2.25 0 1 0-2.244-2.077H9.461" />
                                </svg>
                            </button>
                            <a href="{{ $bookShareUrl }}" target="_blank" rel="noopener noreferrer"
                                class="text-xs text-primary font-bold hover:underline inline-flex items-center gap-1">
                                Ver livro
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-3.5 h-3.5">
                                    <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                                </svg>
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full py-12 text-center text-slate-400 bg-white border border-brand-border rounded-3xl">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1" stroke="currentColor" class="w-12 h-12 mx-auto mb-3 text-slate-300">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                    </svg>
                    <p class="text-sm font-semibold">{{ __('Nenhum livro encontrado') }}</p>
                </div>
            @endforelse
        </div>

        <div id="no-results" class="hidden py-12 text-center text-slate-400 bg-white border border-brand-border rounded-3xl">
            <p class="text-sm font-semibold">{{ __('Nenhum livro encontrado') }}</p>
        </div>

    </div>

    <!-- Footer -->
    <footer class="w-full max-w-5xl mx-auto border-t border-brand-border/60 pt-6 mt-10 text-xs text-slate-500 flex flex-col sm:flex-row items-center justify-between gap-4">
        <div>
            <span class="font-bold bg-slate-200/80 px-2 py-0.5 rounded mr-1">CC-BY</span>
            <a href="https://curio.ia.br" target="_blank" rel="noopener noreferrer" class="hover:text-primary transition underline underline-offset-2">
                {{ __('Uma iniciativa open source do grupo de pesquisa Curió') }}
            </a>
        </div>
        <div>
            Catálogo gerado via <a href="https://biblioteca.curio.ia.br" target="_blank" class="font-semibold text-primary hover:underline">Biblió</a>.
        </div>
    </footer>

    @include('partials.share-modal', [
        'defaultShareHeading' => __('Compartilhar Catálogo'),
        'defaultShareTitle' => $library->name,
        'defaultShareText' => $shareText,
        'defaultShareUrl' => $shortUrl,
        'defaultShareLinks' => $shareLinks,
    ])

    <script>
        function copyPublicCatalogLink() {
            const input = document.getElementById('catalog-public-link-input');
            const btn = document.getElementById('btn-copy');
            const copyText = document.getElementById('copy-text');
            window.biblioCopyInput(input, btn, copyText, @json(__('Copiar Link')), @json(__('Copiado!')));
        }

        function filterBooks() {
            const query = document.getElementById('catalog-search').value.toLowerCase().trim();
            const cards = document.querySelectorAll('.book-card');
            let visibleCount = 0;

            cards.forEach(card => {
                const title = card.getAttribute('data-title');
                const author = card.getAttribute('data-author');
                const subjects = card.getAttribute('data-subjects');

                if (title.includes(query) || author.includes(query) || subjects.includes(query)) {
                    card.classList.remove('hidden');
                    visibleCount++;
                } else {
                    card.classList.add('hidden');
                }
            });

            document.getElementById('total-copies-count').innerText = visibleCount;

            const noResults = document.getElementById('no-results');
            if (visibleCount === 0 && cards.length > 0) {
                noResults.classList.remove('hidden');
            } else {
                noResults.classList.add('hidden');
            }
        }
    </script>
</body>
</html>
