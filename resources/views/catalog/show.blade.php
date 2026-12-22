@extends(isset($isShared) && $isShared ? 'layouts.shared' : 'layouts.app')

@section('title', $dublinCore['title'])

@section('head')
    @php
        $synopsis = str_replace(["\r", "\n"], [" ", " "], trim(strip_tags($dublinCore['description'] ?? '')));
        $synopsis = preg_replace('/\s+/', ' ', $synopsis);
    @endphp
    <!-- Zotero Metadata (Dublin Core) -->
    <meta name="DC.title" content="{{ $item->title }}" />
    <meta name="DC.creator" content="{{ $dublinCore['creator'] }}" />
    <meta name="DC.publisher" content="{{ $dublinCore['publisher'] }}" />
    <meta name="DC.date" content="{{ $dublinCore['date'] }}" />
    @if($item->isbn)
        <meta name="DC.identifier" content="urn:isbn:{{ $item->isbn }}" />
    @endif
    <meta name="DC.type" content="Book" />
    <meta name="DC.format" content="print" />
    <meta name="DC.language" content="pt-BR" />
    @if($synopsis)
        <meta name="DC.description" content="{{ $synopsis }}" />
    @endif

    <meta name="description" content="{{ $synopsis }}" />
    <meta name="author" content="{{ $dublinCore['creator'] }}" />
    <meta name="dc.description" content="{{ $synopsis }}" />
    <meta name="dc.creator" content="{{ $dublinCore['creator'] }}" />
    <meta name="dc.publisher" content="{{ $dublinCore['publisher'] }}" />
    <meta name="dc.date" content="{{ $dublinCore['date'] }}" />
    <meta name="dcterms.description" content="{{ $synopsis }}" />
    <meta name="dcterms.abstract" content="{{ $synopsis }}" />

    <meta name="citation_title" content="{{ $item->title }}" />
    <meta name="citation_author" content="{{ $dublinCore['creator'] }}" />
    <meta name="citation_publisher" content="{{ $dublinCore['publisher'] }}" />
    <meta name="citation_publication_date" content="{{ $dublinCore['date'] }}" />
    @if($item->isbn)
        <meta name="citation_isbn" content="{{ $item->isbn }}" />
    @endif
    @if($synopsis)
        <meta name="citation_abstract" content="{{ $synopsis }}" />
    @endif

    @php
        $canonicalUrl = $canonicalUrl ?? route('catalog.shared', $item->share_code);
        $shortUrl = $shortUrl ?? $canonicalUrl;
        $ogImageMeta = $ogImageMeta ?? \App\Support\ShareHelper::resolveOgImage($dublinCore['cover_url'] ?? null);
        $ogDescription = $ogDescription ?? \App\Support\ShareHelper::buildBookOgDescription($dublinCore);
        $shareText = $shareText ?? \App\Support\ShareHelper::buildBookShareText($item->title, $dublinCore['creator'] ?? null);
        $shareLinks = $shareLinks ?? \App\Support\ShareHelper::buildShareUrls($shortUrl, $shareText, $item->title);
    @endphp

    <link rel="canonical" href="{{ $canonicalUrl }}" />

    <!-- Open Graph -->
    <meta property="og:site_name" content="Biblió" />
    <meta property="og:locale" content="{{ str_replace('-', '_', app()->getLocale()) }}" />
    <meta property="og:title" content="{{ $item->title }}" />
    <meta property="og:description" content="{{ $ogDescription }}" />
    <meta property="og:type" content="book" />
    <meta property="og:url" content="{{ $canonicalUrl }}" />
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
    <meta property="og:image:alt" content="{{ $item->title }}" />

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" content="{{ $item->title }}" />
    <meta name="twitter:description" content="{{ $ogDescription }}" />
    <meta name="twitter:image" content="{{ $ogImageMeta['url'] }}" />
    <meta name="twitter:image:alt" content="{{ $item->title }}" />
@endsection

@section('content')
@php
    $shareButtonReview = ($userReview ?? null) ?: ($ownerReview ?? null);
    $shareButtonLibrary = (isset($targetLibrary) && $targetLibrary) ? $targetLibrary->name : 'Biblió';
    $authUser = Auth::user();
    $canStaff = empty($isShared) && $authUser && ($authUser->isAttendant() || $authUser->isCurator());
    $isReadingOnly = empty($isShared) && !empty($userReading) && $copies->isEmpty();
@endphp

