import { generateCallNumber } from './catalog/call-number';
import {
    compressImageFile,
    attachImageCompressor,
    initImageCompressors,
} from './shared/image-compressor';

window.BiblioCallNumber = {
    generateCallNumber,
};

window.BiblioImageCompressor = {
    compressImageFile,
    attachImageCompressor,
    initImageCompressors,
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initImageCompressors());
} else {
    initImageCompressors();
}
