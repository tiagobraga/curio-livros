@extends(Auth::check() ? 'layouts.app' : 'layouts.shared')

@section('title', $profileUser->name . ' (@' . $profileUser->username . ')')

@section('head')
    <meta property="og:title" content="{{ $profileUser->name }} (@{{ $profileUser->username }}) — Biblió" />
    <meta property="og:description" content="{{ $profileUser->reading_bio ?: __('Confira as leituras e recomendações de :name no Biblió.', ['name' => $profileUser->name]) }}" />
    <meta property="og:type" content="profile" />
    <meta property="og:url" content="{{ $profileUrl }}" />
    @if($profileUser->avatar_url)
        <meta property="og:image" content="{{ url($profileUser->avatar_url) }}" />
    @endif
@endsection

@section('content')
@php
    $authUser = Auth::user();
    $initials = strtoupper(mb_substr(trim($profileUser->name), 0, 1));
    $visibilityLabel = match($profileUser->profile_visibility) {
        'followers' => __('Só seguidores'),
        'private' => __('Privado'),
        default => __('Público'),
    };
    $visibilityTone = match($profileUser->profile_visibility) {
        'followers' => 'warning',
        'private' => 'neutral',
        default => 'success',
    };
@endphp

<div class="max-w-4xl mx-auto space-y-5">
    <!-- Profile Hero Card -->
    <x-ui.card padding="lg" class="space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
            <div class="flex items-start gap-4 min-w-0">
                @if($profileUser->avatar_url)
                    <img src="{{ $profileUser->avatar_url }}" alt="{{ $profileUser->name }}" class="w-16 h-16 sm:w-20 sm:h-20 rounded-full object-cover border-2 border-primary/20 flex-shrink-0 shadow-xs">
                @else
                    <span class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-primary text-white text-2xl sm:text-3xl font-extrabold flex items-center justify-center flex-shrink-0 shadow-xs">
                        {{ $initials }}
                    </span>
                @endif

                <div class="min-w-0 space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl sm:text-2xl font-extrabold text-ink leading-tight">{{ $profileUser->name }}</h1>
                        <x-ui.badge :tone="$visibilityTone" size="xs">{{ $visibilityLabel }}</x-ui.badge>
                    </div>
                    <p class="text-sm font-semibold text-primary">{{ '@' . $profileUser->username }}</p>
                    @if($profileUser->reading_bio)
                        <p class="text-sm text-ink-secondary leading-relaxed pt-1 max-w-xl">{{ $profileUser->reading_bio }}</p>
                    @endif
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-wrap items-center gap-2 flex-shrink-0">
                @if($isOwner)
                    <x-ui.button variant="secondary" size="sm" :href="route('profile.edit')">
                        {{ __('Editar perfil') }}
                    </x-ui.button>
                @elseif($authUser)
                    <form action="{{ route('follow.toggle', $profileUser->id) }}" method="POST">
                        @csrf
                        <x-ui.button type="submit" :variant="$isFollowing ? 'secondary' : 'primary'" size="sm">
                            {{ $isFollowing ? __('Seguindo') : __('Seguir') }}
                        </x-ui.button>
                    </form>
                @else
                    <x-ui.button variant="primary" size="sm" :href="route('login')">
                        {{ __('Entrar para seguir') }}
                    </x-ui.button>
                @endif

                <x-ui.button variant="subtle" size="sm"
                    onclick="openBiblioShareFromElement(this)"
                    data-share-heading="{{ __('Compartilhar Perfil') }}"
                    data-share-title="{{ $profileUser->name }}"
                    data-share-text="{{ $shareText }}"
                    data-share-url="{{ $profileUrl }}">
                    {{ __('Compartilhar') }}
                </x-ui.button>
            </div>
        </div>

        <!-- Counters -->
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5 pt-4 border-t border-border-subtle">
            @if($canViewContent)
                <a href="{{ route('profile.followers', $profileUser->username) }}" class="p-2.5 rounded-2xl bg-surface-subtle border border-border-subtle hover:border-primary/40 transition text-center">
                    <span class="block text-lg font-extrabold text-ink leading-tight">{{ $followersCount }}</span>
                    <span class="block text-[11px] font-semibold text-ink-muted">{{ __('Seguidores') }}</span>
                </a>
                <a href="{{ route('profile.following', $profileUser->username) }}" class="p-2.5 rounded-2xl bg-surface-subtle border border-border-subtle hover:border-primary/40 transition text-center">
                    <span class="block text-lg font-extrabold text-ink leading-tight">{{ $followingCount }}</span>
                    <span class="block text-[11px] font-semibold text-ink-muted">{{ __('Seguindo') }}</span>
                </a>
            @else
                <div class="p-2.5 rounded-2xl bg-surface-subtle border border-border-subtle text-center">
                    <span class="block text-lg font-extrabold text-ink leading-tight">{{ $followersCount }}</span>
                    <span class="block text-[11px] font-semibold text-ink-muted">{{ __('Seguidores') }}</span>
                </div>
                <div class="p-2.5 rounded-2xl bg-surface-subtle border border-border-subtle text-center">
                    <span class="block text-lg font-extrabold text-ink leading-tight">{{ $followingCount }}</span>
                    <span class="block text-[11px] font-semibold text-ink-muted">{{ __('Seguindo') }}</span>
                </div>
            @endif

            <div class="p-2.5 rounded-2xl bg-surface-subtle border border-border-subtle text-center">
                <span class="block text-lg font-extrabold text-ink leading-tight">{{ $readingsCount }}</span>
                <span class="block text-[11px] font-semibold text-ink-muted">{{ __('Leituras') }}</span>
            </div>
            <div class="p-2.5 rounded-2xl bg-surface-subtle border border-border-subtle text-center">
                <span class="block text-lg font-extrabold text-ink leading-tight">{{ $shelfCount }}</span>
                <span class="block text-[11px] font-semibold text-ink-muted">{{ __('Na estante') }}</span>
            </div>
            <div class="p-2.5 rounded-2xl bg-surface-subtle border border-border-subtle text-center col-span-2 sm:col-span-1">
                <span class="block text-lg font-extrabold text-ink leading-tight">{{ $reviewsCount }}</span>
                <span class="block text-[11px] font-semibold text-ink-muted">{{ __('Resenhas') }}</span>
            </div>
        </div>
    </x-ui.card>

    @if(!$canViewContent)
        <x-ui.empty-state
            :title="$profileUser->profile_visibility === 'followers' ? __('Este perfil é visível apenas para seguidores') : __('Este perfil é privado')"
            :description="$profileUser->profile_visibility === 'followers'
                ? __('Siga este leitor para acompanhar suas leituras, estante e resenhas.')
                : __('O leitor optou por manter suas atividades privadas por enquanto.')"
        >
            <x-slot:icon>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="w-7 h-7">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                </svg>
            </x-slot:icon>
            @if($profileUser->profile_visibility === 'followers' && !$isOwner)
                <x-slot:actions>
                    @if($authUser)
                        <form action="{{ route('follow.toggle', $profileUser->id) }}" method="POST">
                            @csrf
                            <x-ui.button type="submit" variant="primary" size="sm">{{ __('Seguir') }}</x-ui.button>
                        </form>
                    @else
                        <x-ui.button variant="primary" size="sm" :href="route('login')">{{ __('Entrar para seguir') }}</x-ui.button>
                    @endif
                </x-slot:actions>
            @endif
        </x-ui.empty-state>
    @else
        <!-- Tabs -->
        <div class="grid grid-cols-3 gap-1.5 p-1 bg-surface-muted border border-border-subtle rounded-2xl">
            <a href="{{ route('profile.public', ['username' => $profileUser->username, 'tab' => 'readings']) }}"
               class="text-center text-xs sm:text-sm font-bold py-2 px-2 rounded-xl transition {{ $tab === 'readings' ? 'bg-surface text-primary shadow-xs border border-border-subtle' : 'text-ink-secondary hover:text-ink' }}">
                {{ __('Leituras') }} ({{ $readingsCount }})
            </a>
            <a href="{{ route('profile.public', ['username' => $profileUser->username, 'tab' => 'shelf']) }}"
               class="text-center text-xs sm:text-sm font-bold py-2 px-2 rounded-xl transition {{ $tab === 'shelf' ? 'bg-surface text-primary shadow-xs border border-border-subtle' : 'text-ink-secondary hover:text-ink' }}">
                {{ __('Estante') }} ({{ $shelfCount }})
            </a>
            <a href="{{ route('profile.public', ['username' => $profileUser->username, 'tab' => 'reviews']) }}"
               class="text-center text-xs sm:text-sm font-bold py-2 px-2 rounded-xl transition {{ $tab === 'reviews' ? 'bg-surface text-primary shadow-xs border border-border-subtle' : 'text-ink-secondary hover:text-ink' }}">
                {{ __('Resenhas') }} ({{ $reviewsCount }})
            </a>
        </div>

        @if($tab === 'readings')
            @php
                $statusSections = [
                    \App\Models\UserReading::STATUS_READING => __('Lendo agora'),
                    \App\Models\UserReading::STATUS_READ => __('Já li'),
                    \App\Models\UserReading::STATUS_WANT_TO_READ => __('Quero ler'),
                ];
            @endphp

            @if($readingsCount === 0)
                <x-ui.empty-state
                    :title="__('Nenhuma leitura registrada ainda')"
                    :description="$isOwner ? __('Registre livros lidos, emprestados ou digitais para mostrar aqui.') : __('Este leitor ainda não adicionou leituras ao perfil.')"
                >
                    @if($isOwner)
                        <x-slot:actions>
                            <x-ui.button variant="primary" size="sm" :href="route('readings.create')">+ {{ __('Registrar leitura') }}</x-ui.button>
                        </x-slot:actions>
                    @endif
                </x-ui.empty-state>
            @else
                <div class="space-y-5">
                    @foreach($statusSections as $statusKey => $sectionTitle)
                        @php $itemsInStatus = $groupedReadings[$statusKey] ?? collect(); @endphp
                        @if($itemsInStatus->isNotEmpty())
                            <x-ui.card class="space-y-4">
                                <div class="flex items-center justify-between gap-2">
                                    <h2 class="text-base sm:text-lg font-bold text-ink">{{ $sectionTitle }}</h2>
                                    <x-ui.badge tone="neutral" size="xs">{{ $itemsInStatus->count() }}</x-ui.badge>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    @foreach($itemsInStatus as $reading)
                                        @php
                                            $book = $reading->centralItem;
                                            $meta = $book->metadata ?? [];
                                            $bookUrl = $authUser ? route('catalog.show', $book->id) : ($book->share_code ? route('catalog.shared', $book->share_code) : '#');
                                        @endphp
                                        <a href="{{ $bookUrl }}" class="flex gap-3 p-3 rounded-2xl bg-surface-subtle border border-border-subtle hover:border-primary/40 transition">
                                            <x-ui.book-cover :src="$meta['cover_url'] ?? null" :alt="$book->title" size="sm" />
                                            <div class="min-w-0 flex-1 space-y-1">
                                                <h3 class="text-sm font-bold text-ink line-clamp-2 leading-snug">{{ $book->title }}</h3>
                                                @if(!empty($meta['author']))
                                                    <p class="text-xs text-ink-muted truncate">{{ $meta['author'] }}</p>
                                                @endif
                                                @if($reading->sourceLabel())
                                                    <x-ui.badge tone="info" size="xs">{{ $reading->sourceLabel() }}</x-ui.badge>
                                                @endif
                                                @if($isOwner && $reading->source_note)
                                                    <p class="text-[11px] text-ink-muted italic truncate">{{ __('Nota privada:') }} {{ $reading->source_note }}</p>
                                                @endif
                                            </div>
                                        </a>
                                    @endforeach
                                </div>
                            </x-ui.card>
                        @endif
                    @endforeach
                </div>
            @endif
        @elseif($tab === 'shelf')
            @if($shelfCopies->isEmpty())
                <x-ui.empty-state
                    :title="__('Nenhum livro disponível na estante pública')"
                    :description="__('Quando este leitor disponibilizar livros em uma biblioteca pública, eles aparecerão aqui para empréstimo.')"
                />
            @else
                <div class="space-y-4">
                    @if($publicLibraries->isNotEmpty())
                        <div class="flex flex-wrap items-center gap-2">
                            @foreach($publicLibraries as $lib)
                                <x-ui.button variant="subtle" size="xs" :href="route('catalog.shared', $lib->share_code)">
                                    {{ $lib->name }} →
                                </x-ui.button>
                            @endforeach
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        @foreach($shelfCopies as $copy)
                            @php
                                $book = $copy->centralItem;
                                $meta = $book->metadata ?? [];
                                $bookUrl = $authUser ? route('catalog.show', $book->id) : ($book->share_code ? route('catalog.shared', ['code' => $book->share_code, 'lib' => $copy->library->share_code]) : '#');
                                $isPending = in_array((int) $copy->id, $viewerPendingCopyIds, true);
                                $canRequest = !$isOwner && $authUser && !$authUser->isAttendantOf($copy->library_id);
                            @endphp
                            <x-ui.card padding="sm" class="flex flex-col justify-between gap-3">
                                <a href="{{ $bookUrl }}" class="flex gap-3 min-w-0">
                                    <x-ui.book-cover :src="$meta['cover_url'] ?? null" :alt="$book->title" size="sm" />
                                    <div class="min-w-0 flex-1 space-y-1">
                                        <h3 class="text-sm font-bold text-ink line-clamp-2 leading-snug">{{ $book->title }}</h3>
                                        @if(!empty($meta['author']))
                                            <p class="text-xs text-ink-muted truncate">{{ $meta['author'] }}</p>
                                        @endif
                                        <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                            <x-ui.badge tone="success" size="xs">{{ __('Disponível') }}</x-ui.badge>
                                            <span class="text-[11px] text-ink-muted truncate">{{ $copy->library->name }}</span>
                                        </div>
                                    </div>
                                </a>

                                @if($canRequest)
                                    <div class="pt-2 border-t border-border-subtle flex justify-end">
                                        @if($isPending)
                                            <x-ui.badge tone="warning" size="xs">{{ __('Pedido pendente') }}</x-ui.badge>
                                        @else
                                            <form action="{{ route('borrow_requests.store') }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="local_copy_id" value="{{ $copy->id }}">
                                                <x-ui.button type="submit" variant="primary" size="xs">
                                                    {{ __('Pedir emprestado') }}
                                                </x-ui.button>
                                            </form>
                                        @endif
                                    </div>
                                @elseif(!$authUser)
                                    <div class="pt-2 border-t border-border-subtle flex justify-end">
                                        <x-ui.button variant="secondary" size="xs" :href="route('login')">
                                            {{ __('Entrar para pedir emprestado') }}
                                        </x-ui.button>
                                    </div>
                                @endif
                            </x-ui.card>
                        @endforeach
                    </div>
                </div>
            @endif
        @else
            @if($reviews->isEmpty())
                <x-ui.empty-state
                    :title="__('Nenhuma resenha publicada ainda')"
                    :description="__('Quando este leitor avaliar ou comentar livros, as resenhas aparecerão aqui.')"
                />
            @else
                <div class="space-y-4">
                    @foreach($reviews as $review)
                        @php
                            $book = $review->centralItem;
                            $meta = $book->metadata ?? [];
                            $bookUrl = $authUser ? route('catalog.show', $book->id) . '#reviews-section' : ($book->share_code ? route('catalog.shared', $book->share_code) . '#reviews-section' : '#');
                            $isLiked = $authUser ? $review->isLikedBy($authUser) : false;
                            $likesCount = $review->likes_count ?? $review->likes->count();
                        @endphp
                        <x-ui.card class="space-y-3">
                            <a href="{{ $bookUrl }}" class="flex gap-3 p-2.5 rounded-2xl bg-surface-subtle border border-border-subtle hover:border-primary/40 transition">
                                <x-ui.book-cover :src="$meta['cover_url'] ?? null" :alt="$book->title" size="xs" />
                                <div class="min-w-0 flex-1 space-y-0.5">
                                    <h3 class="text-sm font-bold text-ink truncate">{{ $book->title }}</h3>
                                    @if(!empty($meta['author']))
                                        <p class="text-xs text-ink-muted truncate">{{ $meta['author'] }}</p>
                                    @endif
                                    <div class="flex items-center gap-2 pt-0.5">
                                        <x-ui.star-rating :rating="$review->rating" size="xs" />
                                        <span class="text-[11px] text-ink-muted">{{ $review->updated_at?->format('d/m/Y') }}</span>
                                    </div>
                                </div>
                            </a>

                            @if($review->comment)
                                <p class="text-sm text-ink-secondary italic leading-relaxed">"{{ $review->comment }}"</p>
                            @endif

                            @if($authUser)
                                <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-border-subtle/70">
                                    <form action="{{ route('reviews.like', $review->id) }}" method="POST">
                                        @csrf
                                        <x-ui.button type="submit" :variant="$isLiked ? 'primary' : 'secondary'" size="xs">
                                            {{ __('Curtir') }} ({{ $likesCount }})
                                        </x-ui.button>
                                    </form>
                                    <span class="text-xs text-ink-muted">{{ $review->comments_count ?? $review->comments->count() }} {{ __('resposta(s)') }}</span>
                                </div>

                                @if($review->comments->isNotEmpty())
                                    <div class="space-y-1.5">
                                        @foreach($review->comments as $reply)
                                            <div class="flex items-start justify-between gap-2 text-xs bg-surface-subtle rounded-xl px-3 py-2 border border-border-subtle/60">
                                                <p class="min-w-0">
                                                    <strong class="text-ink">{{ $reply->user->name }}:</strong>
                                                    <span class="text-ink-secondary">{{ $reply->body }}</span>
                                                </p>
                                                @if((int) $reply->user_id === (int) $authUser->id || $isOwner || $authUser->isCurator())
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
                            @else
                                <div class="text-xs text-ink-muted pt-1">
                                    {{ $likesCount }} {{ __('curtida(s)') }} · {{ $review->comments_count ?? $review->comments->count() }} {{ __('resposta(s)') }}
                                </div>
                            @endif
                        </x-ui.card>
                    @endforeach
                </div>
            @endif
        @endif
    @endif
</div>

@include('partials.share-modal', [
    'defaultShareHeading' => __('Compartilhar Perfil'),
    'defaultShareTitle' => $profileUser->name,
    'defaultShareText' => $shareText,
    'defaultShareUrl' => $profileUrl,
    'defaultShareLinks' => $shareLinks,
])
@endsection
