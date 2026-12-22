<!-- Remove Book From Library Catalog Modal (with extra confirmation) -->
<div id="remove-catalog-modal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="remove-catalog-modal-heading"
     data-label-copies="{{ __('exemplar(es)') }}"
     class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/50 backdrop-blur-xs hidden sm:p-4">
    <div id="remove-catalog-modal-panel" class="bg-surface border border-border-subtle rounded-t-3xl sm:rounded-3xl p-5 sm:p-6 max-w-md w-full shadow-2xl relative transform transition duration-200 scale-95 opacity-0 space-y-5 max-h-[92vh] overflow-y-auto pb-safe">
        <!-- Header -->
        <div class="flex items-start justify-between gap-3 pb-4 border-b border-border-subtle">
            <div class="flex items-start gap-3 min-w-0">
                <div class="w-10 h-10 rounded-2xl bg-red-50 border border-red-200 text-red-600 flex items-center justify-center flex-shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" class="w-5 h-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.34 9m-4.72 0-.34-9m9.03-5.42a48.908 48.908 0 0 0-3.92-.4c-3.18-.18-6.36-.18-9.54 0-1.353.11-2.42 1.22-2.42 2.56L4.5 9v11.5a2.25 2.25 0 0 0 2.25 2.25h10.5a2.25 2.25 0 0 0 2.25-2.25V9a2.25 2.25 0 0 0-2.25-2.25m-1.405-1.405-1.497-1.497a2.25 2.25 0 0 0-3.18 0L9.435 4.5M21 12H3" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <h3 id="remove-catalog-modal-heading" class="text-sm font-bold text-ink leading-snug">
                        {{ __('Excluir do catálogo da biblioteca') }}
                    </h3>
                    <p id="remove-catalog-book-title" class="text-xs text-ink-muted mt-0.5 truncate"></p>
                </div>
            </div>
            <button type="button" onclick="closeRemoveFromCatalogModal()" aria-label="{{ __('Fechar') }}" class="text-ink-muted hover:text-ink p-1.5 rounded-xl hover:bg-surface-muted transition cursor-pointer flex-shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form id="remove-catalog-form" method="POST" action="" class="space-y-4">
            @csrf
            @method('DELETE')
            <input type="hidden" name="redirect_to" id="remove-catalog-redirect-to" value="">

            <!-- Single Library Display -->
            <div id="remove-catalog-single-library" class="bg-slate-950 border border-brand-border rounded-2xl p-3.5 text-xs">
                <span class="block text-[10px] uppercase font-bold text-slate-500 tracking-wider">{{ __('Biblioteca selecionada') }}</span>
                <div class="mt-1 flex items-center justify-between gap-2">
                    <span id="remove-catalog-single-library-name" class="font-bold text-slate-200 truncate"></span>
                    <span id="remove-catalog-single-library-qty" class="text-[11px] text-slate-500 flex-shrink-0"></span>
                </div>
                <input type="hidden" id="remove-catalog-library-hidden" name="library_id" value="">
            </div>

            <!-- Multiple Libraries Select -->
            <div id="remove-catalog-multi-library" class="hidden space-y-1.5">
                <label for="remove-catalog-library-select" class="block text-[10px] uppercase font-bold text-slate-500 tracking-wider">
                    {{ __('Selecione a biblioteca') }}
                </label>
                <select id="remove-catalog-library-select" name="library_id" disabled
                        class="w-full bg-slate-950 border border-brand-border rounded-xl px-3.5 py-2.5 text-xs text-slate-200 focus:outline-none focus:border-primary">
                </select>
            </div>

            <!-- Reassuring Info Callout -->
            <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-3.5 text-xs text-emerald-900 leading-relaxed flex gap-2.5">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" class="w-4 h-4 text-emerald-700 flex-shrink-0 mt-0.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />
                </svg>
                <span>{{ __('Esta ação remove a obra apenas do catálogo desta biblioteca. O registro permanecerá na base coletiva para outras bibliotecas e cadastros futuros, e o histórico de empréstimos será preservado.') }}</span>
            </div>

            <!-- Extra Confirmation Checkbox -->
            <label for="remove-catalog-confirm-checkbox" class="flex items-start gap-2.5 p-3 rounded-2xl border border-red-200 bg-red-50/60 cursor-pointer text-xs text-slate-200">
                <input type="checkbox" id="remove-catalog-confirm-checkbox" name="confirm_removal" value="1" required
                       class="mt-0.5 rounded border-red-300 text-red-600 focus:ring-red-500">
                <span class="font-medium leading-snug">{{ __('Confirmo que desejo excluir esta obra do catálogo da biblioteca selecionada.') }}</span>
            </label>

            <!-- Footer Buttons -->
            <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-border-subtle">
                <x-ui.button type="button" onclick="closeRemoveFromCatalogModal()" variant="secondary" size="sm">
                    {{ __('Cancelar') }}
                </x-ui.button>
                <x-ui.button type="submit" id="remove-catalog-submit-btn" disabled variant="danger" size="sm">
                    {{ __('Confirmar exclusão') }}
                </x-ui.button>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        if (window.__biblioRemoveModalInitialized) {
            return;
        }
        window.__biblioRemoveModalInitialized = true;

        function getElements() {
            return {
                modal: document.getElementById('remove-catalog-modal'),
                panel: document.getElementById('remove-catalog-modal-panel'),
                form: document.getElementById('remove-catalog-form'),
                title: document.getElementById('remove-catalog-book-title'),
                redirectTo: document.getElementById('remove-catalog-redirect-to'),
                singleWrap: document.getElementById('remove-catalog-single-library'),
                singleName: document.getElementById('remove-catalog-single-library-name'),
                singleQty: document.getElementById('remove-catalog-single-library-qty'),
                hiddenInput: document.getElementById('remove-catalog-library-hidden'),
                multiWrap: document.getElementById('remove-catalog-multi-library'),
                selectInput: document.getElementById('remove-catalog-library-select'),
                checkbox: document.getElementById('remove-catalog-confirm-checkbox'),
                submitBtn: document.getElementById('remove-catalog-submit-btn'),
            };
        }

        function syncSubmitState() {
            const { checkbox, submitBtn } = getElements();
            if (!checkbox || !submitBtn) return;
            const enabled = checkbox.checked;
            submitBtn.disabled = !enabled;
            submitBtn.classList.toggle('opacity-50', !enabled);
            submitBtn.classList.toggle('cursor-not-allowed', !enabled);
            submitBtn.classList.toggle('cursor-pointer', enabled);
        }

        window.openRemoveFromCatalogModal = function ({ action, title, copies, preferredLibraryId, redirectTo }) {
            const els = getElements();
            if (!els.modal || !els.panel || !els.form || !Array.isArray(copies) || copies.length === 0) {
                return;
            }

            const qtyLabel = els.modal.dataset.labelCopies || 'exemplar(es)';
            els.form.setAttribute('action', action || '');
            els.title.textContent = title || '';
            els.redirectTo.value = redirectTo || '';

            if (copies.length === 1) {
                const only = copies[0];
                els.singleWrap.classList.remove('hidden');
                els.multiWrap.classList.add('hidden');
                els.singleName.textContent = only.library_name || '';
                els.singleQty.textContent = `${only.total_quantity || 0} ${qtyLabel}`;
                els.hiddenInput.value = String(only.library_id);
                els.hiddenInput.disabled = false;
                els.selectInput.disabled = true;
                els.selectInput.innerHTML = '';
            } else {
                els.singleWrap.classList.add('hidden');
                els.multiWrap.classList.remove('hidden');
                els.hiddenInput.disabled = true;
                els.hiddenInput.value = '';
                els.selectInput.disabled = false;
                els.selectInput.innerHTML = '';

                copies.forEach((entry) => {
                    const opt = document.createElement('option');
                    opt.value = String(entry.library_id);
                    opt.textContent = `${entry.library_name} (${entry.total_quantity || 0} ${qtyLabel})`;
                    if (preferredLibraryId && String(entry.library_id) === String(preferredLibraryId)) {
                        opt.selected = true;
                    }
                    els.selectInput.appendChild(opt);
                });
            }

            if (els.checkbox) {
                els.checkbox.checked = false;
            }
            syncSubmitState();

            els.modal.classList.remove('hidden');
            setTimeout(() => {
                els.panel.classList.remove('scale-95', 'opacity-0');
                els.panel.classList.add('scale-100', 'opacity-100');
            }, 10);
        };

        window.openRemoveFromCatalogFromElement = function (el) {
            if (!el) return;
            let copies = [];
            try {
                copies = JSON.parse(el.dataset.removeCopies || '[]');
            } catch (_) {
                copies = [];
            }

            window.openRemoveFromCatalogModal({
                action: el.dataset.removeAction || '',
                title: el.dataset.removeTitle || '',
                copies: copies,
                preferredLibraryId: el.dataset.removePreferredLibrary || '',
                redirectTo: el.dataset.removeRedirectTo || '',
            });
        };

        window.closeRemoveFromCatalogModal = function () {
            const { modal, panel } = getElements();
            if (!modal || !panel || modal.classList.contains('hidden')) return;
            panel.classList.remove('scale-100', 'opacity-100');
            panel.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                modal.classList.add('hidden');
            }, 200);
        };

        document.addEventListener('change', function (e) {
            if (e.target && e.target.id === 'remove-catalog-confirm-checkbox') {
                syncSubmitState();
            }
        });

        document.addEventListener('click', function (e) {
            const modal = document.getElementById('remove-catalog-modal');
            if (modal && e.target === modal) {
                window.closeRemoveFromCatalogModal();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                window.closeRemoveFromCatalogModal();
            }
        });
    })();
</script>
