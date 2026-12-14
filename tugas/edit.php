<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';
$authUser = require_login();
$pdo = db();

$id = query_param('id');
if ($id === '') {
    flash_set('error', 'ID Tugas tidak valid.');
    redirect(base_url('tugas/index.php'));
}

$stmt = $pdo->prepare('SELECT * FROM Tugas WHERE id_tugas = ?');
$stmt->execute([$id]);
$tugas = $stmt->fetch();
if (!$tugas) {
    flash_set('error', 'Data tugas tidak ditemukan.');
    redirect(base_url('tugas/index.php'));
}

$me = (string) ($authUser['id_pengurus'] ?? '');
$subIds = user_is_manager_or_above($authUser) ? user_subordinate_ids($pdo, $authUser) : [];
$canEdit = is_admin($authUser)
    || ($me !== '' && ((string) $tugas['id_pengurus'] === $me || (string) ($tugas['id_pemberi'] ?? '') === $me))
    || in_array((string) $tugas['id_pengurus'], $subIds, true);

if (!$canEdit) {
    flash_set('error', 'Anda tidak memiliki izin mengubah tugas ini.');
    redirect(base_url('tugas/index.php'));
}

$tagStmt = $pdo->prepare('SELECT id_pengurus FROM Tugas_Tag WHERE id_tugas = ?');
$tagStmt->execute([$id]);
$selectedTags = $tagStmt->fetchAll(PDO::FETCH_COLUMN);

$isEdit = true;
$page_title = 'Ubah Penugasan';
$page_description = 'Perbarui detail penugasan, penanggung jawab, atau tag pengurus.';
require __DIR__ . '/form.php';
