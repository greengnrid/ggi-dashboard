<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
$pdo = db();
$page_title = 'Data Divisi';
$page_description = 'Kelola entitas divisi, tingkatan jabatan, dan hierarki pertanggungjawaban.';
$q = query_param('q');
$sql = 'SELECT d.*, parent.nama_divisi AS parent_nama, parent.tingkatan AS parent_tingkatan, COUNT(p.id_pengurus) AS jumlah
        FROM Divisi d
        LEFT JOIN Divisi parent ON parent.id_divisi = d.id_induk
        LEFT JOIN Pengurus p ON p.id_divisi = d.id_divisi
        WHERE d.id_divisi LIKE ? OR d.nama_divisi LIKE ? OR d.tingkatan LIKE ?
        GROUP BY d.id_divisi, d.nama_divisi, d.tingkatan, d.id_induk, parent.nama_divisi, parent.tingkatan';
$stmt = $pdo->prepare($sql);
$stmt->execute(["%$q%", "%$q%", "%$q%"]);
$divisions = $stmt->fetchAll();
sort_divisions_hierarchy($divisions);

$levelBadge = [
    'President Director' => 'bg-purple-50 text-purple-800',
    'Department' => 'bg-sky-50 text-sky-800',
    'General Manager' => 'bg-amber-50 text-amber-800',
    'Section' => 'bg-slate-100 text-slate-700',
];

require __DIR__ . '/../layout/header.php';
?>
<div class="card p-4 sm:p-5 mb-5">
  <form method="get" class="flex flex-wrap items-center gap-2">
    <input class="input flex-1 min-w-[220px]" name="q" value="<?= e($q) ?>" placeholder="Cari ID, nama divisi, atau tingkatan...">
    <button class="btn btn-primary btn-sm">Cari</button>
    <a class="btn btn-secondary btn-sm" href="<?= e(base_url('divisi/index.php')) ?>">Reset</a>
    <a class="btn btn-primary btn-sm ml-auto" href="<?= e(base_url('divisi/create.php')) ?>">+ Tambah Divisi</a>
  </form>
</div>

<div class="card overflow-hidden">
  <div class="overflow-x-auto">
    <table class="table">
      <thead>
        <tr>
          <th>ID Divisi</th>
          <th>Nama Divisi</th>
          <th>Tingkatan</th>
          <th>Bertanggung Jawab Kepada</th>
          <th>Pengurus Terkait</th>
          <th class="text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$divisions): ?>
          <tr><td colspan="6" class="text-center text-slate-500 py-10">Belum ada divisi yang cocok.</td></tr>
        <?php endif; ?>
        <?php foreach ($divisions as $d):
          $depth = substr_count((string)$d['id_divisi'], '.');
          $badgeClass = $levelBadge[$d['tingkatan']] ?? 'bg-slate-100 text-slate-700';
        ?>
          <tr>
            <td><span class="font-mono text-xs font-semibold px-2 py-1 rounded-md bg-slate-100 text-slate-700"><?= e($d['id_divisi']) ?></span></td>
            <td>
              <div class="flex items-center gap-1.5" style="padding-left: <?= $depth * 14 ?>px;">
                <?php if ($depth > 0): ?><span class="text-slate-300 text-xs">└</span><?php endif; ?>
                <strong class="text-slate-900"><?= e($d['nama_divisi']) ?></strong>
              </div>
            </td>
            <td>
              <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold <?= $badgeClass ?>">
                <?= e($d['tingkatan']) ?>
              </span>
            </td>
            <td class="text-xs text-slate-600">
              <?php if ($d['id_induk']): ?>
                <span class="font-mono text-slate-500"><?= e($d['id_induk']) ?></span> · <?= e($d['parent_nama']) ?>
              <?php else: ?>
                <span class="text-slate-400 italic">Puncak Organisasi</span>
              <?php endif; ?>
            </td>
            <td>
              <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800">
                <?= (int)$d['jumlah'] ?> pengurus
              </span>
            </td>
            <td>
              <div class="flex justify-end gap-2">
                <a class="btn btn-secondary btn-sm" href="<?= e(base_url('divisi/edit.php?id=' . rawurlencode($d['id_divisi']))) ?>">Ubah</a>
                <form method="post" action="<?= e(base_url('divisi/delete.php')) ?>" onsubmit="return confirm('Yakin ingin menghapus divisi ini? Jika masih memiliki bawahan atau pengurus, hapus akan dibatalkan.')">
                  <input type="hidden" name="id_divisi" value="<?= e($d['id_divisi']) ?>">
                  <button class="btn btn-danger btn-sm">Hapus</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
