<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
$page_title = 'Data Pengurus';
$page_description = 'Cari, filter, tambah, ubah, atau hapus data pengurus GGI.';
$pdo = db();
$q = query_param('q');
$divisi = query_param('divisi');
$kategori = query_param('kategori');
$status = query_param('status');
$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(p.nama_lengkap LIKE ? OR p.email LIKE ? OR p.instansi LIKE ? OR p.id_pengurus LIKE ?)';
    array_push($params, ...array_fill(0, 4, "%$q%"));
}
if ($divisi !== '') {
    $where[] = 'p.id_divisi = ?';
    $params[] = $divisi;
}
if (in_array($kategori, ['Pusat', 'Daerah'], true)) {
    $where[] = 'p.kategori = ?';
    $params[] = $kategori;
}
if (in_array($status, ['Aktif', 'Nonaktif'], true)) {
    $where[] = 'p.status_aktif = ?';
    $params[] = $status;
}
$sql = "SELECT p.*, COALESCE(d.nama_divisi, pd.divisi) AS nama_divisi, COALESCE(pp.jabatan, pd.jabatan) jabatan FROM Pengurus p LEFT JOIN Divisi d ON d.id_divisi=p.id_divisi LEFT JOIN Pengurus_Pusat pp ON pp.id_pengurus=p.id_pengurus LEFT JOIN Pengurus_Daerah pd ON pd.id_pengurus=p.id_pengurus" . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY p.created_at DESC, p.nama_lengkap';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$people = $stmt->fetchAll();
$concByPerson = [];
foreach ($pdo->query('SELECT ppj.id_pengurus, ppj.jabatan, d.nama_divisi FROM Pengurus_Pusat_Jabatan ppj JOIN Divisi d ON d.id_divisi = ppj.id_divisi ORDER BY ppj.id') as $cr) {
    $concByPerson[$cr['id_pengurus']][] = $cr;
}
$divisions = $pdo->query('SELECT id_divisi, nama_divisi, tingkatan FROM Divisi')->fetchAll();
sort_divisions_hierarchy($divisions);
require __DIR__ . '/../layout/header.php';
?>
<div class="card p-4 sm:p-5 mb-5">
  <form class="grid gap-3 md:grid-cols-12 items-end" method="get">
    <div class="md:col-span-5">
      <label class="field-label" for="filter-q">Kata Kunci</label>
      <input id="filter-q" class="input" name="q" value="<?= e($q) ?>" placeholder="Cari nama, instansi, email, atau ID...">
    </div>
    <div class="md:col-span-3">
      <label class="field-label" for="filter-divisi">Divisi</label>
      <select id="filter-divisi" class="select" name="divisi">
        <option value="">Semua divisi</option>
        <?php foreach ($divisions as $d): ?>
          <option value="<?= e($d['id_divisi']) ?>" <?= $divisi === $d['id_divisi'] ? 'selected' : '' ?>><?= e($d['id_divisi'] . ' — [' . $d['tingkatan'] . '] ' . $d['nama_divisi']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="md:col-span-2">
      <label class="field-label" for="filter-kategori">Kategori</label>
      <select id="filter-kategori" class="select" name="kategori">
        <option value="">Semua</option>
        <?php foreach (['Pusat', 'Daerah'] as $v): ?>
          <option <?= $kategori === $v ? 'selected' : '' ?>><?= $v ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="md:col-span-2">
      <label class="field-label" for="filter-status">Status</label>
      <select id="filter-status" class="select" name="status">
        <option value="">Semua</option>
        <?php foreach (['Aktif', 'Nonaktif'] as $v): ?>
          <option <?= $status === $v ? 'selected' : '' ?>><?= $v ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="md:col-span-12 flex flex-wrap items-center gap-2 pt-1">
      <button class="btn btn-primary btn-sm">Terapkan Filter</button>
      <a class="btn btn-secondary btn-sm" href="<?= e(base_url('pengurus/index.php')) ?>">Reset</a>
      <span class="text-xs font-medium text-slate-500 ml-1">Menampilkan <strong><?= count($people) ?></strong> pengurus</span>
      <a class="btn btn-primary btn-sm ml-auto" href="<?= e(base_url('pengurus/create.php')) ?>">+ Tambah Pengurus</a>
    </div>
  </form>
</div>

<div class="card overflow-hidden">
  <div class="overflow-x-auto">
    <table class="table">
      <thead>
        <tr>
          <th>Pengurus</th>
          <th>Divisi</th>
          <th>Kategori</th>
          <th>Jabatan</th>
          <th>Status</th>
          <th class="text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$people): ?>
          <tr><td colspan="6" class="text-center text-slate-500 py-10">Tidak ada data pengurus yang cocok dengan filter.</td></tr>
        <?php endif; ?>
        <?php foreach ($people as $p):
          $initials = strtoupper(substr(trim($p['nama_lengkap']), 0, 2));
        ?>
          <tr>
            <td>
              <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold flex items-center justify-center shrink-0"><?= e($initials) ?></div>
                <div>
                  <div class="font-semibold text-slate-900"><?= e($p['nama_lengkap']) ?></div>
                  <div class="text-xs text-slate-500">
                    <span class="font-mono text-slate-600"><?= e($p['id_pengurus']) ?></span>
                    &bull; <?= e($p['instansi']) ?>
                    &bull; Gabung <?= e((string)$p['tahun_bergabung']) ?>
                  </div>
                </div>
              </div>
            </td>
            <td class="text-slate-700"><?= e($p['nama_divisi']) ?></td>
            <td><span class="badge <?= $p['kategori'] === 'Pusat' ? 'badge-pusat' : 'badge-daerah' ?>"><?= e($p['kategori']) ?></span></td>
            <td class="text-slate-700">
              <div><?= e($p['jabatan']) ?></div>
              <?php foreach ($concByPerson[$p['id_pengurus']] ?? [] as $cr): ?>
                <div class="text-xs text-amber-700 mt-0.5">+ <?= e($cr['jabatan']) ?> (Conc.) &middot; <?= e($cr['nama_divisi']) ?></div>
              <?php endforeach; ?>
            </td>
            <td>
              <span class="badge <?= $p['status_aktif'] === 'Aktif' ? 'badge-active' : 'badge-inactive' ?>">
                <span class="w-1.5 h-1.5 rounded-full <?= $p['status_aktif'] === 'Aktif' ? 'bg-emerald-600' : 'bg-red-600' ?>"></span>
                <?= e($p['status_aktif']) ?>
              </span>
            </td>
            <td>
              <div class="flex justify-end gap-2">
                <a class="btn btn-secondary btn-sm" href="<?= e(base_url('pengurus/edit.php?id=' . rawurlencode($p['id_pengurus']))) ?>">Edit</a>
                <form method="post" action="<?= e(base_url('pengurus/delete.php')) ?>" onsubmit="return confirm('Yakin ingin menghapus pengurus ini?')">
                  <input type="hidden" name="id" value="<?= e($p['id_pengurus']) ?>">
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
