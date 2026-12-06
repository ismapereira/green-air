import L from 'leaflet';

/**
 * Provedores de Mapas (Tiles) 100% Gratuitos e Sem Chave de API — Green Air v4.0
 * Substitui CARTO (que passou a exigir API Key) por OpenStreetMap Editorial + Esri público
 */

export type MapTileStyle = 'editorial' | 'topo' | 'satellite';

export interface MapTileConfig {
    label: string;
    url: string;
    attribution: string;
    maxZoom: number;
    className?: string;
}

export const MAP_TILE_CONFIGS: Record<MapTileStyle, MapTileConfig> = {
    editorial: {
        label: 'Atlas Claro',
        url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        maxZoom: 19,
        // Suaviza o contraste do OSM padrão para harmonizar com a paleta "Herbário Contemporâneo"
        className: 'ga-tiles-editorial',
    },
    topo: {
        label: 'Cartográfico',
        url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}',
        attribution: 'Tiles &copy; Esri &mdash; World Topo Map',
        maxZoom: 19,
    },
    satellite: {
        label: 'Satélite',
        url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
        attribution: 'Tiles &copy; Esri &mdash; World Imagery',
        maxZoom: 19,
    },
};

/**
 * Instancia uma camada de tiles Leaflet pronta para uso (sem dependência de API key)
 */
export function createMapTileLayer(style: MapTileStyle = 'editorial'): L.TileLayer {
    const cfg = MAP_TILE_CONFIGS[style];
    return L.tileLayer(cfg.url, {
        attribution: cfg.attribution,
        maxZoom: cfg.maxZoom,
        className: cfg.className || '',
    });
}
