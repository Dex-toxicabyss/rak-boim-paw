document.addEventListener('DOMContentLoaded', () => {
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const SIDEBAR_STORAGE_KEY = 'rakboim_sidebar_expanded';
    const root = document.documentElement;

    // 1. Numeric count-up animation (600ms ease-out cubic)
    document.querySelectorAll('[data-countup]').forEach((el) => {
        const target = parseFloat(el.getAttribute('data-countup') || '0');
        const decimals = parseInt(el.getAttribute('data-decimals') || '0', 10);
        const suffix = el.getAttribute('data-suffix') || '';

        if (Number.isNaN(target)) {
            return;
        }

        const formatValue = (val) => (decimals > 0 ? val.toFixed(decimals) : Math.round(val).toString()) + suffix;

        if (prefersReducedMotion || target === 0) {
            el.textContent = formatValue(target);
            return;
        }

        const duration = 600;
        const start = performance.now();

        const tick = (now) => {
            const elapsed = Math.min((now - start) / duration, 1);
            const eased = 1 - Math.pow(1 - elapsed, 3);
            el.textContent = formatValue(target * eased);
            if (elapsed < 1) {
                requestAnimationFrame(tick);
            } else {
                el.textContent = formatValue(target);
            }
        };

        requestAnimationFrame(tick);
    });

    // 2. Password visibility toggle buttons
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-toggle-password');
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input) {
                return;
            }

            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            btn.setAttribute('aria-pressed', isPassword ? 'true' : 'false');

            const eyeOpen = btn.querySelector('[data-eye-open]');
            const eyeClosed = btn.querySelector('[data-eye-closed]');
            if (eyeOpen && eyeClosed) {
                eyeOpen.classList.toggle('hidden', isPassword);
                eyeClosed.classList.toggle('hidden', !isPassword);
            }
        });
    });

    // 3. Responsive mobile sidebar drawer
    const sidebar = document.getElementById('app-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    document.querySelectorAll('[data-sidebar-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!sidebar || !backdrop) {
                return;
            }
            const isOpen = !sidebar.classList.contains('-translate-x-full');
            sidebar.classList.toggle('-translate-x-full', isOpen);
            backdrop.classList.toggle('hidden', isOpen);
        });
    });

    if (backdrop && sidebar) {
        backdrop.addEventListener('click', () => {
            sidebar.classList.add('-translate-x-full');
            backdrop.classList.add('hidden');
        });
    }

    // 4. Collapsible desktop Clear Glass sidebar persistence (rakboim_sidebar_expanded)
    const collapseToggles = document.querySelectorAll('[data-sidebar-collapse-toggle]');
    const syncCollapseAria = () => {
        const isExpanded = root.classList.contains('sidebar-expanded');
        collapseToggles.forEach((btn) => {
            btn.setAttribute('aria-expanded', isExpanded ? 'true' : 'false');
        });
    };

    syncCollapseAria();

    requestAnimationFrame(() => {
        root.classList.add('sidebar-ready');
    });

    collapseToggles.forEach((btn) => {
        btn.addEventListener('click', () => {
            const isExpanded = root.classList.toggle('sidebar-expanded');
            try {
                window.localStorage.setItem(SIDEBAR_STORAGE_KEY, isExpanded ? 'true' : 'false');
            } catch {
                // Abaikan jika storage browser dibatasi
            }
            syncCollapseAria();
        });
    });

    // 5. Focus Topbar Search via recessed sidebar button or Cmd/Ctrl+K
    const topbarSearch = document.getElementById('topbar-search');
    document.querySelectorAll('[data-focus-search]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (topbarSearch) {
                topbarSearch.focus();
                topbarSearch.select();
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k' && topbarSearch) {
            event.preventDefault();
            topbarSearch.focus();
            topbarSearch.select();
        }
    });
});
