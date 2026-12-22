import { createBarcodeScanner, normalizeIsbn } from './barcode-scanner';
import { generateCallNumber } from './call-number';

function readConfig() {
    const el = document.getElementById('catalog-create-config');
    if (!el) return {};
    try {
        return JSON.parse(el.textContent || '{}');
    } catch {
        return {};
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const config = readConfig();
    const i18n = config.i18n || {};
    const lookupUrl = config.lookupUrl || '/catalog/lookup';
    const customFieldsUrlTemplate = config.customFieldsUrlTemplate || '/libraries/__ID__/custom-fields';

    const isbnSearchInput = document.getElementById('isbn_search');
    const searchBtn = document.getElementById('search-isbn-btn');
    const startBtn = document.getElementById('start-btn');
    const stopBtn = document.getElementById('stop-btn');
    const loadingBox = document.getElementById('loading-box');
    const sourceBadge = document.getElementById('source-badge');
    const sourceText = document.getElementById('source-text');
    const existingCopyBadge = document.getElementById('existing-copy-badge');
    const existingCopyText = document.getElementById('existing-copy-text');
    const lookupErrorBox = document.getElementById('lookup-error-box');
    const lookupErrorText = document.getElementById('lookup-error-text');
    const confirmAddCopyInput = document.getElementById('confirm_add_copy');
    const confirmedAddBadge = document.getElementById('confirmed-add-copy-badge');
    const duplicateCheckUrl = config.checkDuplicatesUrl || '/catalog/check-duplicates';
    const manualDupBox = document.getElementById('manual-duplicate-box');
    const dupModal = document.getElementById('duplicate-book-modal');
    const dupModalTitle = document.getElementById('dup-modal-book-title');
    const dupModalLibrary = document.getElementById('dup-modal-library');
    const dupModalQty = document.getElementById('dup-modal-qty');
    const dupModalCall = document.getElementById('dup-modal-call');
    const dupModalShelf = document.getElementById('dup-modal-shelf');
    const dupModalEditLink = document.getElementById('dup-modal-edit-link');
    const dupModalConfirmBtn = document.getElementById('dup-modal-confirm-add');
    const dupModalCancelBtn = document.getElementById('dup-modal-cancel-next');

    const titleInput = document.getElementById('title');
    const authorInput = document.getElementById('author');
    const isbnInput = document.getElementById('isbn');
    const publisherInput = document.getElementById('publisher');
    const yearInput = document.getElementById('publication_year');
    const pagesInput = document.getElementById('pages');
    const subjectsInput = document.getElementById('subjects');
    const descriptionInput = document.getElementById('description');

    const coverPreview = document.getElementById('cover_preview');
    const coverPlaceholder = document.getElementById('cover_placeholder');
    const coverUrlInput = document.getElementById('cover_url');
    const coverFileInput = document.getElementById('cover_file');

    const librarySelect = document.getElementById('library_id');
    const callNumberInput = document.getElementById('call_number');
    const autoCallNumberBadge = document.getElementById('auto-call-number-badge');
    const customFieldsWrapper = document.getElementById('library-custom-fields-wrapper');
    const customFieldsGrid = document.getElementById('library-custom-fields-grid');
    const customFieldsJsonInput = document.getElementById('custom_fields_values_json');

    let currentLibraryConfig = null;
    let customFieldValues = {};
    let pendingInitialCustomValues = config.oldCustomFieldsValues && typeof config.oldCustomFieldsValues === 'object'
        ? { ...config.oldCustomFieldsValues }
        : null;
    let isCallNumberManuallyEdited = Boolean(callNumberInput?.value?.trim());
    let lastLookedUpIsbn = '';
    let lookupAbortController = null;
    let manualDupTimer = null;
    let currentObjectUrl = null;

    const resetAddCopyConfirmation = () => {
        if (confirmAddCopyInput) confirmAddCopyInput.value = '0';
        if (confirmedAddBadge) confirmedAddBadge.classList.add('hidden');
    };

    const closeDuplicateModal = () => {
        if (dupModal) dupModal.classList.add('hidden');
    };

    const openDuplicateModal = ({ title, libraryName, existingCopy }) => {
        if (!dupModal || !existingCopy) return;
        if (dupModalTitle) dupModalTitle.textContent = title || titleInput?.value || '';
        const selectedLibName = libraryName
            || (librarySelect?.tagName === 'SELECT'
                ? librarySelect.options[librarySelect.selectedIndex]?.text
                : config.singleLibraryName)
            || '';
        if (dupModalLibrary) dupModalLibrary.textContent = selectedLibName;
        if (dupModalQty) dupModalQty.textContent = String(existingCopy.quantity ?? 1);
        if (dupModalCall) dupModalCall.textContent = existingCopy.call_number || '—';
        if (dupModalShelf) dupModalShelf.textContent = existingCopy.shelf_location || '—';
        if (dupModalEditLink) {
            dupModalEditLink.href = existingCopy.edit_url || existingCopy.show_url || '#';
        }
        dupModal.classList.remove('hidden');
    };

    const hideManualDuplicates = () => {
        if (!manualDupBox) return;
        manualDupBox.innerHTML = '';
        manualDupBox.classList.add('hidden');
    };

    const fillFromCollectiveItem = (item) => {
        clearBibliographicFields();
        resetAddCopyConfirmation();
        hideExistingCopyBadge();
        hideManualDuplicates();

        if (titleInput && item.title) titleInput.value = item.title;
        if (authorInput && item.author) authorInput.value = item.author;
        if (isbnInput && item.isbn) isbnInput.value = item.isbn;
        if (isbnSearchInput && item.isbn) isbnSearchInput.value = item.isbn;
        if (publisherInput && item.publisher) publisherInput.value = item.publisher;
        if (yearInput && item.publication_year) yearInput.value = item.publication_year;
        if (pagesInput && item.pages) pagesInput.value = item.pages;
        if (descriptionInput && item.description) descriptionInput.value = item.description;
        if (subjectsInput && Array.isArray(item.subjects)) subjectsInput.value = item.subjects.join(', ');
        if (item.cover_url) {
            if (coverUrlInput) coverUrlInput.value = item.cover_url;
            setCoverPreview(item.cover_url);
        }
        if (item.isbn) lastLookedUpIsbn = normalizeIsbn(item.isbn);
        calculateCallNumber();
    };

    const renderManualDuplicates = (data) => {
        if (!manualDupBox) return;
        manualDupBox.innerHTML = '';
        const inLib = Array.isArray(data.in_library) ? data.in_library : [];
        const inCol = Array.isArray(data.in_collective) ? data.in_collective : [];

        if (inLib.length === 0 && inCol.length === 0) {
            manualDupBox.classList.add('hidden');
            return;
        }

        const header = document.createElement('div');
        header.className = 'font-bold text-[11px] uppercase tracking-wider text-slate-500 mb-2';
        header.textContent = i18n.possibleDuplicates || 'Obras parecidas já cadastradas:';
        manualDupBox.appendChild(header);

        const list = document.createElement('div');
        list.className = 'space-y-2';

        inLib.forEach((item) => {
            const row = document.createElement('div');
            row.className = 'p-2.5 rounded-xl bg-amber-50 border border-amber-300 text-amber-950 flex flex-wrap items-center justify-between gap-2';
            const info = document.createElement('div');
            info.className = 'min-w-0';
            const t = document.createElement('div');
            t.className = 'font-bold text-xs truncate';
            t.textContent = `${item.title} (${i18n.alreadyInLibraryShort || 'já na sua biblioteca'})`;
            const sub = document.createElement('div');
            sub.className = 'text-[11px] text-amber-800';
            sub.textContent = `${item.author || ''} · ${item.existing_copy?.quantity ?? 1} ex.`;
            info.appendChild(t);
            info.appendChild(sub);

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'px-2.5 py-1 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-[11px] font-semibold cursor-pointer';
            btn.textContent = i18n.inspectDuplicateBtn || 'Ver opções';
            btn.addEventListener('click', () => {
                fillFromCollectiveItem(item);
                showExistingCopyBadge(item.existing_copy);
                openDuplicateModal({ title: item.title, existingCopy: item.existing_copy });
            });

            row.appendChild(info);
            row.appendChild(btn);
            list.appendChild(row);
        });

        inCol.forEach((item) => {
            const row = document.createElement('div');
            row.className = 'p-2.5 rounded-xl bg-blue-50 border border-blue-200 text-blue-950 flex flex-wrap items-center justify-between gap-2';
            const info = document.createElement('div');
            info.className = 'min-w-0';
            const t = document.createElement('div');
            t.className = 'font-bold text-xs truncate';
            t.textContent = `${item.title} (${i18n.inCollectiveShort || 'base coletiva'})`;
            const sub = document.createElement('div');
            sub.className = 'text-[11px] text-blue-800';
            sub.textContent = item.author || item.publisher || '';
            info.appendChild(t);
            info.appendChild(sub);

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'px-2.5 py-1 rounded-lg bg-primary hover:bg-primary-hover text-white text-[11px] font-semibold cursor-pointer';
            btn.textContent = i18n.useBookDataBtn || 'Usar dados';
            btn.addEventListener('click', () => fillFromCollectiveItem(item));

            row.appendChild(info);
            row.appendChild(btn);
            list.appendChild(row);
        });

        manualDupBox.appendChild(list);
        manualDupBox.classList.remove('hidden');
    };

    const scheduleManualDuplicateCheck = () => {
        if (manualDupTimer) clearTimeout(manualDupTimer);
        const titleVal = (titleInput?.value || '').trim();
        const isbnVal = normalizeIsbn(isbnInput?.value || '');
        if (titleVal.length < 3 || isbnVal.length >= 10) {
            hideManualDuplicates();
            return;
        }
        manualDupTimer = setTimeout(() => {
            const params = new URLSearchParams({ title: titleVal });
            if (authorInput?.value?.trim()) params.set('author', authorInput.value.trim());
            if (librarySelect?.value) params.set('library_id', librarySelect.value);
            fetch(`${duplicateCheckUrl}?${params.toString()}`, { headers: { Accept: 'application/json' } })
                .then((res) => (res.ok ? res.json() : null))
                .then((data) => {
                    if (data) renderManualDuplicates(data);
                })
                .catch(() => {});
        }, 450);
    };

    const showLookupError = (msg) => {
        if (!lookupErrorBox || !lookupErrorText) return;
        lookupErrorText.textContent = msg;
        lookupErrorBox.classList.remove('hidden');
    };

    const clearLookupError = () => {
        if (!lookupErrorBox || !lookupErrorText) return;
        lookupErrorText.textContent = '';
        lookupErrorBox.classList.add('hidden');
    };

    const hideExistingCopyBadge = () => {
        if (!existingCopyBadge || !existingCopyText) return;
        existingCopyText.textContent = '';
        existingCopyBadge.classList.add('hidden');
    };

    const showExistingCopyBadge = (existingCopy) => {
        if (!existingCopyBadge || !existingCopyText || !existingCopy) return;
        const qty = existingCopy.quantity ?? 0;
        const details = [];
        if (existingCopy.call_number) {
            details.push(`${i18n.callNumberLabel || 'Nº de Chamada'}: ${existingCopy.call_number}`);
        }
        if (existingCopy.shelf_location) {
            details.push(`${i18n.locationLabel || 'Local'}: ${existingCopy.shelf_location}`);
        }
        const baseText = (i18n.existingCopyMessage || 'Esta unidade já possui :count exemplar(es) desta obra. Ao salvar, a nova quantidade será somada.')
            .replace(':count', String(qty));
        existingCopyText.textContent = details.length > 0 ? `${baseText} (${details.join(' · ')})` : baseText;
        existingCopyBadge.classList.remove('hidden');
    };

    const setCoverPreview = (url, isObjectUrl = false) => {
        if (currentObjectUrl && !isObjectUrl) {
            URL.revokeObjectURL(currentObjectUrl);
            currentObjectUrl = null;
        }

        if (!coverPreview || !coverPlaceholder) return;

        if (url) {
            coverPreview.src = url;
            coverPreview.classList.remove('hidden');
            coverPlaceholder.classList.add('hidden');
        } else {
            coverPreview.src = '';
            coverPreview.classList.add('hidden');
            coverPlaceholder.classList.remove('hidden');
        }
    };

    const clearBibliographicFields = () => {
        [titleInput, authorInput, publisherInput, yearInput, pagesInput, subjectsInput, descriptionInput].forEach((el) => {
            if (el) el.value = '';
        });
        if (coverUrlInput) coverUrlInput.value = '';
        if (coverFileInput) {
            coverFileInput.value = '';
            coverFileInput.dispatchEvent(new Event('biblio:image-clear'));
        }
        setCoverPreview('');
    };

    const updateCustomFieldValuesJson = () => {
        if (customFieldsJsonInput) {
            customFieldsJsonInput.value = JSON.stringify(customFieldValues);
        }
    };

    const calculateCallNumber = () => {
        if (!callNumberInput || !autoCallNumberBadge) return;

        if (!currentLibraryConfig || !currentLibraryConfig.has_call_number_format) {
            autoCallNumberBadge.classList.add('hidden');
            return;
        }

        if (isCallNumberManuallyEdited && callNumberInput.value.trim() !== '') {
            return;
        }

        const bookData = {
            title: titleInput?.value || '',
            author: authorInput?.value || '',
            publisher: publisherInput?.value || '',
            isbn: isbnInput?.value || '',
            publication_year: yearInput?.value || '',
            pages: pagesInput?.value || '',
            subjects: subjectsInput?.value || '',
            description: descriptionInput?.value || '',
        };

        const result = generateCallNumber(
            currentLibraryConfig.call_number_format || [],
            bookData,
            customFieldValues
        );

        if (result) {
            callNumberInput.value = result;
            autoCallNumberBadge.classList.remove('hidden');
        } else {
            autoCallNumberBadge.classList.add('hidden');
        }
    };

    const renderLibraryCustomFields = (fields) => {
        if (!customFieldsWrapper || !customFieldsGrid) return;
        customFieldsGrid.innerHTML = '';

        if (!Array.isArray(fields) || fields.length === 0) {
            customFieldsWrapper.classList.add('hidden');
            updateCustomFieldValuesJson();
            return;
        }

        customFieldsWrapper.classList.remove('hidden');
        const initialValues = pendingInitialCustomValues || {};

        fields.forEach((f) => {
            const col = document.createElement('div');
            col.className = 'space-y-1';

            const labelEl = document.createElement('label');
            labelEl.className = 'block text-[11px] uppercase font-bold text-slate-400 tracking-wider';
            labelEl.textContent = f.label;
            col.appendChild(labelEl);

            const hasInitial = Object.prototype.hasOwnProperty.call(initialValues, f.key);
            const initVal = hasInitial ? initialValues[f.key] : undefined;

            if (f.type === 'select') {
                const select = document.createElement('select');
                select.className = 'w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:outline-none focus:border-blue-500';
                select.dataset.customKey = f.key;

                const defaultOpt = document.createElement('option');
                defaultOpt.value = '';
                defaultOpt.textContent = `-- ${i18n.selectOption || 'Selecione'} --`;
                select.appendChild(defaultOpt);

                (f.options || []).forEach((opt) => {
                    const option = document.createElement('option');
                    option.value = opt;
                    option.textContent = opt;
                    select.appendChild(option);
                });

                if (hasInitial) {
                    select.value = String(initVal ?? '');
                    customFieldValues[f.key] = select.value;
                }

                select.addEventListener('change', () => {
                    customFieldValues[f.key] = select.value;
                    updateCustomFieldValuesJson();
                    calculateCallNumber();
                });
                col.appendChild(select);
            } else if (f.type === 'boolean') {
                const checkLabel = document.createElement('label');
                checkLabel.className = 'inline-flex items-center gap-2 mt-1 cursor-pointer';
                const cb = document.createElement('input');
                cb.type = 'checkbox';
                cb.value = '1';
                cb.className = 'w-4 h-4 rounded border-slate-800 bg-slate-950 text-blue-600 focus:ring-blue-500';
                cb.dataset.customKey = f.key;

                if (hasInitial) {
                    cb.checked = initVal === '1' || initVal === 1 || initVal === true;
                    customFieldValues[f.key] = cb.checked ? '1' : '0';
                }

                cb.addEventListener('change', () => {
                    customFieldValues[f.key] = cb.checked ? '1' : '0';
                    updateCustomFieldValuesJson();
                    calculateCallNumber();
                });

                const span = document.createElement('span');
                span.className = 'text-xs text-slate-300';
                span.textContent = i18n.yes || 'Sim';
                checkLabel.appendChild(cb);
                checkLabel.appendChild(span);
                col.appendChild(checkLabel);
            } else if (f.type === 'integer') {
                const input = document.createElement('input');
                input.type = 'number';
                input.className = 'w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:outline-none focus:border-blue-500';
                input.dataset.customKey = f.key;

                if (hasInitial && initVal !== '' && initVal !== null) {
                    input.value = String(initVal);
                    customFieldValues[f.key] = String(initVal);
                } else if (f.auto_increment && f.suggested_value) {
                    input.value = String(f.suggested_value);
                    customFieldValues[f.key] = String(f.suggested_value);
                    input.placeholder = `${i18n.suggestedLabel || 'Sugerido'}: ${f.suggested_value}`;
                } else if (f.auto_increment) {
                    input.placeholder = i18n.autoSequential || 'Automático (sequencial)';
                }

                input.addEventListener('input', () => {
                    customFieldValues[f.key] = input.value;
                    updateCustomFieldValuesJson();
                    calculateCallNumber();
                });
                col.appendChild(input);

                if (f.auto_increment && f.suggested_value) {
                    const hint = document.createElement('div');
                    hint.className = 'text-[9px] text-slate-400 mt-0.5';
                    hint.textContent = `${i18n.lowestAvailable || 'Menor disponível'}: ${f.suggested_value}`;
                    col.appendChild(hint);
                }
            } else {
                const input = document.createElement('input');
                input.type = 'text';
                input.className = 'w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-100 focus:outline-none focus:border-blue-500';
                input.dataset.customKey = f.key;

                if (hasInitial) {
                    input.value = String(initVal ?? '');
                    customFieldValues[f.key] = input.value;
                }

                input.addEventListener('input', () => {
                    customFieldValues[f.key] = input.value;
                    updateCustomFieldValuesJson();
                    calculateCallNumber();
                });
                col.appendChild(input);
            }

            customFieldsGrid.appendChild(col);
        });

        pendingInitialCustomValues = null;
        updateCustomFieldValuesJson();
    };

    const fetchLibraryCustomFields = (libraryId) => {
        customFieldValues = {};
        updateCustomFieldValuesJson();

        if (!libraryId) {
            currentLibraryConfig = null;
            if (customFieldsWrapper) customFieldsWrapper.classList.add('hidden');
            calculateCallNumber();
            return;
        }

        const url = customFieldsUrlTemplate.replace('__ID__', encodeURIComponent(libraryId));
        fetch(url, { headers: { Accept: 'application/json' } })
            .then((res) => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then((data) => {
                currentLibraryConfig = data;
                renderLibraryCustomFields(data.custom_fields || []);
                if (Array.isArray(data.custom_fields) && data.custom_fields.length > 0 && customFieldsWrapper) {
                    const parentDetails = customFieldsWrapper.closest('details');
                    if (parentDetails) parentDetails.open = true;
                }
                calculateCallNumber();
            })
            .catch((err) => {
                console.error('Erro ao buscar campos da biblioteca:', err);
                currentLibraryConfig = null;
                if (customFieldsWrapper) customFieldsWrapper.classList.add('hidden');
            });
    };

    const lookupIsbn = (rawIsbn, { existingCopyOnly = false } = {}) => {
        const cleanIsbn = normalizeIsbn(rawIsbn);
        if (!cleanIsbn) {
            showLookupError(i18n.invalidIsbn || 'Por favor, digite um ISBN válido.');
            return;
        }

        if (isbnSearchInput) isbnSearchInput.value = cleanIsbn;
        if (isbnInput) isbnInput.value = cleanIsbn;
        lastLookedUpIsbn = cleanIsbn;

        if (lookupAbortController) {
            lookupAbortController.abort();
        }
        lookupAbortController = new AbortController();

        clearLookupError();
        resetAddCopyConfirmation();
        hideManualDuplicates();
        if (!existingCopyOnly) {
            if (sourceBadge) sourceBadge.classList.add('hidden');
            hideExistingCopyBadge();
            if (loadingBox) loadingBox.style.display = 'flex';
        }

        const params = new URLSearchParams({ isbn: cleanIsbn });
        if (librarySelect?.value) {
            params.set('library_id', librarySelect.value);
        }
        if (!existingCopyOnly) {
            params.set('refresh_cover', '1');
        }

        fetch(`${lookupUrl}?${params.toString()}`, {
            headers: { Accept: 'application/json' },
            signal: lookupAbortController.signal,
        })
            .then(async (res) => {
                if (res.status === 404) {
                    const err = new Error('NOT_FOUND');
                    err.code = 404;
                    throw err;
                }
                if (!res.ok) {
                    const err = new Error('REQUEST_FAILED');
                    err.code = res.status;
                    throw err;
                }
                return res.json();
            })
            .then((data) => {
                if (loadingBox) loadingBox.style.display = 'none';

                if (existingCopyOnly) {
                    if (data.existing_copy) {
                        showExistingCopyBadge(data.existing_copy);
                        openDuplicateModal({ title: data.title, existingCopy: data.existing_copy });
                    } else {
                        hideExistingCopyBadge();
                    }
                    return;
                }

                clearBibliographicFields();

                if (titleInput && data.title) titleInput.value = data.title;
                if (authorInput && data.author) authorInput.value = data.author;
                if (isbnInput && data.isbn) isbnInput.value = data.isbn;
                if (publisherInput && data.publisher) publisherInput.value = data.publisher;
                if (yearInput && data.publication_year) yearInput.value = data.publication_year;
                if (pagesInput && data.pages) pagesInput.value = data.pages;
                if (descriptionInput && data.description) descriptionInput.value = data.description;

                if (subjectsInput && Array.isArray(data.subjects)) {
                    subjectsInput.value = data.subjects.join(', ');
                }

                if (sourceBadge && sourceText) {
                    sourceBadge.classList.remove(
                        'hidden',
                        'bg-emerald-50',
                        'border-emerald-300',
                        'text-emerald-900',
                        'bg-blue-50',
                        'border-blue-300',
                        'text-blue-900'
                    );
                    sourceText.innerHTML = '';
                    const strong = document.createElement('strong');
                    if (data.source === 'internal') {
                        sourceBadge.classList.add('bg-emerald-50', 'border-emerald-300', 'text-emerald-900');
                        strong.textContent = i18n.internalFoundTitle || 'Obra localizada no catálogo interno!';
                        sourceText.appendChild(strong);
                        sourceText.appendChild(
                            document.createTextNode(
                                ' ' +
                                    (i18n.internalFoundDesc ||
                                        'Os dados cadastrados na base foram autopreenchidos. Se você fizer alguma alteração nos metadados, ela será enviada como sugestão de edição para a curadoria.')
                            )
                        );
                    } else {
                        sourceBadge.classList.add('bg-blue-50', 'border-blue-300', 'text-blue-900');
                        strong.textContent = i18n.externalFoundTitle || 'Obra resgatada das bases externas na internet.';
                        sourceText.appendChild(strong);
                        sourceText.appendChild(
                            document.createTextNode(
                                ' ' + (i18n.externalFoundDesc || 'Confira os dados preenchidos e confirme o cadastro.')
                            )
                        );
                    }
                }

                if (data.existing_copy) {
                    showExistingCopyBadge(data.existing_copy);
                    openDuplicateModal({ title: data.title, existingCopy: data.existing_copy });
                } else {
                    hideExistingCopyBadge();
                }

                if (data.cover_url) {
                    if (coverUrlInput) coverUrlInput.value = data.cover_url;
                    setCoverPreview(data.cover_url);
                } else {
                    if (coverUrlInput) coverUrlInput.value = '';
                    setCoverPreview('');
                }

                calculateCallNumber();
            })
            .catch((err) => {
                if (err?.name === 'AbortError') return;
                if (loadingBox) loadingBox.style.display = 'none';

                if (existingCopyOnly) {
                    hideExistingCopyBadge();
                    return;
                }

                if (err?.code === 404) {
                    showLookupError(
                        i18n.lookupNotFound ||
                            'Livro não localizado nas bases internas ou externas. O ISBN foi mantido — preencha os dados manualmente para cadastrar.'
                    );
                } else {
                    showLookupError(
                        i18n.lookupError ||
                            'Não foi possível consultar os metadados agora. Verifique sua conexão ou preencha manualmente.'
                    );
                }
            });
    };

    const performLookup = () => {
        const val = isbnSearchInput?.value?.trim() || '';
        if (!normalizeIsbn(val)) {
            showLookupError(i18n.invalidIsbn || 'Por favor, digite um ISBN válido.');
            return;
        }
        lookupIsbn(val);
    };

    const scanner = createBarcodeScanner({
        videoEl: document.getElementById('scanner-video'),
        containerEl: document.getElementById('reader-container'),
        startBtnEl: startBtn,
        stopBtnEl: stopBtn,
        cameraSelectEl: document.getElementById('camera-select'),
        cameraSelectWrapperEl: document.getElementById('camera-select-wrapper'),
        torchBtnEl: document.getElementById('torch-btn'),
        fileInputEl: document.getElementById('barcode-file-input'),
        errorBoxEl: document.getElementById('scanner-error-box'),
        errorTextEl: document.getElementById('scanner-error-text'),
        statusEl: document.getElementById('scanner-status-text'),
        i18n,
        onDetected: (code) => {
            lookupIsbn(code);
        },
    });

    if (searchBtn) {
        searchBtn.addEventListener('click', performLookup);
    }

    if (startBtn) {
        startBtn.addEventListener('click', () => scanner.start());
    }

    if (stopBtn) {
        stopBtn.addEventListener('click', () => scanner.stop());
    }

    if (isbnSearchInput) {
        isbnSearchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                performLookup();
            }
        });
    }

    if (isbnInput) {
        isbnInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                const normalized = normalizeIsbn(isbnInput.value);
                if (normalized.length >= 10) {
                    e.preventDefault();
                    lookupIsbn(normalized);
                }
            }
        });

        isbnInput.addEventListener('blur', () => {
            const normalized = normalizeIsbn(isbnInput.value);
            if (normalized.length >= 10 && normalized !== lastLookedUpIsbn) {
                lookupIsbn(normalized);
            }
        });
    }

    if (coverFileInput) {
        coverFileInput.addEventListener('change', () => {
            const file = coverFileInput.files?.[0];
            if (!file) {
                setCoverPreview(coverUrlInput?.value || '');
                return;
            }
            if (currentObjectUrl) {
                URL.revokeObjectURL(currentObjectUrl);
            }
            currentObjectUrl = URL.createObjectURL(file);
            setCoverPreview(currentObjectUrl, true);
        });
    }

    if (coverUrlInput?.value) {
        setCoverPreview(coverUrlInput.value);
    }

    if (librarySelect) {
        fetchLibraryCustomFields(librarySelect.value);
        librarySelect.addEventListener('change', () => {
            isCallNumberManuallyEdited = false;
            fetchLibraryCustomFields(librarySelect.value);
            if (lastLookedUpIsbn) {
                lookupIsbn(lastLookedUpIsbn, { existingCopyOnly: true });
            } else {
                hideExistingCopyBadge();
            }
        });
    }

    if (callNumberInput) {
        callNumberInput.addEventListener('input', () => {
            isCallNumberManuallyEdited = true;
            if (!callNumberInput.value) {
                isCallNumberManuallyEdited = false;
                calculateCallNumber();
            }
        });
    }

    if (dupModalConfirmBtn) {
        dupModalConfirmBtn.addEventListener('click', () => {
            if (confirmAddCopyInput) confirmAddCopyInput.value = '1';
            if (confirmedAddBadge) confirmedAddBadge.classList.remove('hidden');
            closeDuplicateModal();
            document.getElementById('quantity')?.focus();
        });
    }

    if (dupModalCancelBtn) {
        dupModalCancelBtn.addEventListener('click', () => {
            closeDuplicateModal();
            resetAddCopyConfirmation();
            clearBibliographicFields();
            hideExistingCopyBadge();
            hideManualDuplicates();
            if (sourceBadge) sourceBadge.classList.add('hidden');
            if (isbnSearchInput) {
                isbnSearchInput.value = '';
                isbnSearchInput.focus();
            }
            if (isbnInput) isbnInput.value = '';
            lastLookedUpIsbn = '';
        });
    }

    if (dupModal) {
        dupModal.addEventListener('click', (e) => {
            if (e.target === dupModal) closeDuplicateModal();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !dupModal.classList.contains('hidden')) {
                closeDuplicateModal();
            }
        });
        if (config.duplicateWarning) {
            openDuplicateModal({
                title: config.duplicateWarning.title,
                libraryName: config.duplicateWarning.library_name,
                existingCopy: config.duplicateWarning,
            });
        }
    }

    if (titleInput) {
        titleInput.addEventListener('input', scheduleManualDuplicateCheck);
    }
    if (authorInput) {
        authorInput.addEventListener('input', scheduleManualDuplicateCheck);
    }

    [
        titleInput,
        authorInput,
        publisherInput,
        isbnInput,
        yearInput,
        pagesInput,
        subjectsInput,
        descriptionInput,
    ].forEach((input) => {
        if (input) {
            input.addEventListener('input', calculateCallNumber);
        }
    });
});
