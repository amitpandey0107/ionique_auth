<?php
/**
 * Vercel front controller.
 *
 * Vercel cannot execute .php files directly (it serves them as downloads),
 * so vercel.json routes every non-asset request here and this file runs
 * the matching page. Only the pages listed below are reachable; config.php,
 * includes/, storage/, database.sql etc. are never exposed.
 */

$pages = [
    ''                 => 'index.php',
    'index.php'        => 'index.php',
    'verify.php'       => 'verify.php',
    'set-password.php' => 'set-password.php',
    'home.php'         => 'home.php',
    'logout.php'       => 'logout.php',
    'admin'            => 'admin/index.php',
    'admin/index.php'  => 'admin/index.php',
];

$path = trim(rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'), '/');

// "/admin" must become "/admin/" so relative links (index.php, ../assets/...) resolve correctly.
if ($path === 'admin' && substr(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), -1) !== '/') {
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    header('Location: /admin/' . ($qs !== '' ? '?' . $qs : ''), true, 301);
    exit;
}

if (!isset($pages[$path])) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo '404 Not Found';
    exit;
}

$file = dirname(__DIR__) . '/' . $pages[$path];
$_SERVER['SCRIPT_FILENAME'] = $file;
$_SERVER['SCRIPT_NAME']     = '/' . $pages[$path];
$_SERVER['PHP_SELF']        = $_SERVER['SCRIPT_NAME'];

chdir(dirname($file));
require $file;
