<?php
if (!function_exists('e')) { function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); } }
if (!function_exists('formatPrice')) { function formatPrice($price) { return number_format((float)$price, 0, ',', '.') . ' đ'; } }
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="Cửa hàng chuyên cung cấp linh kiện máy tính, CPU, card đồ họa, RAM, SSD và các linh kiện máy tính khác.">

    <title>Chuyennghanh Computer | Linh kiện máy tính</title>

    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(dirname(__DIR__, 3) . '/assets/css/style.css') ?>">
    <!-- Bootstrap 4 CSS (cho Carousel banner) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/comparison.css?v=<?= filemtime(dirname(__DIR__, 3) . '/assets/css/comparison.css') ?>">
    <style>
        /* ===== BANNER CAROUSEL ===== */
        #bannerCarousel {
            width: calc(100% - 32px);
            max-width: 1246px;
            height: 400px;
            margin: 12px auto 32px;
            overflow: hidden;
            border-radius: 18px;
            background: #102b50;
            box-shadow: 0 18px 42px rgba(23, 71, 131, .16);
        }

        /* Buoc Bootstrap carousel fill dung chieu cao */
        #bannerCarousel .carousel-inner,
        #bannerCarousel .carousel-item {
            height: 100%;
            background: transparent;
        }

        .banner-img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
            background: transparent;
            filter: none;
        }

        /* Không phủ gradient tối để giữ nguyên màu sắc và độ sáng đều của ảnh banner */
        .banner-overlay {
            position: absolute;
            inset: 0;
            background: transparent;
            pointer-events: none;
        }

        /* Caption */
        #bannerCarousel .carousel-caption {
            left: 7%;
            right: 15%;
            bottom: 15%;
            z-index: 2;
            max-width: 760px;
            text-align: left;
            background: transparent;
            border-radius: 0;
            padding: 0;
        }
        #bannerCarousel .carousel-caption h2 {
            font-size: clamp(18px, 2.2vw, 28px);
            font-weight: 700;
            margin-bottom: 8px;
            letter-spacing: -0.3px;
            line-height: 1.2;
        }
        #bannerCarousel .carousel-caption p {
            max-width: 560px;
            font-size: 14px;
            line-height: 1.7;
            margin-bottom: 0;
            color: rgba(255,255,255,0.9);
        }

        #bannerCarousel .carousel-control-prev,
        #bannerCarousel .carousel-control-next {
            top: 50%;
            bottom: auto;
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: rgba(255,255,255,.92);
            opacity: 0;
            transform: translateY(-50%);
            transition: opacity .25s ease, background .2s;
        }

        #bannerCarousel:hover .carousel-control-prev,
        #bannerCarousel:hover .carousel-control-next {
            opacity: 1;
        }

        #bannerCarousel .carousel-control-prev { left: 18px; }
        #bannerCarousel .carousel-control-next { right: 18px; }

        #bannerCarousel .carousel-control-prev-icon,
        #bannerCarousel .carousel-control-next-icon {
            filter: invert(1);
        }

        /* Indicators */
        #bannerCarousel .carousel-indicators li {
            width: 28px;
            height: 4px;
            border: 0;
            border-radius: 4px;
            margin: 0 4px;
        }

        /* Fallback khi chưa có banner */
        .banner-fallback {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            height: clamp(320px, 38vw, 500px);
            padding: clamp(28px, 7vw, 92px);
            background:
                linear-gradient(rgba(255,255,255,.045) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,.045) 1px, transparent 1px),
                radial-gradient(circle at 85% 20%, rgba(86,146,255,.42), transparent 34%),
                linear-gradient(125deg, #2563eb, #172554 78%);
            background-size: 32px 32px, 32px 32px, auto, auto;
            color: #fff;
            text-align: left;
        }
        .banner-fallback > div { max-width: 700px; }
        .banner-fallback h2 { font-size: clamp(28px, 4vw, 46px); font-weight: 800; margin-bottom: 10px; line-height: 1.2; }
        .banner-fallback p  { color: rgba(255,255,255,0.85); font-size: 16px; }

        @media (max-width: 768px) {
            #bannerCarousel {
                width: calc(100% - 24px);
                height: 220px;
                margin: 12px auto 24px;
                border-radius: 12px;
            }
            .banner-img,
            .banner-fallback { height: 220px; }
            #bannerCarousel .carousel-caption { left: 7%; right: 7%; bottom: 18%; padding: 0; }
            #bannerCarousel .carousel-caption h2 { font-size: 20px; }
            #bannerCarousel .carousel-caption p  { font-size: 13px; line-height: 1.5; }
            #bannerCarousel .carousel-control-prev,
            #bannerCarousel .carousel-control-next { width: 38px; height: 38px; }
            #bannerCarousel .carousel-control-prev { left: 8px; }
            #bannerCarousel .carousel-control-next { right: 8px; }
        }

        @media (max-width: 1023px) {
            #bannerCarousel { width: calc(100% - 32px); }
        }

        @media (max-width: 600px) {
            #bannerCarousel { width: calc(100% - 24px); }
        }

        @media (max-width: 430px) {
            #bannerCarousel { width: calc(100% - 24px); border-radius: 10px; }
            .banner-img,
            .banner-fallback { height: clamp(230px, 64vw, 280px); }
            .banner-fallback { padding: 24px; }
            .banner-fallback h2 { font-size: 20px; }
            #bannerCarousel .carousel-caption {
                left: 8%;
                right: 8%;
                bottom: 17%;
                padding: 0;
            }
            #bannerCarousel .carousel-caption h2 {
                margin-bottom: 5px;
                font-size: 17px;
                overflow-wrap: anywhere;
            }
            #bannerCarousel .carousel-caption p {
                font-size: 12px;
                line-height: 1.45;
            }
        }

        /* Khung ảnh sản phẩm trang chủ - tương phản rõ ở Light Mode */
        #sale .pc-card-media,
        #featured .pc-card-media {
            border: 2px solid #D5DFEC;
            border-radius: 12px;
            background: #F8FAFC;
        }

        #sale .pc-card:hover .pc-card-media,
        #featured .pc-card:hover .pc-card-media {
            border-color: #2563eb;
        }

        /* ===== BADGE & GIÁ GIẢM ===== */
        .sale-badge {
            position: absolute;
            top: 12px;
            left: 12px;
            padding: 4px 9px;
            border-radius: 6px;
            background: #e53e3e;
            color: #fff;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .3px;
            z-index: 1;
        }
        .price-original {
            color: #a0aec0;
            font-size: 13px;
            text-decoration: line-through;
            margin-right: 6px;
        }
        .price-sale {
            color: #e53e3e;
            font-size: 19px;
            font-weight: 800;
        }
        .sale-empty {
            grid-column: 1 / -1;
            padding: 40px 20px;
            text-align: center;
            border: 1px dashed #cbd5e0;
            border-radius: 14px;
            background: #f7fafc;
            color: #718096;
            font-size: 14px;
        }
    </style>
