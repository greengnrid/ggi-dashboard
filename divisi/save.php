<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(base_url('divisi/index.php'));
}

$name = post_param('nama_divisi');
$level = post_param('tingkatan');
$parentId = post_param('id_induk');
$oldId = post_param('original_id');

if ($name === '' || !in_array($level, division_levels(), true)) {
    flash_set('error', 'Nama divisi dan tingkatan wajib diisi dengan benar.');
    redirect(base_url('divisi/index.php'));
}

$expectedParentLevel = division_parent_level($level);
$parentParam = $expectedParentLevel === null ? null : $parentId;

if ($expectedParentLevel !== null && $parentParam === '') {
    flash_set('error', "Divisi tingkat {$level} wajib memilih divisi atasan ({$expectedParentLevel}).");
    redirect(base_url('divisi/index.php'));
}

try {
    $pdo = db();

    if ($parentParam !== null) {
        $pStmt = $pdo->prepare('SELECT tingkatan FROM Divisi WHERE id_divisi = ?');
        $pStmt->execute([$parentParam]);
        $parentRow = $pStmt->fetch();
        if (!$parentRow || $parentRow['tingkatan'] !== $expectedParentLevel) {
            flash_set('error', "Divisi atasan harus bertingkat {$expectedParentLevel}.");
            redirect(base_url('divisi/index.php'));
        }
    }

    if ($oldId !== '') {
        $curStmt = $pdo->prepare('SELECT id_divisi, tingkatan, id_induk FROM Divisi WHERE id_divisi = ?');
        $curStmt->execute([$oldId]);
        $current = $curStmt->fetch();
        if (!$current) {
            flash_set('error', 'Divisi tidak ditemukan.');
            redirect(base_url('divisi/index.php'));
        }

        $hierarchyChanged = ($current['tingkatan'] !== $level) || ((string) $current['id_induk'] !== (string) $parentParam);
        if ($hierarchyChanged) {
            $childStmt = $pdo->prepare('SELECT COUNT(*) FROM Divisi WHERE id_induk = ?');
            $childStmt->execute([$oldId]);
            if ((int) $childStmt->fetchColumn() > 0) {
                flash_set('error', 'Tingkatan atau atasan tidak dapat diubah karena divisi ini masih memiliki divisi bawahan.');
                redirect(base_url('divisi/edit.php?id=' . rawurlencode($oldId)));
            }
            $newId = next_division_id($pdo, $parentParam);
            $uStmt = $pdo->prepare('UPDATE Divisi SET id_divisi = ?, nama_divisi = ?, tingkatan = ?, id_induk = ? WHERE id_divisi = ?');
            $uStmt->execute([$newId, $name, $level, $parentParam, $oldId]);
        } else {
            $uStmt = $pdo->prepare('UPDATE Divisi SET nama_divisi = ? WHERE id_divisi = ?');
            $uStmt->execute([$name, $oldId]);
        }
    } else {
        $newId = next_division_id($pdo, $parentParam);
        $iStmt = $pdo->prepare('INSERT INTO Divisi (id_divisi, nama_divisi, tingkatan, id_induk) VALUES (?, ?, ?, ?)');
        $iStmt->execute([$newId, $name, $level, $parentParam]);
    }

    flash_set('success', 'Data divisi berhasil disimpan.');
} catch (Throwable $e) {
    flash_set('error', $e instanceof PDOException ? 'Nama divisi pada tingkatan tersebut sudah digunakan atau data tidak valid.' : $e->getMessage());
}

redirect(base_url('divisi/index.php'));
