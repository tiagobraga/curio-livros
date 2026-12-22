@extends('layouts.app')

@section('title', __('Adicionar Livro'))

@section('content')
@php
    $oldCustomFieldsRaw = old('custom_fields_values', '');
    $oldCustomFields = is_string($oldCustomFieldsRaw) ? (json_decode($oldCustomFieldsRaw, true) ?: []) : (is_array($oldCustomFieldsRaw) ? $oldCustomFieldsRaw : []);
    $selectedLibraryId = $selectedLibraryId ?? old('library_id', $libraries->first()?->id);
    $singleLibrary = $libraries->count() === 1 ? $libraries->first() : null;
    $duplicateWarning = session('duplicate_copy_warning');
    $detailsHaveErrors = $errors->hasAny(['isbn', 'publisher', 'publication_year', 'pages', 'subjects', 'description', 'call_number', 'shelf_location', 'public_comment', 'public_rating']);
@endphp

<div class="max-w-3xl mx-auto space-y-5">
    <x-ui.page-header
        :title="__('Adicionar Livro')"
        :subtitle="__('Escaneie o código de barras, confira título e capa, e salve em segundos.')"
        :back-url="route('catalog.index')"
        :back-label="__('Voltar para a estante')"
    />

    <!-- Quick Mode Switch: Physical Shelf vs Reading Only -->
    <div class="grid grid-cols-2 gap-1.5 p-1 bg-surface-muted border border-border-subtle rounded-2xl">
        <span class="text-center text-xs sm:text-sm font-bold py-2.5 px-3 rounded-xl bg-surface text-primary shadow-xs border border-border-subtle">
            {{ __('Na minha estante') }}
        </span>
        <a href="{{ route('readings.create') }}"
           class="text-center text-xs sm:text-sm font-semibold py-2.5 px-3 rounded-xl text-ink-secondary hover:text-ink transition">
            {{ __('Só nas minhas leituras') }}
        </a>
    </div>

    @if(session('last_created_book_id'))
        <x-ui.alert type="success">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span>{{ __('Último livro cadastrado:') }} <strong>{{ session('last_created_book_title') }}</strong></span>
                <a href="{{ route('catalog.show', session('last_created_book_id')) }}" class="font-bold text-primary hover:underline">
                    {{ __('Ver obra') }} →
                </a>
            </div>
        </x-ui.alert>
    @endif

    <!-- Step 1: Library & Barcode Scanner -->
    <x-ui.card class="space-y-4">
        <div class="flex items-center gap-2">
            <span class="w-6 h-6 rounded-full bg-primary text-white text-xs font-bold flex items-center justify-center flex-shrink-0">1</span>
            <h2 class="text-base font-bold text-ink">{{ __('Biblioteca e código de barras') }}</h2>
        </div>

        <x-ui.field :label="__('Estante / Biblioteca')" for="library_id" :required="true" error="library_id">
            @if($singleLibrary)
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-950 rounded-xl px-3.5 py-2.5 text-sm font-semibold">
                    {{ $singleLibrary->name }}
                </div>
                <input type="hidden" id="library_id" name="library_id" form="catalog-create-form" value="{{ $singleLibrary->id }}">
            @else
                <select id="library_id" name="library_id" form="catalog-create-form" required
                    class="w-full bg-surface-subtle border border-border-subtle rounded-xl px-3.5 py-2.5 text-base sm:text-sm text-ink focus:outline-none focus:bg-surface focus:border-primary transition">
                    @foreach($libraries as $library)
                        <option value="{{ $library->id }}" {{ (string) $selectedLibraryId === (string) $library->id ? 'selected' : '' }}>
                            {{ $library->name }}
                        </option>
                    @endforeach
                </select>
            @endif
        </x-ui.field>

        <div class="flex gap-2">
            <x-ui.input type="text" id="isbn_search" inputmode="text" autocomplete="off"
                :placeholder="__('Digite o ISBN (ex: 9788535902778)...')" />
            <x-ui.button type="button" id="search-isbn-btn" variant="primary" size="md">
                {{ __('Buscar') }}
            </x-ui.button>
        </div>

        <div class="grid grid-cols-2 gap-2">
            <x-ui.button type="button" id="start-btn" variant="secondary" size="md" :full-width="true">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-4 h-4 text-primary">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0ZM18.75 10.5h.008v.008h-.008V10.5Z" />
                </svg>
                {{ __('Usar câmera') }}
            </x-ui.button>
            <x-ui.button type="button" id="stop-btn" variant="danger-outline" size="md" :full-width="true" class="hidden">
                {{ __('Parar câmera') }}
            </x-ui.button>

            <label for="barcode-file-input"
                   class="inline-flex items-center justify-center gap-2 font-semibold transition duration-150 bg-surface hover:bg-surface-subtle text-ink border border-border-subtle shadow-xs px-4 py-2.5 text-sm rounded-xl min-h-[44px] cursor-pointer">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-4 h-4 text-primary">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M3.75 21h16.5A2.25 2.25 0 0 0 22.5 18.75V5.25A2.25 2.25 0 0 0 20.25 3H3.75A2.25 2.25 0 0 0 1.5 5.25v13.5A2.25 2.25 0 0 0 3.75 21Z" />
                </svg>
                {{ __('Ler de foto') }}
            </label>
            <input type="file" id="barcode-file-input" accept="image/*" capture="environment" class="hidden">
        </div>

        <div id="scanner-error-box" role="alert" class="hidden rounded-2xl p-3 text-xs border bg-red-50 border-red-200 text-red-900">
            <span id="scanner-error-text"></span>
        </div>

        <div id="lookup-error-box" role="alert" class="hidden rounded-2xl p-3 text-xs border bg-amber-50 border-amber-200 text-amber-950">
            <span id="lookup-error-text"></span>
        </div>

        <div id="reader-container" class="hidden relative overflow-hidden rounded-2xl border border-border-subtle bg-black flex flex-col items-center">
            <div class="relative w-full bg-black overflow-hidden">
                <video id="scanner-video" class="w-full max-h-[55vh] object-cover block" playsinline webkit-playsinline muted autoplay></video>
                <div class="pointer-events-none absolute inset-0 flex items-center justify-center px-4">
                    <div class="relative w-full max-w-[90%] h-[40%] max-h-40 min-h-[84px] border-2 border-emerald-400/90 rounded-lg">
                        <div class="absolute inset-x-2 top-1/2 -translate-y-1/2 h-0.5 bg-red-500/80"></div>
                    </div>
                </div>
            </div>
            <div class="w-full p-2.5 bg-surface border-t border-border-subtle flex flex-wrap items-center justify-between gap-2 text-xs">
                <span id="scanner-status-text" aria-live="polite" class="font-medium text-ink-secondary"></span>
                <div class="flex items-center gap-2">
                    <div id="camera-select-wrapper" class="hidden">
                        <label for="camera-select" class="sr-only">{{ __('Selecionar câmera') }}</label>
                        <select id="camera-select" class="bg-surface-subtle border border-border-subtle rounded-lg px-2 py-1 text-xs text-ink"></select>
                    </div>
                    <button type="button" id="torch-btn" aria-pressed="false"
                        class="hidden px-2.5 py-1 rounded-lg border border-border-subtle bg-surface-subtle text-xs font-medium text-ink cursor-pointer">
                        {{ __('Lanterna') }}
                    </button>
                </div>
            </div>
        </div>

        <div id="loading-box" style="display: none;" class="py-6 flex flex-col items-center justify-center bg-surface-subtle rounded-2xl border border-border-subtle">
            <div class="w-7 h-7 border-4 border-primary border-t-transparent rounded-full animate-spin"></div>
            <span class="text-xs text-ink-muted mt-2 font-medium">{{ __('Buscando metadados...') }}</span>
        </div>
    </x-ui.card>

    <!-- Main Form -->
    <form id="catalog-create-form" action="{{ route('catalog.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
        @csrf
        <input type="hidden" name="item_type" value="book">
        <input type="hidden" id="cover_url" name="cover_url" value="{{ old('cover_url') }}">
        <input type="hidden" id="confirm_add_copy" name="confirm_add_copy" value="{{ old('confirm_add_copy', '0') }}">
        <input type="hidden" name="custom_fields_values" id="custom_fields_values_json" value="{{ is_string($oldCustomFieldsRaw) ? $oldCustomFieldsRaw : json_encode($oldCustomFields) }}">

        <!-- Step 2: Essential Info (Fast 2-tap mobile save) -->
        <x-ui.card class="space-y-4">
            <div class="flex items-center gap-2">
                <span class="w-6 h-6 rounded-full bg-primary text-white text-xs font-bold flex items-center justify-center flex-shrink-0">2</span>
                <h2 class="text-base font-bold text-ink">{{ __('Confira os dados essenciais') }}</h2>
            </div>

            <div id="source-badge" class="hidden rounded-2xl p-3.5 text-xs font-medium border flex items-center gap-2.5">
                <span id="source-text"></span>
            </div>

            <div id="existing-copy-badge" role="status" class="hidden rounded-2xl p-3.5 text-xs font-medium border bg-amber-50 border-amber-300 text-amber-950 flex items-center gap-2.5">
                <span id="existing-copy-text"></span>
            </div>

            <div id="confirmed-add-copy-badge" class="hidden rounded-2xl p-3.5 text-xs font-semibold border bg-emerald-50 border-emerald-200 text-emerald-900">
                {{ __('Confirmado: ao salvar, a quantidade informada será somada aos exemplares já existentes nesta biblioteca.') }}
            </div>

            <div class="flex gap-4 items-start">
                <div class="w-20 sm:w-24 aspect-[2/3] bg-surface-muted rounded-xl border border-border-subtle overflow-hidden flex items-center justify-center flex-shrink-0">
                    <img id="cover_preview" src="{{ old('cover_url', '') }}" alt="{{ __('Capa') }}" class="w-full h-full object-cover {{ old('cover_url') ? '' : 'hidden' }}">
                    <div id="cover_placeholder" class="text-ink-muted/60 flex flex-col items-center justify-center p-2 text-center {{ old('cover_url') ? 'hidden' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.4" stroke="currentColor" class="w-7 h-7">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                        </svg>
                    </div>
                </div>

                <div class="flex-1 min-w-0 space-y-3">
                    <x-ui.field :label="__('Título')" for="title" :required="true" error="title">
                        <x-ui.input type="text" id="title" name="title" required value="{{ old('title') }}" :placeholder="__('Título do livro')" />
                    </x-ui.field>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <x-ui.field :label="__('Autor')" for="author" class="sm:col-span-2">
                            <x-ui.input type="text" id="author" name="author" value="{{ old('author') }}" :placeholder="__('Autor / Criador')" />
                        </x-ui.field>

                        <x-ui.field :label="__('Quantidade')" for="quantity" :required="true" error="quantity">
                            <x-ui.input type="number" id="quantity" name="quantity" required min="1" value="{{ old('quantity', 1) }}" />
                        </x-ui.field>
                    </div>
                </div>
            </div>

            <div id="manual-duplicate-box" class="hidden p-3 rounded-2xl bg-surface-subtle border border-border-subtle"></div>

            <x-ui.field :label="__('Enviar ou fotografar capa (opcional)')" for="cover_file" :hint="__('Fotos grandes do celular são reduzidas automaticamente antes de enviar.')" error="cover_file">
                <input type="file" id="cover_file" name="cover_file" accept="image/*"
                    data-image-compress
                    data-max-dimension="1200"
                    data-max-bytes="1048576"
                    data-msg-optimizing="{{ __('Otimizando foto antes de enviar...') }}"
                    data-msg-done="{{ __('Foto otimizada: :from → :to') }}"
                    data-msg-ready="{{ __('Imagem pronta (:size)') }}"
                    data-msg-error="{{ __('Não foi possível reduzir esta imagem automaticamente. Escolha uma foto JPG ou PNG menor.') }}"
                    class="block w-full text-xs text-ink-muted file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-primary file:text-white hover:file:bg-primary-hover cursor-pointer">
            </x-ui.field>
        </x-ui.card>

        <!-- Progressive disclosure: optional bibliographic & shelf details -->
        <x-ui.accordion :title="__('Mais detalhes do livro e da estante (opcional)')" :subtitle="__('ISBN, editora, ano, páginas, sinopse, etiqueta, localização e nota pública')" :open="$detailsHaveErrors">
            <div class="space-y-5 pt-2">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-ui.field :label="__('ISBN')" for="isbn">
                        <x-ui.input type="text" id="isbn" name="isbn" value="{{ old('isbn') }}" />
                    </x-ui.field>

                    <x-ui.field :label="__('Editora')" for="publisher">
                        <x-ui.input type="text" id="publisher" name="publisher" value="{{ old('publisher') }}" />
                    </x-ui.field>

                    <x-ui.field :label="__('Ano')" for="publication_year">
                        <x-ui.input type="text" id="publication_year" name="publication_year" maxlength="4" value="{{ old('publication_year') }}" />
                    </x-ui.field>

                    <x-ui.field :label="__('Páginas')" for="pages">
                        <x-ui.input type="number" id="pages" name="pages" value="{{ old('pages') }}" />
                    </x-ui.field>

                    <x-ui.field :label="__('Assuntos / Tags')" for="subjects" class="sm:col-span-2" :hint="__('Separados por vírgula')">
                        <x-ui.input type="text" id="subjects" name="subjects" value="{{ old('subjects') }}" :placeholder="__('Literatura Brasileira, Romance, etc.')" />
                    </x-ui.field>

                    <x-ui.field :label="__('Sinopse / Descrição')" for="description" class="sm:col-span-2">
                        <x-ui.textarea id="description" name="description" rows="3">{{ old('description') }}</x-ui.textarea>
                    </x-ui.field>
                </div>

                <div class="pt-4 border-t border-border-subtle grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <label for="call_number" class="block text-xs font-semibold text-ink-secondary">{{ __('Código na Estante') }}</label>
                            <span id="auto-call-number-badge" class="hidden text-[10px] text-emerald-700 font-semibold bg-emerald-50 border border-emerald-200 px-1.5 py-0.5 rounded-md">
                                {{ __('Automático') }}
                            </span>
                        </div>
                        <x-ui.input type="text" id="call_number" name="call_number" :placeholder="__('ex: 869 M149d')" value="{{ old('call_number') }}" />
                    </div>

                    <x-ui.field :label="__('Estante / Prateleira')" for="shelf_location" :hint="__('Ex.: Sala, estante 2')">
                        <x-ui.input type="text" id="shelf_location" name="shelf_location" :placeholder="__('ex: Sala, estante 2')" value="{{ old('shelf_location') }}" />
                    </x-ui.field>
                </div>

                <!-- Dynamic Library Custom Fields -->
                <div id="library-custom-fields-wrapper" class="hidden pt-4 border-t border-border-subtle space-y-3">
                    <span class="block text-xs uppercase font-bold text-ink-secondary tracking-wider">
                        {{ __('Campos Personalizados Desta Unidade') }}
                    </span>
                    <div id="library-custom-fields-grid" class="grid grid-cols-1 sm:grid-cols-2 gap-4"></div>
                </div>

                @if(Auth::user()->isManager())
                    <div class="pt-4 border-t border-border-subtle space-y-3">
                        <div>
                            <h3 class="text-sm font-bold text-ink">{{ __('Nota pública da biblioteca (opcional)') }}</h3>
                            <p class="text-xs text-ink-muted">{{ __('Exibida na página do livro e no catálogo público da sua estante.') }}</p>
                        </div>
                        <x-ui.field :label="__('Nota (Estrelas)')" error="public_rating">
                            <x-ui.star-rating :interactive="true" name="public_rating" :rating="old('public_rating', 5)" size="md" />
                        </x-ui.field>
                        <x-ui.field :label="__('Seu Comentário')" for="public_comment" error="public_comment">
                            <x-ui.textarea id="public_comment" name="public_comment" rows="2" maxlength="1000"
                                :placeholder="__('Compartilhe uma recomendação ou nota sobre este livro...')">{{ old('public_comment') }}</x-ui.textarea>
                        </x-ui.field>
                    </div>
                @endif
            </div>
        </x-ui.accordion>

        <!-- Actions -->
        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 pt-1">
            <x-ui.button variant="ghost" :href="route('catalog.index')">{{ __('Cancelar') }}</x-ui.button>
            <x-ui.button type="submit" name="save_and_next" value="1" variant="secondary">
                {{ __('Salvar e cadastrar próximo') }}
            </x-ui.button>
            <x-ui.button type="submit" variant="primary" size="lg">
                {{ __('Salvar na estante') }}
            </x-ui.button>
        </div>
    </form>
