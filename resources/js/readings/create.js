import { createBarcodeScanner, normalizeIsbn } from '../catalog/barcode-scanner';

function readConfig() {
    const el = document.getElementById('reading-create-config');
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
    const checkDuplicatesUrl = config.checkDuplicatesUrl || '/catalog/check-duplicates';

    const isbnSearchInput = document.getElementById('reading_isbn_search');
    const searchBtn = document.getElementById('reading-search-isbn-btn');
    const startBtn = document.getElementById('reading-start-btn');
    const stopBtn = document.getElementById('reading-stop-btn');
    const fileInput = document.getElementById('reading-barcode-file-input');
    const loadingBox = document.getElementById('reading-loading-box');
    const sourceBadge = document.getElementById('reading-source-badge');
    const sourceText = document.getElementById('reading-source-text');
    const lookupErrorBox = document.getElementById('reading-lookup-error-box');
    const lookupErrorText = document.getElementById('reading-lookup-error-text');
    const matchesBox = document.getElementById('reading-matches-box');

    const centralItemIdInput = document.getElementById('reading_central_item_id');
    const titleInput = document.getElementById('reading_title');
    const authorInput = document.getElementById('reading_author');
    const isbnInput = document.getElementById('reading_isbn');
    const publisherInput = document.getElementById('reading_publisher');
    const yearInput = document.getElementById('reading_publication_year');
    const pagesInput = document.getElementById('reading_pages');
    const subjectsInput = document.getElementById('reading_subjects');
    const descriptionInput = document.getElementById('reading_description');
    const coverUrlInput = document.getElementById('reading_cover_url');
    const coverFileInput = document.getElementById('reading_cover_file');
    const coverPreview = document.getElementById('reading_cover_preview');
    const coverPlaceholder = document.getElementById('reading_cover_placeholder');

    const finishedAtWrap = document.getElementById('reading-finished-at-wrap');

    let lookupAbortController = null;
    let searchTimer = null;
    let currentObjectUrl = null;

    const showStatus = (message, tone = 'info') => {
        if (!sourceBadge || !sourceText) return;
        sourceBadge.className = 'rounded-2xl p-3.5 text-xs font-medium border flex items-center gap-2.5';
        if (tone === 'internal') {
            sourceBadge.classList.add('bg-emerald-50', 'border-emerald-200', 'text-emerald-900');
        } else {
            sourceBadge.classList.add('bg-blue-50', 'border-blue-200', 'text-blue-900');
        }
        sourceText.textContent = message;
        sourceBadge.classList.remove('hidden');
    };

    const showError = (msg) => {
        if (!lookupErrorBox || !lookupErrorText) return;
        lookupErrorText.textContent = msg;
        lookupErrorBox.classList.remove('hidden');
    };

    const clearError = () => {
        if (!lookupErrorBox || !lookupErrorText) return;
        lookupErrorText.textContent = '';
        lookupErrorBox.classList.add('hidden');
    };

    const setCoverPreview = (url) => {
        if (!coverPreview || !coverPlaceholder) return;
        if (url) {
            coverPreview.src = url;
            coverPreview.classList.remove('hidden');
            coverPlaceholder.classList.add('hidden');
        } else {
            coverPreview.removeAttribute('src');
            coverPreview.classList.add('hidden');
            coverPlaceholder.classList.remove('hidden');
        }
    };

    const hideMatches = () => {
        if (!matchesBox) return;
        matchesBox.innerHTML = '';
        matchesBox.classList.add('hidden');
    };

    const fillFields = (data, fromSource = 'internal') => {
        if (centralItemIdInput) {
            centralItemIdInput.value = data.central_item_id || data.id || '';
        }
        if (titleInput && data.title) titleInput.value = data.title;
        if (authorInput && data.author !== undefined) authorInput.value = data.author || '';
        if (isbnInput && data.isbn !== undefined) isbnInput.value = data.isbn || '';
        if (isbnSearchInput && data.isbn) isbnSearchInput.value = data.isbn;
        if (publisherInput && data.publisher !== undefined) publisherInput.value = data.publisher || '';
        if (yearInput && data.publication_year !== undefined) yearInput.value = data.publication_year || '';
        if (pagesInput && data.pages !== undefined) pagesInput.value = data.pages || '';
        if (descriptionInput && data.description !== undefined) descriptionInput.value = data.description || '';
        if (subjectsInput && Array.isArray(data.subjects)) subjectsInput.value = data.subjects.join(', ');
        if (coverUrlInput) coverUrlInput.value = data.cover_url || '';
        setCoverPreview(data.cover_url || '');
        hideMatches();
        clearError();

        if (fromSource === 'internal') {
            showStatus(i18n.internalFound || 'Livro encontrado no Biblió! Os dados foram preenchidos automaticamente.', 'internal');
        } else {
            showStatus(i18n.externalFound || 'Dados encontrados pelo ISBN. Confira e salve em Minhas Leituras.', 'external');
        }
    };

    const renderMatches = (data) => {
        if (!matchesBox) return;
        matchesBox.innerHTML = '';
        const list = [
            ...(Array.isArray(data.in_library) ? data.in_library : []),
            ...(Array.isArray(data.in_collective) ? data.in_collective : []),
        ];

        if (list.length === 0) {
            matchesBox.classList.add('hidden');
            return;
        }

        const header = document.createElement('div');
        header.className = 'text-[11px] font-bold uppercase tracking-wider text-ink-muted mb-2';
        header.textContent = i18n.existingMatches || 'Livros já cadastrados no Biblió:';
        matchesBox.appendChild(header);

        const wrap = document.createElement('div');
        wrap.className = 'space-y-2';

        list.forEach((item) => {
            const row = document.createElement('button');
            row.type = 'button';
            row.className = 'w-full text-left p-2.5 rounded-xl bg-surface border border-border-subtle hover:border-primary flex items-center gap-3 transition cursor-pointer';

            if (item.cover_url) {
                const img = document.createElement('img');
                img.src = item.cover_url;
                img.alt = item.title || '';
                img.className = 'w-9 h-13 rounded object-cover flex-shrink-0 border border-border-subtle';
                row.appendChild(img);
            }

            const textWrap = document.createElement('div');
            textWrap.className = 'min-w-0 flex-1';
            const titleEl = document.createElement('div');
            titleEl.className = 'text-xs font-bold text-ink truncate';
            titleEl.textContent = item.title || '';
            const authorEl = document.createElement('div');
            authorEl.className = 'text-[11px] text-ink-muted truncate';
            authorEl.textContent = [item.author, item.publication_year].filter(Boolean).join(' · ');
            textWrap.appendChild(titleEl);
            textWrap.appendChild(authorEl);

            const pill = document.createElement('span');
            pill.className = 'text-[11px] font-semibold text-primary flex-shrink-0';
            pill.textContent = i18n.useBookBtn || 'Usar';

            row.appendChild(textWrap);
            row.appendChild(pill);
            row.addEventListener('click', () => fillFields(item, 'internal'));
            wrap.appendChild(row);
        });

        matchesBox.appendChild(wrap);
        matchesBox.classList.remove('hidden');
    };

    const performLookup = (rawIsbn) => {
        const cleanIsbn = normalizeIsbn(rawIsbn);
        if (!cleanIsbn || (cleanIsbn.length !== 10 && cleanIsbn.length !== 13)) {
            showError(i18n.invalidIsbn || 'Por favor, digite um ISBN válido (10 ou 13 dígitos).');
            return;
        }

        if (lookupAbortController) {
            lookupAbortController.abort();
        }
        lookupAbortController = new AbortController();

        clearError();
        hideMatches();
        if (sourceBadge) sourceBadge.classList.add('hidden');
        if (loadingBox) loadingBox.classList.remove('hidden');
        if (isbnInput) isbnInput.value = cleanIsbn;
        if (isbnSearchInput) isbnSearchInput.value = cleanIsbn;

        fetch(`${lookupUrl}?isbn=${encodeURIComponent(cleanIsbn)}&refresh_cover=1`, {
            headers: { Accept: 'application/json' },
            signal: lookupAbortController.signal,
        })
            .then(async (res) => {
                if (loadingBox) loadingBox.classList.add('hidden');
                if (res.status === 404) {
                    if (centralItemIdInput) centralItemIdInput.value = '';
                    showError(i18n.lookupNotFound || 'Livro não localizado automaticamente. Preencha título e autor abaixo para registrar sua leitura.');
                    return;
                }
                if (!res.ok) {
                    showError(i18n.lookupError || 'Não foi possível buscar agora. Tente novamente ou preencha manualmente.');
                    return;
                }
                const data = await res.json();
                fillFields(data, data.source === 'internal' ? 'internal' : 'external');
            })
            .catch((err) => {
                if (err?.name === 'AbortError') return;
                if (loadingBox) loadingBox.classList.add('hidden');
                showError(i18n.lookupError || 'Não foi possível buscar agora. Tente novamente ou preencha manualmente.');
            });
    };

    // Toggle finished_at visibility based on status
    const syncFinishedAt = () => {
        const checked = document.querySelector('input[name="status"]:checked');
        if (!finishedAtWrap || !checked) return;
        finishedAtWrap.classList.toggle('hidden', checked.value !== 'read');
    };
    document.querySelectorAll('input[name="status"]').forEach((radio) => {
        radio.addEventListener('change', syncFinishedAt);
    });
    syncFinishedAt();

    // Debounced collective catalog search by title
    if (titleInput) {
        titleInput.addEventListener('input', () => {
            if (centralItemIdInput) centralItemIdInput.value = '';
            if (searchTimer) clearTimeout(searchTimer);
            const q = titleInput.value.trim();
            if (q.length < 3) {
                hideMatches();
                return;
            }
            searchTimer = setTimeout(() => {
                const params = new URLSearchParams({ title: q });
                fetch(`${checkDuplicatesUrl}?${params.toString()}`, { headers: { Accept: 'application/json' } })
                    .then((r) => (r.ok ? r.json() : null))
                    .then((data) => {
                        if (data) renderMatches(data);
                    })
                    .catch(() => {});
            }, 350);
        });
    }

    if (searchBtn) {
        searchBtn.addEventListener('click', () => performLookup(isbnSearchInput?.value || ''));
    }

    if (isbnSearchInput) {
        isbnSearchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                performLookup(isbnSearchInput.value);
            }
        });
    }

    if (coverFileInput) {
        coverFileInput.addEventListener('change', () => {
            const file = coverFileInput.files?.[0];
            if (currentObjectUrl) {
                URL.revokeObjectURL(currentObjectUrl);
                currentObjectUrl = null;
            }
            if (file) {
                currentObjectUrl = URL.createObjectURL(file);
                setCoverPreview(currentObjectUrl);
            } else {
                setCoverPreview(coverUrlInput?.value || '');
            }
        });
    }

    const scanner = createBarcodeScanner({
        videoEl: document.getElementById('reading-scanner-video'),
        containerEl: document.getElementById('reading-reader-container'),
        startBtnEl: startBtn,
        stopBtnEl: stopBtn,
        fileInputEl: fileInput,
        cameraSelectEl: document.getElementById('reading-camera-select'),
        cameraSelectWrapperEl: document.getElementById('reading-camera-select-wrapper'),
        torchBtnEl: document.getElementById('reading-torch-btn'),
        statusEl: document.getElementById('reading-scanner-status-text'),
        errorBoxEl: document.getElementById('reading-scanner-error-box'),
        errorTextEl: document.getElementById('reading-scanner-error-text'),
        i18n,
        onDetected: (decodedText) => {
            performLookup(decodedText);
        },
    });

    if (startBtn) {
        startBtn.addEventListener('click', () => scanner.start());
    }
    if (stopBtn) {
        stopBtn.addEventListener('click', () => scanner.stop());
    }
});
