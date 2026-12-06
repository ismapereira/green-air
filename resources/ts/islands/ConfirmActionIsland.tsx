import React, { useState } from 'react';
import { Trash2, AlertTriangle, X } from 'lucide-react';
import { getCsrfToken } from '@/lib/api';

interface ConfirmActionProps {
    actionUrl: string;
    label?: string;
    buttonLabel?: string;
    title: string;
    description: string;
    confirmLabel?: string;
    variant?: 'danger-outline' | 'danger-icon' | 'danger-solid';
}

/**
 * Botão + Modal de Confirmação Reutilizável para ações destrutivas (substitui window.confirm)
 */
export default function ConfirmActionIsland({
    actionUrl,
    label,
    buttonLabel,
    title,
    description,
    confirmLabel = 'Confirmar exclusão',
    variant = 'danger-outline',
}: ConfirmActionProps) {
    const resolvedLabel = label || buttonLabel || 'Excluir';
    const [open, setOpen] = useState(false);

    const btnClass =
        variant === 'danger-icon'
            ? 'inline-flex items-center gap-1 rounded-lg border border-red-200 bg-red-50/70 px-2.5 py-1.5 text-xs font-semibold text-red-700 transition-colors hover:bg-red-100'
            : variant === 'danger-solid'
            ? 'inline-flex items-center gap-1.5 rounded-lg bg-status-risk px-4 py-2 text-sm font-semibold text-white hover:bg-red-700'
            : 'inline-flex items-center gap-1.5 rounded-lg border border-red-200 bg-surface px-3.5 py-2 text-sm font-medium text-red-700 transition-colors hover:bg-red-50';

    return (
        <>
            <button type="button" onClick={() => setOpen(true)} className={btnClass}>
                <Trash2 className="h-3.5 w-3.5" />
                <span>{resolvedLabel}</span>
            </button>

            {open && (
                <div
                    className="fixed inset-0 z-[70] flex items-center justify-center bg-ink-950/50 p-4 backdrop-blur-xs"
                    role="dialog"
                    aria-modal="true"
                >
                    <div className="animate-fade-up w-full max-w-md rounded-2xl border border-line bg-surface p-6 shadow-2xl">
                        <div className="flex items-start justify-between gap-3">
                            <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-50 text-status-risk">
                                <AlertTriangle className="h-5 w-5" />
                            </div>
                            <button
                                type="button"
                                onClick={() => setOpen(false)}
                                className="rounded-lg p-1 text-ink-400 hover:bg-surface-subtle hover:text-ink-800"
                                aria-label="Fechar"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>

                        <h3 className="mt-4 font-display text-lg font-semibold text-ink-950">
                            {title}
                        </h3>
                        <p className="mt-1.5 text-sm leading-relaxed text-ink-600">
                            {description}
                        </p>

                        <div className="mt-6 flex items-center justify-end gap-2.5">
                            <button
                                type="button"
                                onClick={() => setOpen(false)}
                                className="rounded-lg border border-line px-4 py-2 text-sm font-medium text-ink-700 hover:bg-surface-subtle"
                            >
                                Cancelar
                            </button>
                            <form method="POST" action={actionUrl}>
                                <input type="hidden" name="_csrf" value={getCsrfToken()} />
                                <button
                                    type="submit"
                                    className="rounded-lg bg-status-risk px-4 py-2 text-sm font-semibold text-white hover:bg-red-700"
                                >
                                    {confirmLabel}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            )}
        </>
    );
}
