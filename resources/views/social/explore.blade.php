@extends('layouts.app')

@section('title', __('Explorar Rede'))

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <x-ui.page-header
        :title="__('Explorar Rede')"
        :subtitle="__('Descubra livros em alta, leitores com gostos parecidos e clubes de leitura abertos.')"
    />

    <x-ui.filter-pills>
        <a href="{{ route('feed.index') }}" class="px-4 py-2 rounded-full text-xs font-semibold border whitespace-nowrap bg-surface text-ink-secondary border-border-subtle hover:border-border-strong">{{ __('Feed') }}</a>
        <a href="{{ route('explore.index') }}" class="px-4 py-2 rounded-full text-xs font-semibold border whitespace-nowrap bg-primary text-white border-primary">{{ __('Explorar') }}</a>
        <a href="{{ route('clubs.index') }}" class="px-4 py-2 rounded-full text-xs font-semibold border whitespace-nowrap bg-surface text-ink-secondary border-border-subtle hover:border-border-strong">{{ __('Clubes de Leitura') }}</a>
        <a href="{{ route('borrow_requests.index') }}" class="px-4 py-2 rounded-full text-xs font-semibold border whitespace-nowrap bg-surface text-ink-secondary border-border-subtle hover:border-border-strong">{{ __('Pedidos') }}</a>
    </x-ui.filter-pills>

    <!-- Search -->
    <form action="{{ route('explore.index') }}" method="GET" class="flex gap-2">
        <div class="relative flex-1">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4 text-ink-muted absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none">
                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
            </svg>
            <x-ui.input type="text" name="q" value="{{ $q }}" :placeholder="__('Buscar livros, autores ou @leitores...')" class="bg-surface pl-10" />
        </div>
        <x-ui.button type="submit" variant="primary" size="md">{{ __('Buscar') }}</x-ui.button>
        @if($q !== '')
            <x-ui.button variant="ghost" size="md" :href="route('explore.index')">{{ __('Limpar') }}</x-ui.button>
        @endif
    </form>

    @if($q !== '')
        <div class="space-y-5">
            @if($matchingReaders->isNotEmpty())
                <x-ui.card class="space-y-3">
                    <h2 class="text-base font-bold text-ink">{{ __('Leitores encontrados') }}</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach($matchingReaders as $person)
                            @php $isFollowing = in_array((int) $person->id, $followingIds, true); @endphp
                            <div class="flex items-center justify-between gap-3 p-3 rounded-2xl bg-surface-subtle border border-border-subtle">
                                <a href="{{ route('profile.public', $person->username) }}" class="flex items-center gap-2.5 min-w-0">
                                    @if($person->avatar_url)
                                        <img src="{{ $person->avatar_url }}" alt="{{ $person->name }}" class="w-10 h-10 rounded-full object-cover flex-shrink-0">
                                    @else
                                        <span class="w-10 h-10 rounded-full bg-primary/15 text-primary font-bold text-sm flex items-center justify-center flex-shrink-0">{{ strtoupper(mb_substr($person->name, 0, 1)) }}</span>
                                    @endif
                                    <div class="min-w-0">
                                        <span class="block text-sm font-bold text-ink truncate">{{ $person->name }}</span>
                                        <span class="block text-xs text-ink-muted truncate">{{ '@' . $person->username }}</span>
                                    </div>
                                </a>
                                <form action="{{ route('follow.toggle', $person->id) }}" method="POST">
                                    @csrf
                                    <x-ui.button type="submit" :variant="$isFollowing ? 'secondary' : 'primary'" size="xs">
                                        {{ $isFollowing ? __('Seguindo') : __('Seguir') }}
                                    </x-ui.button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>
            @endif

            @if($matchingBooks->isNotEmpty())
                <x-ui.card class="space-y-3">
                    <h2 class="text-base font-bold text-ink">{{ __('Livros encontrados') }}</h2>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
                        @foreach($matchingBooks as $book)
                            @php $meta = $book->metadata ?? []; @endphp
                            <a href="{{ route('catalog.show', $book->id) }}" class="group space-y-1.5">
                                <x-ui.book-cover :src="$meta['cover_url'] ?? null" :alt="$book->title" size="full" />
                                <h3 class="text-xs font-bold text-ink group-hover:text-primary line-clamp-2 leading-snug">{{ $book->title }}</h3>
                                <p class="text-[11px] text-ink-muted truncate">{{ $meta['author'] ?? '' }}</p>
                            </a>
                        @endforeach
                    </div>
                </x-ui.card>
            @endif

            @if($matchingBooks->isEmpty() && $matchingReaders->isEmpty())
                <x-ui.empty-state :title="__('Nenhum resultado encontrado')" :description="__('Tente outro termo de busca.')" />
            @endif
        </div>
    @endif

    <!-- Trending Books -->
    <x-ui.card class="space-y-4">
        <h2 class="text-lg font-bold text-ink">{{ __('Em alta na rede') }}</h2>
        @if($trendingBooks->isEmpty())
            <p class="text-sm text-ink-muted">{{ __('Ainda não há livros registrados.') }}</p>
        @else
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
                @foreach($trendingBooks as $book)
                    @php $meta = $book->metadata ?? []; @endphp
                    <a href="{{ route('catalog.show', $book->id) }}" class="group space-y-1.5">
                        <x-ui.book-cover :src="$meta['cover_url'] ?? null" :alt="$book->title" size="full" />
                        <h3 class="text-xs sm:text-sm font-bold text-ink group-hover:text-primary line-clamp-2 leading-snug">{{ $book->title }}</h3>
                        <p class="text-[11px] text-ink-muted truncate">{{ $meta['author'] ?? '' }}</p>
                        <div class="flex items-center gap-2 text-[11px] text-ink-muted">
                            @if($book->reviews_avg_rating)
                                <span class="text-amber-500 font-bold">★ {{ number_format($book->reviews_avg_rating, 1) }}</span>
                            @endif
                            <span>{{ $book->readings_count }} {{ __('leitores') }}</span>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </x-ui.card>

    <!-- Suggested Readers -->
    @if($suggestedReaders->isNotEmpty())
        <x-ui.card class="space-y-4">
            <h2 class="text-lg font-bold text-ink">{{ __('Leitores para seguir') }}</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach($suggestedReaders as $person)
                    <div class="flex items-center justify-between gap-3 p-3 rounded-2xl bg-surface-subtle border border-border-subtle">
                        <a href="{{ route('profile.public', $person->username) }}" class="flex items-center gap-3 min-w-0">
                            @if($person->avatar_url)
                                <img src="{{ $person->avatar_url }}" alt="{{ $person->name }}" class="w-10 h-10 rounded-full object-cover flex-shrink-0">
                            @else
                                <span class="w-10 h-10 rounded-full bg-primary/15 text-primary font-bold text-sm flex items-center justify-center flex-shrink-0">{{ strtoupper(mb_substr($person->name, 0, 1)) }}</span>
                            @endif
                            <div class="min-w-0">
                                <span class="block text-sm font-bold text-ink truncate">{{ $person->name }}</span>
                                <span class="block text-xs text-ink-muted truncate">{{ '@' . $person->username }} · {{ $person->readings_count }} {{ __('leituras') }}</span>
                            </div>
                        </a>
                        <form action="{{ route('follow.toggle', $person->id) }}" method="POST">
                            @csrf
                            <x-ui.button type="submit" variant="primary" size="xs">{{ __('Seguir') }}</x-ui.button>
                        </form>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    @endif

    <!-- Open Reading Clubs -->
    @if($publicClubs->isNotEmpty())
        <x-ui.card class="space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-lg font-bold text-ink">{{ __('Clubes de leitura abertos') }}</h2>
                <a href="{{ route('clubs.index') }}" class="text-xs font-semibold text-primary hover:underline">{{ __('Ver todos') }} →</a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($publicClubs as $club)
                    <a href="{{ route('clubs.show', $club->slug) }}" class="p-4 rounded-2xl bg-surface-subtle border border-border-subtle hover:border-primary/40 transition space-y-2 block">
                        <h3 class="font-bold text-sm text-ink">{{ $club->name }}</h3>
                        <p class="text-xs text-ink-muted line-clamp-2">{{ $club->description ?: __('Sem descrição.') }}</p>
                        <div class="flex items-center justify-between text-[11px] text-ink-muted pt-1">
                            <span>{{ $club->members_count }} {{ __('membro(s)') }}</span>
                            @if($club->currentBook)
                                <span class="text-primary font-semibold truncate max-w-[140px]">{{ $club->currentBook->title }}</span>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </x-ui.card>
    @endif
</div>
@endsection
