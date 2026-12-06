import type { TreeStatusSlug } from '@/types';

/**
 * Metadados visuais unificados de saúde arbórea (sincronizados com PHP tree_status_meta)
 */
export interface StatusVisual {
    slug: TreeStatusSlug;
    color: string;
    badgeClass: string;
    dotClass: string;
}

export function getStatusVisual(statusName: string): StatusVisual {
    const norm = (statusName || '').toLowerCase().trim();

    if (norm.includes('saud')) {
        return {
            slug: 'healthy',
            color: '#1E7F4E',
            badgeClass: 'bg-emerald-50 text-emerald-800 border-emerald-200',
            dotClass: 'bg-emerald-600',
        };
    }
    if (norm.includes('poda')) {
        return {
            slug: 'pruning',
            color: '#C97A16',
            badgeClass: 'bg-amber-50 text-amber-800 border-amber-200',
            dotClass: 'bg-amber-500',
        };
    }
    if (norm.includes('risco') || norm.includes('queda')) {
        return {
            slug: 'risk',
            color: '#C43E3E',
            badgeClass: 'bg-red-50 text-red-800 border-red-200',
            dotClass: 'bg-red-600',
        };
    }
    if (norm.includes('doent')) {
        return {
            slug: 'sick',
            color: '#7C4DBA',
            badgeClass: 'bg-purple-50 text-purple-800 border-purple-200',
            dotClass: 'bg-purple-600',
        };
    }

    return {
        slug: 'other',
        color: '#5C6660',
        badgeClass: 'bg-stone-100 text-stone-700 border-stone-200',
        dotClass: 'bg-stone-500',
    };
}

/**
 * Formata data ISO ou SQL em tempo relativo legível em PT-BR
 */
export function formatRelativeTime(dateInput: string): string {
    const normalized = dateInput.includes('T') ? dateInput : dateInput.replace(' ', 'T');
    const date = new Date(normalized);
    if (Number.isNaN(date.getTime())) return dateInput;

    const diffSec = Math.floor((Date.now() - date.getTime()) / 1000);
    if (diffSec < 60) return 'agora mesmo';
    if (diffSec < 3600) return `há ${Math.floor(diffSec / 60)} min`;
    if (diffSec < 86400) return `há ${Math.floor(diffSec / 3600)} h`;
    if (diffSec < 604800) return `há ${Math.floor(diffSec / 86400)} d`;

    return date.toLocaleDateString('pt-BR', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
}
