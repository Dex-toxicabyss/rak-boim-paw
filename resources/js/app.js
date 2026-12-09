document.addEventListener('DOMContentLoaded', () => {
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const SIDEBAR_STORAGE_KEY = 'rakboim_sidebar_expanded';
    const PILL_STORAGE_KEY = 'rakboim_nav_pill_top';
    const root = document.documentElement;

    const replayStagger = (container) => {
        if (prefersReducedMotion || !container) {
            return;
        }
        container.querySelectorAll('.cascade-item').forEach((item) => {
            item.classList.remove('cascade-item');
            void item.offsetWidth;
            item.classList.add('cascade-item');
        });
    };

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

    // 4. Sliding Active Pill across Blade pages via sessionStorage
    const slidingNav = document.querySelector('[data-sliding-nav]');
    const slidingPill = document.getElementById('sidebar-active-pill');

    if (slidingNav) {
        const activeLink = slidingNav.querySelector('[data-nav-active="true"]');

        slidingNav.querySelectorAll('[data-nav-link]').forEach((link) => {
            link.addEventListener('click', () => {
                if (!activeLink) {
                    return;
                }
                try {
                    window.sessionStorage.setItem(PILL_STORAGE_KEY, String(activeLink.offsetTop));
                } catch {
                    // Abaikan jika sessionStorage tidak tersedia
                }
            });
        });

        if (slidingPill && activeLink && !prefersReducedMotion) {
            try {
                const prevTopRaw = window.sessionStorage.getItem(PILL_STORAGE_KEY);
                window.sessionStorage.removeItem(PILL_STORAGE_KEY);
                const prevTop = prevTopRaw !== null ? parseFloat(prevTopRaw) : NaN;
                const targetTop = activeLink.offsetTop;

                if (!Number.isNaN(prevTop) && Math.abs(prevTop - targetTop) > 1) {
                    slidingPill.style.transition = 'none';
                    slidingPill.style.height = `${activeLink.offsetHeight}px`;
                    slidingPill.style.transform = `translateY(${prevTop}px)`;
                    slidingNav.classList.add('is-sliding');
                    void slidingPill.offsetHeight;

                    slidingPill.style.transition = '';
                    requestAnimationFrame(() => {
                        slidingPill.style.transform = `translateY(${targetTop}px)`;
                    });

                    window.setTimeout(() => {
                        slidingNav.classList.remove('is-sliding');
                    }, 340);
                }
            } catch {
                slidingNav.classList.remove('is-sliding');
            }
        }
    }

    // 5. Collapsible Simplified Semi-Glass Sidebar (72px <-> 252px, rounded-[28px])
    const collapseToggles = document.querySelectorAll('[data-sidebar-collapse-toggle]');
    const dockTooltip = document.getElementById('dock-tooltip');
    if (dockTooltip) {
        dockTooltip.classList.remove('hidden');
    }

    const resetDockMagnification = () => {
        if (sidebar) {
            sidebar.classList.remove('is-dock-hovering');
            sidebar.querySelectorAll('[data-dock-item]').forEach((item) => {
                item.style.transform = '';
            });
        }
        if (dockTooltip) {
            dockTooltip.classList.remove('is-visible');
        }
    };

    const syncCollapseAria = () => {
        const isExpanded = root.classList.contains('sidebar-expanded');
        collapseToggles.forEach((btn) => {
            btn.setAttribute('aria-expanded', isExpanded ? 'true' : 'false');
        });
        if (isExpanded) {
            resetDockMagnification();
        }
    };

    const setSidebarExpanded = (expand) => {
        root.classList.toggle('sidebar-expanded', expand);
        try {
            window.localStorage.setItem(SIDEBAR_STORAGE_KEY, expand ? 'true' : 'false');
        } catch {
            // Abaikan jika storage browser dibatasi
        }
        syncCollapseAria();
    };

    syncCollapseAria();

    requestAnimationFrame(() => {
        root.classList.add('sidebar-ready');
    });

    collapseToggles.forEach((btn) => {
        btn.addEventListener('click', () => {
            setSidebarExpanded(!root.classList.contains('sidebar-expanded'));
        });
    });

    // 6. Sidebar Search Trigger (Expand + Fokus #sidebar-search) & Shortcuts Ctrl+K / Ctrl+B
    const sidebarSearch = document.getElementById('sidebar-search');
    const focusSidebarSearch = () => {
        if (!sidebarSearch) {
            return;
        }
        if (window.innerWidth >= 1024) {
            if (!root.classList.contains('sidebar-expanded')) {
                setSidebarExpanded(true);
            }
        } else if (sidebar && backdrop) {
            sidebar.classList.remove('-translate-x-full');
            backdrop.classList.remove('hidden');
        }
        window.setTimeout(() => {
            sidebarSearch.focus();
            sidebarSearch.select();
        }, 80);
    };

    document.querySelectorAll('[data-sidebar-search-trigger]').forEach((btn) => {
        btn.addEventListener('click', focusSidebarSearch);
    });

    document.addEventListener('keydown', (event) => {
        const tag = event.target instanceof HTMLElement ? event.target.tagName : '';
        const isInput = ['INPUT', 'TEXTAREA', 'SELECT'].includes(tag);

        if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k' && sidebarSearch) {
            event.preventDefault();
            focusSidebarSearch();
            return;
        }

        if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'b' && !isInput) {
            event.preventDefault();
            setSidebarExpanded(!root.classList.contains('sidebar-expanded'));
        }
    });

    // 7. macOS Dock Magnification Wave + Floating Tooltip saat Sidebar Collapsed
    if (sidebar) {
        const dockItems = Array.from(sidebar.querySelectorAll('[data-dock-item]'));

        sidebar.addEventListener('pointermove', (event) => {
            if (window.innerWidth < 1024 || root.classList.contains('sidebar-expanded')) {
                return;
            }
            if (!prefersReducedMotion) {
                sidebar.classList.add('is-dock-hovering');
            }

            let closestItem = null;
            let minDist = Infinity;

            dockItems.forEach((item) => {
                const rect = item.getBoundingClientRect();
                const centerY = rect.top + rect.height / 2;
                const dist = Math.abs(event.clientY - centerY);

                if (dist < minDist) {
                    minDist = dist;
                    closestItem = { item, rect };
                }

                if (!prefersReducedMotion) {
                    const gaussian = Math.exp(-(dist * dist) / (2 * 44 * 44));
                    const scale = 1 + 0.18 * gaussian;
                    const shiftX = (scale - 1) * 14;
                    item.style.transform = `translateX(${shiftX.toFixed(1)}px) scale(${scale.toFixed(3)})`;
                }
            });

            if (dockTooltip && closestItem && minDist < 28) {
                const label = closestItem.item.getAttribute('data-dock-label') || '';
                if (label !== '') {
                    const sbRect = sidebar.getBoundingClientRect();
                    dockTooltip.textContent = label;
                    const tipRect = dockTooltip.getBoundingClientRect();
                    const topPos = Math.min(
                        window.innerHeight - tipRect.height - 12,
                        Math.max(12, closestItem.rect.top + (closestItem.rect.height - tipRect.height) / 2),
                    );
                    dockTooltip.style.left = `${Math.round(sbRect.right + 10)}px`;
                    dockTooltip.style.top = `${Math.round(topPos)}px`;
                    dockTooltip.classList.add('is-visible');
                }
            } else if (dockTooltip) {
                dockTooltip.classList.remove('is-visible');
            }
        });

        sidebar.addEventListener('pointerleave', resetDockMagnification);
    }

    // 8. Fluid Workspace: Segmented View Switcher (List | Board) + Stagger Cascade Replay
    document.querySelectorAll('[data-segmented-switcher]').forEach((switcher) => {
        const indicator = switcher.querySelector('.segmented-indicator');
        const buttons = Array.from(switcher.querySelectorAll('[data-view-target]'));
        const storageKey = switcher.getAttribute('data-storage-key') || 'rakboim_workspace_view';
        const panels = new Map();

        document.querySelectorAll('[data-view-panel]').forEach((panel) => {
            panels.set(panel.getAttribute('data-view-panel'), panel);
        });

        const moveIndicator = (targetBtn, instant = false) => {
            if (!indicator || !targetBtn) {
                return;
            }
            const applyPosition = () => {
                const x = Math.max(0, targetBtn.offsetLeft - 3);
                indicator.style.width = `${targetBtn.offsetWidth}px`;
                indicator.style.transform = `translateX(${x}px)`;
            };
            if (instant) {
                indicator.style.transition = 'none';
                applyPosition();
                void indicator.offsetWidth;
                indicator.style.transition = '';
            } else {
                applyPosition();
            }
        };

        const activateView = (targetName, replay = false) => {
            const activeBtn = buttons.find((b) => b.getAttribute('data-view-target') === targetName) || buttons[0];
            if (!activeBtn) {
                return;
            }
            const resolved = activeBtn.getAttribute('data-view-target');

            buttons.forEach((btn) => {
                btn.setAttribute('aria-pressed', btn === activeBtn ? 'true' : 'false');
            });

            panels.forEach((panel, name) => {
                const isSelected = name === resolved;
                panel.classList.toggle('hidden', !isSelected);
                if (isSelected && replay) {
                    replayStagger(panel);
                }
            });

            requestAnimationFrame(() => moveIndicator(activeBtn, !replay));

            try {
                window.localStorage.setItem(storageKey, resolved);
            } catch {
                // Ignore if browser storage is restricted
            }
        };

        let initialView = 'list';
        try {
            const saved = window.localStorage.getItem(storageKey);
            if (saved && panels.has(saved)) {
                initialView = saved;
            }
        } catch {
            initialView = 'list';
        }

        activateView(initialView, false);

        buttons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = btn.getAttribute('data-view-target') || 'list';
                activateView(target, true);
            });
        });

        window.addEventListener('resize', () => {
            const currentBtn = buttons.find((b) => b.getAttribute('aria-pressed') === 'true');
            moveIndicator(currentBtn, true);
        });
    });

    // 9. Floating Dark Hover Tooltip (#1D1D1F) for List Rows & Board Cards
    const hoverTooltip = document.getElementById('workspace-hover-tooltip');
    if (hoverTooltip) {
        hoverTooltip.classList.remove('hidden');
    }
    let activeHoverEl = null;

    const showWorkspaceTooltip = (targetEl) => {
        if (!hoverTooltip || !targetEl) {
            return;
        }
        const tracking = targetEl.getAttribute('data-tip-tracking') || '';
        const rack = targetEl.getAttribute('data-tip-rack') || '-';
        const payment = targetEl.getAttribute('data-tip-payment') || '';
        const status = targetEl.getAttribute('data-tip-status') || '';
        const parts = [tracking, rack, payment || status, 'Click for details'].filter(Boolean);

        hoverTooltip.textContent = parts.join(' · ');

        const elRect = targetEl.getBoundingClientRect();
        const tipRect = hoverTooltip.getBoundingClientRect();
        const clampedLeft = Math.min(
            window.innerWidth - tipRect.width - 12,
            Math.max(12, elRect.left + 16),
        );
        const topAbove = elRect.top - tipRect.height - 8;
        const resolvedTop = topAbove >= 12 ? topAbove : Math.min(window.innerHeight - tipRect.height - 12, elRect.bottom + 8);

        hoverTooltip.style.left = `${Math.round(clampedLeft)}px`;
        hoverTooltip.style.top = `${Math.round(resolvedTop)}px`;
        hoverTooltip.classList.add('is-visible');
    };

    const hideWorkspaceTooltip = () => {
        if (!hoverTooltip) {
            return;
        }
        hoverTooltip.classList.remove('is-visible');
        activeHoverEl = null;
    };

    if (hoverTooltip) {
        document.addEventListener('pointerover', (event) => {
            const targetEl = event.target instanceof Element ? event.target.closest('[data-hover-tooltip]') : null;
            if (!targetEl) {
                return;
            }
            if (activeHoverEl !== targetEl) {
                activeHoverEl = targetEl;
                showWorkspaceTooltip(targetEl);
            }
        });

        document.addEventListener('pointerout', (event) => {
            if (!activeHoverEl) {
                return;
            }
            const nextEl = event.relatedTarget instanceof Element ? event.relatedTarget.closest('[data-hover-tooltip]') : null;
            if (nextEl !== activeHoverEl) {
                hideWorkspaceTooltip();
            }
        });

        document.addEventListener('focusin', (event) => {
            const targetEl = event.target instanceof Element ? event.target.closest('[data-hover-tooltip]') : null;
            if (targetEl) {
                activeHoverEl = targetEl;
                showWorkspaceTooltip(targetEl);
            }
        });

        document.addEventListener('focusout', (event) => {
            const nextEl = event.relatedTarget instanceof Element ? event.relatedTarget.closest('[data-hover-tooltip]') : null;
            if (!nextEl) {
                hideWorkspaceTooltip();
            }
        });

        document.addEventListener('scroll', hideWorkspaceTooltip, true);
    }

    document.addEventListener('click', (event) => {
        const targetEl = event.target instanceof Element ? event.target.closest('[data-hover-tooltip][data-tip-url]') : null;
        if (!targetEl) {
            return;
        }
        if (event.target instanceof Element && event.target.closest('a, button')) {
            return;
        }
        const url = targetEl.getAttribute('data-tip-url');
        if (url) {
            window.location.href = url;
        }
    });

    // 10. Dynamic Cursor Specular Glint (--mx / --my) on .liquid-card & .liquid-chrome
    if (!prefersReducedMotion) {
        document.querySelectorAll('.liquid-card, .glass-surface, .liquid-chrome').forEach((surface) => {
            surface.addEventListener('pointermove', (event) => {
                const rect = surface.getBoundingClientRect();
                if (rect.width <= 0 || rect.height <= 0) {
                    return;
                }
                const mx = (((event.clientX - rect.left) / rect.width) * 100).toFixed(2);
                const my = (((event.clientY - rect.top) / rect.height) * 100).toFixed(2);
                surface.style.setProperty('--mx', `${mx}%`);
                surface.style.setProperty('--my', `${my}%`);
                surface.style.setProperty('--glint-opacity', '1');
            });

            surface.addEventListener('pointerleave', () => {
                surface.style.setProperty('--glint-opacity', '0');
            });
        });
    }
});
