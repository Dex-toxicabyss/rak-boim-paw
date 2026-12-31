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

        trigger.addEventListener('click', (event) => {
            event.stopPropagation();
            const isOpen = menu.classList.contains('is-open');
            closeAllDropdowns(dropdown);
            menu.classList.toggle('is-open', !isOpen);
            trigger.setAttribute('aria-expanded', !isOpen ? 'true' : 'false');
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
            cmdkItems.forEach((el) => el.classList.remove('is-selected'));
            if (visible.length === 0) {
                return;
            }
            const bounded = ((index % visible.length) + visible.length) % visible.length;
            const target = visible[bounded];
            target.classList.add('is-selected');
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
    syncPaymentForms();

    // Dashboard Weekly / Monthly Sales Overview Chart Switcher
    document.querySelectorAll('[data-sales-chart]').forEach((chartRoot) => {
        const switcher = chartRoot.querySelector('[data-sales-switcher]');
        const indicator = switcher?.querySelector('.segmented-indicator');
        const buttons = Array.from(chartRoot.querySelectorAll('[data-period-target]'));
        const panels = Array.from(chartRoot.querySelectorAll('[data-sales-panel]'));
        const summaries = Array.from(chartRoot.querySelectorAll('[data-sales-summary]'));

        const positionIndicator = (activeBtn) => {
            if (!indicator || !activeBtn) {
                return;
            }
            indicator.style.width = `${activeBtn.offsetWidth}px`;
            indicator.style.transform = `translateX(${activeBtn.offsetLeft - 3}px)`;
        };

        const applyPeriod = (period, updateUrl = false) => {
            const targetPeriod = period === 'month' ? 'month' : 'week';
            let activeBtn = null;
            buttons.forEach((btn) => {
                const isActive = btn.getAttribute('data-period-target') === targetPeriod;
                btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                if (isActive) {
                    activeBtn = btn;
                }
            });
            panels.forEach((panel) => {
                panel.classList.toggle('hidden', panel.getAttribute('data-sales-panel') !== targetPeriod);
            });
            summaries.forEach((summary) => {
                const active = summary.getAttribute('data-sales-summary') === targetPeriod;
                summary.classList.toggle('hidden', !active);
                summary.classList.toggle('flex', active);
            });
            requestAnimationFrame(() => positionIndicator(activeBtn));

            if (updateUrl && window.history?.replaceState) {
                try {
                    const url = new URL(window.location.href);
                    url.searchParams.set('period', targetPeriod);
                    window.history.replaceState({}, '', url.toString());
                } catch {}
            }
        };

        buttons.forEach((btn) => {
            btn.addEventListener('click', () => {
                applyPeriod(btn.getAttribute('data-period-target') || 'week', true);
            });
        });

        chartRoot.querySelectorAll('[data-sales-bar-detail]').forEach((bar) => {
            const showDetail = () => {
                const panel = bar.closest('[data-sales-panel]');
                const readout = panel?.querySelector('[data-sales-readout]');
                if (readout) {
                    readout.textContent = bar.getAttribute('data-sales-bar-detail') || '';
                }
            };
            bar.addEventListener('pointerenter', showDetail);
            bar.addEventListener('click', showDetail);
        });

        applyPeriod(chartRoot.getAttribute('data-initial-period') || 'week', false);
        window.addEventListener('resize', () => {
            const activeBtn = buttons.find((b) => b.getAttribute('aria-pressed') === 'true');
            positionIndicator(activeBtn);
        });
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
