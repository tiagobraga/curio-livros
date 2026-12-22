@extends('layouts.app')

@section('title', ($isFollowers ? __('Seguidores') : __('Seguindo')) . ' — ' . $profileUser->name)

@section('content')
<div class="max-w-2xl mx-auto space-y-5">
    <x-ui.page-header
        :title="$isFollowers ? __('Seguidores') : __('Seguindo')"
        :subtitle="$profileUser->name . ' (@' . $profileUser->username . ')'"
        :back-url="route('profile.public', $profileUser->username)"
        :back-label="__('Voltar ao perfil')"
    />

    @if($connections->isEmpty())
        <x-ui.empty-state :title="$isFollowers ? __('Nenhum seguidor ainda') : __('Não segue ninguém ainda')" />
    @else
        <div class="space-y-2.5">
            @foreach($connections as $person)
                @php
                    $isMe = Auth::check() && (int) Auth::id() === (int) $person->id;
                    $isFollowing = in_array((int) $person->id, $viewerFollowingIds, true);
                @endphp
                <x-ui.card padding="sm" class="flex items-center justify-between gap-3">
                    <a href="{{ $person->username ? route('profile.public', $person->username) : '#' }}" class="flex items-center gap-3 min-w-0">
                        @if($person->avatar_url)
                            <img src="{{ $person->avatar_url }}" alt="{{ $person->name }}" class="w-10 h-10 rounded-full object-cover flex-shrink-0">
                        @else
                            <span class="w-10 h-10 rounded-full bg-primary/15 text-primary font-bold text-sm flex items-center justify-center flex-shrink-0">{{ strtoupper(mb_substr($person->name, 0, 1)) }}</span>
                        @endif
                        <div class="min-w-0">
                            <span class="block text-sm font-bold text-ink truncate">{{ $person->name }}</span>
                            @if($person->username)
                                <span class="block text-xs text-ink-muted truncate">{{ '@' . $person->username }}</span>
                            @endif
                        </div>
                    </a>
                    @if(!$isMe && !$person->isPlaceholderQuickReader())
                        <form action="{{ route('follow.toggle', $person->id) }}" method="POST">
                            @csrf
                            <x-ui.button type="submit" :variant="$isFollowing ? 'secondary' : 'primary'" size="xs">
                                {{ $isFollowing ? __('Seguindo') : __('Seguir') }}
                            </x-ui.button>
                        </form>
                    @endif
                </x-ui.card>
            @endforeach
        </div>
        <div class="pt-1">{{ $connections->links() }}</div>
    @endif
</div>
@endsection
