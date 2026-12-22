@extends('layouts.app')

@section('title', __('Novo Empréstimo'))

@section('content')
@php
    $duplicateLoanWarning = session('duplicate_loan_warning');
    $readersPayload = $readers->map(function ($r) {
        return [
            'id' => (int) $r->id,
            'name' => (string) $r->name,
            'email' => (string) $r->email,
            'phone' => (string) ($r->phone ?? ''),
            'is_placeholder_email' => str_ends_with(strtolower($r->email), '@local.biblio.invalid'),
            'library_ids' => $r->libraries->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
            'active_loans_count' => (int) ($r->active_loans_count ?? 0),
            'overdue_loans_count' => (int) ($r->overdue_loans_count ?? 0),
        ];
    })->values();

    $copiesPayload = $availableCopies->map(function ($c) {
        return [
            'id' => (int) $c->id,
            'title' => (string) ($c->centralItem?->title ?? ''),
            'call_number' => (string) ($c->call_number ?? ''),
            'shelf_location' => (string) ($c->shelf_location ?? ''),
            'isbn' => (string) ($c->centralItem?->isbn ?? ''),
            'library_id' => (int) $c->library_id,
            'library_name' => (string) ($c->library?->name ?? ''),
            'available_qty' => max(0, (int) $c->quantity - (int) ($c->active_loans_count ?? 0)),
        ];
    })->values();
@endphp

