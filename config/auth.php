<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

function auth_secret(): string
{
    $raw = getenv('AUTH_SECRET') ?: getenv('DATABASE_URL') ?: 'ggi-local-dev-secret-2026';
    return hash('sha256', $raw . '|ggi_auth_v1');
}

function auth_base64url_encode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function auth_base64url_decode(string $data): string
{
    $pad = strlen($data) % 4;
    if ($pad > 0) {
        $data .= str_repeat('=', 4 - $pad);
    }
    return (string) base64_decode(strtr($data, '-_', '+/'), true);
}

function auth_set_cookie(int $idUser, int $ttlSeconds = 604800): void
{
    $payload = auth_base64url_encode((string) json_encode([
        'uid' => $idUser,
        'exp' => time() + $ttlSeconds,
    ]));
    $sig = hash_hmac('sha256', $payload, auth_secret());
    $token = $payload . '.' . $sig;
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        setcookie('ggi_auth', $token, [
            'expires' => time() + $ttlSeconds,
            'path' => '/',
            'httponly' => true,
            'secure' => $isHttps,
            'samesite' => 'Lax',
        ]);
    }
}

function auth_clear_cookie(): void
{
    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        setcookie('ggi_auth', '', [
            'expires' => time() - 3600,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}

function current_user(): ?array
{
    static $resolved = false;
    static $cachedUser = null;
    if ($resolved) {
        return $cachedUser;
    }
    $resolved = true;

    $rawCookie = (string) ($_COOKIE['ggi_auth'] ?? '');
    if ($rawCookie === '' || strpos($rawCookie, '.') === false) {
        return null;
    }

    [$payload, $sig] = explode('.', $rawCookie, 2);
    $expectedSig = hash_hmac('sha256', $payload, auth_secret());
    if (!hash_equals($expectedSig, $sig)) {
        auth_clear_cookie();
        return null;
    }

    $data = json_decode(auth_base64url_decode($payload), true);
    if (!is_array($data) || empty($data['uid']) || empty($data['exp']) || (int) $data['exp'] < time()) {
        auth_clear_cookie();
        return null;
    }

    $pdo = db();
    $stmt = $pdo->prepare(
        "SELECT a.id_user, a.email, a.role, a.id_pengurus, a.is_active,
                p.nama_lengkap, p.kategori, p.status_aktif, p.id_divisi,
                d.nama_divisi, d.tingkatan,
                COALESCE(pp.jabatan, pd.jabatan) AS jabatan,
                pp.email_org, pp.id_manager
         FROM Akun_Pengguna a
         LEFT JOIN Pengurus p ON p.id_pengurus = a.id_pengurus
         LEFT JOIN Divisi d ON d.id_divisi = p.id_divisi
         LEFT JOIN Pengurus_Pusat pp ON pp.id_pengurus = p.id_pengurus
         LEFT JOIN Pengurus_Daerah pd ON pd.id_pengurus = p.id_pengurus
         WHERE a.id_user = ?"
    );
    $stmt->execute([(int) $data['uid']]);
    $user = $stmt->fetch();

    if (!$user || (int) $user['is_active'] !== 1) {
        auth_clear_cookie();
        return null;
    }
    if (!empty($user['id_pengurus']) && ($user['status_aktif'] ?? '') !== 'Aktif') {
        auth_clear_cookie();
        return null;
    }

    $user['roles'] = [];
    if (!empty($user['id_pengurus']) && !empty($user['id_divisi']) && !empty($user['jabatan'])) {
        $user['roles'][] = [
            'id_divisi' => (string) $user['id_divisi'],
            'jabatan' => (string) $user['jabatan'],
            'tingkatan' => (string) ($user['tingkatan'] ?? ''),
            'nama_divisi' => (string) ($user['nama_divisi'] ?? ''),
        ];
    }

    if (!empty($user['id_pengurus']) && ($user['kategori'] ?? '') === 'Pusat') {
        $cStmt = $pdo->prepare(
            "SELECT ppj.id_divisi, ppj.jabatan, d.tingkatan, d.nama_divisi
             FROM Pengurus_Pusat_Jabatan ppj
             JOIN Divisi d ON d.id_divisi = ppj.id_divisi
             WHERE ppj.id_pengurus = ?"
        );
        $cStmt->execute([$user['id_pengurus']]);
        foreach ($cStmt->fetchAll() as $cr) {
            $user['roles'][] = [
                'id_divisi' => (string) $cr['id_divisi'],
                'jabatan' => (string) $cr['jabatan'],
                'tingkatan' => (string) $cr['tingkatan'],
                'nama_divisi' => (string) $cr['nama_divisi'],
            ];
        }
    }

    $cachedUser = $user;
    return $cachedUser;
}

function require_login(): array
{
    $user = current_user();
    if ($user !== null) {
        return $user;
    }
    $next = $_SERVER['REQUEST_URI'] ?? base_url('index.php');
    redirect(base_url('login.php?next=' . rawurlencode((string) $next)));
}

function is_admin(?array $user): bool
{
    return $user !== null && ($user['role'] ?? '') === 'admin';
}

function all_divisions_map(PDO $pdo): array
{
    static $map = null;
    if ($map === null) {
        $map = [];
        foreach ($pdo->query('SELECT id_divisi, nama_divisi, tingkatan, id_induk FROM Divisi') as $row) {
            $map[(string) $row['id_divisi']] = $row;
        }
    }
    return $map;
}

function division_is_self_or_descendant(array $divMap, string $ancestorId, string $targetId): bool
{
    $curr = $targetId;
    $guard = 0;
    while ($curr !== '' && $guard < 20) {
        if ($curr === $ancestorId) {
            return true;
        }
        $curr = (string) ($divMap[$curr]['id_induk'] ?? '');
        $guard++;
    }
    return false;
}

function kpi_lead_roles(): array
{
    return ['President', 'Director', 'General Manager', 'Deputy General Manager', 'Manager', 'Deputy Manager'];
}

function user_can_manage_kpi_division(PDO $pdo, ?array $user, string $targetDivisiId): bool
{
    if (is_admin($user)) {
        return true;
    }
    if (!$user || empty($user['id_pengurus'])) {
        return false;
    }
    $divMap = all_divisions_map($pdo);
    if (!isset($divMap[$targetDivisiId])) {
        return false;
    }

    foreach ($user['roles'] ?? [] as $r) {
        $jabatan = (string) ($r['jabatan'] ?? '');
        $roleDivId = (string) ($r['id_divisi'] ?? '');
        if ($roleDivId === '' || !in_array($jabatan, kpi_lead_roles(), true)) {
            continue;
        }
        if (division_is_self_or_descendant($divMap, $roleDivId, $targetDivisiId)) {
            return true;
        }
    }
    return false;
}

function user_manageable_kpi_divisions(PDO $pdo, ?array $user): array
{
    $divMap = all_divisions_map($pdo);
    $allowed = [];
    foreach (array_keys($divMap) as $divId) {
        if (user_can_manage_kpi_division($pdo, $user, (string) $divId)) {
            $allowed[] = (string) $divId;
        }
    }
    return $allowed;
}

function user_is_manager_or_above(?array $user): bool
{
    if (is_admin($user)) {
        return true;
    }
    foreach ($user['roles'] ?? [] as $r) {
        if (in_array((string) ($r['jabatan'] ?? ''), kpi_lead_roles(), true)) {
            return true;
        }
    }
    return false;
}

function user_subordinate_ids(PDO $pdo, ?array $user): array
{
    if (!$user) {
        return [];
    }
    if (is_admin($user)) {
        return $pdo->query("SELECT id_pengurus FROM Pengurus WHERE status_aktif = 'Aktif'")->fetchAll(PDO::FETCH_COLUMN);
    }
    if (empty($user['id_pengurus'])) {
        return [];
    }

    $me = (string) $user['id_pengurus'];
    $subIds = [];

    // 1. Recursive subordinates via Pengurus_Pusat.id_manager
    $childrenByMgr = [];
    foreach ($pdo->query("SELECT pp.id_pengurus, pp.id_manager FROM Pengurus_Pusat pp JOIN Pengurus p ON p.id_pengurus = pp.id_pengurus WHERE p.status_aktif = 'Aktif'") as $row) {
        $mgr = (string) ($row['id_manager'] ?? '');
        if ($mgr !== '') {
            $childrenByMgr[$mgr][] = (string) $row['id_pengurus'];
        }
    }
    $queue = [$me];
    $visited = [$me => true];
    while ($queue) {
        $curr = array_shift($queue);
        foreach ($childrenByMgr[$curr] ?? [] as $childId) {
            if (!isset($visited[$childId])) {
                $visited[$childId] = true;
                $subIds[$childId] = true;
                $queue[] = $childId;
            }
        }
    }

    // 2. Also include active Pengurus in divisions managed by the user (e.g. Section staff under Manager, or all divisions under Director)
    $managedDivs = user_manageable_kpi_divisions($pdo, $user);
    if ($managedDivs) {
        $placeholders = implode(',', array_fill(0, count($managedDivs), '?'));
        $stmt = $pdo->prepare(
            "SELECT DISTINCT p.id_pengurus
             FROM Pengurus p
             LEFT JOIN Pengurus_Pusat_Jabatan ppj ON ppj.id_pengurus = p.id_pengurus
             WHERE p.status_aktif = 'Aktif'
               AND p.id_pengurus <> ?
               AND (p.id_divisi IN ($placeholders) OR ppj.id_divisi IN ($placeholders))"
        );
        $params = array_merge([$me], $managedDivs, $managedDivs);
        $stmt->execute($params);
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $pid) {
            $subIds[(string) $pid] = true;
        }
    }

    return array_keys($subIds);
}

function user_display_role_label(?array $user): string
{
    if (!$user) {
        return 'Tamu';
    }
    if (is_admin($user)) {
        return 'Administrator';
    }
    $jabatan = (string) ($user['jabatan'] ?? '');
    $divisi = (string) ($user['nama_divisi'] ?? '');
    if ($jabatan !== '' && $divisi !== '') {
        return $jabatan . ' · ' . $divisi;
    }
    return $jabatan !== '' ? $jabatan : 'Pengurus';
}
