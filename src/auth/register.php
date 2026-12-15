<?php
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $_GET["mode"] = "register";
    require __DIR__ . "/login.php";
    exit;
}

header("Location: login.php?mode=register");
exit;
