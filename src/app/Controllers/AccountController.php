<?php

namespace App\Controllers;

use App\Core\Controller;

class AccountController extends Controller
{
    public function index(): void
    {
        require __DIR__ . '/logic/account.php';
        $this->view('account/account', get_defined_vars(), null);
    }

    public function addresses(): void
    {
        require __DIR__ . '/logic/addresses.php';
        $this->view('account/addresses', get_defined_vars(), null);
    }
}
