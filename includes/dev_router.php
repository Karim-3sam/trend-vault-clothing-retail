<?php

// Local-only router for `php -S` that mirrors the vercel.json routes:
//   php -S 0.0.0.0:8000 -t . includes/dev_router.php
$root = dirname(__DIR__);
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if (preg_match('#^/(includes|database|api)(/|$)#', $path)) {
    http_response_code(404);
    echo 'Not found';
    return true;
}

if ($path !== '/' && !str_ends_with($path, '.php')) {
    return false;
}

require "$root/api/index.php";
return true;
