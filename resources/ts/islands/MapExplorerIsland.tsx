import React, { useEffect, useRef, useState, useCallback, useMemo } from 'react';
import L from 'leaflet';
import 'leaflet.markercluster';
import {
    Search,
    SlidersHorizontal,
    LocateFixed,
    Layers,
    Download,
    Plus,
    X,
    ExternalLink,
    Navigation,
    MapPin,
    TreePine,
    ChevronLeft,
    ChevronRight,
    RotateCcw,
    Maximize2,
    Loader2,
    Flame,
    AlertTriangle,
    Thermometer,
} from 'lucide-react';
import type { ClimateSnapshot, SpeciesItem, StatusItem, TreeMapItem } from '@/types';
import { apiFetch, appUrl, emitToast, searchPlace, type GeocodeResult } from '@/lib/api';
import { getStatusVisual } from '@/lib/status';
import { createMapTileLayer, MAP_TILE_CONFIGS, type MapTileStyle } from '@/lib/mapTiles';
import { CanvasHeatmapLayer, type HeatPoint } from '@/lib/heatmapLayer';

interface MapExplorerProps {
    species: SpeciesItem[];
    statuses: StatusItem[];
    isAuthenticated: boolean;
}

/**
 * Ilha Cartográfica Principal — Mapa Interativo Geoespacial (Green Air v4.1)
 * Provedores 100% gratuitos sem chave de API (Atlas Claro OSM, Cartográfico Esri e Satélite Esri),
 * suporte a Viewport Bounding Box (?bounds=s,w,n,e), pinos por status, GPS e exportação CSV/GeoJSON
 */