</div>

<!-- Duplicate Book Confirmation Modal -->
<x-ui.modal id="duplicate-book-modal" heading-id="dup-modal-heading" max-width="max-w-md">
    <div class="space-y-4">
        <div class="space-y-1">
            <x-ui.badge tone="warning" size="xs">{{ __('Obra já cadastrada') }}</x-ui.badge>
            <h3 id="dup-modal-heading" class="text-lg font-bold text-ink pt-1">{{ __('Este livro já está na sua biblioteca!') }}</h3>
            <p id="dup-modal-book-title" class="text-sm font-semibold text-ink-secondary"></p>
        </div>

        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 text-xs text-amber-950 space-y-1.5">
            <div class="flex justify-between gap-2">
                <span class="text-amber-800">{{ __('Biblioteca') }}:</span>
                <strong id="dup-modal-library"></strong>
            </div>
            <div class="flex justify-between gap-2">
                <span class="text-amber-800">{{ __('Exemplares já cadastrados') }}:</span>
                <strong id="dup-modal-qty"></strong>
            </div>
            <div class="flex justify-between gap-2">
                <span class="text-amber-800">{{ __('Código na Estante') }}:</span>
                <strong id="dup-modal-call" class="font-mono"></strong>
            </div>
            <div class="flex justify-between gap-2">
                <span class="text-amber-800">{{ __('Estante / Prateleira') }}:</span>
                <strong id="dup-modal-shelf"></strong>
            </div>
        </div>

        <p class="text-xs text-ink-muted leading-relaxed">
            {{ __('Você adquiriu outro exemplar físico dessa mesma obra ou escaneou por engano? Escolha como deseja continuar:') }}
        </p>

        <div class="flex flex-col gap-2">
            <x-ui.button type="button" id="dup-modal-confirm-add" variant="primary" :full-width="true">
                + {{ __('Sim, adicionar novo(s) exemplar(es)') }}
            </x-ui.button>
            <x-ui.button id="dup-modal-edit-link" href="#" variant="secondary" :full-width="true">
                {{ __('Ver / editar cadastro existente') }}
            </x-ui.button>
            <x-ui.button type="button" id="dup-modal-cancel-next" variant="ghost" :full-width="true">
                {{ __('Cancelar e ler próximo livro') }}
            </x-ui.button>
        </div>
    </div>
