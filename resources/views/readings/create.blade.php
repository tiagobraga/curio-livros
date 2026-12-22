@extends('layouts.app')

@section('title', __('Registrar Leitura'))

@section('content')
@php
    $detailErrors = $errors->hasAny(['isbn', 'publisher', 'publication_year', 'pages', 'subjects', 'description']);
@endphp

<div class="max-w-3xl mx-auto space-y-5">
    <x-ui.page-header
        :title="__('Registrar Leitura')"
        :subtitle="__('Adicione um livro lido, em andamento ou na sua lista — sem colocá-lo na estante física.')"
        :back-url="route('readings.index')"
        :back-label="__('Voltar para Minhas Leituras')"
    />

    @if($canAddToShelf)
        <div class="grid grid-cols-2 gap-1.5 p-1 bg-surface-muted border border-border-subtle rounded-2xl">
            <a href="{{ route('catalog.create') }}"
               class="text-center text-xs sm:text-sm font-semibold py-2.5 px-3 rounded-xl text-ink-secondary hover:text-ink transition">
                {{ __('Na minha estante') }}
            </a>
            <span class="text-center text-xs sm:text-sm font-bold py-2.5 px-3 rounded-xl bg-surface text-primary shadow-xs border border-border-subtle">
                {{ __('Só nas minhas leituras') }}
            </span>
        </div>
    @endif

    <x-ui.alert type="info">
        {{ __('Ideal para livros emprestados de amigos, de outras bibliotecas ou digitais. Ele fica registrado em Minhas Leituras, com sua nota e comentário, sem misturar com os livros da sua estante.') }}
    </x-ui.alert>

    @if(session('last_reading_book_id'))
        <x-ui.alert type="success">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span>{{ __('Última leitura registrada:') }} <strong>{{ session('last_reading_book_title') }}</strong></span>
                <a href="{{ route('catalog.show', session('last_reading_book_id')) }}" class="font-bold text-primary hover:underline">
                    {{ __('Ver obra') }} →
                </a>
            </div>
        </x-ui.alert>
    @endif

    <!-- Step 1: Scan or Search -->
    <x-ui.card class="space-y-4">
        <div class="flex items-center gap-2">
            <span class="w-6 h-6 rounded-full bg-primary text-white text-xs font-bold flex items-center justify-center flex-shrink-0">1</span>
            <h2 class="text-base font-bold text-ink">{{ __('Escanear ou buscar pelo ISBN') }}</h2>
        </div>

        <div class="flex gap-2">
            <x-ui.input id="reading_isbn_search" type="text" inputmode="text" autocomplete="off"
                :placeholder="__('Digite o ISBN ou use a câmera...')" />
            <x-ui.button id="reading-search-isbn-btn" variant="primary" size="md">
                {{ __('Buscar') }}
            </x-ui.button>
        </div>

        <div class="grid grid-cols-2 gap-2">
            <x-ui.button id="reading-start-btn" variant="secondary" size="md" :full-width="true">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-4 h-4 text-primary">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0ZM18.75 10.5h.008v.008h-.008V10.5Z" />
                </svg>
                {{ __('Escanear código') }}
            </x-ui.button>
            <x-ui.button id="reading-stop-btn" variant="danger-outline" size="md" :full-width="true" class="hidden">
                {{ __('Parar câmera') }}
            </x-ui.button>

            <label for="reading-barcode-file-input"
                   class="inline-flex items-center justify-center gap-2 font-semibold transition duration-150 bg-surface hover:bg-surface-subtle text-ink border border-border-subtle shadow-xs px-4 py-2.5 text-sm rounded-xl min-h-[44px] cursor-pointer">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-4 h-4 text-primary">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M3.75 21h16.5A2.25 2.25 0 0 0 22.5 18.75V5.25A2.25 2.25 0 0 0 20.25 3H3.75A2.25 2.25 0 0 0 1.5 5.25v13.5A2.25 2.25 0 0 0 3.75 21Z" />
                </svg>
                {{ __('Ler de foto') }}
            </label>
            <input type="file" id="reading-barcode-file-input" accept="image/*" capture="environment" class="hidden">
        </div>

        <div id="reading-scanner-error-box" role="alert" class="hidden rounded-2xl p-3 text-xs border bg-red-50 border-red-200 text-red-900">
            <span id="reading-scanner-error-text"></span>
        </div>

        <div id="reading-lookup-error-box" role="alert" class="hidden rounded-2xl p-3 text-xs border bg-amber-50 border-amber-200 text-amber-950">
            <span id="reading-lookup-error-text"></span>
        </div>

        <div id="reading-source-badge" class="hidden">
            <span id="reading-source-text"></span>
        </div>

        <div id="reading-loading-box" class="hidden py-6 flex flex-col items-center justify-center rounded-2xl bg-surface-subtle border border-border-subtle">
            <div class="w-7 h-7 border-4 border-primary border-t-transparent rounded-full animate-spin"></div>
            <span class="text-xs text-ink-muted mt-2 font-medium">{{ __('Buscando dados do livro...') }}</span>
        </div>

        <div id="reading-reader-container" class="hidden overflow-hidden rounded-2xl border border-border-subtle bg-black">
            <div class="relative w-full bg-black overflow-hidden">
                <video id="reading-scanner-video" class="w-full max-h-[50vh] object-cover block" playsinline webkit-playsinline muted autoplay></video>
                <div class="pointer-events-none absolute inset-0 flex items-center justify-center px-4">
                    <div class="relative w-full max-w-[90%] h-[40%] max-h-36 min-h-[80px] border-2 border-emerald-400/90 rounded-lg">
                        <div class="absolute inset-x-2 top-1/2 -translate-y-1/2 h-0.5 bg-red-500/80"></div>
                    </div>
                </div>
            </div>
            <div class="p-2.5 bg-surface border-t border-border-subtle flex flex-wrap items-center justify-between gap-2 text-xs">
                <span id="reading-scanner-status-text" class="text-ink-secondary font-medium"></span>
                <div class="flex items-center gap-2">
                    <div id="reading-camera-select-wrapper" class="hidden">
                        <select id="reading-camera-select" class="bg-surface-subtle border border-border-subtle rounded-lg px-2 py-1 text-xs text-ink"></select>
                    </div>
                    <button type="button" id="reading-torch-btn" class="hidden px-2.5 py-1 rounded-lg border border-border-subtle bg-surface-subtle text-xs font-medium text-ink cursor-pointer">
                        {{ __('Lanterna') }}
                    </button>
                </div>
            </div>
        </div>
    </x-ui.card>

    <form action="{{ route('readings.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
        @csrf
        <input type="hidden" id="reading_central_item_id" name="central_item_id" value="{{ old('central_item_id') }}">
        <input type="hidden" id="reading_cover_url" name="cover_url" value="{{ old('cover_url') }}">

        <!-- Step 2: Essential Book Info -->
        <x-ui.card class="space-y-4">
            <div class="flex items-center gap-2">
                <span class="w-6 h-6 rounded-full bg-primary text-white text-xs font-bold flex items-center justify-center flex-shrink-0">2</span>
                <h2 class="text-base font-bold text-ink">{{ __('Qual livro você leu?') }}</h2>
            </div>

            <div class="flex gap-4 items-start">
                <div class="w-20 aspect-[2/3] rounded-xl overflow-hidden border border-border-subtle bg-surface-muted flex-shrink-0 flex items-center justify-center">
                    <img id="reading_cover_preview" src="{{ old('cover_url', '') }}" alt="{{ __('Capa') }}" class="w-full h-full object-cover {{ old('cover_url') ? '' : 'hidden' }}">
                    <div id="reading_cover_placeholder" class="text-ink-muted/60 text-center p-2 {{ old('cover_url') ? 'hidden' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.4" stroke="currentColor" class="w-7 h-7 mx-auto">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                        </svg>
                    </div>
                </div>

                <div class="flex-1 min-w-0 space-y-3">
                    <x-ui.field :label="__('Título')" for="reading_title" :required="true" error="title">
                        <x-ui.input id="reading_title" name="title" type="text" required value="{{ old('title') }}"
                            :placeholder="__('Digite o título para buscar ou cadastrar...')" />
                    </x-ui.field>

                    <x-ui.field :label="__('Autor')" for="reading_author" error="author">
                        <x-ui.input id="reading_author" name="author" type="text" value="{{ old('author') }}"
                            :placeholder="__('Nome do autor')" />
                    </x-ui.field>
                </div>
            </div>

            <div id="reading-matches-box" class="hidden p-3 rounded-2xl bg-surface-subtle border border-border-subtle"></div>

            <x-ui.accordion :title="__('Mais detalhes do livro (opcional)')" :subtitle="__('ISBN, editora, ano, páginas, capa, assuntos e sinopse')" :open="$detailErrors">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                    <x-ui.field :label="__('ISBN')" for="reading_isbn" error="isbn">
                        <x-ui.input id="reading_isbn" name="isbn" type="text" value="{{ old('isbn') }}" />
                    </x-ui.field>
                    <x-ui.field :label="__('Editora')" for="reading_publisher" error="publisher">
                        <x-ui.input id="reading_publisher" name="publisher" type="text" value="{{ old('publisher') }}" />
                    </x-ui.field>
                    <x-ui.field :label="__('Ano')" for="reading_publication_year" error="publication_year">
                        <x-ui.input id="reading_publication_year" name="publication_year" type="text" maxlength="4" value="{{ old('publication_year') }}" />
                    </x-ui.field>
                    <x-ui.field :label="__('Páginas')" for="reading_pages" error="pages">
                        <x-ui.input id="reading_pages" name="pages" type="number" min="1" value="{{ old('pages') }}" />
                    </x-ui.field>
                    <x-ui.field :label="__('Assuntos / Gênero')" for="reading_subjects" class="sm:col-span-2" :hint="__('Separados por vírgula')" error="subjects">
                        <x-ui.input id="reading_subjects" name="subjects" type="text" value="{{ old('subjects') }}" />
                    </x-ui.field>
                    <x-ui.field :label="__('Enviar foto da capa')" for="reading_cover_file" class="sm:col-span-2" :hint="__('Fotos grandes do celular são reduzidas automaticamente antes de enviar.')" error="cover_file">
                        <input id="reading_cover_file" name="cover_file" type="file" accept="image/*"
                            data-image-compress
                            data-max-dimension="1200"
                            data-max-bytes="1048576"
                            data-msg-optimizing="{{ __('Otimizando foto antes de enviar...') }}"
                            data-msg-done="{{ __('Foto otimizada: :from → :to') }}"
                            data-msg-ready="{{ __('Imagem pronta (:size)') }}"
                            data-msg-error="{{ __('Não foi possível reduzir esta imagem automaticamente. Escolha uma foto JPG ou PNG menor.') }}"
                            class="block w-full text-xs text-ink-muted file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-primary file:text-white hover:file:bg-primary-hover cursor-pointer">
                    </x-ui.field>
                    <x-ui.field :label="__('Sinopse')" for="reading_description" class="sm:col-span-2" error="description">
                        <x-ui.textarea id="reading_description" name="description" rows="3">{{ old('description') }}</x-ui.textarea>
                    </x-ui.field>
                </div>
            </x-ui.accordion>
        </x-ui.card>

        <!-- Step 3: Reading Status & Origin -->
        <x-ui.card class="space-y-4">
            <div class="flex items-center gap-2">
                <span class="w-6 h-6 rounded-full bg-primary text-white text-xs font-bold flex items-center justify-center flex-shrink-0">3</span>
                <h2 class="text-base font-bold text-ink">{{ __('Sobre sua leitura') }}</h2>
            </div>

            <div class="space-y-2">
                <span class="block text-xs font-semibold text-ink-secondary">{{ __('Status') }} <span class="text-red-600">*</span></span>
                <div class="grid grid-cols-3 gap-2">
                    @foreach([
                        'read' => __('Já li'),
                        'reading' => __('Lendo agora'),
                        'want_to_read' => __('Quero ler'),
                    ] as $val => $label)
                        <label class="cursor-pointer">
                            <input type="radio" name="status" value="{{ $val }}" class="sr-only peer"
                                   {{ old('status', $statusDefault) === $val ? 'checked' : '' }}>
                            <span class="flex items-center justify-center text-center min-h-[44px] px-2 py-2 rounded-xl border border-border-subtle bg-surface-subtle text-xs sm:text-sm font-semibold text-ink-secondary peer-checked:bg-primary peer-checked:text-white peer-checked:border-primary transition">
                                {{ $label }}
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="space-y-2">
                <span class="block text-xs font-semibold text-ink-secondary">{{ __('De onde veio este livro?') }}</span>
                <div class="flex flex-wrap gap-2">
                    @foreach($sourceLabels as $sKey => $sLabel)
                        <label class="cursor-pointer">
                            <input type="radio" name="source" value="{{ $sKey }}" class="sr-only peer"
                                   {{ old('source', $sourceDefault) === $sKey ? 'checked' : '' }}>
                            <span class="inline-flex items-center min-h-[38px] px-3.5 py-1.5 rounded-full border border-border-subtle bg-surface-subtle text-xs font-semibold text-ink-secondary peer-checked:bg-primary/10 peer-checked:text-primary peer-checked:border-primary transition">
                                {{ $sLabel }}
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-ui.field :label="__('Anotação privada (opcional)')" for="reading_source_note"
                    :hint="__('Ex.: Emprestado pela Ana ou Biblioteca Municipal. Fica visível só para você.')" error="source_note">
                    <x-ui.input id="reading_source_note" name="source_note" type="text" maxlength="140"
                        value="{{ old('source_note') }}" :placeholder="__('De quem pegou emprestado?')" />
                </x-ui.field>

                <div id="reading-finished-at-wrap">
                    <x-ui.field :label="__('Data em que terminou (opcional)')" for="reading_finished_at" error="finished_at">
                        <x-ui.input id="reading_finished_at" name="finished_at" type="date"
                            value="{{ old('finished_at', now()->toDateString()) }}" />
                    </x-ui.field>
                </div>
            </div>
        </x-ui.card>

        <!-- Step 4: Rating & Public Comment -->
        <x-ui.card class="space-y-4">
            <div class="flex items-center gap-2">
                <span class="w-6 h-6 rounded-full bg-primary/15 text-primary text-xs font-bold flex items-center justify-center flex-shrink-0">4</span>
                <div>
                    <h2 class="text-base font-bold text-ink">{{ __('Nota e comentário (opcional)') }}</h2>
                    <p class="text-xs text-ink-muted">{{ __('Compartilhe o que achou da leitura na página do livro e na sua estante pública.') }}</p>
                </div>
            </div>

            <x-ui.field :label="__('Sua avaliação')">
                <x-ui.star-rating :interactive="true" name="rating" :rating="old('rating', 0)" size="lg" :allow-empty="true" />
            </x-ui.field>

            <x-ui.field :label="__('Seu comentário')" for="reading_comment" :hint="__('Máximo de 1000 caracteres.')" error="comment">
                <x-ui.textarea id="reading_comment" name="comment" rows="3" maxlength="1000"
                    :placeholder="__('O que mais marcou você nesta leitura?')">{{ old('comment') }}</x-ui.textarea>
            </x-ui.field>
        </x-ui.card>

        <!-- Actions -->
        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 pt-1">
            <x-ui.button variant="ghost" :href="route('readings.index')">
                {{ __('Cancelar') }}
            </x-ui.button>
            <x-ui.button type="submit" variant="secondary" name="save_and_next" value="1">
                {{ __('Salvar e registrar outro') }}
            </x-ui.button>
            <x-ui.button type="submit" variant="primary" size="lg">
                {{ __('Salvar em Minhas Leituras') }}
            </x-ui.button>
        </div>
    </form>
