/**
 * Glassy Dashboard V2 Sidebar Controller
 * - Desktop: expand/collapse persisted in localStorage
 * - Tablet (768px - 1024px): defaults to collapsed unless toggled
 * - Mobile (<= 767px): slide-in drawer with backdrop & Escape key
 */
(() => {
    const STORAGE_KEY = 'cs_glass_sidebar_collapsed';
    const body = document.body;
    const sidebar = document.getElementById('glass-sidebar');
    const collapseBtn = document.getElementById('glass-sb-collapse-btn');
    const mobileOpenBtn = document.getElementById('glass-mobile-menu-btn');
    const mobileCloseBtn = document.getElementById('glass-sb-mobile-close');
    const backdrop = document.getElementById('glass-sidebar-backdrop');

    if (!body || !sidebar) return;

    const isMobile = () => window.matchMedia('(max-width: 767px)').matches;
    const isTablet = () => window.matchMedia('(min-width: 768px) and (max-width: 1024px)').matches;

    const applyInitialState = () => {
        const saved = localStorage.getItem(STORAGE_KEY);
        if (saved === '1') {
            body.classList.add('sb-collapsed');
        } else if (saved === '0') {
            body.classList.remove('sb-collapsed');
        } else if (isTablet()) {
            body.classList.add('sb-collapsed');
        }
        if (collapseBtn) {
            const collapsed = body.classList.contains('sb-collapsed');
            collapseBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            collapseBtn.setAttribute('title', collapsed ? 'Mở rộng menu' : 'Thu gọn menu');
        }
    };

    const toggleCollapse = () => {
        const collapsed = body.classList.toggle('sb-collapsed');
        localStorage.setItem(STORAGE_KEY, collapsed ? '1' : '0');
        if (collapseBtn) {
            collapseBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            collapseBtn.setAttribute('title', collapsed ? 'Mở rộng menu' : 'Thu gọn menu');
        }
    };

    const setMobileOpen = (open) => {
        body.classList.toggle('sb-mobile-open', open);
        if (mobileOpenBtn) {
            mobileOpenBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
    };

    applyInitialState();

    if (collapseBtn) {
        collapseBtn.addEventListener('click', toggleCollapse);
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

    sidebar.querySelectorAll('.glass-sb-link').forEach((link) => {
        link.addEventListener('click', () => {
            if (isMobile()) {
                setMobileOpen(false);
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && body.classList.contains('sb-mobile-open')) {
            setMobileOpen(false);
            if (mobileOpenBtn) mobileOpenBtn.focus();
        }
    });

    window.addEventListener('resize', () => {
        if (!isMobile() && body.classList.contains('sb-mobile-open')) {
            setMobileOpen(false);
        }
        if (isTablet() && localStorage.getItem(STORAGE_KEY) === null) {
            body.classList.add('sb-collapsed');
        }
    });
})();