<div class="space-y-5 max-w-5xl mx-auto">
    @if(empty($isShared))
        <a href="{{ route('catalog.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-muted hover:text-primary transition py-1">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
            {{ __('Voltar para a estante') }}
        </a>
    @endif

    <!-- Compact Mobile-First Hero Card -->
    <x-ui.card padding="lg" class="space-y-5">
        <div class="flex gap-4 sm:gap-7 items-start">
            <x-ui.book-cover :src="$dublinCore['cover_url']" :alt="'Capa de ' . $dublinCore['title']" size="lg" />

            <div class="flex-1 min-w-0 space-y-2.5">
                <div class="flex flex-wrap items-center gap-1.5">
                    <x-ui.badge tone="primary" size="xs">{{ $item->item_type === 'book' ? __('Livro') : $item->item_type }}</x-ui.badge>
                    @if($isReadingOnly)
                        <x-ui.badge tone="info" size="xs">{{ __('Só em leituras') }}</x-ui.badge>
                        @if($userReading->sourceLabel())
                            <x-ui.badge tone="neutral" size="xs">{{ $userReading->sourceLabel() }}</x-ui.badge>
                        @endif
                    @endif
                </div>

                <h1 class="text-xl sm:text-3xl font-extrabold text-ink tracking-tight leading-tight">{{ $dublinCore['title'] }}</h1>
                <p class="text-sm sm:text-lg text-ink-secondary font-semibold">{{ $dublinCore['creator'] }}</p>

                <div class="flex items-center gap-2 flex-wrap">
                    @if($reviewsCount > 0)
                        <x-ui.star-rating :rating="$avgRating" size="sm" :show-value="true" />
                        <span class="text-xs text-ink-muted">({{ $reviewsCount }} {{ $reviewsCount == 1 ? __('avaliação') : __('avaliações') }})</span>
                    @else
                        <span class="text-xs text-ink-muted italic">{{ __('Nenhuma avaliação ainda') }}</span>
                    @endif
                </div>

                <!-- Metadata compact line on desktop -->
                <div class="hidden sm:grid grid-cols-2 lg:grid-cols-4 gap-3 pt-3 border-t border-border-subtle text-xs">
                    <div>
                        <span class="block text-ink-muted font-semibold uppercase text-[10px]">{{ __('Editora') }}</span>
                        <span class="text-ink font-medium">{{ $dublinCore['publisher'] }}</span>
                    </div>
                    <div>
                        <span class="block text-ink-muted font-semibold uppercase text-[10px]">{{ __('Ano') }}</span>
                        <span class="text-ink font-medium">{{ $dublinCore['date'] }}</span>
                    </div>
                    <div>
                        <span class="block text-ink-muted font-semibold uppercase text-[10px]">ISBN</span>
                        <span class="text-ink font-medium font-mono">{{ $dublinCore['identifier'] }}</span>
                    </div>
                    <div>
                        <span class="block text-ink-muted font-semibold uppercase text-[10px]">{{ __('Páginas') }}</span>
                        <span class="text-ink font-medium">{{ $dublinCore['pages'] }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Primary Actions Row -->
        <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-border-subtle">
            @if(empty($isShared) && !empty($firstAvailableStaffCopy))
                <x-ui.button variant="primary" size="sm" :href="route('loans.create', ['copy_id' => $firstAvailableStaffCopy->id])">
                    {{ __('Emprestar') }}
                </x-ui.button>
            @endif

            <x-ui.button variant="whatsapp" size="sm" :href="$shareLinks['whatsapp']" target="_blank" rel="noopener noreferrer">
                WhatsApp
            </x-ui.button>

            <x-ui.button variant="secondary" size="sm"
                onclick="openBiblioShareFromElement(this)"
                data-share-heading="{{ __('Compartilhar Obra') }}"
                data-share-title="{{ $item->title }}"
                data-share-text="{{ $shareText }}"
                data-share-url="{{ $shortUrl }}"
                data-share-author="{{ $dublinCore['creator'] }}"
                data-share-cover="{{ $ogImageMeta['url'] ?? '' }}"
                data-share-library="{{ $shareButtonLibrary }}"
                data-share-rating="{{ $shareButtonReview?->rating ?? 0 }}"
                data-share-review="{{ $shareButtonReview?->comment ?? '' }}">
                {{ __('Compartilhar') }}
            </x-ui.button>

            @if($canStaff)
                <x-ui.button variant="subtle" size="sm" :href="route('catalog.edit', $item->id)">
                    {{ $authUser->isCurator() ? __('Editar') : __('Gerenciar') }}
                </x-ui.button>
            @endif

            @if(empty($isShared) && !empty($removableCopies))
                <x-ui.button variant="danger-outline" size="sm"
                    onclick="openRemoveFromCatalogFromElement(this)"
                    data-remove-action="{{ route('catalog.remove_from_library', $item->id) }}"
                    data-remove-title="{{ $item->title }}"
                    data-remove-copies="{{ json_encode($removableCopies) }}"
                    data-remove-redirect-to="show">
                    {{ __('Excluir da estante') }}
                </x-ui.button>
            @endif
        </div>

        <!-- Reading-Only Banner (when book is tracked in readings without physical copy) -->
        @if($isReadingOnly)
            <x-ui.alert type="info" :title="__('Nas suas leituras (fora da estante física)')">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        @if($userReading->sourceLabel())
                            <span>{{ __('Origem:') }} <strong>{{ $userReading->sourceLabel() }}</strong>.</span>
                        @endif
                        @if($userReading->source_note)
                            <span class="block text-xs mt-0.5">{{ __('Nota privada:') }} {{ $userReading->source_note }}</span>
                        @endif
                    </div>
                    @if($canStaff)
                        <x-ui.button variant="secondary" size="xs" :href="route('catalog.create')">
                            + {{ __('Adicionar à estante física') }}
                        </x-ui.button>
                    @endif
                </div>
            </x-ui.alert>
        @endif

        <!-- Reading Status Pills -->
        @if(empty($isShared) && Auth::check())
            @php
                $currentReadingStatus = $userReading?->status ?? null;
                $readingOptions = [
                    'want_to_read' => __('Quero ler'),
                    'reading' => __('Lendo agora'),
                    'read' => __('Já li'),
                ];
            @endphp
            <div class="pt-3 border-t border-border-subtle flex flex-wrap items-center justify-between gap-2.5">
                <span class="text-xs font-bold uppercase tracking-wider text-ink-muted">{{ __('Meu status de leitura') }}</span>
                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach($readingOptions as $statusKey => $label)
                        <form action="{{ route('readings.upsert', $item->id) }}" method="POST" class="inline">
                            @csrf
                            <input type="hidden" name="status" value="{{ $currentReadingStatus === $statusKey ? 'none' : $statusKey }}">
                            <button type="submit"
                                class="px-3.5 py-2 rounded-xl text-xs font-semibold border transition cursor-pointer min-h-[36px] {{ $currentReadingStatus === $statusKey ? 'bg-primary text-white border-primary shadow-xs' : 'bg-surface-subtle hover:bg-surface-muted text-ink-secondary border-border-subtle' }}">
                                {{ $label }}
                            </button>
                        </form>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Highlighted Owner/Library Note on Public Shared View -->
        @if(!empty($isShared) && isset($ownerReview) && $ownerReview && $ownerReview->comment)
            <div class="p-4 rounded-2xl bg-surface-subtle border border-border-subtle space-y-1.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] uppercase font-bold tracking-wider text-primary">
                        {{ __('Nota da Biblioteca') }}{{ isset($targetLibrary) && $targetLibrary ? ' · ' . $targetLibrary->name : '' }}
                    </span>
                    <x-ui.star-rating :rating="$ownerReview->rating" size="xs" />
                </div>
                <p class="text-sm text-ink-secondary italic leading-relaxed">"{{ $ownerReview->comment }}"</p>
            </div>
        @endif

        <!-- Mobile Metadata Grid -->
        <div class="grid grid-cols-2 gap-3 pt-3 border-t border-border-subtle text-xs sm:hidden">
            <div>
                <span class="block text-ink-muted font-semibold uppercase text-[10px]">{{ __('Editora') }}</span>
                <span class="text-ink font-medium">{{ $dublinCore['publisher'] }}</span>
            </div>
            <div>
                <span class="block text-ink-muted font-semibold uppercase text-[10px]">{{ __('Ano') }}</span>
                <span class="text-ink font-medium">{{ $dublinCore['date'] }}</span>
            </div>
            <div>
                <span class="block text-ink-muted font-semibold uppercase text-[10px]">ISBN</span>
                <span class="text-ink font-medium font-mono">{{ $dublinCore['identifier'] }}</span>
            </div>
            <div>
                <span class="block text-ink-muted font-semibold uppercase text-[10px]">{{ __('Páginas') }}</span>
                <span class="text-ink font-medium">{{ $dublinCore['pages'] }}</span>
            </div>
        </div>

        <!-- Synopsis -->
        <div class="pt-3 border-t border-border-subtle space-y-2">
            <h2 class="text-xs font-bold uppercase tracking-wider text-ink-muted">{{ __('Sinopse / Resumo') }}</h2>
            <div id="synopsis-wrapper" class="text-ink-secondary text-sm leading-relaxed">
                @if(strlen(strip_tags($dublinCore['description'])) > 800)
                    <span id="synopsis-truncated">{!! mb_substr(strip_tags($dublinCore['description']), 0, 800) !!}...</span>
                    <span id="synopsis-full" class="hidden">{!! $dublinCore['description'] !!}</span>
                    <button type="button" id="btn-toggle-synopsis" class="text-primary hover:underline font-semibold block mt-1.5 text-xs cursor-pointer">
                        {{ __('Mostrar mais') }}
                    </button>
                @else
                    {!! $dublinCore['description'] !!}
                @endif
            </div>
        </div>

        @if($dublinCore['subject'])
            @php
                $allTags = explode(', ', $dublinCore['subject']);
                $hasManyTags = count($allTags) > 8;
            @endphp
            <div class="space-y-2 pt-2 border-t border-border-subtle">
                <span class="block text-xs text-ink-muted uppercase font-bold">{{ __('Assuntos / Tags') }}</span>
                <div class="flex flex-wrap gap-1.5">
                    @foreach($allTags as $index => $tag)
                        <x-ui.badge tone="neutral" size="xs" class="{{ $index >= 8 ? 'hidden extra-tag' : '' }}">{{ $tag }}</x-ui.badge>
                    @endforeach
                    @if($hasManyTags)
                        <button type="button" id="btn-toggle-tags" class="text-xs text-primary font-semibold hover:underline px-2 cursor-pointer">
                            {{ __('Ver mais') }} (+{{ count($allTags) - 8 }})
                        </button>
                    @endif
                </div>
            </div>
        @endif
    </x-ui.card>

    <!-- Physical Copies Section -->
    @if(!request()->routeIs('catalog.shared') || (isset($targetLibrary) && $targetLibrary))
        @if(!$isReadingOnly)
            <x-ui.card class="space-y-4">
                <h2 class="text-lg font-bold text-ink">
                    @if(isset($targetLibrary) && $targetLibrary)
                        {{ __('Exemplares Disponíveis —') }} {{ $targetLibrary->name }}
                    @elseif($authUser && !$authUser->isAdmin() && !$authUser->isCurator())
                        {{ __('Exemplares nas Suas Estantes') }}
                    @else
                        {{ __('Exemplares nas Unidades') }}
                    @endif
                </h2>

                @if($copies->isEmpty())
                    @if(isset($targetLibrary) && $targetLibrary && !empty($nextReturnDate))
                        <x-ui.alert type="warning">
                            {{ __('Todos os exemplares estão emprestados — previsão de retorno em :date.', ['date' => $nextReturnDate]) }}
                        </x-ui.alert>
                    @else
                        <p class="text-sm text-ink-muted">
                            {{ __('Não há exemplares físicos disponíveis para esta obra neste momento.') }}
                        </p>
                    @endif
                @else
                    @if(!empty($isShared) && isset($targetLibrary) && $targetLibrary && !empty($targetLibrary->phone))
                        @php
                            $libPhoneDigits = preg_replace('/\D+/', '', (string) $targetLibrary->phone) ?? '';
                            if (strlen($libPhoneDigits) === 10 || strlen($libPhoneDigits) === 11) {
                                $libPhoneDigits = '55' . $libPhoneDigits;
                            }
                            $requestMsg = "Oi! Vi o livro \"{$item->title}\" disponível na {$targetLibrary->name} pelo Biblió e gostaria de saber se posso pegar emprestado: {$shortUrl}";
                            $requestWaUrl = $libPhoneDigits !== '' ? "https://wa.me/{$libPhoneDigits}?text=" . rawurlencode($requestMsg) : null;
                        @endphp
                        @if($requestWaUrl)
                            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 flex flex-wrap items-center justify-between gap-3">
                                <span class="text-xs font-semibold text-emerald-950">{{ __('Gostou desta obra? Combine o empréstimo direto com a biblioteca:') }}</span>
                                <x-ui.button variant="whatsapp" size="sm" :href="$requestWaUrl" target="_blank" rel="noopener noreferrer">
                                    {{ __('Pedir emprestado pelo WhatsApp') }}
                                </x-ui.button>
                            </div>
                        @endif
                    @endif

                    <!-- Mobile Copy Cards -->
                    <div class="space-y-2.5 md:hidden">
                        @foreach($copies as $copy)
                            <div class="p-3.5 rounded-2xl border border-border-subtle bg-surface-subtle space-y-1.5 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <strong class="text-sm text-ink">{{ $copy->library->name }}</strong>
                                    @if($copy->status === 'available')
                                        <x-ui.badge tone="success" size="xs">{{ __('Disponível') }} ({{ $copy->quantity }})</x-ui.badge>
                                    @elseif($copy->status === 'borrowed')
                                        <x-ui.badge tone="info" size="xs">{{ __('Emprestado') }}</x-ui.badge>
                                    @else
                                        <x-ui.badge tone="danger" size="xs">{{ __('Indisponível') }}</x-ui.badge>
                                    @endif
                                </div>
                                @if($copy->call_number || $copy->shelf_location)
                                    <p class="text-ink-muted">
                                        @if($copy->call_number)<span class="font-mono">{{ $copy->call_number }}</span>@endif
                                        @if($copy->call_number && $copy->shelf_location) · @endif
                                        {{ $copy->shelf_location }}
                                    </p>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <!-- Desktop Table -->
                    <div class="hidden md:block overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-border-subtle text-ink-muted text-xs uppercase tracking-wider font-bold">
                                    <th class="py-3 px-3">{{ __('Biblioteca / Unidade') }}</th>
                                    <th class="py-3 px-3">{{ __('Código na Estante') }}</th>
                                    <th class="py-3 px-3">{{ __('Localização') }}</th>
                                    <th class="py-3 px-3">{{ __('Qtd.') }}</th>
                                    <th class="py-3 px-3">{{ __('Status') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border-subtle/60 text-sm">
                                @foreach($copies as $copy)
                                    <tr>
                                        <td class="py-3 px-3 font-semibold text-ink">{{ $copy->library->name }}</td>
                                        <td class="py-3 px-3 font-mono text-xs text-ink-secondary">{{ $copy->call_number ?: '—' }}</td>
                                        <td class="py-3 px-3 text-xs text-ink-muted">{{ $copy->shelf_location ?: '—' }}</td>
                                        <td class="py-3 px-3 text-ink-secondary">{{ $copy->quantity }}</td>
                                        <td class="py-3 px-3">
                                            @if($copy->status === 'available')
                                                <x-ui.badge tone="success" size="xs">{{ __('Disponível') }}</x-ui.badge>
                                            @elseif($copy->status === 'borrowed')
                                                <x-ui.badge tone="info" size="xs">{{ __('Emprestado') }}</x-ui.badge>
                                            @else
                                                <x-ui.badge tone="danger" size="xs">{{ __('Indisponível') }}</x-ui.badge>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>
        @endif
    @endif

    <!-- Network Readers Strip -->
    @if(empty($isShared) && isset($networkReaders) && $networkReaders->isNotEmpty())
        <x-ui.card class="space-y-3">
            <h2 class="text-base font-bold text-ink">{{ __('Na rede de leitores') }}</h2>
            <div class="flex flex-wrap gap-2.5">
                @foreach($networkReaders as $nr)
                    @php
                        $nrUser = $nr->user;
                        $nrStatusLabel = match($nr->status) {
                            'reading' => __('Lendo'),
                            'read' => __('Já leu'),
                            default => __('Quer ler'),
                        };
                    @endphp
                    <a href="{{ $nrUser->username ? route('profile.public', $nrUser->username) : '#' }}" class="flex items-center gap-2.5 pl-1.5 pr-3 py-1.5 rounded-full bg-surface-subtle border border-border-subtle hover:border-primary/40 transition">
                        @if($nrUser->avatar_url)
                            <img src="{{ $nrUser->avatar_url }}" alt="{{ $nrUser->name }}" class="w-7 h-7 rounded-full object-cover border border-border-subtle">
                        @else
                            <span class="w-7 h-7 rounded-full bg-primary/15 text-primary text-xs font-bold flex items-center justify-center">{{ strtoupper(mb_substr($nrUser->name, 0, 1)) }}</span>
                        @endif
                        <span class="text-xs font-semibold text-ink">{{ $nrUser->name }}</span>
                        <x-ui.badge tone="neutral" size="xs">{{ $nrStatusLabel }}</x-ui.badge>
                    </a>
                @endforeach
            </div>
        </x-ui.card>
    @endif

    <!-- Borrowable Copies From Other Public Libraries in the Network -->
    @if(empty($isShared) && isset($borrowablePublicCopies) && $borrowablePublicCopies->isNotEmpty())
        <x-ui.card class="space-y-3">
            <div>
                <h2 class="text-base font-bold text-ink">{{ __('Pedir emprestado na rede') }}</h2>
                <p class="text-xs text-ink-muted">{{ __('Estantes públicas que têm este livro disponível para empréstimo.') }}</p>
            </div>
            <div class="space-y-2">
                @foreach($borrowablePublicCopies as $bCopy)
                    @php $isPending = in_array((int) $bCopy->id, $viewerPendingCopyIds ?? [], true); @endphp
                    <div class="flex flex-wrap items-center justify-between gap-2.5 p-3 rounded-2xl bg-surface-subtle border border-border-subtle">
                        <div class="min-w-0">
                            <span class="block text-sm font-bold text-ink truncate">{{ $bCopy->library->name }}</span>
                            <span class="block text-xs text-ink-muted">{{ $bCopy->quantity }} {{ $bCopy->quantity === 1 ? __('exemplar disponível') : __('exemplares disponíveis') }}</span>
                        </div>
                        @if($isPending)
                            <x-ui.badge tone="warning" size="xs">{{ __('Pedido pendente') }}</x-ui.badge>
                        @else
                            <form action="{{ route('borrow_requests.store') }}" method="POST">
                                @csrf
                                <input type="hidden" name="local_copy_id" value="{{ $bCopy->id }}">
                                <x-ui.button type="submit" variant="primary" size="xs">
                                    {{ __('Pedir emprestado') }}
                                </x-ui.button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    @endif

    <!-- Circulation History (collapsible so reviews stay accessible on mobile) -->
    @if($canStaff && $loans->isNotEmpty())
        <x-ui.accordion :title="__('Histórico de Empréstimos')" :subtitle="$loans->total() . ' ' . __('registro(s)')">
            <div class="space-y-3 pt-2">
                <div class="space-y-2 md:hidden">
                    @foreach($loans as $loan)
                        <div class="p-3 rounded-xl border border-border-subtle bg-surface-subtle text-xs space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <strong class="text-ink">{{ $loan->user->name }}</strong>
                                @if($loan->return_date)
                                    <x-ui.badge tone="success" size="xs">{{ __('Devolvido') }}</x-ui.badge>
                                @elseif($loan->isOverdue())
                                    <x-ui.badge tone="danger" size="xs">{{ __('Atrasado') }}</x-ui.badge>
                                @else
                                    <x-ui.badge tone="info" size="xs">{{ __('Emprestado') }}</x-ui.badge>
                                @endif
                            </div>
                            <p class="text-ink-muted">{{ $loan->loan_date->format('d/m/Y') }} → {{ $loan->due_date->format('d/m/Y') }}</p>
                        </div>
                    @endforeach
                </div>

                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-border-subtle text-ink-muted text-xs uppercase tracking-wider font-bold">
                                <th class="py-2.5 px-3">{{ __('Leitor') }}</th>
                                <th class="py-2.5 px-3">{{ __('Unidade') }}</th>
                                <th class="py-2.5 px-3">{{ __('Empréstimo') }}</th>
                                <th class="py-2.5 px-3">{{ __('Prazo') }}</th>
                                <th class="py-2.5 px-3">{{ __('Devolução') }}</th>
                                <th class="py-2.5 px-3">{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle/60 text-sm">
                            @foreach($loans as $loan)
                                <tr>
                                    <td class="py-2.5 px-3 font-medium text-ink">{{ $loan->user->name }}</td>
                                    <td class="py-2.5 px-3 text-xs text-ink-muted">{{ $loan->localCopy->library->name }}</td>
                                    <td class="py-2.5 px-3 text-xs text-ink-secondary">{{ $loan->loan_date->format('d/m/Y') }}</td>
                                    <td class="py-2.5 px-3 text-xs {{ $loan->isOverdue() ? 'text-red-600 font-bold' : 'text-ink-secondary' }}">{{ $loan->due_date->format('d/m/Y') }}</td>
                                    <td class="py-2.5 px-3 text-xs text-ink-muted">{{ $loan->return_date ? $loan->return_date->format('d/m/Y') : '—' }}</td>
                                    <td class="py-2.5 px-3">
                                        @if($loan->return_date)
                                            <x-ui.badge tone="success" size="xs">{{ __('Devolvido') }}</x-ui.badge>
                                        @elseif($loan->isOverdue())
                                            <x-ui.badge tone="danger" size="xs">{{ __('Atrasado') }}</x-ui.badge>
                                        @elseif($loan->isDueToday())
                                            <x-ui.badge tone="warning" size="xs">{{ __('Vence hoje') }}</x-ui.badge>
                                        @else
                                            <x-ui.badge tone="info" size="xs">{{ __('Emprestado') }}</x-ui.badge>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div>{{ $loans->links() }}</div>
            </div>
        </x-ui.accordion>
    @endif

    <!-- Reviews Section -->
    <div id="reviews-section" class="space-y-4">
        @if(empty($isShared) && !empty($canReview))
            <x-ui.card class="space-y-4">
                <h2 class="text-lg font-bold text-ink">{{ $userReview ? __('Editar Minha Avaliação') : __('Avaliar e Comentar') }}</h2>
                <form action="{{ route('catalog.reviews.store', $item->id) }}" method="POST" class="space-y-4">
                    @csrf
                    <x-ui.field :label="__('Sua Nota')">
                        <x-ui.star-rating :interactive="true" name="rating" :rating="$userReview?->rating ?? 5" size="lg" />
                    </x-ui.field>

                    <x-ui.field :label="__('Seu Comentário (opcional)')" for="comment" :hint="__('Máximo de 1000 caracteres.')">
                        <x-ui.textarea id="comment" name="comment" rows="3" maxlength="1000" :placeholder="__('O que achou deste livro?')">{{ $userReview ? $userReview->comment : '' }}</x-ui.textarea>
                    </x-ui.field>

                    <div class="flex justify-end">
                        <x-ui.button type="submit" variant="primary" size="sm">
                            {{ $userReview ? __('Atualizar Avaliação') : __('Enviar Avaliação') }}
                        </x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        @endif

        <x-ui.card class="space-y-5">
            <h2 class="text-lg font-bold text-ink">{{ __('Comentários e Críticas') }}</h2>

            @if($reviews->isEmpty())
                <p class="text-sm text-ink-muted text-center py-4">{{ __('Nenhuma crítica ou comentário para este livro ainda.') }}</p>
            @else
                <div class="divide-y divide-border-subtle/70">
                    @foreach($reviews as $review)
                        @php
                            $managedLib = $review->user->libraries->first(
                                fn ($l) => ($l->pivot->role ?? null) === 'manager' && in_array($l->id, $itemLibraryIds ?? [])
                            );
                            if (!$managedLib && isset($itemLibraries)) {
                                $managedLib = $itemLibraries->first(fn ($l) => (int) $l->owner_id === (int) $review->user_id);
                            }
                            $reviewLiked = empty($isShared) && $authUser ? $review->isLikedBy($authUser) : false;
                            $reviewLikesCount = $review->likes_count ?? $review->likes->count();
                            $reviewComments = $review->relationLoaded('comments') ? $review->comments : collect();
                        @endphp
                        <div class="py-4 first:pt-0 last:pb-0 space-y-3">
                            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                <div class="space-y-1.5 min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        @if(empty($isShared) && $review->user->username && !$review->user->isPlaceholderQuickReader())
                                            <a href="{{ route('profile.public', $review->user->username) }}" class="font-bold text-sm text-ink hover:text-primary">{{ $review->user->name }}</a>
                                        @else
                                            <span class="font-bold text-sm text-ink">{{ $review->user->name }}</span>
                                        @endif
                                        @if($managedLib)
                                            <x-ui.badge tone="primary" size="xs">{{ __('Gestor') }} · {{ $managedLib->name }}</x-ui.badge>
                                        @endif
                                        <x-ui.star-rating :rating="$review->rating" size="xs" />
                                    </div>
                                    <span class="block text-[11px] text-ink-muted">{{ $review->created_at->format('d/m/Y H:i') }}</span>
                                    @if($review->comment)
                                        <p class="text-sm text-ink-secondary italic leading-relaxed">"{{ $review->comment }}"</p>
                                    @else
                                        <p class="text-xs text-ink-muted italic">{{ __('Apenas nota atribuída, sem comentário.') }}</p>
                                    @endif
                                </div>

                                @if(empty($isShared) && ($authUser?->isCurator() || (Auth::check() && Auth::id() === $review->user_id)))
                                    <form action="{{ route('catalog.reviews.destroy', $review->id) }}" method="POST" onsubmit="return confirm('{{ __('Deseja realmente apagar esta avaliação?') }}')" class="flex-shrink-0">
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.button type="submit" variant="danger-outline" size="xs">{{ __('Apagar') }}</x-ui.button>
                                    </form>
                                @endif
                            </div>

                            @if(empty($isShared) && $authUser)
                                <div class="flex flex-wrap items-center gap-2">
                                    <form action="{{ route('reviews.like', $review->id) }}" method="POST" class="inline">
                                        @csrf
                                        <x-ui.button type="submit" :variant="$reviewLiked ? 'primary' : 'secondary'" size="xs">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="{{ $reviewLiked ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.8" class="w-3.5 h-3.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                                            </svg>
                                            {{ __('Curtir') }} ({{ $reviewLikesCount }})
                                        </x-ui.button>
                                    </form>
                                    <span class="text-xs text-ink-muted">{{ $review->comments_count ?? $reviewComments->count() }} {{ __('resposta(s)') }}</span>
                                </div>

                                @if($reviewComments->isNotEmpty())
                                    <div class="space-y-1.5 pl-3 border-l-2 border-border-subtle">
                                        @foreach($reviewComments as $reply)
                                            <div class="flex items-start justify-between gap-2 text-xs bg-surface-subtle rounded-xl px-3 py-2 border border-border-subtle/60">
                                                <p class="min-w-0">
                                                    <strong class="text-ink">{{ $reply->user->name }}:</strong>
                                                    <span class="text-ink-secondary">{{ $reply->body }}</span>
                                                </p>
                                                @if((int) $reply->user_id === (int) $authUser->id || (int) $review->user_id === (int) $authUser->id || $authUser->isCurator())
                                                    <form action="{{ route('reviews.comments.destroy', $reply->id) }}" method="POST" class="flex-shrink-0">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-[11px] font-semibold text-red-600 hover:underline cursor-pointer">{{ __('Apagar') }}</button>
                                                    </form>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                <form action="{{ route('reviews.comments.store', $review->id) }}" method="POST" class="flex gap-2">
                                    @csrf
                                    <x-ui.input type="text" name="body" required maxlength="600" :placeholder="__('Responder a esta avaliação...')" class="py-2 text-xs" />
                                    <x-ui.button type="submit" variant="secondary" size="xs">{{ __('Enviar') }}</x-ui.button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div class="pt-3 border-t border-border-subtle">
                    {{ $reviews->links() }}
                </div>
            @endif
        </x-ui.card>
    </div>
</div>

<!-- COinS & JSON-LD metadata for Zotero -->
<span class="Z3988" title="ctx_ver=Z39.88-2004&amp;rft_val_fmt=info%3Aofi%2Ffmt%3Akev%3Amtx%3Abook&amp;rft.genre=book&amp;rft.btitle={{ urlencode($item->title) }}&amp;rft.author={{ urlencode($dublinCore['creator']) }}&amp;rft.pub={{ urlencode($dublinCore['publisher']) }}&amp;rft.date={{ urlencode($dublinCore['date']) }}&amp;rft.isbn={{ urlencode($item->isbn) }}"></span>
@php
    $jsonLd = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Book',
        'name' => $item->title,
        'description' => $synopsis,
        'author' => ['@type' => 'Person', 'name' => $dublinCore['creator']],
        'publisher' => ['@type' => 'Organization', 'name' => $dublinCore['publisher']],
        'datePublished' => (string) $dublinCore['date'],
        'isbn' => $item->isbn ?: null,
        'url' => $canonicalUrl,
        'image' => $ogImageMeta['url'] ?? null,
    ], fn ($v) => $v !== null);
@endphp
<script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_HEX_TAG) !!}</script>

