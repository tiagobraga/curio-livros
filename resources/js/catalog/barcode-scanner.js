import { prepareZXingModule, readBarcodes } from 'zxing-wasm/reader';
import zxingWasmUrl from 'zxing-wasm/reader/zxing_reader.wasm?url';

const WASM_FORMATS = ['ISBN', 'EAN13', 'EAN8', 'UPCA', 'UPCE', 'Code128'];
const NATIVE_FORMATS = ['ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_128'];
const MAX_VIDEO_FRAME_DIM = 1280;
const MAX_PHOTO_DIM = 1600;
const SCAN_INTERVAL_MS = 120;

prepareZXingModule({
    overrides: {
        locateFile: (path, prefix) => (path.endsWith('.wasm') ? zxingWasmUrl : prefix + path),
    },
});

/**
 * Normalize an ISBN string keeping a trailing 'X' only for ISBN-10.
 */
export function normalizeIsbn(raw) {
    if (!raw) return '';
    const cleaned = String(raw).toUpperCase().replace(/[^0-9X]/g, '');

    if (cleaned.length === 10 && /^[0-9]{9}[0-9X]$/.test(cleaned)) {
        return cleaned;
    }

    return cleaned.replace(/X/g, '');
}

export function isValidIsbn13(code) {
    if (!/^(978|979)[0-9]{10}$/.test(code)) {
        return false;
    }

    let sum = 0;
    for (let i = 0; i < 12; i++) {
        const digit = Number(code[i]);
        sum += i % 2 === 0 ? digit : digit * 3;
    }
    const check = (10 - (sum % 10)) % 10;
    return check === Number(code[12]);
}

export function isValidIsbn10(code) {
    if (!/^[0-9]{9}[0-9X]$/.test(code)) {
        return false;
    }

    let sum = 0;
    for (let i = 0; i < 9; i++) {
        sum += Number(code[i]) * (10 - i);
    }
    const last = code[9] === 'X' ? 10 : Number(code[9]);
    sum += last;

    return sum % 11 === 0;
}

export function isValidIsbn(code) {
    return isValidIsbn13(code) || isValidIsbn10(code);
}

function playFeedbackBeep() {
    try {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) return;
        const ctx = new AudioCtx();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = 'sine';
        osc.frequency.value = 1100;
        gain.gain.value = 0.08;
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start();
        osc.stop(ctx.currentTime + 0.09);
        setTimeout(() => ctx.close().catch(() => {}), 200);
    } catch {
        // Ignore audio errors when blocked by browser policy
    }
}

async function createNativeBarcodeDetector() {
    if (typeof window === 'undefined' || !('BarcodeDetector' in window)) {
        return null;
    }

    try {
        if (typeof window.BarcodeDetector.getSupportedFormats === 'function') {
            const supported = await window.BarcodeDetector.getSupportedFormats();
            if (!Array.isArray(supported) || !supported.includes('ean_13')) {
                return null;
            }
            const formats = NATIVE_FORMATS.filter((f) => supported.includes(f));
            return formats.length > 0 ? new window.BarcodeDetector({ formats }) : null;
        }
        return new window.BarcodeDetector({ formats: NATIVE_FORMATS });
    } catch {
        return null;
    }
}

function waitForVideoReady(videoEl, timeoutMs = 6000) {
    if (videoEl.readyState >= 2 && videoEl.videoWidth > 0 && videoEl.videoHeight > 0) {
        return Promise.resolve();
    }

    return new Promise((resolve, reject) => {
        let settled = false;
        const finish = (err = null) => {
            if (settled) return;
            settled = true;
            clearTimeout(timer);
            videoEl.removeEventListener('loadeddata', onReady);
            videoEl.removeEventListener('loadedmetadata', onReady);
            videoEl.removeEventListener('playing', onReady);
            if (err) reject(err);
            else resolve();
        };

        const onReady = () => {
            if (videoEl.videoWidth > 0 && videoEl.videoHeight > 0) {
                finish();
            }
        };

        const timer = setTimeout(() => {
            finish(new Error('VIDEO_READY_TIMEOUT'));
        }, timeoutMs);

        videoEl.addEventListener('loadeddata', onReady);
        videoEl.addEventListener('loadedmetadata', onReady);
        videoEl.addEventListener('playing', onReady);
    });
}

