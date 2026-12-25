(() => {
    const dialog = document.createElement('dialog');
    dialog.className = 'site-confirm-dialog';
    dialog.style.cssText = 'position:fixed;top:50%;left:50%;transform:translate(-50%,-50%);margin:0;border:none;border-radius:14px;padding:0;max-width:420px;width:calc(100vw - 32px);box-shadow:0 20px 50px rgba(15,23,42,.22);background:#fff;color:#0f172a;';
    dialog.setAttribute('aria-labelledby', 'site-confirm-title');
    dialog.setAttribute('aria-describedby', 'site-confirm-message');
    dialog.innerHTML = `
        <div class="site-confirm-content" style="padding:22px 24px 20px;">
            <div style="display:flex;align-items:flex-start;gap:12px;margin-bottom:12px;">
                <span style="width:40px;height:40px;border-radius:10px;background:#fef3c7;color:#d97706;display:grid;place-items:center;font-size:18px;flex-shrink:0;">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                </span>
                <div>
                    <h2 id="site-confirm-title" style="margin:0 0 4px;font-size:16.5px;font-weight:700;color:#0f172a;">Xác nhận thao tác</h2>
                    <p id="site-confirm-message" style="margin:0;font-size:13.5px;line-height:1.5;color:#475569;"></p>
                </div>
            </div>
            <div class="site-confirm-actions" style="display:flex;justify-content:flex-end;gap:8px;margin-top:18px;">
                <button type="button" class="site-confirm-cancel" style="padding:8px 16px;border-radius:8px;border:1px solid #cbd5e1;background:#fff;color:#334155;font-size:13.5px;font-weight:600;cursor:pointer;">Hủy</button>
                <button type="button" class="site-confirm-accept" style="padding:8px 16px;border-radius:8px;border:none;background:#2563eb;color:#fff;font-size:13.5px;font-weight:600;cursor:pointer;">Xác nhận</button>
            </div>
        </div>
    `;
    document.body.appendChild(dialog);

    const titleEl = dialog.querySelector('#site-confirm-title');
    const messageEl = dialog.querySelector('#site-confirm-message');
    const cancelButton = dialog.querySelector('.site-confirm-cancel');
    const acceptButton = dialog.querySelector('.site-confirm-accept');
    const approvedForms = new WeakSet();
    let resolveConfirmation = null;

    function requestConfirmation(text, title) {
        if (dialog.open || typeof dialog.showModal !== 'function') {
            return Promise.resolve(false);
        }

        titleEl.textContent = title || 'Xác nhận thao tác';
        messageEl.textContent = text;
        dialog.showModal();
        cancelButton.focus();

        return new Promise((resolve) => {
            resolveConfirmation = resolve;
        });
    }

    window.csConfirm = requestConfirmation;

    // Toast notification system (shared across entire site)
    let toastWrap = null;
    function getToastWrap() {
        const header = document.getElementById('nh-header') || document.querySelector('header');
        const topOffset = header ? Math.max(92, Math.round(header.getBoundingClientRect().bottom + 20)) : 92;
        if (!toastWrap) {
            toastWrap = document.createElement('div');
            toastWrap.id = 'cs-toast-wrap';
            toastWrap.style.cssText = `position:fixed;top:${topOffset}px;right:20px;z-index:2050;display:flex;flex-direction:column;gap:10px;width:min(360px,calc(100vw - 40px));min-width:260px;pointer-events:none;`;
            document.body.appendChild(toastWrap);
        } else {
            toastWrap.style.top = topOffset + 'px';
        }
        return toastWrap;
    }

    window.csToast = function (text, type = 'success', duration = 3000) {
        const normType = type === 'danger' ? 'error' : type;
        const palette = {
            success: { bg: '#15803d', border: '#166534', fg: '#ffffff', icon: 'fa-circle-check' },
            error:   { bg: '#b91c1c', border: '#991b1b', fg: '#ffffff', icon: 'fa-circle-xmark' },
            warning: { bg: '#d97706', border: '#b45309', fg: '#ffffff', icon: 'fa-triangle-exclamation' },
            info:    { bg: '#1d4ed8', border: '#1e40af', fg: '#ffffff', icon: 'fa-circle-info' },
        };
        const st = palette[normType] || palette.info;
        const wrap = getToastWrap();
        wrap.style.zIndex = '9999';
        const el = document.createElement('div');
        el.setAttribute('role', 'status');
        el.setAttribute('aria-live', 'polite');
        el.style.cssText = `pointer-events:auto;display:flex;align-items:center;gap:10px;padding:12px 16px;border-radius:10px;border:1px solid ${st.border};background:${st.bg};color:${st.fg};box-shadow:0 12px 28px rgba(15,23,42,.22);font-size:13.5px;font-weight:600;opacity:0;transform:translateX(16px);transition:opacity .22s ease,transform .22s ease;`;
        el.innerHTML = `<i class="fa-solid ${st.icon}" style="font-size:16px;flex-shrink:0;"></i><span style="flex:1;line-height:1.4;"></span><button type="button" aria-label="Đóng" style="border:none;background:none;color:inherit;opacity:.65;cursor:pointer;font-size:16px;line-height:1;padding:0 2px;">×</button>`;
        el.querySelector('span').textContent = text;
        const closeToast = () => {
            el.style.opacity = '0';
            el.style.transform = 'translateX(16px)';
            setTimeout(() => el.remove(), 220);
        };
        el.querySelector('button').addEventListener('click', closeToast);
        getToastWrap().appendChild(el);
        requestAnimationFrame(() => {
            el.style.opacity = '1';
            el.style.transform = 'translateX(0)';
        });
        if (duration > 0) {
            setTimeout(closeToast, duration);
        }
    };

    cancelButton.addEventListener('click', () => dialog.close('cancel'));
    acceptButton.addEventListener('click', () => dialog.close('accept'));
    dialog.addEventListener('close', () => {
        if (!resolveConfirmation) return;
        const resolve = resolveConfirmation;
        resolveConfirmation = null;
        resolve(dialog.returnValue === 'accept');
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm')) return;

        if (approvedForms.has(form)) {
            approvedForms.delete(form);
            return;
        }

        event.preventDefault();
        const submitter = event.submitter;
        const title = form.dataset.confirmTitle || 'Xác nhận thao tác';
        const text = form.dataset.confirm || 'Bạn có chắc muốn tiếp tục?';
        requestConfirmation(text, title).then((confirmed) => {
            if (!confirmed) return;
            approvedForms.add(form);
            if (submitter && submitter.form === form) {
                form.requestSubmit(submitter);
            } else {
                form.requestSubmit();
            }
        });
    });
})();
