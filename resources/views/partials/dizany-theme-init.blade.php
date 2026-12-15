<script>
    (() => {
        const storageKey = 'dizany-theme';
        window.__dizanyThemeContext = {
            context: 'pos',
            storageKey: storageKey,
        };

        const saved = localStorage.getItem(storageKey);

        const initial = saved === 'dark' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', initial);
        document.documentElement.setAttribute('data-theme-context', 'pos');

        const themeMeta = document.querySelector('meta[name="theme-color"]');
        if (themeMeta) {
            themeMeta.setAttribute('content', initial === 'dark' ? '#0b1220' : '#071a35');
        }
    })();

    window.DizanyTheme = window.DizanyTheme || {
        context: 'pos',
        storageKey: 'dizany-theme',
        current() {
            return document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
        },
        apply(theme) {
            const normalized = theme === 'dark' ? 'dark' : 'light';
            document.documentElement.setAttribute('data-theme', normalized);
            document.documentElement.setAttribute('data-theme-context', this.context);
            if (document.body) {
                document.body.classList.remove('theme-light', 'theme-dark');
                document.body.classList.add(normalized === 'dark' ? 'theme-dark' : 'theme-light');
            }
            localStorage.setItem(this.storageKey, normalized);
            const themeMeta = document.querySelector('meta[name="theme-color"]');
            if (themeMeta) {
                themeMeta.setAttribute('content', normalized === 'dark' ? '#0b1220' : '#071a35');
            }
            document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
                const isDark = normalized === 'dark';
                btn.setAttribute('aria-pressed', String(isDark));
                btn.setAttribute('title', isDark ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro');
                const icon = btn.querySelector('[data-theme-icon]');
                if (icon) {
                    icon.className = isDark ? 'fas fa-sun' : 'fas fa-moon';
                }
                const label = btn.querySelector('[data-theme-label]');
                if (label) {
                    label.textContent = isDark ? 'Claro' : 'Oscuro';
                }
            });
            document.dispatchEvent(new CustomEvent('dizany:theme-changed', {
                detail: {
                    theme: normalized,
                    context: this.context,
                    storageKey: this.storageKey,
                },
            }));
            return normalized;
        },
        toggle() {
            return this.apply(this.current() === 'dark' ? 'light' : 'dark');
        },
        bindToggles() {
            const theme = this.current();
            this.apply(theme);
            document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
                if (btn.dataset.themeBound === '1') return;
                btn.dataset.themeBound = '1';
                btn.addEventListener('click', () => this.toggle());
            });
        },
    };

    document.addEventListener('DOMContentLoaded', () => {
        window.DizanyTheme.bindToggles();
    });

    window.addEventListener('storage', (event) => {
        if (event.key !== window.DizanyTheme.storageKey) return;
        if (event.newValue === 'light' || event.newValue === 'dark') {
            window.DizanyTheme.apply(event.newValue);
        }
    });
</script>