</div>
@endsection

@section('scripts')
@php
    $readingCreateConfig = [
        'lookupUrl' => route('catalog.lookup'),
        'checkDuplicatesUrl' => route('catalog.check_duplicates'),
        'i18n' => [
            'invalidIsbn' => __('Por favor, digite um ISBN válido.'),
            'internalFound' => __('Livro encontrado no Biblió! Os dados foram preenchidos automaticamente.'),
            'externalFound' => __('Dados encontrados pelo ISBN. Confira e salve em Minhas Leituras.'),
            'lookupNotFound' => __('Livro não localizado automaticamente. Preencha título e autor abaixo para registrar sua leitura.'),
            'lookupError' => __('Não foi possível buscar agora. Tente novamente ou preencha manualmente.'),
            'existingMatches' => __('Livros já cadastrados no Biblió:'),
            'useBookBtn' => __('Usar'),
            'cameraLabel' => __('Câmera'),
            'insecureContext' => __('A câmera exige uma conexão segura (HTTPS). Use HTTPS, digite o ISBN ou envie uma foto do código.'),
            'cameraNotSupported' => __('Seu navegador não oferece suporte ao acesso direto à câmera. Digite o ISBN ou envie uma foto.'),
            'cameraPermissionDenied' => __('Permissão da câmera negada. Autorize o uso da câmera nas configurações do navegador.'),
            'cameraNotFound' => __('Nenhuma câmera disponível foi encontrada neste dispositivo.'),
            'cameraBusy' => __('A câmera está em uso por outro aplicativo. Feche-o e tente novamente.'),
            'cameraOverconstrained' => __('A câmera selecionada não suporta a configuração solicitada. Tente outra lente.'),
            'cameraGenericError' => __('Não foi possível acessar a câmera. Verifique se está em HTTPS e se concedeu permissão.'),
            'fileScanFailed' => __('Nenhum código de barras foi encontrado na foto. Tente aproximar e melhorar a iluminação.'),
            'startingCamera' => __('Iniciando câmera...'),
            'scanningHint' => __('Aponte para o código de barras (EAN-13 / ISBN).'),
            'analyzingPhoto' => __('Analisando foto...'),
        ],
    ];
@endphp
<script type="application/json" id="reading-create-config">@json($readingCreateConfig)</script>
@vite('resources/js/readings/create.js')
@endsection
