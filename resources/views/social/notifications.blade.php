@extends('layouts.app')

@section('title', __('Notificações'))

@section('content')
<div class="max-w-2xl mx-auto space-y-5">
    <x-ui.page-header
        :title="__('Notificações')"
        :subtitle="__('Novos seguidores, curtidas, respostas, pedidos e novidades dos clubes.')"
    >
        @if($notifications->isNotEmpty())
            <x-slot:actions>
                <form action="{{ route('notifications.read_all') }}" method="POST">
                    @csrf
                    <x-ui.button type="submit" variant="secondary" size="sm">{{ __('Marcar todas como lidas') }}</x-ui.button>
                </form>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    @if($notifications->isEmpty())
        <x-ui.empty-state :title="__('Tudo tranquilo por aqui!')" :description="__('Quando alguém interagir com suas leituras ou estante, avisaremos aqui.')" />
    @else
        <div class="space-y-2.5">
            @foreach($notifications as $notif)
                <form action="{{ route('notifications.read', $notif->id) }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full text-left p-4 rounded-2xl border transition cursor-pointer {{ $notif->read_at === null ? 'bg-primary/5 border-primary/30' : 'bg-surface border-border-subtle hover:border-border-strong' }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 space-y-0.5">
                                <p class="text-sm font-bold text-ink flex items-center gap-2">
                                    @if($notif->read_at === null)
                                        <span class="w-2 h-2 rounded-full bg-primary flex-shrink-0"></span>
                                    @endif
                                    <span>{{ $notif->title }}</span>
                                </p>
                                @if($notif->body)
                                    <p class="text-xs text-ink-secondary line-clamp-2">{{ $notif->body }}</p>
                                @endif
                            </div>
                            <span class="text-[11px] text-ink-muted flex-shrink-0">{{ $notif->created_at->diffForHumans() }}</span>
                        </div>
                    </button>
                </form>
            @endforeach
        </div>
        <div class="pt-1">{{ $notifications->links() }}</div>
    @endif
</div>
@endsection