<div class="space-y-8">
    <x-ui.page-header
        :title="__('Registrar Empréstimo')"
        :subtitle="__('Escolha o amigo ou leitor, selecione o livro e defina o prazo combinado.')"
        :back-url="route('loans.index')"
        :back-label="__('Voltar para empréstimos')"
    />

    <!-- Form Container -->
    <div class="max-w-2xl bg-white border border-brand-border rounded-3xl p-6 md:p-8 shadow-xl space-y-6">
        @if($duplicateLoanWarning)
            <div class="bg-amber-50 border border-amber-300 text-amber-950 p-4 rounded-2xl text-xs space-y-2">
                <p class="font-semibold">{{ $duplicateLoanWarning }}</p>
                <label class="inline-flex items-center gap-2 cursor-pointer font-medium">
                    <input type="checkbox" id="chk-confirm-duplicate-loan" class="rounded border-amber-400 text-primary focus:ring-primary">
                    <span>{{ __('Confirmo que desejo emprestar outro exemplar deste título para este leitor.') }}</span>
                </label>
            </div>
        @endif

        <form action="{{ route('loans.store') }}" method="POST" class="space-y-6" id="loan-create-form">
            @csrf
            <input type="hidden" name="confirm_duplicate_loan" id="confirm_duplicate_loan" value="0">

            <!-- Reader Autocomplete + Quick Create -->
            <div class="space-y-2 relative" id="autocomplete-reader-container">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    <label for="reader_search" class="block text-xs uppercase font-bold text-slate-500 tracking-wider">{{ __('Leitor (Usuário)') }} <span class="text-red-500">*</span></label>
                    <button type="button" onclick="openQuickReaderModal()" class="text-xs font-semibold text-primary hover:underline cursor-pointer">
                        + {{ __('Novo leitor rápido') }}
                    </button>
                </div>
                <div class="relative">
                    <input type="text" id="reader_search" placeholder="{{ __('Comece a digitar o nome ou e-mail...') }}" autocomplete="off"
                        class="w-full bg-slate-950 border border-slate-800 rounded-xl pl-10 pr-4 py-3 text-sm text-slate-100 placeholder-slate-400 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition duration-200">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="absolute left-3.5 top-3.5 w-4 h-4 text-slate-400">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                </div>
                <input type="hidden" id="user_id" name="user_id" required value="{{ old('user_id') }}">

                <div id="reader_dropdown" class="hidden absolute left-0 right-0 mt-1 max-h-60 overflow-y-auto bg-white border border-brand-border rounded-xl shadow-xl z-30 divide-y divide-brand-border/40"></div>
                <div id="reader-status-alert" class="hidden rounded-xl p-3 text-xs font-medium border"></div>
                @error('user_id')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Book / Local Copy Autocomplete + Barcode Scanner -->
            <div class="space-y-2 relative" id="autocomplete-book-container">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    <label for="book_search" class="block text-xs uppercase font-bold text-slate-500 tracking-wider">{{ __('Livro / Exemplar Disponível') }} <span class="text-red-500">*</span></label>
                    <div class="flex items-center gap-2">
                        <button type="button" id="loan-scan-btn" class="text-xs font-semibold text-primary hover:underline cursor-pointer inline-flex items-center gap-1">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
                            </svg>
                            {{ __('Escanear ISBN') }}
                        </button>
                        <button type="button" id="loan-stop-scan-btn" class="hidden text-xs font-semibold text-red-600 hover:underline cursor-pointer">{{ __('Parar Câmera') }}</button>
                        <label for="loan-barcode-file-input" class="text-xs font-semibold text-slate-500 hover:text-primary cursor-pointer">{{ __('Ler de foto') }}</label>
                        <input type="file" id="loan-barcode-file-input" accept="image/*" capture="environment" class="hidden">
                    </div>
                </div>
                <div class="relative">
                    <input type="text" id="book_search" placeholder="{{ __('Comece a digitar o título, chamada ou ISBN...') }}" autocomplete="off"
                        class="w-full bg-slate-950 border border-slate-800 rounded-xl pl-10 pr-4 py-3 text-sm text-slate-100 placeholder-slate-400 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition duration-200">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="absolute left-3.5 top-3.5 w-4 h-4 text-slate-400">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                </div>
                <input type="hidden" id="local_copy_id" name="local_copy_id" required value="{{ old('local_copy_id', $preselectedCopyId) }}">

                <div id="loan-scanner-error-box" class="hidden rounded-xl p-2.5 text-xs bg-red-50 border border-red-200 text-red-800">
                    <span id="loan-scanner-error-text"></span>
                </div>
                <div id="loan-scanner-container" class="hidden overflow-hidden rounded-2xl border border-slate-800 bg-black">
                    <video id="loan-scanner-video" class="w-full max-h-60 object-cover block" playsinline webkit-playsinline muted autoplay></video>
                    <div class="p-2 bg-slate-900 flex items-center justify-between gap-2 text-[10px] text-slate-300">
                        <span id="loan-scanner-status-text"></span>
                        <div id="loan-camera-select-wrapper" class="hidden"><select id="loan-camera-select" class="bg-slate-950 border border-slate-700 rounded px-2 py-0.5 text-[10px]"></select></div>
                        <button type="button" id="loan-torch-btn" class="hidden px-2 py-0.5 rounded border border-slate-700 text-[10px]">{{ __('Lanterna') }}</button>
                    </div>
                </div>

                <div id="book_dropdown" class="hidden absolute left-0 right-0 mt-1 max-h-60 overflow-y-auto bg-white border border-brand-border rounded-xl shadow-xl z-30 divide-y divide-brand-border/40"></div>
                <p class="text-[10px] text-slate-500">{{ __('Apenas obras com saldo físico disponível nas suas unidades são listadas.') }}</p>
                @error('local_copy_id')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Due Date + Quick Shortcuts -->
            <div class="space-y-2">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    <label for="due_date" class="block text-xs uppercase font-bold text-slate-500 tracking-wider">{{ __('Data de Devolução (Limite)') }} <span class="text-red-500">*</span></label>
                    <div class="flex items-center gap-1.5">
                        @foreach([7, 14, 30] as $days)
                            <button type="button" onclick="setLoanDueDays({{ $days }})"
                                    class="px-2.5 py-1 rounded-lg bg-slate-950 hover:bg-primary hover:text-white border border-brand-border text-[11px] font-semibold text-slate-300 transition cursor-pointer">
                                +{{ $days }} {{ __('dias') }}
                            </button>
                        @endforeach
                    </div>
                </div>
                <input type="date" id="due_date" name="due_date" required min="{{ date('Y-m-d') }}" value="{{ old('due_date', $defaultDueDate) }}"
                    class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-3 text-sm text-slate-100 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition duration-200">
                @error('due_date')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Optional Notes -->
            <div class="space-y-2">
                <label for="notes" class="block text-xs uppercase font-bold text-slate-500 tracking-wider">{{ __('Observações (opcional)') }}</label>
                <textarea id="notes" name="notes" rows="2" maxlength="500" placeholder="{{ __('Ex.: estado da capa, local de entrega, combinado especial...') }}"
                    class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-sm text-slate-100 focus:outline-none focus:border-primary transition duration-200">{{ old('notes') }}</textarea>
            </div>

            <!-- Action buttons -->
            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 pt-4 border-t border-border-subtle">
                <x-ui.button variant="ghost" :href="route('loans.index')">{{ __('Cancelar') }}</x-ui.button>
                <x-ui.button type="submit" variant="primary" size="lg">{{ __('Registrar Empréstimo') }}</x-ui.button>
            </div>
        </form>
    </div>
