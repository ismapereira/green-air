import React, { useEffect, useMemo, useRef, useState } from 'react';
import L from 'leaflet';
import {
    Camera,
    Check,
    Compass,
    HelpCircle,
    Layers,
    Loader2,
    MapPin,
    Search,
    Sparkles,
    TreePine,
    UploadCloud,
    AlertCircle,
    WifiOff,
    Wand2,
} from 'lucide-react';
import type { SpeciesOption, StatusOption, TreeFormInitial } from '../types';
import { appUrl, emitToast, geocodeAddress, getCsrfToken, reverseGeocode } from '../lib/api';
import { createMapTileLayer } from '../lib/mapTiles';
import { extractExifGps } from '../lib/exif';
import { enqueueOfflineTree } from '../lib/offlineQueue';

interface TreeFormIslandProps {
    mode: 'create' | 'edit';
    actionUrl: string;
    species: SpeciesOption[];
    statuses: StatusOption[];
    initial: TreeFormInitial;
    errors: Record<string, string>;
    generalError?: string | null;
    pointsReward: number;
}

function statusDotColor(name: string): string {
    const n = name.toLowerCase();
    if (n.includes('saud')) return '#1E7F4E';
    if (n.includes('poda')) return '#C97A16';
    if (n.includes('risco') || n.includes('queda')) return '#C43E3E';
    if (n.includes('doent')) return '#7C4DBA';
    return '#5C6660';
}

/**
 * TreeFormIsland — Estúdio Interativo de Cadastro e Edição de Árvore
 * Inclui GPS + mapa com pin arrastável, geocoding direto e reverso automático,
 * preview + compressão otimizada de fotografia client-side e busca rápida de espécie
 */
