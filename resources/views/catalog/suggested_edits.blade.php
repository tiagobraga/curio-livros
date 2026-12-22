@extends('layouts.app')

@section('title', __('Fila de Moderação de Metadados'))

@section('content')
<div class="space-y-5">
    <x-ui.page-header
        :title="__('Fila de Moderação de Metadados')"
        :subtitle="__('Revise e aprove alterações sugeridas nas obras do catálogo central.')"
    />

    @if($suggestions->isEmpty())
        <x-ui.empty-state :title="__('Tudo em ordem!')" :description="__('Não há sugestões de edições aguardando aprovação no momento.')" />
    @else
        <div class="space-y-4">
            @foreach($suggestions as $sug)
                @php
                    $item = $sug->centralItem;
                    $currentMeta = $item->metadata ?? [];
                    $suggestedMeta = $sug->metadata ?? [];
                    $fieldsToCompare = [
                        'title' => __('Título'),
                        'author' => __('Autor'),
                        'publisher' => __('Editora'),
                        'publication_year' => __('Ano de Publicação'),
                        'pages' => __('Páginas'),
                        'isbn' => __('ISBN'),
                        'subjects' => __('Assuntos / Tags'),
                        'description' => __('Sinopse / Resumo'),
                        'cover_url' => __('URL da Capa')
                    ];
                    $hasDiffs = false;
                @endphp

                <x-ui.card class="space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-border-subtle">
                        <div>
                            <x-ui.badge tone="warning" size="xs">{{ __('Sugestão') }} #{{ $sug->id }}</x-ui.badge>
                            <h2 class="text-base font-bold text-ink mt-1">
                                <a href="{{ route('catalog.show', $item->id) }}" class="text-primary hover:underline">{{ $item->title }}</a>
                            </h2>
                        </div>
                        <div class="text-xs text-ink-muted sm:text-right">
                            <span class="font-semibold text-ink">{{ $sug->user->name }}</span>
                            <x-ui.badge tone="neutral" size="xs" class="ml-1">{{ $sug->user->role === 'manager' ? __('Gestor') : __('Atendente') }}</x-ui.badge>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs sm:text-sm">
                            <thead>
                                <tr class="border-b border-border-subtle text-ink-muted text-[11px] uppercase font-bold">
                                    <th class="py-2 px-2.5">{{ __('Campo') }}</th>
                                    <th class="py-2 px-2.5 text-red-700 bg-red-50/60">{{ __('Atual') }}</th>
                                    <th class="py-2 px-2.5 text-emerald-800 bg-emerald-50/60">{{ __('Sugerido') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border-subtle/50">
                                @foreach($fieldsToCompare as $field => $label)
                                    @php
                                        $currVal = $currentMeta[$field] ?? '';
                                        if (is_array($currVal)) $currVal = implode(', ', $currVal);
                                        $sugVal = $suggestedMeta[$field] ?? '';
                                        if (is_array($sugVal)) $sugVal = implode(', ', $sugVal);
                                        $isDiff = trim((string) $currVal) !== trim((string) $sugVal);
                                        if ($isDiff) $hasDiffs = true;
                                    @endphp
                                    @if($isDiff)
                                        <tr>
                                            <td class="py-2.5 px-2.5 font-semibold text-ink-secondary">{{ $label }}</td>
                                            <td class="py-2.5 px-2.5 bg-red-50/25 text-ink-muted line-through break-words">{{ $currVal ?: __('(Vazio)') }}</td>
                                            <td class="py-2.5 px-2.5 bg-emerald-50/25 text-ink font-medium break-words">{{ $sugVal ?: __('(Vazio)') }}</td>
                                        </tr>
                                    @endif
                                @endforeach
                                @if(!$hasDiffs)
                                    <tr><td colspan="3" class="py-4 text-center text-ink-muted italic">{{ __('Nenhuma diferença detectada.') }}</td></tr>
                                @endif
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2 pt-3 border-t border-border-subtle">
                        <form action="{{ route('catalog.suggested_edits.reject', $sug->id) }}" method="POST">
                            @csrf
                            <x-ui.button type="submit" variant="danger-outline" size="sm">{{ __('Rejeitar Alteração') }}</x-ui.button>
                        </form>
                        <form action="{{ route('catalog.suggested_edits.approve', $sug->id) }}" method="POST">
                            @csrf
                            <x-ui.button type="submit" variant="primary" size="sm">{{ __('Aprovar e Mesclar') }}</x-ui.button>
                        </form>
                    </div>
                </x-ui.card>
            @endforeach
        </div>
    @endif
</div>
@endsection
