(function () {
    'use strict';

    function submitCompare(button) {
        var body = new URLSearchParams();
        body.set('compare_action', 'set');
        body.set('product_id', button.getAttribute('data-product-id'));
        body.set('slot', button.getAttribute('data-slot') || '0');
        body.set('csrf_token', button.getAttribute('data-csrf-token') || '');
        var status = button.parentNode.querySelector('.compare-add-status');
        button.disabled = true;
        if (status) status.textContent = '';

        fetch('compare.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: body.toString(),
            credentials: 'same-origin'
        }).then(function (response) {
            return response.json().then(function (data) {
                if (!response.ok || !data.success) throw new Error(data.message || 'Không thể thêm sản phẩm.');
                return data;
            });
        }).then(function (data) {
            var count = data.state.products.length;
            document.querySelectorAll('.compare-add-btn').forEach(function (item) {
                item.setAttribute('data-slot', String(count));
            });
            document.querySelectorAll('[data-compare-count]').forEach(function (badge) {
                badge.textContent = String(count);
                badge.hidden = count === 0;
            });
            button.textContent = 'Đã thêm';
            if (status) status.textContent = ' Đã thêm vào danh sách so sánh.';
            window.setTimeout(function () {
                button.textContent = 'So sánh';
                button.disabled = false;
            }, 1800);
        }).catch(function (error) {
            button.disabled = false;
            if (status) status.textContent = error.message;
            else window.alert(error.message);
        });
    }

    document.addEventListener('click', function (event) {
        var button = event.target.closest('.compare-add-btn');
        if (button && !button.disabled) submitCompare(button);
    });
})();
