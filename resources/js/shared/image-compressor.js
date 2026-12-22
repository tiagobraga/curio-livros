const DEFAULT_MAX_DIMENSION = 1200;
const DEFAULT_MAX_BYTES = 1048576; // 1 MB (comfortably under PHP's default 2M upload_max_filesize)
const SKIP_REENCODE_BYTES = 358400; // 350 KB
const JPEG_QUALITIES = [0.84, 0.74, 0.64, 0.54];
const EXTRA_SCALES = [0.8, 0.65];

const pendingByForm = new WeakMap();
const guardedForms = new WeakSet();

export function formatBytes(bytes) {
    if (!Number.isFinite(bytes) || bytes < 0) return '0 KB';
    if (bytes < 1024 * 1024) {
        return `${Math.max(1, Math.round(bytes / 1024))} KB`;
    }
    return `${(bytes / (1024 * 1024)).toFixed(1).replace('.', ',')} MB`;
}

function getBaseName(filename) {
    const clean = (filename || 'imagem').replace(/\.[^.]+$/, '');
    const safe = clean.replace(/[^a-zA-Z0-9_-]+/g, '_').replace(/^_+|_+$/g, '');
    return safe || 'imagem';
}

function canvasToBlob(canvas, type, quality) {
    return new Promise((resolve) => {
        canvas.toBlob((blob) => resolve(blob), type, quality);
    });
}

async function decodeImage(file) {
    if (typeof createImageBitmap === 'function') {
        try {
            const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
            return {
                source: bitmap,
                width: bitmap.width,
                height: bitmap.height,
                cleanup: () => {
                    try {
                        bitmap.close();
                    } catch {
                        // Ignore close errors
                    }
                },
            };
        } catch {
            // Fall through to HTMLImageElement fallback
        }
    }

    return new Promise((resolve, reject) => {
        const objectUrl = URL.createObjectURL(file);
        const img = new Image();
        img.onload = () => {
            resolve({
                source: img,
                width: img.naturalWidth || img.width,
                height: img.naturalHeight || img.height,
                cleanup: () => URL.revokeObjectURL(objectUrl),
            });
        };
        img.onerror = () => {
            URL.revokeObjectURL(objectUrl);
            reject(new Error('DECODE_FAILED'));
        };
        img.src = objectUrl;
    });
}

function drawScaled(source, targetWidth, targetHeight, fillWhite) {
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(targetWidth));
    canvas.height = Math.max(1, Math.round(targetHeight));
    const ctx = canvas.getContext('2d');
    if (!ctx) {
        throw new Error('CANVAS_UNAVAILABLE');
    }
    if (fillWhite) {
        ctx.fillStyle = '#FFFFFF';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
    }
    ctx.drawImage(source, 0, 0, canvas.width, canvas.height);
    return canvas;
}

export async function compressImageFile(file, options = {}) {
    const maxDimension = Number(options.maxDimension) > 0 ? Number(options.maxDimension) : DEFAULT_MAX_DIMENSION;
    const maxBytes = Number(options.maxBytes) > 0 ? Number(options.maxBytes) : DEFAULT_MAX_BYTES;
    const preserveTransparency = Boolean(options.preserveTransparency);

    if (!file || !file.type || !file.type.startsWith('image/')) {
        return { file, reduced: false, originalSize: file?.size || 0, finalSize: file?.size || 0 };
    }

    const decoded = await decodeImage(file);
    try {
        const { source, width, height } = decoded;
        const largestSide = Math.max(width, height);
        const isStandardWebFormat = ['image/jpeg', 'image/png', 'image/webp'].includes(file.type);

        if (isStandardWebFormat && largestSide <= maxDimension && file.size <= SKIP_REENCODE_BYTES) {
            return {
                file,
                reduced: false,
                originalSize: file.size,
                finalSize: file.size,
            };
        }

        const initialScale = largestSide > maxDimension ? maxDimension / largestSide : 1;
        const baseWidth = width * initialScale;
        const baseHeight = height * initialScale;
        const baseName = getBaseName(file.name);

        let bestBlob = null;
        let outputType = 'image/jpeg';

        if (preserveTransparency && file.type === 'image/png') {
            const pngCanvas = drawScaled(source, baseWidth, baseHeight, false);
            const pngBlob = await canvasToBlob(pngCanvas, 'image/png');
            if (pngBlob && pngBlob.size <= maxBytes) {
                bestBlob = pngBlob;
                outputType = 'image/png';
            }
        }

        if (!bestBlob) {
            outputType = 'image/jpeg';
            const jpegCanvas = drawScaled(source, baseWidth, baseHeight, true);

            for (const q of JPEG_QUALITIES) {
                const blob = await canvasToBlob(jpegCanvas, 'image/jpeg', q);
                if (!blob) continue;
                bestBlob = blob;
                if (blob.size <= maxBytes) break;
            }

            if (bestBlob && bestBlob.size > maxBytes) {
                for (const scale of EXTRA_SCALES) {
                    const scaledCanvas = drawScaled(source, baseWidth * scale, baseHeight * scale, true);
                    const blob = await canvasToBlob(scaledCanvas, 'image/jpeg', 0.72);
                    if (!blob) continue;
                    bestBlob = blob;
                    if (blob.size <= maxBytes) break;
                }
            }
        }

        if (!bestBlob) {
            throw new Error('ENCODE_FAILED');
        }

        // If re-encoding somehow made a small standard file larger and within limits, keep original.
        if (isStandardWebFormat && file.size <= maxBytes && bestBlob.size >= file.size) {
            return {
                file,
                reduced: false,
                originalSize: file.size,
                finalSize: file.size,
            };
        }

        const ext = outputType === 'image/png' ? 'png' : 'jpg';
        const optimizedFile = new File([bestBlob], `${baseName}.${ext}`, {
            type: outputType,
            lastModified: Date.now(),
        });

        return {
            file: optimizedFile,
            reduced: optimizedFile.size < file.size,
            originalSize: file.size,
            finalSize: optimizedFile.size,
        };
    } finally {
        decoded.cleanup();
    }
}

