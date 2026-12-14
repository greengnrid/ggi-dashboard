<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';
require_login();
$id=post_param('id_divisi');
if($id==='') { flash_set('error','ID divisi tidak valid.'); redirect(base_url('divisi/index.php')); }
try {
  $pdo=db(); $pdo->prepare('DELETE FROM Divisi WHERE id_divisi=?')->execute([$id]);
  flash_set('success','Divisi berhasil dihapus.');
} catch (Throwable $e) {
  flash_set('error',$e instanceof PDOException ? 'Divisi tidak dapat dihapus karena masih memiliki divisi bawahan atau data pengurus terkait.' : $e->getMessage());
}
redirect(base_url('divisi/index.php'));
