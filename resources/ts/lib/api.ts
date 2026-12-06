/**
 * Cliente HTTP tipado e utilitários de geocodificação — Green Air v4.0
 * Injeta automaticamente X-CSRF-TOKEN e resolve URLs com BASE_URL (XAMPP)
 */

/**
 * Obtém a URL base configurada na meta tag do layout PHP
 */
export function getBaseUrl(): string {
    const raw = document.querySelector<HTMLMetaElement>('meta[name="base-url"]')?.content || '/';
    return raw.endsWith('/') ? raw : `${raw}/`;
}

/**
 * Monta URL absoluta para uma rota ou endpoint interno
 */
export function appUrl(path = ''): string {
    return `${getBaseUrl()}${path.replace(/^\/+/, '')}`;
}

/** Alias semântico usado nas ilhas */
export const buildUrl = appUrl;

/**
 * Obtém o token CSRF atual da sessão
 */
export function getCsrfToken(): string {
    return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content || '';
}

/**
 * Executa requisição JSON autenticada com headers de segurança e CSRF
 */
export async function apiFetch<T = unknown>(
    path: string,
    options: RequestInit = {}
): Promise<T> {
    const headers = new Headers(options.headers || {});
    headers.set('Accept', 'application/json');
    headers.set('X-Requested-With', 'XMLHttpRequest');

    const method = (options.method || 'GET').toUpperCase();
    if (method !== 'GET' && method !== 'HEAD') {
        headers.set('X-CSRF-TOKEN', getCsrfToken());
        if (!(options.body instanceof FormData) && !headers.has('Content-Type')) {
            headers.set('Content-Type', 'application/json');
        }
    }

    const response = await fetch(appUrl(path), {
        credentials: 'same-origin',
        ...options,
        headers,
    });

    const payload = await response.json().catch(() => ({
        success: false,
        message: 'Resposta inesperada do servidor.',
    }));

    if (!response.ok) {
        const message = (payload as { message?: string })?.message || `Erro HTTP ${response.status}`;
        throw new Error(message);
    }

    return payload as T;
}

/**
 * Dispara um toast global tratado pela ilha ToastHostIsland
 */
export function emitToast(type: 'success' | 'error' | 'info', message: string): void {
    window.dispatchEvent(
        new CustomEvent('greenair:toast', {
            detail: { type, message },
        })
    );
}

/**
 * Geocodificação reversa via Nominatim (OpenStreetMap)
 * Converte coordenadas GPS em endereço legível em PT-BR
 */
export async function reverseGeocode(lat: number, lng: number, signal?: AbortSignal): Promise<string | null> {
    try {
        const url = `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lng)}&zoom=18&addressdetails=1`;
        const res = await fetch(url, {
            headers: { 'Accept-Language': 'pt-BR,pt;q=0.9' },
            signal,
        });
        if (!res.ok) return null;
        const data = await res.json();
        const addr = data?.address;
        if (!addr) return data?.display_name || null;

        const road = addr.road || addr.pedestrian || addr.footway || addr.park || '';
        const number = addr.house_number ? `, ${addr.house_number}` : '';
        const suburb = addr.suburb || addr.neighbourhood || addr.quarter || '';
        const city = addr.city || addr.town || addr.village || addr.municipality || '';

        const parts = [`${road}${number}`.trim(), suburb, city].filter(Boolean);
        return parts.length > 0 ? parts.join(' — ') : (data.display_name || null);
    } catch {
        return null;
    }
}

export interface NominatimPlace {
    display_name: string;
    lat: number;
    lon: number;
}

export interface GeocodeResult {
    displayName: string;
    lat: number;
    lng: number;
}

/**
 * Busca geográfica de endereço/local via Nominatim (OpenStreetMap)
 */
export async function geocodeAddress(query: string, signal?: AbortSignal): Promise<NominatimPlace[]> {
    const clean = query.trim();
    if (clean.length < 3) return [];

    try {
        const url = `https://nominatim.openstreetmap.org/search?format=jsonv2&limit=5&countrycodes=br&q=${encodeURIComponent(clean)}`;
        const res = await fetch(url, {
            headers: { 'Accept-Language': 'pt-BR,pt;q=0.9' },
            signal,
        });
        if (!res.ok) return [];
        const list = await res.json();
        if (!Array.isArray(list)) return [];

        return list.map((item: { display_name: string; lat: string; lon: string }) => ({
            display_name: item.display_name,
            lat: parseFloat(item.lat),
            lon: parseFloat(item.lon),
        }));
    } catch {
        return [];
    }
}

/**
 * Wrapper normalizado de geocodificação de endereços (camelCase)
 */
export async function searchPlace(query: string, signal?: AbortSignal): Promise<GeocodeResult[]> {
    const list = await geocodeAddress(query, signal);
    return list.map((item) => ({
        displayName: item.display_name,
        lat: item.lat,
        lng: item.lon,
    }));
}
