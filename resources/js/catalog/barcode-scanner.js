import {
    Html5Qrcode,
    Html5QrcodeSupportedFormats,
    Html5QrcodeScannerState,
} from 'html5-qrcode';

const SUPPORTED_FORMATS = [
    Html5QrcodeSupportedFormats.EAN_13,
    Html5QrcodeSupportedFormats.EAN_8,
    Html5QrcodeSupportedFormats.UPC_A,
    Html5QrcodeSupportedFormats.UPC_E,
    Html5QrcodeSupportedFormats.CODE_128,
];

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

function selectPreferredBackCamera(cameras) {
    if (!Array.isArray(cameras) || cameras.length === 0) {
        return null;
    }

    const backRegex = /back|rear|traseira|environment/i;
    const avoidRegex = /ultra|wide|macro|tele|depth/i;

    const backCameras = cameras.filter((cam) => backRegex.test(cam.label || ''));
    if (backCameras.length > 0) {
        const mainBack = backCameras.find((cam) => !avoidRegex.test(cam.label || ''));
        return (mainBack || backCameras[0]).id;
    }

    return cameras[cameras.length - 1].id;
}

/**
 * Create a resilient 1D barcode scanner controller for catalog creation.
 */
export function createBarcodeScanner({
    readerId,
    containerEl,
    startBtnEl,
    stopBtnEl,
    cameraSelectEl,
    cameraSelectWrapperEl,
    torchBtnEl,
    fileInputEl,
    errorBoxEl,
    errorTextEl,
    i18n = {},
    onDetected,
}) {
    let html5QrCode = null;
    let isProcessingScan = false;
    let isStarting = false;
    let isTorchOn = false;
    let torchFeature = null;
    let activeCameraId = null;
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

        if (name === 'NotAllowedError' || /permission|denied/i.test(msg)) {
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

    const ensureInstance = () => {
        if (!html5QrCode) {
            html5QrCode = new Html5Qrcode(readerId, {
                formatsToSupport: SUPPORTED_FORMATS,
                useBarCodeDetectorIfSupported: true,
                verbose: false,
            });
        }
        return html5QrCode;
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

    const configureCapabilities = async () => {
        torchFeature = null;
        isTorchOn = false;
        if (torchBtnEl) torchBtnEl.classList.add('hidden');

        if (!html5QrCode) return;

        try {
            await html5QrCode.applyVideoConstraints({
                advanced: [{ focusMode: 'continuous' }],
            });
        } catch {
            // Focus mode constraint not supported on all devices
        }

        try {
            const caps = html5QrCode.getRunningTrackCameraCapabilities?.();
            if (caps?.torchFeature && caps.torchFeature().isSupported?.()) {
                torchFeature = caps.torchFeature();
                if (torchBtnEl) {
                    torchBtnEl.classList.remove('hidden');
                    updateTorchButtonUI();
                }
                return;
            }

            const trackCaps = html5QrCode.getRunningTrackCapabilities?.();
            if (trackCaps?.torch && torchBtnEl) {
                torchFeature = {
                    apply: (enabled) =>
                        html5QrCode.applyVideoConstraints({
                            advanced: [{ torch: enabled }],
                        }),
                };
                torchBtnEl.classList.remove('hidden');
                updateTorchButtonUI();
            }
        } catch {
            // Torch not supported
        }
    };

    const populateCameras = async () => {
        if (!cameraSelectEl || !cameraSelectWrapperEl) return null;

        try {
            const cameras = await Html5Qrcode.getCameras();
            if (!Array.isArray(cameras) || cameras.length === 0) {
                cameraSelectWrapperEl.classList.add('hidden');
                return null;
            }

            cameraSelectEl.innerHTML = '';
            cameras.forEach((cam, idx) => {
                const option = document.createElement('option');
                option.value = cam.id;
                option.textContent = cam.label || `${i18n.cameraLabel || 'Câmera'} ${idx + 1}`;
                cameraSelectEl.appendChild(option);
            });

            const preferredId =
                activeCameraId && cameras.some((c) => c.id === activeCameraId)
                    ? activeCameraId
                    : selectPreferredBackCamera(cameras);

            if (preferredId) {
                cameraSelectEl.value = preferredId;
            }

            cameraSelectWrapperEl.classList.toggle('hidden', cameras.length <= 1);
            return preferredId;
        } catch {
            cameraSelectWrapperEl.classList.add('hidden');
            return null;
        }
    };

    const handleDecoded = async (decodedText) => {
        if (isProcessingScan) return;

        const normalized = normalizeIsbn(decodedText);
        if (!normalized) return;

        if (!isValidIsbn(normalized)) {
            const now = Date.now();
            if (normalized === lastCandidate && now - lastCandidateAt <= 1500) {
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

        await stop();
        if (typeof onDetected === 'function') {
            onDetected(normalized);
        }
        isProcessingScan = false;
    };

    const stop = async () => {
        isTorchOn = false;
        torchFeature = null;
        resetCandidate();
        setScanningUI(false);

        if (!html5QrCode) return;

        try {
            const state = html5QrCode.getState?.();
            if (
                state === Html5QrcodeScannerState.SCANNING ||
                state === Html5QrcodeScannerState.PAUSED
            ) {
                await html5QrCode.stop();
            }
        } catch {
            // Ignore stop errors if stream already ended
        }

        try {
            html5QrCode.clear();
        } catch {
            // Ignore clear errors
        }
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

        isStarting = true;
        isProcessingScan = false;
        resetCandidate();

        try {
            await stop();
            setScanningUI(true);

            const scanner = ensureInstance();
            const cameraId = explicitCameraId || (await populateCameras());
            activeCameraId = cameraId || null;

            const cameraSelector = cameraId
                ? { deviceId: { exact: cameraId } }
                : { facingMode: { ideal: 'environment' } };

            const config = {
                fps: 15,
                disableFlip: true,
                aspectRatio: 16 / 9,
                qrbox: (viewfinderWidth, viewfinderHeight) => ({
                    width: Math.max(120, Math.min(Math.floor(viewfinderWidth * 0.85), 360)),
                    height: Math.max(80, Math.min(Math.floor(viewfinderHeight * 0.42), 150)),
                }),
                videoConstraints: {
                    ...cameraSelector,
                    width: { ideal: 1280 },
                    height: { ideal: 720 },
                },
            };

            await scanner.start(cameraSelector, config, handleDecoded, () => {});
            await configureCapabilities();
        } catch (err) {
            console.error('Erro ao iniciar scanner:', err);
            showError(translateCameraError(err));
            await stop();
        } finally {
            isStarting = false;
        }
    };

    const toggleTorch = async () => {
        if (!torchFeature) return;
        const nextState = !isTorchOn;
        try {
            await torchFeature.apply(nextState);
            isTorchOn = nextState;
            updateTorchButtonUI();
        } catch (err) {
            console.warn('Não foi possível alternar a lanterna:', err);
        }
    };

    const scanFile = async (file) => {
        if (!file) return;
        clearError();
        await stop();

        try {
            const scanner = ensureInstance();
            const decodedText = await scanner.scanFile(file, false);
            const normalized = normalizeIsbn(decodedText);

            if (!normalized) {
                showError(i18n.fileScanFailed || 'Não foi possível identificar um código de barras válido nesta imagem.');
                return;
            }

            try {
                navigator.vibrate?.(60);
            } catch {
                // Ignore vibration errors
            }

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
            try {
                html5QrCode?.clear();
            } catch {
                // Ignore clear errors
            }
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
