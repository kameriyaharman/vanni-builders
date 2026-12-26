<?php
// With PHP's test server, real files are served directly. Apache does this through .htaccess.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
    if (is_file($file) && !str_ends_with($file, '.php')) return false;
}
require __DIR__ . '/../php/src/app.php';
