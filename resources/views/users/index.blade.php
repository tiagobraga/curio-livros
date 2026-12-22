@extends('layouts.app')

@php
    $authUser = Auth::user();
    $isPersonalMode = $authUser->isPersonalLibraryMode();
@endphp

@section('title', $isPersonalMode ? __('Amigos e Leitores') : __('Gerenciamento de Usuários'))

@section('content')
<div class="space-y-5">
    <x-ui.page-header
        :title="$isPersonalMode ? __('Amigos e Leitores') : __('Gerenciamento de Usuários')"
        :subtitle="$isPersonalMode ? __('Pessoas que podem pegar seus livros emprestados ou ajudar na sua estante.') : __('Cadastre e gerencie leitores e equipe de atendimento da biblioteca.')"
    >
        @if($authUser->role !== 'curator')
            <x-slot:actions>
                <x-ui.button variant="primary" size="sm" :href="route('users.create')">
                    + {{ $isPersonalMode ? __('Novo amigo / leitor') : __('Novo Usuário') }}
                </x-ui.button>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    @if(isset($pendingRequests) && $pendingRequests->isNotEmpty())
        <x-ui.card class="space-y-4 border-amber-200 bg-amber-50/30">
            <div>
                <h2 class="text-base font-bold text-ink">{{ __('Solicitações de Vínculo Pendentes') }}</h2>
                <p class="text-xs text-ink-muted">{{ __('Aprove ou rejeite as solicitações de acesso à sua estante.') }}</p>
            </div>

            <!-- Mobile cards -->
            <div class="space-y-2.5 md:hidden">
                @foreach($pendingRequests as $req)
                    <div class="p-3.5 rounded-2xl bg-surface border border-border-subtle space-y-2.5">
                        <div>
                            <strong class="block text-sm text-ink">{{ $req->user->name }}</strong>
                            <span class="block text-xs text-ink-muted">{{ $req->user->email }}</span>
                            <span class="block text-xs text-ink-secondary mt-1">{{ $req->library->name }} · {{ $req->created_at->format('d/m/Y') }}</span>
                        </div>
                        <div class="flex gap-2">
                            <form action="{{ route('users.requests.approve', $req->id) }}" method="POST" class="flex-1">
                                @csrf
                                <x-ui.button type="submit" variant="primary" size="sm" :full-width="true">{{ __('Aprovar') }}</x-ui.button>
                            </form>
                            <form action="{{ route('users.requests.reject', $req->id) }}" method="POST" class="flex-1">
                                @csrf
                                <x-ui.button type="submit" variant="danger-outline" size="sm" :full-width="true">{{ __('Rejeitar') }}</x-ui.button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Desktop table -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-border-subtle text-ink-muted text-xs font-bold uppercase tracking-wider">
                            <th class="py-2.5 px-3">{{ __('Usuário') }}</th>
                            <th class="py-2.5 px-3">{{ __('Papel') }}</th>
                            <th class="py-2.5 px-3">{{ __('Biblioteca Solicitada') }}</th>
                            <th class="py-2.5 px-3">{{ __('Data') }}</th>
                            <th class="py-2.5 px-3 text-right">{{ __('Ações') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle/60 text-sm">
                        @foreach($pendingRequests as $req)
                            <tr>
                                <td class="py-2.5 px-3">
                                    <span class="font-semibold text-ink block">{{ $req->user->name }}</span>
                                    <span class="text-xs text-ink-muted">{{ $req->user->email }}</span>
                                </td>
                                <td class="py-2.5 px-3">
                                    <x-ui.badge tone="info" size="xs">
                                        {{ $req->user->role === 'manager' ? __('Gestor') : ($req->user->role === 'attendant' ? __('Atendente') : __('Leitor')) }}
                                    </x-ui.badge>
                                </td>
                                <td class="py-2.5 px-3 text-ink-secondary">{{ $req->library->name }}</td>
                                <td class="py-2.5 px-3 text-ink-muted text-xs">{{ $req->created_at->format('d/m/Y H:i') }}</td>
                                <td class="py-2.5 px-3 text-right">
                                    <div class="inline-flex gap-1.5">
                                        <form action="{{ route('users.requests.approve', $req->id) }}" method="POST" class="inline">
                                            @csrf
                                            <x-ui.button type="submit" variant="primary" size="xs">{{ __('Aprovar') }}</x-ui.button>
                                        </form>
                                        <form action="{{ route('users.requests.reject', $req->id) }}" method="POST" class="inline">
                                            @csrf
                                            <x-ui.button type="submit" variant="danger-outline" size="xs">{{ __('Rejeitar') }}</x-ui.button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    @endif

    <!-- Role Pills & Search -->
    <div class="flex flex-col sm:flex-row gap-3 sm:items-center justify-between">
        <x-ui.filter-pills>
            <a href="{{ route('users.index', ['role' => '', 'search' => $search]) }}"
               class="px-3.5 py-1.5 rounded-full text-xs font-semibold border whitespace-nowrap transition {{ !$roleFilter ? 'bg-primary text-white border-primary' : 'bg-surface text-ink-secondary border-border-subtle' }}">
                {{ __('Todos') }}
            </a>
            <a href="{{ route('users.index', ['role' => 'user', 'search' => $search]) }}"
               class="px-3.5 py-1.5 rounded-full text-xs font-semibold border whitespace-nowrap transition {{ $roleFilter === 'user' ? 'bg-primary text-white border-primary' : 'bg-surface text-ink-secondary border-border-subtle' }}">
                {{ __('Leitores') }}
            </a>
            <a href="{{ route('users.index', ['role' => 'attendant', 'search' => $search]) }}"
               class="px-3.5 py-1.5 rounded-full text-xs font-semibold border whitespace-nowrap transition {{ $roleFilter === 'attendant' ? 'bg-primary text-white border-primary' : 'bg-surface text-ink-secondary border-border-subtle' }}">
                {{ __('Atendentes') }}
            </a>
            @if($authUser->isAdmin())
                <a href="{{ route('users.index', ['role' => 'manager', 'search' => $search]) }}"
                   class="px-3.5 py-1.5 rounded-full text-xs font-semibold border whitespace-nowrap transition {{ $roleFilter === 'manager' ? 'bg-primary text-white border-primary' : 'bg-surface text-ink-secondary border-border-subtle' }}">
                    {{ __('Gestores') }}
                </a>
                <a href="{{ route('users.index', ['role' => 'admin', 'search' => $search]) }}"
                   class="px-3.5 py-1.5 rounded-full text-xs font-semibold border whitespace-nowrap transition {{ $roleFilter === 'admin' ? 'bg-primary text-white border-primary' : 'bg-surface text-ink-secondary border-border-subtle' }}">
                    {{ __('Administradores') }}
                </a>
            @endif
        </x-ui.filter-pills>

        <form action="{{ route('users.index') }}" method="GET" class="flex gap-2 w-full sm:w-auto">
            @if($roleFilter)
                <input type="hidden" name="role" value="{{ $roleFilter }}">
            @endif
            <x-ui.input type="text" name="search" value="{{ $search }}" :placeholder="__('Buscar nome ou e-mail...')" class="bg-surface sm:w-60" />
            <x-ui.button type="submit" variant="secondary" size="md">{{ __('Buscar') }}</x-ui.button>
        </form>
    </div>

    @if($users->isEmpty())
        <x-ui.empty-state
            :title="$isPersonalMode ? __('Nenhum amigo ou leitor cadastrado') : __('Nenhum usuário cadastrado')"
            :description="__('Nenhum registro corresponde aos filtros selecionados.')"
        />
    @else
        <!-- Mobile Cards (< md) -->
        <div class="space-y-2.5 md:hidden">
            @foreach($users as $u)
                @php
                    $roleTone = match($u->role) {
                        'admin' => 'danger',
                        'manager' => 'primary',
                        'curator' => 'info',
                        'attendant' => 'warning',
                        default => 'neutral',
                    };
                    $roleText = match($u->role) {
                        'admin' => __('Administrador'),
                        'manager' => __('Gestor'),
                        'curator' => __('Curador'),
                        'attendant' => __('Atendente'),
                        default => __('Leitor'),
                    };
                @endphp
                <x-ui.card padding="sm" class="space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h3 class="font-bold text-sm text-ink truncate">
                                {{ $u->name }}
                                @if($authUser->id === $u->id)
                                    <span class="text-xs font-semibold text-primary">({{ __('Você') }})</span>
                                @endif
                            </h3>
                            <p class="text-xs text-ink-muted truncate">{{ str_ends_with(strtolower($u->email), '@local.biblio.invalid') ? ($u->phone ?: __('Cadastro rápido')) : $u->email }}</p>
                            @if($u->libraries->isNotEmpty())
                                <p class="text-[11px] text-ink-secondary mt-0.5 truncate">{{ $u->libraries->pluck('name')->implode(', ') }}</p>
                            @endif
                        </div>
                        <x-ui.badge :tone="$roleTone" size="xs">{{ $roleText }}</x-ui.badge>
                    </div>

                    @if($authUser->canEditUser($u))
                        <div class="flex gap-2 pt-2 border-t border-border-subtle/70">
                            <x-ui.button variant="secondary" size="sm" :href="route('users.edit', $u->id)" class="flex-1">
                                {{ $authUser->role === 'curator' ? __('Visualizar') : __('Editar') }}
                            </x-ui.button>
                            @if($authUser->role !== 'curator' && $authUser->id !== $u->id)
                                <form action="{{ route('users.destroy', $u->id) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.button type="submit" variant="danger-outline" size="sm"
                                        onclick="return confirm('{{ __('Deseja realmente excluir este usuário? Todos os empréstimos vinculados a ele serão impactados.') }}')">
                                        {{ __('Excluir') }}
                                    </x-ui.button>
                                </form>
                            @endif
                        </div>
                    @endif
                </x-ui.card>
            @endforeach
        </div>

        <!-- Desktop Table (md+) -->
        <x-ui.card padding="md" class="hidden md:block">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-border-subtle text-ink-muted text-xs uppercase tracking-wider font-bold">
                            <th class="py-3 px-3">{{ __('Nome') }}</th>
                            <th class="py-3 px-3">{{ __('E-mail / Contato') }}</th>
                            <th class="py-3 px-3">{{ __('Papel') }}</th>
                            <th class="py-3 px-3">{{ __('Biblioteca / Estante') }}</th>
                            <th class="py-3 px-3 text-right">{{ __('Ações') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle/60 text-sm">
                        @foreach($users as $u)
                            @php
                                $roleTone = match($u->role) {
                                    'admin' => 'danger',
                                    'manager' => 'primary',
                                    'curator' => 'info',
                                    'attendant' => 'warning',
                                    default => 'neutral',
                                };
                                $roleText = match($u->role) {
                                    'admin' => __('Administrador'),
                                    'manager' => __('Gestor'),
                                    'curator' => __('Curador'),
                                    'attendant' => __('Atendente'),
                                    default => __('Leitor'),
                                };
                            @endphp
                            <tr class="hover:bg-surface-subtle/60 transition">
                                <td class="py-3 px-3 font-semibold text-ink">
                                    {{ $u->name }}
                                    @if($authUser->id === $u->id)
                                        <x-ui.badge tone="info" size="xs" class="ml-1.5">{{ __('Você') }}</x-ui.badge>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-ink-secondary text-xs">{{ str_ends_with(strtolower($u->email), '@local.biblio.invalid') ? ($u->phone ?: __('Cadastro rápido')) : $u->email }}</td>
                                <td class="py-3 px-3"><x-ui.badge :tone="$roleTone" size="xs">{{ $roleText }}</x-ui.badge></td>
                                <td class="py-3 px-3 text-xs text-ink-muted">
                                    {{ $u->libraries->isNotEmpty() ? $u->libraries->pluck('name')->implode(', ') : __('Global / Curadoria Central') }}
                                </td>
                                <td class="py-3 px-3 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        @if($authUser->canEditUser($u))
                                            <x-ui.button variant="secondary" size="xs" :href="route('users.edit', $u->id)">
                                                {{ $authUser->role === 'curator' ? __('Visualizar') : __('Editar') }}
                                            </x-ui.button>
                                            @if($authUser->role !== 'curator' && $authUser->id !== $u->id)
                                                <form action="{{ route('users.destroy', $u->id) }}" method="POST" class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <x-ui.button type="submit" variant="danger-outline" size="xs"
                                                        onclick="return confirm('{{ __('Deseja realmente excluir este usuário? Todos os empréstimos vinculados a ele serão impactados.') }}')">
                                                        {{ __('Excluir') }}
                                                    </x-ui.button>
                                                </form>
                                            @endif
                                        @else
                                            <span class="text-xs text-ink-muted">—</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>

        <div class="pt-1">
            {{ $users->links() }}
        </div>
    @endif
</div>
@endsection
