<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';
$authUser = require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(base_url('tugas/index.php'));
}

$pdo = db();
$idTugas = post_param('id_tugas');
$status = post_param('status_penyelesaian');
$mode = post_param('mode', 'mine');

if ($idTugas === '' || !in_array($status, ['Belum Dikerjakan', 'Sedang Dikerjakan', 'Selesai'], true)) {
    flash_set('error', 'Parameter status tugas tidak valid.');
    redirect(base_url('tugas/index.php?mode=' . rawurlencode($mode)));
}

$stmt = $pdo->prepare('SELECT id_pengurus, id_pemberi FROM Tugas WHERE id_tugas = ?');
$stmt->execute([$idTugas]);
$tugas = $stmt->fetch();
if (!$tugas) {
    flash_set('error', 'Tugas tidak ditemukan.');
    redirect(base_url('tugas/index.php?mode=' . rawurlencode($mode)));
}

$me = (string) ($authUser['id_pengurus'] ?? '');
$subIds = user_is_manager_or_above($authUser) ? user_subordinate_ids($pdo, $authUser) : [];
$tagChk = $pdo->prepare('SELECT 1 FROM Tugas_Tag WHERE id_tugas = ? AND id_pengurus = ?');
$tagChk->execute([$idTugas, $me]);
$isTagged = $me !== '' && (bool) $tagChk->fetchColumn();

$allowed = is_admin($authUser)
    || ($me !== '' && ((string) $tugas['id_pengurus'] === $me || (string) ($tugas['id_pemberi'] ?? '') === $me))
    || $isTagged
    || in_array((string) $tugas['id_pengurus'], $subIds, true);

if (!$allowed) {
    flash_set('error', 'Anda tidak memiliki izin memperbarui status tugas ini.');
    redirect(base_url('tugas/index.php?mode=' . rawurlencode($mode)));
}

$upd = $pdo->prepare('UPDATE Tugas SET status_penyelesaian = ? WHERE id_tugas = ?');
$upd->execute([$status, $idTugas]);
flash_set('success', 'Status tugas diperbarui.');
redirect(base_url('tugas/index.php?mode=' . rawurlencode($mode)));
