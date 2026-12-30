
import './bootstrap';

import Alpine from 'alpinejs';
import { createIcons, icons } from 'lucide';

window.Alpine = Alpine;

Alpine.start();

function initializeLucideIcons() {
    createIcons({
        icons,
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeLucideIcons, {
        once: true,
    });
} else {
    initializeLucideIcons();
}