async function openCameraStream(explicitCameraId = null) {
    const constraintSets = explicitCameraId
        ? [
              {
                  audio: false,
                  video: {
                      deviceId: { exact: explicitCameraId },
                      width: { ideal: 1280 },
                      height: { ideal: 720 },
                  },
              },
              {
                  audio: false,
                  video: { deviceId: { exact: explicitCameraId } },
              },
          ]
        : [
              {
                  audio: false,
                  video: {
                      facingMode: { ideal: 'environment' },
                      width: { ideal: 1280 },
                      height: { ideal: 720 },
                  },
              },
              {
                  audio: false,
                  video: { facingMode: 'environment' },
              },
              {
                  audio: false,
                  video: true,
              },
          ];

    let lastErr = null;
    for (const constraints of constraintSets) {
        try {
            return await navigator.mediaDevices.getUserMedia(constraints);
        } catch (err) {
            lastErr = err;
            if (err?.name === 'NotAllowedError' || err?.name === 'SecurityError' || err?.name === 'NotReadableError') {
                throw err;
            }
        }
    }

    throw lastErr || new Error('CAMERA_UNAVAILABLE');
}

async function loadImageToCanvas(file, maxDim = MAX_PHOTO_DIM) {
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    if (!ctx) {
        throw new Error('CANVAS_UNSUPPORTED');
    }

    const drawScaled = (source, width, height) => {
        const largest = Math.max(width, height);
        const scale = largest > maxDim ? maxDim / largest : 1;
        canvas.width = Math.max(1, Math.round(width * scale));
        canvas.height = Math.max(1, Math.round(height * scale));
        ctx.drawImage(source, 0, 0, canvas.width, canvas.height);
        return { canvas, ctx };
    };

    if (typeof createImageBitmap === 'function') {
        try {
            const bitmap = await createImageBitmap(file);
            try {
                return drawScaled(bitmap, bitmap.width, bitmap.height);
            } finally {
                bitmap.close?.();
            }
        } catch {
            // Fall through to HTMLImageElement loader
        }
    }

    const objectUrl = URL.createObjectURL(file);
    try {
        const img = await new Promise((resolve, reject) => {
            const el = new Image();
            el.onload = () => resolve(el);
            el.onerror = () => reject(new Error('IMAGE_LOAD_FAILED'));
            el.src = objectUrl;
        });
        return drawScaled(img, img.naturalWidth || img.width, img.naturalHeight || img.height);
    } finally {
        URL.revokeObjectURL(objectUrl);
    }
}

function pickBestCandidate(rawTexts) {
    const normalizedList = rawTexts.map((t) => normalizeIsbn(t)).filter(Boolean);
    if (normalizedList.length === 0) return '';

    const validIsbn = normalizedList.find((c) => isValidIsbn(c));
    return validIsbn || normalizedList[0];
}

/**
 * Create a resilient cross-browser 1D barcode scanner (iOS Safari, Android, Desktop).
 * Uses native getUserMedia + hybrid BarcodeDetector / zxing-wasm (WebAssembly).
 */
