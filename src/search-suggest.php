<?php
require_once __DIR__ . '/app/Core/autoload.php';

(new \App\Controllers\ProductController())->suggest();
