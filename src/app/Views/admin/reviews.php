<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý đánh giá — Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="<?= app_url('assets/css/admin.css') ?>" rel="stylesheet">
    <link href="<?= app_url('assets/css/sidebar-glass.css') ?>" rel="stylesheet">
</head>
<body class="admin-body">
<?php $pageHeading = ($_SESSION['role'] ?? '') === 'manager' ? 'Quản lý đánh giá' : 'Đánh giá'; include dirname(__DIR__, 3) . '/admin/includes/sidebar.php'; ?>

<main class="admin-container">
    <div class="page-header">
        <div>
            <h1 class="page-title">Quản lý đánh giá</h1>
        </div>
    </div>

    <?php if ($message !== ''): ?>
        <div class="alert alert-<?= e($messageType) ?>" role="status"><?= e($message) ?></div>
    <?php endif; ?>

    <section class="admin-card review-admin-card">
        <form class="review-admin-filters" method="get" style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;">
            <label>
                Danh mục
                <select class="form-control" name="category_id" onchange="document.getElementById('rv-prod').value='0'; this.form.submit();">
                    <option value="0">Tất cả danh mục</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int)$cat['category_id'] ?>" <?= $categoryId === (int)$cat['category_id'] ? 'selected' : '' ?>>
                            <?= e($cat['category_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                Sản phẩm
                <select class="form-control" name="product_id" id="rv-prod">
                    <option value="0">Tất cả sản phẩm</option>
                    <?php foreach ($productsList as $prod): ?>
                        <option value="<?= (int)$prod['product_id'] ?>" <?= $productId === (int)$prod['product_id'] ? 'selected' : '' ?>>
                            <?= e($prod['product_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                Tìm tên sản phẩm
                <input type="text" class="form-control" name="q" value="<?= e($searchQ) ?>" placeholder="Nhập tên sản phẩm...">
            </label>
            <label>
                Số sao
                <select class="form-control" name="rating">
                    <option value="">Tất cả</option>
                    <?php for ($star = 5; $star >= 1; $star--): ?>
                        <option value="<?= $star ?>" <?= (string)$ratingFilter === (string)$star ? 'selected' : '' ?>>
                            <?= $star ?> sao
                        </option>
                    <?php endfor; ?>
                </select>
            </label>
            <label>
                Trạng thái
                <select class="form-control" name="status">
                    <option value="">Tất cả</option>
                    <option value="visible" <?= $statusFilter === 'visible' ? 'selected' : '' ?>>Đang hiển thị</option>
                    <option value="hidden" <?= $statusFilter === 'hidden' ? 'selected' : '' ?>>Đang ẩn</option>
                </select>
            </label>
            <button class="btn btn-primary" type="submit"><i class="fa-solid fa-filter" aria-hidden="true"></i> Áp dụng bộ lọc</button>
            <a class="btn btn-outline" href="reviews.php">Đặt lại</a>
        </form>

        <div class="review-admin-table-wrap">
            <table class="admin-table review-admin-table">
                <thead>
                    <tr>
                        <th>Sản phẩm</th>
                        <th>Khách hàng</th>
                        <th>Đánh giá</th>
                        <th>Nội dung</th>
                        <th>Ngày gửi</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reviews as $review): ?>
                    <tr>
                        <td>
                            <strong><?= e($review['product_name']) ?></strong>
                        </td>
                        <td><?= e($review['full_name']) ?></td>
                        <td class="review-admin-rating"><?= str_repeat('★', (int)$review['rating']) ?><?= str_repeat('☆', 5 - (int)$review['rating']) ?></td>
                        <td class="review-admin-comment"><?= e($review['comment'] !== '' ? $review['comment'] : 'Không có nhận xét') ?></td>
                        <td><?= e(date('d/m/Y H:i', strtotime($review['created_at']))) ?></td>
                        <td>
                            <form method="post">
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="review_id" value="<?= (int)$review['review_id'] ?>">
                                <input type="hidden" name="new_status" value="<?= $review['status'] === 'visible' ? 'hidden' : 'visible' ?>">
                                <button class="btn btn-sm <?= $review['status'] === 'visible' ? 'btn-danger' : 'btn-primary' ?>" type="submit">
                                    <?= $review['status'] === 'visible' ? 'Ẩn' : 'Hiển thị lại' ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$reviews): ?>
                    <tr><td colspan="6" class="text-center text-muted">Chưa có đánh giá phù hợp.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
        <nav class="review-admin-pagination" aria-label="Phân trang đánh giá">
            <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
                <?php $pageQuery['page'] = $pageNumber; ?>
                <a class="<?= $pageNumber === $page ? 'active' : '' ?>"
                   href="?<?= e(http_build_query($pageQuery)) ?>"><?= $pageNumber ?></a>
            <?php endfor; ?>
        </nav>
        <?php endif; ?>
    </section>
</main>

<style>
.review-admin-card { padding: 18px; }
.review-admin-filters { display: flex; flex-wrap: wrap; align-items: end; gap: 12px; margin-bottom: 18px; }
.review-admin-filters label { display: grid; gap: 6px; min-width: 150px; color: #475569; font-weight: 600; }
.review-admin-table-wrap { overflow-x: auto; }
.review-admin-table { min-width: 900px; }
.review-admin-table td { vertical-align: top; }
.review-admin-table td small { display: block; margin-top: 5px; color: #64748b; }
.review-admin-rating { color: #d99a00; white-space: nowrap; }
.review-admin-comment { max-width: 320px; white-space: pre-wrap; overflow-wrap: anywhere; }
.review-admin-status { display: block; margin-bottom: 7px; color: #475569; font-size: 12px; }
.review-admin-pagination { display: flex; flex-wrap: wrap; gap: 7px; justify-content: center; margin-top: 18px; }
.review-admin-pagination a { padding: 7px 10px; border: 1px solid #dbe3ee; border-radius: 7px; }
.review-admin-pagination a.active { border-color: #2563eb; background: #2563eb; color: #fff; }
@media (max-width: 600px) { .review-admin-card { padding: 12px; } }
</style>
</body>
</html>
