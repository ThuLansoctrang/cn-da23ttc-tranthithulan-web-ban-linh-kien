<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use DateTimeImmutable;
use PDOException;

class HomeController extends Controller
{
    public function index(): void
    {
        $bannerModel = new Banner();
        $categoryModel = new Category();
        $settingModel = new Setting();
        $productModel = new Product();

        $bannerList = $bannerModel->getActiveBanners();
        $categories = $categoryModel->getActiveCategories();

        $flashSaleEnabled = $settingModel->getValue('flash_sale_enabled') === '1';
        $saleProducts = [];
        if ($flashSaleEnabled) {
            try {
                $saleProducts = $productModel->getFlashSaleProducts(8);
            } catch (PDOException $e) {
                error_log('Unable to load Flash Sale products: ' . $e->getMessage());
            }
        }

        $flashSaleEndTimestamp = null;
        $flashSaleEndAt = $settingModel->getValue('flash_sale_end_at', getenv('FLASH_SALE_END_AT') ?: '');
        if ($flashSaleEndAt !== null && $flashSaleEndAt !== '') {
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:sP', $flashSaleEndAt);
            if ($parsed && $parsed->format('Y-m-d\TH:i:sP') === $flashSaleEndAt) {
                $flashSaleEndTimestamp = $parsed->getTimestamp();
            } else {
                error_log('FLASH_SALE_END_AT must use ISO 8601 format, for example 2026-12-31T23:59:59+07:00');
            }
        }

        $products = $productModel->getLatestProducts(8);

        $this->view('home/index', [
            'bannerList' => $bannerList,
            'categories' => $categories,
            'flashSaleEnabled' => $flashSaleEnabled,
            'saleProducts' => $saleProducts,
            'flashSaleEndTimestamp' => $flashSaleEndTimestamp,
            'products' => $products,
        ], null);
    }
}
