<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(base_url('pengurus/index.php'));
}

$category = post_param('kategori');
$editId = post_param('id');
$isEdit = $editId !== '';
$tahunBergabung = post_param('tahun_bergabung');
$domProv = post_param('domisili_provinsi');
$domKab = post_param('domisili_kabupaten');
$domisili = ($domKab !== '' && $domProv !== '') ? ($domKab . ', ' . $domProv) : '';

$general = [
    post_param('nama_lengkap'),
    post_param('instansi'),
    $domisili,
    post_param('email'),
    post_param('no_hp'),
    $tahunBergabung,
    post_param('status_aktif'),
];

$errors = [];
if (!in_array($category, ['Pusat', 'Daerah'], true)) {
    $errors[] = 'Pilih kategori kepengurusan terlebih dahulu.';
}
$wilayah = wilayah_indonesia();
if ($domProv === '' || $domKab === '' || !isset($wilayah[$domProv]) || !in_array($domKab, $wilayah[$domProv], true)) {
    $errors[] = 'Pilih provinsi dan kabupaten/kota domisili dengan valid.';
}
foreach ($general as $v) {
    if ($v === '') {
        $errors[] = 'Lengkapi seluruh data umum pengurus.';
        break;
    }
}
if (!ctype_digit($tahunBergabung) || (int)$tahunBergabung < 2000 || (int)$tahunBergabung > 2099) {
    $errors[] = 'Tahun bergabung harus berupa angka 4 digit (2000–2099).';
}
if (!filter_var($general[3], FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Format email tidak valid.';
}
if (!in_array($general[6], ['Aktif', 'Nonaktif'], true)) {
    $errors[] = 'Status tidak valid.';
}

$idDivisi = null;
$jabatanPusat = post_param('jabatan');
$emailOrg = post_param('email_org');
$idGgDaerah = post_param('id_ggdaerah');

if ($category === 'Pusat') {
    $idDivisi = post_param('id_divisi');
    if ($idDivisi === '' || $emailOrg === '' || $jabatanPusat === '') {
        $errors[] = 'Divisi, jabatan, dan email organisasi wajib diisi untuk Pengurus Pusat.';
    }
} elseif ($category === 'Daerah') {
    if ($idGgDaerah === '' || post_param('divisi_daerah') === '' || post_param('jabatan_daerah') === '') {
        $errors[] = 'Lengkapi pilihan GG Daerah, divisi, dan jabatan Pengurus Daerah.';
    }
}

if ($errors) {
    foreach ($errors as $e) {
        flash_set('error', $e);
    }
    redirect(base_url('pengurus/index.php'));
}

try {
    $pdo = db();

    $concEntries = [];
    if ($category === 'Pusat') {
        $divStmt = $pdo->prepare('SELECT tingkatan FROM Divisi WHERE id_divisi = ?');
        $divStmt->execute([$idDivisi]);
        $divRow = $divStmt->fetch();
        if (!$divRow) {
            throw new RuntimeException('Divisi pusat yang dipilih tidak ditemukan.');
        }
        $allowedRoles = division_roles_map()[$divRow['tingkatan']] ?? [];
        if (!in_array($jabatanPusat, $allowedRoles, true)) {
            throw new RuntimeException('Jabatan tidak sesuai dengan tingkatan divisi yang dipilih.');
        }

        $concDivs = $_POST['conc_divisi'] ?? [];
        $concJobs = $_POST['conc_jabatan'] ?? [];
        $seenPairs = [$idDivisi . '|' . $jabatanPusat => true];

        if (is_array($concDivs) && is_array($concJobs)) {
            foreach ($concDivs as $idx => $cDivRaw) {
                $cDiv = trim((string)$cDivRaw);
                $cJob = trim((string)($concJobs[$idx] ?? ''));
                if ($cDiv === '' && $cJob === '') {
                    continue;
                }
                if ($cDiv === '' || $cJob === '') {
                    throw new RuntimeException('Lengkapi divisi dan jabatan pada seluruh baris Jabatan Lainnya (Conc.).');
                }
                $divStmt->execute([$cDiv]);
                $cDivRow = $divStmt->fetch();
                if (!$cDivRow) {
                    throw new RuntimeException('Divisi pada Jabatan Lainnya (Conc.) tidak ditemukan.');
                }
                $cAllowed = division_roles_map()[$cDivRow['tingkatan']] ?? [];
                if (!in_array($cJob, $cAllowed, true)) {
                    throw new RuntimeException("Jabatan {$cJob} (Conc.) tidak sesuai dengan tingkatan divisi yang dipilih.");
                }
                $pairKey = $cDiv . '|' . $cJob;
                if (isset($seenPairs[$pairKey])) {
                    throw new RuntimeException('Terdapat duplikasi divisi & jabatan pada Jabatan Lainnya (Conc.).');
                }
                $seenPairs[$pairKey] = true;
                $concEntries[] = [$cDiv, $cJob];
            }
        }

        $roleLimits = [
            'President' => 1,
            'Director' => 1,
            'General Manager' => 1,
            'Manager' => 1,
            'Deputy General Manager' => 3,
            'Deputy Manager' => 3,
            'Advisor' => 2,
        ];
        if ($general[6] === 'Aktif') {
            $rolesToCheck = array_merge([[$idDivisi, $jabatanPusat]], $concEntries);
            $primarySeatStmt = $pdo->prepare(
                "SELECT COUNT(*)
                 FROM Pengurus p
                 JOIN Pengurus_Pusat pp ON pp.id_pengurus = p.id_pengurus
                 WHERE p.kategori = 'Pusat'
                   AND p.status_aktif = 'Aktif'
                   AND p.id_divisi = ?
                   AND pp.jabatan = ?
                   AND p.id_pengurus <> ?"
            );
            $concSeatStmt = $pdo->prepare(
                "SELECT COUNT(*)
                 FROM Pengurus_Pusat_Jabatan ppj
                 JOIN Pengurus p ON p.id_pengurus = ppj.id_pengurus
                 WHERE p.kategori = 'Pusat'
                   AND p.status_aktif = 'Aktif'
                   AND ppj.id_divisi = ?
                   AND ppj.jabatan = ?
                   AND ppj.id_pengurus <> ?"
            );
            $excludeId = $isEdit ? $editId : '';
            foreach ($rolesToCheck as [$chkDiv, $chkJob]) {
                if (!isset($roleLimits[$chkJob])) {
                    continue;
                }
                $limit = $roleLimits[$chkJob];
                $primarySeatStmt->execute([$chkDiv, $chkJob, $excludeId]);
                $concSeatStmt->execute([$chkDiv, $chkJob, $excludeId]);
                $activeCount = (int)$primarySeatStmt->fetchColumn() + (int)$concSeatStmt->fetchColumn();
                if ($activeCount >= $limit) {
                    throw new RuntimeException("Jabatan {$chkJob} pada divisi tersebut sudah mencapai batas maksimal ({$limit} orang aktif).");
                }
            }
        }
    }

    $pdo->beginTransaction();
    $general[5] = (int)$tahunBergabung;
    $rowValues = [$idDivisi, ...$general, $category];

    if ($isEdit) {
        $id = $editId;
        $check = $pdo->prepare('SELECT id_pengurus FROM Pengurus WHERE id_pengurus = ?');
        $check->execute([$id]);
        if (!$check->fetch()) {
            throw new RuntimeException('Pengurus tidak ditemukan.');
        }
        $stmt = $pdo->prepare('UPDATE Pengurus SET id_divisi = ?, nama_lengkap = ?, instansi = ?, domisili = ?, email = ?, no_hp = ?, tahun_bergabung = ?, status_aktif = ?, kategori = ? WHERE id_pengurus = ?');
        $stmt->execute([...$rowValues, $id]);
    } else {
        $id = next_pengurus_id($pdo, $category, (int)$tahunBergabung);
        $stmt = $pdo->prepare('INSERT INTO Pengurus (id_pengurus, id_divisi, nama_lengkap, instansi, domisili, email, no_hp, tahun_bergabung, status_aktif, kategori) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$id, ...$rowValues]);
    }

    $pdo->prepare('DELETE FROM Pengurus_Pusat WHERE id_pengurus = ?')->execute([$id]);
    $pdo->prepare('DELETE FROM Pengurus_Daerah WHERE id_pengurus = ?')->execute([$id]);

    if ($category === 'Pusat') {
        $manager = resolve_auto_manager($pdo, $idDivisi, $jabatanPusat, $id);
        $stmt = $pdo->prepare('INSERT INTO Pengurus_Pusat (id_pengurus, email_org, jabatan, id_manager) VALUES (?, ?, ?, ?)');
        $stmt->execute([$id, $emailOrg, $jabatanPusat, $manager]);
        if ($concEntries) {
            $concInsert = $pdo->prepare('INSERT INTO Pengurus_Pusat_Jabatan (id_pengurus, id_divisi, jabatan, is_concurrent) VALUES (?, ?, ?, 1)');
            foreach ($concEntries as [$cDiv, $cJob]) {
                $concInsert->execute([$id, $cDiv, $cJob]);
            }
        }
    } else {
        $ggdCheck = $pdo->prepare('SELECT id_ggdaerah FROM GG_Daerah WHERE id_ggdaerah = ?');
        $ggdCheck->execute([$idGgDaerah]);
        if (!$ggdCheck->fetch()) {
            throw new RuntimeException('GG Daerah yang dipilih tidak ditemukan.');
        }
        $stmt = $pdo->prepare('INSERT INTO Pengurus_Daerah (id_pengurus, id_ggdaerah, divisi, jabatan) VALUES (?, ?, ?, ?)');
        $stmt->execute([$id, $idGgDaerah, post_param('divisi_daerah'), post_param('jabatan_daerah')]);
    }

    $pdo->commit();
    flash_set('success', $isEdit ? 'Data pengurus berhasil diperbarui.' : "Pengurus berhasil ditambahkan (ID: {$id}).");
} catch (Throwable $ex) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $msg = $ex instanceof PDOException && (string) $ex->getCode() === '23000'
        ? 'Data duplikat atau relasi tidak valid. Periksa ID/email/divisi dan pilihan manager.'
        : $ex->getMessage();
    flash_set('error', $msg);
}

redirect(base_url('pengurus/index.php'));
