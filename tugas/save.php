<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';
$authUser = require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(base_url('tugas/index.php'));
}

$pdo = db();
$editId = post_param('id_tugas');
$isEdit = $editId !== '';

$kpiKey = post_param('kpi_key');
if (strpos($kpiKey, '|') === false) {
    flash_set('error', 'Pilih KPI Divisi yang valid.');
    redirect(base_url('tugas/index.php'));
}
[$idDivisi, $noKpi] = explode('|', $kpiKey, 2);

$namaTugas = post_param('nama_tugas');
$deskripsi = post_param('deskripsi');
$startDate = post_param('start_date');
$endDate = post_param('end_date');
$idPengurus = post_param('id_pengurus');
$status = post_param('status_penyelesaian', 'Belum Dikerjakan');
$tags = $_POST['tags'] ?? [];
if (!is_array($tags)) {
    $tags = [];
}

if ($namaTugas === '' || $idPengurus === '') {
    flash_set('error', 'Nama tugas dan penanggung jawab wajib diisi.');
    redirect(base_url('tugas/index.php'));
}
if ($startDate === '' || $endDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
    flash_set('error', 'Start Date dan End Date wajib diisi dengan format tanggal yang valid.');
    redirect(base_url('tugas/index.php'));
}
if ($endDate < $startDate) {
    flash_set('error', 'End Date tidak boleh lebih awal dari Start Date.');
    redirect(base_url('tugas/index.php'));
}
if (!in_array($status, ['Belum Dikerjakan', 'Sedang Dikerjakan', 'Selesai'], true)) {
    flash_set('error', 'Status penyelesaian tidak valid.');
    redirect(base_url('tugas/index.php'));
}

$me = (string) ($authUser['id_pengurus'] ?? '');

try {
    $pdo->beginTransaction();

    if ($isEdit) {
        $chk = $pdo->prepare('SELECT id_pengurus, id_pemberi FROM Tugas WHERE id_tugas = ?');
        $chk->execute([$editId]);
        $orig = $chk->fetch();
        if (!$orig) {
            throw new RuntimeException('Tugas tidak ditemukan.');
        }
        $subIds = user_is_manager_or_above($authUser) ? user_subordinate_ids($pdo, $authUser) : [];
        $canEdit = is_admin($authUser)
            || ($me !== '' && ((string) $orig['id_pengurus'] === $me || (string) ($orig['id_pemberi'] ?? '') === $me))
            || in_array((string) $orig['id_pengurus'], $subIds, true);
        if (!$canEdit) {
            throw new RuntimeException('Anda tidak memiliki izin mengubah tugas ini.');
        }

        $upd = $pdo->prepare(
            'UPDATE Tugas SET id_divisi = ?, no_kpi = ?, id_pengurus = ?, nama_tugas = ?, deskripsi = ?, start_date = ?, end_date = ?, status_penyelesaian = ?
             WHERE id_tugas = ?'
        );
        $upd->execute([$idDivisi, $noKpi, $idPengurus, $namaTugas, $deskripsi !== '' ? $deskripsi : null, $startDate, $endDate, $status, $editId]);
        $taskId = $editId;
    } else {
        $ids = $pdo->query("SELECT id_tugas FROM Tugas WHERE id_tugas LIKE 'TGS-%'")->fetchAll(PDO::FETCH_COLUMN);
        $max = 0;
        foreach ($ids as $tid) {
            $tail = substr((string) $tid, 4);
            if (ctype_digit($tail)) {
                $max = max($max, (int) $tail);
            }
        }
        $taskId = 'TGS-' . str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT);
        $pemberi = $me !== '' ? $me : null;

        $ins = $pdo->prepare(
            'INSERT INTO Tugas (id_tugas, id_divisi, no_kpi, id_pengurus, id_pemberi, nama_tugas, deskripsi, start_date, end_date, status_penyelesaian)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([$taskId, $idDivisi, $noKpi, $idPengurus, $pemberi, $namaTugas, $deskripsi !== '' ? $deskripsi : null, $startDate, $endDate, $status]);
    }

    $delTags = $pdo->prepare('DELETE FROM Tugas_Tag WHERE id_tugas = ?');
    $delTags->execute([$taskId]);

    $cleanTags = array_values(array_unique(array_filter(array_map('strval', $tags), static fn($v) => $v !== '')));
    if ($cleanTags) {
        $insTag = $pdo->prepare('INSERT INTO Tugas_Tag (id_tugas, id_pengurus) VALUES (?, ?)');
        foreach ($cleanTags as $tgId) {
            $insTag->execute([$taskId, $tgId]);
        }
    }

    $pdo->commit();
    flash_set('success', $isEdit ? 'Penugasan berhasil diperbarui.' : 'Penugasan baru berhasil dibuat.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash_set('error', 'Gagal menyimpan tugas: ' . $e->getMessage());
}
redirect(base_url('tugas/index.php'));
