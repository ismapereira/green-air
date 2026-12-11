import React, { useCallback, useRef, useState } from 'react';
import { Expand, MoveHorizontal, SlidersHorizontal } from 'lucide-react';

export interface ComparisonPhotoItem {
    url: string;
    dateLabel: string;
    caption: string;
}

interface BeforeAfterSliderProps {
    photos: ComparisonPhotoItem[];
    speciesName: string;
    onOpenLightbox?: (url: string) => void;
}

/**
 * BeforeAfterSlider — Comparador fotográfico interativo "Antes & Depois"
 * Permite arrastar a divisória (mouse, toque ou teclado) para avaliar evolução da copa,
 * recuperação após poda ou mudanças fitossanitárias ao longo do tempo.
 */
export default function BeforeAfterSlider({
    photos,
    speciesName,
    onOpenLightbox,
}: BeforeAfterSliderProps) {
    const stageRef = useRef<HTMLDivElement>(null);

    // Por padrão compara o registro mais antigo (índice 0) com o mais recente (último índice)
    const [beforeIdx, setBeforeIdx] = useState(0);
    const [afterIdx, setAfterIdx] = useState(Math.max(0, photos.length - 1));
    const [sliderPos, setSliderPos] = useState(50);
    const [isDragging, setIsDragging] = useState(false);

    // Converte a coordenada horizontal do ponteiro em porcentagem [0..100]
    const updatePositionFromClientX = useCallback((clientX: number) => {
        const stage = stageRef.current;
        if (!stage) return;
        const rect = stage.getBoundingClientRect();
        if (rect.width <= 0) return;
        const raw = ((clientX - rect.left) / rect.width) * 100;
        const clamped = Math.max(0, Math.min(100, Math.round(raw * 10) / 10));
        setSliderPos(clamped);
    }, []);

    if (photos.length < 2) {
        return null;
    }

    const safeBeforeIdx = Math.min(beforeIdx, photos.length - 1);
    const safeAfterIdx = Math.min(afterIdx, photos.length - 1);
    const beforePhoto = photos[safeBeforeIdx];
    const afterPhoto = photos[safeAfterIdx];

    const handlePointerDown = (e: React.PointerEvent<HTMLDivElement>) => {
        // Ignora cliques originados nos botões de ampliar nos cantos
        if ((e.target as HTMLElement).closest('button')) return;
        e.currentTarget.setPointerCapture(e.pointerId);
        setIsDragging(true);
        updatePositionFromClientX(e.clientX);
    };

    const handlePointerMove = (e: React.PointerEvent<HTMLDivElement>) => {
        if (!isDragging) return;
        updatePositionFromClientX(e.clientX);
    };

    const handlePointerUp = (e: React.PointerEvent<HTMLDivElement>) => {
        if (isDragging) {
            setIsDragging(false);
            if (e.currentTarget.hasPointerCapture(e.pointerId)) {
                e.currentTarget.releasePointerCapture(e.pointerId);
            }
        }
    };

    const handleKeyDown = (e: React.KeyboardEvent<HTMLDivElement>) => {
        if (e.key === 'ArrowLeft') {
            e.preventDefault();
            setSliderPos((p) => Math.max(0, Math.round(p - 5)));
        } else if (e.key === 'ArrowRight') {
            e.preventDefault();
            setSliderPos((p) => Math.min(100, Math.round(p + 5)));
        } else if (e.key === 'Home') {
            e.preventDefault();
            setSliderPos(0);
        } else if (e.key === 'End') {
            e.preventDefault();
            setSliderPos(100);
        }
    };

    return (
        <div className="plate-card overflow-hidden rounded-2xl">
            {/* Cabeçalho Editorial */}
            <div className="flex flex-wrap items-center justify-between gap-3 border-b border-stone-line px-6 py-4">
                <div>
                    <h2 className="flex items-center gap-2 font-display text-lg font-semibold text-ink-950">
                        <SlidersHorizontal className="h-5 w-5 text-canopy-700" />
                        Comparador Antes &amp; Depois
                    </h2>
                    <p className="mt-0.5 text-xs text-ink-500">
                        Arraste a divisória para comparar o crescimento da copa, podas ou recuperação fitossanitária
                    </p>
                </div>
                <span className="rounded-full border border-canopy-200 bg-canopy-50 px-2.5 py-1 font-mono text-[11px] font-semibold text-canopy-900">
                    {photos.length} fotos históricas
                </span>
            </div>

            {/* Seletores de Datas (quando existem 3 ou mais fotografias históricas) */}
            {photos.length > 2 && (
                <div className="grid grid-cols-1 gap-3 border-b border-stone-line bg-canvas/70 px-6 py-3 sm:grid-cols-2">
                    <label className="flex items-center gap-2 text-xs">
                        <span className="shrink-0 font-bold uppercase tracking-wider text-ink-500">
                            Antes:
                        </span>
                        <select
                            value={safeBeforeIdx}
                            onChange={(e) => setBeforeIdx(Number(e.target.value))}
                            className="w-full rounded-lg border border-stone-line bg-surface px-2.5 py-1.5 text-xs font-medium text-ink-900 focus:border-canopy-600 focus:outline-none"
                        >
                            {photos.map((photo, idx) => (
                                <option key={`before-${idx}`} value={idx}>
                                    {photo.dateLabel} — {photo.caption}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label className="flex items-center gap-2 text-xs">
                        <span className="shrink-0 font-bold uppercase tracking-wider text-canopy-800">
                            Depois:
                        </span>
                        <select
                            value={safeAfterIdx}
                            onChange={(e) => setAfterIdx(Number(e.target.value))}
                            className="w-full rounded-lg border border-stone-line bg-surface px-2.5 py-1.5 text-xs font-medium text-ink-900 focus:border-canopy-600 focus:outline-none"
                        >
                            {photos.map((photo, idx) => (
                                <option key={`after-${idx}`} value={idx}>
                                    {photo.dateLabel} — {photo.caption}
                                </option>
                            ))}
                        </select>
                    </label>
                </div>
            )}

            {/* Palco Interativo de Comparação */}
            <div
                ref={stageRef}
                onPointerDown={handlePointerDown}
                onPointerMove={handlePointerMove}
                onPointerUp={handlePointerUp}
                onPointerCancel={handlePointerUp}
                className={`relative aspect-[16/10] w-full select-none overflow-hidden bg-ink-950 touch-none ${
                    isDragging ? 'cursor-grabbing' : 'cursor-ew-resize'
                }`}
            >
                {/* Camada Base: Foto "Depois" (lado direito) */}
                <img
                    src={afterPhoto.url}
                    alt={`${speciesName} — Depois (${afterPhoto.dateLabel})`}
                    draggable={false}
                    className="pointer-events-none absolute inset-0 h-full w-full object-cover"
                />

                {/* Camada Sobreposta Recortada: Foto "Antes" (lado esquerdo) */}
                <img
                    src={beforePhoto.url}
                    alt={`${speciesName} — Antes (${beforePhoto.dateLabel})`}
                    draggable={false}
                    style={{ clipPath: `inset(0 ${100 - sliderPos}% 0 0)` }}
                    className="pointer-events-none absolute inset-0 h-full w-full object-cover"
                />

                {/* Selo Superior Esquerdo — Antes */}
                <div className="absolute left-3 top-3 z-10 flex items-center gap-1.5 rounded-full bg-ink-950/75 px-3 py-1 text-[11px] font-semibold text-canvas shadow backdrop-blur-sm">
                    <span className="uppercase tracking-wider text-amber-300">Antes</span>
                    <span className="font-mono text-canvas/90">{beforePhoto.dateLabel}</span>
                    {onOpenLightbox && (
                        <button
                            type="button"
                            onClick={() => onOpenLightbox(beforePhoto.url)}
                            title="Ampliar foto anterior"
                            className="ml-1 rounded-full p-0.5 text-canvas/80 hover:bg-white/20 hover:text-white"
                        >
                            <Expand className="h-3 w-3" />
                        </button>
                    )}
                </div>

                {/* Selo Superior Direito — Depois */}
                <div className="absolute right-3 top-3 z-10 flex items-center gap-1.5 rounded-full bg-canopy-950/80 px-3 py-1 text-[11px] font-semibold text-canvas shadow backdrop-blur-sm">
                    <span className="uppercase tracking-wider text-emerald-300">Depois</span>
                    <span className="font-mono text-canvas/90">{afterPhoto.dateLabel}</span>
                    {onOpenLightbox && (
                        <button
                            type="button"
                            onClick={() => onOpenLightbox(afterPhoto.url)}
                            title="Ampliar foto posterior"
                            className="ml-1 rounded-full p-0.5 text-canvas/80 hover:bg-white/20 hover:text-white"
                        >
                            <Expand className="h-3 w-3" />
                        </button>
                    )}
                </div>

                {/* Linha Divisória Vertical + Alça Central Arrastável */}
                <div
                    role="slider"
                    tabIndex={0}
                    aria-label="Comparador fotográfico Antes e Depois"
                    aria-valuemin={0}
                    aria-valuemax={100}
                    aria-valuenow={Math.round(sliderPos)}
                    onKeyDown={handleKeyDown}
                    style={{ left: `${sliderPos}%` }}
                    className="absolute inset-y-0 z-20 -ml-[1px] w-0.5 bg-white shadow-[0_0_12px_rgba(0,0,0,0.65)] focus:outline-none"
                >
                    <div
                        className={`absolute left-1/2 top-1/2 flex h-10 w-10 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full border-2 border-white bg-canopy-900 text-canvas shadow-xl transition-transform ${
                            isDragging ? 'scale-110' : 'hover:scale-105'
                        }`}
                    >
                        <MoveHorizontal className="h-4 w-4" />
                    </div>
                </div>
            </div>

            {/* Controle Deslizante Acessível + Resumo das Legendas */}
            <div className="flex flex-col gap-3 border-t border-stone-line bg-canvas px-6 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                <div className="flex min-w-0 flex-1 items-center gap-3">
                    <span className="shrink-0 font-mono text-[11px] font-semibold text-ink-500">
                        Antes
                    </span>
                    <input
                        type="range"
                        min={0}
                        max={100}
                        step={1}
                        value={Math.round(sliderPos)}
                        onChange={(e) => setSliderPos(Number(e.target.value))}
                        aria-label="Ajustar linha divisória entre foto Antes e Depois"
                        className="h-1.5 w-full cursor-pointer accent-canopy-800"
                    />
                    <span className="shrink-0 font-mono text-[11px] font-semibold text-canopy-800">
                        Depois
                    </span>
                </div>
                <span className="shrink-0 font-mono text-[11px] text-ink-400">
                    Divisão em {Math.round(sliderPos)}%
                </span>
            </div>
        </div>
    );
}
