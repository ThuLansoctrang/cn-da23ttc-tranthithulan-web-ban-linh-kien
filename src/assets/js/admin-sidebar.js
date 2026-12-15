(() => {
    const STORAGE_KEY = 'cs_admin_sidebar_collapsed';
    const TABLET_MAX = 1024;
    const MOBILE_MAX = 768;

    const body = document.body;
    const sidebar = document.getElementById('admin-sidebar');
    const collapseBtn = document.getElementById('sidebar-collapse-btn');
    const mobileOpenBtn = document.getElementById('sidebar-mobile-trigger');
    const mobileCloseBtn = document.getElementById('sidebar-mobile-close');
    const backdrop = document.getElementById('admin-sidebar-backdrop');

    if (!body || !sidebar) return;

    const isMobile = () => window.innerWidth <= MOBILE_MAX;
    const isTablet = () => window.innerWidth > MOBILE_MAX && window.innerWidth <= TABLET_MAX;

    const applyInitialState = () => {
        if (isMobile()) {
            body.classList.remove('is-sidebar-collapsed');
            return;
        }
        const saved = localStorage.getItem(STORAGE_KEY);
        if (saved === '1') {
            body.classList.add('is-sidebar-collapsed');
        } else if (saved === '0') {
            body.classList.remove('is-sidebar-collapsed');
        } else if (isTablet()) {
            // Tablet defaults to collapsed when user has not explicitly chosen
            body.classList.add('is-sidebar-collapsed');
        }
    };

    const setCollapsed = (collapsed) => {
        body.classList.toggle('is-sidebar-collapsed', collapsed);
        localStorage.setItem(STORAGE_KEY, collapsed ? '1' : '0');
        if (collapseBtn) {
            collapseBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            collapseBtn.setAttribute('title', collapsed ? 'Mở rộng menu' : 'Thu gọn menu');
        }
    };

    const setMobileOpen = (open) => {
        body.classList.toggle('is-mobile-sidebar-open', open);
        if (backdrop) {
            backdrop.classList.toggle('is-visible', open);
        }
        if (mobileOpenBtn) {
            mobileOpenBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
    };

    applyInitialState();

    if (collapseBtn) {
        collapseBtn.addEventListener('click', () => {
            setCollapsed(!body.classList.contains('is-sidebar-collapsed'));
        });
    }

    if (mobileOpenBtn) {
        mobileOpenBtn.addEventListener('click', () => setMobileOpen(true));
    }

    if (mobileCloseBtn) {
        mobileCloseBtn.addEventListener('click', () => setMobileOpen(false));
    }

    if (backdrop) {
        backdrop.addEventListener('click', () => setMobileOpen(false));
    }

    sidebar.querySelectorAll('.sidebar-link').forEach((link) => {
        link.addEventListener('click', () => {
            if (isMobile()) setMobileOpen(false);
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && body.classList.contains('is-mobile-sidebar-open')) {
            setMobileOpen(false);
            if (mobileOpenBtn) mobileOpenBtn.focus();
        }
    });

    window.addEventListener('resize', () => {
        if (!isMobile() && body.classList.contains('is-mobile-sidebar-open')) {
            setMobileOpen(false);
        }
        if (isTablet() && localStorage.getItem(STORAGE_KEY) === null) {
            body.classList.add('is-sidebar-collapsed');
        }
    });

    // Tooltip for collapsed desktop/tablet state
    const tooltip = document.createElement('div');
    tooltip.className = 'sidebar-tooltip';
    tooltip.setAttribute('role', 'tooltip');
    document.body.appendChild(tooltip);

    let activeTarget = null;

    const showTooltip = (el) => {
        if (isMobile() || !body.classList.contains('is-sidebar-collapsed')) return;
        const text = el.getAttribute('data-tooltip');
        if (!text) return;
        activeTarget = el;
        tooltip.textContent = text;
        const rect = el.getBoundingClientRect();
        tooltip.style.left = `${rect.right + 12}px`;
        tooltip.style.top = `${rect.top + rect.height / 2 - tooltip.offsetHeight / 2}px`;
        tooltip.classList.add('is-visible');
    };

    const hideTooltip = () => {
        activeTarget = null;
        tooltip.classList.remove('is-visible');
    };

    sidebar.querySelectorAll('[data-tooltip]').forEach((el) => {
        el.addEventListener('mouseenter', () => showTooltip(el));
        el.addEventListener('mouseleave', hideTooltip);
        el.addEventListener('focus', () => showTooltip(el));
        el.addEventListener('blur', hideTooltip);
    });

    window.addEventListener('scroll', () => {
        if (activeTarget) hideTooltip();
    }, true);
})();
