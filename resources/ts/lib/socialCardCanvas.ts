import QRCode from 'qrcode';

export type SocialCardFormat = 'story' | 'square';

export interface SocialCardPayload {
    kind: 'tree' | 'guardian';
    title: string;
    subtitle?: string | null;
    badgeText: string;
    badgeColor?: string;
    code?: string | null;
    photoUrl?: string | null;
    shareUrl: string;
    locationOrMeta?: string | null;
    metrics: Array<{ label: string; value: string }>;
}

/**
 * Carrega uma imagem HTML com degradação silenciosa caso falhe ou seja SVG placeholder
 */
function loadImage(src: string): Promise<HTMLImageElement | null> {
    return new Promise((resolve) => {
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = () => resolve(img);
        img.onerror = () => resolve(null);
        img.src = src;
    });
}

/**
 * Desenha um retângulo com cantos arredondados
 */
function roundRectPath(
    ctx: CanvasRenderingContext2D,
    x: number,
    y: number,
    w: number,
    h: number,
    r: number
) {
    const radius = Math.min(r, w / 2, h / 2);
    ctx.beginPath();
    ctx.moveTo(x + radius, y);
    ctx.arcTo(x + w, y, x + w, y + h, radius);
    ctx.arcTo(x + w, y + h, x, y + h, radius);
    ctx.arcTo(x, y + h, x, y, radius);
    ctx.arcTo(x, y, x + w, y, radius);
    ctx.closePath();
}

/**
 * Desenha imagem em modo object-fit: cover dentro de uma moldura arredondada
 */
function drawCoverImage(
    ctx: CanvasRenderingContext2D,
    img: HTMLImageElement,
    x: number,
    y: number,
    w: number,
    h: number,
    radius: number
) {
    ctx.save();
    roundRectPath(ctx, x, y, w, h, radius);
    ctx.clip();

    const imgRatio = img.width / img.height;
    const boxRatio = w / h;
    let drawW = w;
    let drawH = h;
    let offsetX = x;
    let offsetY = y;

    if (imgRatio > boxRatio) {
        drawW = h * imgRatio;
        offsetX = x - (drawW - w) / 2;
    } else {
        drawH = w / imgRatio;
        offsetY = y - (drawH - h) / 2;
    }

    ctx.drawImage(img, offsetX, offsetY, drawW, drawH);
    ctx.restore();
}

/**
 * Quebra texto longo em múltiplas linhas respeitando largura máxima
 */
function wrapText(
    ctx: CanvasRenderingContext2D,
    text: string,
    maxWidth: number,
    maxLines: number
): string[] {
    const words = text.trim().split(/\s+/);
    const lines: string[] = [];
    let current = '';

    for (const word of words) {
        const candidate = current ? `${current} ${word}` : word;
        if (ctx.measureText(candidate).width <= maxWidth) {
            current = candidate;
        } else {
            if (current) lines.push(current);
            current = word;
            if (lines.length === maxLines - 1) break;
        }
    }
    if (current && lines.length < maxLines) {
        lines.push(current);
    }
    return lines;
}

/**
 * Renderiza um Card Editorial Botânico de alta resolução em HTML5 Canvas (100% client-side)
 * Suporta Stories/Status 9:16 (1080x1920) e Feed Quadrado 1:1 (1080x1080)
 */
