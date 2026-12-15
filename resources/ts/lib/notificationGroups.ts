import type { NotificationItem } from '../types';

export interface NotificationGroupEntry {
    kind: 'group';
    key: string;
    type: string;
    label: string;
    latest: NotificationItem;
    items: NotificationItem[];
}

export interface NotificationSingleEntry {
    kind: 'single';
    key: string;
    item: NotificationItem;
}

export type NotificationDisplayEntry = NotificationGroupEntry | NotificationSingleEntry;

/**
 * Rótulos amigáveis em português-br para cada categoria de notificação
 */
export function notificationTypeLabel(type: string): string {
    switch (type) {
        case 'species_proposal':
            return 'Novas espécies sugeridas via IA';
        case 'tree_update':
            return 'Atualizações de árvores acompanhadas';
        case 'suggestion':
            return 'Atualizações nas suas sugestões';
        case 'badge':
            return 'Novas conquistas desbloqueadas';
        default:
            return 'Avisos da plataforma';
    }
}

/**
 * Verifica se uma notificação está não lida (compatível com 0/1 ou boolean vindo da API)
 */
export function isNotificationUnread(item: NotificationItem): boolean {
    return !item.is_read || item.is_read === 0;
}

/**
 * Agrupa visualmente notificações NÃO LIDAS do mesmo tipo (quando há 2 ou mais),
 * preservando a posição cronológica do item mais recente de cada grupo.
 * Notificações lidas ou não lidas únicas permanecem como entradas individuais.
 */
export function buildGroupedNotifications(
    items: NotificationItem[],
    enableGrouping = true
): NotificationDisplayEntry[] {
    if (!enableGrouping) {
        return items.map((item) => ({
            kind: 'single',
            key: `single-${item.id}`,
            item,
        }));
    }

    // Coleta notificações não lidas por tipo
    const unreadByType = new Map<string, NotificationItem[]>();
    for (const item of items) {
        if (!isNotificationUnread(item)) continue;
        const list = unreadByType.get(item.type) ?? [];
        list.push(item);
        unreadByType.set(item.type, list);
    }

    const emittedGroups = new Set<string>();
    const entries: NotificationDisplayEntry[] = [];

    for (const item of items) {
        if (isNotificationUnread(item)) {
            const bucket = unreadByType.get(item.type) ?? [];
            if (bucket.length >= 2) {
                if (!emittedGroups.has(item.type)) {
                    emittedGroups.add(item.type);
                    entries.push({
                        kind: 'group',
                        key: `group-${item.type}`,
                        type: item.type,
                        label: notificationTypeLabel(item.type),
                        latest: bucket[0],
                        items: bucket,
                    });
                }
                continue;
            }
        }

        entries.push({
            kind: 'single',
            key: `single-${item.id}`,
            item,
        });
    }

    return entries;
}
