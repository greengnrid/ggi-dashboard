<?php
declare(strict_types=1);
require_once __DIR__ . '/config/auth.php';

$authUser = require_login();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post_param('action');

    if ($action === 'change_own_password') {
        $oldPass = (string) ($_POST['old_password'] ?? '');
        $newPass = (string) ($_POST['new_password'] ?? '');
        $confirmPass = (string) ($_POST['confirm_password'] ?? '');

        if ($newPass === '' || strlen($newPass) < 6) {
            flash_set('error', 'Password baru minimal 6 karakter.');
        } elseif ($newPass !== $confirmPass) {
            flash_set('error', 'Konfirmasi password baru tidak cocok.');
        } else {
            $stmt = $pdo->prepare('SELECT password_hash FROM Akun_Pengguna WHERE id_user = ?');
            $stmt->execute([(int) $authUser['id_user']]);
            $hash = (string) $stmt->fetchColumn();
            if (!password_verify($oldPass, $hash)) {
                flash_set('error', 'Password lama salah.');
            } else {
                $upd = $pdo->prepare('UPDATE Akun_Pengguna SET password_hash = ? WHERE id_user = ?');
                $upd->execute([password_hash($newPass, PASSWORD_BCRYPT), (int) $authUser['id_user']]);
                flash_set('success', 'Password berhasil diperbarui.');
            }
        }
        redirect(base_url('akun.php'));
    }

    if ($action === 'provision_pengurus' && is_admin($authUser)) {
        $idPengurus = post_param('id_pengurus');
        $newPass = (string) ($_POST['password'] ?? '');
        if ($idPengurus === '' || strlen($newPass) < 6) {
            flash_set('error', 'Pilih pengurus dan masukkan password minimal 6 karakter.');
            redirect(base_url('akun.php'));
        }

        $pStmt = $pdo->prepare(
            "SELECT p.id_pengurus, COALESCE(pp.email_org, p.email) AS login_email
             FROM Pengurus p
             LEFT JOIN Pengurus_Pusat pp ON pp.id_pengurus = p.id_pengurus
             WHERE p.id_pengurus = ?"
        );
        $pStmt->execute([$idPengurus]);
        $pRow = $pStmt->fetch();
        if (!$pRow) {
            flash_set('error', 'Pengurus tidak ditemukan.');
            redirect(base_url('akun.php'));
        }

        $hash = password_hash($newPass, PASSWORD_BCRYPT);
        $existing = $pdo->prepare('SELECT id_user FROM Akun_Pengguna WHERE id_pengurus = ?');
        $existing->execute([$idPengurus]);
        $uid = $existing->fetchColumn();
        if ($uid) {
            $upd = $pdo->prepare('UPDATE Akun_Pengguna SET password_hash = ?, email = ?, is_active = 1 WHERE id_user = ?');
            $upd->execute([$hash, strtolower((string) $pRow['login_email']), (int) $uid]);
            flash_set('success', 'Password akun pengurus berhasil direset.');
        } else {
            $ins = $pdo->prepare("INSERT INTO Akun_Pengguna (email, password_hash, role, id_pengurus, is_active) VALUES (?, ?, 'user', ?, 1)");
            $ins->execute([strtolower((string) $pRow['login_email']), $hash, $idPengurus]);
            flash_set('success', 'Akun login pengurus berhasil dibuat.');
        }
        redirect(base_url('akun.php'));
    }
}

$pengurusList = [];
if (is_admin($authUser)) {
    $q = query_param('q');
    $where = $q !== '' ? "WHERE (p.nama_lengkap LIKE ? OR p.email LIKE ? OR pp.email_org LIKE ? OR p.id_pengurus LIKE ?)" : '';
    $params = $q !== '' ? array_fill(0, 4, "%$q%") : [];
    $stmt = $pdo->prepare(
        "SELECT p.id_pengurus, p.nama_lengkap, p.kategori, p.status_aktif,
                COALESCE(pp.email_org, p.email) AS login_email,
                COALESCE(pp.jabatan, pd.jabatan) AS jabatan,
                COALESCE(d.nama_divisi, pd.divisi) AS nama_divisi,
                a.id_user, a.is_active AS akun_aktif
         FROM Pengurus p
         LEFT JOIN Pengurus_Pusat pp ON pp.id_pengurus = p.id_pengurus
         LEFT JOIN Pengurus_Daerah pd ON pd.id_pengurus = p.id_pengurus
         LEFT JOIN Divisi d ON d.id_divisi = p.id_divisi
         LEFT JOIN Akun_Pengguna a ON a.id_pengurus = p.id_pengurus
         $where
         ORDER BY (a.id_user IS NOT NULL) DESC, p.nama_lengkap
         LIMIT 50"
    );
    $stmt->execute($params);
    $pengurusList = $stmt->fetchAll();
}

