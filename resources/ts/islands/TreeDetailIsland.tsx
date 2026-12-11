import React, { useEffect, useMemo, useRef, useState } from 'react';
import L from 'leaflet';
import {
    ArrowRight,
    Check,
    Clock,
    Copy,
    Expand,
    Heart,
    Layers,
    MessageSquarePlus,
    Navigation,
    Send,
    X,
} from 'lucide-react';
import type { TreeHistoryItem, TreeSuggestionItem } from '../types';
import { apiFetch, buildUrl } from '../lib/api';
import { createMapTileLayer } from '../lib/mapTiles';
import BeforeAfterSlider, { type ComparisonPhotoItem } from '../components/BeforeAfterSlider';

interface TreeDetailIslandProps {
    treeId: number;
    speciesName: string;
    statusColor: string;
    latitude: number;
    longitude: number;
    photoUrl: string;
    isAuthenticated: boolean;
    initialFollowing?: boolean;
    initialFollowers?: number;
    initialSuggestions: TreeSuggestionItem[];
    history?: TreeHistoryItem[];
}

/**
 * TreeDetailIsland — Interatividade da Ficha Botânica da Árvore (/arvore/{id})
 * Inclui Lightbox fotográfico, Mini-mapa interativo (Atlas/Satélite), cópia de coordenadas
 * e envio colaborativo de Sugestões de Atualização (tabela tree_suggestions)
 */
