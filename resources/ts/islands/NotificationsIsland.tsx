import React, { useMemo, useState } from 'react';
import { Award, Bell, Check, CheckCheck, ExternalLink, Lightbulb, Sparkles, TreePine } from 'lucide-react';
import type { NotificationItem } from '../types';
import { apiFetch, buildUrl } from '../lib/api';

interface NotificationsIslandProps {
    initialItems: NotificationItem[];
    initialUnread: number;
}

/**
 * NotificationsIsland — Central Interativa de Notificações (/notificacoes)
 * Filtra todas/não lidas e marca como lida via AJAX sincronizando a Navbar em tempo real
 */
export default function NotificationsIsland({
    initialItems,
    initialUnread,
}: NotificationsIslandProps) {
    const [items, setItems] = useState<NotificationItem[]>(initialItems);
    const [unread, setUnread] = useState(initialUnread);
    const [tab, setTab] = useState<'all' | 'unread'>('all');
    const [busyAll, setBusyAll] = useState(false);

    const visibleItems = useMemo(() => {
        if (tab === 'unread') {
            return items.filter((n) => !n.is_read);
        }
        return items;
    }, [items, tab]);

    const syncNavbar = (newUnread: number) => {
        window.dispatchEvent(
            new CustomEvent('greenair:notifications-updated', { detail: { unread: newUnread } })
        );
    };

    const handleMarkOne = async (id: number) => {
        try {
            const res = await apiFetch<{ success: boolean; unread: number }>(
                `api/notificacoes/ler/${id}`,
                { method: 'POST' }
            );
            setItems((prev) => prev.map((n) => (n.id === id ? { ...n, is_read: 1 } : n)));
            setUnread(res.unread);
            syncNavbar(res.unread);
        } catch {
            // Silencioso
        }
    };

    const handleMarkAll = async () => {
        if (unread === 0) return;
        setBusyAll(true);
        try {
            await apiFetch('api/notificacoes/ler-todas', { method: 'POST' });
            setItems((prev) => prev.map((n) => ({ ...n, is_read: 1 })));
            setUnread(0);
            syncNavbar(0);
            window.dispatchEvent(
                new CustomEvent('greenair:toast', {
                    detail: { type: 'success', text: 'Todas as notificações foram marcadas como lidas.' },
                })
            );
        } finally {
            setBusyAll(false);
        }
    };

    const typeIcon = (type: string) => {
        if (type === 'badge') return <Award className="h-4.5 w-4.5 text-terracotta-600" />;
        if (type === 'species_proposal') return <Sparkles className="h-4.5 w-4.5 text-amber-600" />;
        if (type === 'suggestion') return <Lightbulb className="h-4.5 w-4.5 text-canopy-700" />;
        if (type === 'tree_update') return <TreePine className="h-4.5 w-4.5 text-status-healthy" />;
        return <Bell className="h-4.5 w-4.5 text-ink-500" />;
    };

    return (
        <div className="space-y-5">
            {/* Barra de Controle */}
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div className="inline-flex rounded-xl border border-stone-line bg-surface p-1">
                    <button
                        type="button"
                        onClick={() => setTab('all')}
                        className={`rounded-lg px-3.5 py-1.5 text-xs font-semibold transition-colors ${
                            tab === 'all'
                                ? 'bg-canopy-900 text-canvas'
                                : 'text-ink-600 hover:text-ink-950'
                        }`}
                    >
                        Todas ({items.length})
                    </button>
                    <button
                        type="button"
                        onClick={() => setTab('unread')}
                        className={`rounded-lg px-3.5 py-1.5 text-xs font-semibold transition-colors ${
                            tab === 'unread'
                                ? 'bg-canopy-900 text-canvas'
                                : 'text-ink-600 hover:text-ink-950'
                        }`}
                    >
                        Não lidas ({unread})
                    </button>
                </div>

                {unread > 0 && (
                    <button
                        type="button"
                        onClick={handleMarkAll}
                        disabled={busyAll}
                        className="inline-flex items-center gap-1.5 rounded-xl border border-stone-line bg-surface px-3.5 py-2 text-xs font-semibold text-canopy-800 hover:bg-linen disabled:opacity-60"
                    >
                        <CheckCheck className="h-4 w-4" />
                        Marcar todas como lidas
                    </button>
                )}
            </div>

            {/* Lista */}
            {visibleItems.length === 0 ? (
                <div className="plate-card rounded-2xl py-16 text-center">
                    <Bell className="mx-auto h-8 w-8 text-ink-300" />
                    <p className="mt-3 font-display text-lg font-semibold text-ink-900">
                        {tab === 'unread' ? 'Tudo em dia por aqui' : 'Nenhuma notificação ainda'}
                    </p>
                    <p className="mt-1 text-xs text-ink-500">
                        Você será avisado quando conquistar badges ou tiver sugestões avaliadas.
                    </p>
                </div>
            ) : (
                <div className="plate-card divide-y divide-stone-line overflow-hidden rounded-2xl">
                    {visibleItems.map((n) => {
                        const isUnread = !n.is_read;
                        return (
                            <div
                                key={n.id}
                                className={`flex items-start gap-4 p-5 transition-colors ${
                                    isUnread ? 'bg-canopy-50/45' : 'bg-surface'
                                }`}
                            >
                                <span className="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-stone-line bg-canvas">
                                    {typeIcon(n.type)}
                                </span>

                                <div className="min-w-0 flex-1">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <p className="text-sm font-semibold text-ink-950">
                                            {n.title}
                                        </p>
                                        {isUnread && (
                                            <span className="rounded-full bg-canopy-700 px-2 py-0.5 text-[10px] font-bold uppercase text-white">
                                                Nova
                                            </span>
                                        )}
                                    </div>
                                    <p className="mt-1 text-sm leading-relaxed text-ink-600">
                                        {n.message}
                                    </p>
                                    <div className="mt-2.5 flex flex-wrap items-center gap-4 text-xs text-ink-400">
                                        <span className="font-mono">{n.created_at}</span>
                                        {n.link && (
                                            <a
                                                href={buildUrl(n.link)}
                                                className="inline-flex items-center gap-1 font-semibold text-canopy-800 hover:underline"
                                            >
                                                Abrir destino <ExternalLink className="h-3 w-3" />
                                            </a>
                                        )}
                                    </div>
                                </div>

                                {isUnread && (
                                    <button
                                        type="button"
                                        onClick={() => handleMarkOne(n.id)}
                                        title="Marcar como lida"
                                        className="shrink-0 rounded-xl border border-stone-line bg-surface px-3 py-1.5 text-xs font-semibold text-ink-700 hover:border-canopy-400 hover:text-canopy-900"
                                    >
                                        <span className="inline-flex items-center gap-1">
                                            <Check className="h-3.5 w-3.5" /> Lida
                                        </span>
                                    </button>
                                )}
                            </div>
                        );
                    })}
                </div>
            )}
        </div>
    );
}
