<!DOCTYPE html>

<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Quản lý sản phẩm — Admin</title>

    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">

    <link href="<?= app_url('assets/css/admin.css') ?>" rel="stylesheet">
    <link href="<?= app_url('assets/css/sidebar-glass.css') ?>" rel="stylesheet">

    <style>
    /* Modern product admin UI */
    .admin-container{width:min(1500px,calc(100% - 40px));margin:0 auto;padding:30px 0 50px;color:#172033}
    .admin-container .page-header{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:22px}
    .admin-container .page-title{margin:0;color:#172033;font-size:28px;font-weight:800;letter-spacing:-.5px}
    .admin-container .btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:38px;padding:9px 14px;border-radius:9px;font-size:13px;font-weight:700;text-decoration:none;cursor:pointer;transition:all .2s}
    .admin-container .btn-primary{color:#fff;background:#2563eb;border:1px solid #2563eb;box-shadow:0 3px 8px #2563eb26}
    .admin-container .btn-primary:hover{background:#1d4ed8;transform:translateY(-1px)}
    .admin-container .btn-outline{color:#2563eb;background:#fff;border:1px solid #d5dfed}
    .admin-container .btn-outline:hover{background:#eff6ff;border-color:#2563eb}
    .admin-container .btn-danger{color:#fff;background:#ef4444;border:1px solid #ef4444}
    .admin-container .btn-danger:hover{background:#dc2626}
    .admin-container .btn-sm{min-width:36px;min-height:36px;padding:7px 10px}
    .admin-container .filter-bar{display:flex;align-items:center;flex-wrap:wrap;gap:12px;padding:15px;margin-bottom:18px;background:#fff;border:1px solid #e2e8f0;border-radius:13px;box-shadow:0 3px 12px #0f172a09}
    .admin-container .filter-bar input[type=text],.admin-container .filter-bar select{height:42px;min-width:180px;padding:0 13px;color:#334155;background:#fff;border:1px solid #dbe3ef;border-radius:9px;outline:none;font-family:inherit;font-size:13px;transition:border-color .2s,box-shadow .2s}
    .admin-container .filter-bar input[type=text]{width:260px}
    .admin-container .filter-bar input:focus,.admin-container .filter-bar select:focus{border-color:#3b82f6;box-shadow:0 0 0 3px #3b82f61f}
    .admin-container .filter-bar label{display:inline-flex;align-items:center;gap:7px;color:#475569;font-size:13px;font-weight:600;cursor:pointer}
    .admin-container .filter-bar input[type=checkbox]{width:17px;height:17px;accent-color:#2563eb;cursor:pointer}
    .admin-container .admin-card{overflow:hidden;background:#fff;border:1px solid #e2e8f0;border-radius:14px;box-shadow:0 4px 16px #0f172a0b}
    .admin-container .admin-table{width:100%;border-collapse:separate;border-spacing:0}
    .admin-container .admin-table thead th{padding:16px 15px;color:#64748b;background:#f8fafc;border-bottom:1px solid #e2e8f0;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.45px;text-align:left;white-space:nowrap}
    .admin-container .admin-table tbody td{padding:9px 15px;color:#334155;border-bottom:1px solid #edf1f6;font-size:13px;vertical-align:middle}
    .admin-container .admin-table tbody tr{transition:background .18s}
    .admin-container .admin-table tbody tr:hover{background:#f8fbff}
    .admin-container .admin-table tbody tr:last-child td{border-bottom:0}
    .admin-container .admin-table td.text-muted{color:#94a3b8;font-weight:600}
    .admin-container .admin-table td.fw-600{min-width:220px;color:#172033;font-size:13px;font-weight:700;line-height:1.5}
    .admin-container .admin-table td.text-blue{color:#2563eb;font-size:14px;font-weight:800;white-space:nowrap}
    .admin-container .admin-table tbody td img{display:block;width:68px!important;height:68px!important;padding:5px;object-fit:contain;background:#fff;border:1px solid #e2e8f0;border-radius:11px!important;transition:transform .2s,box-shadow .2s}
    .admin-container .admin-table tbody tr:hover td img{transform:scale(1.04);box-shadow:0 4px 12px #0f172a14}
    .admin-container .product-image-fallback{width:68px;height:68px;display:grid;place-items:center;color:#94a3b8;background:#f1f5f9;border:1px dashed #cbd5e1;border-radius:11px;font-size:20px}
    .admin-container .admin-table .badge{display:inline-flex;align-items:center;justify-content:center;min-width:38px;padding:5px 11px;border-radius:20px;font-size:11px;font-weight:800;white-space:nowrap}
    .admin-container .admin-table .status-completed{color:#047857;background:#d1fae5}
    .admin-container .admin-table .status-pending{color:#b45309;background:#fef3c7}
    .admin-container .admin-table .status-cancelled{color:#dc2626;background:#fee2e2}
    .admin-container .admin-table td>div{display:flex;align-items:center;gap:7px!important;flex-wrap:nowrap!important}
    .admin-container .admin-table td .btn{width:36px;min-width:36px;height:36px;min-height:36px;padding:0;border-radius:9px}
    .admin-container .admin-table td .btn i{font-size:13px}
    .admin-container .pagination{display:flex;justify-content:center;align-items:center;gap:8px;margin-top:22px}
    .admin-container .pagination a{display:grid;place-items:center;min-width:38px;height:38px;padding:0 10px;color:#475569;background:#fff;border:1px solid #dbe3ef;border-radius:9px;text-decoration:none;font-size:13px;font-weight:700;transition:all .2s}
    .admin-container .pagination a:hover,.admin-container .pagination a.active{color:#fff;background:#2563eb;border-color:#2563eb}
    .admin-container .alert{padding:13px 16px;margin-bottom:18px;border-radius:10px;font-size:13px;font-weight:600}
    @media(max-width:900px){.admin-container{width:calc(100% - 28px);padding-top:22px}.admin-container .filter-bar{align-items:stretch}.admin-container .filter-bar input[type=text],.admin-container .filter-bar select{width:100%;min-width:0}.admin-container .admin-card{overflow-x:auto}.admin-container .admin-table{min-width:850px}}
    @media(max-width:600px){.admin-container .page-header{align-items:flex-start;flex-direction:column}.admin-container .page-title{font-size:23px}}
    </style>

</head>

<body class="admin-body">

<?php $pageHeading = ($_SESSION['role'] ?? '') === 'manager' ? 'Quản lý sản phẩm' : 'Sản phẩm'; include dirname(__DIR__, 3) . '/admin/includes/sidebar.php'; ?>



<div class="admin-container">



<?php if ($msg): ?>

    <div class="alert alert-<?= $msgType ?>"><?= e($msg) ?></div>

<?php endif; ?>



<?php if ($action === 'list'): ?>

<!-- ════════════════════════════════════════

     DANH SÁCH SẢN PHẨM

════════════════════════════════════════ -->

<div class="page-header">

    <h1 class="page-title">Sản phẩm</h1>

    <a href="?action=edit" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Thêm sản phẩm</a>

</div>



<form method="GET" class="filter-bar">

    <input type="hidden" name="action" value="list">

    <input type="text" name="q" placeholder="Tìm sản phẩm..." value="<?= e($_GET['q'] ?? '') ?>">

    <select name="cat">

        <option value="">Tất cả danh mục</option>

        <?php foreach ($categories as $cat): ?>

        <option value="<?= $cat['category_id'] ?>" <?= ((int)($_GET['cat'] ?? 0) === (int)$cat['category_id']) ? 'selected' : '' ?>>

            <?= e($cat['category_name']) ?>

        </option>

        <?php endforeach; ?>

    </select>

    <?php $sortVal = $_GET['sort'] ?? 'qty_asc'; ?>
    <select name="sort" class="form-control" style="width:auto;min-width:170px;">
        <option value="qty_asc" <?= $sortVal === 'qty_asc' ? 'selected' : '' ?>>Số lượng: Ít → Nhiều</option>
        <option value="qty_desc" <?= $sortVal === 'qty_desc' ? 'selected' : '' ?>>Số lượng: Nhiều → Ít</option>
        <option value="price_asc" <?= $sortVal === 'price_asc' ? 'selected' : '' ?>>Giá: Thấp → Cao</option>
        <option value="price_desc" <?= $sortVal === 'price_desc' ? 'selected' : '' ?>>Giá: Cao → Thấp</option>
        <option value="newest" <?= $sortVal === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
    </select>

    <button type="submit" class="btn btn-primary btn-sm">Lọc</button>

    <a href="?action=list" class="btn btn-outline btn-sm">Xóa lọc</a>

</form>



<div class="admin-card">

<table class="admin-table">

    <thead>

        <tr>

            <th width="50">ID</th>

            <th width="60">Ảnh</th>

            <th>Tên sản phẩm</th>

            <th>Danh mục</th>

            <th>Giá</th>

            <th>Số lượng</th>

            <th>Trạng thái</th>

            <th width="140">Thao tác</th>

        </tr>

    </thead>

    <tbody>

    <?php foreach ($products as $p): ?>

    <tr>

        <td class="text-muted"><?= $p['product_id'] ?></td>

        <td>

            <?php if (!empty($p['thumb'])): ?>
                <?php
                    $thumbPath = str_replace('\\', '/', trim($p['thumb']));
                    if (strpos($thumbPath, 'uploads/') === 0) {
                        $thumbUrl = app_url($thumbPath);
                    } else {
                        $thumbUrl = app_url('uploads/products/' . basename($thumbPath));
                    }
                ?>
                <img src="<?= e($thumbUrl) ?>" alt="<?= e($p['product_name']) ?>"
                     onerror="this.style.display='none'; this.nextElementSibling.style.display='grid';">
                <div class="product-image-fallback" style="display:none;"><i class="fa-regular fa-image"></i></div>
            <?php else: ?>
                <div class="product-image-fallback"><i class="fa-regular fa-image"></i></div>
            <?php endif; ?>

        </td>

        <td class="fw-600"><?= e($p['product_name']) ?></td>

        <td class="text-muted"><?= e($p['category_name'] ?? '—') ?></td>

        <td class="text-blue fw-700"><?= formatPrice($p['price']) ?></td>

        <td>

            <span class="badge <?= $p['quantity'] <= 0 ? 'status-cancelled' : ($p['quantity'] <= 5 ? 'status-pending' : 'status-completed') ?>">

                <?= (int)$p['quantity'] ?>

            </span>

        </td>

        <td>

            <span class="badge <?= $p['status'] === 'active' ? 'status-completed' : 'status-cancelled' ?>">

                <?= $p['status'] === 'active' ? 'Đang bán' : 'Ẩn' ?>

            </span>

        </td>

        <td>

            <div style="display:flex;gap:6px;flex-wrap:wrap;">

                <a href="?action=edit&id=<?= $p['product_id'] ?>" class="btn btn-outline btn-sm" title="Sửa">

                    <i class="fa-solid fa-pen"></i>

                </a>

                <a href="?action=images&id=<?= $p['product_id'] ?>" class="btn btn-outline btn-sm" title="Ảnh">

                    <i class="fa-regular fa-image"></i>

                </a>

                <form method="POST" style="display:inline;" data-confirm="Xóa sản phẩm này?">

                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

                    <input type="hidden" name="delete_id" value="<?= $p['product_id'] ?>">

                    <button type="submit" class="btn btn-danger btn-sm" title="Xóa">

                        <i class="fa-solid fa-trash"></i>

                    </button>

                </form>

            </div>

        </td>

    </tr>

    <?php endforeach; ?>

    <?php if (!$products): ?>

    <tr><td colspan="8" class="text-center text-muted" style="padding:30px;">Không có sản phẩm nào.</td></tr>

    <?php endif; ?>

    </tbody>

</table>

</div>



<!-- Phân trang -->

<?php if ($totalPages > 1): ?>

<div class="pagination">

    <?php

    $qs = http_build_query(array_filter(['q'=>$_GET['q']??'','cat'=>$_GET['cat']??'','action'=>'list']));

    for ($i = 1; $i <= $totalPages; $i++): ?>

    <a href="?<?= $qs ?>&page=<?= $i ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>

    <?php endfor; ?>

</div>

<?php endif; ?>





<?php elseif ($action === 'edit'): ?>

<!-- ════════════════════════════════════════

     THÊM / SỬA SẢN PHẨM

════════════════════════════════════════ -->

<div class="page-header" style="justify-content:center;text-align:center;position:relative;">

    <h1 class="page-title"><?= $editProduct ? 'Sửa sản phẩm' : 'Thêm sản phẩm' ?></h1>

    <a href="?action=list" class="btn-back" style="position:absolute;right:0;"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>

</div>



<div class="admin-card" style="max-width:700px;margin-left:auto;margin-right:auto;">

<form method="POST" enctype="multipart/form-data" class="admin-form">

    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

    <input type="hidden" name="save_product" value="1">

    <input type="hidden" name="product_id" value="<?= (int)($editProduct['product_id'] ?? 0) ?>">



    <div class="form-row">

        <div class="form-group">

            <label class="form-label">Tên sản phẩm *</label>

            <input type="text" name="product_name" class="form-control"

                   value="<?= e($editProduct['product_name'] ?? '') ?>" required maxlength="200">

        </div>

        <div class="form-group">

            <label class="form-label">Danh mục *</label>

            <select name="category_id" class="form-control" required>

                <option value="">-- Chọn danh mục --</option>

                <?php foreach ($categories as $cat): ?>

                <option value="<?= $cat['category_id'] ?>"

                    <?= (int)($editProduct['category_id'] ?? 0) === (int)$cat['category_id'] ? 'selected' : '' ?>>

                    <?= e($cat['category_name']) ?>

                </option>

                <?php endforeach; ?>

            </select>

        </div>

    </div>



    <div class="form-row">

        <div class="form-group">

            <label class="form-label">Giá (đ) *</label>

            <input type="number" name="price" class="form-control" min="0" step="1000"

                   value="<?= htmlspecialchars($editProduct['price'] ?? '0') ?>" required>

        </div>

        <div class="form-group">

            <label class="form-label">Số lượng *</label>

            <input type="number" name="quantity" class="form-control" min="0"

                   value="<?= (int)($editProduct['quantity'] ?? 0) ?>" required>

        </div>

    </div>



    <div class="form-group">
        <label class="form-label">Hình ảnh sản phẩm (JPG, PNG, WEBP)</label>
        <input type="file" name="product_image" class="form-control" accept="image/jpeg,image/png,image/webp">
    </div>

    <div class="form-group">

        <label class="form-label">Mô tả sản phẩm</label>

        <textarea name="description" class="form-control" rows="5"><?= e($editProduct['description'] ?? '') ?></textarea>

    </div>



    <div class="form-group">

        <label class="form-label">Trạng thái</label>

        <select name="status" class="form-control">

            <option value="active"   <?= ($editProduct['status'] ?? 'active') === 'active'   ? 'selected' : '' ?>>Đang bán</option>

            <option value="inactive" <?= ($editProduct['status'] ?? '')        === 'inactive' ? 'selected' : '' ?>>Ẩn</option>

        </select>

    </div>



    <div style="display:flex;gap:12px;margin-top:8px;">

        <button type="submit" class="btn btn-primary">

            <i class="fa-solid fa-floppy-disk"></i>

            <?= $editProduct ? 'Cập nhật' : 'Thêm sản phẩm' ?>

        </button>

        <?php if ($editProduct): ?>

        <a href="?action=images&id=<?= $editProduct['product_id'] ?>" class="btn btn-outline">

            <i class="fa-regular fa-image"></i> Quản lý ảnh

        </a>

        <?php endif; ?>

        <a href="?action=list" class="btn btn-outline">Hủy</a>

    </div>

</form>

</div>





<?php elseif ($action === 'images' && $editProduct): ?>

<!-- ════════════════════════════════════════

     QUẢN LÝ ẢNH SẢN PHẨM

════════════════════════════════════════ -->

<div class="page-header">

    <h1 class="page-title">Ảnh — <?= e($editProduct['product_name']) ?></h1>

    <a href="?action=edit&id=<?= $editId ?>" class="btn btn-outline"><i class="fa-solid fa-pen"></i> Sửa thông tin</a>

</div>



<!-- Upload ảnh mới -->

<div class="admin-card" style="max-width:500px;margin-bottom:24px;">

    <div class="admin-card-header">Tải ảnh lên</div>

    <form method="POST" enctype="multipart/form-data" class="admin-form">

        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

        <input type="hidden" name="upload_image" value="1">

        <input type="hidden" name="product_id" value="<?= $editId ?>">

        <div class="form-group">

            <label class="form-label">Chọn ảnh (JPG, PNG, WEBP — tối đa 3MB)</label>

            <input type="file" name="image" class="form-control" accept="image/*" required>

        </div>

        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-upload"></i> Tải lên</button>

    </form>

</div>



<!-- Danh sách ảnh -->

<div class="image-grid">

    <?php foreach ($productImages as $img): ?>

    <div class="image-item <?= $img['is_primary'] ? 'primary' : '' ?>">

        <img src="<?= e(app_url($img['image_url'])) ?>" alt="">

        <?php if ($img['is_primary']): ?>

            <span class="image-badge">Ảnh đại diện</span>

        <?php endif; ?>

        <div class="image-actions">

            <?php if (!$img['is_primary']): ?>

            <form method="POST" style="display:inline;">

                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

                <input type="hidden" name="set_primary_image_id" value="<?= $img['image_id'] ?>">

                <input type="hidden" name="product_id" value="<?= $editId ?>">

                <button type="submit" class="btn btn-outline btn-sm" title="Đặt làm ảnh đại diện">

                    <i class="fa-regular fa-star"></i>

                </button>

            </form>

            <?php endif; ?>

            <form method="POST" style="display:inline;" data-confirm="Xóa ảnh này?">

                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

                <input type="hidden" name="delete_image_id" value="<?= $img['image_id'] ?>">

                <button type="submit" class="btn btn-danger btn-sm"><i class="fa-solid fa-trash"></i></button>

            </form>

        </div>

    </div>

    <?php endforeach; ?>

    <?php if (!$productImages): ?>

    <p class="text-muted">Sản phẩm chưa có ảnh nào. Hãy tải ảnh lên.</p>

    <?php endif; ?>

</div>



<?php endif; ?>



</div><!-- /.admin-container -->

</body>

</html>
