<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(base_url('gg_daerah/index.php'));
}

$oldId = post_param('original_id');
$tingkat = post_param('tingkat_ggd');
$nama = post_param('nama_ggdaerah');
$prov = post_param('provinsi');
$kab = post_param('kabupaten_kota');
$sekolah = post_param('sekolah');
$status = post_param('status_aktif', 'Aktif');

$wilayah = wilayah_indonesia();
$validLevels = array_keys(ggdaerah_levels());

if (!in_array($tingkat, $validLevels, true) || $nama === '' || $prov === '' || !isset($wilayah[$prov])) {
    flash_set('error', 'Tingkat, nama GG Daerah, dan provinsi wajib dipilih dengan valid.');
    redirect(base_url('gg_daerah/index.php'));
}
if (!in_array($status, ['Aktif', 'Nonaktif'], true)) {
    flash_set('error', 'Status tidak valid.');
    redirect(base_url('gg_daerah/index.php'));
}

if ($tingkat === 'Provinsi') {
    $kabVal = null;
    $sekolahVal = null;
} elseif ($tingkat === 'Kabupaten/Kota') {
    if ($kab === '' || !in_array($kab, $wilayah[$prov], true)) {
        flash_set('error', 'Kabupaten/Kota wajib dipilih dengan valid untuk tingkat Kabupaten/Kota.');
        redirect(base_url('gg_daerah/index.php'));
    }
    $kabVal = $kab;
    $sekolahVal = null;
} else {
    if ($kab === '' || !in_array($kab, $wilayah[$prov], true) || $sekolah === '') {
        flash_set('error', 'Kabupaten/Kota dan nama sekolah wajib diisi untuk tingkat Sekolah.');
        redirect(base_url('gg_daerah/index.php'));
    }
    $kabVal = $kab;
    $sekolahVal = $sekolah;
}

try {
    $pdo = db();

    if ($tingkat === 'Provinsi') {
        $dup = $pdo->prepare("SELECT id_ggdaerah FROM GG_Daerah WHERE tingkat_ggd = 'Provinsi' AND provinsi = ? AND id_ggdaerah <> ?");
        $dup->execute([$prov, $oldId]);
        if ($dup->fetch()) {
            flash_set('error', "Hanya boleh ada 1 GG Daerah tingkat Provinsi untuk {$prov}.");
            redirect(base_url('gg_daerah/index.php'));
        }
    } elseif ($tingkat === 'Kabupaten/Kota') {
        $dup = $pdo->prepare("SELECT id_ggdaerah FROM GG_Daerah WHERE tingkat_ggd = 'Kabupaten/Kota' AND provinsi = ? AND kabupaten_kota = ? AND id_ggdaerah <> ?");
        $dup->execute([$prov, $kabVal, $oldId]);
        if ($dup->fetch()) {
            flash_set('error', "Hanya boleh ada 1 GG Daerah tingkat Kabupaten/Kota untuk {$kabVal}, {$prov}.");
            redirect(base_url('gg_daerah/index.php'));
        }
    } else {
        $dup = $pdo->prepare("SELECT id_ggdaerah FROM GG_Daerah WHERE tingkat_ggd = 'Sekolah' AND provinsi = ? AND kabupaten_kota = ? AND sekolah = ? AND id_ggdaerah <> ?");
        $dup->execute([$prov, $kabVal, $sekolahVal, $oldId]);
        if ($dup->fetch()) {
            flash_set('error', "GG Daerah untuk sekolah {$sekolahVal} di {$kabVal} sudah terdaftar.");
            redirect(base_url('gg_daerah/index.php'));
        }
    }

    if ($oldId !== '') {
        $curStmt = $pdo->prepare('SELECT tingkat_ggd FROM GG_Daerah WHERE id_ggdaerah = ?');
        $curStmt->execute([$oldId]);
        $current = $curStmt->fetch();
        if (!$current) {
            flash_set('error', 'Data GG Daerah tidak ditemukan.');
            redirect(base_url('gg_daerah/index.php'));
        }
        $targetId = $current['tingkat_ggd'] !== $tingkat ? next_ggdaerah_id($pdo, $tingkat) : $oldId;
        $stmt = $pdo->prepare('UPDATE GG_Daerah SET id_ggdaerah = ?, tingkat_ggd = ?, nama_ggdaerah = ?, provinsi = ?, kabupaten_kota = ?, sekolah = ?, status_aktif = ? WHERE id_ggdaerah = ?');
        $stmt->execute([$targetId, $tingkat, $nama, $prov, $kabVal, $sekolahVal, $status, $oldId]);
    } else {
        $newId = next_ggdaerah_id($pdo, $tingkat);
        $stmt = $pdo->prepare('INSERT INTO GG_Daerah (id_ggdaerah, tingkat_ggd, nama_ggdaerah, provinsi, kabupaten_kota, sekolah, status_aktif) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$newId, $tingkat, $nama, $prov, $kabVal, $sekolahVal, $status]);
    }
    flash_set('success', 'Data GG Daerah berhasil disimpan.');
} catch (Throwable $e) {
    flash_set('error', $e->getMessage());
}

redirect(base_url('gg_daerah/index.php'));
