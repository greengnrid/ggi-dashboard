<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';
$authUser = require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(base_url('kpi/index.php'));
}

$pdo = db();
$isEdit = post_param('is_edit') === '1';
$origDiv = post_param('orig_id_divisi');
$origNo = post_param('orig_no_kpi');

$idDivisi = post_param('id_divisi');
$noKpi = post_param('no_kpi');
$periode = post_param('periode');
$deskripsi = post_param('deskripsi_target');
$pctRaw = post_param('persentase_tercapai', '0');

if ($idDivisi === '' || $noKpi === '' || $periode === '' || $deskripsi === '') {
    flash_set('error', 'Semua field KPI wajib diisi.');
    redirect(base_url('kpi/index.php'));
}
if (strlen($noKpi) > 10 || strlen($periode) > 20) {
    flash_set('error', 'No. KPI maksimal 10 karakter dan Periode maksimal 20 karakter.');
    redirect(base_url('kpi/index.php'));
}
if (!is_numeric($pctRaw) || (float) $pctRaw < 0 || (float) $pctRaw > 100) {
    flash_set('error', 'Persentase tercapai harus antara 0 sampai 100.');
    redirect(base_url('kpi/index.php'));
}
$pct = round((float) $pctRaw, 2);

if (!user_can_manage_kpi_division($pdo, $authUser, $idDivisi)) {
    flash_set('error', 'Anda tidak memiliki izin untuk mengelola KPI divisi tersebut.');
    redirect(base_url('kpi/index.php'));
}
if ($isEdit && $origDiv !== '' && !user_can_manage_kpi_division($pdo, $authUser, $origDiv)) {
    flash_set('error', 'Anda tidak memiliki izin untuk mengubah KPI divisi asal.');
    redirect(base_url('kpi/index.php'));
}

try {
    if ($isEdit) {
        $stmt = $pdo->prepare(
            'UPDATE Jobdesk_KPI
             SET id_divisi = ?, no_kpi = ?, periode = ?, deskripsi_target = ?, persentase_tercapai = ?
             WHERE id_divisi = ? AND no_kpi = ?'
        );
        $stmt->execute([$idDivisi, $noKpi, $periode, $deskripsi, $pct, $origDiv, $origNo]);
        flash_set('success', 'Data KPI berhasil diperbarui.');
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO Jobdesk_KPI (id_divisi, no_kpi, periode, deskripsi_target, persentase_tercapai)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$idDivisi, $noKpi, $periode, $deskripsi, $pct]);
        flash_set('success', 'KPI baru berhasil ditambahkan.');
    }
} catch (PDOException $e) {
    $code = $e->getCode();
    if ($code === '23000' || $code === '23505') {
        flash_set('error', 'No. KPI tersebut sudah ada pada divisi yang dipilih.');
    } else {
        flash_set('error', 'Gagal menyimpan KPI: ' . $e->getMessage());
    }
}
redirect(base_url('kpi/index.php'));
