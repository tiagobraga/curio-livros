@extends('layouts.app')

@section('title', __('Gerenciamento de Unidades'))

@section('content')
<div class="space-y-5">
    <x-ui.page-header
        :title="__('Bibliotecas / Unidades')"
        :subtitle="__('Cadastre e gerencie as bibliotecas do Biblió.')"
    >
        <x-slot:actions>
            <x-ui.button variant="primary" size="sm" :href="route('libraries.create')">+ {{ __('Nova Biblioteca') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if($libraries->isEmpty())
        <x-ui.empty-state :title="__('Nenhuma unidade cadastrada')" :description="__('Clique acima para cadastrar a primeira biblioteca.')" />
    @else
        <!-- Mobile Cards -->
        <div class="space-y-2.5 md:hidden">
            @foreach($libraries as $lib)
                <x-ui.card padding="sm" class="space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h3 class="font-bold text-sm text-ink truncate">{{ $lib->name }}</h3>
                            <p class="text-[11px] text-ink-muted font-mono">#{{ $lib->id }} · {{ $lib->created_at->format('d/m/Y') }}</p>
                        </div>
                        <x-ui.badge :tone="$lib->is_active ? 'success' : 'danger'" size="xs">{{ $lib->is_active ? __('Ativa') : __('Inativa') }}</x-ui.badge>
                    </div>
                    <div class="flex gap-2 pt-2 border-t border-border-subtle/70">
                        <x-ui.button variant="secondary" size="sm" :href="route('libraries.edit', $lib->id)" class="flex-1">{{ __('Editar') }}</x-ui.button>
                        <form action="{{ route('libraries.destroy', $lib->id) }}" method="POST" class="inline">
                            @csrf
                            @method('DELETE')
                            <x-ui.button type="submit" variant="danger-outline" size="sm"
                                onclick="return confirm('{{ __('Deseja realmente excluir esta biblioteca? A exclusão só será permitida se não houverem exemplares físicos associados.') }}')">
                                {{ __('Excluir') }}
                            </x-ui.button>
                        </form>
                    </div>
                </x-ui.card>
            @endforeach
        </div>

        <!-- Desktop Table -->
        <x-ui.card padding="md" class="hidden md:block">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-border-subtle text-ink-muted text-xs uppercase tracking-wider font-bold">
                            <th class="py-3 px-3">ID</th>
                            <th class="py-3 px-3">{{ __('Nome') }}</th>
                            <th class="py-3 px-3">{{ __('Status') }}</th>
                            <th class="py-3 px-3">{{ __('Cadastro') }}</th>
                            <th class="py-3 px-3 text-right">{{ __('Ações') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle/60 text-sm">
                        @foreach($libraries as $lib)
                            <tr class="hover:bg-surface-subtle/60 transition">
                                <td class="py-3 px-3 text-ink-muted font-mono text-xs">#{{ $lib->id }}</td>
                                <td class="py-3 px-3 font-semibold text-ink">{{ $lib->name }}</td>
                                <td class="py-3 px-3"><x-ui.badge :tone="$lib->is_active ? 'success' : 'danger'" size="xs">{{ $lib->is_active ? __('Ativa') : __('Inativa') }}</x-ui.badge></td>
                                <td class="py-3 px-3 text-ink-muted text-xs">{{ $lib->created_at->format('d/m/Y') }}</td>
                                <td class="py-3 px-3 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <x-ui.button variant="secondary" size="xs" :href="route('libraries.edit', $lib->id)">{{ __('Editar') }}</x-ui.button>
                                        <form action="{{ route('libraries.destroy', $lib->id) }}" method="POST" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.button type="submit" variant="danger-outline" size="xs"
                                                onclick="return confirm('{{ __('Deseja realmente excluir esta biblioteca? A exclusão só será permitida se não houverem exemplares físicos associados.') }}')">
                                                {{ __('Excluir') }}
                                            </x-ui.button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>

        <div class="pt-1">{{ $libraries->links() }}</div>
    @endif
</div>
@endsection
