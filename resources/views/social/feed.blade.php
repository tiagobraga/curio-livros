@extends('layouts.app')

@section('title', __('Rede de Leitores'))

@section('content')
<div class="max-w-3xl mx-auto space-y-5">
    <x-ui.page-header
        :title="__('Rede de Leitores')"
        :subtitle="__('Acompanhe o que seus amigos estão lendo, avaliando e colocando na estante.')"
    >
        <x-slot:actions>
            <x-ui.button variant="primary" size="sm" :href="route('readings.create')">
                + {{ __('Registrar leitura') }}
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Network Section Switcher -->
    <x-ui.filter-pills>
        <a href="{{ route('feed.index') }}" class="px-4 py-2 rounded-full text-xs font-semibold border whitespace-nowrap bg-primary text-white border-primary">{{ __('Feed') }}</a>
        <a href="{{ route('explore.index') }}" class="px-4 py-2 rounded-full text-xs font-semibold border whitespace-nowrap bg-surface text-ink-secondary border-border-subtle hover:border-border-strong">{{ __('Explorar') }}</a>
        <a href="{{ route('clubs.index') }}" class="px-4 py-2 rounded-full text-xs font-semibold border whitespace-nowrap bg-surface text-ink-secondary border-border-subtle hover:border-border-strong">{{ __('Clubes de Leitura') }}</a>
        <a href="{{ route('borrow_requests.index') }}" class="px-4 py-2 rounded-full text-xs font-semibold border whitespace-nowrap bg-surface text-ink-secondary border-border-subtle hover:border-border-strong">{{ __('Pedidos') }}</a>
    </x-ui.filter-pills>

    <!-- Scope Tabs -->
    <div class="grid grid-cols-2 gap-1.5 p-1 bg-surface-muted border border-border-subtle rounded-2xl">
        <a href="{{ route('feed.index', ['scope' => 'following']) }}"
           class="text-center text-xs sm:text-sm font-bold py-2 px-3 rounded-xl transition {{ $scope === 'following' ? 'bg-surface text-primary shadow-xs border border-border-subtle' : 'text-ink-secondary hover:text-ink' }}">
            {{ __('Seguindo') }} ({{ $followingCount }})
        </a>
        <a href="{{ route('feed.index', ['scope' => 'community']) }}"
           class="text-center text-xs sm:text-sm font-bold py-2 px-3 rounded-xl transition {{ $scope === 'community' ? 'bg-surface text-primary shadow-xs border border-border-subtle' : 'text-ink-secondary hover:text-ink' }}">
            {{ __('Comunidade') }}
        </a>
    </div>

    @if($scope === 'following' && $followingCount === 0 && $suggestedReaders->isNotEmpty())
        <x-ui.card class="space-y-4">
            <div>
                <h2 class="text-base font-bold text-ink">{{ __('Comece seguindo outros leitores') }}</h2>
                <p class="text-xs text-ink-muted mt-0.5">{{ __('Siga amigos ou explore a comunidade para encher seu feed com dicas de leitura.') }}</p>
            </div>
            <div class="space-y-2.5">
                @foreach($suggestedReaders as $person)
                    <div class="flex items-center justify-between gap-3 p-2.5 rounded-2xl bg-surface-subtle border border-border-subtle">
                        <a href="{{ route('profile.public', $person->username) }}" class="flex items-center gap-2.5 min-w-0">
                            @if($person->avatar_url)
                                <img src="{{ $person->avatar_url }}" alt="{{ $person->name }}" class="w-9 h-9 rounded-full object-cover flex-shrink-0 border border-border-subtle">
                            @else
                                <span class="w-9 h-9 rounded-full bg-primary/15 text-primary font-bold text-xs flex items-center justify-center flex-shrink-0">{{ strtoupper(mb_substr($person->name, 0, 1)) }}</span>
                            @endif
                            <div class="min-w-0">
                                <span class="block text-sm font-bold text-ink truncate">{{ $person->name }}</span>
                                <span class="block text-[11px] text-ink-muted truncate">{{ '@' . $person->username }}</span>
                            </div>
                        </a>
                        <form action="{{ route('follow.toggle', $person->id) }}" method="POST">
                            @csrf
                            <x-ui.button type="submit" variant="primary" size="xs">{{ __('Seguir') }}</x-ui.button>
                        </form>
                    </div>
                @endforeach
            </div>
            <div class="pt-1">
                <a href="{{ route('feed.index', ['scope' => 'community']) }}" class="text-xs font-semibold text-primary hover:underline">
                    {{ __('Ver novidades da comunidade') }} →
                </a>
            </div>
        </x-ui.card>
    @endif

    @if($feedItems->isEmpty())
        <x-ui.empty-state
            :title="__('Nenhuma atividade por aqui ainda')"
            :description="__('Registre uma leitura ou siga mais leitores para ver novidades.')"
        >
            <x-slot:actions>
                <x-ui.button variant="primary" size="sm" :href="route('readings.create')">+ {{ __('Registrar leitura') }}</x-ui.button>
                <x-ui.button variant="secondary" size="sm" :href="route('explore.index')">{{ __('Explorar rede') }}</x-ui.button>
            </x-slot:actions>
        </x-ui.empty-state>
    @else
        <div class="space-y-4">
            @foreach($feedItems as $entry)
                @php
                    $actor = $entry->user;
                    $book = $entry->book;
                    $meta = $book->metadata ?? [];
                    $cover = $meta['cover_url'] ?? null;
                    $author = $meta['author'] ?? '';
                @endphp
                <x-ui.card class="space-y-3.5">
                    <!-- Actor header -->
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <a href="{{ $actor->username ? route('profile.public', $actor->username) : '#' }}" class="flex-shrink-0">
                                @if($actor->avatar_url)
                                    <img src="{{ $actor->avatar_url }}" alt="{{ $actor->name }}" class="w-9 h-9 rounded-full object-cover border border-border-subtle">
                                @else
                                    <span class="w-9 h-9 rounded-full bg-primary/15 text-primary font-bold text-xs flex items-center justify-center">{{ strtoupper(mb_substr($actor->name, 0, 1)) }}</span>
                                @endif
                            </a>
                            <div class="min-w-0">
                                <p class="text-xs sm:text-sm text-ink-secondary leading-snug">
                                    <a href="{{ $actor->username ? route('profile.public', $actor->username) : '#' }}" class="font-bold text-ink hover:text-primary">{{ $actor->name }}</a>
                                    @if($entry->type === 'review')
                                        {{ __('avaliou um livro') }}
                                    @elseif($entry->type === 'reading')
                                        @if($entry->reading->status === 'reading')
                                            {{ __('está lendo') }}
                                        @elseif($entry->reading->status === 'read')
                                            {{ __('terminou de ler') }}
                                        @else
                                            {{ __('quer ler') }}
                                        @endif
                                    @else
                                        {{ __('adicionou à estante') }}
                                    @endif
                                </p>
                                <span class="text-[11px] text-ink-muted">{{ $entry->timestamp?->diffForHumans() }}</span>
                            </div>
                        </div>

                        @if($entry->type === 'reading' && $entry->source_label)
                            <x-ui.badge tone="info" size="xs">{{ $entry->source_label }}</x-ui.badge>
                        @elseif($entry->type === 'shelf_add')
                            <x-ui.badge tone="success" size="xs">{{ __('Na estante') }}</x-ui.badge>
                        @endif
                    </div>

                    <!-- Book Snippet -->
                    <a href="{{ route('catalog.show', $book->id) }}" class="flex gap-3.5 p-3 rounded-2xl bg-surface-subtle border border-border-subtle hover:border-primary/40 transition">
                        <x-ui.book-cover :src="$cover" :alt="$book->title" size="sm" />
                        <div class="min-w-0 flex-1 space-y-1">
                            <h3 class="font-bold text-sm text-ink line-clamp-2 leading-snug">{{ $book->title }}</h3>
                            @if($author)
                                <p class="text-xs text-ink-muted truncate">{{ $author }}</p>
                            @endif
                            @if($entry->review)
                                <x-ui.star-rating :rating="$entry->review->rating" size="xs" />
                            @elseif($entry->library)
                                <p class="text-[11px] font-semibold text-primary">{{ $entry->library->name }}</p>
                            @endif
                        </div>
                    </a>

                    @if($entry->type === 'review' && $entry->review)
                        @php
                            $review = $entry->review;
                            $isLiked = $review->isLikedBy(Auth::user());
                            $likesCount = $review->likes_count ?? $review->likes->count();
                        @endphp
                        @if($review->comment)
                            <p class="text-sm text-ink-secondary italic leading-relaxed">"{{ $review->comment }}"</p>
                        @endif

                        <!-- Social Actions -->
                        <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-border-subtle/70">
                            <form action="{{ route('reviews.like', $review->id) }}" method="POST" class="inline">
                                @csrf
                                <x-ui.button type="submit" :variant="$isLiked ? 'primary' : 'secondary'" size="xs">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="{{ $isLiked ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.8" class="w-3.5 h-3.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                                    </svg>
                                    {{ __('Curtir') }} ({{ $likesCount }})
                                </x-ui.button>
                            </form>
                            <a href="{{ route('catalog.show', $book->id) }}#reviews-section" class="text-xs font-semibold text-ink-muted hover:text-primary px-2">
                                {{ $review->comments_count ?? $review->comments->count() }} {{ __('resposta(s)') }}
                            </a>
                        </div>

                        @if($review->comments->isNotEmpty())
                            <div class="space-y-1.5 pt-1">
                                @foreach($review->comments->take(2) as $c)
                                    <div class="text-xs bg-surface-subtle rounded-xl px-3 py-2 border border-border-subtle/60">
                                        <strong class="text-ink">{{ $c->user->name }}:</strong>
                                        <span class="text-ink-secondary">{{ $c->body }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <form action="{{ route('reviews.comments.store', $review->id) }}" method="POST" class="flex gap-2">
                            @csrf
                            <x-ui.input type="text" name="body" required maxlength="600" :placeholder="__('Responder a esta avaliação...')" class="py-2 text-xs" />
                            <x-ui.button type="submit" variant="secondary" size="xs">{{ __('Enviar') }}</x-ui.button>
                        </form>
                    @elseif($entry->type === 'shelf_add' && $entry->copy && $entry->library && !Auth::user()->isAttendantOf($entry->library->id))
                        <div class="pt-2 border-t border-border-subtle/70 flex justify-end">
                            <form action="{{ route('borrow_requests.store') }}" method="POST" class="inline">
                                @csrf
                                <input type="hidden" name="local_copy_id" value="{{ $entry->copy->id }}">
                                <x-ui.button type="submit" variant="secondary" size="xs">
                                    {{ __('Pedir emprestado') }}
                                </x-ui.button>
                            </form>
                        </div>
                    @endif
                </x-ui.card>
            @endforeach
        </div>
    @endif
</div>
@endsection