</head>

<body>

<!-- HEADER -->
<?php
$currentPage = basename($_SERVER["SCRIPT_NAME"]);
require_once dirname(__DIR__, 3) . "/includes/navbar.php";
?>

<main>

    <!-- BANNER CAROUSEL (Bootstrap 4) -->
    <div id="bannerCarousel" class="carousel slide" data-ride="carousel" data-interval="3000">

        <?php if (count($bannerList) > 1): ?>
        <!-- Indicators (vạch chỉ vị trí) -->
        <ol class="carousel-indicators">
            <?php foreach ($bannerList as $i => $banner): ?>
                <li data-target="#bannerCarousel"
                    data-slide-to="<?= $i ?>"
                    class="<?= $i === 0 ? 'active' : '' ?>"></li>
            <?php endforeach; ?>
        </ol>
        <?php endif; ?>

        <!-- Danh sách slide -->
        <div class="carousel-inner">
            <?php if (!empty($bannerList)): ?>
                <?php foreach ($bannerList as $i => $banner):
                    $hasBannerTitle = trim((string)($banner['title'] ?? '')) !== '';
                    $hasBannerDesc  = trim((string)($banner['noi_dung'] ?? '')) !== '';
                    $hasBannerText  = $hasBannerTitle || $hasBannerDesc;
                ?>
                    <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
                        <img src="<?= e($banner['url']) ?>"
                             class="banner-img"
                             alt="<?= e($hasBannerTitle ? $banner['title'] : 'Khuyến mãi Computer Store') ?>">
                        <?php if ($hasBannerText): ?>
                        <div class="banner-overlay"></div>
                        <div class="carousel-caption">
                            <?php if ($hasBannerTitle): ?>
                                <h2><?= e($banner['title']) ?></h2>
                            <?php endif; ?>
                            <?php if ($hasBannerDesc): ?>
                                <p><?= e($banner['noi_dung']) ?></p>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <!-- Fallback khi chưa có dữ liệu banner -->
                <div class="carousel-item active">
                    <div class="banner-fallback">
                        <div>
                            <h2>CHUYENNGHANH COMPUTER</h2>
                            <p>Linh kiện máy tính chính hãng — CPU, GPU, RAM, SSD</p>
                            <a href="products.php"
                               style="display:inline-block;margin-top:14px;padding:11px 24px;
                                      background:#2563eb;color:#fff;border-radius:9px;
                                      font-weight:700;text-decoration:none;">
                                Khám phá ngay →
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <?php if (count($bannerList) > 1): ?>
        <!-- Nút Prev -->
        <a class="carousel-control-prev" href="#bannerCarousel" role="button" data-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="sr-only">Ảnh trước</span>
        </a>
        <!-- Nút Next -->
        <a class="carousel-control-next" href="#bannerCarousel" role="button" data-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="sr-only">Ảnh tiếp theo</span>
        </a>
        <?php endif; ?>

    </div>

    <!-- FLASH SALE -->
    <?php if ($flashSaleEnabled && !empty($saleProducts)): ?>
    <section class="section flash-sale-section" id="sale" aria-labelledby="flash-sale-title">
        <div class="container">
            <div class="flash-sale-heading">
                <div class="flash-sale-heading-copy">
                    <div class="flash-sale-title-line">
                        <svg class="flash-sale-bolt" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M13 2 4.5 13h6L9.5 22 19.5 10h-6L13 2z"/>
                        </svg>
                        <h2 id="flash-sale-title">FLASH SALE</h2>
                    </div>
                    <p>Ưu đãi đặc biệt – Số lượng có hạn</p>
                </div>
                <div class="flash-sale-heading-actions">
                    <div class="flash-sale-countdown"
                         id="flash-sale-countdown"
                         <?php if ($flashSaleEndTimestamp !== null): ?>
                         data-end="<?= $flashSaleEndTimestamp ?>"
                         <?php endif; ?>
                         role="timer">
                        <?php if ($flashSaleEndTimestamp === null): ?>
                            <span class="flash-sale-countdown-unconfigured">Chưa cấu hình thời gian</span>
                        <?php else: ?>
                            <span class="flash-sale-time-unit"><strong data-hours>00</strong><small>Giờ</small></span>
                            <span class="flash-sale-time-separator">:</span>
                            <span class="flash-sale-time-unit"><strong data-minutes>00</strong><small>Phút</small></span>
                            <span class="flash-sale-time-separator">:</span>
                            <span class="flash-sale-time-unit"><strong data-seconds>00</strong><small>Giây</small></span>
                        <?php endif; ?>
                    </div>
                    <a href="products.php" class="flash-sale-all">Xem tất cả <span aria-hidden="true">→</span></a>
                </div>
            </div>

            <div class="flash-sale-carousel">
                <button class="flash-sale-arrow flash-sale-prev" type="button" aria-label="Sản phẩm trước" disabled>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                </button>
                <div class="flash-sale-viewport">
                    <div class="flash-sale-track">
                        <?php foreach ($saleProducts as $saleProduct):
                            $discountPercent = max(1, (int)round((1 - (float)$saleProduct['sale_price'] / (float)$saleProduct['price']) * 100));
                            $productUrl = 'product-detail.php?id=' . (int)$saleProduct['product_id'];
                        ?>
                        <article class="flash-sale-card">
                            <a class="flash-sale-image" href="<?= e($productUrl) ?>"
                               aria-label="Xem <?= e($saleProduct['product_name']) ?>">
                                <span class="flash-sale-discount">-<?= $discountPercent ?>%</span>
                                <?php if (!empty($saleProduct['image_url'])): ?>
                                    <img src="<?= e($saleProduct['image_url']) ?>"
                                         alt="<?= e($saleProduct['product_name']) ?>" loading="lazy">
                                <?php else: ?>
                                    <span class="flash-sale-image-placeholder" aria-hidden="true">▦</span>
                                <?php endif; ?>
                            </a>
                            <div class="flash-sale-card-content">
                                <span class="flash-sale-category"><?= e($saleProduct['category_name']) ?></span>
                                <a class="flash-sale-product-name" href="<?= e($productUrl) ?>">
                                    <?= e($saleProduct['product_name']) ?>
                                </a>
                                <div class="flash-sale-price-row">
                                    <strong class="flash-sale-price"><?= formatPrice($saleProduct['sale_price']) ?></strong>
                                    <span class="flash-sale-old-price"><?= formatPrice($saleProduct['price']) ?></span>
                                </div>
                                <div class="flash-sale-stock <?= (int)$saleProduct['quantity'] > 0 ? '' : 'is-out' ?>">
                                    <?php if ((int)$saleProduct['quantity'] > 0): ?>
                                        Còn <?= (int)$saleProduct['quantity'] ?> sản phẩm
                                    <?php else: ?>
                                        Tạm hết hàng
                                    <?php endif; ?>
                                </div>
                                <a class="flash-sale-cta" href="<?= e($productUrl) ?>">
                                    <?= (int)$saleProduct['quantity'] > 0 ? 'Mua ngay' : 'Xem chi tiết' ?>
                                </a>
                            </div>
                        </article>
                        <?php endforeach; ?>
                    </div>
                </div>
                <button class="flash-sale-arrow flash-sale-next" type="button" aria-label="Sản phẩm tiếp theo">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </button>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- SAN PHAM MOI NHAT -->
    <section class="section" id="featured" style="background: var(--blue-50);">
        <div class="container">

            <div class="section-heading">
                <div>
                    <h2>Sản phẩm <span class="text-blue">mới nhất</span></h2>
                    <p>Các sản phẩm được thêm gần đây vào cửa hàng.</p>
                </div>
                <a href="products.php" class="text-blue">Xem tất cả sản phẩm →</a>
            </div>

            <!-- CAROUSEL MỚI NHẤT -->
            <div class="pc-carousel-wrap" id="carousel-new">
                <button class="pc-arrow pc-arrow-left" aria-label="Trước" disabled>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M15 18l-6-6 6-6"/></svg>
                </button>

                <div class="pc-carousel-viewport">
                    <div class="pc-carousel-track">
                        <?php if (!empty($products)): ?>
                            <?php foreach ($products as $product): ?>
                            <?php $card = $product; $pcCardMode = 'buy_now_and_add'; include dirname(__DIR__, 3) . '/includes/product-card.php'; unset($pcCardMode); ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="pc-empty">
                                <h3>Chưa có sản phẩm</h3>
                                <p>Danh sách sản phẩm sẽ xuất hiện tại đây khi bạn thêm dữ liệu.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <button class="pc-arrow pc-arrow-right" aria-label="Tiếp theo">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M9 18l6-6-6-6"/></svg>
                </button>
            </div><!-- /carousel-new -->

        </div><!-- /container -->
    </section>