export async function renderSocialCardToDataUrl(
    payload: SocialCardPayload,
    format: SocialCardFormat
): Promise<{ dataUrl: string; blob: Blob | null }> {
    const width = 1080;
    const height = format === 'story' ? 1920 : 1080;

    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    const ctx = canvas.getContext('2d');
    if (!ctx) {
        throw new Error('Contexto Canvas 2D indisponível neste navegador.');
    }

    // 1. Fundo Editorial Floresta Profunda + grade sutil de herbário
    const bgGrad = ctx.createLinearGradient(0, 0, width, height);
    bgGrad.addColorStop(0, '#0D2419');
    bgGrad.addColorStop(0.55, '#143627');
    bgGrad.addColorStop(1, '#091811');
    ctx.fillStyle = bgGrad;
    ctx.fillRect(0, 0, width, height);

    ctx.strokeStyle = 'rgba(238, 246, 241, 0.045)';
    ctx.lineWidth = 1;
    for (let gx = 0; gx <= width; gx += 60) {
        ctx.beginPath();
        ctx.moveTo(gx, 0);
        ctx.lineTo(gx, height);
        ctx.stroke();
    }
    for (let gy = 0; gy <= height; gy += 60) {
        ctx.beginPath();
        ctx.moveTo(0, gy);
        ctx.lineTo(width, gy);
        ctx.stroke();
    }

    // 2. Cartão interno principal (papel herbário quente ou verde noturno)
    const pad = 64;
    const cardX = pad;
    const cardY = format === 'story' ? 120 : 56;
    const cardW = width - pad * 2;
    const cardH = height - cardY * 2;

    ctx.save();
    ctx.shadowColor = 'rgba(0, 0, 0, 0.35)';
    ctx.shadowBlur = 40;
    ctx.shadowOffsetY = 18;
    roundRectPath(ctx, cardX, cardY, cardW, cardH, 40);
    ctx.fillStyle = '#F9F8F4';
    ctx.fill();
    ctx.restore();

    // Borda fina editorial
    roundRectPath(ctx, cardX, cardY, cardW, cardH, 40);
    ctx.strokeStyle = '#E5E1D8';
    ctx.lineWidth = 2;
    ctx.stroke();

    const innerX = cardX + 52;
    const innerW = cardW - 104;
    let cursorY = cardY + 56;

    // 3. Cabeçalho da Marca Green Air + Código
    ctx.fillStyle = '#143627';
    ctx.font = '700 26px "Plus Jakarta Sans", system-ui, sans-serif';
    ctx.fillText('GREEN AIR', innerX, cursorY + 20);

    ctx.fillStyle = '#636F68';
    ctx.font = '600 18px "JetBrains Mono", monospace';
    ctx.fillText('ATLAS COLABORATIVO DE ÁRVORES URBANAS', innerX, cursorY + 48);

    if (payload.code) {
        ctx.fillStyle = '#143627';
        ctx.font = '700 22px "JetBrains Mono", monospace';
        const codeW = ctx.measureText(payload.code).width;
        roundRectPath(ctx, innerX + innerW - codeW - 32, cursorY - 2, codeW + 32, 44, 12);
        ctx.fillStyle = '#EEF6F1';
        ctx.fill();
        ctx.fillStyle = '#143627';
        ctx.fillText(payload.code, innerX + innerW - codeW - 16, cursorY + 27);
    }

    cursorY += 78;

    // 4. Foto Principal (ou Emblema de Guardião)
    const [photoImg, qrDataUrl] = await Promise.all([
        payload.photoUrl ? loadImage(payload.photoUrl) : Promise.resolve(null),
        QRCode.toDataURL(payload.shareUrl, {
            width: 240,
            margin: 1,
            color: { dark: '#143627', light: '#FFFFFF' },
        }).catch(() => null),
    ]);

    if (payload.kind === 'tree') {
        const photoH = format === 'story' ? 680 : 350;
        if (photoImg) {
            drawCoverImage(ctx, photoImg, innerX, cursorY, innerW, photoH, 28);
        } else {
            roundRectPath(ctx, innerX, cursorY, innerW, photoH, 28);
            ctx.fillStyle = '#E5ECE7';
            ctx.fill();
            ctx.fillStyle = '#4A554E';
            ctx.font = '600 26px "Plus Jakarta Sans", sans-serif';
            ctx.fillText('Espécime catalogado no Green Air', innerX + 40, cursorY + photoH / 2);
        }

        // Pílula de status sobre o canto da foto
        const badgeLabel = payload.badgeText.toUpperCase();
        ctx.font = '700 20px "Plus Jakarta Sans", sans-serif';
        const bw = ctx.measureText(badgeLabel).width + 44;
        roundRectPath(ctx, innerX + 24, cursorY + 24, bw, 46, 23);
        ctx.fillStyle = payload.badgeColor || '#1E7F4E';
        ctx.fill();
        ctx.fillStyle = '#FFFFFF';
        ctx.fillText(badgeLabel, innerX + 46, cursorY + 54);

        cursorY += photoH + 44;
    } else {
        // Layout Guardião: bloco de destaque com avatar circular
        const bannerH = format === 'story' ? 320 : 210;
        roundRectPath(ctx, innerX, cursorY, innerW, bannerH, 28);
        ctx.fillStyle = '#143627';
        ctx.fill();

        const avatarSize = format === 'story' ? 168 : 132;
        const avatarX = innerX + 40;
        const avatarY = cursorY + (bannerH - avatarSize) / 2;

        if (photoImg) {
            drawCoverImage(ctx, photoImg, avatarX, avatarY, avatarSize, avatarSize, avatarSize / 2);
        } else {
            roundRectPath(ctx, avatarX, avatarY, avatarSize, avatarSize, avatarSize / 2);
            ctx.fillStyle = '#2B7D54';
            ctx.fill();
            ctx.fillStyle = '#F9F8F4';
            ctx.font = '700 54px Georgia, serif';
            const initials = payload.title.slice(0, 2).toUpperCase();
            const iw = ctx.measureText(initials).width;
            ctx.fillText(initials, avatarX + (avatarSize - iw) / 2, avatarY + avatarSize / 2 + 18);
        }

        const textX = avatarX + avatarSize + 36;
        ctx.fillStyle = '#B0D6BF';
        ctx.font = '700 20px "JetBrains Mono", monospace';
        ctx.fillText(payload.badgeText.toUpperCase(), textX, avatarY + 46);

        ctx.fillStyle = '#FFFFFF';
        ctx.font = '700 44px Georgia, serif';
        const gLines = wrapText(ctx, payload.title, innerW - avatarSize - 104, 2);
        gLines.forEach((line, i) => {
            ctx.fillText(line, textX, avatarY + 100 + i * 50);
        });

        cursorY += bannerH + 40;
    }

    // 5. Título & Subtítulo (para árvore) ou frase de impacto (para guardião)
    if (payload.kind === 'tree') {
        ctx.fillStyle = '#151A17';
        ctx.font = format === 'story' ? '700 54px Georgia, serif' : '700 44px Georgia, serif';
        const titleLines = wrapText(ctx, payload.title, innerW, 2);
        titleLines.forEach((line) => {
            ctx.fillText(line, innerX, cursorY);
            cursorY += format === 'story' ? 62 : 50;
        });

        if (payload.subtitle) {
            ctx.fillStyle = '#4A554E';
            ctx.font = 'italic 30px Georgia, serif';
            ctx.fillText(payload.subtitle, innerX, cursorY + 4);
            cursorY += 48;
        }
    } else if (payload.subtitle) {
        ctx.fillStyle = '#36403A';
        ctx.font = '600 28px "Plus Jakarta Sans", sans-serif';
        const subLines = wrapText(ctx, payload.subtitle, innerW, 2);
        subLines.forEach((line) => {
            ctx.fillText(line, innerX, cursorY + 10);
            cursorY += 40;
        });
        cursorY += 16;
    }

    if (payload.locationOrMeta) {
        ctx.fillStyle = '#636F68';
        ctx.font = '500 22px "Plus Jakarta Sans", sans-serif';
        const locLines = wrapText(ctx, payload.locationOrMeta, innerW, 2);
        locLines.forEach((line) => {
            ctx.fillText(line, innerX, cursorY + 8);
            cursorY += 32;
        });
    }

    cursorY += 26;

    // 6. Grade de Métricas Ecológicas
    const metrics = payload.metrics.slice(0, 3);
    if (metrics.length > 0) {
        const gap = 20;
        const boxW = (innerW - gap * (metrics.length - 1)) / metrics.length;
        const boxH = format === 'story' ? 148 : 112;

        metrics.forEach((m, idx) => {
            const bx = innerX + idx * (boxW + gap);
            roundRectPath(ctx, bx, cursorY, boxW, boxH, 20);
            ctx.fillStyle = '#FFFFFF';
            ctx.fill();
            ctx.strokeStyle = '#E5E1D8';
            ctx.lineWidth = 2;
            ctx.stroke();

            ctx.fillStyle = '#7F8B84';
            ctx.font = '700 17px "Plus Jakarta Sans", sans-serif';
            ctx.fillText(m.label.toUpperCase(), bx + 22, cursorY + 38);

            ctx.fillStyle = '#143627';
            ctx.font = format === 'story' ? '700 34px "JetBrains Mono", monospace' : '700 28px "JetBrains Mono", monospace';
            ctx.fillText(m.value, bx + 22, cursorY + (format === 'story' ? 98 : 82));
        });
    }

    // 7. Rodapé com QR Code Escaneável
    const qrSize = format === 'story' ? 176 : 128;
    const footerY = cardY + cardH - qrSize - 44;

    ctx.strokeStyle = '#E5E1D8';
    ctx.lineWidth = 2;
    ctx.beginPath();
    ctx.moveTo(innerX, footerY - 24);
    ctx.lineTo(innerX + innerW, footerY - 24);
    ctx.stroke();

    if (qrDataUrl) {
        const qrImg = await loadImage(qrDataUrl);
        if (qrImg) {
            roundRectPath(ctx, innerX, footerY, qrSize, qrSize, 18);
            ctx.fillStyle = '#FFFFFF';
            ctx.fill();
            ctx.strokeStyle = '#E5E1D8';
            ctx.stroke();
            ctx.drawImage(qrImg, innerX + 10, footerY + 10, qrSize - 20, qrSize - 20);
        }
    }

    const ctaX = innerX + qrSize + 30;
    ctx.fillStyle = '#143627';
    ctx.font = '700 26px "Plus Jakarta Sans", sans-serif';
    ctx.fillText('Aponte a câmera para explorar no mapa', ctaX, footerY + 46);

    ctx.fillStyle = '#4A554E';
    ctx.font = '500 20px "Plus Jakarta Sans", sans-serif';
    ctx.fillText('Dados abertos de arborização urbana · Green Air', ctaX, footerY + 84);

    ctx.fillStyle = '#C26D3A';
    ctx.font = '600 18px "JetBrains Mono", monospace';
    const shortUrl = payload.shareUrl.replace(/^https?:\/\//, '').slice(0, 48);
    ctx.fillText(shortUrl, ctaX, footerY + 120);

    const dataUrl = canvas.toDataURL('image/png');
    const blob = await new Promise<Blob | null>((resolve) =>
        canvas.toBlob((b) => resolve(b), 'image/png')
    );

    return { dataUrl, blob };
}
