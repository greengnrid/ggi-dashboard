<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
$pdo = db();
$id = query_param('id');
$stmt = $pdo->prepare('SELECT * FROM Pengurus WHERE id_pengurus = ?');
$stmt->execute([$id]);
$p = $stmt->fetch();
if (!$p) {
    flash_set('error', 'Pengurus tidak ditemukan.');
    redirect(base_url('pengurus/index.php'));
}
$ppStmt = $pdo->prepare('SELECT * FROM Pengurus_Pusat WHERE id_pengurus = ?');
$ppStmt->execute([$id]);
$pp = $ppStmt->fetch();

$concStmt = $pdo->prepare('SELECT id_divisi, jabatan FROM Pengurus_Pusat_Jabatan WHERE id_pengurus = ? ORDER BY id');
$concStmt->execute([$id]);
$concRoles = $concStmt->fetchAll();

$pdStmt = $pdo->prepare('SELECT * FROM Pengurus_Daerah WHERE id_pengurus = ?');
$pdStmt->execute([$id]);
$pd = $pdStmt->fetch();

$page_title = 'Edit Pengurus';
$page_description = 'Perbarui kategori, data umum, divisi, dan jabatan kepengurusan.';
require __DIR__ . '/form.php';