function getOrCreateStatusEl(input) {
    if (input._biblioCompressStatusEl && input._biblioCompressStatusEl.isConnected) {
        return input._biblioCompressStatusEl;
    }
    const el = document.createElement('p');
    el.className = 'text-[11px] mt-1 font-medium text-ink-muted hidden';
    el.setAttribute('aria-live', 'polite');
    input.insertAdjacentElement('afterend', el);
    input._biblioCompressStatusEl = el;
    return el;
}

function setStatus(input, message, tone = 'muted') {
    const el = getOrCreateStatusEl(input);
    if (!message) {
        el.textContent = '';
        el.className = 'text-[11px] mt-1 font-medium text-ink-muted hidden';
        return;
    }
    const toneClass = tone === 'success'
        ? 'text-emerald-700'
        : tone === 'warning'
            ? 'text-amber-700'
            : 'text-ink-muted';
    el.textContent = message;
    el.className = `text-[11px] mt-1 font-medium ${toneClass}`;
}

function trackPending(form, promise) {
    if (!form) return;
    let set = pendingByForm.get(form);
    if (!set) {
        set = new Set();
        pendingByForm.set(form, set);
    }
    set.add(promise);
    promise.finally(() => {
        set.delete(promise);
    });
}

function ensureFormSubmitGuard(form) {
    if (!form || guardedForms.has(form)) return;
    guardedForms.add(form);

    form.addEventListener('submit', (e) => {
        const set = pendingByForm.get(form);
        if (!set || set.size === 0) return;

        e.preventDefault();
        const submitter = e.submitter || null;
        if (submitter && 'disabled' in submitter) {
            submitter.disabled = true;
        }

        const pendingPromises = Array.from(set);
        Promise.allSettled(pendingPromises).then(() => {
            if (submitter && 'disabled' in submitter) {
                submitter.disabled = false;
            }
            if (typeof form.requestSubmit === 'function') {
                if (submitter && submitter.isConnected) {
                    form.requestSubmit(submitter);
                } else {
                    form.requestSubmit();
                }
            } else {
                if (submitter && submitter.name) {
                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = submitter.name;
                    hidden.value = submitter.value || '';
                    form.appendChild(hidden);
                }
                form.submit();
            }
        });
    });
}

export function attachImageCompressor(input) {
    if (!input || input.dataset.imageCompressorAttached === '1') return;
    input.dataset.imageCompressorAttached = '1';

    const form = input.form || input.closest('form');
    ensureFormSubmitGuard(form);

    let lastTaskId = 0;

    input.addEventListener('biblio:image-clear', () => {
        lastTaskId++;
        setStatus(input, '');
    });

    input.addEventListener('change', (event) => {
        if (event && event._biblioCompressed) return;

        const file = input.files?.[0];
        if (!file) {
            setStatus(input, '');
            return;
        }

        const maxDimension = Number(input.dataset.maxDimension) > 0
            ? Number(input.dataset.maxDimension)
            : DEFAULT_MAX_DIMENSION;
        const maxBytes = Number(input.dataset.maxBytes) > 0
            ? Number(input.dataset.maxBytes)
            : DEFAULT_MAX_BYTES;
        const preserveTransparency = input.dataset.preserveTransparency === '1';

        const msgOptimizing = input.dataset.msgOptimizing || 'Otimizando foto antes de enviar...';
        const msgDone = input.dataset.msgDone || 'Foto otimizada: :from → :to';
        const msgReady = input.dataset.msgReady || 'Imagem pronta (:size)';
        const msgError = input.dataset.msgError || 'Não foi possível reduzir esta imagem automaticamente. Escolha uma foto JPG ou PNG menor.';

        const taskId = ++lastTaskId;
        setStatus(input, msgOptimizing, 'muted');

        const task = (async () => {
            try {
                const result = await compressImageFile(file, {
                    maxDimension,
                    maxBytes,
                    preserveTransparency,
                });

                if (taskId !== lastTaskId) return;

                if (result.file !== file && typeof DataTransfer === 'function') {
                    const dt = new DataTransfer();
                    dt.items.add(result.file);
                    input.files = dt.files;

                    const syntheticChange = new Event('change', { bubbles: true });
                    syntheticChange._biblioCompressed = true;
                    input.dispatchEvent(syntheticChange);
                }

                if (result.reduced) {
                    setStatus(
                        input,
                        msgDone
                            .replace(':from', formatBytes(result.originalSize))
                            .replace(':to', formatBytes(result.finalSize)),
                        'success'
                    );
                } else {
                    setStatus(
                        input,
                        msgReady.replace(':size', formatBytes(result.finalSize)),
                        'muted'
                    );
                }

                input.dispatchEvent(new CustomEvent('biblio:image-compressed', {
                    bubbles: true,
                    detail: result,
                }));
            } catch {
                if (taskId !== lastTaskId) return;
                if (file.size > maxBytes) {
                    setStatus(input, msgError, 'warning');
                } else {
                    setStatus(input, '');
                }
            }
        })();

        trackPending(form, task);
    });
}

export function initImageCompressors(root = document) {
    if (!root || typeof root.querySelectorAll !== 'function') return;
    root.querySelectorAll('input[type="file"][data-image-compress]').forEach((input) => {
        attachImageCompressor(input);
    });
}
