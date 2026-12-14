<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';
$authUser = require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(base_url('kpi/index.php'));
}

$pdo = db();
$idDivisi = post_param('id_divisi');
$noKpi = post_param('no_kpi');

if ($idDivisi === '' || $noKpi === '') {
    flash_set('error', 'Parameter KPI tidak valid.');
    redirect(base_url('kpi/index.php'));
}
if (!user_can_manage_kpi_division($pdo, $authUser, $idDivisi)) {
    flash_set('error', 'Anda tidak memiliki izin untuk menghapus KPI divisi ini.');
    redirect(base_url('kpi/index.php'));
}

try {
    $stmt = $pdo->prepare('DELETE FROM Jobdesk_KPI WHERE id_divisi = ? AND no_kpi = ?');
    $stmt->execute([$idDivisi, $noKpi]);
    flash_set('success', 'KPI berhasil dihapus.');
} catch (PDOException $e) {
    $code = $e->getCode();
    if ($code === '23000' || $code === '23503') {
        flash_set('error', 'KPI tidak dapat dihapus karena masih memiliki data Tugas terkait.');
    } else {
        flash_set('error', 'Gagal menghapus KPI.');
    }
}
redirect(base_url('kpi/index.php'));
