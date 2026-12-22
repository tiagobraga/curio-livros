@php
    $currentLocale = App::getLocale();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $currentLocale) }}" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <x-ui.pwa-head theme-color="#1E4D2B" />
    <title>Biblió — {{ __('Sua biblioteca particular e suas leituras em um só lugar') }}</title>
    <meta name="description" content="{{ __('Organize sua estante particular, registre livros lidos emprestados ou digitais, compartilhe recomendações e acompanhe empréstimos com amigos.') }}">
    <meta property="og:site_name" content="Biblió">
    <meta property="og:title" content="Biblió — {{ __('Sua biblioteca particular e suas leituras em um só lugar') }}">
    <meta property="og:description" content="{{ __('Organize sua estante particular, registre livros lidos emprestados ou digitais e saiba sempre com quem estão seus livros.') }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:image" content="{{ url('/images/bibliologo.jpg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-surface-subtle text-ink min-h-screen flex flex-col">

    <!-- Sticky Minimal Top Navbar -->
    <header class="sticky top-0 z-40 bg-surface/90 backdrop-blur-md border-b border-border-subtle">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 flex-shrink-0">
                <img src="/images/biblio_logo.png" alt="Biblió" class="h-9 sm:h-10 w-auto object-contain">
            </a>

            <div class="flex items-center gap-2">
                <label for="language-select-home" class="sr-only">{{ __('Idioma') }}</label>
                <select id="language-select-home" onchange="window.location.href='/language/' + this.value"
                        class="bg-surface-subtle border border-border-subtle text-ink-secondary text-xs font-semibold rounded-xl px-2 py-2 focus:outline-none focus:border-primary cursor-pointer">
                    <option value="pt_BR" {{ $currentLocale === 'pt_BR' ? 'selected' : '' }}>PT</option>
                    <option value="en_US" {{ $currentLocale === 'en_US' ? 'selected' : '' }}>EN</option>
                    <option value="es" {{ $currentLocale === 'es' ? 'selected' : '' }}>ES</option>
                </select>

                <x-ui.button variant="ghost" size="sm" :href="route('login')">
                    {{ __('Entrar') }}
                </x-ui.button>
                <x-ui.button variant="primary" size="sm" :href="route('register-library')" class="hidden sm:inline-flex">
                    {{ __('Criar estante') }}
                </x-ui.button>
            </div>
        </div>
    </header>

    <main class="flex-1">
        <!-- Hero Section -->
        <section class="relative overflow-hidden">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 pt-10 pb-14 sm:pt-16 sm:pb-20 grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                <!-- Left copy -->
                <div class="lg:col-span-7 space-y-6">
                    <x-ui.badge tone="primary" size="sm">
                        {{ __('Gratuito · Open Source · Feito para o celular') }}
                    </x-ui.badge>

                    <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight text-ink leading-[1.12]">
                        {{ __('Sua biblioteca particular e suas leituras em um só lugar') }}
                    </h1>

                    <p class="text-base sm:text-lg text-ink-secondary leading-relaxed max-w-2xl">
                        {{ __('Escaneie livros pelo código de barras, organize sua estante, registre livros que você leu emprestados e nunca mais esqueça com quem deixou um exemplar.') }}
                    </p>

                    <div class="flex flex-col sm:flex-row gap-3 pt-1">
                        <x-ui.button variant="primary" size="lg" :href="route('register-library')">
                            {{ __('Criar minha estante grátis') }}
                        </x-ui.button>
                        <x-ui.button variant="secondary" size="lg" :href="route('login')">
                            {{ __('Já tenho conta — Entrar') }}
                        </x-ui.button>
                    </div>

                    <p class="text-sm text-ink-muted">
                        {{ __('Participa de uma biblioteca existente?') }}
                        <a href="{{ route('register') }}" class="font-semibold text-primary hover:underline underline-offset-2">
                            {{ __('Cadastrar como leitor') }} →
                        </a>
                    </p>
                </div>

                <!-- Right stylized mobile preview card -->
                <div class="lg:col-span-5">
                    <div class="mx-auto max-w-sm bg-surface border border-border-subtle rounded-[2rem] p-4 sm:p-5 shadow-xl shadow-primary/5 space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-border-subtle">
                            <div class="flex items-center gap-2.5">
                                <span class="w-9 h-9 rounded-xl bg-primary text-white flex items-center justify-center font-bold text-sm">B</span>
                                <div>
                                    <span class="block text-sm font-bold text-ink leading-tight">{{ __('Estante da Ana') }}</span>
                                    <span class="block text-[11px] text-ink-muted">{{ __('Biblioteca particular · 48 livros') }}</span>
                                </div>
                            </div>
                            <x-ui.badge tone="success" size="xs">{{ __('Pública') }}</x-ui.badge>
                        </div>

                        <div class="space-y-2.5">
                            <span class="block text-[11px] font-bold uppercase tracking-wider text-ink-muted">{{ __('Com quem estão meus livros') }}</span>
                            <div class="p-3 rounded-2xl bg-surface-subtle border border-border-subtle flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <span class="block text-xs font-bold text-ink truncate">Cem Sonetos de Amor</span>
                                    <span class="block text-[11px] text-ink-muted truncate">{{ __('Emprestado para') }} Lucas · {{ __('até 28/12') }}</span>
                                </div>
                                <span class="text-[10px] font-bold px-2.5 py-1 rounded-full bg-whatsapp text-white flex-shrink-0">WhatsApp</span>
                            </div>
                        </div>

                        <div class="space-y-2.5">
                            <span class="block text-[11px] font-bold uppercase tracking-wider text-ink-muted">{{ __('Minhas leituras recentes') }}</span>
                            <div class="p-3 rounded-2xl bg-emerald-50/60 border border-emerald-200 space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-ink truncate">O Avesso da Pele</span>
                                    <x-ui.badge tone="info" size="xs">{{ __('Emprestado') }}</x-ui.badge>
                                </div>
                                <x-ui.star-rating :rating="5" size="xs" />
                                <p class="text-[11px] text-ink-secondary italic">"{{ __('Leitura necessária — não está na minha estante, mas ficou nas minhas notas.') }}"</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2 pt-1">
                            <div class="rounded-xl bg-primary text-white text-center py-2 text-xs font-semibold">
                                + {{ __('Escanear livro') }}
                            </div>
                            <div class="rounded-xl bg-surface-muted text-ink text-center py-2 text-xs font-semibold border border-border-subtle">
                                + {{ __('Registrar leitura') }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 4 Practical Feature Cards -->
        <section class="max-w-6xl mx-auto px-4 sm:px-6 py-10 sm:py-14 space-y-8">
            <div class="max-w-2xl">
                <h2 class="text-2xl sm:text-3xl font-bold tracking-tight text-ink">
                    {{ __('Feito para quem ama ler — sem complicação') }}
                </h2>
                <p class="text-sm sm:text-base text-ink-muted mt-2">
                    {{ __('Nada de telas pesadas ou cadastros demorados. Tudo pensado para resolver em segundos direto no celular.') }}
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
                <x-ui.card class="space-y-3">
                    <div class="w-11 h-11 rounded-2xl bg-primary/10 text-primary flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-6 h-6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0ZM18.75 10.5h.008v.008h-.008V10.5Z" />
                        </svg>
                    </div>
                    <h3 class="text-base font-bold text-ink">{{ __('Escaneie em segundos') }}</h3>
                    <p class="text-sm text-ink-muted leading-relaxed">
                        {{ __('Aponte a câmera do celular para o código de barras atrás do livro e receba capa, autor e ficha automaticamente.') }}
                    </p>
                </x-ui.card>

                <x-ui.card class="space-y-3">
                    <div class="w-11 h-11 rounded-2xl bg-primary/10 text-primary flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-6 h-6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7.217 10.907a2.25 2.25 0 1 0 0 2.186m0-2.186.003-.004c.007-.008.016-.017.027-.027m-.03.031a2.25 2.25 0 0 1 2.244-2.077H17.25a2.25 2.25 0 1 1-2.244 2.077H9.461m.827-1.977a2.25 2.25 0 1 0-2.243-2.077m0 2.077.001.002.002.003m-2.244-2.078c.07.03.14.062.21.095m0 0A2.25 2.25 0 1 1 5.922 14.1c-.07-.033-.14-.065-.21-.095m0 0a2.25 2.25 0 1 0 2.244 2.077H17.25a2.25 2.25 0 1 0-2.244-2.077H9.461" />
                        </svg>
                    </div>
                    <h3 class="text-base font-bold text-ink">{{ __('Estante compartilhável') }}</h3>
                    <p class="text-sm text-ink-muted leading-relaxed">
                        {{ __('Gere um link curto da sua estante para mandar no WhatsApp, nas redes sociais ou imprimir como QR Code.') }}
                    </p>
                </x-ui.card>

                <x-ui.card class="space-y-3">
                    <div class="w-11 h-11 rounded-2xl bg-primary/10 text-primary flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-6 h-6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.593 3.322c1.1.128 1.907 1.077 1.907 2.185V21L12 17.25 4.5 21V5.507c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0 1 11.186 0Z" />
                        </svg>
                    </div>
                    <h3 class="text-base font-bold text-ink">{{ __('Gestão de leituras') }}</h3>
                    <p class="text-sm text-ink-muted leading-relaxed">
                        {{ __('Registre inclusive livros emprestados ou digitais sem misturar com sua estante física, com estrelas e comentários.') }}
                    </p>
                </x-ui.card>

                <x-ui.card class="space-y-3">
                    <div class="w-11 h-11 rounded-2xl bg-primary/10 text-primary flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-6 h-6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0-4.5 4.5M21 7.5H7.5" />
                        </svg>
                    </div>
                    <h3 class="text-base font-bold text-ink">{{ __('Empréstimos sem esquecer') }}</h3>
                    <p class="text-sm text-ink-muted leading-relaxed">
                        {{ __('Registre com quem cada livro ficou, combine a devolução e envie um lembrete amigável no WhatsApp em um toque.') }}
                    </p>
                </x-ui.card>
            </div>
        </section>

        <!-- How it works in 3 steps -->
        <section class="max-w-6xl mx-auto px-4 sm:px-6 py-10 sm:py-14">
            <x-ui.card padding="lg" class="space-y-8">
                <div class="text-center max-w-xl mx-auto">
                    <h2 class="text-2xl sm:text-3xl font-bold tracking-tight text-ink">{{ __('Como funciona em 3 passos') }}</h2>
                    <p class="text-sm text-ink-muted mt-1.5">{{ __('Em menos de um minuto sua estante já está no ar.') }}</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 sm:gap-8">
                    <div class="space-y-2.5">
                        <span class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-primary text-white font-bold text-sm">1</span>
                        <h3 class="text-base font-bold text-ink">{{ __('Crie sua estante') }}</h3>
                        <p class="text-sm text-ink-muted leading-relaxed">
                            {{ __('Informe seu nome, e-mail e o nome da sua biblioteca particular. Sem formulários longos.') }}
                        </p>
                    </div>
                    <div class="space-y-2.5">
                        <span class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-primary text-white font-bold text-sm">2</span>
                        <h3 class="text-base font-bold text-ink">{{ __('Adicione livros ou leituras') }}</h3>
                        <p class="text-sm text-ink-muted leading-relaxed">
                            {{ __('Escaneie os livros que você tem em casa para a sua estante ou registre livros lidos emprestados só em Minhas Leituras.') }}
                        </p>
                    </div>
                    <div class="space-y-2.5">
                        <span class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-primary text-white font-bold text-sm">3</span>
                        <h3 class="text-base font-bold text-ink">{{ __('Compartilhe e empreste') }}</h3>
                        <p class="text-sm text-ink-muted leading-relaxed">
                            {{ __('Mostre suas recomendações aos amigos, compartilhe no WhatsApp e acompanhe cada empréstimo com tranquilidade.') }}
                        </p>
                    </div>
                </div>
            </x-ui.card>
        </section>

        <!-- Personal + Community Scalability -->
        <section class="max-w-6xl mx-auto px-4 sm:px-6 py-10 sm:py-14">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="bg-primary text-white rounded-3xl p-6 sm:p-8 space-y-3 shadow-sm">
                    <span class="inline-block text-[11px] uppercase font-bold tracking-wider px-2.5 py-1 rounded-full bg-white/15">
                        {{ __('Foco principal') }}
                    </span>
                    <h3 class="text-xl sm:text-2xl font-bold leading-tight">{{ __('Bibliotecas Particulares e Amigos') }}</h3>
                    <p class="text-sm text-white/85 leading-relaxed">
                        {{ __('Interface enxuta, rápida no celular e pensada para quem organiza livros em casa, troca títulos com amigos e quer guardar um diário público ou privado das suas leituras.') }}
                    </p>
                </div>

                <x-ui.card padding="lg" class="space-y-3">
                    <x-ui.badge tone="neutral" size="xs">{{ __('Também cresce com você') }}</x-ui.badge>
                    <h3 class="text-xl sm:text-2xl font-bold text-ink leading-tight">{{ __('Rede de Leitores, Clubes e Bibliotecas Comunitárias') }}</h3>
                    <p class="text-sm text-ink-muted leading-relaxed">
                        {{ __('Siga amigos, acompanhe resenhas e pedidos de empréstimo pelo feed, participe de clubes de leitura com mural livre de spoilers e, quando seu acervo crescer, ative múltiplos atendentes e etiquetas automáticas.') }}
                    </p>
                </x-ui.card>
            </div>
        </section>

        <!-- Final CTA -->
        <section class="max-w-6xl mx-auto px-4 sm:px-6 pt-6 pb-16">
            <div class="bg-surface border border-border-subtle rounded-3xl p-8 sm:p-10 text-center space-y-4 shadow-xs">
                <h2 class="text-2xl sm:text-3xl font-bold tracking-tight text-ink">{{ __('Pronto para tirar sua estante do papel?') }}</h2>
                <p class="text-sm sm:text-base text-ink-muted max-w-xl mx-auto">
                    {{ __('Gratuito, sem anúncios e código aberto. Acesse pelo navegador ou adicione à tela inicial do celular como aplicativo.') }}
                </p>
                <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
                    <x-ui.button variant="primary" size="lg" :href="route('register-library')">
                        {{ __('Criar minha estante grátis') }}
                    </x-ui.button>
                    <x-ui.button variant="secondary" size="lg" :href="route('login')">
                        {{ __('Entrar') }}
                    </x-ui.button>
                </div>
            </div>
        </section>
    </main>

    <!-- Institutional Footer -->
    <footer class="border-t border-border-subtle bg-surface">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-ink-muted">
            <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2">
                <span class="font-bold px-2 py-0.5 rounded bg-surface-muted text-ink-secondary border border-border-subtle">CC-BY</span>
                <span>
                    {{ __('Uma iniciativa open source do grupo de pesquisa') }}
                    <a href="https://curio.ia.br" target="_blank" rel="noopener noreferrer" class="font-semibold text-primary hover:underline underline-offset-2">Curió</a>
                </span>
            </div>
            <div class="flex flex-wrap items-center gap-4 font-semibold">
                <a href="{{ route('login') }}" class="hover:text-primary transition">{{ __('Entrar') }}</a>
                <a href="{{ route('register-library') }}" class="hover:text-primary transition">{{ __('Criar estante') }}</a>
                <a href="{{ route('register') }}" class="hover:text-primary transition">{{ __('Sou leitor') }}</a>
            </div>
        </div>
    </footer>
</body>
</html>
