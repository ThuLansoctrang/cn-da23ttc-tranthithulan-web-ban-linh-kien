<?php

namespace App\Controllers;

use App\Core\Controller;

class AdminController extends Controller
{
    public function index(): void
    {
        require __DIR__ . '/logic/admin/index.php';
        $this->view('admin/index', get_defined_vars(), null);
    }

    public function categories(): void
    {
        require __DIR__ . '/logic/admin/categories.php';
        $this->view('admin/categories', get_defined_vars(), null);
    }

    public function flashSale(): void
    {
        require __DIR__ . '/logic/admin/flash_sale.php';
        $this->view('admin/flash_sale', get_defined_vars(), null);
    }

    public function orders(): void
    {
        require __DIR__ . '/logic/admin/orders.php';
        $this->view('admin/orders', get_defined_vars(), null);
    }

    public function products(): void
    {
        require __DIR__ . '/logic/admin/products.php';
        $this->view('admin/products', get_defined_vars(), null);
    }

    public function reviews(): void
    {
        require __DIR__ . '/logic/admin/reviews.php';
        $this->view('admin/reviews', get_defined_vars(), null);
    }

    public function stats(): void
    {
        require __DIR__ . '/logic/admin/stats.php';
        $this->view('admin/stats', get_defined_vars(), null);
    }

    public function support(): void
    {
        require __DIR__ . '/logic/admin/support.php';
        $this->view('admin/support', get_defined_vars(), null);
    }

    public function users(): void
    {
        require __DIR__ . '/logic/admin/users.php';
        $this->view('admin/users', get_defined_vars(), null);
    }
}