$page_title = 'Pengaturan Akun';
$page_description = 'Kelola keamanan akun dan akses login pengurus GGI.';
require __DIR__ . '/layout/header.php';
?>
<div class="grid gap-6 lg:grid-cols-12">
  <div class="card p-5 sm:p-6 lg:col-span-5 h-fit">
    <h3 class="text-base font-bold text-slate-900 mb-1">Informasi Akun</h3>
    <p class="text-xs text-slate-500 mb-4">Detail akun yang sedang login saat ini.</p>
    <dl class="space-y-2.5 text-sm mb-6 border-b border-slate-100 pb-5">
      <div class="flex justify-between gap-2">
        <dt class="text-slate-500">Email</dt>
        <dd class="font-semibold text-slate-900"><?= e($authUser['email']) ?></dd>
      </div>
      <div class="flex justify-between gap-2">
        <dt class="text-slate-500">Nama</dt>
        <dd class="font-semibold text-slate-900"><?= e($authUser['nama_lengkap'] ?? 'Administrator') ?></dd>
      </div>
      <div class="flex justify-between gap-2">
        <dt class="text-slate-500">Peran</dt>
        <dd><span class="badge badge-active"><?= e(user_display_role_label($authUser)) ?></span></dd>
      </div>
    </dl>

    <h4 class="text-sm font-bold text-slate-900 mb-3">Ganti Password</h4>
    <form method="post" class="space-y-3">
      <input type="hidden" name="action" value="change_own_password">
      <div>
        <label class="field-label" for="old_password">Password Lama</label>
        <input id="old_password" name="old_password" type="password" required class="input">
      </div>
      <div>
        <label class="field-label" for="new_password">Password Baru</label>
        <input id="new_password" name="new_password" type="password" minlength="6" required class="input" placeholder="Minimal 6 karakter">
      </div>
      <div>
        <label class="field-label" for="confirm_password">Konfirmasi Password Baru</label>
        <input id="confirm_password" name="confirm_password" type="password" minlength="6" required class="input">
      </div>
      <button type="submit" class="btn btn-primary w-full">Simpan Password Baru</button>
    </form>
  </div>

  <?php if (is_admin($authUser)): ?>
  <div class="card p-5 sm:p-6 lg:col-span-7">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
      <div>
        <h3 class="text-base font-bold text-slate-900">Kelola Akun Pengurus</h3>
        <p class="text-xs text-slate-500">Buat atau reset password akun login untuk pengurus (maks. 50 hasil per pencarian).</p>
      </div>
    </div>

    <form method="get" class="flex gap-2 mb-4">
      <input name="q" value="<?= e(query_param('q')) ?>" placeholder="Cari nama, email, atau ID pengurus..." class="input flex-1">
      <button class="btn btn-primary btn-sm">Cari</button>
      <a href="<?= e(base_url('akun.php')) ?>" class="btn btn-secondary btn-sm">Reset</a>
    </form>

    <div class="overflow-x-auto">
      <table class="table">
        <thead>
          <tr>
            <th>Pengurus</th>
            <th>Email Login</th>
            <th>Status Akun</th>
            <th class="text-right">Set / Reset Password</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($pengurusList as $p): ?>
          <tr>
            <td>
              <div class="font-semibold text-slate-900 text-sm"><?= e($p['nama_lengkap']) ?></div>
              <div class="text-xs text-slate-500"><?= e($p['jabatan'] ?? '-') ?> · <?= e($p['nama_divisi'] ?? '-') ?></div>
            </td>
            <td class="text-xs font-mono text-slate-700"><?= e($p['login_email']) ?></td>
            <td>
              <?php if ($p['id_user']): ?>
                <span class="badge badge-active">Aktif</span>
              <?php else: ?>
                <span class="badge bg-slate-100 text-slate-600">Belum Dibuat</span>
              <?php endif; ?>
            </td>
            <td>
              <form method="post" class="flex items-center justify-end gap-1.5">
                <input type="hidden" name="action" value="provision_pengurus">
                <input type="hidden" name="id_pengurus" value="<?= e($p['id_pengurus']) ?>">
                <input type="password" name="password" minlength="6" required placeholder="Password baru" class="input !py-1.5 !px-2.5 !text-xs w-32">
                <button class="btn btn-primary btn-sm !py-1.5"><?= $p['id_user'] ? 'Reset' : 'Buat' ?></button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