export function createBarcodeScanner({
    videoEl,
    containerEl,
    startBtnEl,
    stopBtnEl,
    cameraSelectEl,
    cameraSelectWrapperEl,
    torchBtnEl,
    fileInputEl,
    errorBoxEl,
    errorTextEl,
    statusEl,
    i18n = {},
    onDetected,
}) {
    let mediaStream = null;
    let videoTrack = null;
    let nativeDetector = null;
    let nativeDetectorReady = false;
    let offscreenCanvas = null;
    let offscreenCtx = null;
    let scanTimer = null;
    let scanSessionId = 0;
    let isScanning = false;
    let isStarting = false;
    let isProcessingScan = false;
    let isTorchOn = false;
    let supportsTorch = false;
    let tickCount = 0;
    let lastCandidate = '';
    let candidateCount = 0;
    let lastCandidateAt = 0;
    let lifecycleBound = false;

    const showError = (message) => {
        if (!errorBoxEl || !errorTextEl) return;
        errorTextEl.textContent = message;
        errorBoxEl.classList.remove('hidden');
    };

    const clearError = () => {
        if (!errorBoxEl || !errorTextEl) return;
        errorTextEl.textContent = '';
        errorBoxEl.classList.add('hidden');
    };

    const setStatus = (message) => {
        if (!statusEl) return;
        statusEl.textContent = message || '';
    };

    const setScanningUI = (active) => {
        if (containerEl) containerEl.classList.toggle('hidden', !active);
        if (startBtnEl) startBtnEl.classList.toggle('hidden', active);
        if (stopBtnEl) stopBtnEl.classList.toggle('hidden', !active);
        if (!active && torchBtnEl) {
            torchBtnEl.classList.add('hidden');
            torchBtnEl.setAttribute('aria-pressed', 'false');
        }
    };

    const translateCameraError = (err) => {
        const name = err?.name || '';
        const msg = String(err?.message || err || '');

        if (name === 'NotAllowedError' || name === 'SecurityError' || /permission|denied/i.test(msg)) {
            return i18n.cameraPermissionDenied || 'Permissão da câmera negada. Autorize o uso da câmera nas configurações do navegador.';
        }
        if (name === 'NotFoundError' || /no camera|device not found|requested device/i.test(msg)) {
            return i18n.cameraNotFound || 'Nenhuma câmera disponível foi encontrada neste dispositivo.';
        }
        if (name === 'NotReadableError' || /could not start|in use|busy/i.test(msg)) {
            return i18n.cameraBusy || 'A câmera está em uso por outro aplicativo. Feche-o e tente novamente.';
        }
        if (name === 'OverconstrainedError') {
            return i18n.cameraOverconstrained || 'A câmera selecionada não suporta a configuração solicitada. Tente outra lente.';
        }
        return i18n.cameraGenericError || 'Não foi possível acessar a câmera. Verifique se está em HTTPS e se concedeu permissão.';
    };

    const resetCandidate = () => {
        lastCandidate = '';
        candidateCount = 0;
        lastCandidateAt = 0;
    };

    const updateTorchButtonUI = () => {
        if (!torchBtnEl) return;
        torchBtnEl.setAttribute('aria-pressed', isTorchOn ? 'true' : 'false');
        torchBtnEl.classList.toggle('bg-amber-500/20', isTorchOn);
        torchBtnEl.classList.toggle('border-amber-400/60', isTorchOn);
        torchBtnEl.classList.toggle('text-amber-300', isTorchOn);
    };

    const ensureOffscreenCanvas = () => {
        if (!offscreenCanvas) {
            offscreenCanvas = document.createElement('canvas');
            offscreenCtx = offscreenCanvas.getContext('2d', { willReadFrequently: true });
        }
        return { canvas: offscreenCanvas, ctx: offscreenCtx };
    };

    const ensureNativeDetector = async () => {
        if (nativeDetectorReady) return nativeDetector;
        nativeDetectorReady = true;
        nativeDetector = await createNativeBarcodeDetector();
        return nativeDetector;
    };

    const configureTrackCapabilities = async (track) => {
        supportsTorch = false;
        isTorchOn = false;
        if (torchBtnEl) torchBtnEl.classList.add('hidden');

        if (!track) return;

        try {
            await track.applyConstraints({
                advanced: [{ focusMode: 'continuous' }],
            });
        } catch {
            // focusMode constraint not supported on all browsers/lenses
        }

        try {
            const caps = track.getCapabilities?.();
            if (caps && caps.torch) {
                supportsTorch = true;
                if (torchBtnEl) {
                    torchBtnEl.classList.remove('hidden');
                    updateTorchButtonUI();
                }
            }
        } catch {
            // getCapabilities not supported
        }
    };

    const populateCamerasAfterStart = async (activeTrack) => {
        if (!cameraSelectEl || !cameraSelectWrapperEl || !navigator.mediaDevices?.enumerateDevices) {
            return;
        }

        try {
            const devices = await navigator.mediaDevices.enumerateDevices();
            const cameras = devices.filter((d) => d.kind === 'videoinput');

            if (cameras.length <= 1) {
                cameraSelectWrapperEl.classList.add('hidden');
                return;
            }

            const currentDeviceId = activeTrack?.getSettings?.()?.deviceId || '';
            cameraSelectEl.innerHTML = '';
            cameras.forEach((cam, idx) => {
                const option = document.createElement('option');
                option.value = cam.deviceId;
                option.textContent = cam.label || `${i18n.cameraLabel || 'Câmera'} ${idx + 1}`;
                cameraSelectEl.appendChild(option);
            });

            if (currentDeviceId && cameras.some((c) => c.deviceId === currentDeviceId)) {
                cameraSelectEl.value = currentDeviceId;
            }

            cameraSelectWrapperEl.classList.remove('hidden');
        } catch {
            cameraSelectWrapperEl.classList.add('hidden');
        }
    };

    const decodeCanvas = async (canvas, ctx, { allowFullScan = true, maxNumberOfSymbols = 3 } = {}) => {
        const detector = await ensureNativeDetector();

        if (detector) {
            try {
                const barcodes = await detector.detect(canvas);
                if (Array.isArray(barcodes) && barcodes.length > 0) {
                    const texts = barcodes.map((b) => b.rawValue).filter(Boolean);
                    const picked = pickBestCandidate(texts);
                    if (picked) return picked;
                }
            } catch {
                // Fall back to zxing-wasm
            }

            if (!allowFullScan) {
                return '';
            }
        }

        const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
        const results = await readBarcodes(imageData, {
            formats: WASM_FORMATS,
            eanAddOnSymbol: 'Ignore',
            tryHarder: true,
            tryRotate: true,
            tryInvert: true,
            tryDownscale: true,
            maxNumberOfSymbols,
        });

        if (!Array.isArray(results) || results.length === 0) {
            return '';
        }

        const validTexts = results
            .filter((r) => r && r.isValid !== false && r.text)
            .map((r) => r.text);

        return pickBestCandidate(validTexts);
    };

    const handleDetected = async (normalized) => {
        if (isProcessingScan) return;

        if (!isValidIsbn(normalized)) {
            const now = Date.now();
            if (normalized === lastCandidate && now - lastCandidateAt <= 2000) {
                candidateCount += 1;
            } else {
                lastCandidate = normalized;
                candidateCount = 1;
            }
            lastCandidateAt = now;

            if (candidateCount < 2) {
                return;
            }
        }

        isProcessingScan = true;
        resetCandidate();

        try {
            navigator.vibrate?.(80);
        } catch {
            // Ignore vibration errors
        }
        playFeedbackBeep();

        stop();
        if (typeof onDetected === 'function') {
            onDetected(normalized);
        }
        isProcessingScan = false;
    };

    const captureFrameToCanvas = (useCentralBand) => {
        if (!videoEl || videoEl.videoWidth <= 0 || videoEl.videoHeight <= 0) {
            return null;
        }

        const vw = videoEl.videoWidth;
        const vh = videoEl.videoHeight;

        const sx = 0;
        const sy = useCentralBand ? Math.floor(vh * 0.2) : 0;
        const sw = vw;
        const sh = useCentralBand ? Math.max(1, Math.floor(vh * 0.6)) : vh;

        const scale = sw > MAX_VIDEO_FRAME_DIM ? MAX_VIDEO_FRAME_DIM / sw : 1;
        const dw = Math.max(1, Math.round(sw * scale));
        const dh = Math.max(1, Math.round(sh * scale));

        const { canvas, ctx } = ensureOffscreenCanvas();
        if (!ctx) return null;

        if (canvas.width !== dw) canvas.width = dw;
        if (canvas.height !== dh) canvas.height = dh;

        ctx.drawImage(videoEl, sx, sy, sw, sh, 0, 0, dw, dh);
        return { canvas, ctx };
    };

    const scheduleNextFrame = (sessionId) => {
        if (!isScanning || sessionId !== scanSessionId) return;
        scanTimer = setTimeout(() => runScanLoop(sessionId), SCAN_INTERVAL_MS);
    };

    const runScanLoop = async (sessionId) => {
        if (!isScanning || sessionId !== scanSessionId || isProcessingScan) {
            return;
        }

        try {
            const useCentralBand = tickCount % 2 === 0;
            const allowWasmFallback = tickCount % 2 === 1;
            tickCount += 1;

            const frame = captureFrameToCanvas(useCentralBand);
            if (frame) {
                const candidate = await decodeCanvas(frame.canvas, frame.ctx, {
                    allowFullScan: allowWasmFallback,
                    maxNumberOfSymbols: 3,
                });

                if (candidate && isScanning && sessionId === scanSessionId) {
                    await handleDetected(candidate);
                    return;
                }
            }
        } catch (err) {
            console.warn('Falha ao analisar frame de código de barras:', err);
        }

        scheduleNextFrame(sessionId);
    };

    const stop = () => {
        scanSessionId += 1;
        isScanning = false;
        isTorchOn = false;
        supportsTorch = false;
        tickCount = 0;
        resetCandidate();

        if (scanTimer) {
            clearTimeout(scanTimer);
            scanTimer = null;
        }

        if (mediaStream) {
            mediaStream.getTracks().forEach((track) => {
                try {
                    track.stop();
                } catch {
                    // Ignore track stop errors
                }
            });
            mediaStream = null;
        }
        videoTrack = null;

        if (videoEl) {
            try {
                videoEl.pause();
            } catch {
                // Ignore pause errors
            }
            videoEl.srcObject = null;
        }

        setStatus('');
        setScanningUI(false);
    };

    const start = async (explicitCameraId = null) => {
        if (isStarting) return;
        clearError();

        if (!window.isSecureContext) {
            showError(
                i18n.insecureContext ||
                    'A câmera exige uma conexão segura (HTTPS). Use HTTPS, digite o ISBN ou envie uma foto do código.'
            );
            return;
        }

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            showError(
                i18n.cameraNotSupported ||
                    'Seu navegador não oferece suporte ao acesso direto à câmera. Digite o ISBN ou envie uma foto.'
            );
            return;
        }

        if (!videoEl) {
            showError(i18n.cameraGenericError || 'Elemento de vídeo não encontrado.');
            return;
        }

        isStarting = true;
        isProcessingScan = false;
        resetCandidate();

        try {
            stop();
            setScanningUI(true);
            setStatus(i18n.startingCamera || 'Iniciando câmera...');

            // Warm up WASM decoder in parallel with opening the camera
            const wasmWarmup = Promise.resolve(prepareZXingModule({ fireImmediately: true })).catch((err) => {
                console.warn('Falha ao pré-carregar zxing-wasm:', err);
            });

            const stream = await openCameraStream(explicitCameraId);
            mediaStream = stream;
            videoTrack = stream.getVideoTracks()[0] || null;

            videoEl.muted = true;
            videoEl.setAttribute('muted', '');
            videoEl.setAttribute('playsinline', '');
            videoEl.setAttribute('webkit-playsinline', '');
            videoEl.playsInline = true;
            videoEl.srcObject = stream;

            await videoEl.play();
            await waitForVideoReady(videoEl);
            await wasmWarmup;

            await configureTrackCapabilities(videoTrack);
            await populateCamerasAfterStart(videoTrack);

            isScanning = true;
            tickCount = 0;
            const currentSession = ++scanSessionId;
            setStatus(i18n.scanningHint || 'Aponte para o código de barras (EAN-13 / ISBN).');
            scheduleNextFrame(currentSession);
        } catch (err) {
            console.error('Erro ao iniciar scanner:', err);
            stop();
            showError(translateCameraError(err));
        } finally {
            isStarting = false;
        }
    };

    const toggleTorch = async () => {
        if (!supportsTorch || !videoTrack) return;
        const nextState = !isTorchOn;
        try {
            await videoTrack.applyConstraints({
                advanced: [{ torch: nextState }],
            });
            isTorchOn = nextState;
            updateTorchButtonUI();
        } catch (err) {
            console.warn('Não foi possível alternar a lanterna:', err);
        }
    };

    const scanFile = async (file) => {
        if (!file) return;
        clearError();
        stop();

        if (containerEl) containerEl.classList.add('hidden');
        setStatus(i18n.analyzingPhoto || 'Analisando foto...');

        try {
            const warmup = Promise.resolve(prepareZXingModule({ fireImmediately: true }));
            const [{ canvas, ctx }] = await Promise.all([loadImageToCanvas(file, MAX_PHOTO_DIM), warmup]);

            const normalized = await decodeCanvas(canvas, ctx, {
                allowFullScan: true,
                maxNumberOfSymbols: 5,
            });

            if (!normalized) {
                showError(
                    i18n.fileScanFailed ||
                        'Nenhum código de barras foi encontrado na foto. Tente aproximar e melhorar a iluminação.'
                );
                return;
            }

            try {
                navigator.vibrate?.(60);
            } catch {
                // Ignore vibration errors
            }
            playFeedbackBeep();

            if (typeof onDetected === 'function') {
                onDetected(normalized);
            }
        } catch (err) {
            console.error('Erro ao ler código de barras da imagem:', err);
            showError(
                i18n.fileScanFailed ||
                    'Nenhum código de barras foi encontrado na foto. Tente aproximar e melhorar a iluminação.'
            );
        } finally {
            setStatus('');
            if (fileInputEl) {
                fileInputEl.value = '';
            }
        }
    };

    const bindLifecycle = () => {
        if (lifecycleBound) return;
        lifecycleBound = true;

        if (cameraSelectEl) {
            cameraSelectEl.addEventListener('change', () => {
                if (cameraSelectEl.value) {
                    start(cameraSelectEl.value);
                }
            });
        }

        if (torchBtnEl) {
            torchBtnEl.addEventListener('click', toggleTorch);
        }

        if (fileInputEl) {
            fileInputEl.addEventListener('change', () => {
                const file = fileInputEl.files?.[0];
                if (file) {
                    scanFile(file);
                }
            });
        }

        window.addEventListener('pagehide', () => {
            stop();
        });

        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                stop();
            }
        });
    };

    bindLifecycle();

    return {
        start,
        stop,
        scanFile,
        toggleTorch,
        clearError,
    };
}
