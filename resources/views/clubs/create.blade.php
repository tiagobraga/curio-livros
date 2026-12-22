@extends('layouts.app')

@section('title', __('Criar Clube de Leitura'))

@section('content')
<div class="max-w-2xl mx-auto space-y-5">
    <a href="{{ route('clubs.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-muted hover:text-primary transition py-1">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
        </svg>
        {{ __('Voltar para clubes') }}
    </a>

    <x-ui.page-header
        :title="__('Criar Clube de Leitura')"
        :subtitle="__('Escolha um nome, defina se é aberto ou por convite e opcionalmente escolha o livro do mês.')"
    />

    <x-ui.card padding="lg">
        <form action="{{ route('clubs.store') }}" method="POST" class="space-y-5">
            @csrf

            <x-ui.field :label="__('Nome do Clube')" for="name" :required="true" :error="$errors->first('name')">
                <x-ui.input type="text" id="name" name="name" required maxlength="120" :value="old('name')" :placeholder="__('Ex: Clube de Ficção Brasileira')" />
            </x-ui.field>

            <x-ui.field :label="__('Descrição (opcional)')" for="description" :error="$errors->first('description')" :hint="__('Conte o propósito do grupo ou a frequência dos encontros.')">
                <x-ui.textarea id="description" name="description" rows="3" maxlength="1000" :placeholder="__('Um espaço para ler e conversar juntos...')">{{ old('description') }}</x-ui.textarea>
            </x-ui.field>

            <x-ui.field :label="__('Visibilidade')" for="visibility" :required="true" :error="$errors->first('visibility')">
                <x-ui.select id="visibility" name="visibility" required>
                    <option value="public" {{ old('visibility', 'public') === 'public' ? 'selected' : '' }}>{{ __('Público — qualquer leitor pode encontrar e entrar') }}</option>
                    <option value="private" {{ old('visibility') === 'private' ? 'selected' : '' }}>{{ __('Privado — somente com link ou código de convite') }}</option>
                </x-ui.select>
            </x-ui.field>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-border-subtle">
                <x-ui.field :label="__('Livro do mês (opcional)')" for="current_book_id" :error="$errors->first('current_book_id')">
                    <x-ui.select id="current_book_id" name="current_book_id">
                        <option value="">{{ __('Definir depois') }}</option>
                        @foreach($books as $book)
                            <option value="{{ $book->id }}" {{ (string) old('current_book_id') === (string) $book->id ? 'selected' : '' }}>{{ $book->title }}</option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>

                <x-ui.field :label="__('Meta de leitura (opcional)')" for="current_book_deadline" :error="$errors->first('current_book_deadline')">
                    <x-ui.input type="date" id="current_book_deadline" name="current_book_deadline" :value="old('current_book_deadline')" />
                </x-ui.field>
            </div>

            <div class="flex flex-col-reverse sm:flex-row justify-end gap-2.5 pt-4 border-t border-border-subtle">
                <x-ui.button variant="secondary" :href="route('clubs.index')">{{ __('Cancelar') }}</x-ui.button>
                <x-ui.button type="submit" variant="primary">{{ __('Criar clube') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</div>
@endsection
