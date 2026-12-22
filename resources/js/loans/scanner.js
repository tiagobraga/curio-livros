import { createBarcodeScanner, normalizeIsbn } from '../catalog/barcode-scanner';

function readConfig() {
    const el = document.getElementById('loan-scanner-config');
    if (!el) return {};
    try {
        return JSON.parse(el.textContent || '{}');
    } catch {
        return {};
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const startBtn = document.getElementById('loan-scan-btn');
    const stopBtn = document.getElementById('loan-stop-scan-btn');
    const containerEl = document.getElementById('loan-scanner-container');
    if (!startBtn || !containerEl) return;

    const config = readConfig();
    const i18n = config.i18n || {};

    const scanner = createBarcodeScanner({
        videoEl: document.getElementById('loan-scanner-video'),
        containerEl,
        startBtnEl: startBtn,
        stopBtnEl: stopBtn,
        cameraSelectEl: document.getElementById('loan-camera-select'),
        cameraSelectWrapperEl: document.getElementById('loan-camera-select-wrapper'),
        torchBtnEl: document.getElementById('loan-torch-btn'),
        fileInputEl: document.getElementById('loan-barcode-file-input'),
        errorBoxEl: document.getElementById('loan-scanner-error-box'),
        errorTextEl: document.getElementById('loan-scanner-error-text'),
        statusEl: document.getElementById('loan-scanner-status-text'),
        i18n,
        onDetected: (rawCode) => {
            const clean = normalizeIsbn(rawCode) || rawCode;
            if (typeof window.onLoanBarcodeDetected === 'function') {
                window.onLoanBarcodeDetected(clean);
                return;
            }
            const searchInput = document.getElementById('search');
            if (searchInput) {
                searchInput.value = clean;
                if (searchInput.form) {
                    searchInput.form.submit();
                }
            }
        },
    });

    startBtn.addEventListener('click', () => scanner.start());
    if (stopBtn) {
        stopBtn.addEventListener('click', () => scanner.stop());
    }
});