</main>

<?php require dirname(__DIR__, 3) . '/includes/footer.php'; ?>

<?php require dirname(__DIR__, 3) . '/includes/scroll-top.php'; ?>

<!-- Bootstrap 4 JS (cho Carousel banner) -->
<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
/* Toggle yêu thích */
function pcToggleWish(btn) {
    btn.classList.toggle('wished');
    var svg = btn.querySelector('svg');
    if (btn.classList.contains('wished')) {
        svg.setAttribute('fill', '#ef4444');
        svg.setAttribute('stroke', '#ef4444');
    } else {
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
    }
}
/* ═══════════════════════════════════════════════════
   PRODUCT CAROUSEL – vanilla JS
   ═══════════════════════════════════════════════════ */
(function () {
    'use strict';

    // So the hien thi theo breakpoint
    function getVisible() {
        var w = window.innerWidth;
        if (w >= 1024) return 4;
        if (w >= 600)  return 2;
        if (w >= 376)  return 2;
        return 1;
    }

    function initCarousel(wrapEl) {
        var track    = wrapEl.querySelector('.pc-carousel-track');
        var viewport = wrapEl.querySelector('.pc-carousel-viewport');
        var btnLeft  = wrapEl.querySelector('.pc-arrow-left');
        var btnRight = wrapEl.querySelector('.pc-arrow-right');
        var cards    = Array.from(track.querySelectorAll('.pc-card'));

        if (!cards.length) return;

        var currentIndex = 0; // index của thẻ đầu tiên đang hiển thị
        var visible      = getVisible();
        var gap          = parseFloat(getComputedStyle(track).columnGap || getComputedStyle(track).gap) || 16;

        function setCardWidths() {
            visible = getVisible();
            gap = parseFloat(getComputedStyle(track).columnGap || getComputedStyle(track).gap) || 16;
            var vpStyle = getComputedStyle(viewport);
            var padX = (parseFloat(vpStyle.paddingLeft) || 0) + (parseFloat(vpStyle.paddingRight) || 0);
            var vpW = Math.max(0, viewport.clientWidth - padX);
            var cardW = Math.floor((vpW - gap * (visible - 1)) / visible);
            cards.forEach(function (c) {
                c.style.width = cardW + 'px';
            });
        }

        function getOffset(idx) {
            if (!cards[0]) return 0;
            var cardW  = cards[0].offsetWidth;
            return idx * (cardW + gap);
        }

        function updateTrack() {
            track.style.transform = 'translateX(-' + getOffset(currentIndex) + 'px)';
        }

        function updateButtons() {
            var total = cards.length;
            btnLeft.disabled  = currentIndex <= 0;
            btnRight.disabled = currentIndex + visible >= total;
        }

        function goNext() {
            var total = cards.length;
            if (currentIndex + visible < total) {
                currentIndex = Math.min(currentIndex + visible, total - visible);
                updateTrack();
                updateButtons();
            }
        }

        function goPrev() {
            if (currentIndex > 0) {
                currentIndex = Math.max(currentIndex - visible, 0);
                updateTrack();
                updateButtons();
            }
        }

        btnRight.addEventListener('click', goNext);
        btnLeft.addEventListener('click',  goPrev);

        // Responsive – resize
        var resizeTimer;
        window.addEventListener('resize', function () {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function () {
                var newVis = getVisible();
                if (newVis !== visible) {
                    visible = newVis;
                    // Giữ index hợp lệ
                    var total = cards.length;
                    if (currentIndex + visible > total) {
                        currentIndex = Math.max(0, total - visible);
                    }
                }
                setCardWidths();
                updateTrack();
                updateButtons();
            }, 120);
        });

        // Khởi tạo
        setCardWidths();
        updateTrack();
        updateButtons();
    }

    // Khởi tạo tất cả carousel khi DOM sẵn sàng
    document.addEventListener('DOMContentLoaded', function () {
        var wraps = document.querySelectorAll('.pc-carousel-wrap');
        wraps.forEach(initCarousel);
    });
})();

