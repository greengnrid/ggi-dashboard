<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';
$authUser = require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(base_url('tugas/index.php'));
}

$pdo = db();
$idTugas = post_param('id_tugas');
$mode = post_param('mode', 'mine');

$stmt = $pdo->prepare('SELECT id_pengurus, id_pemberi FROM Tugas WHERE id_tugas = ?');
$stmt->execute([$idTugas]);
$tugas = $stmt->fetch();
if (!$tugas) {
    flash_set('error', 'Tugas tidak ditemukan.');
    redirect(base_url('tugas/index.php?mode=' . rawurlencode($mode)));
}

$me = (string) ($authUser['id_pengurus'] ?? '');
$subIds = user_is_manager_or_above($authUser) ? user_subordinate_ids($pdo, $authUser) : [];
$canDelete = is_admin($authUser)
    || ($me !== '' && ((string) $tugas['id_pengurus'] === $me || (string) ($tugas['id_pemberi'] ?? '') === $me))
    || in_array((string) $tugas['id_pengurus'], $subIds, true);

if (!$canDelete) {
    flash_set('error', 'Anda tidak memiliki izin menghapus tugas ini.');
    redirect(base_url('tugas/index.php?mode=' . rawurlencode($mode)));
}

$del = $pdo->prepare('DELETE FROM Tugas WHERE id_tugas = ?');
$del->execute([$idTugas]);
flash_set('success', 'Penugasan berhasil dihapus.');
redirect(base_url('tugas/index.php?mode=' . rawurlencode($mode)));
