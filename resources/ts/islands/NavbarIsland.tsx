import React, { useState, useEffect, useMemo, useRef } from 'react';
import {
    Map,
    BookOpen,
    BarChart3,
    Trophy,
    Plus,
    Bell,
    Menu,
    X,
    ChevronDown,
    LayoutDashboard,
    Award,
    MessageSquarePlus,
    User as UserIcon,
    Shield,
    LogOut,
    CheckCheck,
    Check,
    Trees,
    Leaf,
    Moon,
    Sun,
    WifiOff,
    RefreshCw,
} from 'lucide-react';
import type { UserSession, NotificationItem } from '@/types';
import { apiFetch, appUrl, emitToast } from '@/lib/api';
import { formatRelativeTime } from '@/lib/status';
import { countOfflineTrees, syncOfflineTrees } from '@/lib/offlineQueue';
import { buildGroupedNotifications, isNotificationUnread } from '@/lib/notificationGroups';
import { getActiveTheme, toggleTheme, type ThemeMode } from '@/lib/theme';

interface NavbarProps {
    currentPath: string;
    user: UserSession | null;
    unreadCount: number;
    notifications: NotificationItem[];
    csrfToken: string;
}

interface NavLinkItem {
    href: string;
    label: string;
    match: string;
    icon: React.ComponentType<{ className?: string }>;
}

const NAV_LINKS: NavLinkItem[] = [
    { href: 'mapa', label: 'Mapa', match: '/mapa', icon: Map },
    { href: 'arvores', label: 'Catálogo', match: '/arvores', icon: BookOpen },
    { href: 'especies', label: 'Espécies', match: '/especie', icon: Leaf },
    { href: 'estatisticas', label: 'Estatísticas', match: '/estatisticas', icon: BarChart3 },
    { href: 'ranking', label: 'Ranking', match: '/ranking', icon: Trophy },
];

/**
 * Ilha de Navegação Principal — Green Air v4.0
 * Gerencia rota ativa, popover interativo de notificações via API, dropdown de conta e drawer mobile
 */
