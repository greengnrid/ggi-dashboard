<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';
require_login();

$id = post_param('id_ggdaerah');
if ($id === '') {
    flash_set('error', 'ID GG Daerah tidak valid.');
    redirect(base_url('gg_daerah/index.php'));
}

try {
    db()->prepare('DELETE FROM GG_Daerah WHERE id_ggdaerah = ?')->execute([$id]);
    flash_set('success', 'Data GG Daerah berhasil dihapus.');
} catch (Throwable $e) {
    flash_set('error', $e instanceof PDOException
        ? 'GG Daerah tidak dapat dihapus karena masih terhubung dengan data Pengurus Daerah.'
        : $e->getMessage());
}

redirect(base_url('gg_daerah/index.php'));
