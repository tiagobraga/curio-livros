@extends('layouts.app')

@section('title', __('Meus Empréstimos'))

@section('content')
<div class="space-y-5 max-w-5xl mx-auto">
    <x-ui.page-header
        :title="__('Meus Empréstimos')"
        :subtitle="__('Acompanhe os livros emprestados, avalie e compartilhe suas leituras.')"
    >
        <x-slot:actions>
            <x-ui.button variant="primary" size="sm" :href="route('readings.create')">
                + {{ __('Registrar leitura') }}
            </x-ui.button>
            <x-ui.button variant="secondary" size="sm" :href="route('readings.index')">
                {{ __('Minhas Leituras') }}
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if($loans->isEmpty())
        <x-ui.empty-state
            :title="__('Nenhum empréstimo registrado')"
            :description="__('Você ainda não possui registros de empréstimos em nenhuma biblioteca. Se leu um livro emprestado por fora, registre em Minhas Leituras!')"
        >
            <x-slot:actions>
                <x-ui.button variant="primary" size="sm" :href="route('readings.create')">
                    + {{ __('Registrar livro lido emprestado') }}
                </x-ui.button>
            </x-slot:actions>
        </x-ui.empty-state>
    @else
        <!-- Mobile Cards (< md) -->
        <div class="space-y-3 md:hidden">
            @foreach($loans as $loan)
                @php
                    $item = $loan->localCopy->centralItem;
                    $review = ($userReviews ?? collect())->get($item->id);
                    $isOverdue = $loan->isOverdue();
                    $isDueToday = $loan->isDueToday();
                    $author = $item->metadata['author'] ?? '';
                    $cover = $item->metadata['cover_url'] ?? null;
                    $shareUrl = $item->share_code ? route('catalog.shared', $item->share_code) : route('catalog.show', $item->id);
                    $shareText = \App\Support\ShareHelper::buildBookShareText($item->title, $author);
                @endphp
                <x-ui.card padding="sm" class="space-y-3">
                    <div class="flex gap-3 items-start">
                        <x-ui.book-cover :src="$cover" :alt="$item->title" size="xs" />
                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex items-start justify-between gap-2">
                                <a href="{{ route('catalog.show', $item->id) }}" class="font-bold text-sm text-ink hover:text-primary line-clamp-2 leading-snug">{{ $item->title }}</a>
                                @if($loan->return_date)
                                    <x-ui.badge tone="success" size="xs">{{ __('Devolvido') }}</x-ui.badge>
                                @elseif($isOverdue)
                                    <x-ui.badge tone="danger" size="xs">{{ __('Atrasado') }}</x-ui.badge>
                                @elseif($isDueToday)
                                    <x-ui.badge tone="warning" size="xs">{{ __('Vence hoje') }}</x-ui.badge>
                                @else
                                    <x-ui.badge tone="info" size="xs">{{ __('Emprestado') }}</x-ui.badge>
                                @endif
                            </div>
                            <p class="text-xs text-ink-muted truncate">{{ $loan->localCopy->library->name }}</p>
                            <p class="text-xs text-ink-secondary">
                                {{ __('Prazo:') }} <strong class="{{ $isOverdue ? 'text-red-600' : '' }}">{{ $loan->due_date->format('d/m/Y') }}</strong>
                                @if($loan->return_date)
                                    · {{ __('Devolvido em') }} {{ $loan->return_date->format('d/m/Y') }}
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pt-1 border-t border-border-subtle/70">
                        <x-ui.button variant="amber" size="sm" :href="route('catalog.show', $item->id) . '#reviews-section'" class="flex-1">
                            {{ $review ? __('Ver avaliação') : __('Avaliar') }}
                        </x-ui.button>
                        <x-ui.button variant="secondary" size="sm" class="flex-1"
                            onclick="openBiblioShareFromElement(this)"
                            data-share-heading="{{ __('Compartilhar Obra') }}"
                            data-share-title="{{ $item->title }}"
                            data-share-text="{{ $shareText }}"
                            data-share-url="{{ $shareUrl }}"
                            data-share-author="{{ $author }}"
                            data-share-cover="{{ $cover ?? '' }}"
                            data-share-rating="{{ $review?->rating ?? 0 }}"
                            data-share-review="{{ $review?->comment ?? '' }}">
                            {{ __('Compartilhar') }}
                        </x-ui.button>
                    </div>
                </x-ui.card>
            @endforeach
        </div>

        <!-- Desktop Table (md+) -->
        <x-ui.card padding="md" class="hidden md:block">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-border-subtle text-ink-muted text-xs uppercase tracking-wider font-bold">
                            <th class="py-3 px-3">{{ __('Livro') }}</th>
                            <th class="py-3 px-3">{{ __('Unidade') }}</th>
                            <th class="py-3 px-3">{{ __('Data Empréstimo') }}</th>
                            <th class="py-3 px-3">{{ __('Data Limite') }}</th>
                            <th class="py-3 px-3">{{ __('Data Devolução') }}</th>
                            <th class="py-3 px-3">{{ __('Status') }}</th>
                            <th class="py-3 px-3 text-right">{{ __('Ações') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle/60 text-sm">
                        @foreach($loans as $loan)
                            @php
                                $item = $loan->localCopy->centralItem;
                                $review = ($userReviews ?? collect())->get($item->id);
                                $isOverdue = $loan->isOverdue();
                                $isDueToday = $loan->isDueToday();
                                $author = $item->metadata['author'] ?? '';
                                $cover = $item->metadata['cover_url'] ?? '';
                                $shareUrl = $item->share_code ? route('catalog.shared', $item->share_code) : route('catalog.show', $item->id);
                                $shareText = \App\Support\ShareHelper::buildBookShareText($item->title, $author);
                            @endphp
                            <tr class="hover:bg-surface-subtle/60 transition">
                                <td class="py-3 px-3">
                                    <a href="{{ route('catalog.show', $item->id) }}" class="text-primary hover:underline font-semibold">{{ $item->title }}</a>
                                    <div class="text-[11px] text-ink-muted">ISBN: {{ $item->isbn ?? __('Sem ISBN') }}</div>
                                </td>
                                <td class="py-3 px-3 text-ink-secondary text-xs">{{ $loan->localCopy->library->name }}</td>
                                <td class="py-3 px-3 text-ink-secondary text-xs">
                                    {{ $loan->loan_date->format('d/m/Y') }}
                                    <span class="block text-[10px] text-ink-muted">{{ __('por') }} {{ $loan->attendant->name }}</span>
                                </td>
                                <td class="py-3 px-3 text-xs font-semibold {{ $isOverdue ? 'text-red-600' : ($isDueToday ? 'text-amber-700' : 'text-ink-secondary') }}">
                                    {{ $loan->due_date->format('d/m/Y') }}
                                </td>
                                <td class="py-3 px-3 text-ink-muted text-xs">{{ $loan->return_date ? $loan->return_date->format('d/m/Y') : '—' }}</td>
                                <td class="py-3 px-3">
                                    @if($loan->return_date)
                                        <x-ui.badge tone="success" size="xs">{{ __('Devolvido') }}</x-ui.badge>
                                    @elseif($isOverdue)
                                        <x-ui.badge tone="danger" size="xs">{{ __('Atrasado') }}</x-ui.badge>
                                    @elseif($isDueToday)
                                        <x-ui.badge tone="warning" size="xs">{{ __('Vence hoje') }}</x-ui.badge>
                                    @else
                                        <x-ui.badge tone="info" size="xs">{{ __('Emprestado') }}</x-ui.badge>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-right">
                                    <div class="inline-flex items-center gap-1.5 justify-end">
                                        <x-ui.button variant="amber" size="xs" :href="route('catalog.show', $item->id) . '#reviews-section'">
                                            {{ $review ? __('Ver avaliação') : __('Avaliar') }}
                                        </x-ui.button>
                                        <x-ui.button variant="secondary" size="xs"
                                            onclick="openBiblioShareFromElement(this)"
                                            data-share-heading="{{ __('Compartilhar Obra') }}"
                                            data-share-title="{{ $item->title }}"
                                            data-share-text="{{ $shareText }}"
                                            data-share-url="{{ $shareUrl }}"
                                            data-share-author="{{ $author }}"
                                            data-share-cover="{{ $cover }}"
                                            data-share-rating="{{ $review?->rating ?? 0 }}"
                                            data-share-review="{{ $review?->comment ?? '' }}">
                                            {{ __('Compartilhar') }}
                                        </x-ui.button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>

        <div class="pt-1">
            {{ $loans->links() }}
        </div>
    @endif
</div>

@include('partials.share-modal')
@endsection