export default function TreeFormIsland({
    mode,
    actionUrl,
    species,
    statuses,
    initial,
    errors,
    generalError,
    pointsReward,
}: TreeFormIslandProps) {
    const mapDivRef = useRef<HTMLDivElement>(null);
    const mapRef = useRef<L.Map | null>(null);
    const tileRef = useRef<L.TileLayer | null>(null);
    const markerRef = useRef<L.Marker | null>(null);
    const fileInputRef = useRef<HTMLInputElement>(null);

    const [lat, setLat] = useState(initial.latitude || '');
    const [lng, setLng] = useState(initial.longitude || '');
    const [address, setAddress] = useState(initial.address || '');
    const [speciesId, setSpeciesId] = useState(initial.species_id ? String(initial.species_id) : '');
    const [statusId, setStatusId] = useState(initial.status_id ? String(initial.status_id) : '');
    const [size, setSize] = useState(initial.size || '');
    const [ageApprox, setAgeApprox] = useState(initial.age_approx || '');
    const [observations, setObservations] = useState(initial.observations || '');

    const [speciesSearch, setSpeciesSearch] = useState('');
    const [satellite, setSatellite] = useState(false);
    const [gpsState, setGpsState] = useState<'idle' | 'locating' | 'ready' | 'denied'>('idle');
    const [geocodingAddr, setGeocodingAddr] = useState(false);

    // Busca de endereço para mover o mapa
    const [placeQuery, setPlaceQuery] = useState('');
    const [placeResults, setPlaceResults] = useState<
        Array<{ display_name: string; lat: number; lon: number }>
    >([]);
    const [searchingPlace, setSearchingPlace] = useState(false);

    // Upload, EXIF GPS e compressão de foto
    const [previewUrl, setPreviewUrl] = useState<string | null>(initial.photo_url || null);
    const [compressing, setCompressing] = useState(false);
    const [compressionInfo, setCompressionInfo] = useState<{ before: string; after: string } | null>(
        null
    );
    const [exifGpsApplied, setExifGpsApplied] = useState(false);
    const [compressedPhotoFile, setCompressedPhotoFile] = useState<File | null>(null);
    // Cópia auxiliar leve (máx. 800px) exclusiva para a chamada de IA botânica (economiza ~60% de dados em 4G)
    const [aiPhotoFile, setAiPhotoFile] = useState<File | null>(null);

    // Identificação assistida de espécies via IA (Pl@ntNet / Gemini Vision)
    const [aiLoading, setAiLoading] = useState(false);
    const [aiMessage, setAiMessage] = useState<string | null>(null);
    const [aiSuggestions, setAiSuggestions] = useState<
        Array<{
            common_name: string;
            scientific_name: string;
            confidence: number;
            local_species_id: number | null;
            local_species_name: string | null;
        }>
    >([]);
    // Proposta de nova espécie (fora do catálogo local) que seguirá para curadoria em /admin/sugestoes
    const [aiPendingSpecies, setAiPendingSpecies] = useState<{
        common_name: string;
        scientific_name: string;
        confidence: number;
    } | null>(null);

    // Modo Campo Offline (PWA)
    const [isOffline, setIsOffline] = useState<boolean>(
        typeof navigator !== 'undefined' ? !navigator.onLine : false
    );

    const [clientError, setClientError] = useState<string | null>(null);
    const [submitting, setSubmitting] = useState(false);

    useEffect(() => {
        const onOnline = () => setIsOffline(false);
        const onOffline = () => setIsOffline(true);
        window.addEventListener('online', onOnline);
        window.addEventListener('offline', onOffline);
        return () => {
            window.removeEventListener('online', onOnline);
            window.removeEventListener('offline', onOffline);
        };
    }, []);

    const unknownSpecies = useMemo(
        () => species.find((sp) => sp.name.toLowerCase().includes('não identificada')),
        [species]
    );

    const filteredSpecies = useMemo(() => {
        const q = speciesSearch.trim().toLowerCase();
        if (!q) return species;
        return species.filter(
            (sp) =>
                sp.name.toLowerCase().includes(q) ||
                (sp.scientific_name && sp.scientific_name.toLowerCase().includes(q))
        );
    }, [species, speciesSearch]);

    const selectedSpeciesObj = useMemo(
        () => species.find((sp) => String(sp.id) === speciesId),
        [species, speciesId]
    );

    // Posicionar marcador + disparar geocodificação reversa opcional
    const placePin = (
        newLat: number,
        newLng: number,
        zoom = 17,
        shouldReverseGeocode = true
    ) => {
        const map = mapRef.current;
        if (!map) return;

        setLat(newLat.toFixed(8));
        setLng(newLng.toFixed(8));
        setGpsState('ready');

        const pinIcon = L.divIcon({
            className: 'ga-tree-marker-wrapper',
            iconSize: [32, 32],
            iconAnchor: [16, 32],
            html: `<div class="ga-tree-pin is-selected" style="background-color:#143627">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 22v-5"/><path d="M12 17c-4.5 0-7-2.8-7-6.5C5 6.8 8 3 12 2c4 1 7 4.8 7 8.5 0 3.7-2.5 6.5-7 6.5Z"/>
                </svg>
            </div>`,
        });

        if (markerRef.current) {
            markerRef.current.setLatLng([newLat, newLng]);
        } else {
            const marker = L.marker([newLat, newLng], {
                draggable: true,
                icon: pinIcon,
            }).addTo(map);

            marker.on('dragend', (ev) => {
                const pos = ev.target.getLatLng();
                setLat(pos.lat.toFixed(8));
                setLng(pos.lng.toFixed(8));
                setGeocodingAddr(true);
                reverseGeocode(pos.lat, pos.lng)
                    .then((found) => {
                        if (found) setAddress(found);
                    })
                    .finally(() => setGeocodingAddr(false));
            });

            markerRef.current = marker;
        }

        map.setView([newLat, newLng], zoom);

        if (shouldReverseGeocode) {
            setGeocodingAddr(true);
            reverseGeocode(newLat, newLng)
                .then((found) => {
                    if (found) setAddress(found);
                })
                .finally(() => setGeocodingAddr(false));
        }
    };

    const requestGps = () => {
        if (!('geolocation' in navigator)) {
            setGpsState('denied');
            return;
        }
        setGpsState('locating');
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                placePin(pos.coords.latitude, pos.coords.longitude, 18, true);
            },
            () => {
                setGpsState('denied');
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 30000 }
        );
    };

    // Inicializar Mapa Leaflet
    useEffect(() => {
        if (!mapDivRef.current || mapRef.current) return;

        const hasInitialCoords = Boolean(initial.latitude && initial.longitude);
        const startLat = hasInitialCoords ? parseFloat(initial.latitude) : -23.5505;
        const startLng = hasInitialCoords ? parseFloat(initial.longitude) : -46.6333;

        const map = L.map(mapDivRef.current).setView(
            [startLat, startLng],
            hasInitialCoords ? 17 : 13
        );

        tileRef.current = createMapTileLayer('editorial').addTo(map);

        mapRef.current = map;

        if (hasInitialCoords) {
            placePin(startLat, startLng, 17, false);
        } else if (mode === 'create') {
            requestGps();
        }

        map.on('click', (e: L.LeafletMouseEvent) => {
            placePin(e.latlng.lat, e.latlng.lng, Math.max(map.getZoom(), 17), true);
        });

        return () => {
            map.remove();
            mapRef.current = null;
            markerRef.current = null;
        };
    }, []);

    // Alternar Satélite / Atlas Claro
    useEffect(() => {
        const map = mapRef.current;
        if (!map) return;
        if (tileRef.current) map.removeLayer(tileRef.current);

        tileRef.current = createMapTileLayer(satellite ? 'satellite' : 'editorial').addTo(map);
    }, [satellite]);

    const handleSearchPlace = async () => {
        if (placeQuery.trim().length < 3) return;
        setSearchingPlace(true);
        try {
            const results = await geocodeAddress(placeQuery);
            setPlaceResults(results);
        } finally {
            setSearchingPlace(false);
        }
    };

    // Helper reutilizável para redimensionar imagem em Canvas gerando File JPEG limpo
    const resizeImageToFile = (
        img: HTMLImageElement,
        maxDim: number,
        quality: number,
        fileName: string
    ): Promise<File | null> =>
        new Promise((resolve) => {
            let { width, height } = img;
            if (width > maxDim || height > maxDim) {
                const ratio = Math.min(maxDim / width, maxDim / height);
                width = Math.round(width * ratio);
                height = Math.round(height * ratio);
            }
            const canvas = document.createElement('canvas');
            canvas.width = width;
            canvas.height = height;
            const ctx = canvas.getContext('2d');
            if (!ctx) {
                resolve(null);
                return;
            }
            ctx.drawImage(img, 0, 0, width, height);
            canvas.toBlob(
                (blob) => {
                    if (!blob) {
                        resolve(null);
                        return;
                    }
                    resolve(
                        new File([blob], fileName, {
                            type: 'image/jpeg',
                            lastModified: Date.now(),
                        })
                    );
                },
                'image/jpeg',
                quality
            );
        });

    // Extração EXIF GPS (antes da compressão) + compressão client-side (1600px oficial + 800px IA)
    const handlePhotoChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0];
        if (!file) return;

        setClientError(null);
        setExifGpsApplied(false);
        setAiSuggestions([]);
        setAiPendingSpecies(null);
        setAiPhotoFile(null);
        setAiMessage(null);
        setCompressing(true);

        // Lê coordenadas GPS embutidas no EXIF da foto original (útil em campo offline)
        extractExifGps(file).then((gps) => {
            if (gps) {
                placePin(gps.latitude, gps.longitude, 18, !isOffline);
                setExifGpsApplied(true);
                emitToast('info', 'Coordenadas GPS extraídas automaticamente da foto!');
            }
        });

        const beforeLabel =
            file.size >= 1024 * 1024
                ? `${(file.size / 1024 / 1024).toFixed(2)} MB`
                : `${Math.round(file.size / 1024)} KB`;

        const reader = new FileReader();
        reader.onload = (ev) => {
            const dataUrl = String(ev.target?.result || '');
            setPreviewUrl(dataUrl);

            const img = new Image();
            img.onload = async () => {
                const baseName = file.name.replace(/\.[^.]+$/, '') || 'arvore';
                const [fullFile, lightAiFile] = await Promise.all([
                    resizeImageToFile(img, 1600, 0.82, `${baseName}.jpg`),
                    resizeImageToFile(img, 800, 0.76, `${baseName}-ai.jpg`),
                ]);

                if (fullFile) {
                    const dt = new DataTransfer();
                    dt.items.add(fullFile);
                    if (fileInputRef.current) {
                        fileInputRef.current.files = dt.files;
                    }
                    setCompressedPhotoFile(fullFile);
                    setCompressionInfo({
                        before: beforeLabel,
                        after: `${Math.round(fullFile.size / 1024)} KB`,
                    });
                }
                if (lightAiFile) {
                    setAiPhotoFile(lightAiFile);
                }
                setCompressing(false);
            };
            img.onerror = () => {
                setClientError('Não foi possível ler a imagem selecionada. Use JPG, PNG ou WebP.');
                setCompressing(false);
            };
            img.src = dataUrl;
        };
        reader.readAsDataURL(file);
    };

    // Solicita sugestão de espécie botânica por IA (Pl@ntNet / Gemini Vision) usando miniatura 800px
    const handleIdentifySpecies = async () => {
        const photoToAnalyze = aiPhotoFile || compressedPhotoFile || fileInputRef.current?.files?.[0];
        if (!photoToAnalyze) {
            setAiMessage('Selecione primeiro uma fotografia nítida da árvore.');
            return;
        }
        if (isOffline) {
            setAiMessage('A identificação por IA exige conexão com a internet.');
            return;
        }

        setAiLoading(true);
        setAiMessage(null);
        setAiSuggestions([]);

        try {
            const fd = new FormData();
            fd.append('_csrf', getCsrfToken());
            fd.append('photo', photoToAnalyze, photoToAnalyze.name || 'arvore.jpg');

            const res = await fetch(appUrl('api/especies/identificar'), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                credentials: 'same-origin',
                body: fd,
            });

            const json = await res.json();
            if (!res.ok || !json.success) {
                setAiMessage(json.message || 'Não foi possível consultar a identificação botânica.');
                return;
            }

            if (Array.isArray(json.suggestions) && json.suggestions.length > 0) {
                setAiSuggestions(json.suggestions);
            } else {
                setAiMessage(json.message || 'Nenhuma espécie reconhecida nesta foto.');
            }
        } catch {
            setAiMessage('Erro de conexão ao consultar o serviço de identificação.');
        } finally {
            setAiLoading(false);
        }
    };

    const handleFormSubmit = async (e: React.FormEvent<HTMLFormElement>) => {
        setClientError(null);
        if (!lat || !lng) {
            e.preventDefault();
            setClientError('Marque a localização exata da árvore no mapa antes de enviar.');
            return;
        }
        if (!speciesId) {
            e.preventDefault();
            setClientError('Selecione uma espécie (ou clique em "Não sei a espécie").');
            return;
        }
        if (!statusId) {
            e.preventDefault();
            setClientError('Selecione o estado de conservação da árvore.');
            return;
        }
        if (mode === 'create' && !fileInputRef.current?.files?.length && !compressedPhotoFile) {
            e.preventDefault();
            setClientError('Envie uma fotografia nítida da árvore.');
            return;
        }

        // Modo Campo Offline: guarda na fila IndexedDB para sincronização automática
        if (mode === 'create' && isOffline) {
            e.preventDefault();
            const photoBlob = compressedPhotoFile || fileInputRef.current?.files?.[0];
            if (!photoBlob) return;

            setSubmitting(true);
            try {
                await enqueueOfflineTree({
                    species_id: speciesId,
                    speciesLabel: selectedSpeciesObj?.name || 'Árvore',
                    status_id: statusId,
                    latitude: lat,
                    longitude: lng,
                    address,
                    size,
                    age_approx: ageApprox,
                    observations,
                    photoBlob,
                    photoName: photoBlob.name || 'arvore-campo.jpg',
                });

                emitToast(
                    'success',
                    'Árvore salva na fila offline! Será publicada automaticamente assim que a internet voltar.'
                );

                // Limpa foto e observações para agilizar próxima captura em campo
                setPreviewUrl(null);
                setCompressedPhotoFile(null);
                setCompressionInfo(null);
                setObservations('');
                setExifGpsApplied(false);
                if (fileInputRef.current) fileInputRef.current.value = '';
            } catch {
                setClientError('Não foi possível salvar no armazenamento offline deste navegador.');
            } finally {
                setSubmitting(false);
            }
            return;
        }

        setSubmitting(true);
    };

    return (
        <form
            method="POST"
            action={actionUrl}
            encType="multipart/form-data"
            onSubmit={handleFormSubmit}
            className="space-y-6"
        >
            <input type="hidden" name="_csrf" value={getCsrfToken()} />
            <input type="hidden" name="latitude" value={lat} />
            <input type="hidden" name="longitude" value={lng} />
            <input type="hidden" name="species_id" value={speciesId} />
            <input type="hidden" name="status_id" value={statusId} />
            <input type="hidden" name="size" value={size} />
            <input
                type="hidden"
                name="ai_suggested_species_name"
                value={aiPendingSpecies?.common_name || ''}
            />
            <input
                type="hidden"
                name="ai_suggested_scientific_name"
                value={aiPendingSpecies?.scientific_name || ''}
            />
            <input
                type="hidden"
                name="ai_suggested_confidence"
                value={aiPendingSpecies ? String(aiPendingSpecies.confidence) : ''}
            />

            {isOffline && mode === 'create' && (
                <div className="flex items-start gap-3 rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3.5 text-sm text-amber-900">
                    <WifiOff className="mt-0.5 h-5 w-5 shrink-0 text-amber-700" />
                    <div>
                        <p className="font-semibold">Modo Campo Offline ativo</p>
                        <p className="mt-0.5 text-xs text-amber-800">
                            Você está sem internet. Ao salvar, a árvore e a fotografia ficam protegidas no seu aparelho (IndexedDB) e sincronizam automaticamente quando o sinal voltar.
                        </p>
                    </div>
                </div>
            )}

            {(generalError || clientError) && (
                <div className="flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 px-4 py-3.5 text-sm text-red-800">
                    <AlertCircle className="mt-0.5 h-5 w-5 shrink-0 text-status-risk" />
                    <span className="font-medium">{clientError || generalError}</span>
                </div>
            )}

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                {/* COLUNA ESQUERDA: Localização + Fotografia */}
                <div className="space-y-6 lg:col-span-6">
                    {/* Card 1: Localização Geográfica */}
                    <div className="plate-card overflow-hidden rounded-2xl">
                        <div className="flex flex-wrap items-center justify-between gap-2 border-b border-stone-line px-5 py-4">
                            <div className="flex items-center gap-2">
                                <MapPin className="h-4.5 w-4.5 text-canopy-700" />
                                <h2 className="font-display text-base font-semibold text-ink-950">
                                    1. Localização exata *
                                </h2>
                            </div>
                            <div className="flex items-center gap-1.5">
                                <button
                                    type="button"
                                    onClick={() => setSatellite(!satellite)}
                                    className="inline-flex items-center gap-1 rounded-lg border border-stone-line bg-canvas px-2.5 py-1 text-xs font-semibold text-ink-700 hover:bg-linen"
                                >
                                    <Layers className="h-3.5 w-3.5 text-canopy-700" />
                                    {satellite ? 'Mapa' : 'Satélite'}
                                </button>
                                <button
                                    type="button"
                                    onClick={requestGps}
                                    className="inline-flex items-center gap-1 rounded-lg bg-canopy-900 px-2.5 py-1 text-xs font-semibold text-canvas hover:bg-canopy-800"
                                >
                                    <Compass
                                        className={`h-3.5 w-3.5 ${
                                            gpsState === 'locating' ? 'animate-spin' : ''
                                        }`}
                                    />
                                    Usar GPS
                                </button>
                            </div>
                        </div>

                        {/* Busca de rua/praça */}
                        <div className="border-b border-stone-line bg-canvas/70 px-5 py-3">
                            <div className="flex gap-2">
                                <div className="relative flex-1">
                                    <Search className="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-ink-400" />
                                    <input
                                        type="text"
                                        value={placeQuery}
                                        onChange={(e) => setPlaceQuery(e.target.value)}
                                        onKeyDown={(e) => {
                                            if (e.key === 'Enter') {
                                                e.preventDefault();
                                                handleSearchPlace();
                                            }
                                        }}
                                        placeholder="Buscar rua, praça ou bairro no mapa..."
                                        className="w-full rounded-xl border border-stone-line bg-surface py-2 pl-8 pr-3 text-xs text-ink-900 placeholder:text-ink-400 focus:border-canopy-600 focus:outline-none"
                                    />
                                </div>
                                <button
                                    type="button"
                                    onClick={handleSearchPlace}
                                    disabled={searchingPlace}
                                    className="rounded-xl border border-stone-line bg-surface px-3 py-2 text-xs font-semibold text-ink-800 hover:bg-linen disabled:opacity-60"
                                >
                                    {searchingPlace ? '...' : 'Buscar'}
                                </button>
                            </div>

                            {placeResults.length > 0 && (
                                <div className="mt-2 rounded-xl border border-stone-line bg-surface p-1">
                                    {placeResults.map((r, i) => (
                                        <button
                                            key={i}
                                            type="button"
                                            onClick={() => {
                                                placePin(r.lat, r.lon, 17, false);
                                                setAddress(r.display_name);
                                                setPlaceResults([]);
                                            }}
                                            className="flex w-full items-start gap-2 rounded-lg px-2.5 py-1.5 text-left text-xs text-ink-700 hover:bg-linen"
                                        >
                                            <MapPin className="mt-0.5 h-3.5 w-3.5 shrink-0 text-terracotta-500" />
                                            <span className="line-clamp-2">{r.display_name}</span>
                                        </button>
                                    ))}
                                </div>
                            )}
                        </div>

                        <div ref={mapDivRef} className="h-72 w-full" />

                        <div className="space-y-3 p-5">
                            <div className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-stone-line bg-canvas px-3.5 py-2.5 text-xs">
                                {lat && lng ? (
                                    <>
                                        <span className="inline-flex items-center gap-1.5 font-semibold text-status-healthy">
                                            <Check className="h-3.5 w-3.5" />
                                            Ponto marcado (arraste o pino para ajustar)
                                        </span>
                                        <span className="font-mono text-[11px] text-ink-500">
                                            {Number(lat).toFixed(5)}, {Number(lng).toFixed(5)}
                                        </span>
                                    </>
                                ) : gpsState === 'locating' ? (
                                    <span className="inline-flex items-center gap-1.5 text-canopy-800 font-medium">
                                        <Loader2 className="h-3.5 w-3.5 animate-spin" />
                                        Obtendo coordenadas do GPS...
                                    </span>
                                ) : (
                                    <span className="text-ink-600">
                                        Toque em qualquer ponto do mapa acima para marcar a árvore.
                                    </span>
                                )}
                            </div>

                            {(errors.latitude || errors.longitude) && (
                                <p className="text-xs font-semibold text-status-risk">
                                    {errors.latitude || errors.longitude}
                                </p>
                            )}

                            <div>
                                <div className="mb-1 flex items-center justify-between">
                                    <label
                                        htmlFor="address"
                                        className="text-xs font-semibold text-ink-700"
                                    >
                                        Endereço / Referência
                                    </label>
                                    {geocodingAddr && (
                                        <span className="inline-flex items-center gap-1 text-[11px] text-canopy-700">
                                            <Loader2 className="h-3 w-3 animate-spin" /> Preenchendo endereço...
                                        </span>
                                    )}
                                </div>
                                <input
                                    type="text"
                                    id="address"
                                    name="address"
                                    value={address}
                                    onChange={(e) => setAddress(e.target.value)}
                                    placeholder="Ex: Rua das Palmeiras, próximo à praça central"
                                    className="w-full rounded-xl border border-stone-line bg-canvas px-3.5 py-2.5 text-sm text-ink-900 placeholder:text-ink-400 focus:border-canopy-600 focus:bg-surface focus:outline-none"
                                />
                            </div>
                        </div>
                    </div>

                    {/* Card 2: Evidência Fotográfica */}
                    <div className="plate-card rounded-2xl p-5">
                        <div className="mb-4 flex items-center justify-between">
                            <div className="flex items-center gap-2">
                                <Camera className="h-4.5 w-4.5 text-terracotta-600" />
                                <h2 className="font-display text-base font-semibold text-ink-950">
                                    2. Fotografia {mode === 'create' ? '*' : '(opcional)'}
                                </h2>
                            </div>
                            {compressionInfo && (
                                <span className="rounded-full bg-emerald-50 px-2.5 py-0.5 font-mono text-[11px] font-semibold text-emerald-800">
                                    {compressionInfo.before} → {compressionInfo.after}
                                </span>
                            )}
                        </div>

                        <label
                            htmlFor="photo-input"
                            className="group relative flex cursor-pointer flex-col items-center justify-center overflow-hidden rounded-2xl border-2 border-dashed border-stone-line bg-canvas p-4 text-center transition-colors hover:border-canopy-500 hover:bg-canopy-50/30"
                        >
                            {previewUrl ? (
                                <div className="relative w-full">
                                    <img
                                        src={previewUrl}
                                        alt="Pré-visualização da árvore"
                                        className="h-56 w-full rounded-xl object-cover"
                                    />
                                    <span className="absolute bottom-3 right-3 rounded-xl bg-ink-950/75 px-3 py-1.5 text-xs font-semibold text-white backdrop-blur-sm">
                                        Trocar foto
                                    </span>
                                </div>
                            ) : (
                                <div className="py-8">
                                    <UploadCloud className="mx-auto h-9 w-9 text-canopy-700 transition-transform group-hover:-translate-y-0.5" />
                                    <p className="mt-3 text-sm font-semibold text-ink-900">
                                        Clique para fotografar ou enviar imagem
                                    </p>
                                    <p className="mt-1 text-xs text-ink-500">
                                        JPG, PNG ou WebP · Compressão automática no navegador
                                    </p>
                                </div>
                            )}

                            <input
                                ref={fileInputRef}
                                id="photo-input"
                                type="file"
                                name="photo"
                                accept="image/jpeg,image/png,image/webp"
                                onChange={handlePhotoChange}
                                className="sr-only"
                            />
                        </label>

                        {compressing && (
                            <p className="mt-2.5 flex items-center gap-2 text-xs font-semibold text-canopy-700">
                                <Loader2 className="h-3.5 w-3.5 animate-spin" />
                                Otimizando fotografia para envio rápido...
                            </p>
                        )}
                        {exifGpsApplied && (
                            <p className="mt-2.5 flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800">
                                <MapPin className="h-3.5 w-3.5 shrink-0 text-emerald-700" />
                                Coordenadas GPS extraídas automaticamente do EXIF da foto! (Metadados privados serão removidos no envio.)
                            </p>
                        )}
                        {(compressedPhotoFile || fileInputRef.current?.files?.length) && !compressing ? (
                            <div className="mt-3 space-y-2.5">
                                <button
                                    type="button"
                                    onClick={handleIdentifySpecies}
                                    disabled={aiLoading || isOffline}
                                    className="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-canopy-200 bg-canopy-50 px-3.5 py-2.5 text-xs font-semibold text-canopy-900 transition-colors hover:bg-canopy-100 disabled:opacity-50"
                                >
                                    {aiLoading ? (
                                        <>
                                            <Loader2 className="h-3.5 w-3.5 animate-spin" />
                                            Analisando características botânicas...
                                        </>
                                    ) : (
                                        <>
                                            <Wand2 className="h-3.5 w-3.5 text-canopy-700" />
                                            Sugerir espécie pela foto (IA)
                                        </>
                                    )}
                                </button>

                                {aiMessage && (
                                    <p className="rounded-xl border border-stone-line bg-canvas px-3 py-2 text-xs text-ink-600">
                                        {aiMessage}
                                    </p>
                                )}

                                {aiSuggestions.length > 0 && (
                                    <div className="space-y-1.5 rounded-xl border border-canopy-200 bg-canvas p-3">
                                        <p className="font-mono text-[10px] font-semibold uppercase tracking-wider text-canopy-700">
                                            Sugestões Botânicas (clique para aplicar)
                                        </p>
                                        {aiSuggestions.map((item, idx) => (
                                            <button
                                                key={idx}
                                                type="button"
                                                onClick={() => {
                                                    if (item.local_species_id) {
                                                        setSpeciesId(String(item.local_species_id));
                                                        setSpeciesSearch('');
                                                        setAiPendingSpecies(null);
                                                        emitToast(
                                                            'success',
                                                            `Espécie "${item.local_species_name}" selecionada!`
                                                        );
                                                    } else {
                                                        // Fluxo curado: marca "Não identificada", anota nas observações e prepara envio à moderação
                                                        if (unknownSpecies) {
                                                            setSpeciesId(String(unknownSpecies.id));
                                                        }
                                                        setSpeciesSearch('');
                                                        setAiPendingSpecies({
                                                            common_name: item.common_name,
                                                            scientific_name: item.scientific_name,
                                                            confidence: item.confidence,
                                                        });
                                                        const sciSuffix = item.scientific_name
                                                            ? ` (${item.scientific_name})`
                                                            : '';
                                                        const aiNote = `Identificação sugerida por IA (aguardando curadoria): ${item.common_name}${sciSuffix} — ${item.confidence}%.`;
                                                        setObservations((prev) => {
                                                            const cleanPrev = prev.trim();
                                                            if (
                                                                cleanPrev
                                                                    .toLowerCase()
                                                                    .includes(item.common_name.toLowerCase()) &&
                                                                cleanPrev.toLowerCase().includes('sugerida por ia')
                                                            ) {
                                                                return cleanPrev;
                                                            }
                                                            return cleanPrev ? `${cleanPrev}\n${aiNote}` : aiNote;
                                                        });
                                                        emitToast(
                                                            'info',
                                                            `Nova espécie "${item.common_name}" preparada para curadoria! Ao publicar, a equipe poderá aprová-la e atualizar esta árvore automaticamente.`
                                                        );
                                                    }
                                                }}
                                                className="flex w-full items-center justify-between gap-2 rounded-lg border border-stone-line bg-surface px-3 py-2 text-left transition-colors hover:border-canopy-400 hover:bg-canopy-50/50"
                                            >
                                                <div className="min-w-0">
                                                    <div className="flex flex-wrap items-center gap-1.5">
                                                        <p className="truncate text-xs font-semibold text-ink-950">
                                                            {item.local_species_name || item.common_name}
                                                        </p>
                                                        {item.local_species_id ? (
                                                            <span className="rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-800">
                                                                No catálogo
                                                            </span>
                                                        ) : (
                                                            <span className="rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800">
                                                                Nova · enviar p/ curadoria
                                                            </span>
                                                        )}
                                                    </div>
                                                    {item.scientific_name && (
                                                        <p className="truncate font-display text-[11px] italic text-ink-500">
                                                            {item.scientific_name}
                                                        </p>
                                                    )}
                                                </div>
                                                <span className="shrink-0 rounded-full bg-canopy-100 px-2 py-0.5 font-mono text-[10px] font-bold text-canopy-900">
                                                    {item.confidence}%
                                                </span>
                                            </button>
                                        ))}
                                    </div>
                                )}
                            </div>
                        ) : null}
                        {errors.photo && (
                            <p className="mt-2 text-xs font-semibold text-status-risk">
                                {errors.photo}
                            </p>
                        )}
                    </div>
                </div>

                {/* COLUNA DIREITA: Ficha Botânica */}
                <div className="space-y-6 lg:col-span-6">
                    {/* Card 3: Espécie Botânica Pesquisável */}
                    <div className="plate-card rounded-2xl p-5">
                        <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <div className="flex items-center gap-2">
                                <TreePine className="h-4.5 w-4.5 text-canopy-700" />
                                <h2 className="font-display text-base font-semibold text-ink-950">
                                    3. Espécie botânica *
                                </h2>
                            </div>
                            {unknownSpecies && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setSpeciesId(String(unknownSpecies.id));
                                        setSpeciesSearch('');
                                    }}
                                    className={`inline-flex items-center gap-1 rounded-lg px-2.5 py-1 text-xs font-semibold transition-colors ${
                                        speciesId === String(unknownSpecies.id)
                                            ? 'bg-terracotta-500 text-white'
                                            : 'bg-terracotta-50 text-terracotta-700 hover:bg-terracotta-100'
                                    }`}
                                >
                                    <HelpCircle className="h-3.5 w-3.5" />
                                    Não sei a espécie
                                </button>
                            )}
                        </div>

                        {selectedSpeciesObj && (
                            <div className="mb-3 flex items-center justify-between rounded-xl border border-canopy-200 bg-canopy-50/70 px-3.5 py-2.5">
                                <div>
                                    <p className="text-xs font-semibold text-canopy-900">
                                        Selecionada: {selectedSpeciesObj.name}
                                    </p>
                                    {selectedSpeciesObj.scientific_name && (
                                        <p className="font-display text-[11px] italic text-canopy-700">
                                            {selectedSpeciesObj.scientific_name}
                                        </p>
                                    )}
                                </div>
                                <Check className="h-4 w-4 text-canopy-700" />
                            </div>
                        )}

                        {aiPendingSpecies && (
                            <div className="mb-3 rounded-xl border border-amber-200 bg-amber-50/80 p-3 text-xs text-amber-950">
                                <div className="flex items-start justify-between gap-2">
                                    <div>
                                        <p className="font-semibold text-amber-900">
                                            Nova espécie para curadoria: {aiPendingSpecies.common_name}
                                            {aiPendingSpecies.scientific_name ? (
                                                <span className="ml-1 font-display font-normal italic">
                                                    ({aiPendingSpecies.scientific_name})
                                                </span>
                                            ) : null}
                                        </p>
                                        <p className="mt-0.5 text-[11px] leading-relaxed text-amber-800">
                                            A árvore será salva provisoriamente como &ldquo;Não identificada&rdquo; e uma solicitação automática será enviada à equipe. Quando aprovada, a espécie entrará no catálogo e esta árvore será atualizada automaticamente.
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => setAiPendingSpecies(null)}
                                        className="shrink-0 rounded-lg border border-amber-300 bg-white/80 px-2 py-1 text-[10px] font-semibold text-amber-900 hover:bg-white"
                                    >
                                        Cancelar
                                    </button>
                                </div>
                            </div>
                        )}

                        <div className="relative mb-2.5">
                            <Search className="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-ink-400" />
                            <input
                                type="text"
                                value={speciesSearch}
                                onChange={(e) => setSpeciesSearch(e.target.value)}
                                placeholder="Filtrar espécie por nome popular ou científico..."
                                className="w-full rounded-xl border border-stone-line bg-canvas py-2 pl-9 pr-3 text-xs text-ink-900 placeholder:text-ink-400 focus:border-canopy-600 focus:bg-surface focus:outline-none"
                            />
                        </div>

                        <div className="max-h-48 space-y-1 overflow-y-auto rounded-xl border border-stone-line bg-canvas p-1.5">
                            {filteredSpecies.map((sp) => {
                                const active = speciesId === String(sp.id);
                                return (
                                    <button
                                        key={sp.id}
                                        type="button"
                                        onClick={() => {
                                            setSpeciesId(String(sp.id));
                                            if (!unknownSpecies || sp.id !== unknownSpecies.id) {
                                                setAiPendingSpecies(null);
                                            }
                                        }}
                                        className={`flex w-full items-center justify-between rounded-lg px-3 py-2 text-left transition-colors ${
                                            active
                                                ? 'bg-canopy-900 text-canvas'
                                                : 'text-ink-800 hover:bg-surface'
                                        }`}
                                    >
                                        <span className="text-xs font-semibold">{sp.name}</span>
                                        {sp.scientific_name && (
                                            <span
                                                className={`font-display text-[11px] italic ${
                                                    active ? 'text-canopy-200' : 'text-ink-400'
                                                }`}
                                            >
                                                {sp.scientific_name}
                                            </span>
                                        )}
                                    </button>
                                );
                            })}
                            {filteredSpecies.length === 0 && (
                                <p className="py-4 text-center text-xs text-ink-400">
                                    Nenhuma espécie corresponde a &ldquo;{speciesSearch}&rdquo;.
                                </p>
                            )}
                        </div>
                        {errors.species_id && (
                            <p className="mt-2 text-xs font-semibold text-status-risk">
                                {errors.species_id}
                            </p>
                        )}
                    </div>

                    {/* Card 4: Estado de Conservação + Porte + Notas */}
                    <div className="plate-card space-y-5 rounded-2xl p-5">
                        <div>
                            <span className="mb-2.5 block font-display text-base font-semibold text-ink-950">
                                4. Estado de conservação *
                            </span>
                            <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                {statuses.map((st) => {
                                    const active = statusId === String(st.id);
                                    const color = statusDotColor(st.name);
                                    return (
                                        <button
                                            key={st.id}
                                            type="button"
                                            onClick={() => setStatusId(String(st.id))}
                                            className={`flex flex-col items-start rounded-xl border p-3 text-left transition-all ${
                                                active
                                                    ? 'border-canopy-800 bg-canopy-50/70 ring-1 ring-canopy-800'
                                                    : 'border-stone-line bg-canvas hover:bg-surface'
                                            }`}
                                        >
                                            <span className="flex items-center gap-2 text-xs font-semibold text-ink-950">
                                                <span
                                                    className="h-2.5 w-2.5 rounded-full"
                                                    style={{ backgroundColor: color }}
                                                />
                                                {st.name}
                                            </span>
                                            {st.description && (
                                                <span className="mt-1 line-clamp-2 text-[11px] text-ink-500">
                                                    {st.description}
                                                </span>
                                            )}
                                        </button>
                                    );
                                })}
                            </div>
                            {errors.status_id && (
                                <p className="mt-2 text-xs font-semibold text-status-risk">
                                    {errors.status_id}
                                </p>
                            )}
                        </div>

                        {/* Porte */}
                        <div>
                            <span className="mb-2 block text-xs font-semibold text-ink-700">
                                Porte estimado
                            </span>
                            <div className="grid grid-cols-3 gap-2">
                                {[
                                    { val: 'Pequeno', sub: 'até 3 m' },
                                    { val: 'Médio', sub: '3 a 8 m' },
                                    { val: 'Grande', sub: 'acima de 8 m' },
                                ].map((opt) => {
                                    const active = size === opt.val;
                                    return (
                                        <button
                                            key={opt.val}
                                            type="button"
                                            onClick={() => setSize(active ? '' : opt.val)}
                                            className={`rounded-xl border px-3 py-2.5 text-center transition-colors ${
                                                active
                                                    ? 'border-canopy-900 bg-canopy-900 text-canvas'
                                                    : 'border-stone-line bg-canvas text-ink-800 hover:bg-surface'
                                            }`}
                                        >
                                            <span className="block text-xs font-semibold">
                                                {opt.val}
                                            </span>
                                            <span
                                                className={`block text-[10px] ${
                                                    active ? 'text-canopy-200' : 'text-ink-400'
                                                }`}
                                            >
                                                {opt.sub}
                                            </span>
                                        </button>
                                    );
                                })}
                            </div>
                        </div>

                        {/* Idade aproximada */}
                        <div>
                            <label
                                htmlFor="age_approx"
                                className="mb-1 block text-xs font-semibold text-ink-700"
                            >
                                Idade aproximada (anos, opcional)
                            </label>
                            <input
                                type="number"
                                id="age_approx"
                                name="age_approx"
                                min={0}
                                max={1000}
                                value={ageApprox}
                                onChange={(e) => setAgeApprox(e.target.value)}
                                placeholder="Ex: 15"
                                className="w-full rounded-xl border border-stone-line bg-canvas px-3.5 py-2.5 text-sm text-ink-900 placeholder:text-ink-400 focus:border-canopy-600 focus:bg-surface focus:outline-none"
                            />
                            {errors.age_approx && (
                                <p className="mt-1 text-xs font-semibold text-status-risk">
                                    {errors.age_approx}
                                </p>
                            )}
                        </div>

                        {/* Observações */}
                        <div>
                            <label
                                htmlFor="observations"
                                className="mb-1 block text-xs font-semibold text-ink-700"
                            >
                                Observações de campo (opcional)
                            </label>
                            <textarea
                                id="observations"
                                name="observations"
                                rows={3}
                                value={observations}
                                onChange={(e) => setObservations(e.target.value)}
                                placeholder="Floração atual, presença de ninhos, raízes levantando calçada, histórico de plantio..."
                                className="w-full rounded-xl border border-stone-line bg-canvas px-3.5 py-2.5 text-sm text-ink-900 placeholder:text-ink-400 focus:border-canopy-600 focus:bg-surface focus:outline-none"
                            />
                        </div>
                    </div>

                    {/* Botão Submit + Recompensa */}
                    <div className="space-y-3">
                        <button
                            type="submit"
                            disabled={compressing || submitting}
                            className="flex w-full items-center justify-center gap-2 rounded-2xl bg-canopy-900 px-6 py-4 text-sm font-semibold text-canvas shadow-sm transition-colors hover:bg-canopy-800 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {submitting ? (
                                <>
                                    <Loader2 className="h-4 w-4 animate-spin" />
                                    Salvando ficha botânica...
                                </>
                            ) : mode === 'create' ? (
                                isOffline ? (
                                    <>
                                        <WifiOff className="h-4.5 w-4.5" />
                                        Salvar na fila offline (sincronizar depois)
                                    </>
                                ) : (
                                    <>
                                        <TreePine className="h-4.5 w-4.5" />
                                        Publicar árvore no atlas
                                    </>
                                )
                            ) : (
                                <>
                                    <Check className="h-4.5 w-4.5" />
                                    Salvar alterações da ficha
                                </>
                            )}
                        </button>

                        {mode === 'create' && (
                            <p className="flex items-center justify-center gap-1.5 text-xs text-ink-500">
                                <Sparkles className="h-3.5 w-3.5 text-terracotta-500" />
                                Você receberá <strong className="text-canopy-800">+{pointsReward} pontos</strong> por esta contribuição aberta.
                            </p>
                        )}
                    </div>
                </div>
            </div>
        </form>
    );
}
