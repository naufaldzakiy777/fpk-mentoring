import Alpine from 'alpinejs';

window.Alpine = Alpine;
Alpine.start();

function applyTheme(dark) {
    document.documentElement.classList.toggle('dark', dark);
    const meta = document.querySelector('meta[name="color-scheme"]');
    if (meta) {
        meta.setAttribute('content', dark ? 'dark' : 'light');
    }
}

window.toggleTheme = function toggleTheme() {
    const dark = !document.documentElement.classList.contains('dark');
    applyTheme(dark);
    try {
        localStorage.setItem('fpk-theme', dark ? 'dark' : 'light');
    } catch (_) {}
};

// Keep theme synchronized across tabs when updated in another window.
window.addEventListener('storage', (event) => {
    if (event.key === 'fpk-theme' && (event.newValue === 'dark' || event.newValue === 'light')) {
        applyTheme(event.newValue === 'dark');
    }
});

// Fallback light-dismiss for browsers without native HTMLDialogElement.closedBy support.
if (typeof HTMLDialogElement !== 'undefined' && !('closedBy' in HTMLDialogElement.prototype)) {
    const isOutside = (event, dialog) => {
        const rect = dialog.getBoundingClientRect();
        return (
            event.clientX < rect.left ||
            event.clientX > rect.right ||
            event.clientY < rect.top ||
            event.clientY > rect.bottom
        );
    };

    let activeDialog = null;

    document.addEventListener('pointerdown', (event) => {
        const target = event.target;
        if (target instanceof HTMLDialogElement && target.open && target.getAttribute('closedby') === 'any') {
            activeDialog = isOutside(event, target) ? target : null;
        } else {
            activeDialog = null;
        }
    });

    document.addEventListener('pointerup', (event) => {
        if (activeDialog && activeDialog.open && isOutside(event, activeDialog)) {
            activeDialog.close();
        }
        activeDialog = null;
    });
}
