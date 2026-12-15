import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

/**
 * Selective GSAP-powered numeric counter animation compatible with Magic UI NumberTicker pattern.
 * Usage in Blade: <span data-magic-counter="128" data-magic-suffix=" CDR OK">128 CDR OK</span>
 */
export function initMagicCounters(scope = document) {
    const elements = Array.from((scope || document).querySelectorAll('[data-magic-counter]'));
    if (!elements.length) return;

    const mm = gsap.matchMedia();

    mm.add('(prefers-reduced-motion: reduce)', () => {
        elements.forEach((el) => {
            const target = Number(el.dataset.magicCounter || 0);
            const prefix = el.dataset.magicPrefix || '';
            const suffix = el.dataset.magicSuffix || '';
            const decimals = Number(el.dataset.magicDecimals || 0);
            el.textContent = `${prefix}${target.toLocaleString('es-PE', {
                minimumFractionDigits: decimals,
                maximumFractionDigits: decimals,
            })}${suffix}`;
        });
    });

    mm.add('(prefers-reduced-motion: no-preference)', () => {
        elements.forEach((el) => {
            const target = Number(el.dataset.magicCounter || 0);
            const prefix = el.dataset.magicPrefix || '';
            const suffix = el.dataset.magicSuffix || '';
            const decimals = Number(el.dataset.magicDecimals || 0);
            const state = { val: 0 };

            gsap.to(state, {
                val: target,
                duration: 0.9,
                ease: 'power2.out',
                scrollTrigger: {
                    trigger: el,
                    start: 'top 90%',
                    once: true,
                },
                onUpdate: () => {
                    el.textContent = `${prefix}${state.val.toLocaleString('es-PE', {
                        minimumFractionDigits: decimals,
                        maximumFractionDigits: decimals,
                    })}${suffix}`;
                },
            });
        });
    });
}
