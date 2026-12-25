<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Category;
use App\Models\Product;
use Throwable;

class ProductController extends Controller
{
    private Product $productModel;
    private Category $categoryModel;

    public function __construct()
    {
        $this->productModel = new Product();
        $this->categoryModel = new Category();
    }

    public function index(): void
    {
        $keyword = trim($_GET['keyword'] ?? '');
        $categoryId = filter_var($_GET['category'] ?? '', FILTER_VALIDATE_INT);
        if (!$categoryId || $categoryId < 1) {
            $categoryId = '';
        }

        $minPrice = $_GET['min_price'] ?? '';
        $maxPrice = $_GET['max_price'] ?? '';
        if ($minPrice !== '' && (!is_numeric($minPrice) || (float)$minPrice < 0)) {
            $minPrice = '';
        }
        if ($maxPrice !== '' && (!is_numeric($maxPrice) || (float)$maxPrice < 0)) {
            $maxPrice = '';
        }

        $sort = $_GET['sort'] ?? 'newest';
        $allowedSorts = ['recommended', 'newest', 'price_asc', 'price_desc', 'name_asc'];
        if (!in_array($sort, $allowedSorts, true)) {
            $sort = 'newest';
        }

        $view = $_GET['view'] ?? 'list';
        if (!in_array($view, ['list', 'grid'], true)) {
            $view = 'list';
        }

        $stockFilter = '';

        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = ($page && $page > 0) ? (int)$page : 1;

        // Giá cao nhất thực tế (sản phẩm đang bán) → giới hạn trên của thanh trượt
        $priceCeiling = 0;
        try {
            $priceCeiling = (int)ceil((float)\App\Core\Database::getConnection()->query(
                "SELECT COALESCE(MAX(p.gia_ban), 0) FROM san_pham p INNER JOIN danh_muc c ON p.ma_danh_muc = c.ma_danh_muc WHERE p.trang_thai='active' AND c.trang_thai='active'"
            )->fetchColumn());
        } catch (\Throwable $e) {
            $priceCeiling = 0;
        }

        // Chuẩn hóa khoảng giá phía server: không tin dữ liệu frontend
        if ($minPrice !== '' && $maxPrice !== '' && (float)$minPrice > (float)$maxPrice) {
            [$minPrice, $maxPrice] = [$maxPrice, $minPrice];
        }
        if ($minPrice !== '' && (float)$minPrice <= 0) {
            $minPrice = '';
        }
        if ($maxPrice !== '' && $priceCeiling > 0 && (float)$maxPrice >= $priceCeiling) {
            $maxPrice = '';
        }

        $categories = $this->categoryModel->getActiveCategories();
        $result = $this->productModel->filterAndPaginate([
            'keyword' => $keyword,
            'category_id' => $categoryId,
            'min_price' => $minPrice,
            'max_price' => $maxPrice,
            'stock' => $stockFilter,
            'sort' => $sort,
        ], $page, 12);

        $selectedCategoryName = '';
        foreach ($categories as $category) {
            if ((string)$category['category_id'] === (string)$categoryId) {
                $selectedCategoryName = $category['category_name'];
                break;
            }
        }

        $this->view('products/index', [
            'keyword' => $keyword,
            'categoryId' => $categoryId,
            'minPrice' => $minPrice,
            'maxPrice' => $maxPrice,
            'priceCeiling' => $priceCeiling,
            'sort' => $sort,
            'view' => $view,
            'stockFilter' => $stockFilter,
            'categories' => $categories,
            'didYouMean' => $result['didYouMean'],
            'isFuzzy' => $result['isFuzzy'],
            'totalProducts' => $result['totalProducts'],
            'totalPages' => $result['totalPages'],
            'page' => $result['page'],
            'products' => $result['products'],
            'selectedCategoryName' => $selectedCategoryName,
        ], null);
    }

    public function detail(): void
    {
        require __DIR__ . '/logic/product_detail.php';
        $this->view('products/detail', get_defined_vars(), null);
    }

    public function compare(): void
    {
        require __DIR__ . '/logic/compare.php';
        $this->view('products/compare', get_defined_vars(), null);
    }

    public function suggest(): void
    {
        $q = trim($_GET['q'] ?? '');
        if ($q === '' || mb_strlen($q, 'UTF-8') < 1) {
            $this->json(['items' => [], 'did_you_mean' => null, 'total' => 0]);
        }

        try {
            $result = $this->productModel->searchSuggest($q, 6);
            $this->json($result);
        } catch (Throwable $e) {
            $this->json(['items' => [], 'error' => 'Search error'], 500);
        }
    }
}
