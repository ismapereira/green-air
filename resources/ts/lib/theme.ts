/**
 * theme.ts — Gerenciamento do Modo Escuro Editorial ("Floresta Noturna")
 * Persiste preferência do usuário em localStorage, respeita prefers-color-scheme
 * e sincroniza classe `html.dark`, meta theme-color e evento global para gráficos.
 */

export type ThemeMode = 'light' | 'dark';

const STORAGE_KEY = 'greenair_theme';

export function getActiveTheme(): ThemeMode {
    if (typeof document === 'undefined') return 'light';
    return document.documentElement.classList.contains('dark') ? 'dark' : 'light';
}

export function applyTheme(mode: ThemeMode, persist = true): ThemeMode {
    if (typeof document === 'undefined') return mode;

    const root = document.documentElement;
    if (mode === 'dark') {
        root.classList.add('dark');
        root.dataset.theme = 'dark';
    } else {
        root.classList.remove('dark');
        root.dataset.theme = 'light';
    }

    const metaTheme = document.querySelector<HTMLMetaElement>('meta[name="theme-color"]');
    if (metaTheme) {
        metaTheme.content = mode === 'dark' ? '#0D1511' : '#143627';
    }

    if (persist) {
        try {
            window.localStorage.setItem(STORAGE_KEY, mode);
        } catch {
            // Navegação privada ou storage indisponível
        }
    }

    window.dispatchEvent(new CustomEvent('greenair:theme-changed', { detail: { theme: mode } }));
    return mode;
}

export function toggleTheme(): ThemeMode {
    const next: ThemeMode = getActiveTheme() === 'dark' ? 'light' : 'dark';
    return applyTheme(next, true);
}
