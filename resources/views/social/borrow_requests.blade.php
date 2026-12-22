@extends('layouts.app')

@section('title', __('Pedidos de Empréstimo'))

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <x-ui.page-header
        :title="__('Pedidos de Empréstimo')"
        :subtitle="__('Gerencie solicitações de amigos para livros da sua estante e acompanhe os que você pediu.')"
    />

    <x-ui.filter-pills>
        <a href="{{ route('feed.index') }}" class="px-4 py-2 rounded-full text-xs font-semibold border whitespace-nowrap bg-surface text-ink-secondary border-border-subtle hover:border-border-strong">{{ __('Feed') }}</a>
        <a href="{{ route('explore.index') }}" class="px-4 py-2 rounded-full text-xs font-semibold border whitespace-nowrap bg-surface text-ink-secondary border-border-subtle hover:border-border-strong">{{ __('Explorar') }}</a>
        <a href="{{ route('clubs.index') }}" class="px-4 py-2 rounded-full text-xs font-semibold border whitespace-nowrap bg-surface text-ink-secondary border-border-subtle hover:border-border-strong">{{ __('Clubes de Leitura') }}</a>
        <a href="{{ route('borrow_requests.index') }}" class="px-4 py-2 rounded-full text-xs font-semibold border whitespace-nowrap bg-primary text-white border-primary">{{ __('Pedidos') }}</a>
    </x-ui.filter-pills>

    <!-- Received Requests -->
    @if($receivedRequests->isNotEmpty() || Auth::user()->isAttendant())
        <x-ui.card class="space-y-4">
            <h2 class="text-lg font-bold text-ink">{{ __('Pedidos recebidos') }}</h2>

            @if($receivedRequests->isEmpty())
                <p class="text-sm text-ink-muted">{{ __('Nenhum pedido recebido ainda.') }}</p>
            @else
                <div class="space-y-3">
                    @foreach($receivedRequests as $req)
                        @php
                            $book = $req->localCopy?->centralItem;
                            $tone = match($req->status) {
                                'pending' => 'warning',
                                'approved' => 'success',
                                'rejected' => 'danger',
                                default => 'neutral',
                            };
                            $label = match($req->status) {
                                'pending' => __('Pendente'),
                                'approved' => __('Aprovado'),
                                'rejected' => __('Recusado'),
                                default => __('Cancelado'),
                            };
                        @endphp
                        <div class="p-4 rounded-2xl border border-border-subtle bg-surface-subtle space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-ink">{{ $book?->title ?? __('Livro') }}</p>
                                    <p class="text-xs text-ink-secondary">
                                        {{ __('Pedido por') }}
                                        @if($req->requester?->username)
                                            <a href="{{ route('profile.public', $req->requester->username) }}" class="font-semibold text-primary hover:underline">{{ $req->requester->name }}</a>
                                        @else
                                            <strong>{{ $req->requester?->name }}</strong>
                                        @endif
                                        · {{ $req->library?->name }}
                                    </p>
                                    @if($req->message)
                                        <p class="text-xs text-ink-secondary italic mt-1">"{{ $req->message }}"</p>
                                    @endif
                                </div>
                                <x-ui.badge :tone="$tone" size="xs">{{ $label }}</x-ui.badge>
                            </div>

                            @if($req->status === 'pending')
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-2 border-t border-border-subtle">
                                    <form action="{{ route('borrow_requests.approve', $req->id) }}" method="POST" class="flex flex-col sm:flex-row gap-2">
                                        @csrf
                                        <x-ui.input type="date" name="due_date" min="{{ date('Y-m-d') }}" value="{{ now()->addDays(14)->toDateString() }}" class="bg-surface py-1.5 text-xs" />
                                        <x-ui.button type="submit" variant="primary" size="sm">{{ __('Aprovar') }}</x-ui.button>
                                    </form>
                                    <form action="{{ route('borrow_requests.reject', $req->id) }}" method="POST" class="flex justify-end">
                                        @csrf
                                        <x-ui.button type="submit" variant="danger-outline" size="sm">{{ __('Recusar') }}</x-ui.button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>
    @endif

    <!-- Sent Requests -->
    <x-ui.card class="space-y-4">
        <h2 class="text-lg font-bold text-ink">{{ __('Pedidos enviados por mim') }}</h2>

        @if($sentRequests->isEmpty())
            <x-ui.empty-state :title="__('Nenhum pedido enviado')" :description="__('Ao explorar livros de outras estantes públicas, você pode pedir emprestado direto por aqui.')" />
        @else
            <div class="space-y-3">
                @foreach($sentRequests as $req)
                    @php
                        $book = $req->localCopy?->centralItem;
                        $tone = match($req->status) {
                            'pending' => 'warning',
                            'approved' => 'success',
                            'rejected' => 'danger',
                            default => 'neutral',
                        };
                        $label = match($req->status) {
                            'pending' => __('Pendente'),
                            'approved' => __('Aprovado'),
                            'rejected' => __('Recusado'),
                            default => __('Cancelado'),
                        };
                    @endphp
                    <div class="p-4 rounded-2xl border border-border-subtle bg-surface-subtle flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="min-w-0 space-y-0.5">
                            <p class="text-sm font-bold text-ink">{{ $book?->title ?? __('Livro') }}</p>
                            <p class="text-xs text-ink-muted">{{ $req->library?->name }} · {{ $req->created_at->format('d/m/Y') }}</p>
                            @if($req->response_note)
                                <p class="text-xs text-ink-secondary italic">"{{ $req->response_note }}"</p>
                            @endif
                        </div>
                        <div class="flex items-center gap-2 flex-shrink-0">
                            <x-ui.badge :tone="$tone" size="xs">{{ $label }}</x-ui.badge>
                            @if($req->status === 'pending')
                                <form action="{{ route('borrow_requests.cancel', $req->id) }}" method="POST">
                                    @csrf
                                    <x-ui.button type="submit" variant="ghost" size="xs">{{ __('Cancelar') }}</x-ui.button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-ui.card>
</div>
@endsection
