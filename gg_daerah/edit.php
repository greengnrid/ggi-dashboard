<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
$id = query_param('id');
$stmt = db()->prepare('SELECT * FROM GG_Daerah WHERE id_ggdaerah = ?');
$stmt->execute([$id]);
$region = $stmt->fetch();
if (!$region) {
    flash_set('error', 'Data GG Daerah tidak ditemukan.');
    redirect(base_url('gg_daerah/index.php'));
}
require __DIR__ . '/form.php';
