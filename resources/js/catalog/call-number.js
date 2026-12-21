/**
 * Shared call number generator mirroring App\Services\CallNumberService.
 */
export function generateCallNumber(format, bookData = {}, customFieldValues = {}) {
    if (!Array.isArray(format) || format.length === 0) {
        return '';
    }

    const parts = [];
    let seenField = false;
    let hasFieldValue = false;

    for (const el of format) {
        if (!el || typeof el !== 'object') {
            continue;
        }

        const type = el.type || 'field';

        if (type === 'static') {
            const val = el.value !== undefined && el.value !== null ? String(el.value) : '';
            if (val !== '') {
                parts.push({ isStatic: true, val, isPrefix: !seenField });
            }
            continue;
        }

        if (type === 'field') {
            seenField = true;
            const source = el.source || 'standard';
            const key = el.key || '';
            let raw = '';

            if (source === 'standard') {
                raw = bookData[key] !== undefined && bookData[key] !== null ? String(bookData[key]) : '';
            } else if (source === 'custom') {
                raw = customFieldValues[key] !== undefined && customFieldValues[key] !== null
                    ? String(customFieldValues[key])
                    : '';
            }

            let clean = raw.normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
            if (clean === '') {
                continue;
            }

            const length = el.length ? parseInt(el.length, 10) : null;
            if (length && length > 0) {
                clean = clean.substring(0, length);
            }

            if (el.casing === 'upper') {
                clean = clean.toUpperCase();
            } else if (el.casing === 'original') {
                // Keep original casing
            } else {
                clean = clean.toLowerCase();
            }

            clean = clean.trim();
            if (clean !== '') {
                parts.push({ isStatic: false, val: clean });
                hasFieldValue = true;
            }
        }
    }

    if (seenField && !hasFieldValue) {
        return '';
    }

    let result = '';
    let lastWasStatic = false;

    for (const p of parts) {
        if (p.isStatic) {
            if (p.isPrefix) {
                if (!lastWasStatic) {
                    result += p.val;
                    lastWasStatic = true;
                }
            } else if (result !== '' && !lastWasStatic) {
                result += p.val;
                lastWasStatic = true;
            }
        } else {
            result += p.val;
            lastWasStatic = false;
        }
    }

    return result.replace(/[\s\-\/\.]+$/, '');
}
