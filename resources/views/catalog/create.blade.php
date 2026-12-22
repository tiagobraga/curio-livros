@extends('layouts.app')

@section('title', __('Catalogar Livro'))

@section('content')
@php
    $oldCustomFieldsRaw = old('custom_fields_values', '');
    $oldCustomFields = is_string($oldCustomFieldsRaw) ? (json_decode($oldCustomFieldsRaw, true) ?: []) : (is_array($oldCustomFieldsRaw) ? $oldCustomFieldsRaw : []);
    $selectedLibraryId = $selectedLibraryId ?? old('library_id');
@endphp

<div class="space-y-8">
    <!-- Back Link & Header -->
    <div>
        <a href="{{ route('catalog.index') }}" class="inline-flex items-center gap-2 text-sm text-slate-400 hover:text-slate-200 transition duration-150">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
            {{ __('Voltar ao catálogo') }}
        </a>
    </div>

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-slate-100">{{ __('Catalogar Novo Livro') }}</h1>
            <p class="text-sm text-slate-400 mt-1">{{ __('Insira o ISBN para buscar automaticamente os metadados bibliográficos ou preencha manualmente.') }}</p>
        </div>
    </div>

    @if(session('last_created_book_id'))
        <div class="rounded-2xl p-4 text-xs font-medium border bg-emerald-500/10 border-emerald-500/25 text-emerald-800 flex flex-wrap items-center justify-between gap-2">
            <span>
                {{ __('Último livro cadastrado:') }} <strong>{{ session('last_created_book_title') }}</strong>
            </span>
            <a href="{{ route('catalog.show', session('last_created_book_id')) }}" class="font-semibold text-primary hover:underline">
                {{ __('Ver obra') }} →
            </a>
        </div>
    @endif

    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

        <!-- Left Column: Search & Camera / Preview -->
        <div class="space-y-6">
            <!-- ISBN Search Box -->
            <div class="bg-slate-900/30 backdrop-blur border border-slate-800/80 rounded-3xl p-6 shadow-xl space-y-4">
                <h2 class="text-lg font-bold text-slate-200">{{ __('Busca Rápida por Código') }}</h2>

                <div class="space-y-3">
                    <div class="relative">
                        <input type="text" id="isbn_search" inputmode="text" autocomplete="off"
                            placeholder="{{ __('Digite o ISBN (ex: 9788535902778)...') }}"
                            class="w-full bg-slate-900/50 border border-slate-800 rounded-xl pl-4 pr-20 py-3 text-sm text-slate-100 placeholder-slate-500 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition duration-200">
                        <button type="button" id="search-isbn-btn"
                            class="absolute right-2 top-2 px-3 py-1.5 bg-primary hover:bg-primary-hover text-white rounded-lg text-xs font-semibold transition duration-150 cursor-pointer">
                            {{ __('Buscar') }}
                        </button>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button type="button" id="start-btn"
                            class="flex-1 bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700/80 font-medium py-2.5 px-3 rounded-xl text-xs transition duration-150 flex items-center justify-center gap-2 cursor-pointer">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4 text-blue-500">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0ZM18.75 10.5h.008v.008h-.008V10.5Z" />
                            </svg>
                            {{ __('Usar Câmera (Scanner)') }}
                        </button>
                        <button type="button" id="stop-btn"
                            class="hidden flex-1 bg-red-950/40 text-red-700 border border-red-900/40 hover:bg-red-900/20 font-medium py-2.5 px-3 rounded-xl text-xs transition duration-150 flex items-center justify-center gap-2 cursor-pointer">
                            {{ __('Parar Câmera') }}
                        </button>

                        <label for="barcode-file-input"
                            class="bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700/80 font-medium py-2.5 px-3 rounded-xl text-xs transition duration-150 flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4 text-primary">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M3.75 21h16.5A2.25 2.25 0 0 0 22.5 18.75V5.25A2.25 2.25 0 0 0 20.25 3H3.75A2.25 2.25 0 0 0 1.5 5.25v13.5A2.25 2.25 0 0 0 3.75 21Z" />
                            </svg>
                            {{ __('Ler de foto') }}
                        </label>
                        <input type="file" id="barcode-file-input" accept="image/*" capture="environment" class="hidden">
                    </div>
                </div>

                <!-- Inline Scanner Error Box -->
                <div id="scanner-error-box" role="alert" class="hidden rounded-2xl p-3 text-xs border bg-red-100 border-red-300 text-red-900">
                    <span id="scanner-error-text"></span>
                </div>

                <!-- Inline Lookup Error Box -->
                <div id="lookup-error-box" role="alert" class="hidden rounded-2xl p-3 text-xs border bg-amber-50 border-amber-300 text-amber-900">
                    <span id="lookup-error-text"></span>
                </div>

                <!-- Camera Scanner Box -->
                <div id="reader-container" class="hidden relative mt-4 overflow-hidden rounded-2xl border border-slate-800 bg-black flex flex-col items-center">
                    <div class="relative w-full bg-black overflow-hidden">
                        <video id="scanner-video" class="w-full max-h-[60vh] object-cover block" playsinline webkit-playsinline muted autoplay></video>
                        <div class="pointer-events-none absolute inset-0 flex items-center justify-center px-4">
                            <div class="relative w-full max-w-[90%] h-[40%] max-h-40 min-h-[88px] border-2 border-emerald-400/90 rounded-lg">
                                <div class="absolute inset-x-2 top-1/2 -translate-y-1/2 h-0.5 bg-red-500/80"></div>
                            </div>
                        </div>
                    </div>

                    <div class="w-full p-2.5 bg-slate-900 border-t border-slate-800 flex flex-wrap items-center justify-between gap-2">
                        <div id="camera-select-wrapper" class="hidden flex-1 min-w-0">
                            <label for="camera-select" class="sr-only">{{ __('Selecionar câmera') }}</label>
                            <select id="camera-select" class="w-full bg-slate-950 border border-slate-700 rounded-lg px-2 py-1 text-[11px] text-slate-200 focus:outline-none focus:border-primary"></select>
                        </div>
                        <button type="button" id="torch-btn" aria-pressed="false"
                            class="hidden px-2.5 py-1 rounded-lg border border-slate-700 bg-slate-950 text-[11px] font-medium text-slate-200 transition duration-150 flex items-center gap-1 cursor-pointer">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-3.5 h-3.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m3.75 13.5 10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75Z" />
                            </svg>
                            {{ __('Lanterna') }}
                        </button>
                    </div>

                    <div class="p-2.5 bg-slate-900 w-full text-center text-[10px] text-slate-500 border-t border-slate-800">
                        <span id="scanner-status-text" aria-live="polite" class="block font-medium text-slate-300 mb-0.5"></span>
                        {{ __('Aponte a câmera traseira do celular para o código de barras (EAN-13/ISBN).') }} {{ __('Alinhe o código de barras dentro da moldura.') }}
                    </div>
                </div>

                <!-- Loading Spinner Box -->
                <div id="loading-box" style="display: none;" class="py-12 flex flex-col items-center justify-center bg-slate-900/20 rounded-2xl border border-slate-850">
                    <div class="w-8 h-8 border-4 border-primary border-t-transparent rounded-full animate-spin"></div>
                    <span class="text-xs text-slate-400 mt-3 font-medium">{{ __('Buscando metadados...') }}</span>
                </div>
            </div>

            <!-- Cover Preview & Upload Box -->
            <div id="cover-preview-box" class="bg-slate-900/30 backdrop-blur border border-slate-800/80 rounded-3xl p-6 shadow-xl flex flex-col items-center justify-center text-center space-y-4">
                <span class="block text-xs font-semibold uppercase tracking-wider text-slate-500 w-full text-left">{{ __('Pré-visualização da Capa') }}</span>

                <div class="w-48 aspect-[3/4] bg-slate-950 rounded-2xl border border-slate-800/80 overflow-hidden flex items-center justify-center relative">
                    <img id="cover_preview" src="{{ old('cover_url', '') }}" alt="{{ __('Capa') }}" class="w-full h-full object-cover {{ old('cover_url') ? '' : 'hidden' }}">
                    <div id="cover_placeholder" class="text-slate-700 flex flex-col items-center justify-center p-4 {{ old('cover_url') ? 'hidden' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1" stroke="currentColor" class="w-16 h-16 mb-2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                        </svg>
                        <span class="text-[10px] uppercase tracking-wide">{{ __('Sem imagem da capa') }}</span>
                    </div>
                </div>

                <div class="w-full space-y-1.5 text-left">
                    <label for="cover_file" class="block text-[11px] uppercase font-bold text-slate-400 tracking-wider">
                        {{ __('Enviar ou fotografar capa (opcional)') }}
                    </label>
                    <input type="file" id="cover_file" name="cover_file" form="catalog-create-form" accept="image/*"
                        class="block w-full text-xs text-slate-400 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-primary file:text-white hover:file:bg-primary-hover cursor-pointer">
                    <p class="text-[10px] text-slate-500">{{ __('Formatos aceitos: JPG, PNG, WebP (máx. 4 MB).') }}</p>
                    @error('cover_file') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    @error('cover_url') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <!-- Right Column: Registration Form -->
        <div class="lg:col-span-2">
            <form id="catalog-create-form" action="{{ route('catalog.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                @csrf
                <input type="hidden" name="item_type" value="book">
                <input type="hidden" id="cover_url" name="cover_url" value="{{ old('cover_url') }}">

                <!-- Section 1: BIBFRAME Bibliographic Metadata (Work/Instance) -->
                <div class="bg-slate-900/30 backdrop-blur border border-slate-800/80 rounded-3xl p-6 md:p-8 shadow-xl space-y-6">
                    <h2 class="text-xl font-bold text-slate-100 flex items-center gap-2 border-b border-slate-850 pb-4">
                        <span class="p-1.5 bg-blue-500/10 text-blue-600 rounded-lg">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                            </svg>
                        </span>
                        {{ __('Metadados Bibliográficos (Central)') }}
                    </h2>

                    <!-- Notification Badge for Lookup Source (Internal DB vs External APIs) -->
                    <div id="source-badge" class="hidden rounded-2xl p-4 text-xs font-medium border flex items-center gap-3">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5 flex-shrink-0">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                        </svg>
                        <span id="source-text"></span>
                    </div>

                    <!-- Existing Copy Warning Badge -->
                    <div id="existing-copy-badge" role="status" class="hidden rounded-2xl p-4 text-xs font-medium border bg-amber-50 border-amber-300 text-amber-900 flex items-center gap-3">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5 flex-shrink-0 text-amber-600">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                        </svg>
                        <span id="existing-copy-text"></span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <!-- Title -->
                        <div class="md:col-span-2 space-y-1.5">
                            <label for="title" class="block text-xs uppercase font-bold text-slate-400 tracking-wider">{{ __('Título') }} <span class="text-red-500">*</span></label>
                            <input type="text" id="title" name="title" required value="{{ old('title') }}"
                                class="w-full bg-slate-950 border border-slate-800/80 rounded-xl px-4 py-2.5 text-sm text-slate-100 focus:outline-none focus:border-blue-500 transition duration-150">
                            @error('title') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <!-- Author -->
                        <div class="space-y-1.5">
                            <label for="author" class="block text-xs uppercase font-bold text-slate-400 tracking-wider">{{ __('Autor / Criador') }}</label>
                            <input type="text" id="author" name="author" value="{{ old('author') }}"
                                class="w-full bg-slate-950 border border-slate-800/80 rounded-xl px-4 py-2.5 text-sm text-slate-100 focus:outline-none focus:border-blue-500 transition duration-150">
                        </div>

                        <!-- ISBN -->
                        <div class="space-y-1.5">
                            <label for="isbn" class="block text-xs uppercase font-bold text-slate-400 tracking-wider">{{ __('ISBN') }}</label>
                            <input type="text" id="isbn" name="isbn" value="{{ old('isbn') }}"
                                class="w-full bg-slate-950 border border-slate-800/80 rounded-xl px-4 py-2.5 text-sm text-slate-100 focus:outline-none focus:border-blue-500 transition duration-150">
                        </div>

                        <!-- Publisher -->
                        <div class="space-y-1.5">
                            <label for="publisher" class="block text-xs uppercase font-bold text-slate-400 tracking-wider">{{ __('Editora') }}</label>
                            <input type="text" id="publisher" name="publisher" value="{{ old('publisher') }}"
                                class="w-full bg-slate-950 border border-slate-800/80 rounded-xl px-4 py-2.5 text-sm text-slate-100 focus:outline-none focus:border-blue-500 transition duration-150">
                        </div>

                        <!-- Publication Year & Pages -->
                        <div class="grid grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <label for="publication_year" class="block text-xs uppercase font-bold text-slate-400 tracking-wider">{{ __('Ano') }}</label>
                                <input type="text" id="publication_year" name="publication_year" maxlength="4" value="{{ old('publication_year') }}"
                                    class="w-full bg-slate-950 border border-slate-800/80 rounded-xl px-4 py-2.5 text-sm text-slate-100 focus:outline-none focus:border-blue-500 transition duration-150">
                            </div>
                            <div class="space-y-1.5">
                                <label for="pages" class="block text-xs uppercase font-bold text-slate-400 tracking-wider">{{ __('Páginas') }}</label>
                                <input type="number" id="pages" name="pages" value="{{ old('pages') }}"
                                    class="w-full bg-slate-950 border border-slate-800/80 rounded-xl px-4 py-2.5 text-sm text-slate-100 focus:outline-none focus:border-blue-500 transition duration-150">
                            </div>
                        </div>

                        <!-- Subjects / Tags -->
                        <div class="md:col-span-2 space-y-1.5">
                            <label for="subjects" class="block text-xs uppercase font-bold text-slate-400 tracking-wider">{{ __('Assuntos / Tags') }} <span class="text-[10px] text-slate-500 lowercase normal-case">({{ __('separados por vírgula') }})</span></label>
                            <input type="text" id="subjects" name="subjects" value="{{ old('subjects') }}"
                                placeholder="{{ __('Literatura Brasileira, Romance, História, etc.') }}"
                                class="w-full bg-slate-950 border border-slate-800/80 rounded-xl px-4 py-2.5 text-sm text-slate-100 focus:outline-none focus:border-blue-500 transition duration-150">
                        </div>

                        <!-- Description -->
                        <div class="md:col-span-2 space-y-1.5">
                            <label for="description" class="block text-xs uppercase font-bold text-slate-400 tracking-wider">{{ __('Sinopse / Descrição') }}</label>
                            <textarea id="description" name="description" rows="4"
                                class="w-full bg-slate-950 border border-slate-800/80 rounded-xl px-4 py-2.5 text-sm text-slate-100 focus:outline-none focus:border-blue-500 transition duration-150">{{ old('description') }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- Section 2: BIBFRAME Item / Local physical copy metadata -->
                <div class="bg-slate-900/30 backdrop-blur border border-slate-800/80 rounded-3xl p-6 md:p-8 shadow-xl space-y-6">
                    <h2 class="text-xl font-bold text-slate-100 flex items-center gap-2 border-b border-slate-850 pb-4">
                        <span class="p-1.5 bg-indigo-500/10 text-indigo-600 rounded-lg">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25s-7.5-4.108-7.5-11.25a7.5 7.5 0 1 1 15 0Z" />
                            </svg>
                        </span>
                        {{ __('Dados do Exemplar Físico (Local)') }}
                    </h2>

                    <div class="space-y-5">
                        <!-- Library Selector -->
                        <div class="space-y-1.5">
                            <label for="library_id" class="block text-xs uppercase font-bold text-slate-400 tracking-wider">{{ __('Biblioteca / Unidade') }} <span class="text-red-500">*</span></label>
                            <select id="library_id" name="library_id" required
                                class="w-full bg-slate-950 border border-slate-800/80 rounded-xl px-4 py-2.5 text-sm text-slate-100 focus:outline-none focus:border-blue-500 transition duration-150">
                                @foreach($libraries as $library)
                                    <option value="{{ $library->id }}" {{ (string) $selectedLibraryId === (string) $library->id ? 'selected' : '' }}>
                                        {{ $library->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('library_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                            <!-- Call Number -->
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <label for="call_number" class="block text-xs uppercase font-bold text-slate-400 tracking-wider">{{ __('Nº de Chamada') }}</label>
                                    <span id="auto-call-number-badge" class="hidden text-[10px] text-emerald-700 font-medium bg-emerald-500/10 border border-emerald-500/20 px-1.5 py-0.5 rounded-md">
                                        ✨ {{ __('Automático') }}
                                    </span>
                                </div>
                                <input type="text" id="call_number" name="call_number" placeholder="{{ __('ex: 869 M149d') }}" value="{{ old('call_number') }}"
                                    class="w-full bg-slate-950 border border-slate-800/80 rounded-xl px-4 py-2.5 text-sm text-slate-100 focus:outline-none focus:border-blue-500 transition duration-150">
                            </div>

                            <!-- Shelf Location -->
                            <div class="space-y-1.5">
                                <label for="shelf_location" class="block text-xs uppercase font-bold text-slate-400 tracking-wider">{{ __('Estante / Prateleira') }}</label>
                                <input type="text" id="shelf_location" name="shelf_location" placeholder="{{ __('ex: Corredor A, Estante 3') }}" value="{{ old('shelf_location') }}"
                                    class="w-full bg-slate-950 border border-slate-800/80 rounded-xl px-4 py-2.5 text-sm text-slate-100 focus:outline-none focus:border-blue-500 transition duration-150">
                            </div>

                            <!-- Quantity -->
                            <div class="space-y-1.5">
                                <label for="quantity" class="block text-xs uppercase font-bold text-slate-400 tracking-wider">{{ __('Quantidade') }} <span class="text-red-500">*</span></label>
                                <input type="number" id="quantity" name="quantity" required min="1" value="{{ old('quantity', 1) }}"
                                    class="w-full bg-slate-950 border border-slate-800/80 rounded-xl px-4 py-2.5 text-sm text-slate-100 focus:outline-none focus:border-blue-500 transition duration-150">
                                @error('quantity') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <!-- Hidden input for custom field values -->
                        <input type="hidden" name="custom_fields_values" id="custom_fields_values_json" value="{{ is_string($oldCustomFieldsRaw) ? $oldCustomFieldsRaw : json_encode($oldCustomFields) }}">

                        <!-- Dynamic Library Custom Fields Container -->
                        <div id="library-custom-fields-wrapper" class="hidden pt-4 border-t border-slate-800 space-y-3">
                            <span class="block text-xs uppercase font-bold text-slate-300 tracking-wider flex items-center gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-primary" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 0 1 0 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 0 1 0-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                </svg>
                                {{ __('Campos Personalizados Desta Unidade') }}
                            </span>
                            <div id="library-custom-fields-grid" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                                <!-- Preenchido dinamicamente via JS -->
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 3 (Managers/Owners): Optional Public Comment -->
                @if(Auth::user()->isManager())
                    <div class="bg-slate-900/30 backdrop-blur border border-slate-800/80 rounded-3xl p-6 md:p-8 shadow-xl space-y-5">
                        <div>
                            <h2 class="text-xl font-bold text-slate-100 flex items-center gap-2">
                                <span class="p-1.5 bg-amber-500/10 text-amber-600 rounded-lg">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 0 1 .865-.501 48.172 48.172 0 0 0 3.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z" />
                                    </svg>
                                </span>
                                {{ __('Comentário Público da Biblioteca (Opcional)') }}
                            </h2>
                            <p class="text-xs text-slate-400 mt-1">{{ __('Este comentário será exibido publicamente na página da obra e no catálogo público da sua biblioteca.') }}</p>
                        </div>

                        <div class="space-y-4">
                            <div class="space-y-1.5">
                                <label class="block text-xs uppercase font-bold text-slate-400 tracking-wider">{{ __('Nota (Estrelas)') }}</label>
                                <div class="flex items-center gap-2">
                                    @for($i = 1; $i <= 5; $i++)
                                        <label class="cursor-pointer">
                                            <input type="radio" name="public_rating" value="{{ $i }}" {{ (int) old('public_rating', 5) === $i ? 'checked' : '' }} class="sr-only peer">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-7 h-7 text-slate-600 hover:text-amber-400 peer-checked:text-amber-400 peer-checked:fill-amber-400 transition duration-150">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499c.15-.36.66-.36.81 0l1.83 4.245 4.56.368c.393.03.548.513.257.8l-3.393 3.125 1.01 4.5c.088.39-.31.68-.667.477L12 14.656l-3.924 2.15c-.356.202-.756-.087-.668-.477l1.01-4.5L5.025 8.78c-.29-.286-.135-.77.257-.8l4.56-.369 1.83-4.245z" />
                                            </svg>
                                        </label>
                                    @endfor
                                </div>
                                @error('public_rating') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div class="space-y-1.5">
                                <label for="public_comment" class="block text-xs uppercase font-bold text-slate-400 tracking-wider">{{ __('Seu Comentário (máximo 1000 caracteres)') }}</label>
                                <textarea id="public_comment" name="public_comment" rows="3" maxlength="1000"
                                    placeholder="{{ __('Compartilhe uma recomendação ou nota sobre esta obra...') }}"
                                    class="w-full bg-slate-950 border border-slate-800/80 rounded-xl px-4 py-2.5 text-sm text-slate-100 placeholder-slate-500 focus:outline-none focus:border-blue-500 transition duration-150">{{ old('public_comment') }}</textarea>
                                @error('public_comment') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>
                @endif

                <!-- Submit Buttons -->
                <div class="flex flex-wrap items-center justify-end gap-3">
                    <a href="{{ route('catalog.index') }}" class="bg-slate-900 hover:bg-slate-800 text-slate-400 border border-slate-800 font-medium px-6 py-3 rounded-xl text-sm transition duration-150">
                        {{ __('Cancelar') }}
                    </a>
                    <button type="submit" name="save_and_next" value="1"
                        class="bg-slate-900 hover:bg-slate-800 text-primary border border-primary/40 font-semibold px-6 py-3 rounded-xl text-sm transition duration-150 cursor-pointer">
                        {{ __('Salvar e cadastrar próximo') }}
                    </button>
                    <button type="submit" class="bg-primary hover:bg-primary-hover text-white font-medium px-8 py-3 rounded-xl text-sm transition duration-150 shadow-lg shadow-emerald-950/15 cursor-pointer">
                        {{ __('Confirmar e Salvar no Acervo') }}
                    </button>
                </div>
            </form>
        </div>

    </div>
</div>
@endsection

@section('scripts')
@php
    $catalogCreateConfig = [
        'lookupUrl' => route('catalog.lookup'),
        'customFieldsUrlTemplate' => url('/libraries/__ID__/custom-fields'),
        'oldCustomFieldsValues' => $oldCustomFields,
        'i18n' => [
            'invalidIsbn' => __('Por favor, digite um ISBN válido.'),
            'internalFoundTitle' => __('Obra localizada no catálogo interno!'),
            'internalFoundDesc' => __('Os dados cadastrados na base foram autopreenchidos. Se você fizer alguma alteração nos metadados, ela será enviada como sugestão de edição para a curadoria.'),
            'externalFoundTitle' => __('Obra resgatada das bases externas na internet.'),
            'externalFoundDesc' => __('Confira os dados preenchidos e confirme o cadastro.'),
            'lookupNotFound' => __('Livro não localizado nas bases internas ou externas. O ISBN foi mantido — preencha os dados manualmente para cadastrar.'),
            'lookupError' => __('Não foi possível consultar os metadados agora. Verifique sua conexão ou preencha manualmente.'),
            'existingCopyMessage' => __('Esta unidade já possui :count exemplar(es) desta obra. Ao salvar, a nova quantidade será somada.'),
            'callNumberLabel' => __('Nº de Chamada'),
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
