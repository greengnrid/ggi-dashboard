<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
$pdo = db();
$page_title = 'Tambah Pengurus';
$page_description = 'Pilih kategori kepengurusan terlebih dahulu, lalu lengkapi data umum dan detail jabatan.';
require __DIR__ . '/form.php';
