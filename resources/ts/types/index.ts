/**
 * Contratos TypeScript compartilhados entre o backend PHP e as Ilhas React 19
 * Green Air v4.0
 */

export interface UserSession {
    id: number;
    name: string;
    email: string;
    photo: string | null;
    role: 'user' | 'moderator' | 'admin';
    level_name: string;
    points: number;
}

export interface SpeciesItem {
    id: number;
    name: string;
    scientific_name: string | null;
}

export type SpeciesOption = SpeciesItem;

export interface StatusItem {
    id: number;
    name: string;
    description: string | null;
}

export type StatusOption = StatusItem;

export type TreeStatusSlug = 'healthy' | 'pruning' | 'risk' | 'sick' | 'other';

export interface TreeMapItem {
    id: number;
    code: string;
    latitude: number;
    longitude: number;
    species_id: number;
    species_name: string;
    scientific_name: string | null;
    status_id: number;
    status_name: string;
    status_slug: TreeStatusSlug;
    status_color: string;
    size: string | null;
    age_approx: number | null;
    address: string | null;
    observations: string | null;
    user_name: string;
    created_at: string;
    photo_url: string;
    thumb_url?: string;
    detail_url: string;
}

export type MapTree = TreeMapItem;

export interface TreeFormInitial {
    species_id: number | string;
    status_id: number | string;
    latitude: string;
    longitude: string;
    address: string;
    size: string;
    age_approx: string;
    observations: string;
    photo_url: string | null;
}

export interface NotificationItem {
    id: number;
    user_id?: number;
    type: string;
    title: string;
    message: string;
    link: string | null;
    is_read: number | boolean;
    created_at: string;
}

export interface TreeSuggestionItem {
    id: number;
    user_name: string;
    suggestion: string;
    status: 'pending' | 'approved' | 'rejected';
    created_at: string;
}

export interface TreeHistoryItem {
    id: number;
    event_type: string;
    user_name: string | null;
    previous_status_name: string | null;
    new_status_name: string | null;
    notes: string | null;
    photo_url: string | null;
    thumb_url: string | null;
    created_at: string;
}

export interface ClimateSnapshot {
    available: boolean;
    provider: string;
    city: string;
    temperature_c: number | null;
    feels_like_c: number | null;
    humidity: number | null;
    wind_kmh: number | null;
    description: string | null;
    aqi: number | null;
    aqi_label: string;
    aqi_color: string;
    pm25: number | null;
    pm10: number | null;
    updated_at: string;
}

export interface DistributionSeries {
    labels: string[];
    data: number[];
}

export interface EnvironmentalImpact {
    co2PerYearKg: number;
    canopyShadeM2: number;
    healthRate: number;
    healthyTrees: number;
    attentionTrees: number;
}

export interface AnalyticsProps {
    impact: EnvironmentalImpact;
    climate?: ClimateSnapshot | null;
    speciesDistribution: DistributionSeries;
    statusDistribution: DistributionSeries;
    sizeDistribution: DistributionSeries;
    monthlyGrowth: DistributionSeries;
    exportUrls: {
        csv: string;
        geojson: string;
        api: string;
    };
}

export interface ToastMessage {
    id: string;
    type: 'success' | 'error' | 'info';
    message: string;
}