</x-ui.modal>
@endsection

@section('scripts')
@php
    $catalogCreateConfig = [
        'lookupUrl' => route('catalog.lookup'),
        'checkDuplicatesUrl' => route('catalog.check_duplicates'),
        'customFieldsUrlTemplate' => url('/libraries/__ID__/custom-fields'),
        'oldCustomFieldsValues' => $oldCustomFields,
        'singleLibraryName' => $singleLibrary?->name ?? '',
        'duplicateWarning' => $duplicateWarning,
        'i18n' => [
            'invalidIsbn' => __('Por favor, digite um ISBN válido.'),
            'internalFoundTitle' => __('Obra localizada no catálogo interno!'),
            'internalFoundDesc' => __('Os dados cadastrados na base foram autopreenchidos. Alterações nos metadados gerais serão enviadas para a curadoria.'),
            'externalFoundTitle' => __('Obra resgatada das bases externas na internet.'),
            'externalFoundDesc' => __('Confira os dados preenchidos e confirme o cadastro.'),
            'lookupNotFound' => __('Livro não localizado nas bases internas ou externas. O ISBN foi mantido — preencha os dados manualmente para cadastrar.'),
            'lookupError' => __('Não foi possível consultar os metadados agora. Verifique sua conexão ou preencha manualmente.'),
            'existingCopyMessage' => __('Esta unidade já possui :count exemplar(es) desta obra. Confirme no aviso antes de somar outro exemplar.'),
            'possibleDuplicates' => __('Obras parecidas já cadastradas:'),
            'alreadyInLibraryShort' => __('já na sua biblioteca'),
            'inCollectiveShort' => __('base coletiva'),
            'inspectDuplicateBtn' => __('Ver opções'),
            'useBookDataBtn' => __('Usar dados'),
            'callNumberLabel' => __('Código na Estante'),
            'locationLabel' => __('Local'),
            'selectOption' => __('Selecione'),
            'yes' => __('Sim'),
            'suggestedLabel' => __('Sugerido'),
            'autoSequential' => __('Automático (sequencial)'),
            'lowestAvailable' => __('Menor disponível'),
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
<script type="application/json" id="catalog-create-config">@json($catalogCreateConfig)</script>
@vite('resources/js/catalog/create.js')
@endsection
