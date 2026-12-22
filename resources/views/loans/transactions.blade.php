@extends('layouts.app')

@section('title', __('Histórico de Transações'))

@section('content')
<div class="space-y-5">
    <x-ui.page-header
        :title="__('Histórico de Transações')"
        :subtitle="__('Monitore empréstimos, devoluções, novos leitores e livros cadastrados.')"
        :back-url="route('dashboard')"
        :back-label="__('Voltar ao início')"
    />

    <x-ui.card padding="sm">
        <form action="{{ route('transactions.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
            <x-ui.field :label="__('Biblioteca / Estante')" for="library_id">
                <x-ui.select id="library_id" name="library_id">
                    <option value="">{{ __('Todas as unidades') }}</option>
                    @foreach($libraries as $lib)
                        <option value="{{ $lib->id }}" {{ $libraryFilter == $lib->id ? 'selected' : '' }}>{{ $lib->name }}</option>
                    @endforeach
                </x-ui.select>
            </x-ui.field>

            <x-ui.field :label="__('Tipo')" for="type">
                <x-ui.select id="type" name="type">
                    <option value="">{{ __('Todos os tipos') }}</option>
                    <option value="loan" {{ $typeFilter === 'loan' ? 'selected' : '' }}>{{ __('Empréstimos') }}</option>
                    <option value="return" {{ $typeFilter === 'return' ? 'selected' : '' }}>{{ __('Devoluções') }}</option>
                    <option value="overdue" {{ $typeFilter === 'overdue' ? 'selected' : '' }}>{{ __('Atrasos') }}</option>
                    <option value="new_user" {{ $typeFilter === 'new_user' ? 'selected' : '' }}>{{ __('Novos usuários') }}</option>
                    <option value="new_book" {{ $typeFilter === 'new_book' ? 'selected' : '' }}>{{ __('Novos livros') }}</option>
                </x-ui.select>
            </x-ui.field>

            <div class="flex gap-2">
                <x-ui.button type="submit" variant="primary" size="md" class="flex-1">{{ __('Filtrar') }}</x-ui.button>
                @if($libraryFilter || $typeFilter)
                    <x-ui.button variant="ghost" size="md" :href="route('transactions.index')">{{ __('Limpar') }}</x-ui.button>
                @endif
            </div>
        </form>
    </x-ui.card>

    @if($transactions->isEmpty())
        <x-ui.empty-state :title="__('Nenhuma transação encontrada')" :description="__('Nenhum evento registrado corresponde aos filtros aplicados.')" />
    @else
        <!-- Mobile Cards -->
        <div class="space-y-2.5 md:hidden">
            @foreach($transactions as $tx)
                <x-ui.card padding="sm" class="space-y-1.5 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <x-ui.badge :tone="match($tx->type) { 'loan' => 'info', 'return' => 'success', 'overdue' => 'danger', 'new_book' => 'primary', default => 'neutral' }" size="xs">
                            {{ __($tx->type_label) }}
                        </x-ui.badge>
                        <span class="text-[11px] text-ink-muted">{{ $tx->date->format('d/m/Y H:i') }}</span>
                    </div>
                    <p class="text-ink-secondary">{{ $tx->description }}</p>
                    <p class="text-[11px] text-ink-muted">{{ $tx->library_name }}</p>
                </x-ui.card>
            @endforeach
        </div>

        <!-- Desktop Table -->
        <x-ui.card padding="md" class="hidden md:block">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-border-subtle text-ink-muted text-xs uppercase tracking-wider font-bold">
                            <th class="py-3 px-3">{{ __('Tipo') }}</th>
                            <th class="py-3 px-3">{{ __('Descrição') }}</th>
                            <th class="py-3 px-3">{{ __('Unidade') }}</th>
                            <th class="py-3 px-3">{{ __('Data / Hora') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle/60 text-sm">
                        @foreach($transactions as $tx)
                            <tr class="hover:bg-surface-subtle/60 transition">
                                <td class="py-3 px-3">
                                    <x-ui.badge :tone="match($tx->type) { 'loan' => 'info', 'return' => 'success', 'overdue' => 'danger', 'new_book' => 'primary', default => 'neutral' }" size="xs">
                                        {{ __($tx->type_label) }}
                                    </x-ui.badge>
                                </td>
                                <td class="py-3 px-3 text-ink-secondary text-xs">
                                    @if($tx->book_id)
                                        <a href="{{ route('catalog.show', $tx->book_id) }}" class="text-primary hover:underline font-semibold">{{ $tx->book_title }}</a> —
                                    @endif
                                    {{ $tx->description }}
                                </td>
                                <td class="py-3 px-3 text-xs text-ink-muted">{{ $tx->library_name }}</td>
                                <td class="py-3 px-3 text-xs text-ink-muted">{{ $tx->date->format('d/m/Y H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>

        <div class="pt-1">{{ $transactions->links() }}</div>
    @endif
</div>
@endsection
