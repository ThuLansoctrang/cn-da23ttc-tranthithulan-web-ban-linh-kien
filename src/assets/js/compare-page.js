(function () {
    'use strict';

    var config = window.compareConfig || { csrfToken: '', products: [] };
    var products = config.products || [];
    var activeSlot = 0;
    var modal = document.getElementById('compare-modal');
    var searchInput = document.getElementById('compare-search-input');
    var searchResults = document.getElementById('compare-search-results');
    var toast = document.getElementById('compare-toast');
    var debounceTimer;
    var toastTimer;

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char];
        });
    }

    function price(value) {
        return Number(value || 0).toLocaleString('vi-VN') + ' đ';
    }

    function effectivePrice(product) {
        return Number(product.sale_price || product.price || 0);
    }

    function notify(message, error) {
        toast.textContent = message;
        toast.classList.toggle('is-error', !!error);
        toast.classList.add('is-visible');
        window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(function () {
            toast.classList.remove('is-visible');
        }, 2800);
    }

    function post(action, values) {
        var body = new URLSearchParams();
        body.set('compare_action', action);
        Object.keys(values || {}).forEach(function (key) {
            body.set(key, values[key]);
        });
        if (action !== 'search') {
            body.set('csrf_token', config.csrfToken);
        }
        return fetch('compare.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: body.toString(),
            credentials: 'same-origin'
        }).then(function (response) {
            return response.json().then(function (data) {
                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'Không thể thực hiện thao tác.');
                }
                return data;
            });
        });
    }

    function updateCount() {
        var count = document.getElementById('compare-count');
        var clear = document.getElementById('compare-clear');
        if (count) count.textContent = products.length + '/3 sản phẩm đã chọn';
        if (clear) clear.disabled = products.length === 0;
    }

    function renderSlots() {
        var container = document.getElementById('compare-slots');
        container.innerHTML = '';
        for (var slot = 0; slot < 3; slot++) {
            var product = products[slot];
            var card = document.createElement('article');
            card.className = 'compare-slot' + (product ? ' is-filled' : '');
            card.innerHTML = '<span class="compare-slot-number">SẢN PHẨM ' + (slot + 1) + '</span>' +
                '<div class="compare-slot-content">' +
                (product
                    ? (product.image_url ? '<img src="' + escapeHtml(product.image_url) + '" alt="' + escapeHtml(product.product_name) + '">' : '<span class="compare-slot-placeholder">Ảnh</span>') +
                      '<strong>' + escapeHtml(product.product_name) + '</strong><span class="compare-slot-price">' + price(effectivePrice(product)) + '</span>'
                    : '<span class="compare-slot-placeholder">+</span><strong>Chưa chọn sản phẩm</strong>') +
                '</div><div class="compare-slot-actions">' +
                '<button class="compare-pick" type="button" data-slot="' + slot + '">' + (product ? 'Thay đổi' : 'Chọn sản phẩm') + '</button>' +
                (product ? '<button class="compare-remove" type="button" data-slot="' + slot + '" aria-label="Xóa sản phẩm">×</button>' : '') +
                '</div>';
            container.appendChild(card);
        }
        updateCount();
    }

    function valuesDiffer(values) {
        var normalized = values.map(function (value) {
            return String(value == null ? '' : value).trim().toLocaleLowerCase();
        });
        return new Set(normalized).size > 1;
    }

    function renderComparison() {
        var root = document.getElementById('compare-content');
        if (!products.length) {
            root.innerHTML = '<div class="compare-empty"><span class="compare-empty-icon" aria-hidden="true">↔</span>' +
                '<h2>Bắt đầu so sánh sản phẩm</h2><p>Chọn ít nhất 2 sản phẩm cùng danh mục để xem chi tiết và tìm ra lựa chọn phù hợp.</p>' +
                '<button class="compare-pick" type="button" data-slot="0">Chọn sản phẩm đầu tiên</button></div>';
            return;
        }

        var specs = [];
        products.forEach(function (product) {
            Object.keys(product.specs || {}).forEach(function (name) {
                if (specs.indexOf(name) === -1) specs.push(name);
            });
        });
        var rows = [];
        function addRow(label, values, renderer, bestIndex) {
            var different = valuesDiffer(values);
            rows.push('<tr class="' + (different ? 'compare-different' : 'compare-same') + '">' +
                '<th scope="row">' + escapeHtml(label) + '</th>' +
                values.map(function (value, index) {
                    return '<td class="' + (index === bestIndex ? 'compare-best' : '') + '">' + renderer(value, index) + '</td>';
                }).join('') + '</tr>');
        }

        addRow('Hình ảnh', products.map(function (p) { return p.image_url || ''; }), function (value, index) {
            return value ? '<img class="compare-product-image" src="' + escapeHtml(value) + '" alt="' + escapeHtml(products[index].product_name) + '">' : '—';
        });
        addRow('Tên sản phẩm', products.map(function (p) { return p.product_name; }), function (value, index) {
            return '<a class="compare-product-name" href="product-detail.php?id=' + Number(products[index].product_id) + '">' + escapeHtml(value) + '</a>';
        });
        var priceValues = products.map(effectivePrice);
        var priceHasDifference = products.length > 1 && new Set(priceValues).size > 1;
        var cheapestIndex = priceHasDifference ? priceValues.indexOf(Math.min.apply(Math, priceValues)) : -1;
        var regularPrices = products.map(function (product) { return Number(product.price || 0); });
        var salePrices = products.map(function (product) { return product.sale_price ? Number(product.sale_price) : null; });
        var regularPriceWinner = cheapestIndex !== -1 && !products[cheapestIndex].sale_price ? cheapestIndex : -1;
        var salePriceWinner = cheapestIndex !== -1 && products[cheapestIndex].sale_price ? cheapestIndex : -1;
        addRow('Giá bán', regularPrices, function (value) { return '<strong>' + price(value) + '</strong>'; }, regularPriceWinner);
        addRow('Giá khuyến mãi', salePrices, function (value) {
            return value ? escapeHtml(price(value)) : '—';
        }, salePriceWinner);
        addRow('Danh mục', products.map(function (p) { return p.category_name; }), function (value) { return escapeHtml(value); });
        addRow('Tình trạng', products.map(function (p) { return Number(p.quantity) > 0 ? 'Còn hàng' : 'Hết hàng'; }), function (value) {
            return '<span class="' + (value === 'Còn hàng' ? 'compare-stock-in' : 'compare-stock-out') + '">' + value + '</span>';
        });

        specs.forEach(function (name) {
            var values = products.map(function (p) { return String((p.specs || {})[name] || '').trim(); });
            var nonEmpty = values.filter(Boolean);
            var different = valuesDiffer(values);
            rows.push('<tr class="' + (different || (nonEmpty.length > 0 && nonEmpty.length < values.length) ? 'compare-different' : 'compare-same') + '">' +
                '<th scope="row">' + escapeHtml(name) + '</th>' +
                values.map(function (value) {
                    return '<td>' + (value ? escapeHtml(value).replace(/\n/g, '<br>') : '—') + '</td>';
                }).join('') + '</tr>');
        });

        var actionCells = products.map(function (product) {
            var id = Number(product.product_id);
            var cart = Number(product.quantity) > 0
                ? '<form action="cart.php" method="POST" class="compare-cart-form"><input type="hidden" name="product_id" value="' + id + '">' +
                  '<input type="hidden" name="quantity" value="1"><input type="hidden" name="action" value="add">' +
                  '<input type="hidden" name="csrf_token" value="' + escapeHtml(config.csrfToken) + '">' +
                  '<button type="submit">Thêm vào giỏ</button></form>'
                : '<button type="button" class="compare-unavailable" disabled>Hết hàng</button>';
            return '<td><a class="compare-detail-link" href="product-detail.php?id=' + id + '">Xem chi tiết</a>' + cart + '</td>';
        }).join('');
        rows.push('<tr class="compare-action-row"><th scope="row">Thao tác</th>' + actionCells + '</tr>');
        root.innerHTML = '<div class="compare-table-wrap compare-table-wrap--' + products.length + '"><table class="compare-table compare-table--' + products.length + '" id="compare-table"><thead><tr><th scope="col">TIÊU CHÍ</th>' +
            products.map(function (_, index) { return '<th scope="col">SẢN PHẨM ' + (index + 1) + '</th>'; }).join('') +
            '</tr></thead><tbody>' + rows.join('') + '</tbody></table></div>' +
            '<p class="compare-note">Chỉ hiển thị thông số có trong cơ sở dữ liệu. Dấu “—” nghĩa là chưa có dữ liệu.</p>';
        applyDifferenceFilter();
    }

    function applyDifferenceFilter() {
        var enabled = document.getElementById('compare-differences').checked && products.length > 1;
        document.querySelectorAll('#compare-table .compare-same').forEach(function (row) {
            row.hidden = enabled;
        });
    }

    function renderState(state) {
        products = state.products || [];
        config.csrfToken = state.csrfToken || config.csrfToken;
        if (products.length < 2) {
            document.getElementById('compare-differences').checked = false;
        }
        renderSlots();
        renderComparison();
    }

    function showResults(items) {
        if (!items.length) {
            searchResults.innerHTML = '<div class="compare-search-status">Không tìm thấy sản phẩm phù hợp.</div>';
            return;
        }
        var selectedIds = products.map(function (product) { return Number(product.product_id); });
        searchResults.innerHTML = items.map(function (product) {
            var selected = selectedIds.indexOf(Number(product.product_id)) !== -1;
            var sellPrice = product.sale_price || product.price;
            return '<button type="button" class="compare-search-item" data-product-id="' + Number(product.product_id) + '"' + (selected ? ' disabled' : '') + '>' +
                (product.image_url ? '<img src="' + escapeHtml(product.image_url) + '" alt="">' : '<span class="compare-slot-placeholder">Ảnh</span>') +
                '<span><strong>' + escapeHtml(product.product_name) + '</strong><small>' + price(sellPrice) + '</small></span>' +
                '<em>' + (selected ? 'Đã chọn' : 'Chọn') + '</em></button>';
        }).join('');
    }

    function searchProducts() {
        searchResults.innerHTML = '<div class="compare-search-status">Đang tìm sản phẩm...</div>';
        post('search', { keyword: searchInput.value.trim() }).then(function (data) {
            showResults(data.items || []);
        }).catch(function (error) {
            searchResults.innerHTML = '<div class="compare-search-status">' + escapeHtml(error.message) + '</div>';
        });
    }

    function openPicker(slot) {
        slot = Number(slot);
        activeSlot = products[slot] ? slot : products.length;
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        searchInput.value = '';
        searchInput.focus();
        searchProducts();
    }

    function closePicker() {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
    }

    document.addEventListener('click', function (event) {
        var picker = event.target.closest('.compare-pick');
        if (picker) {
            openPicker(picker.getAttribute('data-slot') || 0);
            return;
        }
        if (event.target.closest('[data-close-modal]')) {
            closePicker();
            return;
        }
        var remove = event.target.closest('.compare-remove');
        if (remove) {
            post('remove', { slot: remove.getAttribute('data-slot') }).then(function (data) {
                renderState(data.state);
                notify('Đã xóa sản phẩm khỏi danh sách so sánh.');
            }).catch(function (error) { notify(error.message, true); });
            return;
        }
        var result = event.target.closest('.compare-search-item');
        if (result && !result.disabled) {
            post('set', { slot: activeSlot, product_id: result.getAttribute('data-product-id') }).then(function (data) {
                renderState(data.state);
                closePicker();
                notify('Đã cập nhật sản phẩm so sánh.');
            }).catch(function (error) { notify(error.message, true); });
        }
    });

    searchInput.addEventListener('input', function () {
        window.clearTimeout(debounceTimer);
        debounceTimer = window.setTimeout(searchProducts, 250);
    });

    document.getElementById('compare-clear').addEventListener('click', function () {
        post('clear').then(function (data) {
            renderState(data.state);
            notify('Đã xóa toàn bộ sản phẩm so sánh.');
        }).catch(function (error) { notify(error.message, true); });
    });

    document.getElementById('compare-differences').addEventListener('change', applyDifferenceFilter);
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && modal.classList.contains('is-open')) closePicker();
    });
})();
