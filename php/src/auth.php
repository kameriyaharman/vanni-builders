<?php
const COOKIE = 'vb_admin';
const SESSION_MS = 14 * 24 * 60 * 60 * 1000;

function ms(): int { return (int) (microtime(true) * 1000); }

function login(string $username, string $password): bool
{
    $user = one('SELECT * FROM users WHERE username = ?', $username);
    // The hash is always computed, so response time does not reveal valid usernames.
    $ok = password_verify($password, $user['password'] ?? password_hash('x', PASSWORD_DEFAULT));
    if (!$user || !$ok) return false;
    startSession($user['id']);
    return true;
}
function startSession(int $userId): void
{
    $token = bin2hex(random_bytes(32));
    run('DELETE FROM sessions WHERE expires < ?', ms());
    run('INSERT INTO sessions VALUES (?, ?, ?, ?)', hash('sha256', $token), $userId, bin2hex(random_bytes(24)), ms() + SESSION_MS);
    setcookie(COOKIE, $token, ['expires' => time() + intdiv(SESSION_MS, 1000), 'path' => '/', 'secure' => isHttps(), 'httponly' => true, 'samesite' => 'Lax']);
}
function sessionToken(): ?string
{
    $token = $_COOKIE[COOKIE] ?? '';
    return is_string($token) && preg_match('/^[a-f0-9]{64}$/D', $token) ? hash('sha256', $token) : null;
}
function currentSession(): ?array
{
    $token = sessionToken();
    return $token ? one('SELECT s.token, s.csrf, u.id AS userId, u.username FROM sessions s JOIN users u ON u.id = s.user_id
        WHERE s.token = ? AND s.expires > ?', $token, ms()) : null;
}
function logout(): void
{
    if ($token = sessionToken()) run('DELETE FROM sessions WHERE token = ?', $token);
    setcookie(COOKIE, '', ['expires' => 1, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
}
function requireCsrf(array $session): void
{
    $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['_csrf'] ?? '';
    if (!is_string($sent) || !hash_equals($session['csrf'], $sent)) plain(403, 'Form purana ho gaya. Back jaakar page refresh karein.');
}

/** One-time link that creates the first admin. cli/setup-link.php writes its code. */
function setupCodeOk(string $code): bool
{
    $file = cfg('dataDir') . '/setup-code';
    return $code !== '' && !one('SELECT 1 FROM users') && is_file($file) && filemtime($file) > time() - 86400
        && hash_equals(trim(file_get_contents($file)), hash('sha256', $code));
}

/** Limits requests per visitor to 10 in 15 minutes. */
function visitorKey(string $scope): string
{
    $ip = (cfg('trustRealIp') ? $_SERVER['HTTP_X_REAL_IP'] ?? '' : '') ?: $_SERVER['REMOTE_ADDR'];
    $raw = inet_pton($ip) ?: '';
    // One IPv6 visitor controls a whole block of addresses.
    return $scope . ':' . (strlen($raw) === 16 ? bin2hex(substr($raw, 0, 7)) : $ip);
}
function tooMany(string $scope): bool
{
    run('DELETE FROM hits WHERE at < ?', time() - 900);
    return one('SELECT COUNT(*) n FROM hits WHERE key = ?', visitorKey($scope))['n'] >= 10;
}
function countHit(string $scope): void { run('INSERT INTO hits VALUES (?, ?)', visitorKey($scope), time()); }
