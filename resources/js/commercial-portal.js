import gsap from 'gsap';
import './ui/lucide-icons';
import { refreshLucideIcons } from './ui/lucide-icons';

document.addEventListener('DOMContentLoaded', () => {
    initCleanAuthInputs();
    initAuthThemeHandlers();
    initMobileCommercialNav();
    initPasswordToggles();
    initCapsLockHints();
    initAuthSubmitLoading();
    initPlansCycleControl();
    initRegisterExperience();
    initPortalAnimations();
});

function initCapsLockHints() {
    document.querySelectorAll('[data-caps-target]').forEach((input) => {
        const target = document.getElementById(input.dataset.capsTarget);
        if (!target) return;

        const update = (event) => {
            if (typeof event.getModifierState === 'function') {
                target.classList.toggle('is-visible', event.getModifierState('CapsLock'));
            }
        };

        input.addEventListener('keydown', update);
        input.addEventListener('keyup', update);
        input.addEventListener('blur', () => target.classList.remove('is-visible'));
    });
}

function initAuthSubmitLoading() {
    document.querySelectorAll('[data-auth-loading-form]').forEach((form) => {
        form.addEventListener('submit', () => {
            const btn = form.querySelector('button[type="submit"]');
            if (!btn || btn.classList.contains('is-loading')) return;
            const loadingText = btn.dataset.loadingText || 'Procesando...';
            btn.classList.add('is-loading');
            btn.innerHTML = `<span class="auth-spinner" aria-hidden="true"></span><span>${loadingText}</span>`;
        });
    });
}

function initCleanAuthInputs() {
    const cleanInputs = Array.from(document.querySelectorAll('[data-clean-auth-input]'));
    if (!cleanInputs.length) return;

    const unlock = (input) => {
        if (!input.readOnly) return;
        input.readOnly = false;
        input.removeAttribute('readonly');
        input.dataset.userInteracted = '1';
    };

    cleanInputs.forEach((input) => {
        if (!input.dataset.userInteracted) {
            input.value = '';
        }
        ['pointerdown', 'mousedown', 'touchstart', 'keydown', 'focus'].forEach((evtName) => {
            input.addEventListener(evtName, () => unlock(input), { passive: true });
        });
    });

    window.addEventListener('pageshow', (event) => {
        cleanInputs.forEach((input) => {
            if (event.persisted || !input.dataset.userInteracted) {
                input.readOnly = true;
                input.setAttribute('readonly', 'readonly');
                input.value = '';
            }
        });
    });
}

function initAuthThemeHandlers() {
    if (window.DizanyTheme && typeof window.DizanyTheme.bindToggles === 'function') {
        window.DizanyTheme.bindToggles();
    }
}

function initMobileCommercialNav() {
    const toggle = document.getElementById('lpNavToggle');
    const nav = document.getElementById('lpMainNav');
    if (toggle && nav) {
        toggle.addEventListener('click', () => {
            const open = nav.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });

        nav.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', () => {
                nav.classList.remove('is-open');
                toggle.setAttribute('aria-expanded', 'false');
            });
        });
    }

    const accessMenu = document.querySelector('[data-lp-access-menu]');
    if (accessMenu) {
        document.addEventListener('click', (event) => {
            if (!accessMenu.contains(event.target)) {
                accessMenu.removeAttribute('open');
            }
        });
    }
}

function initPasswordToggles() {
    document.querySelectorAll('[data-auth-password-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.dataset.authPasswordToggle;
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input) return;

            let show = false;
            if (input.classList.contains('auth-masked-password')) {
                show = !input.classList.contains('is-visible');
                input.classList.toggle('is-visible', show);
            } else {
                show = input.type === 'password';
                input.type = show ? 'text' : 'password';
            }
            btn.setAttribute('aria-pressed', String(show));
            btn.setAttribute('aria-label', show ? 'Ocultar contraseña' : 'Mostrar contraseña');

            // Replace Lucide icon cleanly on state toggle
            btn.innerHTML = `<i data-lucide="${show ? 'eye-off' : 'eye'}" width="17" height="17" stroke-width="1.85" class="dz-icon" aria-hidden="true"></i>`;
            refreshLucideIcons(btn);
        });
    });
}

function initPlansCycleControl() {
    const buttons = document.querySelectorAll('[data-lp-cycle]');
    if (!buttons.length) return;

    const applyCycle = (cycle) => {
        const isAnnual = cycle === 'annual';
        buttons.forEach((btn) => {
            const active = btn.dataset.lpCycle === cycle;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        });

        document.querySelectorAll('[data-lp-price]').forEach((el) => {
            el.textContent = isAnnual ? el.dataset.annual : el.dataset.monthly;
        });

        document.querySelectorAll('[data-lp-period]').forEach((el) => {
            el.textContent = isAnnual ? '/ año' : '/ mes';
        });
    };

    buttons.forEach((btn) => {
        btn.addEventListener('click', () => applyCycle(btn.dataset.lpCycle));
    });
}

