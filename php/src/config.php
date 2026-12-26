<?php
// Settings come from <DATA_DIR>/config.php, which is outside the repository, or from the environment.
$dataDir = getenv('DATA_DIR') ?: dirname(__DIR__, 3) . '/vaani-data';
$local = is_file("$dataDir/config.php") ? require "$dataDir/config.php" : [];
$setting = fn (string $key, string $default = '') => $local[$key] ?? (getenv($key) ?: $default);
return [
    'dataDir' => $dataDir,
    'uploadDir' => "$dataDir/uploads",
    'siteUrl' => rtrim($setting('SITE_URL'), '/'),
    // Only for a server behind a proxy that sets X-Real-IP. Otherwise visitors could fake their address.
    'trustRealIp' => $setting('TRUST_REAL_IP') === '1',
    'whatsapp' => [
        'token' => $setting('WHATSAPP_TOKEN'), 'phoneId' => $setting('WHATSAPP_PHONE_ID'), 'template' => $setting('WHATSAPP_TEMPLATE'),
        'lang' => $setting('WHATSAPP_TEMPLATE_LANG', 'en'), 'version' => $setting('WHATSAPP_API_VERSION'),
        'baseUrl' => $setting('WHATSAPP_API_BASE', 'https://graph.facebook.com'),
    ],
];
