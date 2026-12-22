<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', App::getLocale()) }}" class="h-full bg-surface-subtle text-ink">
<head>
    <meta charset="UTF-8">
    <x-ui.pwa-head theme-color="#1E4D2B" />
    <title>{{ $pageTitle }} — Biblió</title>
    <meta name="description" content="{{ $ogDescription }}" />
    <link rel="canonical" href="{{ $shortUrl }}" />

    <meta property="og:site_name" content="Biblió" />
    <meta property="og:locale" content="{{ str_replace('-', '_', app()->getLocale()) }}" />
    <meta property="og:title" content="{{ $pageTitle }}" />
    <meta property="og:description" content="{{ $ogDescription }}" />
    <meta property="og:type" content="profile" />
    <meta property="og:url" content="{{ $shortUrl }}" />
    <meta property="og:image" content="{{ $ogImageMeta['url'] }}" />
    @if(!empty($ogImageMeta['secure_url']))
        <meta property="og:image:secure_url" content="{{ $ogImageMeta['secure_url'] }}" />
    @endif
    <meta property="og:image:alt" content="{{ $pageTitle }}" />

    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" content="{{ $pageTitle }}" />
    <meta name="twitter:description" content="{{ $ogDescription }}" />
    <meta name="twitter:image" content="{{ $ogImageMeta['url'] }}" />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full flex flex-col justify-between bg-surface-subtle text-ink">
    <div class="h-1.5 bg-primary w-full"></div>

    <main class="w-full max-w-5xl mx-auto px-4 sm:px-6 py-8 sm:py-10 space-y-6 flex-1">
        <!-- Owner Header -->
        <x-ui.card padding="lg" class="flex flex-col md:flex-row md:items-center justify-between gap-5">
            <div class="space-y-2">
                <x-ui.badge tone="primary" size="xs">{{ __('Estante de Leituras') }}</x-ui.badge>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-ink">{{ $pageTitle }}</h1>
                @if($owner->reading_bio)
                    <p class="text-sm text-ink-secondary">{{ $owner->reading_bio }}</p>
                @endif
                @if($publicLibraries->isNotEmpty())
                    <div class="flex flex-wrap gap-2 pt-1">
                        @foreach($publicLibraries as $lib)
                            <a href="{{ route('catalog.shared', $lib->share_code) }}"
                               class="text-xs font-semibold text-primary bg-emerald-50 border border-emerald-200 px-3 py-1 rounded-full hover:bg-emerald-100 transition">
                                {{ __('Estante:') }} {{ $lib->name }} →
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="flex flex-wrap gap-2 flex-shrink-0">
                <x-ui.button variant="whatsapp" size="sm" :href="$shareLinks['whatsapp']" target="_blank" rel="noopener noreferrer">
                    WhatsApp
                </x-ui.button>
                <x-ui.button variant="primary" size="sm"
                    onclick="openBiblioShareFromElement(this)"
                    data-share-heading="{{ __('Compartilhar Estante') }}"
                    data-share-title="{{ $pageTitle }}"
                    data-share-text="{{ $shareText }}"
                    data-share-url="{{ $shortUrl }}">
                    {{ __('Compartilhar nas redes') }}
                </x-ui.button>
            </div>
        </x-ui.card>

        @foreach([
            ['title' => __('Lendo agora'), 'items' => $readingNow],
            ['title' => __('Lidos e avaliados'), 'items' => $readBooks],
            ['title' => __('Quero ler'), 'items' => $wantToRead],
        ] as $group)
            @if($group['items']->isNotEmpty())
                <section class="space-y-3.5">
                    <h2 class="text-xl font-bold text-ink">{{ $group['title'] }}</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach($group['items'] as $reading)
                            @php
                                $item = $reading->centralItem;
                                $meta = $item->metadata ?? [];
                                $author = $meta['author'] ?? '';
                                $cover = $meta['cover_url'] ?? null;
                                $review = $reviews->get($item->id);
                                $itemUrl = $item->share_code ? route('catalog.shared', $item->share_code) : '#';
                                $publicSourceLabel = $reading->sourceLabel();
                            @endphp
                            <x-ui.card padding="sm" class="flex flex-col gap-3">
                                <div class="flex gap-3">
                                    <x-ui.book-cover :src="$cover" :alt="$item->title" size="sm" />
                                    <div class="min-w-0 flex-1 space-y-1">
                                        <a href="{{ $itemUrl }}" class="font-bold text-sm text-ink hover:text-primary line-clamp-2 leading-snug">{{ $item->title }}</a>
                                        @if($author)
                                            <p class="text-xs text-ink-muted truncate">{{ $author }}</p>
                                        @endif
                                        @if($publicSourceLabel)
                                            <x-ui.badge tone="{{ $reading->source === 'borrowed' ? 'info' : 'neutral' }}" size="xs">{{ $publicSourceLabel }}</x-ui.badge>
                                        @endif
                                        @if($review)
                                            <x-ui.star-rating :rating="$review->rating" size="xs" class="pt-0.5" />
                                        @endif
                                    </div>
                                </div>
                                @if($review && $review->comment)
                                    <p class="text-xs text-ink-secondary italic bg-surface-subtle border border-border-subtle/70 rounded-2xl p-3 leading-relaxed">
                                        "{{ $review->comment }}"
                                    </p>
                                @endif
                            </x-ui.card>
                        @endforeach
                    </div>
                </section>
            @endif
        @endforeach
    </main>

    <footer class="w-full max-w-5xl mx-auto border-t border-border-subtle px-4 sm:px-6 py-6 text-xs text-ink-muted flex flex-col sm:flex-row items-center justify-between gap-2">
        <span>{{ __('Uma iniciativa open source do grupo de pesquisa Curió') }} · CC-BY</span>
        <a href="{{ route('home') }}" class="font-semibold text-primary hover:underline">Biblió</a>
    </footer>

    @include('partials.share-modal', [
        'defaultShareHeading' => __('Compartilhar Estante'),
        'defaultShareTitle' => $pageTitle,
        'defaultShareText' => $shareText,
        'defaultShareUrl' => $shortUrl,
        'defaultShareLinks' => $shareLinks,
    ])
</body>
</html>
