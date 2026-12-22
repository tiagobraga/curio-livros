<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-surface-subtle text-ink">
<head>
    <meta charset="UTF-8">
    <x-ui.pwa-head theme-color="#1E4D2B" />
    <title>{{ __('Recuperar Senha — Biblió') }}</title>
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
                <h1 class="text-xl font-bold text-ink">{{ __('Esqueceu sua senha?') }}</h1>
                <p class="text-xs text-ink-muted">{{ __('Informe seu e-mail cadastrado e enviaremos um link de recuperação.') }}</p>
            </div>

            @if(session('status'))
                <x-ui.alert type="success">{{ session('status') }}</x-ui.alert>
            @endif

            @error('email')
                <x-ui.alert type="error">{{ $message }}</x-ui.alert>
            @enderror

            <form action="{{ route('password.email') }}" method="POST" class="space-y-4">
                @csrf
                <x-ui.field :label="__('E-mail')" for="email" :required="true">
                    <x-ui.input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus placeholder="seuemail@provedor.com" />
                </x-ui.field>
                <x-ui.button type="submit" variant="primary" size="lg" :full-width="true">
                    {{ __('Enviar Link de Recuperação') }}
                </x-ui.button>
            </form>

            <div class="text-center">
                <a href="{{ route('login') }}" class="text-xs font-semibold text-ink-muted hover:text-primary underline underline-offset-4">
                    {{ __('Voltar para o Login') }}
                </a>
            </div>
        </x-ui.card>
    </div>
</body>
</html>