export default function MapExplorerIsland({ species, statuses, isAuthenticated }: MapExplorerProps) {
    const mapDivRef = useRef<HTMLDivElement>(null);
    const mapRef = useRef<L.Map | null>(null);
    const tileLayerRef = useRef<L.TileLayer | null>(null);
    const clusterRef = useRef<L.MarkerClusterGroup | null>(null);
    const heatmapRef = useRef<CanvasHeatmapLayer | null>(null);
    const gpsMarkerRef = useRef<L.Marker | null>(null);

    // Estado dos filtros e dados (lê ?species_id= e ?risk_only=1 da URL quando vindo da Enciclopédia/Alertas)
    const initialParams = typeof window !== 'undefined' ? new URLSearchParams(window.location.search) : null;
    const [trees, setTrees] = useState<TreeMapItem[]>([]);
    const [loading, setLoading] = useState(true);
    const [speciesId, setSpeciesId] = useState(() => initialParams?.get('species_id') || '');
    const [statusId, setStatusId] = useState(() => initialParams?.get('status_id') || '');
    const [sizeFilter, setSizeFilter] = useState('');
    const [searchText, setSearchText] = useState('');
    const [riskOnly, setRiskOnly] = useState(() => initialParams?.get('risk_only') === '1');
    const [showHeatmap, setShowHeatmap] = useState(false);
    const [boundsFilter, setBoundsFilter] = useState<string | null>(null);
    const [viewportMoved, setViewportMoved] = useState(false);
    const [climate, setClimate] = useState<ClimateSnapshot | null>(null);

    // Estado da UI cartográfica
    const [tileStyle, setTileStyle] = useState<MapTileStyle>('editorial');
    const [sidebarOpen, setSidebarOpen] = useState(true);
    const [mobileFiltersOpen, setMobileFiltersOpen] = useState(false);
    const [selectedTree, setSelectedTree] = useState<TreeMapItem | null>(null);
    const [locating, setLocating] = useState(false);

    // Busca de endereço (Nominatim)
    const [placeResults, setPlaceResults] = useState<GeocodeResult[]>([]);
    const [searchingPlace, setSearchingPlace] = useState(false);
    const boundsEnabledRef = useRef(false);

    // Sincroniza flag de bounding box ativo para o handler de moveend
    useEffect(() => {
        boundsEnabledRef.current = boundsFilter !== null;
    }, [boundsFilter]);

    const readCurrentBounds = (): string | null => {
        const map = mapRef.current;
        if (!map) return null;
        const b = map.getBounds();
        return [
            b.getSouth().toFixed(6),
            b.getWest().toFixed(6),
            b.getNorth().toFixed(6),
            b.getEast().toFixed(6),
        ].join(',');
    };

    // Inicializar instância única do Leaflet
    useEffect(() => {
        if (!mapDivRef.current || mapRef.current) return;

        const map = L.map(mapDivRef.current, {
            zoomControl: false,
            center: [-23.5505, -46.6333],
            zoom: 12,
        });

        L.control.zoom({ position: 'topright' }).addTo(map);

        tileLayerRef.current = createMapTileLayer('editorial').addTo(map);

        const cluster = L.markerClusterGroup({
            chunkedLoading: true,
            maxClusterRadius: 48,
            spiderfyOnMaxZoom: true,
            showCoverageOnHover: false,
            iconCreateFunction: (c) => {
                const count = c.getChildCount();
                const cls = count >= 50 ? 'ga-cluster-lg' : count >= 10 ? 'ga-cluster-md' : 'ga-cluster-sm';
                return L.divIcon({
                    html: `<div class="ga-cluster-badge ${cls}">${count}</div>`,
                    className: 'ga-cluster-icon',
                    iconSize: L.point(44, 44),
                });
            },
        });
        map.addLayer(cluster);

        mapRef.current = map;
        clusterRef.current = cluster;

        // Fecha card de seleção ao clicar em área vazia do mapa
        map.on('click', () => setSelectedTree(null));

        // Detecta movimentação do usuário para oferecer filtro espacial por área visível
        map.on('moveend', () => {
            if (boundsEnabledRef.current) {
                const b = map.getBounds();
                setBoundsFilter(
                    [
                        b.getSouth().toFixed(6),
                        b.getWest().toFixed(6),
                        b.getNorth().toFixed(6),
                        b.getEast().toFixed(6),
                    ].join(',')
                );
                setViewportMoved(false);
            } else {
                setViewportMoved(true);
            }
        });

        return () => {
            map.remove();
            mapRef.current = null;
            clusterRef.current = null;
            heatmapRef.current = null;
            tileLayerRef.current = null;
            gpsMarkerRef.current = null;
        };
    }, []);

    // Busca assíncrona de clima e qualidade do ar (não bloqueia carregamento do mapa)
    useEffect(() => {
        apiFetch<{ success: boolean; data: ClimateSnapshot }>('api/clima')
            .then((res) => {
                if (res.success && res.data?.available) {
                    setClimate(res.data);
                }
            })
            .catch(() => {
                // Opcional: falha silenciosa caso API externa esteja offline
            });
    }, []);

    // Alterna camada de mapa (Atlas Claro / Cartográfico / Satélite — todos sem API key)
    useEffect(() => {
        const map = mapRef.current;
        if (!map) return;

        if (tileLayerRef.current) {
            map.removeLayer(tileLayerRef.current);
        }
        tileLayerRef.current = createMapTileLayer(tileStyle).addTo(map);
    }, [tileStyle]);

    // Ajusta viewport do Leaflet quando sidebar abre/fecha
    useEffect(() => {
        const timer = window.setTimeout(() => {
            mapRef.current?.invalidateSize();
        }, 220);
        return () => window.clearTimeout(timer);
    }, [sidebarOpen]);

    // Monta query string atual de filtros (usada na API e nos downloads)
    const filterQuery = useMemo(() => {
        const params = new URLSearchParams();
        if (speciesId) params.set('species_id', speciesId);
        if (statusId) params.set('status_id', statusId);
        if (sizeFilter) params.set('size', sizeFilter);
        if (searchText.trim()) params.set('q', searchText.trim());
        if (riskOnly) params.set('risk_only', '1');
        if (boundsFilter) params.set('bounds', boundsFilter);
        return params.toString();
    }, [speciesId, statusId, sizeFilter, searchText, riskOnly, boundsFilter]);

    // Carrega árvores da API com debounce suave na busca textual
    const loadTrees = useCallback(async () => {
        setLoading(true);
        try {
            const endpoint = filterQuery ? `api/mapa/arvores?${filterQuery}` : 'api/mapa/arvores';
            const res = await apiFetch<{ success: boolean; data: TreeMapItem[]; total: number }>(endpoint);
            if (res.success) {
                setTrees(res.data);
            }
        } catch {
            emitToast('error', 'Não foi possível carregar os dados do mapa.');
        } finally {
            setLoading(false);
        }
    }, [filterQuery]);

    useEffect(() => {
        const timer = window.setTimeout(() => {
            loadTrees();
        }, 180);
        return () => window.clearTimeout(timer);
    }, [loadTrees]);

    // Renderiza marcadores coloridos por status no MarkerCluster
    useEffect(() => {
        const cluster = clusterRef.current;
        const map = mapRef.current;
        if (!cluster || !map) return;

        cluster.clearLayers();

        const bounds: L.LatLngExpression[] = [];

        trees.forEach((tree) => {
            const selected = selectedTree?.id === tree.id;
            const icon = L.divIcon({
                html: `<div class="ga-tree-pin ${selected ? 'is-selected' : ''}" style="background-color:${tree.status_color};"><div class="ga-tree-pin-dot"></div></div>`,
                className: 'ga-pin-wrapper',
                iconSize: [30, 30],
                iconAnchor: [15, 30],
            });

            const marker = L.marker([tree.latitude, tree.longitude], { icon });
            marker.on('click', (ev) => {
                L.DomEvent.stopPropagation(ev);
                setSelectedTree(tree);
                map.flyTo([tree.latitude, tree.longitude], Math.max(map.getZoom(), 16), {
                    duration: 0.65,
                });
            });

            cluster.addLayer(marker);
            bounds.push([tree.latitude, tree.longitude]);
        });

        // Na primeira carga com árvores disponíveis, enquadra automaticamente o inventário
        if (bounds.length > 0 && !selectedTree && !gpsMarkerRef.current && !filterQuery) {
            map.fitBounds(L.latLngBounds(bounds), { padding: [50, 50], maxZoom: 15 });
        }
    }, [trees, selectedTree, filterQuery]);

    // Sincroniza camada de Mapa de Calor (Heatmap Canvas nativo)
    useEffect(() => {
        const map = mapRef.current;
        if (!map) return;

        if (!showHeatmap) {
            if (heatmapRef.current) {
                map.removeLayer(heatmapRef.current);
                heatmapRef.current = null;
            }
            return;
        }

        const heatPoints: HeatPoint[] = trees.map((t) => {
            const weight =
                t.status_slug === 'risk'
                    ? 1.0
                    : t.status_slug === 'pruning' || t.status_slug === 'sick'
                      ? 0.85
                      : 0.6;
            return [t.latitude, t.longitude, weight];
        });

        if (!heatmapRef.current) {
            heatmapRef.current = new CanvasHeatmapLayer(heatPoints, {
                radius: 28,
                blur: 20,
                maxOpacity: 0.84,
            }).addTo(map);
        } else {
            heatmapRef.current.setLatLngs(heatPoints);
        }
    }, [showHeatmap, trees]);

    // Busca de endereço externo (Nominatim) sob demanda
    const handlePlaceSearch = async () => {
        if (searchText.trim().length < 3) return;
        setSearchingPlace(true);
        const results = await searchPlace(searchText);
        setPlaceResults(results);
        setSearchingPlace(false);
        if (results.length === 0) {
            emitToast('info', 'Nenhum endereço encontrado para essa busca.');
        }
    };

    const flyToPlace = (place: GeocodeResult) => {
        mapRef.current?.flyTo([place.lat, place.lng], 16, { duration: 0.9 });
        setPlaceResults([]);
    };

    const focusTree = (tree: TreeMapItem) => {
        setSelectedTree(tree);
        setMobileFiltersOpen(false);
        mapRef.current?.flyTo([tree.latitude, tree.longitude], 17, { duration: 0.75 });
    };

    const handleFitAll = () => {
        const map = mapRef.current;
        if (!map || trees.length === 0) return;
        const bounds = L.latLngBounds(trees.map((t) => [t.latitude, t.longitude] as L.LatLngExpression));
        map.fitBounds(bounds, { padding: [60, 60], maxZoom: 16 });
    };

    const handleLocateUser = () => {
        if (!('geolocation' in navigator)) {
            emitToast('error', 'Seu navegador não suporta geolocalização GPS.');
            return;
        }
        setLocating(true);
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                const { latitude, longitude } = pos.coords;
                const map = mapRef.current;
                if (map) {
                    if (gpsMarkerRef.current) {
                        map.removeLayer(gpsMarkerRef.current);
                    }
                    gpsMarkerRef.current = L.marker([latitude, longitude], {
                        icon: L.divIcon({
                            html: '<div class="ga-gps-dot"></div>',
                            className: 'ga-pin-wrapper',
                            iconSize: [16, 16],
                            iconAnchor: [8, 8],
                        }),
                    }).addTo(map);
                    map.flyTo([latitude, longitude], 16, { duration: 0.85 });
                }
                setLocating(false);
            },
            () => {
                emitToast('error', 'Não foi possível obter sua localização. Verifique a permissão de GPS.');
                setLocating(false);
            },
            { enableHighAccuracy: true, timeout: 9000 }
        );
    };

    const resetFilters = () => {
        setSpeciesId('');
        setStatusId('');
        setSizeFilter('');
        setSearchText('');
        setRiskOnly(false);
        setBoundsFilter(null);
        setPlaceResults([]);
    };

    const activeFilterCount = [
        speciesId,
        statusId,
        sizeFilter,
        searchText.trim(),
        riskOnly ? '1' : '',
    ].filter(Boolean).length;

    // Contagem por status para legenda dinâmica
    const statusBreakdown = useMemo(() => {
        const mapCounts = new Map<string, { name: string; color: string; count: number }>();
        statuses.forEach((st) => {
            const vis = getStatusVisual(st.name);
            mapCounts.set(st.name, { name: st.name, color: vis.color, count: 0 });
        });
        trees.forEach((t) => {
            const entry = mapCounts.get(t.status_name);
            if (entry) entry.count += 1;
        });
        return Array.from(mapCounts.values());
    }, [statuses, trees]);

    const exportUrl = (format: 'geojson' | 'csv') => {
        const qs = new URLSearchParams(filterQuery);
        qs.set('format', format);
        return appUrl(`api/arvores/export?${qs.toString()}`);
    };

    return (
        <div className="relative flex h-[calc(100vh-4rem)] w-full overflow-hidden bg-surface-subtle">
            {/* Painel Lateral Explorador (Desktop) */}
            <aside
                className={`relative z-30 hidden h-full shrink-0 flex-col border-r border-line bg-surface transition-all duration-200 md:flex ${
                    sidebarOpen ? 'w-[370px]' : 'w-0 overflow-hidden border-r-0'
                }`}
            >
                {/* Cabeçalho do Painel */}
                <div className="border-b border-line bg-canvas px-5 py-4">
                    <div className="flex items-center justify-between">
                        <div>
                            <p className="font-mono text-[10px] font-semibold uppercase tracking-[0.16em] text-canopy-700">
                                Atlas Geoespacial
                            </p>
                            <h1 className="font-display text-xl font-semibold text-ink-950">
                                Explorar Árvores
                            </h1>
                        </div>
                        <span className="inline-flex items-center gap-1.5 rounded-full border border-canopy-200 bg-canopy-50 px-2.5 py-1 font-mono text-xs font-semibold text-canopy-900 tabular-nums">
                            {loading ? <Loader2 className="h-3.5 w-3.5 animate-spin" /> : trees.length}
                        </span>
                    </div>

                    {/* Busca inteligente (Espécie, endereço cadastrado ou lugar Nominatim) */}
                    <div className="mt-3.5 flex gap-1.5">
                        <div className="relative flex-1">
                            <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
                            <input
                                type="text"
                                value={searchText}
                                onChange={(e) => setSearchText(e.target.value)}
                                onKeyDown={(e) => {
                                    if (e.key === 'Enter') {
                                        e.preventDefault();
                                        handlePlaceSearch();
                                    }
                                }}
                                placeholder="Espécie, bairro ou rua..."
                                className="w-full rounded-xl border border-line bg-surface py-2 pl-9 pr-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-canopy-600 focus:outline-none focus:ring-2 focus:ring-canopy-500/15"
                            />
                        </div>
                        <button
                            type="button"
                            onClick={handlePlaceSearch}
                            disabled={searchingPlace || searchText.trim().length < 3}
                            title="Buscar rua ou bairro no mapa"
                            className="inline-flex items-center justify-center rounded-xl border border-line bg-surface px-3 text-xs font-semibold text-ink-700 hover:bg-surface-subtle disabled:opacity-40"
                        >
                            {searchingPlace ? <Loader2 className="h-4 w-4 animate-spin" /> : <MapPin className="h-4 w-4" />}
                        </button>
                    </div>

                    {/* Sugestões de endereço externo */}
                    {placeResults.length > 0 && (
                        <div className="mt-2 overflow-hidden rounded-xl border border-line bg-surface shadow-md">
                            <div className="flex items-center justify-between border-b border-line bg-canvas px-3 py-1.5 text-[10px] font-semibold uppercase tracking-wider text-ink-400">
                                <span>Ir para endereço</span>
                                <button type="button" onClick={() => setPlaceResults([])}>
                                    <X className="h-3 w-3" />
                                </button>
                            </div>
                            <ul className="max-h-36 divide-y divide-line overflow-y-auto">
                                {placeResults.map((p, idx) => (
                                    <li key={idx}>
                                        <button
                                            type="button"
                                            onClick={() => flyToPlace(p)}
                                            className="flex w-full items-start gap-2 px-3 py-2 text-left text-xs text-ink-700 hover:bg-canopy-50"
                                        >
                                            <MapPin className="mt-0.5 h-3.5 w-3.5 shrink-0 text-canopy-700" />
                                            <span className="line-clamp-2">{p.displayName}</span>
                                        </button>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )}
                </div>

                {/* Filtros Estruturados */}
                <div className="space-y-3 border-b border-line px-5 py-4">
                    <div className="grid grid-cols-1 gap-2.5">
                        <select
                            aria-label="Filtrar por espécie"
                            value={speciesId}
                            onChange={(e) => setSpeciesId(e.target.value)}
                            className="w-full rounded-xl border border-line bg-canvas px-3 py-2 text-xs font-medium text-ink-800 focus:border-canopy-600 focus:outline-none"
                        >
                            <option value="">Todas as espécies ({species.length})</option>
                            {species.map((sp) => (
                                <option key={sp.id} value={sp.id}>
                                    {sp.name}
                                    {sp.scientific_name ? ` — ${sp.scientific_name}` : ''}
                                </option>
                            ))}
                        </select>

                        <div className="grid grid-cols-2 gap-2">
                            <select
                                aria-label="Filtrar por status"
                                value={statusId}
                                onChange={(e) => setStatusId(e.target.value)}
                                className="w-full rounded-xl border border-line bg-canvas px-3 py-2 text-xs font-medium text-ink-800 focus:border-canopy-600 focus:outline-none"
                            >
                                <option value="">Todos os status</option>
                                {statuses.map((st) => (
                                    <option key={st.id} value={st.id}>
                                        {st.name}
                                    </option>
                                ))}
                            </select>

                            <select
                                aria-label="Filtrar por porte"
                                value={sizeFilter}
                                onChange={(e) => setSizeFilter(e.target.value)}
                                className="w-full rounded-xl border border-line bg-canvas px-3 py-2 text-xs font-medium text-ink-800 focus:border-canopy-600 focus:outline-none"
                            >
                                <option value="">Todos os portes</option>
                                <option value="Pequeno">Pequeno</option>
                                <option value="Médio">Médio</option>
                                <option value="Grande">Grande</option>
                            </select>
                        </div>
                    </div>

                    {/* Legenda semântica + reset */}
                    <div className="flex flex-wrap items-center justify-between gap-2 pt-1">
                        <div className="flex flex-wrap gap-x-3 gap-y-1">
                            {statusBreakdown.map((item) => (
                                <span
                                    key={item.name}
                                    className="inline-flex items-center gap-1.5 text-[11px] text-ink-600"
                                >
                                    <span
                                        className="h-2.5 w-2.5 rounded-full"
                                        style={{ backgroundColor: item.color }}
                                    />
                                    <span>{item.name}</span>
                                    <span className="font-mono text-[10px] text-ink-400">
                                        ({item.count})
                                    </span>
                                </span>
                            ))}
                        </div>
                        {activeFilterCount > 0 && (
                            <button
                                type="button"
                                onClick={resetFilters}
                                className="inline-flex items-center gap-1 text-[11px] font-semibold text-terracotta-600 hover:underline"
                            >
                                <RotateCcw className="h-3 w-3" /> Limpar
                            </button>
                        )}
                    </div>
                </div>

                {/* Lista Sincronizada de Espécimes */}
                <div className="flex-1 overflow-y-auto px-3 py-3">
                    {loading ? (
                        <div className="flex flex-col items-center justify-center gap-2 py-14 text-xs text-ink-400">
                            <Loader2 className="h-5 w-5 animate-spin text-canopy-700" />
                            <span>Sincronizando pontos geoespaciais...</span>
                        </div>
                    ) : trees.length === 0 ? (
                        <div className="px-4 py-12 text-center">
                            <TreePine className="mx-auto h-8 w-8 text-line-strong" />
                            <p className="mt-3 text-sm font-medium text-ink-700">
                                Nenhuma árvore encontrada
                            </p>
                            <p className="mt-1 text-xs text-ink-400">
                                Tente ampliar os filtros ou cadastre o primeiro exemplar desta região.
                            </p>
                        </div>
                    ) : (
                        <ul className="space-y-1.5">
                            {trees.slice(0, 80).map((tree) => {
                                const isSel = selectedTree?.id === tree.id;
                                return (
                                    <li key={tree.id}>
                                        <button
                                            type="button"
                                            onClick={() => focusTree(tree)}
                                            className={`flex w-full items-center gap-3 rounded-xl border p-2.5 text-left transition-all ${
                                                isSel
                                                    ? 'border-canopy-600 bg-canopy-50/70 shadow-xs'
                                                    : 'border-transparent hover:border-line hover:bg-canvas'
                                            }`}
                                        >
                                            <img
                                                src={tree.thumb_url || tree.photo_url}
                                                alt={tree.species_name}
                                                loading="lazy"
                                                className="h-12 w-12 shrink-0 rounded-lg object-cover bg-surface-subtle"
                                            />
                                            <div className="min-w-0 flex-1">
                                                <div className="flex items-center justify-between gap-2">
                                                    <p className="truncate font-display text-sm font-semibold text-ink-950">
                                                        {tree.species_name}
                                                    </p>
                                                    <span className="font-mono text-[10px] text-ink-400">
                                                        {tree.code}
                                                    </span>
                                                </div>
                                                <p className="mt-0.5 truncate text-xs text-ink-500">
                                                    {tree.address || `${tree.latitude.toFixed(4)}, ${tree.longitude.toFixed(4)}`}
                                                </p>
                                                <div className="mt-1 flex items-center gap-2">
                                                    <span className="inline-flex items-center gap-1 text-[11px] font-medium text-ink-700">
                                                        <span
                                                            className="h-2 w-2 rounded-full"
                                                            style={{ backgroundColor: tree.status_color }}
                                                        />
                                                        {tree.status_name}
                                                    </span>
                                                    {tree.size && (
                                                        <span className="text-[11px] text-ink-400">
                                                            · {tree.size}
                                                        </span>
                                                    )}
                                                </div>
                                            </div>
                                        </button>
                                    </li>
                                );
                            })}
                        </ul>
                    )}
                </div>

                {/* Rodapé de Dados Abertos e Ação */}
                <div className="flex items-center justify-between gap-2 border-t border-line bg-canvas px-4 py-3">
                    <div className="flex items-center gap-1.5">
                        <a
                            href={exportUrl('geojson')}
                            className="inline-flex items-center gap-1 rounded-lg border border-line bg-surface px-2.5 py-1.5 text-[11px] font-semibold text-ink-700 hover:bg-surface-subtle"
                            title="Baixar pontos filtrados em GeoJSON"
                        >
                            <Download className="h-3.5 w-3.5 text-canopy-700" /> GeoJSON
                        </a>
                        <a
                            href={exportUrl('csv')}
                            className="inline-flex items-center gap-1 rounded-lg border border-line bg-surface px-2.5 py-1.5 text-[11px] font-semibold text-ink-700 hover:bg-surface-subtle"
                            title="Baixar tabela filtrada em CSV"
                        >
                            <Download className="h-3.5 w-3.5 text-canopy-700" /> CSV
                        </a>
                    </div>
                    <a
                        href={appUrl(isAuthenticated ? 'cadastrar-arvore' : 'login')}
                        className="inline-flex items-center gap-1 rounded-lg bg-canopy-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-canopy-900"
                    >
                        <Plus className="h-3.5 w-3.5" /> Catalogar
                    </a>
                </div>
            </aside>

            {/* Botão Recolher/Expandir Sidebar (Desktop) */}
            <button
                type="button"
                onClick={() => setSidebarOpen((v) => !v)}
                className="absolute left-0 top-1/2 z-30 hidden -translate-y-1/2 items-center justify-center rounded-r-xl border border-l-0 border-line bg-surface py-3 pl-1 pr-1.5 text-ink-600 shadow-md transition-all hover:text-canopy-900 md:flex"
                style={{ left: sidebarOpen ? '370px' : '0px' }}
                aria-label={sidebarOpen ? 'Recolher painel' : 'Expandir painel'}
            >
                {sidebarOpen ? <ChevronLeft className="h-4 w-4" /> : <ChevronRight className="h-4 w-4" />}
            </button>

            {/* Área Principal do Mapa */}
            <div className="relative flex-1">
                <div ref={mapDivRef} className="h-full w-full" />

                {/* Barra Superior Flutuante (Mobile + Seletor de Camadas) */}
                <div className="pointer-events-none absolute left-4 right-16 top-4 z-20 flex flex-wrap items-center justify-between gap-2">
                    {/* Botão Filtros Mobile */}
                    <button
                        type="button"
                        onClick={() => setMobileFiltersOpen(true)}
                        className="pointer-events-auto inline-flex items-center gap-2 rounded-xl border border-line bg-surface px-3.5 py-2 text-xs font-semibold text-ink-900 shadow-md md:hidden"
                    >
                        <SlidersHorizontal className="h-4 w-4 text-canopy-700" />
                        Filtros
                        {activeFilterCount > 0 && (
                            <span className="rounded-full bg-canopy-800 px-1.5 py-0.5 font-mono text-[10px] text-white">
                                {activeFilterCount}
                            </span>
                        )}
                    </button>

                    {/* Seletor de Camada Base (Atlas Claro / Cartográfico / Satélite — sem API key) */}
                    <div className="pointer-events-auto flex flex-wrap items-center gap-2">
                        <div className="inline-flex items-center gap-1 rounded-xl border border-line bg-surface/95 p-1 shadow-md backdrop-blur-sm">
                            <Layers className="ml-2 mr-1 h-3.5 w-3.5 text-ink-400" />
                            {(Object.keys(MAP_TILE_CONFIGS) as MapTileStyle[]).map((key) => (
                                <button
                                    key={key}
                                    type="button"
                                    onClick={() => setTileStyle(key)}
                                    className={`rounded-lg px-2.5 py-1 text-xs font-medium transition-colors ${
                                        tileStyle === key
                                            ? 'bg-canopy-900 text-white'
                                            : 'text-ink-600 hover:bg-surface-subtle hover:text-ink-950'
                                    }`}
                                >
                                    {MAP_TILE_CONFIGS[key].label}
                                </button>
                            ))}
                        </div>

                        {/* Toggle Mapa de Calor (Densidade / Ilhas de Calor) */}
                        <button
                            type="button"
                            onClick={() => setShowHeatmap((v) => !v)}
                            aria-pressed={showHeatmap}
                            className={`inline-flex items-center gap-1.5 rounded-xl border px-3 py-1.5 text-xs font-semibold shadow-md backdrop-blur-sm transition-colors ${
                                showHeatmap
                                    ? 'border-terracotta-600 bg-terracotta-600 text-white'
                                    : 'border-line bg-surface/95 text-ink-800 hover:bg-surface-subtle'
                            }`}
                            title="Alternar mapa de calor de arborização"
                        >
                            <Flame className="h-3.5 w-3.5" />
                            Mapa de Calor
                        </button>

                        {/* Filtro Rápido: Árvores em Risco / Poda (Gestão Municipal) */}
                        <button
                            type="button"
                            onClick={() => {
                                setRiskOnly((v) => !v);
                                if (!riskOnly) setStatusId('');
                            }}
                            aria-pressed={riskOnly}
                            className={`inline-flex items-center gap-1.5 rounded-xl border px-3 py-1.5 text-xs font-semibold shadow-md backdrop-blur-sm transition-colors ${
                                riskOnly
                                    ? 'border-red-700 bg-red-600 text-white'
                                    : 'border-line bg-surface/95 text-ink-800 hover:bg-surface-subtle'
                            }`}
                            title="Destacar árvores em risco de queda, doentes ou precisando de poda"
                        >
                            <AlertTriangle className="h-3.5 w-3.5" />
                            Risco / Poda
                        </button>

                        {/* Pílula Climática & AQI em Tempo Real (Desktop) */}
                        {climate && climate.temperature_c !== null && (
                            <div
                                className="hidden items-center gap-2 rounded-xl border border-line bg-surface/95 px-3 py-1.5 text-xs shadow-md backdrop-blur-sm xl:inline-flex"
                                title={`Clima em ${climate.city} (${climate.provider}) — Qualidade do ar: ${climate.aqi_label}`}
                            >
                                <Thermometer className="h-3.5 w-3.5 text-terracotta-600" />
                                <span className="font-mono font-semibold text-ink-900 tabular-nums">
                                    {climate.temperature_c.toFixed(1)}°C
                                </span>
                                <span className="text-ink-300">|</span>
                                <span className="inline-flex items-center gap-1 font-medium text-ink-700">
                                    <span
                                        className="h-2 w-2 rounded-full"
                                        style={{ backgroundColor: climate.aqi_color }}
                                    />
                                    Ar: {climate.aqi_label}
                                </span>
                            </div>
                        )}

                        {/* Controle de Bounding Box Espacial (Buscar nesta área) */}
                        {boundsFilter ? (
                            <button
                                type="button"
                                onClick={() => {
                                    setBoundsFilter(null);
                                    setViewportMoved(false);
                                }}
                                className="inline-flex items-center gap-1.5 rounded-xl border border-canopy-700 bg-canopy-900 px-3 py-1.5 text-xs font-semibold text-white shadow-md hover:bg-canopy-800"
                                title="Desativar filtro por área visível e mostrar todas as árvores"
                            >
                                <MapPin className="h-3.5 w-3.5" />
                                Filtrando área visível
                                <X className="h-3.5 w-3.5 opacity-80" />
                            </button>
                        ) : (
                            viewportMoved && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        const current = readCurrentBounds();
                                        if (current) {
                                            setBoundsFilter(current);
                                            setViewportMoved(false);
                                        }
                                    }}
                                    className="animate-fade-up inline-flex items-center gap-1.5 rounded-xl border border-line bg-surface/95 px-3 py-1.5 text-xs font-semibold text-canopy-900 shadow-md backdrop-blur-sm hover:bg-canopy-50"
                                >
                                    <Search className="h-3.5 w-3.5 text-canopy-700" />
                                    Buscar nesta área
                                </button>
                            )
                        )}
                    </div>
                </div>

                {/* Controles Flutuantes Direita Inferior (GPS + Enquadrar) */}
                <div className="absolute bottom-6 right-4 z-20 flex flex-col gap-2">
                    <button
                        type="button"
                        onClick={handleFitAll}
                        title="Enquadrar todas as árvores filtradas"
                        className="flex h-10 w-10 items-center justify-center rounded-xl border border-line bg-surface text-ink-700 shadow-md hover:bg-canopy-50 hover:text-canopy-900"
                    >
                        <Maximize2 className="h-4 w-4" />
                    </button>
                    <button
                        type="button"
                        onClick={handleLocateUser}
                        disabled={locating}
                        title="Centralizar na minha localização (GPS)"
                        className="flex h-10 w-10 items-center justify-center rounded-xl border border-line bg-surface text-canopy-800 shadow-md hover:bg-canopy-50 disabled:opacity-60"
                    >
                        {locating ? (
                            <Loader2 className="h-4 w-4 animate-spin" />
                        ) : (
                            <LocateFixed className="h-4 w-4" />
                        )}
                    </button>
                </div>

                {/* Card Editorial de Detalhe Rápido (quando um marcador é selecionado) */}
                {selectedTree && (
                    <div className="animate-fade-up absolute bottom-5 left-4 right-16 z-30 max-w-md sm:left-6 sm:right-auto">
                        <div className="overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl">
                            <div className="relative h-40 w-full bg-surface-subtle">
                                <img
                                    src={selectedTree.photo_url}
                                    alt={selectedTree.species_name}
                                    className="h-full w-full object-cover"
                                />
                                <button
                                    type="button"
                                    onClick={() => setSelectedTree(null)}
                                    className="absolute right-2.5 top-2.5 flex h-8 w-8 items-center justify-center rounded-full bg-ink-950/65 text-white backdrop-blur-xs hover:bg-ink-950"
                                    aria-label="Fechar prévia"
                                >
                                    <X className="h-4 w-4" />
                                </button>
                                <span className="absolute bottom-2.5 left-3 rounded-md bg-ink-950/75 px-2 py-0.5 font-mono text-[11px] font-medium text-white backdrop-blur-xs">
                                    {selectedTree.code}
                                </span>
                            </div>

                            <div className="p-4">
                                <div className="flex items-start justify-between gap-3">
                                    <div className="min-w-0">
                                        <h2 className="truncate font-display text-lg font-semibold text-ink-950">
                                            {selectedTree.species_name}
                                        </h2>
                                        {selectedTree.scientific_name && (
                                            <p className="truncate font-display text-xs italic text-ink-500">
                                                {selectedTree.scientific_name}
                                            </p>
                                        )}
                                    </div>
                                    <span
                                        className={`shrink-0 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold ${
                                            getStatusVisual(selectedTree.status_name).badgeClass
                                        }`}
                                    >
                                        {selectedTree.status_name}
                                    </span>
                                </div>

                                <div className="mt-3 space-y-1 text-xs text-ink-600">
                                    {selectedTree.address && (
                                        <p className="flex items-start gap-1.5">
                                            <MapPin className="mt-0.5 h-3.5 w-3.5 shrink-0 text-canopy-700" />
                                            <span className="line-clamp-2">{selectedTree.address}</span>
                                        </p>
                                    )}
                                    <p className="font-mono text-[11px] text-ink-400 tabular-nums">
                                        {selectedTree.latitude.toFixed(6)}°, {selectedTree.longitude.toFixed(6)}°
                                        {selectedTree.size ? ` · Porte ${selectedTree.size}` : ''}
                                    </p>
                                </div>

                                <div className="mt-4 flex items-center gap-2">
                                    <a
                                        href={selectedTree.detail_url}
                                        className="flex flex-1 items-center justify-center gap-1.5 rounded-xl bg-canopy-800 px-3.5 py-2 text-xs font-semibold text-white hover:bg-canopy-900"
                                    >
                                        Ver ficha completa <ExternalLink className="h-3.5 w-3.5" />
                                    </a>
                                    <a
                                        href={`https://www.google.com/maps/dir/?api=1&destination=${selectedTree.latitude},${selectedTree.longitude}`}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="inline-flex items-center justify-center gap-1 rounded-xl border border-line bg-canvas px-3 py-2 text-xs font-semibold text-ink-800 hover:bg-surface-subtle"
                                        title="Abrir rotas no Google Maps"
                                    >
                                        <Navigation className="h-3.5 w-3.5 text-canopy-700" /> Rotas
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                )}
            </div>

            {/* Bottom Sheet de Filtros (Mobile) */}
            {mobileFiltersOpen && (
                <div className="fixed inset-0 z-50 flex items-end bg-ink-950/50 md:hidden">
                    <div className="animate-fade-up max-h-[82vh] w-full overflow-y-auto rounded-t-3xl border-t border-line bg-surface p-5 shadow-2xl">
                        <div className="mb-4 flex items-center justify-between">
                            <div>
                                <h2 className="font-display text-lg font-semibold text-ink-950">
                                    Filtrar Atlas
                                </h2>
                                <p className="text-xs text-ink-500">
                                    {trees.length} árvore(s) correspondente(s)
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setMobileFiltersOpen(false)}
                                className="rounded-lg p-1.5 text-ink-500 hover:bg-surface-subtle"
                            >
                                <X className="h-5 w-5" />
                            </button>
                        </div>

                        <div className="space-y-3">
                            <input
                                type="text"
                                value={searchText}
                                onChange={(e) => setSearchText(e.target.value)}
                                placeholder="Buscar espécie ou endereço..."
                                className="w-full rounded-xl border border-line bg-canvas px-3.5 py-2.5 text-sm"
                            />
                            <select
                                value={speciesId}
                                onChange={(e) => setSpeciesId(e.target.value)}
                                className="w-full rounded-xl border border-line bg-canvas px-3.5 py-2.5 text-sm"
                            >
                                <option value="">Todas as espécies</option>
                                {species.map((sp) => (
                                    <option key={sp.id} value={sp.id}>
                                        {sp.name}
                                    </option>
                                ))}
                            </select>
                            <select
                                value={statusId}
                                onChange={(e) => setStatusId(e.target.value)}
                                className="w-full rounded-xl border border-line bg-canvas px-3.5 py-2.5 text-sm"
                            >
                                <option value="">Todos os status</option>
                                {statuses.map((st) => (
                                    <option key={st.id} value={st.id}>
                                        {st.name}
                                    </option>
                                ))}
                            </select>
                            <select
                                value={sizeFilter}
                                onChange={(e) => setSizeFilter(e.target.value)}
                                className="w-full rounded-xl border border-line bg-canvas px-3.5 py-2.5 text-sm"
                            >
                                <option value="">Todos os portes</option>
                                <option value="Pequeno">Pequeno</option>
                                <option value="Médio">Médio</option>
                                <option value="Grande">Grande</option>
                            </select>

                            <div className="flex gap-2 pt-2">
                                {activeFilterCount > 0 && (
                                    <button
                                        type="button"
                                        onClick={resetFilters}
                                        className="rounded-xl border border-line px-4 py-2.5 text-sm font-medium text-ink-700"
                                    >
                                        Limpar
                                    </button>
                                )}
                                <button
                                    type="button"
                                    onClick={() => setMobileFiltersOpen(false)}
                                    className="flex-1 rounded-xl bg-canopy-800 px-4 py-2.5 text-sm font-semibold text-white"
                                >
                                    Aplicar ({trees.length})
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
}