@include('partials.share-modal', [
    'defaultShareHeading' => __('Compartilhar Obra'),
    'defaultShareTitle' => $item->title,
    'defaultShareText' => $shareText,
    'defaultShareUrl' => $shortUrl,
    'defaultShareLinks' => $shareLinks,
])

@if(empty($isShared) && !empty($removableCopies))
    @include('partials.remove-from-catalog-modal')
@endif
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const btnToggleSynopsis = document.getElementById('btn-toggle-synopsis');
        const synopsisTruncated = document.getElementById('synopsis-truncated');
        const synopsisFull = document.getElementById('synopsis-full');

        if (btnToggleSynopsis && synopsisTruncated && synopsisFull) {
            btnToggleSynopsis.addEventListener('click', function () {
                const isHidden = synopsisFull.classList.contains('hidden');
                synopsisFull.classList.toggle('hidden', !isHidden);
                synopsisTruncated.classList.toggle('hidden', isHidden);
                btnToggleSynopsis.textContent = isHidden ? @json(__('Mostrar menos')) : @json(__('Mostrar mais'));
            });
        }

        const btnToggleTags = document.getElementById('btn-toggle-tags');
        const extraTags = document.querySelectorAll('.extra-tag');
        if (btnToggleTags && extraTags.length > 0) {
            btnToggleTags.addEventListener('click', function () {
                const isHidden = extraTags[0].classList.contains('hidden');
                extraTags.forEach((tag) => tag.classList.toggle('hidden', !isHidden));
                btnToggleTags.textContent = isHidden ? @json(__('Ver menos')) : (@json(__('Ver mais')) + ' (+' + extraTags.length + ')');
            });
        }
    });
</script>
@endsection
