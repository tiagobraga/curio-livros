import QRCode from 'qrcode';

function wrapText(ctx, text, maxWidth, maxLines) {
    const words = String(text || '').trim().split(/\s+/).filter(Boolean);
    if (words.length === 0) return [];
    const lines = [];
    let current = '';

    for (const word of words) {
        const test = current ? `${current} ${word}` : word;
        if (ctx.measureText(test).width > maxWidth && current) {
            lines.push(current);
            current = word;
            if (lines.length === maxLines - 1) break;
        } else {
            current = test;
        }
    }

    const usedWords = lines.join(' ').split(/\s+/).filter(Boolean).length;
    const remaining = words.slice(usedWords).join(' ');
    if (remaining) {
        let last = remaining;
        while (ctx.measureText(last).width > maxWidth && last.length > 3) {
            last = last.slice(0, -2).trimEnd() + '…';
        }
        lines.push(last);
    }

    return lines;
}

function drawRoundedRect(ctx, x, y, w, h, r) {
    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.lineTo(x + w - r, y);
    ctx.quadraticCurveTo(x + w, y, x + w, y + r);
    ctx.lineTo(x + w, y + h - r);
    ctx.quadraticCurveTo(x + w, y + h, x + w - r, y + h);
    ctx.lineTo(x + r, y + h);
    ctx.quadraticCurveTo(x, y + h, x, y + h - r);
    ctx.lineTo(x, y + r);
    ctx.quadraticCurveTo(x, y, x + r, y);
    ctx.closePath();
}

function loadImageSafe(url) {
    return new Promise((resolve) => {
        if (!url) return resolve(null);
        const img = new Image();
        img.crossOrigin = 'anonymous';
        const timer = setTimeout(() => resolve(null), 4000);
        img.onload = () => {
            clearTimeout(timer);
            resolve(img);
        };
        img.onerror = () => {
            clearTimeout(timer);
            resolve(null);
        };
        img.src = url;
    });
}

async function renderQr(canvasEl, url) {
    if (!canvasEl || !url) return null;
    await QRCode.toCanvas(canvasEl, url, {
        width: 256,
        margin: 2,
        color: {
            dark: '#1E4D2B',
            light: '#FFFFFF',
        },
    });
    return canvasEl.toDataURL('image/png');
}

function downloadDataUrl(dataUrl, filename) {
    const a = document.createElement('a');
    a.href = dataUrl;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    a.remove();
}

function downloadQr(canvasEl, filename = 'biblio-qrcode.png') {
    if (!canvasEl) return;
    downloadDataUrl(canvasEl.toDataURL('image/png'), filename);
}

