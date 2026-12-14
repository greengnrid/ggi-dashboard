<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';
$authUser = require_login();
$pdo = db();

$manageableDivs = user_manageable_kpi_divisions($pdo, $authUser);
if (!$manageableDivs) {
    flash_set('error', 'Anda tidak memiliki akses untuk menambah KPI.');
    redirect(base_url('kpi/index.php'));
}

$isEdit = false;
$kpi = [
    'id_divisi' => $manageableDivs[0] ?? '',
    'no_kpi' => '',
    'periode' => date('Y') . '/' . (date('Y') + 1),
    'deskripsi_target' => '',
    'persentase_tercapai' => '0',
];
$page_title = 'Tambah KPI Divisi';
$page_description = 'Tambahkan target KPI baru untuk divisi yang Anda naungi.';
require __DIR__ . '/form.php';
