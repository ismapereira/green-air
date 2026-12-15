import React, { Component, Suspense, lazy, type ComponentType, type ReactNode } from 'react';
import { createRoot } from 'react-dom/client';
import { appUrl } from '@/lib/api';
import { syncOfflineTrees } from '@/lib/offlineQueue';

/**
 * Engine de Hidratação de Ilhas React 19 — Green Air v4.0
 * Carrega sob demanda (code-splitting via Vite) apenas os componentes presentes na página atual.
 * Evita conflitos de navegação SPA e garante performance máxima.
 */

// Registro lazy de todas as Ilhas Interativas da aplicação
const ISLAND_REGISTRY: Record<string, React.LazyExoticComponent<ComponentType<any>>> = {
    'navbar': lazy(() => import('@/islands/NavbarIsland')),
    'toast-host': lazy(() => import('@/islands/ToastHostIsland')),
    'home-counters': lazy(() => import('@/islands/HomeCountersIsland')),
    'map-explorer': lazy(() => import('@/islands/MapExplorerIsland')),
    'tree-form': lazy(() => import('@/islands/TreeFormIsland')),
    'tree-detail': lazy(() => import('@/islands/TreeDetailIsland')),
    'botanical-plate': lazy(() => import('@/islands/BotanicalPlateIsland')),
    'analytics': lazy(() => import('@/islands/AnalyticsIsland')),
    'analytics-dashboard': lazy(() => import('@/islands/AnalyticsIsland')),
    'notifications': lazy(() => import('@/islands/NotificationsIsland')),
    'notifications-center': lazy(() => import('@/islands/NotificationsIsland')),
    'confirm-button': lazy(() => import('@/islands/ConfirmActionIsland')),
    'confirm-action': lazy(() => import('@/islands/ConfirmActionIsland')),
    'bulk-import': lazy(() => import('@/islands/BulkImportIsland')),
    'social-card': lazy(() => import('@/islands/SocialCardIsland')),
};

interface ErrorBoundaryState {
    hasError: boolean;
}

/**
 * ErrorBoundary isolado por ilha — impede que um erro em um widget derrube a página inteira
 */
class IslandErrorBoundary extends Component<{ children: ReactNode; name: string }, ErrorBoundaryState> {
    state: ErrorBoundaryState = { hasError: false };

    static getDerivedStateFromError(): ErrorBoundaryState {
        return { hasError: true };
    }

    componentDidCatch(error: Error): void {
        console.error(`[GreenAir Island:${this.props.name}] Erro ao renderizar:`, error);
    }

    render() {
        if (this.state.hasError) {
            return (
                <div className="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    Não foi possível carregar este módulo interativo. Recarregue a página.
                </div>
            );
        }
        return this.props.children;
    }
}

/**
 * Hidrata todos os elementos `[data-island]` encontrados no DOM
 */
function hydrateIslands(): void {
    const nodes = document.querySelectorAll<HTMLElement>('[data-island]');

    nodes.forEach((el) => {
        if (el.dataset.hydrated === 'true') return;

        const name = el.dataset.island || '';
        const IslandComponent = ISLAND_REGISTRY[name];
        if (!IslandComponent) {
            console.warn(`[GreenAir] Ilha não registrada: "${name}"`);
            return;
        }

        let props: Record<string, unknown> = {};
        if (el.dataset.props) {
            try {
                props = JSON.parse(el.dataset.props);
            } catch (err) {
                console.error(`[GreenAir] Falha ao decodificar props da ilha "${name}":`, err);
            }
        }

        el.dataset.hydrated = 'true';
        const root = createRoot(el);

        root.render(
            <React.StrictMode>
                <IslandErrorBoundary name={name}>
                    <Suspense
                        fallback={
                            <div className="flex items-center justify-center py-6 text-xs text-ink-400">
                                Carregando interface...
                            </div>
                        }
                    >
                        <IslandComponent {...props} />
                    </Suspense>
                </IslandErrorBoundary>
            </React.StrictMode>
        );
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', hydrateIslands);
} else {
    hydrateIslands();
}

// Registro do Service Worker PWA (Modo Campo) e sincronização automática ao voltar online
if (typeof window !== 'undefined') {
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register(appUrl('sw.js')).catch(() => {
                // Ambiente sem HTTPS/localhost suportado — falha silenciosa
            });
        });
    }

    window.addEventListener('online', () => {
        syncOfflineTrees().catch(() => undefined);
    });
}