async function renderStoryCard(canvasEl, payload = {}) {
    if (!canvasEl) return;
    const width = 1080;
    const height = 1350;
    canvasEl.width = width;
    canvasEl.height = height;

    const ctx = canvasEl.getContext('2d');
    if (!ctx) return;

    const title = (payload.title || 'Biblió').trim();
    const author = (payload.author || '').trim();
    const libraryName = (payload.libraryName || 'Biblió').trim();
    const review = (payload.review || '').trim();
    const rating = Math.max(0, Math.min(5, parseInt(payload.rating || '0', 10) || 0));
    const url = (payload.url || '').trim();

    // Cream background
    ctx.fillStyle = '#F7F5F0';
    ctx.fillRect(0, 0, width, height);

    // Top green band
    ctx.fillStyle = '#1E4D2B';
    ctx.fillRect(0, 0, width, 150);
    ctx.fillStyle = '#FFFFFF';
    ctx.font = 'bold 42px sans-serif';
    ctx.textAlign = 'left';
    ctx.fillText('BIBLIÓ', 72, 92);
    ctx.fillStyle = '#A7F3D0';
    ctx.font = '500 28px sans-serif';
    ctx.textAlign = 'right';
    ctx.fillText(libraryName.slice(0, 34), width - 72, 90);

    // White inner card
    ctx.fillStyle = '#FFFFFF';
    ctx.strokeStyle = '#E0DDD8';
    ctx.lineWidth = 3;
    drawRoundedRect(ctx, 64, 200, width - 128, 860, 42);
    ctx.fill();
    ctx.stroke();

    // Cover area (left centered top)
    const coverX = 120;
    const coverY = 260;
    const coverW = 300;
    const coverH = 440;
    const coverImg = await loadImageSafe(payload.coverUrl);

    ctx.save();
    drawRoundedRect(ctx, coverX, coverY, coverW, coverH, 24);
    ctx.clip();
    if (coverImg) {
        try {
            const scale = Math.max(coverW / coverImg.width, coverH / coverImg.height);
            const dw = coverImg.width * scale;
            const dh = coverImg.height * scale;
            ctx.drawImage(coverImg, coverX + (coverW - dw) / 2, coverY + (coverH - dh) / 2, dw, dh);
        } catch {
            ctx.fillStyle = '#1E4D2B';
            ctx.fillRect(coverX, coverY, coverW, coverH);
        }
    } else {
        ctx.fillStyle = '#1E4D2B';
        ctx.fillRect(coverX, coverY, coverW, coverH);
        ctx.fillStyle = '#A7F3D0';
        ctx.font = 'bold 30px sans-serif';
        ctx.textAlign = 'center';
        const initials = wrapText(ctx, title, coverW - 48, 4);
        initials.forEach((line, idx) => {
            ctx.fillText(line, coverX + coverW / 2, coverY + 180 + idx * 40);
        });
    }
    ctx.restore();

    // Text column beside cover
    const textX = 468;
    const textMaxW = width - textX - 110;
    ctx.textAlign = 'left';

    ctx.fillStyle = '#1C1C1C';
    ctx.font = 'bold 46px sans-serif';
    const titleLines = wrapText(ctx, title, textMaxW, 4);
    let cursorY = 315;
    titleLines.forEach((line) => {
        ctx.fillText(line, textX, cursorY);
        cursorY += 56;
    });

    if (author && author !== 'Autor desconhecido') {
        cursorY += 12;
        ctx.fillStyle = '#6B675E';
        ctx.font = '500 32px sans-serif';
        const authorLines = wrapText(ctx, author, textMaxW, 2);
        authorLines.forEach((line) => {
            ctx.fillText(line, textX, cursorY);
            cursorY += 42;
        });
    }

    if (rating > 0) {
        cursorY += 28;
        ctx.font = 'bold 42px sans-serif';
        ctx.fillStyle = '#D97706';
        ctx.fillText('★'.repeat(rating) + '☆'.repeat(5 - rating), textX, cursorY);
    }

    // Review quote below cover
    const quoteY = 760;
    if (review) {
        ctx.fillStyle = '#F7F5F0';
        drawRoundedRect(ctx, 112, quoteY, width - 224, 240, 28);
        ctx.fill();
        ctx.fillStyle = '#2C2C2C';
        ctx.font = 'italic 32px sans-serif';
        const quoteLines = wrapText(ctx, `“${review}”`, width - 300, 4);
        quoteLines.forEach((line, idx) => {
            ctx.fillText(line, 150, quoteY + 68 + idx * 44);
        });
    } else {
        ctx.fillStyle = '#6B675E';
        ctx.font = '500 32px sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText('Disponível para leitura e compartilhamento no Biblió', width / 2, quoteY + 110);
        ctx.textAlign = 'left';
    }

    // Footer with URL + QR code
    ctx.fillStyle = '#1E4D2B';
    ctx.font = 'bold 30px sans-serif';
    ctx.textAlign = 'left';
    ctx.fillText('Acesse a obra e confira detalhes:', 72, 1165);
    ctx.fillStyle = '#2C2C2C';
    ctx.font = '500 28px monospace';
    ctx.fillText(url.replace(/^https?:\/\//, '').slice(0, 44), 72, 1218);

    if (url) {
        const qrCanvas = document.createElement('canvas');
        await QRCode.toCanvas(qrCanvas, url, {
            width: 190,
            margin: 1,
            color: { dark: '#1E4D2B', light: '#FFFFFF' },
        });
        ctx.fillStyle = '#FFFFFF';
        drawRoundedRect(ctx, width - 278, 1094, 214, 214, 20);
        ctx.fill();
        ctx.drawImage(qrCanvas, width - 266, 1106, 190, 190);
    }
}

async function shareOrDownloadStoryCard(canvasEl, filename = 'biblio-leitura.png', title = 'Biblió') {
    if (!canvasEl) return;
    const dataUrl = canvasEl.toDataURL('image/png');

    if (typeof navigator.share === 'function' && typeof canvasEl.toBlob === 'function') {
        const blob = await new Promise((resolve) => canvasEl.toBlob(resolve, 'image/png'));
        if (blob) {
            const file = new File([blob], filename, { type: 'image/png' });
            if (typeof navigator.canShare === 'function' && navigator.canShare({ files: [file] })) {
                try {
                    await navigator.share({ files: [file], title });
                    return;
                } catch (err) {
                    if (err && err.name === 'AbortError') return;
                }
            }
        }
    }

    downloadDataUrl(dataUrl, filename);
}

window.BiblioShareExtras = {
    renderQr,
    downloadQr,
    renderStoryCard,
    shareOrDownloadStoryCard,
};
