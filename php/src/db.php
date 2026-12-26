<?php
const JSON_OPTS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;

function db(): PDO
{
    static $db;
    if ($db) return $db;
    if (!is_dir(cfg('uploadDir'))) mkdir(cfg('uploadDir'), 0700, true);
    $db = new PDO('sqlite:' . cfg('dataDir') . '/vaani.db', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $db->exec('PRAGMA busy_timeout = 5000');
    $db->exec('PRAGMA foreign_keys = ON');
    if (!$db->query("SELECT 1 FROM sqlite_master WHERE name = 'hits'")->fetch()) {
        $db->exec('BEGIN IMMEDIATE');
        $db->exec(file_get_contents(__DIR__ . '/schema.sql'));
        if (!$db->query('SELECT 1 FROM settings')->fetch()) seed($db);
        $db->exec('COMMIT');
    }
    return $db;
}

/** Fills a new database with the same starting content as the Node version. */
function seed(PDO $db): void
{
    $seed = json_decode(file_get_contents(__DIR__ . '/seed.json'), true, 32, JSON_THROW_ON_ERROR);
    foreach ($seed['settings'] as $key => $value) {
        $db->prepare('INSERT INTO settings VALUES (?, ?)')->execute([$key, json_encode($value, JSON_OPTS)]);
    }
    foreach (['services', 'packages', 'projects'] as $table) {
        foreach ($seed[$table] as $row) {
            $db->prepare("INSERT INTO $table (" . implode(',', array_keys($row)) . ') VALUES (' . rtrim(str_repeat('?,', count($row)), ',') . ')')
                ->execute(array_values($row));
        }
    }
    foreach ($seed['media'] as $url) $db->prepare('INSERT INTO media (url, created_at) VALUES (?, ?)')->execute([$url, now()]);
    // Enquiry numbers start at EQ-101.
    $db->exec("INSERT INTO sqlite_sequence (name, seq) VALUES ('enquiries', 100)");
}

function run(string $sql, mixed ...$args): PDOStatement
{
    $statement = db()->prepare($sql);
    foreach ($args as $i => $arg) {
        $statement->bindValue($i + 1, $arg, is_int($arg) ? PDO::PARAM_INT : ($arg === null ? PDO::PARAM_NULL : PDO::PARAM_STR));
    }
    $statement->execute();
    return $statement;
}
function all(string $sql, mixed ...$args): array { return run($sql, ...$args)->fetchAll(); }
function one(string $sql, mixed ...$args): ?array { return run($sql, ...$args)->fetch() ?: null; }

function insert(string $table, array $row): int
{
    run("INSERT INTO $table (" . implode(',', array_keys($row)) . ') VALUES (' . rtrim(str_repeat('?,', count($row)), ',') . ')', ...array_values($row));
    return (int) db()->lastInsertId();
}
function update(string $table, int $id, array $row): void
{
    run("UPDATE $table SET " . implode(', ', array_map(fn ($c) => "$c = ?", array_keys($row))) . ' WHERE id = ?', ...[...array_values($row), $id]);
}
function transaction(callable $work): void
{
    db()->beginTransaction();
    try { $work(); db()->commit(); } catch (Throwable $e) { db()->rollBack(); throw $e; }
}

function getSetting(string $key): mixed
{
    $row = one('SELECT value FROM settings WHERE key = ?', $key);
    return $row ? json_decode($row['value'], true, 32, JSON_THROW_ON_ERROR) : null;
}
function setSetting(string $key, mixed $value): void
{
    run('INSERT INTO settings VALUES (?, ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value', $key, json_encode($value, JSON_OPTS));
}
function withPhotos(?array $row): ?array
{
    return $row ? [...$row, 'photos' => json_decode($row['photos'], true)] : null;
}
