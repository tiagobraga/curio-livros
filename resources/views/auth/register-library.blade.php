<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-surface-subtle text-ink">
<head>
    <meta charset="UTF-8">
    <x-ui.pwa-head theme-color="#1E4D2B" />
    <title>{{ __('Criar Estante — Biblió') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $advancedHasErrors = $errors->hasAny(['phone', 'library_type', 'description', 'address', 'share_code', 'is_public_page']);
    $isPublicChecked = old('is_public_page', '1') == '1' || old('is_public_page') === true;
@endphp
<body class="min-h-full bg-surface-subtle text-ink flex flex-col">
    <div class="h-1.5 bg-primary w-full"></div>

    <div class="max-w-xl w-full mx-auto px-4 py-6 sm:py-10 flex-1 space-y-5">
        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('home') }}" class="text-xs font-semibold text-ink-muted hover:text-primary transition">
                ← {{ __('Voltar ao início') }}
            </a>
            <select id="language-select-register-lib" onchange="window.location.href='/language/' + this.value"
                class="bg-surface text-primary text-xs font-semibold border border-border-subtle rounded-xl px-2.5 py-1.5 cursor-pointer">
                <option value="pt_BR" {{ app()->getLocale() === 'pt_BR' ? 'selected' : '' }}>Português</option>
                <option value="en_US" {{ app()->getLocale() === 'en_US' ? 'selected' : '' }}>English</option>
                <option value="es" {{ app()->getLocale() === 'es' ? 'selected' : '' }}>Español</option>
            </select>
        </div>

        <x-ui.card padding="lg" class="space-y-6">
            <div class="text-center space-y-2">
                <img src="/images/biblio_logo.png" alt="Biblió" class="h-12 w-auto object-contain mx-auto">
                <h1 class="text-2xl font-bold tracking-tight text-ink">{{ __('Crie sua Biblioteca') }}</h1>
                <p class="text-sm text-ink-muted">{{ __('Sua estante particular pronta em menos de 1 minuto. Você pode personalizar os detalhes depois.') }}</p>
            </div>

            <form action="{{ route('register-library.post') }}" method="POST" class="space-y-5">
                @csrf

                <x-ui.field :label="__('Nome da sua estante ou biblioteca')" for="library_name" :required="true" error="library_name"
                    :hint="__('Ex.: Estante do Tiago, Livros da Ana ou Biblioteca do Bairro')">
                    <x-ui.input type="text" name="library_name" id="library_name" value="{{ old('library_name') }}" required autofocus
                        :placeholder="__('ex: Estante da Ana')" />
                </x-ui.field>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-ui.field :label="__('Seu nome')" for="name" :required="true" error="name">
                        <x-ui.input type="text" name="name" id="name" value="{{ old('name') }}" required
                            :placeholder="__('Seu nome completo')" />
                    </x-ui.field>

                    <x-ui.field :label="__('E-mail')" for="email" :required="true" error="email">
                        <x-ui.input type="email" name="email" id="email" value="{{ old('email') }}" required
                            placeholder="voce@email.com" />
                    </x-ui.field>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-ui.field :label="__('Senha')" for="password" :required="true" :hint="__('Mínimo 8 caracteres')" error="password">
                        <div class="relative">
                            <x-ui.input type="password" name="password" id="password" required placeholder="••••••••" class="pr-10" />
                            <button type="button" onclick="togglePasswordVisibility('password', this)" aria-label="{{ __('Mostrar/ocultar senha') }}" class="absolute right-3 top-1/2 -translate-y-1/2 text-ink-muted hover:text-ink cursor-pointer">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="w-4 h-4 eye-icon">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                </svg>
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="w-4 h-4 hidden eye-slash-icon">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                </svg>
                            </button>
                        </div>
                    </x-ui.field>

                    <x-ui.field :label="__('Confirmar senha')" for="password_confirmation" :required="true">
                        <div class="relative">
                            <x-ui.input type="password" name="password_confirmation" id="password_confirmation" required placeholder="••••••••" class="pr-10" />
                            <button type="button" onclick="togglePasswordVisibility('password_confirmation', this)" aria-label="{{ __('Mostrar/ocultar senha') }}" class="absolute right-3 top-1/2 -translate-y-1/2 text-ink-muted hover:text-ink cursor-pointer">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="w-4 h-4 eye-icon">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                </svg>
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="w-4 h-4 hidden eye-slash-icon">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                </svg>
                            </button>
                        </div>
                    </x-ui.field>
                </div>

                <!-- Progressive disclosure: defaults to Pessoal + public shelf enabled -->
                <x-ui.accordion :title="__('Personalizar agora / biblioteca institucional (opcional)')" :subtitle="__('Por padrão: estante pessoal com link público pronto para compartilhar')" :open="$advancedHasErrors">
                    <div class="space-y-4 pt-2">
                        @include('partials.phone-input')

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <x-ui.field :label="__('Tipo de biblioteca')" for="library_type" error="library_type">
                                <x-ui.select name="library_type" id="library_type">
                                    <option value="Pessoal" {{ old('library_type', 'Pessoal') == 'Pessoal' ? 'selected' : '' }}>{{ __('Pessoal') }}</option>
                                    <option value="Pública" {{ old('library_type') == 'Pública' ? 'selected' : '' }}>{{ __('Pública') }}</option>
                                    <option value="Universitária" {{ old('library_type') == 'Universitária' ? 'selected' : '' }}>{{ __('Universitária') }}</option>
                                    <option value="Especializada" {{ old('library_type') == 'Especializada' ? 'selected' : '' }}>{{ __('Especializada') }}</option>
                                    <option value="Outro" {{ old('library_type') == 'Outro' ? 'selected' : '' }}>{{ __('Outro') }}</option>
                                </x-ui.select>
                            </x-ui.field>

                            <x-ui.field :label="__('Código de compartilhamento')" for="share_code" error="share_code"
                                :hint="__('Deixe em branco para gerar automático.')">
                                <x-ui.input type="text" name="share_code" id="share_code" value="{{ old('share_code') }}"
                                    placeholder="ex: anaestante" />
                            </x-ui.field>
                        </div>

                        <x-ui.field :label="__('Descrição')" for="description" error="description">
                            <x-ui.textarea name="description" id="description" rows="2"
                                :placeholder="__('Breve descrição da sua estante ou biblioteca.')">{{ old('description') }}</x-ui.textarea>
                        </x-ui.field>

                        <x-ui.field :label="__('Endereço')" for="address" error="address">
                            <x-ui.input type="text" name="address" id="address" value="{{ old('address') }}"
                                :placeholder="__('Opcional — ex: Bairro, Cidade')" />
                        </x-ui.field>

                        <label class="flex items-start gap-2.5 text-sm text-ink-secondary cursor-pointer pt-1">
                            <input type="hidden" name="is_public_page" value="0">
                            <input type="checkbox" name="is_public_page" id="is_public_page" value="1" {{ $isPublicChecked ? 'checked' : '' }}
                                class="mt-0.5 w-4 h-4 rounded border-border-strong text-primary focus:ring-primary">
                            <span>{{ __('Tornar catálogo público? (Disponibiliza um link curto para compartilhar)') }}</span>
                        </label>
                    </div>
                </x-ui.accordion>

                <div class="space-y-2.5 pt-2">
                    <x-ui.button type="submit" variant="primary" size="lg" :full-width="true">
                        {{ __('Criar minha estante') }}
                    </x-ui.button>
                    <p class="text-center text-xs text-ink-muted">
                        {{ __('Já tem conta?') }}
                        <a href="{{ route('login') }}" class="font-semibold text-primary hover:underline">{{ __('Entrar') }}</a>
                    </p>
                </div>
            </form>
        </x-ui.card>
    </div>

    <script>
        function togglePasswordVisibility(inputId, btn) {
            const input = document.getElementById(inputId);
            const eyeIcon = btn.querySelector('.eye-icon');
            const eyeSlashIcon = btn.querySelector('.eye-slash-icon');
            if (input.type === 'password') {
                input.type = 'text';
                eyeIcon.classList.add('hidden');
                eyeSlashIcon.classList.remove('hidden');
            } else {
                input.type = 'password';
                eyeIcon.classList.remove('hidden');
                eyeSlashIcon.classList.add('hidden');
            }
        }
    </script>
</body>
</html>
