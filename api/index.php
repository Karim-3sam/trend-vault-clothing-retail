<?php

// Single Vercel function entry point: maps /shop.php (etc.) to the page file in the project root.
$root = dirname(__DIR__);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$page = ltrim(rawurldecode($path), '/');
if ($page === '') {
    $page = 'index.php';
}

if (!preg_match('/^[A-Za-z0-9_-]+\.php$/', $page) || !is_file("$root/$page")) {
    http_response_code(404);
    echo 'Page not found';
    exit;
}

$script = "$root/$page";
$_SERVER['SCRIPT_FILENAME'] = $script;
$_SERVER['SCRIPT_NAME'] = "/$page";
$_SERVER['PHP_SELF'] = "/$page";

chdir($root);
require_once "$root/includes/session_handler.php";
require $script;
