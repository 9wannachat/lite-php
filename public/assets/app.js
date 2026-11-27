'use strict';

(() => {
    const root = document.documentElement;
    let mode = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    try {
        mode = localStorage.getItem('litephp-theme') ?? mode;
    } catch {
        // A browser policy may disable storage.
    }
    root.dataset.theme = mode === 'dark' ? 'dark' : 'light';

    document.addEventListener('alpine:init', () => {
        Alpine.data('liteTheme', () => ({
            dark: root.dataset.theme === 'dark',
            toggle() {
                this.dark = !this.dark;
                root.dataset.theme = this.dark ? 'dark' : 'light';
                try {
                    localStorage.setItem('litephp-theme', root.dataset.theme);
                } catch {
                    // The theme remains available for the current page.
                }
            },
        }));
    });

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-dialog-open]');
        if (!trigger) return;
        const dialog = document.getElementById(trigger.dataset.dialogOpen);
        if (dialog instanceof HTMLDialogElement && !dialog.open) {
            dialog.addEventListener('close', () => trigger.focus(), { once: true });
            dialog.showModal();
        }
    });

    document.addEventListener('htmx:beforeSwap', (event) => {
        if (event.detail.xhr.status === 422 && event.detail.target?.id === 'gallery-form') {
            event.detail.shouldSwap = true;
            event.detail.isError = false;
        }
    });
    document.addEventListener('htmx:afterSettle', (event) => {
        if (event.detail.elt?.id === 'gallery-form') {
            event.detail.elt.querySelector('[aria-invalid="true"]')?.focus();
        }
    });
})();
