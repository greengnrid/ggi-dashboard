<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
$pdo = db();
$page_title = 'Data GG Daerah';
$page_description = 'Informasi umum GG Daerah beserta hierarki Provinsi → Kabupaten/Kota → Sekolah.';

$q = query_param('q');
$provFilter = query_param('provinsi');
$statusFilter = query_param('status');
$tingkatFilter = query_param('tingkat');
$where = [];
$params = [];

if ($q !== '') {
    $where[] = '(g.id_ggdaerah LIKE ? OR g.nama_ggdaerah LIKE ? OR g.kabupaten_kota LIKE ? OR g.sekolah LIKE ? OR g.provinsi LIKE ?)';
    array_push($params, ...array_fill(0, 5, "%$q%"));
}
if ($provFilter !== '') {
    $where[] = 'g.provinsi = ?';
    $params[] = $provFilter;
}
if (in_array($statusFilter, ['Aktif', 'Nonaktif'], true)) {
    $where[] = 'g.status_aktif = ?';
    $params[] = $statusFilter;
}
if (in_array($tingkatFilter, array_keys(ggdaerah_levels()), true)) {
    $where[] = 'g.tingkat_ggd = ?';
    $params[] = $tingkatFilter;
}

$sql = 'SELECT g.*, COUNT(pd.id_pengurus) AS jumlah_pengurus
        FROM GG_Daerah g
        LEFT JOIN Pengurus_Daerah pd ON pd.id_ggdaerah = g.id_ggdaerah'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
    . ' GROUP BY g.id_ggdaerah, g.tingkat_ggd, g.nama_ggdaerah, g.provinsi, g.kabupaten_kota, g.sekolah, g.status_aktif, g.created_at
        ORDER BY g.provinsi, g.tingkat_ggd, g.kabupaten_kota, g.nama_ggdaerah';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$regions = $stmt->fetchAll();

$allProvinces = array_keys(wilayah_indonesia());
require __DIR__ . '/../layout/header.php';
?>

<div class="card p-4 sm:p-5 mb-5">
  <form method="get" class="grid gap-3 md:grid-cols-12 items-end">
    <div class="md:col-span-4">
      <label class="field-label" for="filter-q">Kata Kunci</label>
      <input id="filter-q" class="input" name="q" value="<?= e($q) ?>" placeholder="Cari nama GG Daerah, kabupaten/kota, atau sekolah...">
    </div>
    <div class="md:col-span-3">
      <label class="field-label" for="filter-provinsi">Provinsi</label>
      <select id="filter-provinsi" class="select" name="provinsi">
        <option value="">Semua Provinsi (38)</option>
        <?php foreach ($allProvinces as $prov): ?>
          <option value="<?= e($prov) ?>" <?= $provFilter === $prov ? 'selected' : '' ?>><?= e($prov) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="md:col-span-3">
      <label class="field-label" for="filter-tingkat">Tingkat</label>
      <select id="filter-tingkat" class="select" name="tingkat">
        <option value="">Semua Tingkat</option>
        <?php foreach (array_keys(ggdaerah_levels()) as $lvl): ?>
          <option value="<?= e($lvl) ?>" <?= $tingkatFilter === $lvl ? 'selected' : '' ?>><?= e($lvl) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="md:col-span-2">
      <label class="field-label" for="filter-status">Status</label>
      <select id="filter-status" class="select" name="status">
        <option value="">Semua</option>
        <?php foreach (['Aktif', 'Nonaktif'] as $st): ?>
          <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="md:col-span-12 flex flex-wrap items-center gap-2 pt-1">
      <button class="btn btn-primary btn-sm">Terapkan</button>
      <a class="btn btn-secondary btn-sm" href="<?= e(base_url('gg_daerah/index.php')) ?>">Reset</a>
      <span class="text-xs font-medium text-slate-500 ml-1">Menampilkan <strong><?= count($regions) ?></strong> GG Daerah</span>
      <a class="btn btn-primary btn-sm ml-auto" href="<?= e(base_url('gg_daerah/create.php')) ?>">+ Tambah</a>
    </div>
  </form>
</div>

<div class="card overflow-hidden">
  <div class="overflow-x-auto">
    <table class="table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Tingkat</th>
          <th>Nama GG Daerah</th>
          <th>Provinsi</th>
          <th>Kabupaten / Kota</th>
          <th>Sekolah</th>
          <th>Pengurus</th>
          <th>Status</th>
          <th class="text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$regions): ?>
          <tr><td colspan="9" class="text-center text-slate-500 py-10">Belum ada data GG Daerah yang cocok.</td></tr>
        <?php endif; ?>
        <?php foreach ($regions as $r): ?>
          <tr>
            <td><span class="font-mono text-xs font-semibold px-2 py-1 rounded-md bg-slate-100 text-slate-700"><?= e($r['id_ggdaerah']) ?></span></td>
            <td><span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-sky-50 text-sky-800"><?= e($r['tingkat_ggd']) ?></span></td>
            <td><strong class="text-slate-900"><?= e($r['nama_ggdaerah']) ?></strong></td>
            <td class="text-slate-700"><?= e($r['provinsi']) ?></td>
            <td class="text-slate-700"><?= $r['kabupaten_kota'] ? e($r['kabupaten_kota']) : '<span class="text-slate-400 italic">-</span>' ?></td>
            <td class="text-slate-700"><?= $r['sekolah'] ? e($r['sekolah']) : '<span class="text-slate-400 italic">-</span>' ?></td>
            <td>
              <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800">
                <?= (int)$r['jumlah_pengurus'] ?> pengurus
              </span>
            </td>
            <td>
              <span class="badge <?= $r['status_aktif'] === 'Aktif' ? 'badge-active' : 'badge-inactive' ?>">
                <?= e($r['status_aktif']) ?>
              </span>
            </td>
            <td>
              <div class="flex justify-end gap-2">
                <a class="btn btn-secondary btn-sm" href="<?= e(base_url('gg_daerah/edit.php?id=' . rawurlencode($r['id_ggdaerah']))) ?>">Ubah</a>
                <form method="post" action="<?= e(base_url('gg_daerah/delete.php')) ?>" onsubmit="return confirm('Yakin ingin menghapus GG Daerah ini? Jika masih terhubung pengurus daerah, hapus akan dibatalkan.')">
                  <input type="hidden" name="id_ggdaerah" value="<?= e($r['id_ggdaerah']) ?>">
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
