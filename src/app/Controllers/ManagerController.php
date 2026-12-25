<?php

namespace App\Controllers;

use App\Core\Controller;

class ManagerController extends Controller
{
    public function index(): void
    {
        require __DIR__ . '/logic/manager/index.php';
        $this->view('manager/index', get_defined_vars(), null);
    }

    public function inventory(): void
    {
        require __DIR__ . '/logic/manager/inventory.php';
        $this->view('manager/inventory', get_defined_vars(), null);
    }

    public function backup(): void
    {
        require __DIR__ . '/logic/manager/backup.php';
        $this->view('manager/backup', get_defined_vars(), null);
    }
}
