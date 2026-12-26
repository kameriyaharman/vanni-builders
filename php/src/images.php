<?php
/** Re-encodes an upload as WebP. This also strips metadata such as GPS location. */
function storeImage(string $file): array
{
    $bad = fn () => json(400, ['error' => 'Ye file photo nahi hai ya kharab hai. JPG, PNG ya WebP bhejein.']);
    $info = @getimagesize($file);
    if (!$info) $bad();
    [$width, $height, $type] = $info;
    if ($width * $height > 64e6) json(400, ['error' => 'Photo bahut badi hai. 64 megapixel se chhoti photo bhejein.']);
    ini_set('memory_limit', '768M');
    $image = @imagecreatefromstring(file_get_contents($file));
    if (!$image) $bad();
    if (!imageistruecolor($image)) imagepalettetotruecolor($image);
    imagealphablending($image, false);
    $scale = min(1, 1920 / max($width, $height));
    if ($scale < 1) $image = imagescale($image, max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)), IMG_BICUBIC);
    $orientation = $type === IMAGETYPE_JPEG && function_exists('exif_read_data') ? (@exif_read_data($file)['Orientation'] ?? 1) : 1;
    if (in_array($orientation, [2, 4, 5, 7], true)) imageflip($image, $orientation === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
    $turn = [3 => 180, 5 => 90, 6 => 270, 7 => 270, 8 => 90][$orientation] ?? 0;
    if ($turn) $image = imagerotate($image, $turn, 0);
    imagesavealpha($image, true);

    $name = bin2hex(random_bytes(16)) . '.webp';
    if (!imagewebp($image, cfg('uploadDir') . "/$name", 80)) throw new RuntimeException('Photo save nahi hui');
    $url = "/uploads/$name";
    return ['id' => insert('media', ['url' => $url, 'created_at' => now()]), 'url' => $url];
}

function sendUpload(string $name): never
{
    $file = cfg('uploadDir') . "/$name";
    if (!preg_match('/^[\w-]+\.webp$/D', $name) || !is_file($file)) plain(404, 'Page nahi mila.');
    header('Content-Type: image/webp');
    header('Content-Length: ' . filesize($file));
    header('Cache-Control: public, max-age=31536000, immutable');
    readfile($file);
    exit;
}

function imageUsedIn(string $url): array
{
    $quoted = json_encode($url, JSON_OPTS);
    $places = [];
    foreach (all('SELECT name, photos FROM projects') as $p) if (str_contains($p['photos'], $quoted)) $places[] = $p['name'];
    foreach (all('SELECT title, image, banner, photos FROM services') as $s) {
        if ($s['image'] === $url || $s['banner'] === $url || str_contains($s['photos'], $quoted)) $places[] = $s['title'];
    }
    if (str_contains(one("SELECT value FROM settings WHERE key = 'content'")['value'], $quoted)) $places[] = 'Pages & banners';
    return $places;
}
function removeImage(array $item): void
{
    run('DELETE FROM media WHERE id = ?', $item['id']);
    if (str_starts_with($item['url'], '/uploads/')) @unlink(cfg('uploadDir') . '/' . basename($item['url']));
}
