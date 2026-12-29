export type Theme = 'light' | 'dark';

const STORAGE_KEY = 'theme';
const ATTRIBUTE_NAME = 'data-theme';

let currentTheme = $state<Theme>(readInitialTheme());

function readInitialTheme(): Theme {
    if (typeof document === 'undefined') {
        return 'dark';
    }

    const attr = document.documentElement.getAttribute(ATTRIBUTE_NAME);

    if (attr === 'light' || attr === 'dark') {
        return attr;
    }

    return 'dark';
}

function applyTheme(theme: Theme): void {
    currentTheme = theme;

    if (typeof document !== 'undefined') {
        document.documentElement.setAttribute(ATTRIBUTE_NAME, theme);
    }

    if (typeof localStorage !== 'undefined') {
        localStorage.setItem(STORAGE_KEY, theme);
    }
}

export function getTheme(): Theme {
    return currentTheme;
}

export function setTheme(theme: Theme): void {
    applyTheme(theme);
}

export function toggleTheme(): void {
    applyTheme(currentTheme === 'light' ? 'dark' : 'light');
}