export default function TreeDetailIsland({
    treeId,
    speciesName,
    statusColor,
    latitude,
    longitude,
    photoUrl,
    isAuthenticated,
    initialFollowing = false,
    initialFollowers = 0,
    initialSuggestions,
    history = [],
}: TreeDetailIslandProps) {
    const mapContainerRef = useRef<HTMLDivElement>(null);
    const mapRef = useRef<L.Map | null>(null);
    const tileRef = useRef<L.TileLayer | null>(null);

    const [satellite, setSatellite] = useState(false);
    const [lightboxSrc, setLightboxSrc] = useState<string | null>(null);
    const [copied, setCopied] = useState(false);

    // Acompanhar / Apadrinhar Árvore
    const [following, setFollowing] = useState(initialFollowing);
    const [followersCount, setFollowersCount] = useState(initialFollowers);
    const [togglingFollow, setTogglingFollow] = useState(false);

    const handleToggleFollow = async () => {
        if (!isAuthenticated) {
            window.location.href = buildUrl('login');
            return;
        }
        if (togglingFollow) return;
        setTogglingFollow(true);
        try {
            const res = await apiFetch<{
                success: boolean;
                following: boolean;
                count: number;
                message: string;
            }>(`api/arvore/${treeId}/acompanhar`, { method: 'POST' });

            if (res.success) {
                setFollowing(res.following);
                setFollowersCount(res.count);
                window.dispatchEvent(
                    new CustomEvent('greenair:toast', {
                        detail: { type: 'success', text: res.message },
                    })
                );
            }
        } catch (err) {
            window.dispatchEvent(
                new CustomEvent('greenair:toast', {
                    detail: {
                        type: 'error',
                        text: err instanceof Error ? err.message : 'Erro ao atualizar acompanhamento.',
                    },
                })
            );
        } finally {
            setTogglingFollow(false);
        }
    };

    // Sugestão de atualização
    const [suggestions, setSuggestions] = useState<TreeSuggestionItem[]>(initialSuggestions);
    const [suggestionText, setSuggestionText] = useState('');
    const [submitting, setSubmitting] = useState(false);
    const [formError, setFormError] = useState<string | null>(null);

    // Bind do clique na foto principal renderizada pelo PHP para abrir o Lightbox
    useEffect(() => {
        const trigger = document.getElementById('tree-photo-lightbox-trigger');
        if (!trigger) return;
        const onClick = () => setLightboxSrc(photoUrl);
        trigger.addEventListener('click', onClick);
        return () => trigger.removeEventListener('click', onClick);
    }, [photoUrl]);

    // Inicializar mini-mapa interativo
    useEffect(() => {
        if (!mapContainerRef.current || mapRef.current) return;

        const map = L.map(mapContainerRef.current, {
            zoomControl: true,
            scrollWheelZoom: false,
        }).setView([latitude, longitude], 17);

        tileRef.current = createMapTileLayer('editorial').addTo(map);

        L.marker([latitude, longitude], {
            icon: L.divIcon({
                className: 'ga-tree-marker-wrapper',
                iconSize: [32, 32],
                iconAnchor: [16, 32],
                html: `<div class="ga-tree-pin is-selected" style="background-color:${statusColor}">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22v-5"/><path d="M12 17c-4.5 0-7-2.8-7-6.5C5 6.8 8 3 12 2c4 1 7 4.8 7 8.5 0 3.7-2.5 6.5-7 6.5Z"/>
                    </svg>
                </div>`,
            }),
        }).addTo(map);

        mapRef.current = map;
        return () => {
            map.remove();
            mapRef.current = null;
        };
    }, [latitude, longitude, statusColor]);

    // Troca Atlas / Satélite
    useEffect(() => {
        const map = mapRef.current;
        if (!map) return;
        if (tileRef.current) map.removeLayer(tileRef.current);

        tileRef.current = createMapTileLayer(satellite ? 'satellite' : 'editorial').addTo(map);
    }, [satellite]);

    const handleCopyCoords = async () => {
        const coords = `${latitude.toFixed(6)}, ${longitude.toFixed(6)}`;
        try {
            await navigator.clipboard.writeText(coords);
            setCopied(true);
            window.setTimeout(() => setCopied(false), 2000);
        } catch {
            // Silencioso
        }
    };

    const handleSubmitSuggestion = async (e: React.FormEvent) => {
        e.preventDefault();
        setFormError(null);

        if (suggestionText.trim().length < 10) {
            setFormError('Descreva a observação ou atualização com pelo menos 10 caracteres.');
            return;
        }

        setSubmitting(true);
        try {
            const res = await apiFetch<{
                success: boolean;
                message: string;
                item: TreeSuggestionItem;
            }>(`api/arvore/${treeId}/sugestao`, {
                method: 'POST',
                body: JSON.stringify({ suggestion: suggestionText.trim() }),
            });

            if (res.success && res.item) {
                setSuggestions((prev) => [res.item, ...prev]);
                setSuggestionText('');
                window.dispatchEvent(
                    new CustomEvent('greenair:toast', {
                        detail: { type: 'success', text: res.message },
                    })
                );
            }
        } catch (err) {
            setFormError(err instanceof Error ? err.message : 'Erro ao enviar sugestão.');
        } finally {
            setSubmitting(false);
        }
    };

    const statusBadge = (status: string) => {
        if (status === 'approved') return 'bg-emerald-50 text-emerald-800 border-emerald-200';
        if (status === 'rejected') return 'bg-red-50 text-red-700 border-red-200';
        return 'bg-amber-50 text-amber-800 border-amber-200';
    };

    const statusLabel = (status: string) => {
        if (status === 'approved') return 'Aprovada';
        if (status === 'rejected') return 'Arquivada';
        return 'Em revisão';
    };

    const eventLabel = (eventType: string) => {
        if (eventType === 'created') return 'Catalogação inicial';
        if (eventType === 'status_change') return 'Mudança de estado fitossanitário';
        if (eventType === 'photo_update') return 'Foto comparativa registrada';
        if (eventType === 'suggestion_approved') return 'Atualização comunitária aprovada';
        if (eventType === 'restored') return 'Registro restaurado';
        return 'Atualização da ficha';
    };

    // Monta lista cronológica (mais antiga -> mais recente) de fotografias distintas para o comparador Antes & Depois
    const comparisonPhotos = useMemo<ComparisonPhotoItem[]>(() => {
        const items: ComparisonPhotoItem[] = [];
        const seen = new Set<string>();
        const isRealPhoto = (url: string | null | undefined): url is string =>
            Boolean(url && !url.startsWith('data:image/svg+xml'));

        // `history` vem do backend em ordem decrescente; invertemos para cronológica
        const chronological = [...history].reverse();
        for (const ev of chronological) {
            if (isRealPhoto(ev.photo_url) && !seen.has(ev.photo_url)) {
                seen.add(ev.photo_url);
                items.push({
                    url: ev.photo_url,
                    dateLabel: ev.created_at.split(' ')[0] || ev.created_at,
                    caption: eventLabel(ev.event_type),
                });
            }
        }

        // Garante que a fotografia principal atual esteja no comparador se diferir do histórico
        if (isRealPhoto(photoUrl) && !seen.has(photoUrl)) {
            items.push({
                url: photoUrl,
                dateLabel: 'Atual',
                caption: 'Fotografia principal',
            });
        }

        return items;
    }, [history, photoUrl]);

    return (
        <div className="space-y-8">
            {/* Barra de Apadrinhamento / Acompanhamento Cidadão */}
            <div className="plate-card flex flex-col items-start justify-between gap-4 rounded-2xl p-5 sm:flex-row sm:items-center">
                <div>
                    <p className="font-display text-base font-semibold text-ink-950">
                        Apadrinhar e Acompanhar este Espécime
                    </p>
                    <p className="mt-0.5 text-xs text-ink-500">
                        Receba notificações automáticas quando houver nova foto comparativa, poda ou atualização fitossanitária.
                    </p>
                </div>
                <button
                    type="button"
                    onClick={handleToggleFollow}
                    disabled={togglingFollow}
                    className={`inline-flex shrink-0 items-center gap-2 rounded-xl border px-4 py-2.5 text-xs font-semibold transition-colors disabled:opacity-60 ${
                        following
                            ? 'border-terracotta-300 bg-terracotta-50 text-terracotta-700 hover:bg-terracotta-100'
                            : 'border-canopy-200 bg-canopy-900 text-canvas hover:bg-canopy-800'
                    }`}
                >
                    <Heart className={`h-4 w-4 ${following ? 'fill-terracotta-600 text-terracotta-600' : ''}`} />
                    {following ? 'Acompanhando' : 'Acompanhar árvore'}
                    <span className="rounded-full bg-black/10 px-2 py-0.5 font-mono text-[11px] tabular-nums">
                        {followersCount}
                    </span>
                </button>
            </div>

            {/* Comparador Fotográfico Interativo Antes & Depois (ativo a partir de 2 fotos distintas) */}
            {comparisonPhotos.length >= 2 && (
                <BeforeAfterSlider
                    photos={comparisonPhotos}
                    speciesName={speciesName}
                    onOpenLightbox={setLightboxSrc}
                />
            )}

            {/* Prontuário Fitossanitário — Linha do Tempo & Fotos Comparativas */}
            {history.length > 0 && (
                <div className="plate-card rounded-2xl p-6">
                    <div className="mb-5 flex flex-wrap items-center justify-between gap-3 border-b border-stone-line pb-4">
                        <div>
                            <h2 className="flex items-center gap-2 font-display text-lg font-semibold text-ink-950">
                                <Clock className="h-5 w-5 text-canopy-700" />
                                Prontuário Fitossanitário
                            </h2>
                            <p className="mt-1 text-xs text-ink-500">
                                Evolução temporal do espécime, mudanças de estado e fotografias comparativas
                                {comparisonPhotos.length < 2 && (
                                    <span className="ml-1 text-canopy-800">
                                        — ao enviar uma nova foto na edição, o comparador Antes &amp; Depois é ativado automaticamente.
                                    </span>
                                )}
                            </p>
                        </div>
                        <span className="rounded-full border border-stone-line bg-canvas px-2.5 py-1 font-mono text-[11px] font-semibold text-ink-600">
                            {history.length} marco(s)
                        </span>
                    </div>

                    <ol className="relative ml-3 space-y-5 border-l-2 border-canopy-200/80 pl-6">
                        {history.map((ev, index) => (
                            <li key={`${ev.id}-${index}`} className="relative">
                                <span className="absolute -left-[31px] top-1 flex h-3.5 w-3.5 items-center justify-center rounded-full border-2 border-surface bg-canopy-700" />
                                <div className="flex flex-col justify-between gap-3 rounded-xl border border-stone-line bg-canvas/70 p-4 sm:flex-row sm:items-start">
                                    <div className="min-w-0 flex-1 space-y-1.5">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="text-xs font-bold text-canopy-900">
                                                {eventLabel(ev.event_type)}
                                            </span>
                                            <span className="font-mono text-[11px] text-ink-400">
                                                {ev.created_at}
                                            </span>
                                            {ev.user_name && (
                                                <span className="text-[11px] text-ink-500">
                                                    por <strong className="font-semibold text-ink-700">{ev.user_name}</strong>
                                                </span>
                                            )}
                                        </div>

                                        {(ev.previous_status_name || ev.new_status_name) && (
                                            <div className="flex flex-wrap items-center gap-1.5 pt-0.5 text-xs">
                                                {ev.previous_status_name && (
                                                    <span className="rounded-full border border-stone-line bg-surface px-2.5 py-0.5 font-medium text-ink-600">
                                                        {ev.previous_status_name}
                                                    </span>
                                                )}
                                                {ev.previous_status_name && ev.new_status_name && (
                                                    <ArrowRight className="h-3.5 w-3.5 text-ink-400" />
                                                )}
                                                {ev.new_status_name && (
                                                    <span className="rounded-full border border-canopy-200 bg-canopy-50 px-2.5 py-0.5 font-semibold text-canopy-900">
                                                        {ev.new_status_name}
                                                    </span>
                                                )}
                                            </div>
                                        )}

                                        {ev.notes && (
                                            <p className="text-sm leading-relaxed text-ink-700">{ev.notes}</p>
                                        )}
                                    </div>

                                    {ev.photo_url && (
                                        <button
                                            type="button"
                                            onClick={() => setLightboxSrc(ev.photo_url)}
                                            className="group relative h-20 w-24 shrink-0 overflow-hidden rounded-xl border border-stone-line bg-linen"
                                            title="Ampliar foto deste registro"
                                        >
                                            <img
                                                src={ev.thumb_url || ev.photo_url}
                                                alt={`Registro de ${ev.created_at}`}
                                                loading="lazy"
                                                className="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                                            />
                                        </button>
                                    )}
                                </div>
                            </li>
                        ))}
                    </ol>
                </div>
            )}

            {/* Localização Geográfica Interativa */}
            <div className="plate-card overflow-hidden rounded-2xl">
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-stone-line px-6 py-4">
                    <div>
                        <h2 className="font-display text-lg font-semibold text-ink-950">
                            Localização Geoespacial
                        </h2>
                        <p className="font-mono text-xs text-ink-500">
                            {latitude.toFixed(6)}°, {longitude.toFixed(6)}°
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            onClick={() => setSatellite(!satellite)}
                            className="inline-flex items-center gap-1.5 rounded-xl border border-stone-line bg-canvas px-3 py-1.5 text-xs font-semibold text-ink-800 hover:bg-linen"
                        >
                            <Layers className="h-3.5 w-3.5 text-canopy-700" />
                            {satellite ? 'Ver Mapa' : 'Ver Satélite'}
                        </button>
                        <button
                            type="button"
                            onClick={handleCopyCoords}
                            className="inline-flex items-center gap-1.5 rounded-xl border border-stone-line bg-canvas px-3 py-1.5 text-xs font-semibold text-ink-800 hover:bg-linen"
                        >
                            {copied ? (
                                <>
                                    <Check className="h-3.5 w-3.5 text-status-healthy" /> Copiado
                                </>
                            ) : (
                                <>
                                    <Copy className="h-3.5 w-3.5 text-ink-500" /> Coordenadas
                                </>
                            )}
                        </button>
                        <a
                            href={`https://www.google.com/maps/dir/?api=1&destination=${latitude},${longitude}`}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="inline-flex items-center gap-1.5 rounded-xl bg-canopy-900 px-3.5 py-1.5 text-xs font-semibold text-canvas hover:bg-canopy-800"
                        >
                            <Navigation className="h-3.5 w-3.5" />
                            Rotas
                        </a>
                    </div>
                </div>
                <div ref={mapContainerRef} className="h-72 w-full" />
            </div>

            {/* Observações e Sugestões Colaborativas de Atualização */}
            <div className="plate-card rounded-2xl p-6">
                <div className="flex items-start justify-between gap-4 border-b border-stone-line pb-4">
                    <div>
                        <h2 className="flex items-center gap-2 font-display text-lg font-semibold text-ink-950">
                            <MessageSquarePlus className="h-5 w-5 text-canopy-700" />
                            Monitoramento Colaborativo
                        </h2>
                        <p className="mt-1 text-xs text-ink-500">
                            Notou mudança no estado de conservação, poda recente ou sabe a espécie exata? Envie uma nota à curadoria.
                        </p>
                    </div>
                    <button
                        type="button"
                        onClick={() => setLightboxSrc(photoUrl)}
                        className="hidden sm:inline-flex items-center gap-1.5 rounded-xl border border-stone-line bg-canvas px-3 py-1.5 text-xs font-semibold text-ink-700 hover:bg-linen"
                    >
                        <Expand className="h-3.5 w-3.5" />
                        Ampliar foto
                    </button>
                </div>

                {isAuthenticated ? (
                    <form onSubmit={handleSubmitSuggestion} className="mt-4 space-y-3">
                        <textarea
                            rows={3}
                            value={suggestionText}
                            onChange={(e) => setSuggestionText(e.target.value)}
                            placeholder="Ex: Árvore passou por poda preventiva esta semana; ou sugiro identificação como Ipê-Roxo (Handroanthus impetiginosus)..."
                            className="w-full rounded-xl border border-stone-line bg-canvas px-4 py-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-canopy-600 focus:bg-surface focus:outline-none"
                        />
                        {formError && <p className="text-xs font-semibold text-status-risk">{formError}</p>}
                        <div className="flex items-center justify-between">
                            <span className="text-[11px] text-ink-400">
                                Sugestões aprovadas rendem pontos e desbloqueiam a conquista Olho Vivo.
                            </span>
                            <button
                                type="submit"
                                disabled={submitting}
                                className="inline-flex items-center gap-1.5 rounded-xl bg-canopy-900 px-4 py-2 text-xs font-semibold text-canvas hover:bg-canopy-800 disabled:opacity-60"
                            >
                                <Send className="h-3.5 w-3.5" />
                                {submitting ? 'Enviando...' : 'Enviar atualização'}
                            </button>
                        </div>
                    </form>
                ) : (
                    <div className="mt-4 flex flex-col items-start justify-between gap-3 rounded-xl border border-stone-line bg-canvas p-4 sm:flex-row sm:items-center">
                        <p className="text-xs text-ink-600">
                            Entre na sua conta para sugerir correções de espécie ou atualizar o estado desta árvore.
                        </p>
                        <a
                            href={buildUrl('login')}
                            className="shrink-0 rounded-xl bg-canopy-900 px-4 py-2 text-xs font-semibold text-canvas hover:bg-canopy-800"
                        >
                            Entrar para colaborar
                        </a>
                    </div>
                )}

                {suggestions.length > 0 && (
                    <div className="mt-6 space-y-3 border-t border-stone-line pt-5">
                        <h3 className="text-xs font-bold uppercase tracking-wider text-ink-500">
                            Histórico de observações ({suggestions.length})
                        </h3>
                        {suggestions.map((sug) => (
                            <div
                                key={sug.id}
                                className="rounded-xl border border-stone-line bg-canvas/70 p-3.5"
                            >
                                <div className="flex items-center justify-between gap-2">
                                    <span className="text-xs font-semibold text-ink-900">
                                        {sug.user_name}
                                    </span>
                                    <div className="flex items-center gap-2">
                                        <span className="font-mono text-[11px] text-ink-400">
                                            {sug.created_at}
                                        </span>
                                        <span
                                            className={`rounded-full border px-2 py-0.5 text-[10px] font-semibold ${statusBadge(
                                                sug.status
                                            )}`}
                                        >
                                            {statusLabel(sug.status)}
                                        </span>
                                    </div>
                                </div>
                                <p className="mt-1.5 text-sm leading-relaxed text-ink-700">
                                    {sug.suggestion}
                                </p>
                            </div>
                        ))}
                    </div>
                )}
            </div>

            {/* Lightbox Fotográfico (Principal ou Fotos Comparativas do Prontuário) */}
            {lightboxSrc && (
                <div
                    role="dialog"
                    aria-modal="true"
                    className="fixed inset-0 z-[1200] flex items-center justify-center bg-ink-950/90 p-4 backdrop-blur-sm"
                    onClick={() => setLightboxSrc(null)}
                >
                    <button
                        type="button"
                        onClick={() => setLightboxSrc(null)}
                        aria-label="Fechar foto"
                        className="absolute right-5 top-5 flex h-10 w-10 items-center justify-center rounded-full bg-white/15 text-white hover:bg-white/25"
                    >
                        <X className="h-5 w-5" />
                    </button>
                    <img
                        src={lightboxSrc}
                        alt={speciesName}
                        className="max-h-[88vh] max-w-[92vw] rounded-2xl object-contain shadow-2xl"
                        onClick={(e) => e.stopPropagation()}
                    />
                </div>
            )}
        </div>
    );
}
