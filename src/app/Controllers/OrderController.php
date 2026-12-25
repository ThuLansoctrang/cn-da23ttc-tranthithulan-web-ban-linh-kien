<?php

namespace App\Controllers;

use App\Core\Controller;

class OrderController extends Controller
{
    public function myOrders(): void
    {
        require __DIR__ . '/logic/my_orders.php';
        $this->view('account/my_orders', get_defined_vars(), null);
    }

    public function orders(): void
    {
        require __DIR__ . '/logic/orders.php';
        $this->view('account/orders', get_defined_vars(), null);
    }
}
