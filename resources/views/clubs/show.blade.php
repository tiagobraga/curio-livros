@extends('layouts.app')

@section('title', $club->name)

@section('content')
@php
    $authUser = Auth::user();
    $waInviteText = __('Te convido para participar do clube de leitura ":name" no Biblió: :url', ['name' => $club->name, 'url' => $inviteUrl]);
    $waInviteUrl = 'https://wa.me/?text=' . rawurlencode($waInviteText);
@endphp

<div class="max-w-3xl mx-auto space-y-5">
    <a href="{{ route('clubs.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-muted hover:text-primary transition py-1">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
        </svg>
        {{ __('Voltar para clubes') }}
    </a>

    @if(!$canAccess)
        <x-ui.card padding="lg" class="text-center space-y-4">
            <div class="w-12 h-12 rounded-2xl bg-surface-muted text-ink-muted flex items-center justify-center mx-auto">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-6 h-6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                </svg>
            </div>
            <div class="space-y-1">
                <h1 class="text-xl font-extrabold text-ink">{{ $club->name }}</h1>
                <p class="text-sm text-ink-muted">{{ __('Este clube é privado. Digite o código de convite recebido para visualizar e entrar.') }}</p>
            </div>
            <form action="{{ route('clubs.show', $club->slug) }}" method="GET" class="max-w-xs mx-auto flex gap-2">
                <x-ui.input type="text" name="invite" required :value="$inviteParam" :placeholder="__('Código de convite')" class="uppercase font-mono text-center" />
                <x-ui.button type="submit" variant="primary">{{ __('Entrar') }}</x-ui.button>
            </form>
        </x-ui.card>
    @else
        <!-- Club Header -->
        <x-ui.card padding="lg" class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                <div class="space-y-1.5 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl sm:text-2xl font-extrabold text-ink leading-tight">{{ $club->name }}</h1>
                        <x-ui.badge :tone="$club->visibility === 'private' ? 'warning' : 'success'" size="xs">
                            {{ $club->visibility === 'private' ? __('Privado') : __('Público') }}
                        </x-ui.badge>
                    </div>
                    @if($club->description)
                        <p class="text-sm text-ink-secondary leading-relaxed">{{ $club->description }}</p>
                    @endif
                    <p class="text-xs text-ink-muted">
                        {{ __('Organizado por') }}
                        @if($club->owner?->username)
                            <a href="{{ route('profile.public', $club->owner->username) }}" class="font-semibold text-primary hover:underline">{{ $club->owner->name }}</a>
                        @else
                            <strong class="text-ink-secondary">{{ $club->owner?->name }}</strong>
                        @endif
                        · {{ $club->members->count() }} {{ $club->members->count() === 1 ? __('membro') : __('membros') }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 flex-shrink-0">
                    @if(!$isMember)
                        <form action="{{ route('clubs.join', $club->slug) }}" method="POST">
                            @csrf
                            @if($hasValidInvite)
                                <input type="hidden" name="invite" value="{{ $inviteParam }}">
                            @endif
                            <x-ui.button type="submit" variant="primary" size="sm">{{ __('Entrar no clube') }}</x-ui.button>
                        </form>
                    @elseif((int) $club->owner_id !== (int) $authUser->id)
                        <form action="{{ route('clubs.leave', $club->slug) }}" method="POST" onsubmit="return confirm('{{ __('Deseja realmente sair deste clube?') }}')">
                            @csrf
                            <x-ui.button type="submit" variant="danger-outline" size="sm">{{ __('Sair do clube') }}</x-ui.button>
                        </form>
                    @endif

                    @if($isMember || $isManager)
                        <x-ui.button variant="whatsapp" size="sm" :href="$waInviteUrl" target="_blank" rel="noopener noreferrer">
                            {{ __('Convidar no WhatsApp') }}
                        </x-ui.button>
                    @endif
                </div>
            </div>

            @if($isMember || $isManager)
                <div class="p-3 rounded-2xl bg-surface-subtle border border-border-subtle flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="text-ink-muted">{{ __('Código de convite:') }} <strong class="font-mono text-ink select-all">{{ $club->invite_code }}</strong></span>
                    <button type="button" onclick="navigator.clipboard && navigator.clipboard.writeText(@json($inviteUrl)).then(() => this.textContent = @json(__('Link copiado!')))" class="font-semibold text-primary hover:underline cursor-pointer">
                        {{ __('Copiar link de convite') }}
                    </button>
                </div>
            @endif

            <!-- Members Strip -->
            @if($club->members->isNotEmpty())
                <div class="pt-3 border-t border-border-subtle flex items-center gap-2 overflow-x-auto pb-1">
                    @foreach($club->members->take(12) as $member)
                        @if(!$member->isPlaceholderQuickReader())
                            <a href="{{ $member->username ? route('profile.public', $member->username) : '#' }}" title="{{ $member->name }}" class="flex-shrink-0">
                                @if($member->avatar_url)
                                    <img src="{{ $member->avatar_url }}" alt="{{ $member->name }}" class="w-8 h-8 rounded-full object-cover border border-border-subtle">
                                @else
                                    <span class="w-8 h-8 rounded-full bg-primary/15 text-primary text-xs font-bold flex items-center justify-center border border-primary/20">{{ strtoupper(mb_substr($member->name, 0, 1)) }}</span>
                                @endif
                            </a>
                        @endif
                    @endforeach
                    @if($club->members->count() > 12)
                        <span class="text-xs font-semibold text-ink-muted pl-1">+{{ $club->members->count() - 12 }}</span>
                    @endif
                </div>
            @endif
        </x-ui.card>

        <!-- Book of the Month -->
        <x-ui.card class="space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base sm:text-lg font-bold text-ink">{{ __('Livro do Mês') }}</h2>
                @if($club->current_book_deadline)
                    <x-ui.badge tone="info" size="xs">{{ __('Meta:') }} {{ \Carbon\Carbon::parse($club->current_book_deadline)->format('d/m/Y') }}</x-ui.badge>
                @endif
            </div>

            @if($club->currentBook)
                @php
                    $book = $club->currentBook;
                    $meta = $book->metadata ?? [];
                @endphp
                <a href="{{ route('catalog.show', $book->id) }}" class="flex gap-3.5 p-3 rounded-2xl bg-surface-subtle border border-border-subtle hover:border-primary/40 transition">
                    <x-ui.book-cover :src="$meta['cover_url'] ?? null" :alt="$book->title" size="sm" />
                    <div class="min-w-0 flex-1 space-y-1">
                        <h3 class="text-sm sm:text-base font-bold text-ink leading-snug">{{ $book->title }}</h3>
                        @if(!empty($meta['author']))
                            <p class="text-xs text-ink-muted truncate">{{ $meta['author'] }}</p>
                        @endif
                        <span class="inline-block text-xs font-semibold text-primary pt-1">{{ __('Ver ficha do livro') }} →</span>
                    </div>
                </a>
            @else
                <p class="text-sm text-ink-muted">{{ __('Nenhum livro escolhido para este mês ainda.') }}</p>
            @endif

            @if($isManager)
                <x-ui.accordion :title="__('Definir ou trocar livro do mês')">
                    <form action="{{ route('clubs.update_book', $club->slug) }}" method="POST" class="space-y-3 pt-2">
                        @csrf
                        @method('PUT')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <x-ui.field :label="__('Livro')" for="current_book_id">
                                <x-ui.select id="current_book_id" name="current_book_id">
                                    <option value="">{{ __('Nenhum livro selecionado') }}</option>
                                    @foreach($books as $bookOption)
                                        <option value="{{ $bookOption->id }}" {{ (int) $club->current_book_id === (int) $bookOption->id ? 'selected' : '' }}>{{ $bookOption->title }}</option>
                                    @endforeach
                                </x-ui.select>
                            </x-ui.field>
                            <x-ui.field :label="__('Meta de leitura')" for="current_book_deadline">
                                <x-ui.input type="date" id="current_book_deadline" name="current_book_deadline" :value="$club->current_book_deadline ? \Carbon\Carbon::parse($club->current_book_deadline)->format('Y-m-d') : ''" />
                            </x-ui.field>
                        </div>
                        <div class="flex justify-end">
                            <x-ui.button type="submit" variant="primary" size="sm">{{ __('Salvar livro do mês') }}</x-ui.button>
                        </div>
                    </form>
                </x-ui.accordion>
            @endif
        </x-ui.card>

        <!-- Post Composer -->
        @if($isMember)
            <x-ui.card class="space-y-3">
                <h2 class="text-base font-bold text-ink">{{ __('Mural de Conversa') }}</h2>
                <form action="{{ route('clubs.posts.store', $club->slug) }}" method="POST" class="space-y-3">
                    @csrf
                    <x-ui.textarea name="body" rows="3" required maxlength="2000" :placeholder="__('Compartilhe suas impressões, trechos favoritos ou perguntas...')" />
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-ink-secondary cursor-pointer select-none">
                            <input type="checkbox" name="is_spoiler" value="1" class="rounded border-border-strong text-primary focus:ring-primary">
                            {{ __('Marcar como spoiler') }}
                        </label>
                        <x-ui.button type="submit" variant="primary" size="sm">{{ __('Publicar') }}</x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        @endif

        <!-- Posts List -->
        <div class="space-y-3">
            @if($posts->isEmpty())
                <x-ui.empty-state
                    :title="__('Nenhuma conversa por aqui ainda')"
                    :description="$isMember ? __('Que tal abrir a discussão sobre o livro do mês?') : __('Entre no clube para publicar suas impressões.')"
                />
            @else
                @foreach($posts as $post)
                    <x-ui.card class="space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-2.5 min-w-0">
                                @if($post->user?->avatar_url)
                                    <img src="{{ $post->user->avatar_url }}" alt="{{ $post->user->name }}" class="w-8 h-8 rounded-full object-cover border border-border-subtle flex-shrink-0">
                                @else
                                    <span class="w-8 h-8 rounded-full bg-primary/15 text-primary text-xs font-bold flex items-center justify-center flex-shrink-0">{{ strtoupper(mb_substr($post->user?->name ?? '?', 0, 1)) }}</span>
                                @endif
                                <div class="min-w-0">
                                    <a href="{{ $post->user?->username ? route('profile.public', $post->user->username) : '#' }}" class="text-sm font-bold text-ink hover:text-primary truncate block">{{ $post->user?->name }}</a>
                                    <span class="text-[11px] text-ink-muted">{{ $post->created_at?->diffForHumans() }}</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 flex-shrink-0">
                                @if($post->is_spoiler)
                                    <x-ui.badge tone="warning" size="xs">{{ __('Spoiler') }}</x-ui.badge>
                                @endif
                                @if((int) $post->user_id === (int) $authUser->id || $isManager)
                                    <form action="{{ route('clubs.posts.destroy', ['slug' => $club->slug, 'post' => $post->id]) }}" method="POST" onsubmit="return confirm('{{ __('Deseja remover esta mensagem?') }}')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-red-600 hover:underline cursor-pointer">{{ __('Remover') }}</button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        @if($post->is_spoiler)
                            <details class="rounded-2xl border border-amber-200 bg-amber-50/70 p-3">
                                <summary class="text-xs font-bold text-amber-900 cursor-pointer select-none">
                                    {{ __('Contém spoiler — tocar para revelar') }}
                                </summary>
                                <p class="text-sm text-ink-secondary whitespace-pre-line leading-relaxed pt-2">{{ $post->body }}</p>
                            </details>
                        @else
                            <p class="text-sm text-ink-secondary whitespace-pre-line leading-relaxed">{{ $post->body }}</p>
                        @endif

                        @if($post->centralItem && (!$club->currentBook || (int) $post->central_item_id !== (int) $club->current_book_id))
                            <p class="text-[11px] text-ink-muted">
                                {{ __('Sobre:') }} <a href="{{ route('catalog.show', $post->centralItem->id) }}" class="font-semibold text-primary hover:underline">{{ $post->centralItem->title }}</a>
                            </p>
                        @endif
                    </x-ui.card>
                @endforeach

                <div>{{ $posts->links() }}</div>
            @endif
        </div>
    @endif
</div>
@endsection
