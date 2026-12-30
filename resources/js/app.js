import { createIcons, icons } from 'lucide';
import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';

window.createIcons = createIcons;
window.lucideIcons = icons;
window.Swal = Swal;

const pendingRoots = new Set();
let lucideFrame;

function initLucide(root = document) {
    if (!root?.querySelectorAll) root = document;
    pendingRoots.add(root);
    if (lucideFrame) return;

    lucideFrame = requestAnimationFrame(() => {
        lucideFrame = null;
        const roots = pendingRoots.has(document) ? [document] : [...pendingRoots];
        pendingRoots.clear();
        for (const scope of roots) {
            if (!scope.isConnected) continue;
            const placeholders = scope.querySelectorAll('i[data-lucide]');
            if (!placeholders.length) continue;
            for (const el of placeholders) el.dataset.pendingIcon = el.dataset.lucide;
            createIcons({ icons, root: scope, nameAttr: 'data-pending-icon' });
            scope.querySelectorAll('[data-pending-icon]').forEach(el => el.removeAttribute('data-pending-icon'));
        }
    });
}

let sidebarScrollTop = 0;

document.addEventListener('livewire:navigating', () => {
    const sidebarNav = document.getElementById('desktop-sidebar-nav');
    if (sidebarNav) {
        sidebarScrollTop = sidebarNav.scrollTop;
    }
});

document.addEventListener('DOMContentLoaded', initLucide);
document.addEventListener('livewire:navigated', () => {
    const sidebarNav = document.getElementById('desktop-sidebar-nav');
    if (sidebarNav && sidebarScrollTop > 0) {
        sidebarNav.scrollTop = sidebarScrollTop;
    }
    initLucide();
});

function setupLivewireHooks() {
    window.Livewire.hook('morphed', ({ el }) => initLucide(el));
    window.Livewire.hook('island.morphed', ({ component }) => initLucide(component.el));
    initLucide();
}

if (window.Livewire) setupLivewireHooks();
else document.addEventListener('livewire:init', setupLivewireHooks, { once: true });

// Expose helper to refresh icons after dynamic DOM changes
window.refreshIcons = initLucide;

// Global Currency Formatter (Rupiah with thousand separator '.')
window.formatRupiahInput = function (el) {
    if (!el) return;
    const originalLen = el.value.length;
    const originalCursor = el.selectionStart;

    const digits = el.value.replace(/\D/g, '');
    if (!digits) {
        el.value = '';
        return;
    }

    const formatted = new Intl.NumberFormat('id-ID').format(digits);
    el.value = formatted;

    if (originalCursor !== null) {
        const diff = formatted.length - originalLen;
        const newPos = Math.max(0, originalCursor + diff);
        el.setSelectionRange(newPos, newPos);
    }
};
