(() => {
    const dialog = document.createElement('dialog');
    dialog.className = 'site-confirm-dialog';
    dialog.style.position = 'fixed';
    dialog.style.top = '50%';
    dialog.style.left = '50%';
    dialog.style.transform = 'translate(-50%, -50%)';
    dialog.style.margin = '0';
    dialog.setAttribute('aria-labelledby', 'site-confirm-title');
    dialog.setAttribute('aria-describedby', 'site-confirm-message');
    dialog.innerHTML = `
        <div class="site-confirm-content">
            <h2 id="site-confirm-title">Xác nhận thao tác</h2>
            <p id="site-confirm-message"></p>
            <div class="site-confirm-actions">
                <button type="button" class="site-confirm-cancel">Hủy</button>
                <button type="button" class="site-confirm-accept">Xác nhận</button>
            </div>
        </div>
    `;
    document.body.appendChild(dialog);

    const message = dialog.querySelector('#site-confirm-message');
    const cancelButton = dialog.querySelector('.site-confirm-cancel');
    const acceptButton = dialog.querySelector('.site-confirm-accept');
    const approvedForms = new WeakSet();
    let resolveConfirmation = null;

    function requestConfirmation(text) {
        if (dialog.open || typeof dialog.showModal !== 'function') {
            return Promise.resolve(false);
        }

        message.textContent = text;
        dialog.showModal();
        cancelButton.focus();

        return new Promise((resolve) => {
            resolveConfirmation = resolve;
        });
    }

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
        requestConfirmation(form.dataset.confirm || 'Bạn có chắc muốn tiếp tục?').then((confirmed) => {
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
