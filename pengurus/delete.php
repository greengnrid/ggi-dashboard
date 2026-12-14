<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect(base_url('pengurus/index.php')); }
$id=post_param('id');
if ($id==='') { flash_set('error','ID tidak valid.'); redirect(base_url('pengurus/index.php')); }
$pdo=db();
try {
  $stmt=$pdo->prepare('SELECT 1 FROM Pengurus WHERE id_pengurus=?'); $stmt->execute([$id]);
  if (!$stmt->fetch()) throw new RuntimeException('Pengurus tidak ditemukan.');
  $pdo->prepare('DELETE FROM Pengurus WHERE id_pengurus=?')->execute([$id]);
  flash_set('success','Pengurus berhasil dihapus.');
} catch (Throwable $ex) {
  flash_set('error',$ex->getCode()==='23000' ? 'Hapus dibatalkan karena data masih memiliki relasi atau evaluasi kinerja.' : $ex->getMessage());
}
redirect(base_url('pengurus/index.php'));
