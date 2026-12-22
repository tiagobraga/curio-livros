@extends('layouts.app')

@php
    $user = Auth::user();
    $isPersonalMode = $user->isPersonalLibraryMode();
    $canManageCatalog = $user->isAttendant() || $user->isCurator();
    $primaryPublicLib = $libraries->first(fn ($lib) => $lib->is_public_page && !empty($lib->share_code));
    $pageTitle = $isPersonalMode ? __('Minha Estante') : __('Catálogo');
    $hasActiveFilters = (bool) ($search || $libraryFilter || $authorFilter || $subjectFilter || $periodFilter || $availableFilter || $sort !== 'title');
@endphp

@section('title', $pageTitle)

@section('content')
<div class="space-y-5">
    <x-ui.page-header
        :title="$pageTitle"
        :subtitle="$isPersonalMode ? __('Seus livros físicos prontos para organizar, compartilhar e emprestar.') : __('Busque obras catalogadas ou adicione novos exemplares.')"
    >
        @if($canManageCatalog || $primaryPublicLib)
            <x-slot:actions>
                @if($primaryPublicLib)
                    <x-ui.button variant="whatsapp" size="sm"
                        onclick="openBiblioShareFromElement(this)"
                        data-share-heading="{{ __('Compartilhar Minha Estante') }}"
                        data-share-title="{{ $primaryPublicLib->name }}"
                        data-share-text="{{ $primaryPublicLib->name . ' — ' . __('Catálogo Público') . ' (Biblió)' }}"
                        data-share-url="{{ route('catalog.shared', $primaryPublicLib->share_code) }}"
                        data-share-library="{{ $primaryPublicLib->name }}">
                        {{ __('Compartilhar') }}
                    </x-ui.button>
                @endif
                @if($canManageCatalog)
                    <x-ui.button variant="primary" size="sm" :href="route('catalog.create')">
                        + {{ $isPersonalMode ? __('Escanear / Livro') : __('Adicionar Livro') }}
                    </x-ui.button>
                @endif
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    <!-- Search & Quick Filter Pills -->
    <form action="{{ route('catalog.index') }}" method="GET" class="space-y-3" id="catalog-filter-form">
        <input type="hidden" name="sort" id="hidden-sort" value="{{ $sort }}">
        <input type="hidden" name="direction" id="hidden-direction" value="{{ $direction }}">
        <input type="hidden" name="layout" id="hidden-layout" value="{{ $layout }}">

        <div class="flex gap-2">
            <div class="relative flex-1">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4 text-ink-muted absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                </svg>
                <x-ui.input type="text" name="search" value="{{ $search }}"
                    :placeholder="__('Buscar título, autor ou ISBN...')"
                    class="pl-10" />
            </div>
            <x-ui.button type="submit" variant="primary" size="md">
                {{ __('Buscar') }}
            </x-ui.button>
        </div>

        <x-ui.filter-pills>
            <a href="{{ route('catalog.index', ['layout' => $layout]) }}"
               class="px-3.5 py-1.5 rounded-full text-xs font-semibold border whitespace-nowrap transition {{ !$availableFilter && !$periodFilter && !$subjectFilter && !$libraryFilter ? 'bg-primary text-white border-primary' : 'bg-surface text-ink-secondary border-border-subtle hover:border-border-strong' }}">
                {{ __('Todos') }}
            </a>
            <a href="{{ route('catalog.index', array_merge(request()->except('page'), ['available' => $availableFilter ? null : 1])) }}"
               class="px-3.5 py-1.5 rounded-full text-xs font-semibold border whitespace-nowrap transition {{ $availableFilter ? 'bg-primary text-white border-primary' : 'bg-surface text-ink-secondary border-border-subtle hover:border-border-strong' }}">
                {{ __('Disponíveis') }}
            </a>
            <a href="{{ route('catalog.index', array_merge(request()->except('page'), ['period' => $periodFilter === '30_days' ? null : '30_days'])) }}"
               class="px-3.5 py-1.5 rounded-full text-xs font-semibold border whitespace-nowrap transition {{ $periodFilter === '30_days' ? 'bg-primary text-white border-primary' : 'bg-surface text-ink-secondary border-border-subtle hover:border-border-strong' }}">
                {{ __('Recentes (30d)') }}
            </a>
            <button type="button" id="btn-toggle-filters"
                    class="px-3.5 py-1.5 rounded-full text-xs font-semibold border whitespace-nowrap bg-surface text-ink-secondary border-border-subtle hover:border-border-strong transition inline-flex items-center gap-1.5 cursor-pointer">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-3.5 h-3.5 text-primary">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-9.75 0h9.75" />
                </svg>
                {{ __('Mais filtros') }}
            </button>
            @if($hasActiveFilters)
                <a href="{{ route('catalog.index', ['layout' => $layout]) }}"
                   class="px-3.5 py-1.5 rounded-full text-xs font-semibold border whitespace-nowrap bg-red-50 text-red-700 border-red-200 hover:bg-red-100 transition">
                    {{ __('Limpar') }}
                </a>
            @endif
        </x-ui.filter-pills>

        <!-- Advanced Filters Panel -->
        <x-ui.card id="advanced-filters-panel" class="hidden space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @if($libraries->count() > 1 || $user->isCurator())
                    <x-ui.field :label="__('Biblioteca / Estante')" for="library_id">
                        <x-ui.select id="library_id" name="library_id">
                            <option value="">{{ __('Todas') }}</option>
                            @foreach($libraries as $lib)
                                <option value="{{ $lib->id }}" {{ $libraryFilter == $lib->id ? 'selected' : '' }}>{{ $lib->name }}</option>
                            @endforeach
                        </x-ui.select>
                    </x-ui.field>
                @endif

                <x-ui.field :label="__('Assunto / Gênero')" for="subject">
                    <x-ui.select id="subject" name="subject">
                        <option value="">{{ __('Todos os Assuntos') }}</option>
                        @foreach($uniqueSubjects as $subj)
                            <option value="{{ $subj }}" {{ $subjectFilter === $subj ? 'selected' : '' }}>{{ $subj }}</option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>

                <x-ui.field :label="__('Autor')" for="author">
                    <x-ui.input type="text" id="author" name="author" value="{{ $authorFilter }}" :placeholder="__('ex: Machado de Assis')" />
                </x-ui.field>

                <x-ui.field :label="__('Data de Cadastro')" for="period">
                    <x-ui.select id="period" name="period">
                        <option value="">{{ __('Qualquer data') }}</option>
                        <option value="30_days" {{ $periodFilter === '30_days' ? 'selected' : '' }}>{{ __('Últimos 30 dias') }}</option>
                        <option value="90_days" {{ $periodFilter === '90_days' ? 'selected' : '' }}>{{ __('Últimos 90 dias') }}</option>
                    </x-ui.select>
                </x-ui.field>

                <label class="flex items-center gap-2.5 text-sm font-medium text-ink pt-2 sm:pt-6 cursor-pointer">
                    <input type="checkbox" name="available" value="1" {{ $availableFilter ? 'checked' : '' }} class="w-4 h-4 rounded border-border-strong text-primary focus:ring-primary">
                    <span>{{ __('Apenas disponíveis') }}</span>
                </label>
            </div>
            <div class="flex justify-end">
                <x-ui.button type="submit" variant="primary" size="sm">{{ __('Aplicar Filtros') }}</x-ui.button>
            </div>
        </x-ui.card>
    </form>

    @if($items->isEmpty())
        <x-ui.empty-state
            :title="__('Nenhum livro encontrado')"
            :description="__('Tente ajustar sua busca ou cadastre um novo livro na sua estante.')"
        >
            @if($canManageCatalog)
                <x-slot:actions>
                    <x-ui.button variant="primary" size="sm" :href="route('catalog.create')">
                        + {{ __('Escanear / Cadastrar livro') }}
                    </x-ui.button>
                    <x-ui.button variant="secondary" size="sm" :href="route('readings.create')">
                        {{ __('Registrar leitura fora da estante') }}
                    </x-ui.button>
                </x-slot:actions>
            @endif
        </x-ui.empty-state>
    @else
        <!-- Results count, Sort & Layout Toggle -->
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <p class="text-xs text-ink-muted">
                <strong class="text-ink">{{ $items->total() }}</strong> {{ $items->total() === 1 ? __('livro') : __('livros') }}
                <span class="hidden sm:inline">({{ $items->firstItem() }}–{{ $items->lastItem() }})</span>
            </p>

            <div class="flex items-center gap-2">
                <label for="sort-select" class="sr-only">{{ __('Ordenar por:') }}</label>
                <select id="sort-select" onchange="updateSorting(this.value)"
                        class="bg-surface border border-border-subtle rounded-xl px-2.5 py-1.5 text-xs font-medium text-ink focus:outline-none focus:border-primary cursor-pointer">
                    <option value="created_at_desc" {{ $sort === 'created_at' && $direction === 'desc' ? 'selected' : '' }}>{{ __('Mais Recentes') }}</option>
                    <option value="title_asc" {{ $sort === 'title' && $direction === 'asc' ? 'selected' : '' }}>{{ __('Título (A-Z)') }}</option>
                    <option value="title_desc" {{ $sort === 'title' && $direction === 'desc' ? 'selected' : '' }}>{{ __('Título (Z-A)') }}</option>
                    <option value="author_asc" {{ $sort === 'author' && $direction === 'asc' ? 'selected' : '' }}>{{ __('Autor (A-Z)') }}</option>
                    <option value="year_desc" {{ $sort === 'year' && $direction === 'desc' ? 'selected' : '' }}>{{ __('Ano (Mais Recente)') }}</option>
                    <option value="year_asc" {{ $sort === 'year' && $direction === 'asc' ? 'selected' : '' }}>{{ __('Ano (Mais Antigo)') }}</option>
                </select>

                <div class="flex items-center gap-0.5 bg-surface p-0.5 rounded-xl border border-border-subtle">
                    <button type="button" onclick="updateLayout('card')" aria-label="{{ __('Grade de capas') }}"
                            class="p-1.5 rounded-lg transition cursor-pointer {{ $layout === 'card' ? 'bg-primary text-white' : 'text-ink-muted hover:text-ink' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25A2.25 2.25 0 0 1 13.5 8.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                        </svg>
                    </button>
                    <button type="button" onclick="updateLayout('list')" aria-label="{{ __('Visualização em Lista') }}"
                            class="p-1.5 rounded-lg transition cursor-pointer {{ $layout === 'list' ? 'bg-primary text-white' : 'text-ink-muted hover:text-ink' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75Zm.375 0a.375 0 1 1-.75 0 .375 0 0 1 .75 0ZM3.75 12h.007v.008H3.75V12Zm.375 0a.375 0 1 1-.75 0 .375 0 0 1 .75 0Zm-.375 5.25h.007v.008H3.75v-.008Zm.375 0a.375 0 1 1-.75 0 .375 0 0 1 .75 0Z" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        @if($layout === 'list')
            <div class="space-y-2.5">
                @foreach($items as $item)
                    @php
                        $meta = $item->metadata ?? [];
                        $author = $meta['author'] ?? __('Autor desconhecido');
                        $cover = $meta['cover_url'] ?? null;
                        $avail = $availabilityByItem[$item->id] ?? ['total_qty' => 0, 'available_qty' => 0, 'all_unavailable' => false];
                        $itemShareUrl = route('catalog.shared', $item->share_code);
                        $itemShareText = \App\Support\ShareHelper::buildBookShareText($item->title, $author);
                        $removableCopies = $removableCopiesByItem[$item->id] ?? [];
                    @endphp
                    <x-ui.card padding="sm" :interactive="true" class="flex items-center gap-3">
                        <a href="{{ route('catalog.show', $item->id) }}" class="flex items-center gap-3 flex-1 min-w-0">
                            <x-ui.book-cover :src="$cover" :alt="$item->title" size="xs" />
                            <div class="min-w-0 flex-1 space-y-1">
                                <h3 class="font-bold text-sm text-ink truncate">{{ $item->title }}</h3>
                                <p class="text-xs text-ink-muted truncate">{{ $author }}</p>
                                @if($avail['total_qty'] > 0)
                                    @if($avail['all_unavailable'])
                                        <x-ui.badge tone="danger" size="xs">{{ __('Indisponível') }}</x-ui.badge>
                                    @elseif($avail['available_qty'] > 0)
                                        <x-ui.badge tone="success" size="xs">{{ $avail['available_qty'] }} {{ $avail['available_qty'] === 1 ? __('disponível') : __('disponíveis') }}</x-ui.badge>
                                    @else
                                        <x-ui.badge tone="warning" size="xs">{{ __('Emprestado') }}</x-ui.badge>
                                    @endif
                                @endif
                            </div>
                        </a>

                        <div class="flex items-center gap-1 flex-shrink-0">
                            <button type="button"
                                    onclick="openBiblioShareFromElement(this)"
                                    data-share-heading="{{ __('Compartilhar Obra') }}"
                                    data-share-title="{{ $item->title }}"
                                    data-share-text="{{ $itemShareText }}"
                                    data-share-url="{{ $itemShareUrl }}"
                                    data-share-author="{{ $author }}"
                                    data-share-cover="{{ $cover ?? '' }}"
                                    aria-label="{{ __('Compartilhar') }}"
                                    class="p-2 rounded-xl text-ink-muted hover:text-primary hover:bg-surface-muted transition cursor-pointer">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-4 h-4">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7.217 10.907a2.25 2.25 0 1 0 0 2.186m0-2.186.003-.004c.007-.008.016-.017.027-.027m-.03.031a2.25 2.25 0 0 1 2.244-2.077H17.25a2.25 2.25 0 1 1-2.244 2.077H9.461m.827-1.977a2.25 2.25 0 1 0-2.243-2.077m0 2.077.001.002.002.003m-2.244-2.078c.07.03.14.062.21.095m0 0A2.25 2.25 0 1 1 5.922 14.1c-.07-.033-.14-.065-.21-.095m0 0a2.25 2.25 0 1 0 2.244 2.077H17.25a2.25 2.25 0 1 0-2.244-2.077H9.461" />
                                </svg>
                            </button>
                            @if(!empty($removableCopies))
                                <button type="button"
                                        onclick="openRemoveFromCatalogFromElement(this)"
                                        data-remove-action="{{ route('catalog.remove_from_library', $item->id) }}"
                                        data-remove-title="{{ $item->title }}"
                                        data-remove-redirect="index"
                                        data-remove-copies='@json($removableCopies)'
                                        aria-label="{{ __('Excluir do catálogo') }}"
                                        class="p-2 rounded-xl text-ink-muted hover:text-red-600 hover:bg-red-50 transition cursor-pointer">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-4 h-4">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.34 9m-4.72 0-.34-9m9.03-5.42a48.908 48.908 0 0 0-3.92-.4c-3.18-.18-6.36-.18-9.54 0-1.353.11-2.42 1.22-2.42 2.56L4.5 9v11.5a2.25 2.25 0 0 0 2.25 2.25h10.5a2.25 2.25 0 0 0 2.25-2.25V9a2.25 2.25 0 0 0-2.25-2.25m-1.405-1.405-1.497-1.497a2.25 2.25 0 0 0-3.18 0L9.435 4.5M21 12H3" />
                                    </svg>
                                </button>
                            @endif
                        </div>
                    </x-ui.card>
                @endforeach
            </div>
        @else
            <!-- Responsive 2-column mobile cover grid -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-5">
                @foreach($items as $item)
                    @php
                        $meta = $item->metadata ?? [];
                        $author = $meta['author'] ?? __('Autor desconhecido');
                        $cover = $meta['cover_url'] ?? null;
                        $avail = $availabilityByItem[$item->id] ?? ['total_qty' => 0, 'available_qty' => 0, 'all_unavailable' => false];
                        $itemShareUrl = route('catalog.shared', $item->share_code);
                        $itemShareText = \App\Support\ShareHelper::buildBookShareText($item->title, $author);
                        $removableCopies = $removableCopiesByItem[$item->id] ?? [];
                    @endphp
                    <x-ui.card padding="none" :interactive="true" class="flex flex-col overflow-hidden">
                        <a href="{{ route('catalog.show', $item->id) }}" class="block">
                            <x-ui.book-cover :src="$cover" :alt="$item->title" size="full" aspect="aspect-[2/3]" class="rounded-none border-x-0 border-t-0">
                                @if($avail['total_qty'] > 0)
                                    <div class="absolute top-2 left-2">
                                        @if($avail['all_unavailable'])
                                            <x-ui.badge tone="danger" size="xs" class="shadow-xs">{{ __('Indisponível') }}</x-ui.badge>
                                        @elseif($avail['available_qty'] > 0)
                                            <x-ui.badge tone="success" size="xs" class="shadow-xs">{{ $avail['available_qty'] }} {{ $avail['available_qty'] === 1 ? __('disponível') : __('disponíveis') }}</x-ui.badge>
                                        @else
                                            <x-ui.badge tone="warning" size="xs" class="shadow-xs">{{ __('Emprestado') }}</x-ui.badge>
                                        @endif
                                    </div>
                                @endif
                            </x-ui.book-cover>
                        </a>

                        <div class="p-3 flex flex-col flex-1 justify-between gap-2">
                            <a href="{{ route('catalog.show', $item->id) }}" class="space-y-0.5 min-w-0">
                                <h3 class="font-bold text-xs sm:text-sm text-ink line-clamp-2 leading-snug">{{ $item->title }}</h3>
                                <p class="text-[11px] text-ink-muted truncate">{{ $author }}</p>
                            </a>

                            <div class="flex items-center justify-between pt-1 border-t border-border-subtle/70">
                                <a href="{{ route('catalog.show', $item->id) }}" class="text-[11px] font-bold text-primary hover:underline">
                                    {{ __('Abrir') }}
                                </a>
                                <div class="flex items-center gap-0.5">
                                    <button type="button"
                                            onclick="openBiblioShareFromElement(this)"
                                            data-share-heading="{{ __('Compartilhar Obra') }}"
                                            data-share-title="{{ $item->title }}"
                                            data-share-text="{{ $itemShareText }}"
                                            data-share-url="{{ $itemShareUrl }}"
                                            data-share-author="{{ $author }}"
                                            data-share-cover="{{ $cover ?? '' }}"
                                            aria-label="{{ __('Compartilhar') }}"
                                            class="p-1.5 rounded-lg text-ink-muted hover:text-primary hover:bg-surface-muted transition cursor-pointer">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-3.5 h-3.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M7.217 10.907a2.25 2.25 0 1 0 0 2.186m0-2.186.003-.004c.007-.008.016-.017.027-.027m-.03.031a2.25 2.25 0 0 1 2.244-2.077H17.25a2.25 2.25 0 1 1-2.244 2.077H9.461m.827-1.977a2.25 2.25 0 1 0-2.243-2.077m0 2.077.001.002.002.003m-2.244-2.078c.07.03.14.062.21.095m0 0A2.25 2.25 0 1 1 5.922 14.1c-.07-.033-.14-.065-.21-.095m0 0a2.25 2.25 0 1 0 2.244 2.077H17.25a2.25 2.25 0 1 0-2.244-2.077H9.461" />
                                        </svg>
                                    </button>
                                    @if(!empty($removableCopies))
                                        <button type="button"
                                                onclick="openRemoveFromCatalogFromElement(this)"
                                                data-remove-action="{{ route('catalog.remove_from_library', $item->id) }}"
                                                data-remove-title="{{ $item->title }}"
                                                data-remove-redirect="index"
                                                data-remove-copies='@json($removableCopies)'
                                                aria-label="{{ __('Excluir do catálogo') }}"
                                                class="p-1.5 rounded-lg text-ink-muted hover:text-red-600 hover:bg-red-50 transition cursor-pointer">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-3.5 h-3.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.34 9m-4.72 0-.34-9m9.03-5.42a48.908 48.908 0 0 0-3.92-.4c-3.18-.18-6.36-.18-9.54 0-1.353.11-2.42 1.22-2.42 2.56L4.5 9v11.5a2.25 2.25 0 0 0 2.25 2.25h10.5a2.25 2.25 0 0 0 2.25-2.25V9a2.25 2.25 0 0 0-2.25-2.25m-1.405-1.405-1.497-1.497a2.25 2.25 0 0 0-3.18 0L9.435 4.5M21 12H3" />
                                            </svg>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </x-ui.card>
                @endforeach
            </div>
        @endif

        <div class="pt-2">
            {{ $items->links() }}
        </div>
    @endif
</div>

@include('partials.share-modal')
@if($canManageCatalog)
    @include('partials.remove-from-catalog-modal')
@endif
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const toggleBtn = document.getElementById('btn-toggle-filters');
        const panel = document.getElementById('advanced-filters-panel');
        if (toggleBtn && panel) {
            toggleBtn.addEventListener('click', () => panel.classList.toggle('hidden'));
        }
    });

    function updateSorting(value) {
        const lastUnderscore = value.lastIndexOf('_');
        const sort = value.substring(0, lastUnderscore);
        const dir = value.substring(lastUnderscore + 1);
        document.getElementById('hidden-sort').value = sort;
        document.getElementById('hidden-direction').value = dir;
        document.getElementById('catalog-filter-form').submit();
    }

    function updateLayout(layout) {
        document.getElementById('hidden-layout').value = layout;
        document.getElementById('catalog-filter-form').submit();
    }
</script>
@endsection
