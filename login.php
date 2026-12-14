<?php
declare(strict_types=1);
require_once __DIR__ . '/config/auth.php';

if (current_user() !== null) {
    redirect(base_url('index.php'));
}

$error = '';
$emailInput = '';
$next = query_param('next');
if ($next === '' || strpos($next, '//') === 0 || preg_match('#^https?://#i', $next)) {
    $next = base_url('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailInput = strtolower(post_param('email'));
    $password = (string) ($_POST['password'] ?? '');
    $postNext = post_param('next');
    if ($postNext !== '' && strpos($postNext, '//') !== 0 && !preg_match('#^https?://#i', $postNext)) {
        $next = $postNext;
    }

    if ($emailInput === '' || $password === '') {
        $error = 'Email dan password wajib diisi.';
    } else {
        try {
            $pdo = db();
            $stmt = $pdo->prepare(
                "SELECT a.id_user, a.email, a.password_hash, a.role, a.id_pengurus, a.is_active,
                        p.status_aktif
                 FROM Akun_Pengguna a
                 LEFT JOIN Pengurus p ON p.id_pengurus = a.id_pengurus
                 LEFT JOIN Pengurus_Pusat pp ON pp.id_pengurus = a.id_pengurus
                 WHERE LOWER(a.email) = ?
                    OR LOWER(p.email) = ?
                    OR LOWER(pp.email_org) = ?
                 LIMIT 1"
            );
            $stmt->execute([$emailInput, $emailInput, $emailInput]);
            $account = $stmt->fetch();

            if (!$account || !password_verify($password, (string) $account['password_hash'])) {
                $error = 'Email atau password salah.';
            } elseif ((int) $account['is_active'] !== 1) {
                $error = 'Akun Anda sedang dinonaktifkan. Hubungi Administrator.';
            } elseif (!empty($account['id_pengurus']) && ($account['status_aktif'] ?? '') !== 'Aktif') {
                $error = 'Status kepengurusan Anda sedang Nonaktif.';
            } else {
                auth_set_cookie((int) $account['id_user']);
                flash_set('success', 'Berhasil masuk ke sistem.');
                redirect($next);
            }
        } catch (Throwable $e) {
            $error = 'Terjadi kesalahan sistem saat masuk.';
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk — Green Generation Indonesia</title>
<link rel="icon" type="image/webp" href="<?= e(base_url('logo.webp')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<style>
body{font-family:Inter,system-ui,sans-serif;background:#f4f7f5;color:#0f172a;-webkit-font-smoothing:antialiased}
</style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 bg-gradient-to-br from-emerald-950 via-emerald-900 to-slate-900">
  <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl border border-emerald-900/10 p-6 sm:p-8">
    <div class="flex items-center gap-3.5 mb-6">
      <div class="w-12 h-12 rounded-xl bg-emerald-50 border border-emerald-200 p-1.5 flex items-center justify-center shrink-0">
        <img src="<?= e(base_url('logo.webp')) ?>" alt="Logo GGI" class="w-full h-full object-contain">
      </div>
      <div>
        <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">GGI HR Dashboard</p>
        <h1 class="text-lg font-extrabold text-slate-900 leading-tight">Green Generation Indonesia</h1>
      </div>
    </div>

    <h2 class="text-base font-bold text-slate-800 mb-1">Masuk ke Akun Anda</h2>
    <p class="text-xs text-slate-500 mb-5">Gunakan email akun atau email organisasi GGI Anda untuk mengakses dashboard, KPI, dan penugasan.</p>

    <?php foreach (flash_pop('success') as $msg): ?>
      <div class="mb-4 rounded-xl bg-emerald-50 border border-emerald-200 px-3.5 py-2.5 text-sm font-semibold text-emerald-800"><?= e($msg) ?></div>
    <?php endforeach; ?>
    <?php if ($error !== ''): ?>
      <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 px-3.5 py-2.5 text-sm font-semibold text-rose-800"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" class="space-y-4">
      <input type="hidden" name="next" value="<?= e($next) ?>">
      <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1.5" for="login-email">Email</label>
        <input id="login-email" name="email" type="email" required autofocus value="<?= e($emailInput) ?>" placeholder="nama@greengnr.org" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20">
      </div>
      <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1.5" for="login-password">Password</label>
        <input id="login-password" name="password" type="password" required placeholder="••••••••" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20">
      </div>
      <button type="submit" class="w-full rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-semibold text-sm py-2.5 shadow-sm transition-colors">
        Masuk
      </button>
    </form>
  </div>
</body>
</html>