</div>

<!-- Quick Reader Registration Modal -->
<div id="quick-reader-modal" role="dialog" aria-modal="true" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/50 backdrop-blur-xs hidden sm:p-4">
    <div class="bg-surface border border-border-subtle rounded-t-3xl sm:rounded-3xl p-5 sm:p-6 max-w-md w-full shadow-2xl space-y-4 max-h-[92vh] overflow-y-auto pb-safe">
        <div class="flex items-start justify-between gap-3 pb-3 border-b border-brand-border">
            <div>
                <h3 class="text-base font-bold text-slate-100">{{ __('Cadastro Rápido de Leitor') }}</h3>
                <p class="text-xs text-slate-500 mt-0.5">{{ __('Adicione um amigo ou leitor sem sair desta tela.') }}</p>
            </div>
            <button type="button" onclick="closeQuickReaderModal()" class="text-slate-500 hover:text-slate-100 p-1 cursor-pointer">&times;</button>
        </div>

        <div id="quick-reader-error" class="hidden p-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs"></div>

        <form id="quick-reader-form" class="space-y-3">
            <div class="space-y-1">
                <label for="qr_name" class="block text-[11px] uppercase font-bold text-slate-500">{{ __('Nome') }} *</label>
                <input type="text" id="qr_name" required class="w-full bg-slate-950 border border-brand-border rounded-xl px-3.5 py-2 text-sm text-slate-100">
            </div>
            <div class="space-y-1">
                <label for="qr_library_id" class="block text-[11px] uppercase font-bold text-slate-500">{{ __('Biblioteca') }} *</label>
                <select id="qr_library_id" required class="w-full bg-slate-950 border border-brand-border rounded-xl px-3.5 py-2 text-sm text-slate-100">
                    @foreach($staffLibraries as $lib)
                        <option value="{{ $lib->id }}">{{ $lib->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="space-y-1">
                <label for="qr_phone" class="block text-[11px] uppercase font-bold text-slate-500">{{ __('WhatsApp / Telefone (opcional)') }}</label>
                <input type="text" id="qr_phone" placeholder="(11) 99999-9999" class="w-full bg-slate-950 border border-brand-border rounded-xl px-3.5 py-2 text-sm text-slate-100">
            </div>
            <div class="space-y-1">
                <label for="qr_email" class="block text-[11px] uppercase font-bold text-slate-500">{{ __('E-mail (opcional)') }}</label>
                <input type="email" id="qr_email" placeholder="leitor@exemplo.com" class="w-full bg-slate-950 border border-brand-border rounded-xl px-3.5 py-2 text-sm text-slate-100">
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-brand-border">
                <button type="button" onclick="closeQuickReaderModal()" class="bg-white border border-brand-border text-slate-500 px-4 py-2 rounded-xl text-xs font-semibold cursor-pointer">{{ __('Cancelar') }}</button>
                <button type="submit" id="qr_submit_btn" class="bg-primary hover:bg-primary-hover text-white px-4 py-2 rounded-xl text-xs font-semibold cursor-pointer">{{ __('Cadastrar e Selecionar') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script type="application/json" id="loan-create-data">@json([
    'readers' => $readersPayload,
    'copies' => $copiesPayload,
    'quickReaderUrl' => route('loans.quick_reader'),
    'csrfToken' => csrf_token(),
    'i18n' => [
        'noReader' => __('Nenhum leitor encontrado'),
        'noCopy' => __('Nenhum exemplar disponível localizado'),
        'overdueWarn' => __('Atenção: este leitor possui :count empréstimo(s) atrasado(s).'),
        'activeInfo' => __('Este leitor possui :count empréstimo(s) em aberto no momento.'),
        'diffLibWarn' => __('Atenção: este leitor não está vinculado à biblioteca :lib.'),
        'noPhoneEmail' => __('sem e-mail'),
    ],
])</script>
<script type="application/json" id="loan-scanner-config">@json(['i18n' => ['startingCamera' => __('Iniciando câmera...'), 'scanningHint' => __('Aponte para o código de barras (EAN-13 / ISBN).')]])</script>
@vite('resources/js/loans/scanner.js')
<script>
    function setLoanDueDays(days) {
        const input = document.getElementById('due_date');
        if (!input) return;
        const d = new Date();
        d.setDate(d.getDate() + days);
        const yyyy = d.getFullYear();
        const mm = String(d.getMonth() + 1).padStart(2, '0');
        const dd = String(d.getDate()).padStart(2, '0');
        input.value = `${yyyy}-${mm}-${dd}`;
    }

    function openQuickReaderModal() {
        document.getElementById('quick-reader-error')?.classList.add('hidden');
        document.getElementById('quick-reader-modal')?.classList.remove('hidden');
        document.getElementById('qr_name')?.focus();
    }

    function closeQuickReaderModal() {
        document.getElementById('quick-reader-modal')?.classList.add('hidden');
    }

    document.addEventListener('DOMContentLoaded', function () {
        const dataEl = document.getElementById('loan-create-data');
        const payload = dataEl ? JSON.parse(dataEl.textContent || '{}') : {};
        const readers = Array.isArray(payload.readers) ? payload.readers : [];
        const copies = Array.isArray(payload.copies) ? payload.copies : [];
        const i18n = payload.i18n || {};

        const readerSearchInput = document.getElementById('reader_search');
        const readerHiddenInput = document.getElementById('user_id');
        const readerDropdown = document.getElementById('reader_dropdown');
        const readerStatusAlert = document.getElementById('reader-status-alert');

        const bookSearchInput = document.getElementById('book_search');
        const bookHiddenInput = document.getElementById('local_copy_id');
        const bookDropdown = document.getElementById('book_dropdown');

        const dupCheckbox = document.getElementById('chk-confirm-duplicate-loan');
        const dupHidden = document.getElementById('confirm_duplicate_loan');
        if (dupCheckbox && dupHidden) {
            dupCheckbox.addEventListener('change', () => {
                dupHidden.value = dupCheckbox.checked ? '1' : '0';
            });
        }

        function formatReaderLabel(r) {
            if (r.is_placeholder_email) {
                return `${r.name}${r.phone ? ' (' + r.phone + ')' : ' (' + (i18n.noPhoneEmail || 'sem e-mail') + ')'}`;
            }
            return `${r.name} (${r.email})`;
        }

        function formatCopyLabel(c) {
            let label = c.title;
            if (c.library_name) label += ` [${c.library_name}]`;
            if (c.call_number) label += ` (${c.call_number})`;
            return label;
        }

        function updateReaderAlert() {
            if (!readerStatusAlert) return;
            const reader = readers.find(r => String(r.id) === String(readerHiddenInput.value));
            const copy = copies.find(c => String(c.id) === String(bookHiddenInput.value));
            if (!reader) {
                readerStatusAlert.classList.add('hidden');
                return;
            }

            const msgs = [];
            let severity = 'info';

            if (copy && Array.isArray(reader.library_ids) && !reader.library_ids.includes(copy.library_id)) {
                msgs.push((i18n.diffLibWarn || '').replace(':lib', copy.library_name));
                severity = 'error';
            }
            if (reader.overdue_loans_count > 0) {
                msgs.push((i18n.overdueWarn || '').replace(':count', String(reader.overdue_loans_count)));
                severity = 'error';
            } else if (reader.active_loans_count > 0) {
                msgs.push((i18n.activeInfo || '').replace(':count', String(reader.active_loans_count)));
            }

            if (msgs.length === 0) {
                readerStatusAlert.classList.add('hidden');
                return;
            }

            readerStatusAlert.className = 'rounded-xl p-3 text-xs font-medium border ' + (
                severity === 'error'
                    ? 'bg-red-50 border-red-200 text-red-900'
                    : 'bg-amber-50 border-amber-200 text-amber-900'
            );
            readerStatusAlert.textContent = msgs.join(' ');
            readerStatusAlert.classList.remove('hidden');
        }

        if (readerHiddenInput.value) {
            const selectedReader = readers.find(r => String(r.id) === String(readerHiddenInput.value));
            if (selectedReader) readerSearchInput.value = formatReaderLabel(selectedReader);
        }
        if (bookHiddenInput.value) {
            const selectedCopy = copies.find(c => String(c.id) === String(bookHiddenInput.value));
            if (selectedCopy) bookSearchInput.value = formatCopyLabel(selectedCopy);
        }
        updateReaderAlert();

        readerSearchInput.addEventListener('input', function () {
            const query = this.value.toLowerCase().trim();
            readerDropdown.innerHTML = '';
            readerHiddenInput.value = '';
            updateReaderAlert();

            if (query.length < 1) {
                readerDropdown.classList.add('hidden');
                return;
            }

            const filtered = readers.filter(r =>
                r.name.toLowerCase().includes(query) ||
                r.email.toLowerCase().includes(query) ||
                (r.phone || '').includes(query)
            ).slice(0, 10);

            if (filtered.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'px-4 py-3 text-sm text-slate-500';
                empty.textContent = i18n.noReader || 'Nenhum leitor encontrado';
                readerDropdown.appendChild(empty);
                readerDropdown.classList.remove('hidden');
                return;
            }

            filtered.forEach(reader => {
                const item = document.createElement('div');
                item.className = 'px-4 py-3 text-sm text-slate-400 hover:bg-slate-950 hover:text-primary cursor-pointer transition';
                const nameSpan = document.createElement('span');
                nameSpan.className = 'font-semibold text-slate-200';
                nameSpan.textContent = reader.name;
                const detailSpan = document.createElement('span');
                detailSpan.className = 'text-xs text-slate-500 ml-1';
                detailSpan.textContent = reader.is_placeholder_email ? (reader.phone ? `(${reader.phone})` : '') : `(${reader.email})`;
                item.appendChild(nameSpan);
                item.appendChild(detailSpan);

                if (reader.overdue_loans_count > 0) {
                    const badge = document.createElement('span');
                    badge.className = 'ml-2 text-[10px] font-bold px-1.5 py-0.5 rounded bg-red-100 text-red-700';
                    badge.textContent = `${reader.overdue_loans_count} atrasado(s)`;
                    item.appendChild(badge);
                }

                item.addEventListener('click', () => {
                    readerSearchInput.value = formatReaderLabel(reader);
                    readerHiddenInput.value = String(reader.id);
                    readerDropdown.classList.add('hidden');
                    updateReaderAlert();
                });
                readerDropdown.appendChild(item);
            });

            readerDropdown.classList.remove('hidden');
        });

        function renderBookMatches(query) {
            bookDropdown.innerHTML = '';
            const clean = query.toLowerCase().trim();
            if (clean.length < 1) {
                bookDropdown.classList.add('hidden');
                return;
            }

            const filtered = copies.filter(c =>
                c.title.toLowerCase().includes(clean) ||
                c.isbn.toLowerCase().includes(clean) ||
                c.call_number.toLowerCase().includes(clean)
            ).slice(0, 10);

            if (filtered.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'px-4 py-3 text-sm text-slate-500';
                empty.textContent = i18n.noCopy || 'Nenhum exemplar disponível localizado';
                bookDropdown.appendChild(empty);
                bookDropdown.classList.remove('hidden');
                return;
            }

            filtered.forEach(copy => {
                const item = document.createElement('div');
                item.className = 'px-4 py-3 text-sm text-slate-400 hover:bg-slate-950 hover:text-primary cursor-pointer transition';

                const titleSpan = document.createElement('span');
                titleSpan.className = 'font-semibold text-slate-200';
                titleSpan.textContent = copy.title;
                item.appendChild(titleSpan);

                const details = [];
                if (copy.library_name) details.push(copy.library_name);
                if (copy.call_number) details.push(copy.call_number);
                details.push(`${copy.available_qty} disp.`);
                const metaSpan = document.createElement('span');
                metaSpan.className = 'text-xs text-slate-500 ml-1.5';
                metaSpan.textContent = '— ' + details.join(' · ');
                item.appendChild(metaSpan);

                item.addEventListener('click', () => {
                    bookSearchInput.value = formatCopyLabel(copy);
                    bookHiddenInput.value = String(copy.id);
                    bookDropdown.classList.add('hidden');
                    updateReaderAlert();
                });
                bookDropdown.appendChild(item);
            });

            bookDropdown.classList.remove('hidden');
        }

        bookSearchInput.addEventListener('input', function () {
            bookHiddenInput.value = '';
            updateReaderAlert();
            renderBookMatches(this.value);
        });

        window.onLoanBarcodeDetected = function (code) {
            const matches = copies.filter(c => c.isbn && c.isbn.replace(/[^0-9Xx]/g, '') === String(code).replace(/[^0-9Xx]/g, ''));
            if (matches.length === 1) {
                bookSearchInput.value = formatCopyLabel(matches[0]);
                bookHiddenInput.value = String(matches[0].id);
                bookDropdown.classList.add('hidden');
                updateReaderAlert();
            } else {
                bookSearchInput.value = code;
                renderBookMatches(code);
            }
        };

        document.getElementById('quick-reader-form')?.addEventListener('submit', async function (e) {
            e.preventDefault();
            const errBox = document.getElementById('quick-reader-error');
            const submitBtn = document.getElementById('qr_submit_btn');
            errBox.classList.add('hidden');
            submitBtn.disabled = true;

            try {
                const res = await fetch(payload.quickReaderUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': payload.csrfToken,
                    },
                    body: JSON.stringify({
                        name: document.getElementById('qr_name').value,
                        library_id: document.getElementById('qr_library_id').value,
                        phone: document.getElementById('qr_phone').value || null,
                        email: document.getElementById('qr_email').value || null,
                    }),
                });
                const json = await res.json();
                if (!res.ok) {
                    const firstErr = json.errors ? Object.values(json.errors)[0][0] : (json.message || 'Erro ao cadastrar leitor.');
                    errBox.textContent = firstErr;
                    errBox.classList.remove('hidden');
                    return;
                }
                readers.push(json);
                readerSearchInput.value = formatReaderLabel(json);
                readerHiddenInput.value = String(json.id);
                updateReaderAlert();
                this.reset();
                closeQuickReaderModal();
            } catch {
                errBox.textContent = 'Erro de conexão ao cadastrar leitor.';
                errBox.classList.remove('hidden');
            } finally {
                submitBtn.disabled = false;
            }
        });

        document.addEventListener('click', function (e) {
            if (!document.getElementById('autocomplete-reader-container')?.contains(e.target)) {
                readerDropdown.classList.add('hidden');
            }
            if (!document.getElementById('autocomplete-book-container')?.contains(e.target)) {
                bookDropdown.classList.add('hidden');
            }
        });
    });
</script>
@endsection
