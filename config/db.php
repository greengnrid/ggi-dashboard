<?php
declare(strict_types=1);

// Muat .env / .env.local jika tersedia (untuk pengembangan lokal).
foreach ([__DIR__ . '/../.env.local', __DIR__ . '/../.env'] as $envFile) {
    if (!is_file($envFile)) {
        continue;
    }
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }
        [$k, $v] = array_map('trim', explode('=', $line, 2));
        $v = trim($v, "\"'");
        if ($k !== '' && getenv($k) === false) {
            putenv("{$k}={$v}");
            $_ENV[$k] = $v;
        }
    }
}

// Baca & bersihkan flash cookie sebelum output HTML dimulai (kompatibel Vercel serverless).
$GLOBALS['_ggi_flash'] = [];
if (PHP_SAPI !== 'cli' && !empty($_COOKIE['ggi_flash'])) {
    $decodedFlash = json_decode((string) $_COOKIE['ggi_flash'], true);
    if (is_array($decodedFlash)) {
        $GLOBALS['_ggi_flash'] = $decodedFlash;
    }
    if (!headers_sent()) {
        setcookie('ggi_flash', '', [
            'expires' => time() - 3600,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}

// Kredensial fallback MySQL/MariaDB lokal (XAMPP/Laragon) jika DATABASE_URL tidak diset.
const DB_HOST = '127.0.0.1';
const DB_NAME = 'ggi_sdm';
const DB_USER = 'root';
const DB_PASS = '';
const DB_CHARSET = 'utf8mb4';

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    $databaseUrl = getenv('DATABASE_URL') ?: ($_ENV['DATABASE_URL'] ?? '');
    if ($databaseUrl !== '' && preg_match('#^postgres(?:ql)?://#i', $databaseUrl)) {
        $parts = parse_url($databaseUrl);
        $host = $parts['host'] ?? '127.0.0.1';
        $port = $parts['port'] ?? 5432;
        $dbname = ltrim((string) ($parts['path'] ?? '/postgres'), '/');
        $user = isset($parts['user']) ? rawurldecode($parts['user']) : 'postgres';
        $pass = isset($parts['pass']) ? rawurldecode($parts['pass']) : '';
        parse_str((string) ($parts['query'] ?? ''), $query);
        $sslmode = $query['sslmode'] ?? 'require';

        $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s;sslmode=%s', $host, $port, $dbname, $sslmode);
        $pgOptions = $options;
        $pgOptions[PDO::ATTR_EMULATE_PREPARES] = true; // Wajib untuk Supavisor Transaction Pooler (port 6543).
        $pdo = new PDO($dsn, $user, $pass, $pgOptions);
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    return $pdo;
}

function flash_set(string $type, string $message): void
{
    $GLOBALS['_ggi_flash'][$type][] = $message;
    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        setcookie('ggi_flash', json_encode($GLOBALS['_ggi_flash'], JSON_UNESCAPED_UNICODE), [
            'expires' => time() + 60,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}

function flash_pop(string $type = ''): array
{
    if ($type !== '') {
        $items = $GLOBALS['_ggi_flash'][$type] ?? [];
        unset($GLOBALS['_ggi_flash'][$type]);
    } else {
        $items = $GLOBALS['_ggi_flash'] ?? [];
        $GLOBALS['_ggi_flash'] = [];
    }
    return array_values(array_filter($items));
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function current_url(): string
{
    return strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
}

function base_url(string $path = ''): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
    if (preg_match('#^(.*?)/(?:pengurus|divisi|gg_daerah|persebaran|org_chart|kpi|tugas)/[^/]+$#', $script, $matches)) {
        $base = $matches[1];
    } else {
        $base = rtrim(str_replace('\\', '/', dirname($script)), '/.');
    }
    return $base . '/' . ltrim($path, '/');
}

function query_param(string $key, string $default = ''): string
{
    return trim((string) ($_GET[$key] ?? $default));
}

function post_param(string $key, string $default = ''): string
{
    return trim((string) ($_POST[$key] ?? $default));
}

function division_levels(): array
{
    return ['President Director', 'Department', 'General Manager', 'Section'];
}

function division_parent_level(string $level): ?string
{
    $map = [
        'President Director' => null,
        'Department' => 'President Director',
        'General Manager' => 'Department',
        'Section' => 'General Manager',
    ];
    return $map[$level] ?? null;
}

function next_division_id(PDO $pdo, ?string $parentId): string
{
    if ($parentId === null || $parentId === '') {
        $ids = $pdo->query('SELECT id_divisi FROM Divisi WHERE id_induk IS NULL')->fetchAll(PDO::FETCH_COLUMN);
        $max = 0;
        foreach ($ids as $id) {
            if (ctype_digit((string) $id)) {
                $max = max($max, (int) $id);
            }
        }
        return (string) ($max + 1);
    }

    $stmt = $pdo->prepare('SELECT id_divisi FROM Divisi WHERE id_induk = ?');
    $stmt->execute([$parentId]);
    $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $max = 0;
    $prefix = $parentId . '.';
    foreach ($ids as $id) {
        $id = (string) $id;
        if (strpos($id, $prefix) === 0) {
            $tail = substr($id, strlen($prefix));
            if (ctype_digit($tail)) {
                $max = max($max, (int) $tail);
            }
        }
    }
    return $prefix . ($max + 1);
}

function sort_divisions_hierarchy(array &$divisions): void
{
    usort($divisions, static fn(array $a, array $b): int => strnatcmp((string) $a['id_divisi'], (string) $b['id_divisi']));
}

function division_roles_map(): array
{
    return [
        'President Director' => ['President'],
        'Department' => ['Director'],
        'General Manager' => ['General Manager', 'Deputy General Manager', 'Advisor'],
        'Section' => ['Manager', 'Deputy Manager', 'Staff'],
    ];
}

function next_pengurus_id(PDO $pdo, string $category, int $year): string
{
    $prefix = ($category === 'Pusat' ? 'P' : 'D') . '-' . $year . '-';
    $stmt = $pdo->prepare('SELECT id_pengurus FROM Pengurus WHERE id_pengurus LIKE ?');
    $stmt->execute([$prefix . '%']);
    $max = 0;
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $id) {
        $tail = substr((string) $id, strlen($prefix));
        if (ctype_digit($tail)) {
            $max = max($max, (int) $tail);
        }
    }
    return $prefix . str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT);
}

function wilayah_indonesia(): array
{
    static $data = null;
    if ($data === null) {
        $path = __DIR__ . '/../assets/data/wilayah-indonesia.json';
        $raw = is_file($path) ? file_get_contents($path) : '{}';
        $decoded = json_decode((string) $raw, true);
        $data = is_array($decoded) ? $decoded : [];
    }
    return $data;
}

function ggdaerah_levels(): array
{
    return [
        'Provinsi' => 'PROV',
        'Kabupaten/Kota' => 'KAB',
        'Sekolah' => 'SEK',
    ];
}

function next_ggdaerah_id(PDO $pdo, string $tingkat): string
{
    $levels = ggdaerah_levels();
    $code = $levels[$tingkat] ?? 'KAB';
    $prefix = 'GGD-' . $code . '-';
    $stmt = $pdo->prepare('SELECT id_ggdaerah FROM GG_Daerah WHERE id_ggdaerah LIKE ?');
    $stmt->execute([$prefix . '%']);
    $max = 0;
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $id) {
        $tail = substr((string) $id, strlen($prefix));
        if (ctype_digit($tail)) {
            $max = max($max, (int) $tail);
        }
    }
    return $prefix . str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT);
}

function resolve_auto_manager(PDO $pdo, string $idDivisi, string $jabatan, string $excludeId = ''): ?string
{
    $divStmt = $pdo->prepare('SELECT tingkatan, id_induk FROM Divisi WHERE id_divisi = ?');
    $divStmt->execute([$idDivisi]);
    $div = $divStmt->fetch();
    if (!$div) {
        return null;
    }

    $tingkatan = $div['tingkatan'];
    $parentId = $div['id_induk'] ?: null;
    $targetDivId = null;
    $targetRole = null;

    if ($tingkatan === 'Section') {
        if ($jabatan === 'Manager') {
            $targetDivId = $parentId;
            $targetRole = 'General Manager';
        } else {
            $targetDivId = $idDivisi;
            $targetRole = 'Manager';
        }
    } elseif ($tingkatan === 'General Manager') {
        if ($jabatan === 'General Manager') {
            $targetDivId = $parentId;
            $targetRole = 'Director';
        } else {
            $targetDivId = $idDivisi;
            $targetRole = 'General Manager';
        }
    } elseif ($tingkatan === 'Department' && $jabatan === 'Director') {
        $targetDivId = $parentId;
        $targetRole = 'President';
    }

    if (!$targetDivId || !$targetRole) {
        return null;
    }

    $stmt = $pdo->prepare(
        "SELECT p.id_pengurus
         FROM Pengurus p
         JOIN Pengurus_Pusat pp ON pp.id_pengurus = p.id_pengurus
         WHERE p.kategori = 'Pusat' AND p.status_aktif = 'Aktif'
           AND p.id_divisi = ? AND pp.jabatan = ? AND p.id_pengurus <> ?
         UNION ALL
         SELECT p.id_pengurus
         FROM Pengurus_Pusat_Jabatan ppj
         JOIN Pengurus p ON p.id_pengurus = ppj.id_pengurus
         WHERE p.kategori = 'Pusat' AND p.status_aktif = 'Aktif'
           AND ppj.id_divisi = ? AND ppj.jabatan = ? AND ppj.id_pengurus <> ?
         LIMIT 1"
    );
    $stmt->execute([$targetDivId, $targetRole, $excludeId, $targetDivId, $targetRole, $excludeId]);
    $found = $stmt->fetchColumn();
    return $found !== false ? (string)$found : null;
}
