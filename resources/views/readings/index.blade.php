@extends('layouts.app')

@section('title', __('Minhas Leituras'))

@section('content')
<div class="space-y-5 max-w-5xl mx-auto">
    <x-ui.page-header
        :title="__('Minhas Leituras')"
        :subtitle="__('Registre livros lidos — inclusive emprestados ou digitais — avalie e compartilhe sua lista.')"
    >
        <x-slot:actions>
            @if($publicShareUrl)
                <x-ui.button variant="whatsapp" size="sm"
                    onclick="openBiblioShareFromElement(this)"
                    data-share-heading="{{ __('Compartilhar Minha Estante') }}"
                    data-share-title="{{ __('Leituras de :name', ['name' => $user->name]) }}"
                    data-share-text="{{ $shareText }}"
                    data-share-url="{{ $publicShareUrl }}">
                    {{ __('Compartilhar') }}
                </x-ui.button>
            @endif
            <x-ui.button variant="primary" size="sm" :href="route('readings.create')">
                + {{ __('Registrar leitura') }}
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Summary Counters -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <x-ui.stat-card :label="__('Lendo agora')" :value="$groupedReadings['reading']->count()" tone="primary" />
        <x-ui.stat-card :label="__('Quero ler')" :value="$groupedReadings['want_to_read']->count()" tone="info" />
        <x-ui.stat-card :label="__('Já li')" :value="$groupedReadings['read']->count()" tone="success" />
        <x-ui.stat-card :label="__('Empréstimos')" :value="$loansCount" :href="route('loans.index')" />
    </div>

    <!-- Collapsible Public Reading Shelf Settings -->
    <x-ui.accordion :title="__('Estante Pública de Leituras')" :subtitle="$publicShareUrl ? __('Ativa — toque para configurar ou copiar link') : __('Desativada — ative para gerar seu link público')" :open="$errors->hasAny(['reading_share_code', 'reading_bio'])">
        <form action="{{ route('readings.settings') }}" method="POST" class="space-y-4 pt-2">
            @csrf
            @method('PUT')

            <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-ink cursor-pointer">
                <input type="checkbox" name="is_public_readings" value="1" {{ old('is_public_readings', $user->is_public_readings) ? 'checked' : '' }}
                       class="w-4 h-4 rounded border-border-strong text-primary focus:ring-primary">
                <span>{{ __('Tornar minha estante de leituras pública') }}</span>
            </label>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-ui.field :label="__('Endereço curto (opcional)')" for="reading_share_code" error="reading_share_code"
                    :hint="__('URL:') . ' /leituras/' . ($user->reading_share_code ?: 'seu-codigo')">
                    <x-ui.input type="text" id="reading_share_code" name="reading_share_code"
                        value="{{ old('reading_share_code', $user->reading_share_code) }}"
                        placeholder="ex: ana-leituras" class="font-mono" />
                </x-ui.field>

                <x-ui.field :label="__('Bio / Frase da sua estante (opcional)')" for="reading_bio" error="reading_bio">
                    <x-ui.input type="text" id="reading_bio" name="reading_bio" maxlength="255"
                        value="{{ old('reading_bio', $user->reading_bio) }}"
                        :placeholder="__('Ex.: Apaixonada por romances brasileiros e ficção científica.')" />
                </x-ui.field>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-border-subtle">
                @if($publicShareUrl)
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <a href="{{ $publicShareUrl }}" target="_blank" rel="noopener noreferrer" class="font-mono text-primary hover:underline">{{ $publicShareUrl }}</a>
                        <button type="button"
                                onclick="openBiblioShareFromElement(this)"
                                data-share-heading="{{ __('QR Code da Estante') }}"
                                data-share-title="{{ __('Leituras de :name', ['name' => $user->name]) }}"
                                data-share-text="{{ $shareText }}"
                                data-share-url="{{ $publicShareUrl }}"
                                data-share-open-qr="1"
                                class="text-primary font-bold hover:underline cursor-pointer">
                            {{ __('QR Code') }}
                        </button>
                    </div>
                @else
                    <span></span>
                @endif
                <x-ui.button type="submit" variant="primary" size="sm">{{ __('Salvar configurações') }}</x-ui.button>
            </div>
        </form>
    </x-ui.accordion>

    <!-- Grouped Reading Lists -->
    @foreach([
        'reading' => __('Lendo agora'),
        'want_to_read' => __('Quero ler'),
        'read' => __('Já li'),
    ] as $statusKey => $sectionTitle)
        @php $list = $groupedReadings[$statusKey]; @endphp
        <x-ui.card class="space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-lg font-bold text-ink flex items-center gap-2">
                    <span>{{ $sectionTitle }}</span>
                    <x-ui.badge tone="neutral" size="xs">{{ $list->count() }}</x-ui.badge>
                </h2>
                <a href="{{ route('readings.create', ['status' => $statusKey]) }}" class="text-xs font-semibold text-primary hover:underline">
                    + {{ __('Adicionar') }}
                </a>
            </div>

            @if($list->isEmpty())
                <p class="text-xs sm:text-sm text-ink-muted py-3">{{ __('Nenhum livro nesta lista ainda. Use "+ Registrar leitura" para incluir livros emprestados ou digitais.') }}</p>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    @foreach($list as $reading)
                        @php
                            $item = $reading->centralItem;
                            $meta = $item->metadata ?? [];
                            $author = $meta['author'] ?? '';
                            $cover = $meta['cover_url'] ?? null;
                            $review = $userReviews->get($item->id);
                            $itemUrl = $item->share_code ? route('catalog.shared', $item->share_code) : route('catalog.show', $item->id);
                            $itemShareText = \App\Support\ShareHelper::buildBookShareText($item->title, $author);
                            $sourceLabel = $reading->sourceLabel();
                        @endphp
                        <div class="p-3.5 rounded-2xl border border-border-subtle bg-surface-subtle flex gap-3 items-start">
                            <a href="{{ route('catalog.show', $item->id) }}" class="flex-shrink-0">
                                <x-ui.book-cover :src="$cover" :alt="$item->title" size="sm" />
                            </a>
                            <div class="min-w-0 flex-1 space-y-2">
                                <div class="space-y-0.5">
                                    <a href="{{ route('catalog.show', $item->id) }}" class="font-bold text-sm text-ink hover:text-primary line-clamp-1">{{ $item->title }}</a>
                                    @if($author)
                                        <p class="text-xs text-ink-muted truncate">{{ $author }}</p>
                                    @endif
                                    <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                        @if($sourceLabel)
                                            <x-ui.badge tone="{{ $reading->source === 'borrowed' ? 'info' : 'neutral' }}" size="xs">{{ $sourceLabel }}</x-ui.badge>
                                        @endif
                                        @if($reading->finished_at && $statusKey === 'read')
                                            <span class="text-[11px] text-ink-muted">{{ $reading->finished_at->format('d/m/Y') }}</span>
                                        @endif
                                    </div>
                                    @if($reading->source_note)
                                        <p class="text-[11px] text-ink-secondary pt-0.5">
                                            <span class="font-semibold">{{ __('Nota privada:') }}</span> {{ $reading->source_note }}
                                        </p>
                                    @endif
                                </div>

                                @if($review)
                                    <div class="space-y-0.5">
                                        <x-ui.star-rating :rating="$review->rating" size="xs" />
                                        @if($review->comment)
                                            <p class="text-xs text-ink-secondary italic line-clamp-2">"{{ $review->comment }}"</p>
                                        @endif
                                    </div>
                                @endif

                                <div class="flex flex-wrap items-center gap-1.5 pt-1">
                                    <form action="{{ route('readings.upsert', $item->id) }}" method="POST" class="inline">
                                        @csrf
                                        <select name="status" onchange="this.form.submit()" class="bg-surface border border-border-subtle rounded-lg px-2 py-1.5 text-xs font-medium text-ink cursor-pointer">
                                            <option value="want_to_read" {{ $statusKey === 'want_to_read' ? 'selected' : '' }}>{{ __('Quero ler') }}</option>
                                            <option value="reading" {{ $statusKey === 'reading' ? 'selected' : '' }}>{{ __('Lendo agora') }}</option>
                                            <option value="read" {{ $statusKey === 'read' ? 'selected' : '' }}>{{ __('Já li') }}</option>
                                            <option value="none">{{ __('Remover') }}</option>
                                        </select>
                                    </form>
                                    <x-ui.button variant="amber" size="xs" :href="route('catalog.show', $item->id) . '#reviews-section'">
                                        {{ $review ? __('Editar nota') : __('Avaliar') }}
                                    </x-ui.button>
                                    <x-ui.button variant="secondary" size="xs"
                                        onclick="openBiblioShareFromElement(this)"
                                        data-share-heading="{{ __('Compartilhar Leitura') }}"
                                        data-share-title="{{ $item->title }}"
                                        data-share-text="{{ $itemShareText }}"
                                        data-share-url="{{ $itemUrl }}"
                                        data-share-author="{{ $author }}"
                                        data-share-cover="{{ $cover ?? '' }}"
                                        data-share-rating="{{ $review?->rating ?? 0 }}"
                                        data-share-review="{{ $review?->comment ?? '' }}">
                                        {{ __('Compartilhar') }}
                                    </x-ui.button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>
    @endforeach
</div>

@include('partials.share-modal', [
    'defaultShareHeading' => __('Compartilhar Minha Estante'),
    'defaultShareTitle' => __('Leituras de :name', ['name' => $user->name]),
    'defaultShareText' => $shareText,
    'defaultShareUrl' => $publicShareUrl ?: route('readings.index'),
    'defaultShareLinks' => !empty($shareLinks) ? $shareLinks : null,
])
@endsection
