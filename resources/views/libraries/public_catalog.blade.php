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
<html lang="{{ str_replace('_', '-', $currentLocale) }}" class="h-full bg-surface-subtle text-ink">
<head>
    <meta charset="UTF-8">
    <x-ui.pwa-head :theme-color="$colorTheme['primary']" />
    <title>{{ __('Catálogo Público') }} — {{ $library->name }}</title>
    <meta name="description" content="{{ $ogDescription }}" />
    <link rel="canonical" href="{{ $shortUrl }}" />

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

    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" content="{{ $library->name }} — {{ __('Catálogo Público') }}" />
    <meta name="twitter:description" content="{{ $ogDescription }}" />
    <meta name="twitter:image" content="{{ $ogImageMeta['url'] }}" />
    <meta name="twitter:image:alt" content="{{ $library->name }}" />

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
    </style>
</head>
<body class="min-h-full flex flex-col justify-between bg-surface-subtle text-ink">
    <div class="h-1.5 bg-primary w-full"></div>

    <div class="w-full max-w-5xl mx-auto flex-1 px-4 sm:px-6 py-6 sm:py-10 space-y-6">
        <!-- Library Details Card -->
        <x-ui.card padding="lg" class="flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4 max-w-2xl">
                <img src="{{ $customLogo }}" alt="Logo {{ $library->name }}" class="w-20 sm:w-24 h-auto max-h-24 object-contain rounded-2xl bg-surface border border-border-subtle p-1.5 shadow-xs flex-shrink-0">
                <div class="space-y-2 min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <x-ui.badge tone="primary" size="xs">{{ $library->library_type ?: 'Pessoal' }}</x-ui.badge>
                        <x-ui.badge tone="success" size="xs">{{ __('Catálogo Público') }}</x-ui.badge>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-ink">{{ $library->name }}</h1>
                    <p class="text-xs font-semibold text-primary">{{ $customSubtitle }}</p>
                    @if($library->description)
                        <p class="text-xs sm:text-sm text-ink-secondary leading-relaxed">{{ $library->description }}</p>
                    @endif
                    @if($library->address)
                        <div class="flex items-center gap-1.5 text-xs text-ink-muted">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4 flex-shrink-0">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25s-7.5-4.108-7.5-11.25a7.5 7.5 0 1 1 15 0Z" />
                            </svg>
                            <span>{{ $library->address }}</span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Share Widget -->
            <div class="bg-surface-subtle border border-border-subtle rounded-2xl p-4 flex flex-col gap-2.5 md:min-w-[270px]">
                <span class="text-[10px] uppercase font-bold text-ink-muted tracking-wider">{{ __('Link de Compartilhamento') }}</span>
                <div class="flex gap-2">
                    <input type="text" id="catalog-public-link-input" readonly value="{{ $shortUrl }}"
                        class="bg-surface border border-border-subtle rounded-xl px-3 py-2 text-xs text-ink-secondary focus:outline-none flex-1 truncate font-mono">
                    <x-ui.button type="button" onclick="copyPublicCatalogLink()" id="btn-copy" variant="primary" size="xs">
                        <span id="copy-text">{{ __('Copiar Link') }}</span>
                    </x-ui.button>
                </div>
                <div class="flex gap-2">
                    <x-ui.button variant="whatsapp" size="xs" :href="$shareLinks['whatsapp']" target="_blank" rel="noopener noreferrer" class="flex-1">
                        WhatsApp
                    </x-ui.button>
                    <x-ui.button variant="secondary" size="xs" class="flex-1"
                        onclick="openBiblioShareFromElement(this)"
                        data-share-heading="{{ __('Compartilhar Catálogo') }}"
                        data-share-title="{{ $library->name }}"
                        data-share-text="{{ $shareText }}"
                        data-share-url="{{ $shortUrl }}"
                        data-share-library="{{ $library->name }}">
                        {{ __('Redes') }}
                    </x-ui.button>
                    <x-ui.button variant="secondary" size="xs"
                        onclick="openBiblioShareFromElement(this)"
                        data-share-heading="{{ __('QR Code do Catálogo') }}"
                        data-share-title="{{ $library->name }}"
                        data-share-text="{{ $shareText }}"
                        data-share-url="{{ $shortUrl }}"
                        data-share-open-qr="1"
                        title="{{ __('QR Code') }}">
                        QR
                    </x-ui.button>
                </div>
            </div>
        </x-ui.card>

        <!-- Search & Filter -->
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 flex-1 max-w-xl">
                <div class="relative flex-1">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4 text-ink-muted absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.602 10.602Z" />
                    </svg>
                    <x-ui.input type="text" id="catalog-search" oninput="filterBooks()" :placeholder="__('Buscar livro ou autor...')" class="bg-surface pl-10" />
                </div>
                <label class="inline-flex items-center gap-2 px-3.5 py-2.5 bg-surface border border-border-subtle rounded-xl text-xs font-semibold text-ink-secondary cursor-pointer whitespace-nowrap">
                    <input type="checkbox" id="filter-with-note" onchange="filterBooks()" class="rounded border-border-strong text-primary focus:ring-primary">
                    <span>{{ __('Com nota da biblioteca') }}</span>
                </label>
            </div>
            <div class="text-xs text-ink-muted font-medium">
                <strong class="text-primary text-sm font-bold" id="total-copies-count">{{ $copies->count() }}</strong> {{ __('disponíveis') }}
            </div>
        </div>

        <!-- Books Grid -->
        <div id="books-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
            @forelse($copies as $copy)
                @php
                    $item = $copy->centralItem;
                    $meta = $item->metadata ?? [];
                    $author = $meta['author'] ?? __('Autor desconhecido');
                    $publisher = $meta['publisher'] ?? '';
                    $year = $meta['publication_year'] ?? '';
                    $cover = $meta['cover_url'] ?? null;
                    $subjects = $meta['subjects'] ?? [];
                    $ownerReview = $item->reviews
                        ->whereIn('user_id', $managerUserIds ?? [])
                        ->filter(fn ($r) => !empty($r->comment))
                        ->sortByDesc('updated_at')
                        ->first();
                    $bookShareUrl = route('catalog.shared', ['code' => $item->share_code, 'lib' => $library->share_code]);
                    $bookShareText = \App\Support\ShareHelper::buildBookShareText($item->title, $author, $library->name);
                    $libPhoneDigits = preg_replace('/\D+/', '', (string) ($library->phone ?? '')) ?? '';
                    if (strlen($libPhoneDigits) === 10 || strlen($libPhoneDigits) === 11) {
                        $libPhoneDigits = '55' . $libPhoneDigits;
                    }
                    $bookRequestWa = $libPhoneDigits !== ''
                        ? "https://wa.me/{$libPhoneDigits}?text=" . rawurlencode("Oi! Vi o livro \"{$item->title}\" disponível na {$library->name} pelo Biblió e gostaria de pedir emprestado: {$bookShareUrl}")
                        : null;
                @endphp
                <x-ui.card padding="none" :interactive="true"
                    class="book-card flex flex-col justify-between overflow-hidden"
                    data-title="{{ strtolower($item->title) }}"
                    data-author="{{ strtolower($author) }}"
                    data-subjects="{{ strtolower(implode(' ', $subjects)) }}"
                    data-has-note="{{ $ownerReview ? '1' : '0' }}">
                    <div class="p-4 sm:p-5 space-y-3.5">
                        <div class="flex gap-3.5">
                            <x-ui.book-cover :src="$cover" :alt="$item->title" size="md" />
                            <div class="min-w-0 flex-1 space-y-1">
                                <h3 class="font-bold text-ink text-sm line-clamp-2 leading-snug" title="{{ $item->title }}">{{ $item->title }}</h3>
                                <p class="text-xs text-ink-secondary font-medium truncate">{{ $author }}</p>
                                @if($publisher || $year)
                                    <p class="text-[11px] text-ink-muted truncate">{{ trim("{$publisher} {$year}") }}</p>
                                @endif
                                @if($copy->call_number)
                                    <span class="inline-block text-[10px] font-mono bg-surface-muted text-ink-secondary px-2 py-0.5 rounded-md border border-border-subtle mt-1">
                                        {{ $copy->call_number }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        @if(!empty($subjects))
                            <div class="flex flex-wrap gap-1">
                                @foreach(array_slice($subjects, 0, 3) as $subject)
                                    <x-ui.badge tone="neutral" size="xs">{{ $subject }}</x-ui.badge>
                                @endforeach
                            </div>
                        @endif

                        @if($ownerReview)
                            <div class="p-3 rounded-2xl bg-surface-subtle border border-border-subtle space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[10px] uppercase font-bold tracking-wider text-primary">{{ __('Nota da Biblioteca') }}</span>
                                    <x-ui.star-rating :rating="$ownerReview->rating" size="xs" />
                                </div>
                                <p class="text-xs text-ink-secondary italic leading-snug">"{{ \Illuminate\Support\Str::limit($ownerReview->comment, 140) }}"</p>
                            </div>
                        @endif
                    </div>

                    <div class="px-4 sm:px-5 py-3 border-t border-border-subtle/70 bg-surface-subtle/50 flex justify-between items-center gap-2 flex-wrap">
                        <x-ui.badge tone="success" size="xs">{{ __('Disponível') }} ({{ $copy->quantity }})</x-ui.badge>
                        <div class="flex items-center gap-1.5">
                            @if($bookRequestWa)
                                <x-ui.button variant="whatsapp" size="xs" :href="$bookRequestWa" target="_blank" rel="noopener noreferrer">
                                    {{ __('Pedir') }}
                                </x-ui.button>
                            @endif
                            <button type="button"
                                    onclick="openBiblioShareFromElement(this)"
                                    data-share-heading="{{ __('Compartilhar Obra') }}"
                                    data-share-title="{{ $item->title }}"
                                    data-share-text="{{ $bookShareText }}"
                                    data-share-url="{{ $bookShareUrl }}"
                                    data-share-author="{{ $author }}"
                                    data-share-cover="{{ $cover ?? '' }}"
                                    data-share-library="{{ $library->name }}"
                                    data-share-rating="{{ $ownerReview?->rating ?? 0 }}"
                                    data-share-review="{{ $ownerReview?->comment ?? '' }}"
                                    aria-label="{{ __('Compartilhar') }} {{ $item->title }}"
                                    class="p-1.5 rounded-lg bg-surface hover:bg-surface-muted text-ink-muted hover:text-primary border border-border-subtle transition cursor-pointer">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7.217 10.907a2.25 2.25 0 1 0 0 2.186m0-2.186.003-.004c.007-.008.016-.017.027-.027m-.03.031a2.25 2.25 0 0 1 2.244-2.077H17.25a2.25 2.25 0 1 1-2.244 2.077H9.461m.827-1.977a2.25 2.25 0 1 0-2.243-2.077m0 2.077.001.002.002.003m-2.244-2.078c.07.03.14.062.21.095m0 0A2.25 2.25 0 1 1 5.922 14.1c-.07-.033-.14-.065-.21-.095m0 0a2.25 2.25 0 1 0 2.244 2.077H17.25a2.25 2.25 0 1 0-2.244-2.077H9.461" />
                                </svg>
                            </button>
                            <a href="{{ $bookShareUrl }}" target="_blank" rel="noopener noreferrer" class="text-xs text-primary font-bold hover:underline">
                                {{ __('Ver livro') }} →
                            </a>
                        </div>
                    </div>
                </x-ui.card>
            @empty
                <div class="col-span-full">
                    <x-ui.empty-state :title="__('Nenhum livro encontrado')" />
                </div>
            @endforelse
        </div>

        <div id="no-results" class="hidden">
            <x-ui.empty-state :title="__('Nenhum livro encontrado')" />
        </div>
    </div>

    <footer class="w-full max-w-5xl mx-auto border-t border-border-subtle px-4 sm:px-6 py-6 text-xs text-ink-muted flex flex-col sm:flex-row items-center justify-between gap-3">
        <div>
            <span class="font-bold bg-surface-muted text-ink-secondary border border-border-subtle px-2 py-0.5 rounded mr-1">CC-BY</span>
            <a href="https://curio.ia.br" target="_blank" rel="noopener noreferrer" class="hover:text-primary underline underline-offset-2">
                {{ __('Uma iniciativa open source do grupo de pesquisa Curió') }}
            </a>
        </div>
        <div>
            <a href="{{ route('home') }}" class="font-semibold text-primary hover:underline">Biblió</a>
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
            const onlyWithNote = document.getElementById('filter-with-note')?.checked || false;
            const cards = document.querySelectorAll('.book-card');
            let visibleCount = 0;

            cards.forEach((card) => {
                const title = card.getAttribute('data-title');
                const author = card.getAttribute('data-author');
                const subjects = card.getAttribute('data-subjects');
                const hasNote = card.getAttribute('data-has-note') === '1';

                const matchesText = title.includes(query) || author.includes(query) || subjects.includes(query);
                if (matchesText && (!onlyWithNote || hasNote)) {
                    card.classList.remove('hidden');
                    visibleCount++;
                } else {
                    card.classList.add('hidden');
                }
            });

            document.getElementById('total-copies-count').innerText = visibleCount;
            document.getElementById('no-results').classList.toggle('hidden', !(visibleCount === 0 && cards.length > 0));
        }
    </script>
</body>
</html>
