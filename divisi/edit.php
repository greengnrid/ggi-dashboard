<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
$id = query_param('id');
$stmt = db()->prepare('SELECT * FROM Divisi WHERE id_divisi=?');
$stmt->execute([$id]);
$division = $stmt->fetch();
if (!$division) { flash_set('error','Divisi tidak ditemukan.'); redirect(base_url('divisi/index.php')); }
require __DIR__ . '/form.php';
