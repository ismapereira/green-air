import React, { useEffect, useState } from 'react';
import { CheckCircle2, AlertCircle, Info, X } from 'lucide-react';
import type { ToastMessage } from '@/types';

interface ToastHostProps {
    initialSuccess?: string | null;
    initialError?: string | null;
}

/**
 * Ilha Global de Toasts — Exibe flash messages do PHP e alertas disparados pelas Ilhas React
 */
export default function ToastHostIsland({ initialSuccess, initialError }: ToastHostProps) {
    const [toasts, setToasts] = useState<ToastMessage[]>(() => {
        const list: ToastMessage[] = [];
        if (initialSuccess) {
            list.push({ id: 'flash-success', type: 'success', message: initialSuccess });
        }
        if (initialError) {
            list.push({ id: 'flash-error', type: 'error', message: initialError });
        }
        return list;
    });

    const removeToast = (id: string) => {
        setToasts((prev) => prev.filter((t) => t.id !== id));
    };

    // Auto-dismiss para flash inicial após 6s
    useEffect(() => {
        if (toasts.length === 0) return;
        const timers = toasts.map((t) =>
            window.setTimeout(() => removeToast(t.id), 6500)
        );
        return () => timers.forEach((id) => window.clearTimeout(id));
    }, [toasts.length]);

    // Ouve eventos globais disparados via emitToast()
    useEffect(() => {
        const onToast = (event: Event) => {
            const detail = (
                event as CustomEvent<{
                    type: ToastMessage['type'];
                    message?: string;
                    text?: string;
                }>
            ).detail;
            const msg = detail?.message || detail?.text;
            if (!msg) return;
            const id = `toast-${Date.now()}-${Math.random().toString(36).slice(2, 6)}`;
            setToasts((prev) => [...prev.slice(-3), { id, type: detail.type || 'info', message: msg }]);
        };
        window.addEventListener('greenair:toast', onToast);
        return () => window.removeEventListener('greenair:toast', onToast);
    }, []);

    if (toasts.length === 0) return null;

    return (
        <div
            className="pointer-events-none fixed bottom-5 right-5 z-[60] flex max-w-md flex-col gap-2.5"
            role="status"
            aria-live="polite"
        >
            {toasts.map((toast) => {
                const styles =
                    toast.type === 'success'
                        ? 'border-emerald-200 bg-surface text-ink-900'
                        : toast.type === 'error'
                        ? 'border-red-200 bg-surface text-ink-900'
                        : 'border-line-strong bg-surface text-ink-900';

                const Icon =
                    toast.type === 'success'
                        ? CheckCircle2
                        : toast.type === 'error'
                        ? AlertCircle
                        : Info;

                const iconColor =
                    toast.type === 'success'
                        ? 'text-status-healthy'
                        : toast.type === 'error'
                        ? 'text-status-risk'
                        : 'text-canopy-700';

                return (
                    <div
                        key={toast.id}
                        className={`animate-fade-up pointer-events-auto flex items-start gap-3 rounded-xl border px-4 py-3.5 shadow-lg ${styles}`}
                    >
                        <Icon className={`mt-0.5 h-5 w-5 shrink-0 ${iconColor}`} />
                        <p className="flex-1 text-sm font-medium leading-snug">{toast.message}</p>
                        <button
                            type="button"
                            onClick={() => removeToast(toast.id)}
                            className="rounded-md p-0.5 text-ink-400 hover:bg-surface-subtle hover:text-ink-800"
                            aria-label="Fechar aviso"
                        >
                            <X className="h-4 w-4" />
                        </button>
                    </div>
                );
            })}
        </div>
    );
}
