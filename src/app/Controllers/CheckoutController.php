<?php

namespace App\Controllers;

use App\Core\Controller;

class CheckoutController extends Controller
{
    public function index(): void
    {
        require __DIR__ . '/checkout_logic.php';
        $this->view('checkout/index', get_defined_vars(), null);
    }
}
