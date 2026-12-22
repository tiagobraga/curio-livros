<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-surface-subtle text-ink">
<head>
    <meta charset="UTF-8">
    <x-ui.pwa-head theme-color="#1E4D2B" />
    <title>{{ __('Definir Nova Senha — Biblió') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-surface-subtle text-ink flex flex-col">
    <div class="h-1.5 bg-primary w-full"></div>

    <div class="max-w-md w-full mx-auto px-4 py-10 flex-1 flex flex-col justify-center">
        <x-ui.card padding="lg" class="space-y-6">
            <div class="text-center space-y-2">
                <img src="/images/biblio_logo.png" alt="Biblió" class="h-12 w-auto object-contain mx-auto">
                <h1 class="text-xl font-bold text-ink">{{ __('Redefinir Senha') }}</h1>
                <p class="text-xs text-ink-muted">{{ __('Crie uma nova senha de acesso para sua conta.') }}</p>
            </div>

            @error('email')
                <x-ui.alert type="error">{{ $message }}</x-ui.alert>
            @enderror

            <form action="{{ route('password.update') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <x-ui.field :label="__('E-mail')" for="email">
                    <x-ui.input type="email" name="email" id="email" value="{{ request()->email ?? $email }}" readonly required class="bg-surface-muted text-ink-muted cursor-not-allowed" />
                </x-ui.field>

                <x-ui.field :label="__('Nova Senha')" for="password" :required="true" :hint="__('Mínimo 8 caracteres')" error="password">
                    <x-ui.input type="password" name="password" id="password" required autofocus placeholder="••••••••" />
                </x-ui.field>

                <x-ui.field :label="__('Confirmar Nova Senha')" for="password_confirmation" :required="true">
                    <x-ui.input type="password" name="password_confirmation" id="password_confirmation" required placeholder="••••••••" />
                </x-ui.field>

                <x-ui.button type="submit" variant="primary" size="lg" :full-width="true">
                    {{ __('Definir Nova Senha') }}
                </x-ui.button>
            </form>
        </x-ui.card>
    </div>
</body>
</html>
