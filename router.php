<?php
// Router para o servidor embutido do PHP:  php -S 127.0.0.1:3000 -t public router.php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (str_starts_with($path, '/api/')) { require __DIR__ . '/public/api.php'; return true; }
if ($path === '/lab' || $path === '/app') {
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/public' . $path . '.html');
    return true;
}
return false; // ficheiros estáticos
