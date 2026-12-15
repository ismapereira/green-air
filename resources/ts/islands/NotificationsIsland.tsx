import React, { useMemo, useState } from 'react';
import {
    Award,
    Bell,
    Check,
    CheckCheck,
    ChevronDown,
    ChevronUp,
    ExternalLink,
    Layers,
    Lightbulb,
    Sparkles,
    TreePine,
} from 'lucide-react';
import type { NotificationItem } from '../types';
import { apiFetch, buildUrl } from '../lib/api';
import {
    buildGroupedNotifications,
    isNotificationUnread,
} from '../lib/notificationGroups';

interface NotificationsIslandProps {
    initialItems: NotificationItem[];
    initialUnread: number;
}

/**
 * NotificationsIsland — Central Interativa de Notificações (/notificacoes)
 * Filtra todas/não lidas, agrupa rajadas de notificações não lidas do mesmo tipo
 * e sincroniza leituras individuais, por grupo ou em massa com a Navbar em tempo real.
 */
export default function NotificationsIsland({
    initialItems,
    initialUnread,
}: NotificationsIslandProps) {
    const [items, setItems] = useState<NotificationItem[]>(initialItems);
    const [unread, setUnread] = useState(initialUnread);
    const [tab, setTab] = useState<'all' | 'unread'>('all');
    const [groupUnread, setGroupUnread] = useState(true);
    const [expandedGroups, setExpandedGroups] = useState<Record<string, boolean>>({});
    const [busyAll, setBusyAll] = useState(false);
    const [busyType, setBusyType] = useState<string | null>(null);

    const visibleItems = useMemo(() => {
        if (tab === 'unread') {
            return items.filter(isNotificationUnread);
        }
        return items;
    }, [items, tab]);

    const displayEntries = useMemo(
        () => buildGroupedNotifications(visibleItems, groupUnread),
        [visibleItems, groupUnread]
    );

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

    // Marca como lidas todas as notificações não lidas de um grupo (1 única chamada AJAX)
    const handleMarkType = async (type: string) => {
        if (busyType) return;
        setBusyType(type);
        try {
            const res = await apiFetch<{ success: boolean; unread: number }>(
                'api/notificacoes/ler-tipo',
                {
                    method: 'POST',
                    body: JSON.stringify({ type }),
                }
            );
            setItems((prev) =>
                prev.map((n) => (n.type === type ? { ...n, is_read: 1 } : n))
            );
            setUnread(res.unread);
            syncNavbar(res.unread);
            window.dispatchEvent(
                new CustomEvent('greenair:toast', {
                    detail: { type: 'success', text: 'Grupo de notificações marcado como lido.' },
                })
            );
        } catch {
            window.dispatchEvent(
                new CustomEvent('greenair:toast', {
                    detail: { type: 'error', text: 'Não foi possível marcar o grupo como lido.' },
                })
            );
        } finally {
            setBusyType(null);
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

    const toggleGroup = (type: string) => {
        setExpandedGroups((prev) => ({ ...prev, [type]: !prev[type] }));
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
                <div className="flex flex-wrap items-center gap-2">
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

                    <button
                        type="button"
                        onClick={() => setGroupUnread((v) => !v)}
                        aria-pressed={groupUnread}
                        className={`inline-flex items-center gap-1.5 rounded-xl border px-3 py-2 text-xs font-semibold transition-colors ${
                            groupUnread
                                ? 'border-canopy-300 bg-canopy-50 text-canopy-900'
                                : 'border-stone-line bg-surface text-ink-600 hover:bg-linen'
                        }`}
                    >
                        <Layers className="h-3.5 w-3.5" />
                        Agrupar similares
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

            {/* Lista (com agrupamento visual de rajadas não lidas) */}
            {displayEntries.length === 0 ? (
                <div className="plate-card rounded-2xl py-16 text-center">
                    <Bell className="mx-auto h-8 w-8 text-ink-300" />
                    <p className="mt-3 font-display text-lg font-semibold text-ink-900">
                        {tab === 'unread' ? 'Tudo em dia por aqui' : 'Nenhuma notificação ainda'}
                    </p>
                    <p className="mt-1 text-xs text-ink-500">
                        Você será avisado quando conquistar badges, acompanhar árvores ou tiver sugestões avaliadas.
                    </p>
                </div>
            ) : (
                <div className="plate-card divide-y divide-stone-line overflow-hidden rounded-2xl">
                    {displayEntries.map((entry) => {
                        if (entry.kind === 'group') {
                            const isOpen = Boolean(expandedGroups[entry.type]);
                            const isBusy = busyType === entry.type;
                            return (
                                <div key={entry.key} className="bg-canopy-50/55">
                                    <div className="flex flex-col gap-3 p-5 sm:flex-row sm:items-start sm:gap-4">
                                        <span className="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-canopy-200 bg-surface">
                                            {typeIcon(entry.type)}
                                        </span>

                                        <div className="min-w-0 flex-1">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <p className="text-sm font-semibold text-ink-950">
                                                    {entry.items.length} {entry.label.toLowerCase()}
                                                </p>
                                                <span className="rounded-full bg-canopy-800 px-2.5 py-0.5 font-mono text-[10px] font-bold text-canvas">
                                                    {entry.items.length} novas
                                                </span>
                                            </div>
                                            <p className="mt-1 text-sm leading-relaxed text-ink-600">
                                                Mais recente: {entry.latest.message}
                                            </p>
                                            <div className="mt-2.5 flex flex-wrap items-center gap-4 text-xs text-ink-500">
                                                <span className="font-mono">{entry.latest.created_at}</span>
                                                {entry.latest.link && (
                                                    <a
                                                        href={buildUrl(entry.latest.link)}
                                                        className="inline-flex items-center gap-1 font-semibold text-canopy-800 hover:underline"
                                                    >
                                                        Abrir destino <ExternalLink className="h-3 w-3" />
                                                    </a>
                                                )}
                                                <button
                                                    type="button"
                                                    onClick={() => toggleGroup(entry.type)}
                                                    className="inline-flex items-center gap-1 font-semibold text-ink-700 hover:text-canopy-900"
                                                >
                                                    {isOpen ? (
                                                        <>
                                                            <ChevronUp className="h-3.5 w-3.5" /> Recolher detalhes
                                                        </>
                                                    ) : (
                                                        <>
                                                            <ChevronDown className="h-3.5 w-3.5" /> Ver todas ({entry.items.length})
                                                        </>
                                                    )}
                                                </button>
                                            </div>
                                        </div>

                                        <button
                                            type="button"
                                            onClick={() => handleMarkType(entry.type)}
                                            disabled={isBusy}
                                            title="Marcar todo o grupo como lido"
                                            className="shrink-0 self-start rounded-xl border border-canopy-200 bg-surface px-3 py-1.5 text-xs font-semibold text-canopy-900 hover:bg-canopy-50 disabled:opacity-60"
                                        >
                                            <span className="inline-flex items-center gap-1">
                                                <CheckCheck className="h-3.5 w-3.5" />
                                                {isBusy ? 'Marcando...' : 'Ler grupo'}
                                            </span>
                                        </button>
                                    </div>

                                    {isOpen && (
                                        <div className="space-y-2 border-t border-stone-line/80 bg-canvas/70 px-5 py-3.5 sm:pl-19">
                                            {entry.items.map((child) => (
                                                <div
                                                    key={child.id}
                                                    className="flex items-start justify-between gap-3 rounded-xl border border-stone-line bg-surface p-3"
                                                >
                                                    <div className="min-w-0 flex-1">
                                                        <p className="text-xs font-semibold text-ink-900">
                                                            {child.title}
                                                        </p>
                                                        <p className="mt-0.5 text-xs text-ink-600">
                                                            {child.message}
                                                        </p>
                                                        <div className="mt-1.5 flex items-center gap-3 text-[11px] text-ink-400">
                                                            <span className="font-mono">{child.created_at}</span>
                                                            {child.link && (
                                                                <a
                                                                    href={buildUrl(child.link)}
                                                                    className="font-semibold text-canopy-800 hover:underline"
                                                                >
                                                                    Abrir
                                                                </a>
                                                            )}
                                                        </div>
                                                    </div>
                                                    <button
                                                        type="button"
                                                        onClick={() => handleMarkOne(child.id)}
                                                        className="shrink-0 rounded-lg border border-stone-line bg-canvas px-2.5 py-1 text-[11px] font-semibold text-ink-700 hover:text-canopy-900"
                                                    >
                                                        Lida
                                                    </button>
                                                </div>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            );
                        }

                        const n = entry.item;
                        const isUnread = isNotificationUnread(n);
                        return (
                            <div
                                key={entry.key}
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
