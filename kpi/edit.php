<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';
$authUser = require_login();
$pdo = db();

$idDivisi = query_param('id_divisi');
$noKpi = query_param('no_kpi');
if ($idDivisi === '' || $noKpi === '') {
    flash_set('error', 'Parameter KPI tidak lengkap.');
    redirect(base_url('kpi/index.php'));
}

if (!user_can_manage_kpi_division($pdo, $authUser, $idDivisi)) {
    flash_set('error', 'Anda tidak memiliki izin mengubah KPI divisi ini.');
    redirect(base_url('kpi/index.php'));
}

$stmt = $pdo->prepare('SELECT * FROM Jobdesk_KPI WHERE id_divisi = ? AND no_kpi = ?');
$stmt->execute([$idDivisi, $noKpi]);
$kpi = $stmt->fetch();
if (!$kpi) {
    flash_set('error', 'Data KPI tidak ditemukan.');
    redirect(base_url('kpi/index.php'));
}

$isEdit = true;
$page_title = 'Ubah KPI Divisi';
$page_description = 'Perbarui target atau persentase capaian KPI divisi.';
require __DIR__ . '/form.php';
