document.addEventListener('DOMContentLoaded', () => {
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const SIDEBAR_STORAGE_KEY = 'rakboim_sidebar_expanded';
    const PILL_STORAGE_KEY = 'rakboim_nav_pill_top';
    const root = document.documentElement;

    const replayStagger = (container) => {
        if (prefersReducedMotion || !container) {
            return;
        }
        const items = Array.from(container.querySelectorAll('.cascade-item'));
        items.forEach((item) => item.classList.remove('cascade-item'));
        void container.offsetWidth;
        items.forEach((item) => item.classList.add('cascade-item'));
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

    // 2. Password visibility toggle buttons (.t-icon-swap crossfade or hidden fallback)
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
                if (btn.classList.contains('t-icon-swap')) {
                    eyeOpen.classList.toggle('is-active-icon', !isPassword);
                    eyeOpen.classList.toggle('is-hidden-icon', isPassword);
                    eyeClosed.classList.toggle('is-active-icon', isPassword);
                    eyeClosed.classList.toggle('is-hidden-icon', !isPassword);
                } else {
                    eyeOpen.classList.toggle('hidden', isPassword);
                    eyeClosed.classList.toggle('hidden', !isPassword);
                }
            }
        });
    });

    // 3. Responsive mobile sidebar drawer
    const sidebar = document.getElementById('app-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    let drawerTrigger = null;
    const setDrawerOpen = (open) => {
        if (!sidebar || !backdrop) {
            return;
        }
        sidebar.classList.toggle('-translate-x-full', !open);
        backdrop.classList.toggle('hidden', !open);
        sidebar.inert = window.innerWidth < 1024 && !open;
        document.querySelectorAll('[data-sidebar-toggle]').forEach((button) => button.setAttribute('aria-expanded', String(open)));
        if (open) {
            drawerTrigger = document.activeElement;
            sidebar.querySelector('input, button, a[href]')?.focus();
        } else if (drawerTrigger?.isConnected) {
            drawerTrigger.focus();
            drawerTrigger = null;
        }
    };
    if (sidebar) {
        sidebar.inert = window.innerWidth < 1024;
        window.addEventListener('resize', () => {
            sidebar.inert = window.innerWidth < 1024 && sidebar.classList.contains('-translate-x-full');
            if (window.innerWidth >= 1024) {
                backdrop?.classList.add('hidden');
            }
        });
    }
    document.querySelectorAll('[data-sidebar-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!sidebar || !backdrop) {
                return;
            }
            const isOpen = !sidebar.classList.contains('-translate-x-full');
            setDrawerOpen(!isOpen);
        });
    });

    if (backdrop && sidebar) {
        backdrop.addEventListener('click', () => {
            setDrawerOpen(false);
        });
    }

    // 4. Sliding Active Pill across Blade pages via sessionStorage
    const slidingNav = document.querySelector('[data-sliding-nav]');
    const slidingPill = document.getElementById('sidebar-active-pill');

    if (slidingNav) {
        const activeLink = slidingNav.querySelector('[data-nav-active="true"]');
        activeLink?.setAttribute('aria-current', 'page');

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

    // 6. Sidebar Search Trigger (Expand + Focus #sidebar-search) & Shortcuts Ctrl+K / Ctrl+B
    const sidebarSearch = document.getElementById('sidebar-search');
    const cmdkModal = document.getElementById('cmdk-modal');
    const focusSidebarSearch = () => {
        if (!sidebarSearch) {
            return;
        }
        if (window.innerWidth >= 1024) {
            if (!root.classList.contains('sidebar-expanded')) {
                setSidebarExpanded(true);
            }
        } else if (sidebar && backdrop) {
            setDrawerOpen(true);
        }
        window.setTimeout(() => {
            sidebarSearch.focus();
            sidebarSearch.select();
        }, 80);
    };

    document.querySelectorAll('[data-sidebar-search-trigger]').forEach((btn) => {
        btn.addEventListener('click', focusSidebarSearch);
    });

    const applyTravelingTooltipPosition = (tooltipEl, leftPx, topPx) => {
        if (!tooltipEl) {
            return;
        }
        const wasVisible = tooltipEl.classList.contains('is-visible');
        if (!wasVisible) {
            tooltipEl.classList.add('is-snapping');
        }
        tooltipEl.style.left = `${Math.round(leftPx)}px`;
        tooltipEl.style.top = `${Math.round(topPx)}px`;
        if (!wasVisible) {
            void tooltipEl.offsetWidth;
            tooltipEl.classList.remove('is-snapping');
            tooltipEl.classList.add('is-visible');
        }
    };

    document.addEventListener('keydown', (event) => {
        const tag = event.target instanceof HTMLElement ? event.target.tagName : '';
        const isInput = ['INPUT', 'TEXTAREA', 'SELECT'].includes(tag);

        if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
            if (cmdkModal) {
                event.preventDefault();
                if (cmdkModal.classList.contains('is-open')) {
                    window.dispatchEvent(new CustomEvent('rakboim:close-modals'));
                } else {
                    window.dispatchEvent(new CustomEvent('rakboim:open-cmdk'));
                }
                return;
            }
            if (sidebarSearch) {
                event.preventDefault();
                focusSidebarSearch();
                return;
            }
        }

        if (event.key === '/' && !isInput && !event.metaKey && !event.ctrlKey && !event.altKey) {
            if (sidebarSearch) {
                event.preventDefault();
                focusSidebarSearch();
                return;
            }
        }

        if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'b' && !isInput) {
            event.preventDefault();
            setSidebarExpanded(!root.classList.contains('sidebar-expanded'));
        }
    });

    // 7. macOS Dock Magnification Wave + Floating Tooltip saat Sidebar Collapsed
    if (sidebar) {
        const dockItems = Array.from(sidebar.querySelectorAll('[data-dock-item]'));

        let dockFrame = null;
        let pointerY = 0;
        const renderDock = () => {
            dockFrame = null;
            if (window.innerWidth < 1024 || root.classList.contains('sidebar-expanded')) {
                return;
            }
            let closestItem = null;
            let minDist = Infinity;
            const measurements = dockItems.map((item) => ({ item, rect: item.getBoundingClientRect() }));
            const sbRect = sidebar.getBoundingClientRect();
            const transforms = [];

            measurements.forEach(({ item, rect }) => {
                const centerY = rect.top + rect.height / 2;
                const dist = Math.abs(pointerY - centerY);

                if (dist < minDist) {
                    minDist = dist;
                    closestItem = { item, rect };
                }

                if (!prefersReducedMotion) {
                    const gaussian = Math.exp(-(dist * dist) / (2 * 44 * 44));
                    const scale = 1 + 0.18 * gaussian;
                    const shiftX = (scale - 1) * 14;
                    transforms.push([item, `translateX(${shiftX.toFixed(1)}px) scale(${scale.toFixed(3)})`]);
                }
            });

            if (dockTooltip && closestItem && minDist < 28) {
                const label = closestItem.item.getAttribute('data-dock-label') || '';
                if (label !== '') {
                    if (dockTooltip.textContent !== label) {
                        dockTooltip.textContent = label;
                    }
                    const tipRect = dockTooltip.getBoundingClientRect();
                    const topPos = Math.min(
                        window.innerHeight - tipRect.height - 12,
                        Math.max(12, closestItem.rect.top + (closestItem.rect.height - tipRect.height) / 2),
                    );
                    applyTravelingTooltipPosition(dockTooltip, sbRect.right + 10, topPos);
                }
            } else if (dockTooltip) {
                dockTooltip.classList.remove('is-visible');
            }
            if (!prefersReducedMotion) {
                sidebar.classList.add('is-dock-hovering');
                transforms.forEach(([item, transform]) => { item.style.transform = transform; });
            }
        };

        sidebar.addEventListener('pointermove', (event) => {
            pointerY = event.clientY;
            if (dockFrame === null) {
                dockFrame = requestAnimationFrame(renderDock);
            }
        });
        const cancelDock = () => {
            if (dockFrame !== null) {
                cancelAnimationFrame(dockFrame);
                dockFrame = null;
            }
            resetDockMagnification();
        };
        sidebar.addEventListener('pointerleave', cancelDock);
        sidebar.addEventListener('pointercancel', cancelDock);
        window.addEventListener('blur', cancelDock);
    }

    // 8. Fluid Workspace: Segmented View Switcher (List | Board) + Stagger Cascade Replay
    document.querySelectorAll('[data-segmented-switcher]').forEach((switcher) => {
        const indicator = switcher.querySelector('.segmented-indicator');
        const buttons = Array.from(switcher.querySelectorAll('[data-view-target]'));
        const storageKey = switcher.getAttribute('data-storage-key') || 'rakboim_workspace_view';
        const panels = new Map();
        const countTargets = Array.from(
            (switcher.closest('section') || document).querySelectorAll('[data-view-count]'),
        );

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

            countTargets.forEach((el) => {
                el.classList.toggle('hidden', el.getAttribute('data-view-count') !== resolved);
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

        applyTravelingTooltipPosition(hoverTooltip, clampedLeft, resolvedTop);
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

        // Trigger initial 2px error shake on server-side error alert banners
        document.querySelectorAll('[data-error-shake]').forEach((alertEl) => {
            alertEl.classList.add('t-error-shake');
        });
    }

    // 11. Tier 3: Tactile Account Dropdown Menus ([data-dropdown])
    const closeAllDropdowns = (exceptEl = null) => {
        document.querySelectorAll('[data-dropdown]').forEach((dropdown) => {
            if (dropdown === exceptEl) {
                return;
            }
            const trigger = dropdown.querySelector('[data-dropdown-trigger]');
            const menu = dropdown.querySelector('[data-dropdown-menu]');
            if (trigger) {
                trigger.setAttribute('aria-expanded', 'false');
            }
            if (menu) {
                menu.classList.remove('is-open');
            }
        });
    };

    document.querySelectorAll('[data-dropdown]').forEach((dropdown) => {
        const trigger = dropdown.querySelector('[data-dropdown-trigger]');
        const menu = dropdown.querySelector('[data-dropdown-menu]');
        if (!trigger || !menu) {
            return;
        }

        const getMenuItems = () => Array.from(menu.querySelectorAll('[role="menuitem"]:not(:disabled)'));

        trigger.addEventListener('click', (event) => {
            event.stopPropagation();
            const isOpen = menu.classList.contains('is-open');
            closeAllDropdowns(dropdown);
            menu.classList.toggle('is-open', !isOpen);
            trigger.setAttribute('aria-expanded', !isOpen ? 'true' : 'false');
        });

        trigger.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                closeAllDropdowns(dropdown);
                menu.classList.add('is-open');
                trigger.setAttribute('aria-expanded', 'true');
                const items = getMenuItems();
                const target = event.key === 'ArrowUp' ? items[items.length - 1] : items[0];
                target?.focus();
            }
        });

        menu.addEventListener('keydown', (event) => {
            const items = getMenuItems();
            if (items.length === 0) return;
            const current = items.indexOf(document.activeElement);
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                items[(current + 1 + items.length) % items.length]?.focus();
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                items[(current - 1 + items.length) % items.length]?.focus();
            } else if (event.key === 'Home') {
                event.preventDefault();
                items[0]?.focus();
            } else if (event.key === 'End') {
                event.preventDefault();
                items[items.length - 1]?.focus();
            } else if (event.key === 'Escape') {
                event.preventDefault();
                closeAllDropdowns();
                trigger.focus();
            }
        });
    });

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element) || !event.target.closest('[data-dropdown]')) {
            closeAllDropdowns();
        }
    });

    // 12. Tier 3: Unified Confirm & Liquid Glass Modal Engine
    let lastModalTrigger = null;
    let activeModal = null;
    let previousOverflow = '';
    const inertSiblings = new Map();
    const focusableElements = (container) => Array.from(container.querySelectorAll(
        'a[href], button:not(:disabled), input:not(:disabled):not([type="hidden"]), select:not(:disabled), textarea:not(:disabled), [tabindex]:not([tabindex="-1"])',
    )).filter((element) => element.getClientRects().length > 0 && getComputedStyle(element).visibility !== 'hidden' && !element.closest('[inert]'));

    const openModalEl = (modalEl) => {
        if (!modalEl || activeModal === modalEl) {
            return;
        }
        if (activeModal) {
            closeModalEl(activeModal);
        }
        closeAllDropdowns();
        lastModalTrigger = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        activeModal = modalEl;
        previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        modalEl.classList.add('is-open');
        modalEl.setAttribute('aria-hidden', 'false');
        modalEl.setAttribute('tabindex', '-1');
        const autoFocusTarget = modalEl.querySelector('[data-modal-autofocus]') || focusableElements(modalEl)[0] || modalEl;
        autoFocusTarget.focus();
        Array.from(document.body.children).forEach((element) => {
            if (element !== modalEl && !element.contains(modalEl)) {
                inertSiblings.set(element, element.inert);
                element.inert = true;
            }
        });
    };

    const closeModalEl = (modalEl) => {
        if (!modalEl || activeModal !== modalEl) {
            return;
        }
        activeModal = null;
        inertSiblings.forEach((wasInert, element) => { element.inert = wasInert; });
        inertSiblings.clear();
        document.body.style.overflow = previousOverflow;
        modalEl.classList.remove('is-open');
        modalEl.setAttribute('aria-hidden', 'true');
        if (lastModalTrigger?.isConnected) {
            lastModalTrigger.focus();
        }
        lastModalTrigger = null;
    };

    const closeAllModals = () => {
        document.querySelectorAll('.t-modal-backdrop.is-open').forEach((m) => closeModalEl(m));
    };

    window.addEventListener('rakboim:close-modals', closeAllModals);

    document.querySelectorAll('[data-modal-open]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const targetId = trigger.getAttribute('data-modal-open');
            const target = targetId ? document.getElementById(targetId) : null;
            openModalEl(target);
        });
    });

    document.querySelectorAll('.t-modal-backdrop').forEach((modalEl) => {
        modalEl.addEventListener('click', (event) => {
            if (event.target === modalEl) {
                closeModalEl(modalEl);
            }
        });
        modalEl.querySelectorAll('[data-modal-close]').forEach((closeBtn) => {
            closeBtn.addEventListener('click', () => closeModalEl(modalEl));
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            const modalOpen = Boolean(activeModal);
            const drawerOpen = !modalOpen && Boolean(sidebar) && window.innerWidth < 1024 && !sidebar.inert;
            if (modalOpen || drawerOpen) {
                event.preventDefault();
            }
            closeAllDropdowns();
            if (modalOpen) {
                closeAllModals();
            } else if (drawerOpen) {
                setDrawerOpen(false);
            }
        }
        const focusScope = activeModal || (sidebar && window.innerWidth < 1024 && !sidebar.inert ? sidebar : null);
        if (event.key === 'Tab' && focusScope) {
            const elements = focusableElements(focusScope);
            const first = elements[0] || focusScope;
            const last = elements[elements.length - 1] || focusScope;
            if (event.shiftKey && (document.activeElement === first || document.activeElement === focusScope)) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && (document.activeElement === last || document.activeElement === focusScope)) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    document.addEventListener('focusin', (event) => {
        if (activeModal && !activeModal.contains(event.target)) {
            (focusableElements(activeModal)[0] || activeModal).focus();
        }
    });

    const pickupForm = document.querySelector('[data-confirm-pickup]');
    const pickupModal = document.getElementById('confirm-pickup-modal');
    const pickupConfirm = document.querySelector('[data-confirm-pickup-submit]');
    if (pickupForm && pickupModal && pickupConfirm) {
        pickupForm.addEventListener('submit', (event) => {
            if (pickupForm.dataset.pickupConfirmed !== 'true') {
                event.preventDefault();
                openModalEl(pickupModal);
            }
        });
        pickupConfirm.addEventListener('click', () => {
            pickupForm.dataset.pickupConfirmed = 'true';
            pickupForm.requestSubmit();
            if (pickupForm.dataset.submitting === 'true') {
                pickupConfirm.disabled = true;
                pickupConfirm.textContent = 'Confirming pickup…';
            } else {
                delete pickupForm.dataset.pickupConfirmed;
            }
        });
    }

    // 12b. Confirm Staff Status Change Modal Intercept (User Management)
    const confirmModal = document.getElementById('confirm-status-modal');
    let pendingConfirmForm = null;

    if (confirmModal) {
        const titleEl = confirmModal.querySelector('[data-confirm-title]');
        const nameEl = confirmModal.querySelector('[data-confirm-name]');
        const emailEl = confirmModal.querySelector('[data-confirm-email]');
        const roleEl = confirmModal.querySelector('[data-confirm-role]');
        const statusDotEl = confirmModal.querySelector('[data-confirm-next-dot]');
        const statusLabelEl = confirmModal.querySelector('[data-confirm-next-label]');
        const copyEl = confirmModal.querySelector('[data-confirm-copy]');
        const submitBtn = confirmModal.querySelector('[data-confirm-submit-btn]');

        document.querySelectorAll('form[data-confirm-toggle-form]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (form.dataset.confirmed === 'true') {
                    return;
                }
                event.preventDefault();
                pendingConfirmForm = form;

                const isDeactivate = form.getAttribute('data-next-action') === 'deactivate';
                const staffName = form.getAttribute('data-user-name') || 'Staff Account';
                const staffEmail = form.getAttribute('data-user-email') || '';
                const staffRole = form.getAttribute('data-user-role') || 'STAFF';

                if (titleEl) {
                    titleEl.textContent = isDeactivate ? 'Deactivate Staff Account?' : 'Activate Staff Account?';
                }
                if (nameEl) {
                    nameEl.textContent = staffName;
                }
                if (emailEl) {
                    emailEl.textContent = staffEmail;
                }
                if (roleEl) {
                    roleEl.textContent = staffRole;
                }
                if (statusDotEl) {
                    statusDotEl.className = `status-dot ${isDeactivate ? 'dot-danger' : 'dot-success'}`;
                }
                if (statusLabelEl) {
                    statusLabelEl.textContent = isDeactivate ? 'Inactive (Sign-in blocked)' : 'Active (Sign-in restored)';
                    statusLabelEl.className = `text-xs font-semibold ${isDeactivate ? 'text-[#B91C1C]' : 'text-[#15803D]'}`;
                }
                if (copyEl) {
                    copyEl.textContent = isDeactivate
                        ? 'Deactivated accounts are immediately prevented from signing in across all sessions. You can reactivate this staff account anytime in User Management.'
                        : 'Activating this account restores immediate sign-in access based on their assigned warehouse role.';
                }
                if (submitBtn) {
                    submitBtn.textContent = isDeactivate ? 'Deactivate Account' : 'Activate Account';
                    submitBtn.classList.toggle('btn-danger-solid', isDeactivate);
                }

                openModalEl(confirmModal);
            });
        });

        if (submitBtn) {
            submitBtn.addEventListener('click', () => {
                if (!pendingConfirmForm) {
                    closeModalEl(confirmModal);
                    return;
                }
                pendingConfirmForm.dataset.confirmed = 'true';
                pendingConfirmForm.submit();
            });
        }
    }

    // 13. Tier 3: Global Command Palette (#cmdk-modal)
    if (cmdkModal) {
        const cmdkInput = document.getElementById('cmdk-search-input');
        const cmdkItems = Array.from(cmdkModal.querySelectorAll('[data-cmdk-item]'));
        const cmdkEmpty = document.getElementById('cmdk-empty');

        const getVisibleItems = () => cmdkItems.filter((el) => !el.hidden);

        const setSelectedIndex = (index) => {
            const visible = getVisibleItems();
            cmdkItems.forEach((el) => {
                el.classList.remove('is-selected');
                el.setAttribute('aria-selected', 'false');
            });
            if (visible.length === 0) {
                cmdkInput?.removeAttribute('aria-activedescendant');
                return;
            }
            const bounded = ((index % visible.length) + visible.length) % visible.length;
            const target = visible[bounded];
            target.classList.add('is-selected');
            target.setAttribute('aria-selected', 'true');
            if (cmdkInput && target.id) {
                cmdkInput.setAttribute('aria-activedescendant', target.id);
            }
            target.scrollIntoView({ block: 'nearest' });
        };

        const filterCmdk = (query) => {
            const needle = query.trim().toLowerCase();
            let visibleCount = 0;

            cmdkItems.forEach((item) => {
                const label = (item.getAttribute('data-cmdk-label') || '').toLowerCase();
                const keywords = (item.getAttribute('data-cmdk-keywords') || '').toLowerCase();
                const matches = needle === '' || label.includes(needle) || keywords.includes(needle);
                item.hidden = !matches;
                if (matches) {
                    visibleCount += 1;
                }
            });

            if (cmdkEmpty) {
                cmdkEmpty.classList.toggle('hidden', visibleCount > 0);
            }
            setSelectedIndex(0);
        };

        const openCmdk = () => {
            if (cmdkInput) {
                cmdkInput.value = '';
            }
            filterCmdk('');
            openModalEl(cmdkModal);
        };

        window.addEventListener('rakboim:open-cmdk', openCmdk);

        document.querySelectorAll('[data-cmdk-open]').forEach((btn) => {
            btn.addEventListener('click', (event) => {
                event.preventDefault();
                openCmdk();
            });
        });

        if (cmdkInput) {
            cmdkInput.addEventListener('input', () => filterCmdk(cmdkInput.value));
            cmdkInput.addEventListener('keydown', (event) => {
                const visible = getVisibleItems();
                if (visible.length === 0) {
                    return;
                }
                const currentIdx = Math.max(0, visible.findIndex((el) => el.classList.contains('is-selected')));

                if (event.key === 'ArrowDown') {
                    event.preventDefault();
                    setSelectedIndex(currentIdx + 1);
                } else if (event.key === 'ArrowUp') {
                    event.preventDefault();
                    setSelectedIndex(currentIdx - 1);
                } else if (event.key === 'Enter') {
                    event.preventDefault();
                    const active = visible[currentIdx];
                    if (active) {
                        active.click();
                    }
                }
            });
        }

        cmdkItems.forEach((item) => {
            item.addEventListener('click', () => {
                const action = item.getAttribute('data-cmdk-action');
                const href = item.getAttribute('data-cmdk-href');
                if (action === 'toggle-sidebar') {
                    closeModalEl(cmdkModal);
                    setSidebarExpanded(!root.classList.contains('sidebar-expanded'));
                    return;
                }
                if (action === 'logout') {
                    const logoutForm = document.getElementById('global-logout-form');
                    if (logoutForm instanceof HTMLFormElement) {
                        logoutForm.submit();
                    }
                    return;
                }
                if (href && href !== '#') {
                    window.location.href = href;
                }
            });
        });
    }

    // Keep every selected service visible independently of the catalogue filter.
    const receiptForm = document.querySelector('[data-receipt-form]');
    if (receiptForm) {
        const quantities = Array.from(receiptForm.querySelectorAll('[data-service-quantity]'));
        const selectedList = receiptForm.querySelector('[data-selected-services]');
        const money = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
        const currency = (value, precision = 2) => `Rp ${new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: precision }).format(value)}`;
        const updateReceipt = () => {
            const selected = quantities.filter((input) => Number(input.value) > 0);
            let totalUnits = 0n;
            let invalid = false;
            selectedList.replaceChildren();
            quantities.forEach((input) => {
                const value = Number(input.value);
                const minimum = Number(input.dataset.serviceMinimum);
                input.setCustomValidity(value > 0 && value < minimum
                    ? `Minimum quantity for ${input.dataset.serviceName} is ${minimum} ${input.dataset.serviceUnit}.`
                    : '');
                if (!input.validity.valid) invalid = true;
            });
            selected.forEach((input) => {
                if (!input.validity.valid) return;
                const quantity = Number(input.value);
                const quantityHundredths = BigInt(Math.round(quantity * 100));
                const rateCents = BigInt(Math.round(Number(input.dataset.servicePrice) * 100));
                const units = quantityHundredths * rateCents;
                const subtotal = Number(units) / 10000;
                totalUnits += units;
                const row = document.createElement('li');
                row.className = 'flex flex-wrap items-center justify-between gap-3 py-3';
                const description = document.createElement('div');
                description.className = 'min-w-0 flex-1 break-words';
                const name = document.createElement('p');
                name.className = 'text-sm font-semibold';
                name.textContent = input.dataset.serviceName;
                const detail = document.createElement('p');
                detail.className = 'mt-1 font-mono text-sm text-muted';
                detail.textContent = `${money.format(quantity)} ${input.dataset.serviceUnit} × ${currency(Number(input.dataset.servicePrice))} = ${currency(subtotal, 4)}`;
                description.append(name, detail);
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'btn-glass liquid-pill px-3 py-2 text-sm font-semibold';
                remove.textContent = 'Remove';
                remove.setAttribute('aria-label', `Remove ${input.dataset.serviceName}`);
                remove.addEventListener('click', () => {
                    input.value = '';
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                    receiptForm.querySelector('[data-service-filter]')?.focus();
                });
                row.append(description, remove);
                selectedList.append(row);
            });
            receiptForm.querySelector('[data-selection-empty]').hidden = selected.length > 0;
            const total = Number((totalUnits + 50n) / 100n) / 100;
            const formatted = invalid ? 'Check quantities' : currency(total);
            receiptForm.querySelector('[data-receipt-total]').textContent = formatted;
            receiptForm.querySelector('[data-payment-total]').textContent = formatted;
            receiptForm.querySelector('[data-selection-status]').textContent = invalid
                ? 'Check the quantities and minimum amounts before saving.'
                : `${selected.length} service${selected.length === 1 ? '' : 's'} selected. Estimated total: ${formatted}.`;
        };
        quantities.forEach((input) => input.addEventListener('input', () => {
            updateReceipt();
            if (!input.validity.valid) return;
            const errorKey = input.name.replace(/\[([^\]]+)\]/g, '.$1');
            document.querySelectorAll('[data-validation-summary]').forEach((summary) => {
                summary.querySelectorAll('[data-field-error]').forEach((item) => {
                    if (item.dataset.fieldError === errorKey) item.remove();
                });
                summary.hidden = !summary.querySelector('[data-field-error]');
            });
            if (input.getAttribute('aria-invalid') === 'true') {
                (input.getAttribute('aria-describedby') || '').split(' ').filter(Boolean).forEach((id) => {
                    if (id.startsWith('quantity-error-') || id.startsWith('validation-error-')) {
                        document.getElementById(id)?.remove();
                    }
                });
                const descriptions = (input.getAttribute('aria-describedby') || '').split(' ')
                    .filter((id) => id && document.getElementById(id));
                if (descriptions.length) input.setAttribute('aria-describedby', descriptions.join(' '));
                else input.removeAttribute('aria-describedby');
                input.removeAttribute('aria-invalid');
                input.classList.remove('is-invalid');
            }
        }));
        // Reveal an invalid quantity even when its catalogue row is filtered out.
        receiptForm.addEventListener('invalid', (event) => {
            if (event.target.matches('[data-service-quantity]')) {
                event.target.closest('[data-service-row]')?.classList.remove('hidden');
            }
        }, true);
        updateReceipt();
        window.addEventListener('pageshow', updateReceipt);
    }

    // 14. Lightweight client-side filter for multi-service receipt intake table
    document.querySelectorAll('[data-service-filter]').forEach((filterInput) => {
        const rows = Array.from(document.querySelectorAll('[data-service-row]'));
        const emptyRow = document.querySelector('[data-service-empty]');

        filterInput.addEventListener('input', () => {
            const needle = filterInput.value.trim().toLowerCase();
            let visibleCount = 0;

            rows.forEach((row) => {
                const haystack = (row.getAttribute('data-service-row') || '').toLowerCase();
                const matched = needle === '' || haystack.includes(needle);
                row.classList.toggle('hidden', !matched);
                if (matched) {
                    visibleCount += 1;
                }
            });

            if (emptyRow) {
                emptyRow.classList.toggle('hidden', visibleCount > 0 || rows.length === 0);
            }
        });
    });
    // Link server errors to their controls and retain all messages on the page.
    document.querySelectorAll('[data-validation-summary]').forEach((summary, summaryIndex) => {
        summary.querySelectorAll('[data-field-error]').forEach((item, index) => {
            const key = item.dataset.fieldError;
            const parts = key.split('.');
            const name = parts.shift() + parts.map((part) => `[${part}]`).join('');
            const control = Array.from(document.querySelectorAll('input, select, textarea'))
                .find((field) => field.name === name && field.type !== 'hidden');
            if (!control) return;
            control.id ||= `validation-field-${summaryIndex}-${index}`;
            const link = document.createElement('a');
            link.href = `#${control.id}`;
            link.className = 'underline underline-offset-4';
            link.textContent = item.textContent;
            link.addEventListener('click', (event) => {
                event.preventDefault();
                const modalParent = control.closest('.t-modal-backdrop');
                if (modalParent && !modalParent.classList.contains('is-open')) {
                    openModalEl(modalParent);
                }
                control.closest('[data-service-row]')?.classList.remove('hidden');
                control.focus();
            });
            item.replaceChildren(link);
            control.setAttribute('aria-invalid', 'true');
            control.classList.add('is-invalid');
            const descriptionIds = (control.getAttribute('aria-describedby') || '').split(' ').filter(Boolean);
            if (!descriptionIds.some((id) => document.getElementById(id)?.textContent.trim() === link.textContent.trim())) {
                const message = document.createElement('p');
                message.id = `validation-error-${summaryIndex}-${index}`;
                message.className = 'mt-1 w-full text-sm text-danger-ink';
                message.textContent = link.textContent;
                const anchor = control.parentElement.classList.contains('relative') ? control.parentElement : control;
                anchor.insertAdjacentElement('afterend', message);
                control.setAttribute('aria-describedby', [...descriptionIds, message.id].join(' '));
            }
        });
        if (summaryIndex === 0) summary.focus();
    });

    const syncPaymentForms = () => {
        const moneyFmt = new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        document.querySelectorAll('[data-payment-form]').forEach((form) => {
            const input = form.querySelector('[data-payment-input]');
            const button = form.querySelector('[data-payment-submit]');
            const hint = form.querySelector('[data-payment-hint]');
            const required = Number(form.getAttribute('data-payment-required') || 0);
            if (!input || !button) {
                return;
            }
            const raw = input.value.trim();
            const val = raw === '' ? NaN : Number(raw);
            const ok = Number.isFinite(val) && val >= required;
            button.disabled = !ok;
            button.setAttribute('aria-disabled', ok ? 'false' : 'true');
            if (hint) {
                if (raw === '') {
                    hint.textContent = `Enter an amount equal to or greater than Rp ${moneyFmt.format(required)} to enable Record Payment.`;
                } else if (!ok) {
                    const short = Math.max(0, required - (Number.isFinite(val) ? val : 0));
                    hint.textContent = `Short by Rp ${moneyFmt.format(short)}. Record Payment stays disabled until full amount is entered.`;
                } else {
                    const change = Math.max(0, val - required);
                    hint.textContent = `Ready to record payment. Change: Rp ${moneyFmt.format(change)}.`;
                }
            }
        });
    };

    document.querySelectorAll('[data-payment-form] [data-payment-input]').forEach((input) => {
        input.addEventListener('input', syncPaymentForms);
    });
    document.querySelectorAll('[data-payment-fill]').forEach((chip) => {
        chip.addEventListener('click', () => {
            const form = chip.closest('[data-payment-form]');
            const input = form?.querySelector('[data-payment-input]');
            const amount = chip.getAttribute('data-payment-fill');
            if (!input || amount == null) return;
            input.value = amount;
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.focus();
        });
    });
    document.querySelectorAll('[data-dismiss-toast]').forEach((btn) => {
        btn.addEventListener('click', () => {
            btn.closest('[data-toast-banner]')?.remove();
        });
    });
    syncPaymentForms();

    // Dashboard Sales Overview Chart (Weekly/Monthly · Revenue/Orders · Bars/Trend + transitions.dev softSwap & traveling tooltip)
    document.querySelectorAll('[data-sales-chart]').forEach((chartRoot) => {
        const periodSwitcher = chartRoot.querySelector('[data-sales-switcher]');
        const metricSwitcher = chartRoot.querySelector('[data-sales-metric-switcher]');
        const styleSwitcher = chartRoot.querySelector('[data-sales-style-switcher]');
        const periodButtons = Array.from(chartRoot.querySelectorAll('[data-period-target]'));
        const metricButtons = Array.from(chartRoot.querySelectorAll('[data-metric-target]'));
        const styleButtons = Array.from(chartRoot.querySelectorAll('[data-style-target]'));
        const panels = Array.from(chartRoot.querySelectorAll('[data-sales-panel]'));
        const reduceMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;

        let payload = {};
        try {
            payload = JSON.parse(chartRoot.getAttribute('data-chart-payload') || '{}');
        } catch {
            payload = {};
        }

        const storageMetricKey = 'rakboim_sales_metric';
        const storageStyleKey = 'rakboim_sales_style';
        const readStore = (key, allowed, fallback) => {
            try {
                const v = window.localStorage.getItem(key);
                return allowed.includes(v) ? v : fallback;
            } catch {
                return fallback;
            }
        };

        const state = {
            period: chartRoot.getAttribute('data-initial-period') === 'month' ? 'month' : 'week',
            metric: readStore(storageMetricKey, ['revenue', 'orders'], 'revenue'),
            style: readStore(storageStyleKey, ['bars', 'trend'], 'bars'),
        };

        // transitions.dev-style blur + width morphing number swap
        const softSwap = (el, next) => {
            if (!el) return;
            const prev = el.dataset.text != null ? el.dataset.text : el.textContent.trim();
            const nextStr = String(next ?? '');
            if (prev === nextStr) return;
            el.dataset.text = nextStr;
            if (reduceMotion) {
                el.textContent = nextStr;
                return;
            }
            clearTimeout(el._softTimer);
            const out = document.createElement('span');
            out.className = 't-text-soft-old';
            out.setAttribute('aria-hidden', 'true');
            out.textContent = prev;
            const inn = document.createElement('span');
            inn.className = 't-text-soft-new';
            inn.textContent = nextStr;
            const w0 = el.getBoundingClientRect().width;
            el.replaceChildren(out, inn);
            const w1 = inn.getBoundingClientRect().width;
            if (w0 > 0 && w1 > 0) {
                el.style.width = `${w0}px`;
                void el.offsetWidth;
                el.style.width = `${w1}px`;
            }
            el._softTimer = window.setTimeout(() => {
                el.textContent = nextStr;
                el.style.width = '';
            }, 260);
        };

        const positionSwitcher = (switcherEl) => {
            if (!switcherEl) return;
            const indicator = switcherEl.querySelector('.segmented-indicator');
            const activeBtn = switcherEl.querySelector('button[aria-pressed="true"]');
            if (!indicator || !activeBtn) return;
            indicator.style.width = `${activeBtn.offsetWidth}px`;
            indicator.style.transform = `translateX(${activeBtn.offsetLeft - 3}px)`;
        };

        const replayLayerMotion = (panel) => {
            if (!panel || reduceMotion) return;
            panel.querySelectorAll('.sales-bar-grow, .sales-line-draw, .sales-area-fade').forEach((node) => {
                node.style.animation = 'none';
                void node.offsetWidth;
                node.style.animation = '';
            });
        };

        const applyDeltaTone = (badgeEl, dir) => {
            if (!badgeEl) return;
            badgeEl.classList.remove(
                'text-success', 'bg-success/10', 'border-success/20',
                'text-danger', 'bg-danger/10', 'border-danger/20',
                'text-muted', 'bg-ink/5', 'border-ink/10'
            );
            if (dir === 'up' || dir === 'new') {
                badgeEl.classList.add('text-success', 'bg-success/10', 'border-success/20');
            } else if (dir === 'down') {
                badgeEl.classList.add('text-danger', 'bg-danger/10', 'border-danger/20');
            } else {
                badgeEl.classList.add('text-muted', 'bg-ink/5', 'border-ink/10');
            }
        };

        // Shared traveling dark glass tooltip appended to body so it never clips inside overflow cards
        let tooltip = document.getElementById('sales-chart-tooltip');
        if (!tooltip) {
            tooltip = document.createElement('div');
            tooltip.id = 'sales-chart-tooltip';
            tooltip.className = 'floating-dark-tooltip sales-chart-tooltip';
            tooltip.setAttribute('role', 'tooltip');
            tooltip.setAttribute('aria-hidden', 'true');
            document.body.appendChild(tooltip);
        }

        const hideTooltip = () => {
            tooltip.classList.remove('is-visible');
            tooltip.setAttribute('aria-hidden', 'true');
            chartRoot.querySelectorAll('[data-sales-svg]').forEach((svg) => {
                svg.classList.remove('has-hover');
                const ch = svg.querySelector('[data-sales-crosshair]');
                if (ch) ch.setAttribute('opacity', '0');
                svg.querySelectorAll('.is-active').forEach((el) => el.classList.remove('is-active'));
            });
        };

        const makeRow = (label, value, highlight = false) => {
            const row = document.createElement('div');
            row.className = 'flex items-center justify-between gap-4 text-[11px] leading-snug';
            const k = document.createElement('span');
            k.className = 'text-white/65';
            k.textContent = label;
            const v = document.createElement('span');
            v.className = highlight ? 'font-mono font-bold text-white' : 'font-mono font-medium text-white/90';
            v.textContent = value;
            row.append(k, v);
            return row;
        };

        const showTooltip = (hitEl, clientX = null, clientY = null) => {
            const svg = hitEl.closest('[data-sales-svg]');
            if (!svg) return;
            const slot = hitEl.getAttribute('data-slot');
            const cx = Number(hitEl.getAttribute('data-cx') || 0);

            svg.classList.add('has-hover');
            svg.querySelectorAll('.is-active').forEach((el) => el.classList.remove('is-active'));
            hitEl.classList.add('is-active');
            svg.querySelector(`[data-bar-slot="${slot}"]`)?.classList.add('is-active');
            svg.querySelector(`[data-node-slot="${slot}"]`)?.classList.add('is-active');

            const crosshair = svg.querySelector('[data-sales-crosshair]');
            if (crosshair && state.style === 'trend') {
                crosshair.setAttribute('x1', String(cx));
                crosshair.setAttribute('x2', String(cx));
                crosshair.setAttribute('opacity', '1');
            }

            const panel = hitEl.closest('[data-sales-panel]');
            const readout = panel?.querySelector('[data-sales-readout]');
            if (readout) {
                readout.textContent = hitEl.getAttribute('data-summary') || '';
            }

            const head = document.createElement('div');
            head.className = 'mb-1.5 flex items-center justify-between gap-2 border-b border-white/12 pb-1.5';
            const range = document.createElement('span');
            range.className = 'font-mono text-[11px] font-bold text-white';
            range.textContent = hitEl.getAttribute('data-range') || '';
            head.appendChild(range);

            const badges = document.createElement('span');
            badges.className = 'inline-flex items-center gap-1';
            if (hitEl.getAttribute('data-current') === '1') {
                const b = document.createElement('span');
                b.className = 'rounded px-1.5 py-0.5 font-mono text-[9px] font-bold uppercase tracking-wider bg-white/18 text-white';
                b.textContent = 'Now';
                badges.appendChild(b);
            } else if (hitEl.getAttribute('data-peak') === '1') {
                const b = document.createElement('span');
                b.className = 'rounded px-1.5 py-0.5 font-mono text-[9px] font-bold uppercase tracking-wider bg-white/15 text-white';
                b.textContent = 'Peak';
                badges.appendChild(b);
            }
            if (badges.childElementCount > 0) head.appendChild(badges);

            const body = document.createElement('div');
            body.className = 'space-y-1';
            if (state.metric === 'orders') {
                body.append(
                    makeRow('Total Orders', `${hitEl.getAttribute('data-tx') || '0'} tx`, true),
                    makeRow('Paid Orders', `${hitEl.getAttribute('data-paid-count') || '0'} paid`),
                    makeRow('Unpaid Orders', `${hitEl.getAttribute('data-unpaid-count') || '0'} pending`),
                    makeRow('Paid Revenue', hitEl.getAttribute('data-paid') || 'Rp 0')
                );
            } else {
                body.append(
                    makeRow('Paid Revenue', hitEl.getAttribute('data-paid') || 'Rp 0', true),
                    makeRow('Total Billed', hitEl.getAttribute('data-billed') || 'Rp 0'),
                    makeRow('Unpaid Balance', hitEl.getAttribute('data-unpaid') || 'Rp 0'),
                    makeRow('Collection', hitEl.getAttribute('data-rate') || '0%'),
                    makeRow('Orders', `${hitEl.getAttribute('data-paid-count') || '0'} / ${hitEl.getAttribute('data-tx') || '0'} paid`)
                );
            }

            const nodes = [head, body];
            if (hitEl.getAttribute('data-owner') === '1') {
                const foot = document.createElement('div');
                foot.className = 'mt-1.5 border-t border-white/10 pt-1 text-[10px] font-medium text-white/65';
                foot.textContent = 'Click to open in Reports ↗';
                nodes.push(foot);
            }
            tooltip.replaceChildren(...nodes);

            const hitRect = hitEl.getBoundingClientRect();
            const anchorX = clientX != null ? clientX : hitRect.left + hitRect.width / 2;
            const anchorY = clientY != null ? clientY : hitRect.top + 12;

            const wasVisible = tooltip.classList.contains('is-visible');
            if (!wasVisible) tooltip.classList.add('is-snapping');

            const tw = tooltip.offsetWidth || 230;
            const th = tooltip.offsetHeight || 130;
            const pad = 12;
            let left = anchorX + 16;
            if (left + tw + pad > window.innerWidth) {
                left = anchorX - tw - 16;
            }
            left = Math.max(pad, Math.min(left, window.innerWidth - tw - pad));
            let top = anchorY - th / 2;
            top = Math.max(pad, Math.min(top, window.innerHeight - th - pad));

            tooltip.style.left = `${Math.round(left)}px`;
            tooltip.style.top = `${Math.round(top)}px`;
            if (!wasVisible) {
                void tooltip.offsetWidth;
                tooltip.classList.remove('is-snapping');
                tooltip.classList.add('is-visible');
                tooltip.setAttribute('aria-hidden', 'false');
            }
        };

        const render = ({ updateUrl = false, animate = false } = {}) => {
            periodButtons.forEach((btn) => {
                btn.setAttribute('aria-pressed', btn.getAttribute('data-period-target') === state.period ? 'true' : 'false');
            });
            metricButtons.forEach((btn) => {
                btn.setAttribute('aria-pressed', btn.getAttribute('data-metric-target') === state.metric ? 'true' : 'false');
            });
            styleButtons.forEach((btn) => {
                btn.setAttribute('aria-pressed', btn.getAttribute('data-style-target') === state.style ? 'true' : 'false');
            });

            let activePanel = null;
            panels.forEach((panel) => {
                const isPeriod = panel.getAttribute('data-sales-panel') === state.period;
                panel.classList.toggle('hidden', !isPeriod);
                if (isPeriod) activePanel = panel;

                panel.querySelectorAll('[data-sales-metric-layer]').forEach((layer) => {
                    layer.classList.toggle('hidden', layer.getAttribute('data-sales-metric-layer') !== state.metric);
                });
                panel.querySelectorAll('[data-sales-style-layer]').forEach((layer) => {
                    layer.classList.toggle('hidden', layer.getAttribute('data-sales-style-layer') !== state.style);
                });
            });

            const meta = payload?.[state.period]?.[state.metric];
            if (meta) {
                const q = (k) => chartRoot.querySelector(`[data-kpi="${k}"]`);
                if (q('primary_label')) q('primary_label').textContent = meta.primary_label;
                softSwap(q('primary_value'), meta.primary_value);
                if (q('delta_label')) q('delta_label').textContent = meta.delta_label;
                applyDeltaTone(q('delta_badge'), meta.delta_dir);
                if (q('secondary_label')) q('secondary_label').textContent = meta.secondary_label;
                softSwap(q('secondary_value'), meta.secondary_value);
                if (q('rate_label')) q('rate_label').textContent = meta.rate_label;
                const bar = chartRoot.querySelector('[data-kpi-bar="rate"]');
                if (bar) bar.style.width = `${Math.max(0, Math.min(100, Number(meta.rate || 0)))}%`;
                if (q('avg_label')) q('avg_label').textContent = meta.avg_label;
                softSwap(q('avg_value'), meta.avg_value);
                if (q('avg_sub')) q('avg_sub').textContent = meta.avg_sub;
                if (q('peak_label')) q('peak_label').textContent = meta.peak_label;
                softSwap(q('peak_value'), meta.peak_value);
                if (q('peak_sub')) q('peak_sub').textContent = meta.peak_sub;

                if (activePanel) {
                    const lp = activePanel.querySelector('[data-sales-legend="primary"]');
                    const ls = activePanel.querySelector('[data-sales-legend="secondary"]');
                    const ft = activePanel.querySelector('[data-sales-footer-totals]');
                    if (lp) lp.textContent = meta.legend_primary;
                    if (ls) ls.textContent = meta.legend_secondary;
                    if (ft) ft.textContent = meta.footer_totals;
                }
            }

            hideTooltip();
            if (animate && activePanel) replayLayerMotion(activePanel);
            requestAnimationFrame(() => {
                positionSwitcher(periodSwitcher);
                positionSwitcher(metricSwitcher);
                positionSwitcher(styleSwitcher);
            });

            if (updateUrl && window.history?.replaceState) {
                try {
                    const url = new URL(window.location.href);
                    url.searchParams.set('period', state.period);
                    window.history.replaceState({}, '', url.toString());
                } catch {}
            }
        };

        periodButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const next = btn.getAttribute('data-period-target') === 'month' ? 'month' : 'week';
                if (state.period === next) return;
                state.period = next;
                render({ updateUrl: true, animate: true });
            });
        });

        metricButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const next = btn.getAttribute('data-metric-target') === 'orders' ? 'orders' : 'revenue';
                if (state.metric === next) return;
                state.metric = next;
                try { window.localStorage.setItem(storageMetricKey, next); } catch {}
                render({ animate: true });
            });
        });

        styleButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const next = btn.getAttribute('data-style-target') === 'trend' ? 'trend' : 'bars';
                if (state.style === next) return;
                state.style = next;
                try { window.localStorage.setItem(storageStyleKey, next); } catch {}
                render({ animate: true });
            });
        });

        chartRoot.querySelectorAll('[data-sales-hit]').forEach((hitEl) => {
            hitEl.addEventListener('pointerenter', (e) => showTooltip(hitEl, e.clientX, e.clientY));
            hitEl.addEventListener('pointermove', (e) => showTooltip(hitEl, e.clientX, e.clientY));
            hitEl.addEventListener('pointerleave', hideTooltip);
            hitEl.addEventListener('focus', () => showTooltip(hitEl));
            hitEl.addEventListener('blur', hideTooltip);
            if (hitEl.tagName.toLowerCase() === 'g') {
                hitEl.addEventListener('click', () => showTooltip(hitEl));
                hitEl.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        showTooltip(hitEl);
                    }
                });
            }
        });

        document.addEventListener('pointerdown', (e) => {
            if (!(e.target instanceof Element) || !e.target.closest('[data-sales-hit]')) {
                hideTooltip();
            }
        });

        window.addEventListener('scroll', hideTooltip, { passive: true });
        window.addEventListener('resize', () => {
            hideTooltip();
            positionSwitcher(periodSwitcher);
            positionSwitcher(metricSwitcher);
            positionSwitcher(styleSwitcher);
        });
        document.fonts?.ready?.then(() => {
            positionSwitcher(periodSwitcher);
            positionSwitcher(metricSwitcher);
            positionSwitcher(styleSwitcher);
        });

        render({ updateUrl: false, animate: false });
    });

    document.querySelectorAll('form[data-prevent-repeat]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (event.defaultPrevented) return;
            if (form.dataset.submitting === 'true') {
                event.preventDefault();
                return;
            }
            form.dataset.submitting = 'true';
            form.setAttribute('aria-busy', 'true');
            form.querySelectorAll('button[type="submit"]').forEach((button) => {
                button.dataset.idleText = button.textContent;
                button.disabled = true;
                button.textContent = 'Saving…';
            });
        });
    });
    window.addEventListener('pageshow', () => {
        document.querySelectorAll('form[data-prevent-repeat]').forEach((form) => {
            delete form.dataset.submitting;
            delete form.dataset.pickupConfirmed;
            form.removeAttribute('aria-busy');
            form.querySelectorAll('[data-idle-text]').forEach((button) => {
                button.disabled = false;
                button.textContent = button.dataset.idleText;
            });
        });
        if (pickupConfirm) {
            pickupConfirm.disabled = false;
            pickupConfirm.textContent = 'Confirm Pickup';
        }
        syncPaymentForms();
    });
});