/* Đồng hồ Flash Sale dùng mốc kết thúc cố định cấu hình từ máy chủ. */
(function () {
    var countdown = document.getElementById('flash-sale-countdown');
    if (countdown && countdown.dataset.end) {
        var endTime = Number(countdown.dataset.end) * 1000;
        var hours = countdown.querySelector('[data-hours]');
        var minutes = countdown.querySelector('[data-minutes]');
        var seconds = countdown.querySelector('[data-seconds]');
        var timer;

        function updateCountdown() {
            var remaining = Math.max(0, Math.floor((endTime - Date.now()) / 1000));
            if (remaining === 0) {
                window.clearInterval(timer);
                countdown.textContent = 'Chương trình đã kết thúc';
                countdown.setAttribute('role', 'status');
                countdown.setAttribute('aria-live', 'polite');
                countdown.setAttribute('aria-label', 'Chương trình Flash Sale đã kết thúc');
                return;
            }

            hours.textContent = String(Math.floor(remaining / 3600)).padStart(2, '0');
            minutes.textContent = String(Math.floor((remaining % 3600) / 60)).padStart(2, '0');
            seconds.textContent = String(remaining % 60).padStart(2, '0');
        }

        updateCountdown();
        if (endTime > Date.now()) timer = window.setInterval(updateCountdown, 1000);
    }

    var carousel = document.querySelector('.flash-sale-carousel');
    if (!carousel) return;

    var viewport = carousel.querySelector('.flash-sale-viewport');
    var previous = carousel.querySelector('.flash-sale-prev');
    var next = carousel.querySelector('.flash-sale-next');
    if (!viewport || !previous || !next) return;

    function updateArrows() {
        previous.disabled = viewport.scrollLeft <= 1;
        next.disabled = viewport.scrollLeft + viewport.clientWidth >= viewport.scrollWidth - 1;
    }

    previous.addEventListener('click', function () {
        viewport.scrollBy({ left: -viewport.clientWidth * 0.8, behavior: 'smooth' });
    });
    next.addEventListener('click', function () {
        viewport.scrollBy({ left: viewport.clientWidth * 0.8, behavior: 'smooth' });
    });
    viewport.addEventListener('scroll', updateArrows, { passive: true });
    window.addEventListener('resize', updateArrows);
    updateArrows();
})();
</script>
<script src="assets/js/compare-button.js?v=<?= filemtime(dirname(__DIR__, 3) . '/assets/js/compare-button.js') ?>"></script>

