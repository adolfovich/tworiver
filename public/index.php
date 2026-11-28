<?php
// The only executable HTTP entry point.
define('SNT_ROOT', dirname(__DIR__));
chdir(SNT_ROOT);
$path = rawurldecode(explode('?', $_SERVER['REQUEST_URI'] ?? '/', 2)[0]);
if (strpos($path, "\0") !== false || strpos($path, '\\') !== false || preg_match('~(?:^|/)\.{1,2}(?:/|$)~', $path)) {
    http_response_code(400); exit('Bad request');
}
// Keep internal URLs inaccessible even when the old document root is used.
if (preg_match('~(?:^|/)\.|^/(?:classes|tpl|core|backups|temp|sql|docs|tests|uploads|storage|config|bin|app|database|assets|legacy)(?:/|$)|^/(?:bootstrap|_conf(?:_test)?|_secrets\.(?:local|example))\.php$|^/composer\.(?:json|lock)$|^/pages/(?:main/|controller\.php$|cab/(?!ajax/|forms/index\.php$))|^/pages/(?:cab/)?ajax/connect\.php$~i', $path)) {
    http_response_code(403); exit('Forbidden');
}
// Accept the historical trailing slash on page URLs, without redirecting POST.
if ($path !== '/' && substr($path, -1) === '/' && strpos($path, '.php') === false) $path = rtrim($path, '/');
$routes = require SNT_ROOT . '/config/routes.php';
$route = $routes[$path] ?? null;
if ($route === null) { http_response_code(404); exit('Not found'); }
define('SNT_ENTRY_FILE', SNT_ROOT . '/' . $route['file']);
define('SNT_ROUTE_ACCESS', $route['access']);
require SNT_ENTRY_FILE;
