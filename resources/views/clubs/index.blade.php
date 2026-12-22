@extends('layouts.app')

@section('title', __('Clubes de Leitura'))

@section('content')
<div class="max-w-4xl mx-auto space-y-5">
    <x-ui.page-header
        :title="__('Clubes de Leitura')"
        :subtitle="__('Crie grupos com amigos ou participe de clubes abertos para discutir o livro do mês.')"
    >
        <x-slot:actions>
            <x-ui.button variant="primary" size="sm" :href="route('clubs.create')">
                + {{ __('Criar clube') }}
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Network Section Switcher -->
    <x-ui.filter-pills>
        <a href="{{ route('feed.index') }}" class="px-4 py-2 rounded-full text-xs font-semibold border whitespace-nowrap bg-surface text-ink-secondary border-border-subtle hover:border-border-strong">{{ __('Feed') }}</a>
        <a href="{{ route('explore.index') }}" class="px-4 py-2 rounded-full text-xs font-semibold border whitespace-nowrap bg-surface text-ink-secondary border-border-subtle hover:border-border-strong">{{ __('Explorar') }}</a>
        <a href="{{ route('clubs.index') }}" class="px-4 py-2 rounded-full text-xs font-semibold border whitespace-nowrap bg-primary text-white border-primary">{{ __('Clubes de Leitura') }}</a>
        <a href="{{ route('borrow_requests.index') }}" class="px-4 py-2 rounded-full text-xs font-semibold border whitespace-nowrap bg-surface text-ink-secondary border-border-subtle hover:border-border-strong">{{ __('Pedidos') }}</a>
    </x-ui.filter-pills>

    <!-- My Clubs -->
    <section class="space-y-3">
        <h2 class="text-base sm:text-lg font-bold text-ink">{{ __('Meus Clubes') }}</h2>

        @if($myClubs->isEmpty())
            <x-ui.empty-state
                :title="__('Você ainda não participa de nenhum clube')"
                :description="__('Crie seu próprio clube de leitura para ler junto com amigos ou entre em um dos grupos abertos abaixo.')"
            >
                <x-slot:actions>
                    <x-ui.button variant="primary" size="sm" :href="route('clubs.create')">+ {{ __('Criar clube') }}</x-ui.button>
                </x-slot:actions>
            </x-ui.empty-state>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                @foreach($myClubs as $club)
                    <a href="{{ route('clubs.show', $club->slug) }}" class="block group">
                        <x-ui.card :interactive="true" class="h-full space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="text-base font-bold text-ink group-hover:text-primary transition leading-snug">{{ $club->name }}</h3>
                                <x-ui.badge :tone="$club->visibility === 'private' ? 'warning' : 'success'" size="xs">
                                    {{ $club->visibility === 'private' ? __('Privado') : __('Público') }}
                                </x-ui.badge>
                            </div>
                            @if($club->description)
                                <p class="text-xs text-ink-secondary line-clamp-2 leading-relaxed">{{ $club->description }}</p>
                            @endif
                            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-border-subtle text-xs text-ink-muted">
                                <span>{{ $club->members_count }} {{ $club->members_count === 1 ? __('membro') : __('membros') }}</span>
                                @if($club->currentBook)
                                    <span class="font-semibold text-primary truncate max-w-[60%]">{{ __('Lendo:') }} {{ $club->currentBook->title }}</span>
                                @endif
                            </div>
                        </x-ui.card>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    <!-- Open Public Clubs -->
    <section class="space-y-3 pt-2">
        <h2 class="text-base sm:text-lg font-bold text-ink">{{ __('Clubes Abertos da Comunidade') }}</h2>

        @if($publicClubs->isEmpty())
            <p class="text-sm text-ink-muted">{{ __('Nenhum outro clube aberto disponível no momento.') }}</p>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                @foreach($publicClubs as $club)
                    <a href="{{ route('clubs.show', $club->slug) }}" class="block group">
                        <x-ui.card :interactive="true" class="h-full space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="text-base font-bold text-ink group-hover:text-primary transition leading-snug">{{ $club->name }}</h3>
                                <x-ui.badge tone="success" size="xs">{{ __('Público') }}</x-ui.badge>
                            </div>
                            @if($club->description)
                                <p class="text-xs text-ink-secondary line-clamp-2 leading-relaxed">{{ $club->description }}</p>
                            @endif
                            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-border-subtle text-xs text-ink-muted">
                                <span>{{ $club->members_count }} {{ $club->members_count === 1 ? __('membro') : __('membros') }}</span>
                                @if($club->currentBook)
                                    <span class="font-semibold text-primary truncate max-w-[60%]">{{ __('Lendo:') }} {{ $club->currentBook->title }}</span>
                                @endif
                            </div>
                        </x-ui.card>
                    </a>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection
