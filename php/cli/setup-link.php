<?php
// Prints a one-time link for creating the first admin login. The link works for 24 hours.
if (PHP_SAPI !== 'cli') exit;
$config = require __DIR__ . '/../src/config.php';
if (!is_dir($config['dataDir'])) mkdir($config['dataDir'], 0700, true);
$code = bin2hex(random_bytes(20));
$file = $config['dataDir'] . '/setup-code';
file_put_contents($file, hash('sha256', $code));
chmod($file, 0600);
echo ($config['siteUrl'] ?: 'http://localhost:3000') . "/admin/setup?code=$code\n";
