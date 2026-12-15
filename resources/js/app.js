import './bootstrap';
import gsap from 'gsap';
import { refreshLucideIcons } from './ui/lucide-icons';

/**
 * Global DIZANY Stage 2 UI helper exposed for legacy & modular POS/Superadmin scripts.
 */
window.DizanyUI = {
    refreshIcons: refreshLucideIcons,
    icon(name, size = 16, extraClass = '') {
        const cls = extraClass ? `dz-icon ${extraClass}` : 'dz-icon';
        return `<i data-lucide="${name}" width="${size}" height="${size}" stroke-width="1.85" class="${cls}" aria-hidden="true"></i>`;
    },
    toast(message, variant = 'info', title = '') {
        let container = document.getElementById('dizany-toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'dizany-toast-container';
            container.className = 'ds-toast-container';
            container.setAttribute('aria-live', 'polite');
            document.body.appendChild(container);
        }

        const iconMap = {
            success: 'check-circle-2',
            danger: 'triangle-alert',
            warning: 'alert-circle',
            info: 'info',
        };
        const toast = document.createElement('div');
        toast.className = 'ds-toast';
        toast.dataset.variant = variant;
        toast.innerHTML = `
            ${this.icon(iconMap[variant] || 'info', 18)}
            <div class="flex-grow-1 small">
                ${title ? `<div class="fw-bold mb-1">${title}</div>` : ''}
                <div>${message}</div>
            </div>
        `;
        container.appendChild(toast);
        refreshLucideIcons(toast);

        const reduceMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches;
        if (!reduceMotion) {
            gsap.fromTo(toast, { y: 12, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: 0.22, ease: 'power2.out' });
        }

        window.setTimeout(() => {
            if (!reduceMotion) {
                gsap.to(toast, { y: 8, autoAlpha: 0, duration: 0.18, onComplete: () => toast.remove() });
            } else {
                toast.remove();
            }
        }, 4200);
    },
};

const enhanceNewModalTitles = () => {
    document.querySelectorAll('.modal .modal-title').forEach((title) => {
        const plainText = (title.textContent || '').trim();
        const isCreateTitle = /^(nuevo|nueva)\b/i.test(plainText);
        const hasPrefix = title.querySelector('.modal-title-prefix');
        const hasAnyIcon = title.querySelector('i, svg');

        if (!isCreateTitle || hasPrefix || hasAnyIcon) {
            return;
        }

        const prefix = document.createElement('span');
        prefix.className = 'modal-title-prefix';
        prefix.setAttribute('aria-hidden', 'true');
        prefix.innerHTML = '<i data-lucide="plus" width="15" height="15" stroke-width="2.1" class="dz-icon"></i>';
        title.prepend(prefix);
        refreshLucideIcons(prefix);
    });
};

let lucideRafPending = false;
const dirtyLucideRoots = new Set();
const scheduleLucideHydration = (targetRoot = document) => {
    dirtyLucideRoots.add(targetRoot && typeof targetRoot.querySelectorAll === 'function' ? targetRoot : document);
    if (lucideRafPending) return;
    lucideRafPending = true;
    window.requestAnimationFrame(() => {
        lucideRafPending = false;
        const roots = Array.from(dirtyLucideRoots);
        dirtyLucideRoots.clear();
        if (roots.includes(document) || roots.includes(document.body)) {
            refreshLucideIcons(document);
            return;
        }
        roots.forEach((root) => {
            if (root.isConnected) {
                refreshLucideIcons(root);
            }
        });
    });
};

const initNonBlockingConsoleEntrance = () => {
    const targets = document.querySelectorAll('.ds-anim-reveal');
    if (!targets.length) return;

    const mm = gsap.matchMedia();
    mm.add('(prefers-reduced-motion: no-preference)', () => {
        gsap.from(targets, {
            y: 10,
            autoAlpha: 0,
            duration: 0.28,
            stagger: 0.04,
            ease: 'power2.out',
            clearProps: 'transform,opacity,visibility',
        });
    });
};

document.addEventListener('DOMContentLoaded', () => {
    refreshLucideIcons(document);
    enhanceNewModalTitles();
    initNonBlockingConsoleEntrance();

    document.querySelectorAll('.modal').forEach((modalElement) => {
        modalElement.addEventListener('shown.bs.modal', () => {
            enhanceNewModalTitles();
            refreshLucideIcons(modalElement);
        });
    });

    document.querySelectorAll('[data-bs-toggle="tab"], [data-bs-toggle="pill"]').forEach((tabTrigger) => {
        tabTrigger.addEventListener('shown.bs.tab', () => scheduleLucideHydration());
    });

    new MutationObserver((mutations) => {
        for (const mutation of mutations) {
            for (const node of mutation.addedNodes) {
                if (node.nodeType !== Node.ELEMENT_NODE) continue;
                if (node.tagName === 'SVG' || node.classList?.contains('dz-icon')) continue;
                if (node.matches?.('[data-lucide]') || node.querySelector?.('[data-lucide]')) {
                    scheduleLucideHydration(node.parentElement || document.body);
                }
            }
        }
    }).observe(document.body, { childList: true, subtree: true });
});