<script>
(function () {
    document.querySelectorAll('.js-pc-add-stay').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            if (btn.disabled) return;
            const status = btn.nextElementSibling;
            const originalText = btn.textContent;
            btn.disabled = true;
            const fd = new FormData();
            fd.append('product_id', btn.dataset.productId || '');
            fd.append('quantity', '1');
            fd.append('action', 'add');
            fd.append('csrf_token', btn.dataset.csrfToken || '');
            try {
                const res = await fetch(btn.dataset.cartUrl || 'cart.php', {
                    method: 'POST',
                    body: fd,
                    credentials: 'same-origin'
                });
                if (res.redirected) {
                    window.location.assign(res.url);
                    return;
                }
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const data = await res.json().catch(() => null);
                const nextCount = data && typeof data.cartCount !== 'undefined' ? Number(data.cartCount) : null;
                ['nh-cart-badge', 'nh-mobile-cart-badge'].forEach(function (id) {
                    const badge = document.getElementById(id);
                    if (!badge) return;
                    const val = nextCount !== null ? nextCount : ((parseInt(badge.textContent, 10) || 0) + 1);
                    badge.textContent = String(val);
                    badge.hidden = val < 1;
                });
                btn.textContent = 'Đã thêm vào giỏ';
                if (typeof window.csToast === 'function') {
                    window.csToast('Đã thêm sản phẩm vào giỏ hàng.', 'success', 3000);
                }
                setTimeout(function () {
                    btn.textContent = originalText;
                    if (status) status.textContent = '';
                }, 2200);
            } catch (e) {
                if (typeof window.csToast === 'function') {
                    window.csToast('Không thể thêm vào giỏ hàng. Vui lòng thử lại.', 'error', 3500);
                }
            } finally {
                btn.disabled = false;
            }
        });
    });
})();
</script>
<style>
#carousel-new .pc-carousel-track {
    align-items: stretch;
}
#carousel-new .pc-card {
    display: flex;
    flex-direction: column;
    height: 100%;
    padding-bottom: 16px;
}
#carousel-new .pc-card-info {
    display: flex;
    flex-direction: column;
    flex: 1 1 auto;
    gap: 0;
}
#carousel-new .pc-meta-row {
    margin-bottom: 12px;
}
#carousel-new .pc-actions {
    margin-top: auto;
    margin-bottom: 9px;
}
#carousel-new .pc-btn-cart {
    min-height: 40px;
    height: 40px;
    width: 100%;    
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}
#carousel-new .js-pc-add-stay {
    min-height: 36px;
    height: 36px;
    width: 100%;
    margin-top: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
#carousel-new .js-pc-add-status {
    display: block;
    min-height: 0;
    margin-top: 4px;
    font-size: 12px;
    line-height: 1.3;
    text-align: center;
}
#carousel-new .js-pc-add-status:empty {
    display: none;
}
html.dark-mode #carousel-new .js-pc-add-stay {
    background: #161b22;
    border-color: #303b49;
    color: #e2e8f0;
}
html.dark-mode #carousel-new .js-pc-add-stay:hover {
    border-color: #3b82f6;
    color: #93c5fd;
}
</style>
</body>
</html>

