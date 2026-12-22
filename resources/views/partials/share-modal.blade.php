@php
    $shareHeading = $defaultShareHeading ?? __('Compartilhar Obra');
    $shareTitle = $defaultShareTitle ?? 'Biblió';
    $shareTextVal = $defaultShareText ?? '';
    $shareUrlVal = $defaultShareUrl ?? '';
    $links = $defaultShareLinks ?? \App\Support\ShareHelper::buildShareUrls($shareUrlVal, $shareTextVal, $shareTitle);
@endphp

<!-- Share Modal Backdrop -->
<div id="share-modal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="share-modal-heading"
     data-default-heading="{{ $shareHeading }}"
     data-default-title="{{ $shareTitle }}"
     data-default-text="{{ $shareTextVal }}"
     data-default-url="{{ $shareUrlVal }}"
     data-label-copy="{{ __('Copiar') }}"
     data-label-copied="{{ __('Copiado!') }}"
     class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm hidden p-4">
    <!-- Modal Panel -->
    <div id="share-modal-panel" class="bg-white border border-brand-border rounded-3xl p-6 max-w-md w-full shadow-2xl relative transform transition duration-200 scale-95 opacity-0 space-y-5">
        <!-- Header -->
        <div class="flex items-start justify-between gap-4 pb-4 border-b border-brand-border">
            <div class="min-w-0">
                <h3 id="share-modal-heading" class="text-xs uppercase font-bold text-slate-500 tracking-wider">{{ $shareHeading }}</h3>
                <p id="share-modal-subtitle" class="text-sm font-bold text-slate-100 truncate mt-1">{{ $shareTitle }}</p>
            </div>
            <button type="button" onclick="closeShareModal()" aria-label="{{ __('Fechar') }}" class="text-slate-500 hover:text-slate-100 p-1 rounded-lg hover:bg-slate-950 transition cursor-pointer flex-shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Primary WhatsApp CTA -->
        <a id="share-link-whatsapp-primary"
           href="{{ $links['whatsapp'] }}"
           target="_blank"
           rel="noopener noreferrer"
           class="w-full flex items-center justify-center gap-2.5 text-white font-bold text-sm py-3 px-4 rounded-2xl shadow-md hover:opacity-95 active:scale-[0.99] transition"
           style="background-color: #25D366;">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24">
                <path fill="currentColor" d="M12.031 2a9.978 9.978 0 0 0-9.969 9.97c0 1.96.562 3.79 1.53 5.34l-1.02 3.72 3.82-1.002a9.92 9.92 0 0 0 4.64 1.162h.004a9.977 9.977 0 0 0 9.969-9.97A9.977 9.977 0 0 0 12.03 2m0 1.5a8.478 8.478 0 0 1 8.469 8.47 8.478 8.478 0 0 1-8.469 8.47 8.43 8.43 0 0 1-4.09-1.05l-.29-.17-2.31.6.61-2.22-.19-.3A8.44 8.44 0 0 1 3.53 11.97 8.478 8.478 0 0 1 12.03 3.5m-3.4 3.71c-.13 0-.32.05-.49.24-.17.18-.67.66-.67 1.6s.69 1.86.79 2c.09.13 1.35 2.06 3.28 2.89.46.2 1.02.32 1.37.37.5.07.96.05 1.32-.01.4-.06 1.23-.5 1.4-1 .17-.49.17-.91.12-1-.05-.08-.18-.13-.38-.23s-1.2-.59-1.39-.65-.32-.1-.46.1c-.14.2-.55.7-.68.85-.12.14-.25.16-.45.06-.2-.1-1.07-.4-2.04-1.26-.75-.67-1.25-1.5-1.4-1.74-.15-.24-.02-.37.1-.5.11-.11.25-.29.38-.44.13-.15.17-.25.26-.41.09-.17.04-.32-.02-.45s-.62-1.5-.85-2.04c-.23-.55-.49-.47-.67-.48Z"/>
            </svg>
            <span>{{ __('Compartilhar no WhatsApp') }}</span>
        </a>

        <!-- Social Icons Grid (4x2) -->
        <div class="grid grid-cols-4 gap-y-4 gap-x-2 text-center">
            <!-- WhatsApp -->
            <a id="share-link-whatsapp" href="{{ $links['whatsapp'] }}" target="_blank" rel="noopener noreferrer" class="flex flex-col items-center gap-1.5 group">
                <div class="w-11 h-11 rounded-full text-white flex items-center justify-center shadow-sm group-hover:scale-105 active:scale-95 transition duration-150" style="background-color: #25D366;">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24">
                        <path fill="currentColor" d="M12.031 2a9.978 9.978 0 0 0-9.969 9.97c0 1.96.562 3.79 1.53 5.34l-1.02 3.72 3.82-1.002a9.92 9.92 0 0 0 4.64 1.162h.004a9.977 9.977 0 0 0 9.969-9.97A9.977 9.977 0 0 0 12.03 2m0 1.5a8.478 8.478 0 0 1 8.469 8.47 8.478 8.478 0 0 1-8.469 8.47 8.43 8.43 0 0 1-4.09-1.05l-.29-.17-2.31.6.61-2.22-.19-.3A8.44 8.44 0 0 1 3.53 11.97 8.478 8.478 0 0 1 12.03 3.5m-3.4 3.71c-.13 0-.32.05-.49.24-.17.18-.67.66-.67 1.6s.69 1.86.79 2c.09.13 1.35 2.06 3.28 2.89.46.2 1.02.32 1.37.37.5.07.96.05 1.32-.01.4-.06 1.23-.5 1.4-1 .17-.49.17-.91.12-1-.05-.08-.18-.13-.38-.23s-1.2-.59-1.39-.65-.32-.1-.46.1c-.14.2-.55.7-.68.85-.12.14-.25.16-.45.06-.2-.1-1.07-.4-2.04-1.26-.75-.67-1.25-1.5-1.4-1.74-.15-.24-.02-.37.1-.5.11-.11.25-.29.38-.44.13-.15.17-.25.26-.41.09-.17.04-.32-.02-.45s-.62-1.5-.85-2.04c-.23-.55-.49-.47-.67-.48Z"/>
                    </svg>
                </div>
                <span class="text-[11px] text-slate-500 font-semibold">WhatsApp</span>
            </a>

            <!-- X (Twitter) -->
            <a id="share-link-x" href="{{ $links['x'] }}" target="_blank" rel="noopener noreferrer" class="flex flex-col items-center gap-1.5 group">
                <div class="w-11 h-11 rounded-full text-white flex items-center justify-center shadow-sm group-hover:scale-105 active:scale-95 transition duration-150" style="background-color: #000000;">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24">
                        <path fill="currentColor" d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>
                    </svg>
                </div>
                <span class="text-[11px] text-slate-500 font-semibold">X</span>
            </a>

            <!-- Facebook -->
            <a id="share-link-facebook" href="{{ $links['facebook'] }}" target="_blank" rel="noopener noreferrer" class="flex flex-col items-center gap-1.5 group">
                <div class="w-11 h-11 rounded-full text-white flex items-center justify-center shadow-sm group-hover:scale-105 active:scale-95 transition duration-150" style="background-color: #1877F2;">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24">
                        <path fill="currentColor" d="M22 12c0-5.52-4.48-10-10-10S2 6.48 2 12c0 4.84 3.44 8.87 8 9.8V15H8v-3h2V9.5C10 7.57 11.57 6 13.5 6H16v3h-2c-.55 0-1 .45-1 1v2h3v3h-3v6.8c4.56-.93 8-4.96 8-9.8z"/>
                    </svg>
                </div>
                <span class="text-[11px] text-slate-500 font-semibold">Facebook</span>
            </a>

            <!-- LinkedIn -->
            <a id="share-link-linkedin" href="{{ $links['linkedin'] }}" target="_blank" rel="noopener noreferrer" class="flex flex-col items-center gap-1.5 group">
                <div class="w-11 h-11 rounded-full text-white flex items-center justify-center shadow-sm group-hover:scale-105 active:scale-95 transition duration-150" style="background-color: #0A66C2;">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24">
                        <path fill="currentColor" d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.32 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.79M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z"/>
                    </svg>
                </div>
                <span class="text-[11px] text-slate-500 font-semibold">LinkedIn</span>
            </a>

            <!-- Telegram -->
            <a id="share-link-telegram" href="{{ $links['telegram'] }}" target="_blank" rel="noopener noreferrer" class="flex flex-col items-center gap-1.5 group">
                <div class="w-11 h-11 rounded-full text-white flex items-center justify-center shadow-sm group-hover:scale-105 active:scale-95 transition duration-150" style="background-color: #26A5E4;">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24">
                        <path fill="currentColor" d="M9.78 18.65l.28-4.23 7.68-6.92c.34-.31-.07-.46-.52-.19L7.74 13.3 3.64 12c-.88-.25-.89-.86.2-1.3l15.97-6.16c.73-.33 1.43.18 1.15 1.3l-2.72 12.81c-.19.91-.74 1.13-1.5.71L12.6 16.3l-1.99 1.93c-.23.23-.42.42-.83.42z"/>
                    </svg>
                </div>
                <span class="text-[11px] text-slate-500 font-semibold">Telegram</span>
            </a>

            <!-- Threads -->
            <a id="share-link-threads" href="{{ $links['threads'] }}" target="_blank" rel="noopener noreferrer" class="flex flex-col items-center gap-1.5 group">
                <div class="w-11 h-11 rounded-full text-white flex items-center justify-center shadow-sm group-hover:scale-105 active:scale-95 transition duration-150" style="background-color: #101010;">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24">
                        <path fill="currentColor" d="M12.186 24h-.007c-3.581-.024-6.334-1.205-8.184-3.509C2.35 18.44 1.5 15.586 1.472 12.01v-.017c.03-3.579.879-6.43 2.525-8.482C5.845 1.205 8.6.024 12.18 0h.014c2.746.02 5.043.725 6.826 2.098 1.677 1.29 2.858 3.13 3.509 5.467l-2.04.569c-1.104-3.96-3.898-5.984-8.304-6.015-2.91.022-5.11.936-6.54 2.717C4.307 6.504 3.616 8.914 3.589 12c.027 3.086.718 5.496 2.057 7.164 1.43 1.783 3.631 2.698 6.54 2.717 2.623-.02 4.358-.631 5.8-2.045 1.647-1.613 1.618-3.593 1.09-4.798-.31-.71-.873-1.3-1.634-1.75-.192 1.352-.622 2.446-1.284 3.272-.886 1.102-2.14 1.704-3.73 1.79-1.202.065-2.361-.218-3.259-.801-1.063-.689-1.685-1.74-1.752-2.96-.065-1.182.408-2.256 1.332-3.023.88-.73 2.111-1.146 3.558-1.205 1.01-.042 1.97.064 2.874.316-.108-.654-.336-1.174-.683-1.55-.47-.51-1.186-.771-2.13-.776h-.027c-.763 0-1.79.22-2.448 1.217l-1.755-1.18c.89-1.352 2.337-2.126 4.197-2.126h.038c2.998.017 4.777 1.874 4.962 5.043.108.05.214.101.318.155 1.484.772 2.57 1.964 3.058 3.356.696 1.984.53 5.197-2.062 7.737-1.855 1.816-4.084 2.617-7.248 2.64zm1.132-8.713c-.298 0-.603.012-.914.035-1.594.067-2.707.69-2.662 1.563.028.516.322.976.829 1.304.537.348 1.274.513 2.073.47 1.816-.098 2.97-1.087 3.218-3.084-.78-.195-1.638-.288-2.544-.288z"/>
                    </svg>
                </div>
                <span class="text-[11px] text-slate-500 font-semibold">Threads</span>
            </a>

            <!-- Bluesky -->
            <a id="share-link-bluesky" href="{{ $links['bluesky'] }}" target="_blank" rel="noopener noreferrer" class="flex flex-col items-center gap-1.5 group">
                <div class="w-11 h-11 rounded-full text-white flex items-center justify-center shadow-sm group-hover:scale-105 active:scale-95 transition duration-150" style="background-color: #0085FF;">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24">
                        <path fill="currentColor" d="M12 10.8c-1.087-2.114-4.046-6.053-6.798-7.995C2.566.944 1.561 1.266.902 1.565.139 1.908 0 3.08 0 3.768c0 .69.378 5.65.624 6.479.815 2.736 3.713 3.66 6.383 3.364.136-.02.275-.039.415-.056-.138.022-.276.04-.415.056-3.912.58-7.387 2.005-2.83 7.078 5.013 5.19 6.87-1.113 7.823-4.308.953 3.195 2.05 9.271 7.733 4.308 4.267-4.308 1.172-6.498-2.74-7.078a8.741 8.741 0 0 1-.415-.056c.14.017.279.036.415.056 2.67.297 5.568-.628 6.383-3.364.246-.828.624-5.79.624-6.478 0-.69-.139-1.861-.902-2.206-.659-.298-1.664-.62-4.3 1.24C16.046 4.748 13.087 8.687 12 10.8z"/>
                    </svg>
                </div>
                <span class="text-[11px] text-slate-500 font-semibold">Bluesky</span>
            </a>

            <!-- Email -->
            <a id="share-link-email" href="{{ $links['email'] }}" class="flex flex-col items-center gap-1.5 group">
                <div class="w-11 h-11 rounded-full text-white flex items-center justify-center shadow-sm group-hover:scale-105 active:scale-95 transition duration-150" style="background-color: #64748B;">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m3 7 9 6 9-6M5 19h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2Z"/>
                    </svg>
                </div>
                <span class="text-[11px] text-slate-500 font-semibold">{{ __('E-mail') }}</span>
            </a>
        </div>

        <!-- Native Mobile Share Button (shown dynamically when navigator.share exists) -->
        <button type="button" id="share-native-btn" onclick="triggerNativeShare()"
                class="hidden w-full flex items-center justify-center gap-2 bg-slate-950 hover:bg-slate-850 text-slate-200 border border-brand-border font-semibold py-2.5 px-4 rounded-xl text-xs transition cursor-pointer">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 8.25H7.5a2.25 2.25 0 0 0-2.25 2.25v9a2.25 2.25 0 0 0 2.25 2.25h9a2.25 2.25 0 0 0 2.25-2.25v-9a2.25 2.25 0 0 0-2.25-2.25H15m0-3-3-3m0 0-3 3m3-3V15" />
            </svg>
            <span>{{ __('Mais aplicativos (celular)') }}</span>
        </button>

        <!-- Copy Link Field -->
        <div class="space-y-1.5 pt-2 border-t border-brand-border">
            <label for="share-link-input" class="block text-[10px] uppercase font-bold text-slate-500 tracking-wider">{{ __('Link Curto') }}</label>
            <div class="flex gap-2">
                <input type="text" id="share-link-input" readonly value="{{ $shareUrlVal }}" class="w-full bg-slate-950 border border-brand-border rounded-xl px-3.5 py-2.5 text-xs text-slate-300 font-mono focus:outline-none">
                <button type="button" onclick="copyShareLink()" id="share-copy-btn" class="bg-primary hover:bg-primary-hover text-white font-semibold px-4 py-2.5 rounded-xl text-xs transition duration-150 flex-shrink-0 cursor-pointer">
                    {{ __('Copiar') }}
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        if (window.__biblioShareModalInitialized) {
            return;
        }
        window.__biblioShareModalInitialized = true;

        let activeSharePayload = {
            title: '',
            text: '',
            url: '',
            heading: ''
        };

        function getModalElements() {
            return {
                modal: document.getElementById('share-modal'),
                panel: document.getElementById('share-modal-panel'),
                heading: document.getElementById('share-modal-heading'),
                subtitle: document.getElementById('share-modal-subtitle'),
                input: document.getElementById('share-link-input'),
                copyBtn: document.getElementById('share-copy-btn'),
                nativeBtn: document.getElementById('share-native-btn'),
            };
        }

        function setShareHref(id, href) {
            const el = document.getElementById(id);
            if (el) {
                el.setAttribute('href', href);
            }
        }

        function buildLinks(url, text, title) {
            const safeUrl = (url || '').trim();
            const safeText = (text || '').trim();
            const safeTitle = (title || 'Biblió').trim();
            const waText = [safeText, safeUrl].filter(Boolean).join('\n');
            const inlineText = [safeText, safeUrl].filter(Boolean).join(' ');
            const mailBody = [safeText, safeUrl].filter(Boolean).join('\n\n');

            return {
                whatsapp: 'https://wa.me/?text=' + encodeURIComponent(waText),
                x: 'https://x.com/intent/tweet?text=' + encodeURIComponent(safeText) + '&url=' + encodeURIComponent(safeUrl),
                facebook: 'https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(safeUrl),
                linkedin: 'https://www.linkedin.com/sharing/share-offsite/?url=' + encodeURIComponent(safeUrl),
                telegram: 'https://t.me/share/url?url=' + encodeURIComponent(safeUrl) + '&text=' + encodeURIComponent(safeText),
                threads: 'https://www.threads.net/intent/post?text=' + encodeURIComponent(inlineText),
                bluesky: 'https://bsky.app/intent/compose?text=' + encodeURIComponent(inlineText),
                email: 'mailto:?subject=' + encodeURIComponent(safeTitle + ' — Biblió') + '&body=' + encodeURIComponent(mailBody),
            };
        }

        function fallbackCopy(input, onSuccess) {
            if (!input) return;
            input.focus();
            input.select();
            input.setSelectionRange(0, 99999);
            try {
                if (document.execCommand('copy')) {
                    onSuccess();
                }
            } catch (_) {
                // Keep input selected so user can copy manually.
            }
        }

        window.biblioCopyInput = function (inputEl, btnEl, textEl, labelCopy, labelCopied) {
            if (!inputEl) return;
            const value = inputEl.value;
            const showCopied = () => {
                const target = textEl || btnEl;
                if (target) target.innerText = labelCopied;
                if (btnEl) {
                    btnEl.classList.remove('bg-primary', 'hover:bg-primary-hover');
                    btnEl.classList.add('bg-emerald-600', 'hover:bg-emerald-500');
                }
                setTimeout(() => {
                    if (target) target.innerText = labelCopy;
                    if (btnEl) {
                        btnEl.classList.remove('bg-emerald-600', 'hover:bg-emerald-500');
                        btnEl.classList.add('bg-primary', 'hover:bg-primary-hover');
                    }
                }, 2000);
            };

            if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
                navigator.clipboard.writeText(value).then(showCopied).catch(() => {
                    fallbackCopy(inputEl, showCopied);
                });
            } else {
                fallbackCopy(inputEl, showCopied);
            }
        };

        window.openBiblioShareModal = function (payload) {
            const { modal, panel, heading, subtitle, input, copyBtn, nativeBtn } = getModalElements();
            if (!modal || !panel) return;

            const title = (payload && payload.title) || modal.dataset.defaultTitle || '';
            const text = (payload && payload.text) || modal.dataset.defaultText || title;
            const url = (payload && payload.url) || modal.dataset.defaultUrl || window.location.href;
            const modalHeading = (payload && payload.heading) || modal.dataset.defaultHeading || '';

            activeSharePayload = { title, text, url, heading: modalHeading };

            if (heading && modalHeading) heading.textContent = modalHeading;
            if (subtitle) subtitle.textContent = title;
            if (input) input.value = url;
            if (copyBtn) {
                copyBtn.innerText = modal.dataset.labelCopy || 'Copiar';
                copyBtn.classList.remove('bg-emerald-600', 'hover:bg-emerald-500');
                copyBtn.classList.add('bg-primary', 'hover:bg-primary-hover');
            }

            const links = buildLinks(url, text, title);
            setShareHref('share-link-whatsapp-primary', links.whatsapp);
            setShareHref('share-link-whatsapp', links.whatsapp);
            setShareHref('share-link-x', links.x);
            setShareHref('share-link-facebook', links.facebook);
            setShareHref('share-link-linkedin', links.linkedin);
            setShareHref('share-link-telegram', links.telegram);
            setShareHref('share-link-threads', links.threads);
            setShareHref('share-link-bluesky', links.bluesky);
            setShareHref('share-link-email', links.email);

            if (nativeBtn) {
                if (typeof navigator.share === 'function') {
                    nativeBtn.classList.remove('hidden');
                } else {
                    nativeBtn.classList.add('hidden');
                }
            }

            modal.classList.remove('hidden');
            setTimeout(() => {
                panel.classList.remove('scale-95', 'opacity-0');
                panel.classList.add('scale-100', 'opacity-100');
            }, 10);
        };

        window.openBiblioShareFromElement = function (el) {
            if (!el) return;
            window.openBiblioShareModal({
                title: el.dataset.shareTitle || '',
                text: el.dataset.shareText || '',
                url: el.dataset.shareUrl || '',
                heading: el.dataset.shareHeading || '',
            });
        };

        window.openShareModal = function () {
            window.openBiblioShareModal();
        };

        window.closeShareModal = function () {
            const { modal, panel } = getModalElements();
            if (!modal || !panel || modal.classList.contains('hidden')) return;
            panel.classList.remove('scale-100', 'opacity-100');
            panel.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                modal.classList.add('hidden');
            }, 200);
        };

        window.copyShareLink = function () {
            const { modal, input, copyBtn } = getModalElements();
            if (!modal || !input || !copyBtn) return;
            window.biblioCopyInput(
                input,
                copyBtn,
                null,
                modal.dataset.labelCopy || 'Copiar',
                modal.dataset.labelCopied || 'Copiado!'
            );
        };

        window.triggerNativeShare = function () {
            if (typeof navigator.share !== 'function') return;
            navigator.share({
                title: activeSharePayload.title,
                text: activeSharePayload.text,
                url: activeSharePayload.url,
            }).catch((err) => {
                if (err && err.name !== 'AbortError') {
                    console.warn('Share failed:', err);
                }
            });
        };

        document.addEventListener('click', function (e) {
            const modal = document.getElementById('share-modal');
            if (modal && e.target === modal) {
                window.closeShareModal();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                window.closeShareModal();
            }
        });
    })();
</script>