function initRegisterExperience() {
    const form = document.getElementById('tenantRegisterForm');
    if (!form) return;

    const nombre = document.getElementById('regNombreEmpresa');
    const slug = document.getElementById('regSlug');
    const slugPreview = document.getElementById('regSlugPreview');
    const planSummaryName = document.getElementById('regSelectedPlanName');
    const planSummaryPrice = document.getElementById('regSelectedPlanPrice');
    const planSummaryTrial = document.getElementById('regSelectedPlanTrial');
    const progressLabel = document.getElementById('regProgressPercent');
    const progressFill = document.getElementById('regProgressFill');
    const stepPills = {
        1: document.querySelector('[data-reg-step="1"]'),
        2: document.querySelector('[data-reg-step="2"]'),
        3: document.querySelector('[data-reg-step="3"]'),
    };
    const planOptions = Array.from(document.querySelectorAll('[data-reg-plan-card]'));

    let slugEdited = slug && slug.value.trim() !== '';

    const toSlug = (val) =>
        val
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '')
            .slice(0, 60);

    const updateSlugPreview = () => {
        if (!slugPreview) return;
        const currentSlug = slug?.value.trim() || toSlug(nombre?.value || '') || 'tu-negocio';
        slugPreview.textContent = `/t/${currentSlug}`;
    };

    slug?.addEventListener('input', () => {
        slugEdited = slug.value.trim() !== '';
        updateSlugPreview();
    });

    nombre?.addEventListener('input', () => {
        if (!slugEdited && slug) {
            slug.value = toSlug(nombre.value);
        }
        updateSlugPreview();
        updateProgress();
    });

    const syncPlanCards = () => {
        const checkedRadio = form.querySelector('input[name="plan_code"]:checked');
        planOptions.forEach((card) => {
            const radio = card.querySelector('input[name="plan_code"]');
            const selected = radio === checkedRadio;
            card.classList.toggle('is-selected', selected);
            if (selected) {
                if (planSummaryName) planSummaryName.textContent = card.dataset.planName || '';
                if (planSummaryPrice) planSummaryPrice.textContent = card.dataset.planPrice || '';
                if (planSummaryTrial) planSummaryTrial.textContent = card.dataset.planTrial || '';
            }
        });
    };

    planOptions.forEach((card) => {
        const radio = card.querySelector('input[name="plan_code"]');
        radio?.addEventListener('change', () => {
            syncPlanCards();
            updateProgress();
        });
    });

    const requiredAdminFields = ['nombre_usuario', 'email', 'password', 'password_confirmation']
        .map((n) => form.querySelector(`[name="${n}"]`))
        .filter(Boolean);

    const updateProgress = () => {
        const step1Done = Boolean(nombre && nombre.value.trim().length > 1);
        const step2Done = requiredAdminFields.every((el) => el.value.trim().length > 0);
        const step3Done = Boolean(form.querySelector('input[name="plan_code"]:checked'));

        const completedCount = [step1Done, step2Done, step3Done].filter(Boolean).length;
        const percent = Math.round((completedCount / 3) * 100);

        if (progressLabel) progressLabel.textContent = `${percent}%`;
        if (progressFill) progressFill.style.width = `${percent}%`;

        if (stepPills[1]) {
            stepPills[1].classList.toggle('is-complete', step1Done);
            stepPills[1].classList.toggle('is-active', !step1Done);
        }
        if (stepPills[2]) {
            stepPills[2].classList.toggle('is-complete', step2Done);
            stepPills[2].classList.toggle('is-active', step1Done && !step2Done);
        }
        if (stepPills[3]) {
            stepPills[3].classList.toggle('is-complete', step3Done);
            stepPills[3].classList.toggle('is-active', step1Done && step2Done && !step3Done);
        }
    };

    form.querySelectorAll('input').forEach((input) => {
        input.addEventListener('input', updateProgress);
        input.addEventListener('change', updateProgress);
    });

    updateSlugPreview();
    syncPlanCards();
    updateProgress();
}

function initPortalAnimations() {
    const mm = gsap.matchMedia();

    mm.add('(prefers-reduced-motion: reduce)', () => {
        gsap.set('.cm-anim, .auth-anim-left, .auth-anim-form', { autoAlpha: 1, clearProps: 'transform' });
    });

    mm.add('(prefers-reduced-motion: no-preference)', () => {
        const targets = document.querySelectorAll('.cm-anim');
        if (targets.length) {
            gsap.fromTo(
                targets,
                { y: 14, autoAlpha: 0 },
                { y: 0, autoAlpha: 1, duration: 0.42, stagger: 0.05, ease: 'power3.out', clearProps: 'transform,opacity,visibility' }
            );
        }

        const authTargets = document.querySelectorAll('.auth-anim-left, .auth-anim-form');
        if (authTargets.length) {
            gsap.fromTo(
                authTargets,
                { y: 12, autoAlpha: 0 },
                { y: 0, autoAlpha: 1, duration: 0.4, stagger: 0.035, ease: 'power3.out', clearProps: 'transform,opacity,visibility' }
            );
        }
    });
}
