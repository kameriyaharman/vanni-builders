<?php
declare(strict_types=1);

function cfg(string $key): mixed
{
    static $config;
    $config ??= require __DIR__ . '/config.php';
    return $config[$key];
}
foreach (['util', 'db', 'calculator', 'auth', 'images', 'enquiries'] as $file) require __DIR__ . "/$file.php";

function isHttps(): bool { return ($_SERVER['HTTPS'] ?? 'off') !== 'off' && ($_SERVER['HTTPS'] ?? '') !== ''; }
function plain(int $status, string $message): never
{
    if (isset($_SERVER['HTTP_X_CSRF_TOKEN'])) json($status, ['error' => $message]);
    http_response_code($status);
    header('Content-Type: text/plain; charset=utf-8');
    exit($message);
}
function json(int $status, array $data): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode($data, JSON_OPTS));
}
function redirect(string $to, int $status = 302): never { header("Location: $to", true, $status); exit; }

/** Shows a template. $shared holds what every page of the section needs. */
function render(string $view, array $vars = [], int $status = 200): never
{
    global $shared;
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    extract(['v' => assetVersion(), ...($shared ?? []), ...$vars]);
    require dirname(__DIR__) . "/views/$view.php";
    exit;
}
function assetVersion(): string
{
    $data = '';
    foreach (['css', 'js'] as $dir) foreach (glob(dirname(__DIR__, 2) . "/public/$dir/*") as $file) $data .= file_get_contents($file);
    return substr(hash('sha256', $data), 0, 10);
}

ini_set('display_errors', '0');
set_error_handler(function (int $level, string $message, string $file, int $line) {
    if (error_reporting() & $level) throw new ErrorException($message, 0, $level, $file, $line);
    return false;
});
set_exception_handler(function (Throwable $e) {
    error_log((string) $e);
    if (!headers_sent()) plain(500, isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? 'Server me dikkat aayi. Dobara try karein.' : 'Server me dikkat aayi. Thodi der me dobara try karein.');
});

header_remove('X-Powered-By');
header("Content-Security-Policy: default-src 'self';base-uri 'self';font-src 'self' https: data:;form-action 'self';frame-ancestors 'self';img-src 'self' data: blob:;frame-src https://www.google.com https://maps.google.com;object-src 'none';script-src 'self';script-src-attr 'none';style-src 'self' https: 'unsafe-inline'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: no-referrer');

$method = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
$route = '/' . trim($path, '/');
if (!in_array($method, ['GET', 'POST'], true)) plain(405, 'Request sahi nahi hai.');

if ($route === '/healthz') { run('SELECT 1'); plain(200, 'ok'); }
if (str_starts_with($route, '/uploads/')) sendUpload(substr($route, 9));
require __DIR__ . ($route === '/admin' || str_starts_with($route, '/admin/') ? '/admin.php' : '/public.php');