export default function NavbarIsland({
    currentPath,
    user,
    unreadCount: initialUnread,
    notifications: initialNotifications,
    csrfToken,
}: NavbarProps) {
    const [mobileOpen, setMobileOpen] = useState(false);
    const [notifOpen, setNotifOpen] = useState(false);
    const [accountOpen, setAccountOpen] = useState(false);
    const [unreadCount, setUnreadCount] = useState(initialUnread);
    const [notifications, setNotifications] = useState<NotificationItem[]>(initialNotifications);
    const [busyNotif, setBusyNotif] = useState(false);
    const [isOnline, setIsOnline] = useState<boolean>(
        typeof navigator !== 'undefined' ? navigator.onLine : true
    );
    const [offlinePending, setOfflinePending] = useState<number>(0);
    const [syncingOffline, setSyncingOffline] = useState<boolean>(false);
    const [theme, setTheme] = useState<ThemeMode>(() => getActiveTheme());

    const handleToggleTheme = () => {
        setTheme(toggleTheme());
    };

    // Monitora conectividade e fila de cadastros offline (Modo Campo PWA)
    useEffect(() => {
        const refreshCount = () => {
            countOfflineTrees().then(setOfflinePending).catch(() => undefined);
        };
        refreshCount();

        const handleOnline = () => {
            setIsOnline(true);
            refreshCount();
        };
        const handleOffline = () => setIsOnline(false);

        window.addEventListener('online', handleOnline);
        window.addEventListener('offline', handleOffline);
        window.addEventListener('greenair:offline-queue-changed', refreshCount);
        return () => {
            window.removeEventListener('online', handleOnline);
            window.removeEventListener('offline', handleOffline);
            window.removeEventListener('greenair:offline-queue-changed', refreshCount);
        };
    }, []);

    const handleManualSync = async () => {
        if (syncingOffline || !isOnline) return;
        setSyncingOffline(true);
        try {
            await syncOfflineTrees();
            const remaining = await countOfflineTrees();
            setOfflinePending(remaining);
        } finally {
            setSyncingOffline(false);
        }
    };

    const notifRef = useRef<HTMLDivElement>(null);
    const accountRef = useRef<HTMLDivElement>(null);
    const lastNotifFetchRef = useRef<number>(0);
    const syncTimerRef = useRef<number | null>(null);

    // Agrupa notificações não lidas do mesmo tipo no popover compacto do sino
    const groupedPopoverNotifications = useMemo(
        () => buildGroupedNotifications(notifications, true),
        [notifications]
    );

    // Sincroniza contador com debounce leve (180ms) para consolidar rajadas de eventos
    useEffect(() => {
        const handleSync = (event: Event) => {
            const detail = (event as CustomEvent<{ unread?: number }>).detail;
            if (typeof detail?.unread === 'number') {
                if (syncTimerRef.current !== null) {
                    window.clearTimeout(syncTimerRef.current);
                }
                const targetUnread = detail.unread;
                syncTimerRef.current = window.setTimeout(() => {
                    setUnreadCount(targetUnread);
                    syncTimerRef.current = null;
                }, 180);
            }
        };
        window.addEventListener('greenair:notifications-updated', handleSync);
        return () => {
            window.removeEventListener('greenair:notifications-updated', handleSync);
            if (syncTimerRef.current !== null) {
                window.clearTimeout(syncTimerRef.current);
            }
        };
    }, []);

    // Recarrega lista do sino via API com debounce/cooldown mínimo de 8s ao abrir o popover
    const refreshNotificationsDebounced = () => {
        if (!user) return;
        const now = Date.now();
        if (now - lastNotifFetchRef.current < 8000) {
            return;
        }
        lastNotifFetchRef.current = now;
        apiFetch<{ success: boolean; unread: number; data: NotificationItem[] }>('api/notificacoes')
            .then((res) => {
                if (res.success && Array.isArray(res.data)) {
                    setNotifications(res.data);
                    setUnreadCount(res.unread);
                }
            })
            .catch(() => undefined);
    };

    // Fecha popovers ao clicar fora ou pressionar Escape
    useEffect(() => {
        const handleClickOutside = (e: MouseEvent) => {
            const target = e.target as Node;
            if (notifRef.current && !notifRef.current.contains(target)) setNotifOpen(false);
            if (accountRef.current && !accountRef.current.contains(target)) setAccountOpen(false);
        };
        const handleKey = (e: KeyboardEvent) => {
            if (e.key === 'Escape') {
                setNotifOpen(false);
                setAccountOpen(false);
                setMobileOpen(false);
            }
        };
        document.addEventListener('mousedown', handleClickOutside);
        document.addEventListener('keydown', handleKey);
        return () => {
            document.removeEventListener('mousedown', handleClickOutside);
            document.removeEventListener('keydown', handleKey);
        };
    }, []);

    const isActive = (match: string) =>
        currentPath === match || currentPath.startsWith(`${match}/`);

    const handleMarkRead = async (id: number) => {
        try {
            const res = await apiFetch<{ success: boolean; unread: number }>(
                `notificacoes/ler/${id}`,
                { method: 'POST' }
            );
            setNotifications((prev) =>
                prev.map((n) => (n.id === id ? { ...n, is_read: 1 } : n))
            );
            setUnreadCount(res.unread);
            window.dispatchEvent(
                new CustomEvent('greenair:notifications-updated', { detail: { unread: res.unread } })
            );
        } catch {
            emitToast('error', 'Não foi possível marcar a notificação como lida.');
        }
    };

    const handleMarkTypeRead = async (type: string) => {
        if (busyNotif) return;
        setBusyNotif(true);
        try {
            const res = await apiFetch<{ success: boolean; unread: number }>(
                'api/notificacoes/ler-tipo',
                {
                    method: 'POST',
                    body: JSON.stringify({ type }),
                }
            );
            setNotifications((prev) =>
                prev.map((n) => (n.type === type ? { ...n, is_read: 1 } : n))
            );
            setUnreadCount(res.unread);
            window.dispatchEvent(
                new CustomEvent('greenair:notifications-updated', { detail: { unread: res.unread } })
            );
        } catch {
            emitToast('error', 'Não foi possível marcar o grupo como lido.');
        } finally {
            setBusyNotif(false);
        }
    };

    const handleMarkAllRead = async () => {
        if (busyNotif || unreadCount === 0) return;
        setBusyNotif(true);
        try {
            await apiFetch<{ success: boolean; unread: number }>('notificacoes/ler-todas', {
                method: 'POST',
            });
            setNotifications((prev) => prev.map((n) => ({ ...n, is_read: 1 })));
            setUnreadCount(0);
            window.dispatchEvent(
                new CustomEvent('greenair:notifications-updated', { detail: { unread: 0 } })
            );
            emitToast('success', 'Todas as notificações foram marcadas como lidas.');
        } catch {
            emitToast('error', 'Erro ao atualizar notificações.');
        } finally {
            setBusyNotif(false);
        }
    };

    const initials = user
        ? user.name
              .split(' ')
              .filter(Boolean)
              .slice(0, 2)
              .map((p) => p[0]?.toUpperCase())
              .join('')
        : '';

    return (
        <header className="sticky top-0 z-50 border-b border-line bg-canvas/95 backdrop-blur-md">
            <div className="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
                {/* Marca Editorial Green Air */}
                <a
                    href={appUrl('')}
                    className="group flex items-center gap-2.5 focus:outline-none"
                    aria-label="Green Air — Página Inicial"
                >
                    <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-canopy-900 text-canopy-50 shadow-sm transition-colors group-hover:bg-canopy-800">
                        <Trees className="h-5 w-5" strokeWidth={1.75} />
                    </span>
                    <div className="flex flex-col leading-none">
                        <span className="font-display text-lg font-semibold tracking-tight text-ink-950">
                            Green <span className="text-canopy-700">Air</span>
                        </span>
                        <span className="font-mono text-[9px] font-medium uppercase tracking-[0.18em] text-ink-400">
                            Atlas Urbano
                        </span>
                    </div>
                </a>

                {/* Navegação Desktop */}
                <nav className="hidden items-center gap-1 md:flex" aria-label="Navegação principal">
                    {NAV_LINKS.map((item) => {
                        const Icon = item.icon;
                        const active = isActive(item.match);
                        return (
                            <a
                                key={item.href}
                                href={appUrl(item.href)}
                                className={`inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-sm font-medium transition-colors ${
                                    active
                                        ? 'bg-canopy-50 text-canopy-900 ring-1 ring-inset ring-canopy-200/80'
                                        : 'text-ink-600 hover:bg-surface-subtle hover:text-ink-950'
                                }`}
                            >
                                <Icon className={`h-4 w-4 ${active ? 'text-canopy-700' : 'text-ink-400'}`} />
                                {item.label}
                            </a>
                        );
                    })}
                </nav>

                {/* Ações Direita (Desktop) */}
                <div className="hidden items-center gap-2.5 md:flex">
                    <button
                        type="button"
                        onClick={handleToggleTheme}
                        title={theme === 'dark' ? 'Mudar para Herbário Claro' : 'Mudar para Floresta Noturna'}
                        aria-label="Alternar tema claro e escuro"
                        className="flex h-9 w-9 items-center justify-center rounded-lg border border-line bg-surface text-ink-600 transition-colors hover:border-line-strong hover:text-ink-950"
                    >
                        {theme === 'dark' ? (
                            <Sun className="h-4 w-4 text-amber-400" />
                        ) : (
                            <Moon className="h-4 w-4" />
                        )}
                    </button>
                    {(!isOnline || offlinePending > 0) && (
                        <button
                            type="button"
                            onClick={handleManualSync}
                            disabled={!isOnline || syncingOffline}
                            title={
                                isOnline
                                    ? 'Clique para sincronizar árvores capturadas offline'
                                    : 'Sem internet — Modo Campo Offline ativo'
                            }
                            className={`inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1.5 text-xs font-semibold transition-colors ${
                                !isOnline
                                    ? 'border-amber-300 bg-amber-50 text-amber-900'
                                    : 'border-canopy-300 bg-canopy-50 text-canopy-900 hover:bg-canopy-100'
                            }`}
                        >
                            {!isOnline ? (
                                <>
                                    <WifiOff className="h-3.5 w-3.5" />
                                    Offline{offlinePending > 0 ? ` (${offlinePending})` : ''}
                                </>
                            ) : (
                                <>
                                    <RefreshCw
                                        className={`h-3.5 w-3.5 ${syncingOffline ? 'animate-spin' : ''}`}
                                    />
                                    Sincronizar ({offlinePending})
                                </>
                            )}
                        </button>
                    )}

                    <a
                        href={appUrl(user ? 'cadastrar-arvore' : 'login')}
                        className="inline-flex items-center gap-1.5 rounded-lg bg-canopy-800 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-canopy-900"
                    >
                        <Plus className="h-4 w-4" />
                        Catalogar
                    </a>

                    {user ? (
                        <>
                            {/* Sino de Notificações com Popover AJAX */}
                            <div className="relative" ref={notifRef}>
                                <button
                                    type="button"
                                    onClick={() => {
                                        const willOpen = !notifOpen;
                                        setNotifOpen(willOpen);
                                        setAccountOpen(false);
                                        if (willOpen) {
                                            refreshNotificationsDebounced();
                                        }
                                    }}
                                    className="relative flex h-9 w-9 items-center justify-center rounded-lg border border-line bg-surface text-ink-600 transition-colors hover:border-line-strong hover:text-ink-950"
                                    aria-label="Abrir notificações"
                                    aria-expanded={notifOpen}
                                >
                                    <Bell className="h-4 w-4" />
                                    {unreadCount > 0 && (
                                        <span className="absolute -right-1 -top-1 flex h-4.5 min-w-4.5 items-center justify-center rounded-full bg-terracotta-500 px-1 font-mono text-[10px] font-bold text-white">
                                            {unreadCount > 9 ? '9+' : unreadCount}
                                        </span>
                                    )}
                                </button>

                                {notifOpen && (
                                    <div className="animate-fade-up absolute right-0 mt-2 w-88 overflow-hidden rounded-2xl border border-line bg-surface shadow-xl">
                                        <div className="flex items-center justify-between border-b border-line px-4 py-3">
                                            <span className="text-xs font-semibold uppercase tracking-wider text-ink-500">
                                                Notificações
                                            </span>
                                            {unreadCount > 0 && (
                                                <button
                                                    type="button"
                                                    onClick={handleMarkAllRead}
                                                    disabled={busyNotif}
                                                    className="inline-flex items-center gap-1 text-xs font-medium text-canopy-700 hover:text-canopy-900 disabled:opacity-50"
                                                >
                                                    <CheckCheck className="h-3.5 w-3.5" />
                                                    Ler todas
                                                </button>
                                            )}
                                        </div>

                                        <div className="max-h-80 divide-y divide-line overflow-y-auto">
                                            {groupedPopoverNotifications.length === 0 ? (
                                                <div className="px-4 py-8 text-center text-sm text-ink-400">
                                                    Nenhuma notificação recente.
                                                </div>
                                            ) : (
                                                groupedPopoverNotifications.map((entry) => {
                                                    if (entry.kind === 'group') {
                                                        return (
                                                            <div
                                                                key={entry.key}
                                                                className="flex items-start gap-3 bg-canopy-50/60 px-4 py-3 text-left transition-colors"
                                                            >
                                                                <span className="mt-1 flex h-4.5 min-w-4.5 shrink-0 items-center justify-center rounded-full bg-canopy-800 px-1 font-mono text-[10px] font-bold text-canvas">
                                                                    {entry.items.length}
                                                                </span>
                                                                <div className="min-w-0 flex-1">
                                                                    <p className="text-xs font-semibold text-ink-950">
                                                                        {entry.items.length} {entry.label.toLowerCase()}
                                                                    </p>
                                                                    <p className="mt-0.5 line-clamp-2 text-xs text-ink-600">
                                                                        {entry.latest.message}
                                                                    </p>
                                                                    <div className="mt-1.5 flex items-center gap-3 text-[11px] text-ink-400">
                                                                        <span>{formatRelativeTime(entry.latest.created_at)}</span>
                                                                        {entry.latest.link && (
                                                                            <a
                                                                                href={appUrl(entry.latest.link)}
                                                                                className="font-medium text-canopy-700 hover:underline"
                                                                            >
                                                                                Abrir
                                                                            </a>
                                                                        )}
                                                                    </div>
                                                                </div>
                                                                <button
                                                                    type="button"
                                                                    onClick={() => handleMarkTypeRead(entry.type)}
                                                                    disabled={busyNotif}
                                                                    className="rounded-md p-1 text-ink-400 hover:bg-surface-subtle hover:text-canopy-700 disabled:opacity-50"
                                                                    title="Marcar grupo como lido"
                                                                >
                                                                    <CheckCheck className="h-3.5 w-3.5" />
                                                                </button>
                                                            </div>
                                                        );
                                                    }

                                                    const n = entry.item;
                                                    const unread = isNotificationUnread(n);
                                                    return (
                                                        <div
                                                            key={entry.key}
                                                            className={`flex items-start gap-3 px-4 py-3 text-left transition-colors ${
                                                                unread ? 'bg-canopy-50/50' : 'bg-surface'
                                                            }`}
                                                        >
                                                            <span
                                                                className={`mt-1.5 h-2 w-2 shrink-0 rounded-full ${
                                                                    unread ? 'bg-canopy-600' : 'bg-line-strong'
                                                                }`}
                                                            />
                                                            <div className="min-w-0 flex-1">
                                                                <p className="text-xs font-semibold text-ink-950">
                                                                    {n.title}
                                                                </p>
                                                                <p className="mt-0.5 line-clamp-2 text-xs text-ink-600">
                                                                    {n.message}
                                                                </p>
                                                                <div className="mt-1.5 flex items-center gap-3 text-[11px] text-ink-400">
                                                                    <span>{formatRelativeTime(n.created_at)}</span>
                                                                    {n.link && (
                                                                        <a
                                                                            href={appUrl(n.link)}
                                                                            className="font-medium text-canopy-700 hover:underline"
                                                                        >
                                                                            Abrir
                                                                        </a>
                                                                    )}
                                                                </div>
                                                            </div>
                                                            {unread && (
                                                                <button
                                                                    type="button"
                                                                    onClick={() => handleMarkRead(n.id)}
                                                                    className="rounded-md p-1 text-ink-400 hover:bg-surface-subtle hover:text-canopy-700"
                                                                    title="Marcar como lida"
                                                                >
                                                                    <Check className="h-3.5 w-3.5" />
                                                                </button>
                                                            )}
                                                        </div>
                                                    );
                                                })
                                            )}
                                        </div>

                                        <div className="border-t border-line bg-canvas px-4 py-2.5 text-center">
                                            <a
                                                href={appUrl('notificacoes')}
                                                className="text-xs font-semibold text-canopy-800 hover:underline"
                                            >
                                                Ver central completa de notificações
                                            </a>
                                        </div>
                                    </div>
                                )}
                            </div>

                            {/* Dropdown de Conta */}
                            <div className="relative" ref={accountRef}>
                                <button
                                    type="button"
                                    onClick={() => {
                                        setAccountOpen((v) => !v);
                                        setNotifOpen(false);
                                    }}
                                    className="flex items-center gap-2 rounded-lg border border-line bg-surface py-1 pl-1.5 pr-2.5 text-sm transition-colors hover:border-line-strong"
                                    aria-expanded={accountOpen}
                                >
                                    {user.photo ? (
                                        <img
                                            src={appUrl(`uploads/users/${user.photo}`)}
                                            alt={user.name}
                                            className="h-7 w-7 rounded-md object-cover"
                                        />
                                    ) : (
                                        <span className="flex h-7 w-7 items-center justify-center rounded-md bg-canopy-100 font-mono text-xs font-bold text-canopy-900">
                                            {initials}
                                        </span>
                                    )}
                                    <span className="max-w-28 truncate font-medium text-ink-800">
                                        {user.name.split(' ')[0]}
                                    </span>
                                    <ChevronDown className="h-3.5 w-3.5 text-ink-400" />
                                </button>

                                {accountOpen && (
                                    <div className="animate-fade-up absolute right-0 mt-2 w-60 overflow-hidden rounded-2xl border border-line bg-surface shadow-xl">
                                        <div className="border-b border-line bg-canvas px-4 py-3">
                                            <p className="truncate text-sm font-semibold text-ink-950">
                                                {user.name}
                                            </p>
                                            <p className="mt-0.5 flex items-center gap-2 text-xs text-ink-500">
                                                <span className="font-medium text-canopy-800">
                                                    {user.level_name}
                                                </span>
                                                <span>·</span>
                                                <span className="font-mono tabular-nums">
                                                    {user.points} pts
                                                </span>
                                            </p>
                                        </div>

                                        <div className="p-1.5">
                                            <a
                                                href={appUrl('painel')}
                                                className="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-ink-800 hover:bg-surface-subtle"
                                            >
                                                <LayoutDashboard className="h-4 w-4 text-ink-400" />
                                                Meu Painel
                                            </a>
                                            <a
                                                href={appUrl('badges')}
                                                className="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-ink-800 hover:bg-surface-subtle"
                                            >
                                                <Award className="h-4 w-4 text-ink-400" />
                                                Conquistas
                                            </a>
                                            <a
                                                href={appUrl('comunidade/sugestoes')}
                                                className="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-ink-800 hover:bg-surface-subtle"
                                            >
                                                <MessageSquarePlus className="h-4 w-4 text-ink-400" />
                                                Comunidade
                                            </a>
                                            <a
                                                href={appUrl('perfil')}
                                                className="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-ink-800 hover:bg-surface-subtle"
                                            >
                                                <UserIcon className="h-4 w-4 text-ink-400" />
                                                Editar Perfil
                                            </a>

                                            {user.role === 'admin' && (
                                                <a
                                                    href={appUrl('admin')}
                                                    className="mt-1 flex items-center gap-2.5 rounded-lg bg-terracotta-50 px-3 py-2 text-sm font-semibold text-terracotta-700 hover:bg-terracotta-100"
                                                >
                                                    <Shield className="h-4 w-4" />
                                                    Administração
                                                </a>
                                            )}
                                        </div>

                                        <div className="border-t border-line p-1.5">
                                            <form method="POST" action={appUrl('logout')}>
                                                <input type="hidden" name="_csrf" value={csrfToken} />
                                                <button
                                                    type="submit"
                                                    className="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-sm font-medium text-red-700 hover:bg-red-50"
                                                >
                                                    <LogOut className="h-4 w-4" />
                                                    Sair da conta
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                )}
                            </div>
                        </>
                    ) : (
                        <div className="flex items-center gap-2 pl-1">
                            <a
                                href={appUrl('login')}
                                className="rounded-lg px-3 py-2 text-sm font-medium text-ink-700 transition-colors hover:bg-surface-subtle hover:text-ink-950"
                            >
                                Entrar
                            </a>
                            <a
                                href={appUrl('registro')}
                                className="rounded-lg border border-line-strong bg-surface px-3.5 py-2 text-sm font-semibold text-ink-900 transition-colors hover:bg-surface-subtle"
                            >
                                Criar conta
                            </a>
                        </div>
                    )}
                </div>

                {/* Botão Mobile */}
                <div className="flex items-center gap-2 md:hidden">
                    <button
                        type="button"
                        onClick={handleToggleTheme}
                        aria-label="Alternar tema claro e escuro"
                        className="flex h-9 w-9 items-center justify-center rounded-lg border border-line bg-surface text-ink-700"
                    >
                        {theme === 'dark' ? (
                            <Sun className="h-4 w-4 text-amber-400" />
                        ) : (
                            <Moon className="h-4 w-4" />
                        )}
                    </button>
                    {user && (
                        <a
                            href={appUrl('notificacoes')}
                            className="relative flex h-9 w-9 items-center justify-center rounded-lg border border-line bg-surface text-ink-700"
                            aria-label="Notificações"
                        >
                            <Bell className="h-4 w-4" />
                            {unreadCount > 0 && (
                                <span className="absolute -right-1 -top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-terracotta-500 px-1 font-mono text-[9px] font-bold text-white">
                                    {unreadCount > 9 ? '9+' : unreadCount}
                                </span>
                            )}
                        </a>
                    )}
                    <button
                        type="button"
                        onClick={() => setMobileOpen((v) => !v)}
                        className="flex h-9 w-9 items-center justify-center rounded-lg border border-line bg-surface text-ink-800"
                        aria-label={mobileOpen ? 'Fechar menu' : 'Abrir menu'}
                        aria-expanded={mobileOpen}
                    >
                        {mobileOpen ? <X className="h-5 w-5" /> : <Menu className="h-5 w-5" />}
                    </button>
                </div>
            </div>

            {/* Menu Mobile */}
            {mobileOpen && (
                <div className="border-t border-line bg-surface px-4 pb-5 pt-3 shadow-lg md:hidden">
                    <div className="space-y-1">
                        {NAV_LINKS.map((item) => {
                            const Icon = item.icon;
                            const active = isActive(item.match);
                            return (
                                <a
                                    key={item.href}
                                    href={appUrl(item.href)}
                                    className={`flex items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-medium ${
                                        active
                                            ? 'bg-canopy-50 text-canopy-900'
                                            : 'text-ink-700 hover:bg-surface-subtle'
                                    }`}
                                >
                                    <Icon className="h-4 w-4" />
                                    {item.label}
                                </a>
                            );
                        })}
                    </div>

                    <div className="mt-4 border-t border-line pt-4">
                        <a
                            href={appUrl(user ? 'cadastrar-arvore' : 'login')}
                            className="mb-3 flex w-full items-center justify-center gap-2 rounded-xl bg-canopy-800 px-4 py-2.5 text-sm font-semibold text-white"
                        >
                            <Plus className="h-4 w-4" />
                            Catalogar nova árvore
                        </a>

                        {user ? (
                            <div className="space-y-1">
                                <a
                                    href={appUrl('painel')}
                                    className="flex items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-medium text-ink-800 hover:bg-surface-subtle"
                                >
                                    <LayoutDashboard className="h-4 w-4 text-ink-400" />
                                    Meu Painel ({user.points} pts)
                                </a>
                                <a
                                    href={appUrl('badges')}
                                    className="flex items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-medium text-ink-800 hover:bg-surface-subtle"
                                >
                                    <Award className="h-4 w-4 text-ink-400" />
                                    Conquistas
                                </a>
                                <a
                                    href={appUrl('comunidade/sugestoes')}
                                    className="flex items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-medium text-ink-800 hover:bg-surface-subtle"
                                >
                                    <MessageSquarePlus className="h-4 w-4 text-ink-400" />
                                    Comunidade
                                </a>
                                {user.role === 'admin' && (
                                    <a
                                        href={appUrl('admin')}
                                        className="flex items-center gap-2.5 rounded-xl bg-terracotta-50 px-3.5 py-2.5 text-sm font-semibold text-terracotta-700"
                                    >
                                        <Shield className="h-4 w-4" />
                                        Administração
                                    </a>
                                )}
                                <form method="POST" action={appUrl('logout')} className="pt-1">
                                    <input type="hidden" name="_csrf" value={csrfToken} />
                                    <button
                                        type="submit"
                                        className="flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-left text-sm font-medium text-red-700 hover:bg-red-50"
                                    >
                                        <LogOut className="h-4 w-4" />
                                        Sair
                                    </button>
                                </form>
                            </div>
                        ) : (
                            <div className="grid grid-cols-2 gap-2">
                                <a
                                    href={appUrl('login')}
                                    className="rounded-xl border border-line px-4 py-2.5 text-center text-sm font-semibold text-ink-800"
                                >
                                    Entrar
                                </a>
                                <a
                                    href={appUrl('registro')}
                                    className="rounded-xl bg-surface-subtle px-4 py-2.5 text-center text-sm font-semibold text-canopy-900"
                                >
                                    Criar conta
                                </a>
                            </div>
                        )}
                    </div>
                </div>
            )}
        </header>
    );
}
