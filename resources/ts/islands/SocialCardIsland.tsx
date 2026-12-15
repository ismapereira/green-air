import React, { useEffect, useState } from 'react';
import { Download, Loader2, Share2, Smartphone, Square, X } from 'lucide-react';
import {
    renderSocialCardToDataUrl,
    type SocialCardFormat,
    type SocialCardPayload,
} from '../lib/socialCardCanvas';
import { emitToast } from '../lib/api';

interface SocialCardIslandProps {
    payload: SocialCardPayload;
    buttonLabel?: string;
}

/**
 * SocialCardIsland — Gerador Interativo de Card Compartilhável (Stories 9:16 e Feed 1:1)
 * Gera PNG de alta resolução 100% no navegador via HTML5 Canvas com QR Code real embutido.
 */
export default function SocialCardIsland({
    payload,
    buttonLabel = 'Card Social',
}: SocialCardIslandProps) {
    const [open, setOpen] = useState(false);
    const [format, setFormat] = useState<SocialCardFormat>('story');
    const [generating, setGenerating] = useState(false);
    const [previewUrl, setPreviewUrl] = useState<string | null>(null);
    const [imageBlob, setImageBlob] = useState<Blob | null>(null);
    const [error, setError] = useState<string | null>(null);

    useEffect(() => {
        if (!open) return;
        let cancelled = false;
        setGenerating(true);
        setError(null);

        renderSocialCardToDataUrl(payload, format)
            .then(({ dataUrl, blob }) => {
                if (!cancelled) {
                    setPreviewUrl(dataUrl);
                    setImageBlob(blob);
                }
            })
            .catch(() => {
                if (!cancelled) {
                    setError('Não foi possível renderizar o card neste navegador.');
                }
            })
            .finally(() => {
                if (!cancelled) setGenerating(false);
            });

        return () => {
            cancelled = true;
        };
    }, [open, format, payload]);

    const fileName = `green-air-${payload.kind}-${format === 'story' ? 'stories' : 'feed'}.png`;

    const handleDownload = () => {
        if (!previewUrl) return;
        const a = document.createElement('a');
        a.href = previewUrl;
        a.download = fileName;
        a.click();
        emitToast('success', 'Card social baixado em alta resolução!');
    };

    const handleNativeShare = async () => {
        if (!imageBlob || !('share' in navigator)) {
            handleDownload();
            return;
        }
        try {
            const file = new File([imageBlob], fileName, { type: 'image/png' });
            if (navigator.canShare && navigator.canShare({ files: [file] })) {
                await navigator.share({
                    title: `${payload.title} — Green Air`,
                    text: `Veja este registro no atlas aberto de árvores urbanas Green Air: ${payload.shareUrl}`,
                    files: [file],
                });
                return;
            }
            await navigator.share({
                title: `${payload.title} — Green Air`,
                url: payload.shareUrl,
            });
        } catch {
            // Usuário cancelou o menu nativo de compartilhamento
        }
    };

    return (
        <>
            <button
                type="button"
                onClick={() => setOpen(true)}
                className="inline-flex items-center gap-1.5 rounded-xl border border-terracotta-200 bg-terracotta-50 px-3.5 py-2 text-xs font-semibold text-terracotta-700 transition-colors hover:bg-terracotta-100"
            >
                <Share2 className="h-3.5 w-3.5" />
                {buttonLabel}
            </button>

            {open && (
                <div
                    role="dialog"
                    aria-modal="true"
                    aria-label="Gerador de Card Social Green Air"
                    className="fixed inset-0 z-[1200] flex items-center justify-center bg-ink-950/80 p-4 backdrop-blur-sm"
                    onClick={() => setOpen(false)}
                >
                    <div
                        className="animate-fade-up flex max-h-[92vh] w-full max-w-xl flex-col overflow-hidden rounded-3xl border border-stone-line bg-surface shadow-2xl"
                        onClick={(e) => e.stopPropagation()}
                    >
                        {/* Topo */}
                        <div className="flex items-center justify-between border-b border-stone-line px-6 py-4">
                            <div>
                                <h2 className="font-display text-lg font-semibold text-ink-950">
                                    Card Compartilhável Social
                                </h2>
                                <p className="text-xs text-ink-500">
                                    Pronto para Instagram Stories, WhatsApp Status ou Feed
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setOpen(false)}
                                aria-label="Fechar gerador de card"
                                className="flex h-8 w-8 items-center justify-center rounded-lg border border-stone-line text-ink-600 hover:bg-linen"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>

                        {/* Seletor de Formato */}
                        <div className="flex items-center justify-center gap-2 border-b border-stone-line bg-canvas px-6 py-3">
                            <button
                                type="button"
                                onClick={() => setFormat('story')}
                                className={`inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-semibold transition-colors ${
                                    format === 'story'
                                        ? 'bg-canopy-900 text-canvas'
                                        : 'border border-stone-line bg-surface text-ink-700 hover:bg-linen'
                                }`}
                            >
                                <Smartphone className="h-3.5 w-3.5" />
                                Stories / Status (9:16)
                            </button>
                            <button
                                type="button"
                                onClick={() => setFormat('square')}
                                className={`inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-semibold transition-colors ${
                                    format === 'square'
                                        ? 'bg-canopy-900 text-canvas'
                                        : 'border border-stone-line bg-surface text-ink-700 hover:bg-linen'
                                }`}
                            >
                                <Square className="h-3.5 w-3.5" />
                                Post Quadrado (1:1)
                            </button>
                        </div>

                        {/* Preview */}
                        <div className="flex flex-1 items-center justify-center overflow-y-auto bg-linen/70 p-6">
                            {generating ? (
                                <div className="flex flex-col items-center gap-3 py-12 text-xs font-semibold text-ink-500">
                                    <Loader2 className="h-6 w-6 animate-spin text-canopy-700" />
                                    Renderizando arte editorial em alta resolução...
                                </div>
                            ) : error ? (
                                <p className="text-xs font-semibold text-status-risk">{error}</p>
                            ) : previewUrl ? (
                                <img
                                    src={previewUrl}
                                    alt="Pré-visualização do card social"
                                    className="max-h-[52vh] w-auto rounded-2xl border border-stone-line shadow-lg"
                                />
                            ) : null}
                        </div>

                        {/* Rodapé com Ações */}
                        <div className="flex flex-wrap items-center justify-end gap-2.5 border-t border-stone-line bg-surface px-6 py-4">
                            {typeof navigator !== 'undefined' && 'share' in navigator && (
                                <button
                                    type="button"
                                    onClick={handleNativeShare}
                                    disabled={generating || !previewUrl}
                                    className="inline-flex items-center gap-1.5 rounded-xl border border-stone-line bg-canvas px-4 py-2.5 text-xs font-semibold text-ink-800 hover:bg-linen disabled:opacity-50"
                                >
                                    <Share2 className="h-3.5 w-3.5" />
                                    Compartilhar
                                </button>
                            )}
                            <button
                                type="button"
                                onClick={handleDownload}
                                disabled={generating || !previewUrl}
                                className="inline-flex items-center gap-1.5 rounded-xl bg-canopy-900 px-5 py-2.5 text-xs font-semibold text-canvas hover:bg-canopy-800 disabled:opacity-50"
                            >
                                <Download className="h-3.5 w-3.5" />
                                Baixar PNG (1080px)
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </>
    );
}
