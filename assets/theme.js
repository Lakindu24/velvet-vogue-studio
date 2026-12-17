'use strict';

(() => {
    const storageKey = 'velvet-vogue-theme';
    const systemTheme = matchMedia('(prefers-color-scheme: dark)');
    const root = document.documentElement;
    let preference;
    let toggle;
    let label;

    function readPreference() {
        try {
            const saved = localStorage.getItem(storageKey);
            return saved === 'dark' || saved === 'light' ? saved : null;
        } catch {
            return null;
        }
    }

    function applyTheme() {
        const theme = preference ?? (systemTheme.matches ? 'dark' : 'light');
        root.dataset.theme = theme;
        if (!toggle) return;
        const dark = theme === 'dark';
        label.textContent = dark ? 'Dark mode' : 'Light mode';
        const description = label.textContent + '. Switch to ' + (dark ? 'light' : 'dark') + ' mode';
        toggle.setAttribute('aria-label', description);
        toggle.title = description;
    }

    preference = readPreference();
    applyTheme();
    systemTheme.addEventListener('change', applyTheme);
    window.addEventListener('storage', event => {
        if (event.key !== storageKey && event.key !== null) return;
        preference = readPreference();
        applyTheme();
    });

    document.addEventListener('DOMContentLoaded', () => {
        toggle = document.querySelector('.theme-toggle');
        if (!toggle) return;
        label = toggle.querySelector('.theme-toggle-label');
        applyTheme();
        toggle.hidden = false;
        toggle.addEventListener('click', () => {
            preference = root.dataset.theme === 'dark' ? 'light' : 'dark';
            applyTheme();
            try {
                localStorage.setItem(storageKey, preference);
            } catch {
                // The current page can still switch themes when storage is blocked.
            }
        });
    });
})();
