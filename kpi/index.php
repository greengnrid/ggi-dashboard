<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';
$authUser = require_login();
$pdo = db();

$q = query_param('q');
$divisi = query_param('divisi');
$periode = query_param('periode');

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(k.no_kpi LIKE ? OR k.deskripsi_target LIKE ? OR d.nama_divisi LIKE ?)';
    array_push($params, "%$q%", "%$q%", "%$q%");
}
if ($divisi !== '') {
    $where[] = 'k.id_divisi = ?';
    $params[] = $divisi;
}
if ($periode !== '') {
    $where[] = 'k.periode = ?';
    $params[] = $periode;
}

$sql = "SELECT k.*, d.nama_divisi, d.tingkatan,
               COUNT(t.id_tugas) AS jumlah_tugas,
               SUM(CASE WHEN t.status_penyelesaian = 'Selesai' THEN 1 ELSE 0 END) AS tugas_selesai
        FROM Jobdesk_KPI k
        JOIN Divisi d ON d.id_divisi = k.id_divisi
        LEFT JOIN Tugas t ON t.id_divisi = k.id_divisi AND t.no_kpi = k.no_kpi"
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
    . ' GROUP BY k.id_divisi, k.no_kpi, k.periode, k.deskripsi_target, k.persentase_tercapai, d.nama_divisi, d.tingkatan';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$kpis = $stmt->fetchAll();
usort($kpis, static function (array $a, array $b): int {
    $c = strnatcmp((string) $a['id_divisi'], (string) $b['id_divisi']);
    return $c !== 0 ? $c : strnatcmp((string) $a['no_kpi'], (string) $b['no_kpi']);
});

$divisions = $pdo->query('SELECT id_divisi, nama_divisi, tingkatan FROM Divisi')->fetchAll();
sort_divisions_hierarchy($divisions);
$periods = $pdo->query('SELECT DISTINCT periode FROM Jobdesk_KPI ORDER BY periode DESC')->fetchAll(PDO::FETCH_COLUMN);

$manageableDivs = user_manageable_kpi_divisions($pdo, $authUser);
$canCreateAny = count($manageableDivs) > 0;

$totalKpi = count($kpis);
$avgPct = $totalKpi > 0 ? round(array_sum(array_map(static fn($r) => (float) $r['persentase_tercapai'], $kpis)) / $totalKpi, 1) : 0;
$achievedCount = count(array_filter($kpis, static fn($r) => (float) $r['persentase_tercapai'] >= 80));

$page_title = 'KPI Divisi';
$page_description = 'Pantau target dan capaian Key Performance Indicator (Jobdesk_KPI) per divisi. Manager & Director dapat mengelola KPI divisi di bawah naungannya.';
require __DIR__ . '/../layout/header.php';
?>
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
  <div class="card p-4 sm:p-5">
    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total KPI Ditampilkan</p>
    <p class="mt-1.5 text-2xl font-extrabold text-slate-900"><?= $totalKpi ?></p>
  </div>
  <div class="card p-4 sm:p-5">
    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Rata-rata Capaian</p>
    <p class="mt-1.5 text-2xl font-extrabold text-emerald-700"><?= $avgPct ?>%</p>
  </div>
  <div class="card p-4 sm:p-5">
    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">KPI Tercapai (&ge; 80%)</p>
    <p class="mt-1.5 text-2xl font-extrabold text-slate-900"><?= $achievedCount ?></p>
  </div>
</div>

<div class="card p-4 sm:p-5 mb-5">
  <form method="get" class="grid gap-3 md:grid-cols-12 items-end">
    <div class="md:col-span-5">
      <label class="field-label" for="kpi-q">Kata Kunci</label>
      <input id="kpi-q" name="q" value="<?= e($q) ?>" placeholder="Cari nomor KPI, target, atau nama divisi..." class="input">
    </div>
    <div class="md:col-span-4">
      <label class="field-label" for="kpi-div">Divisi</label>
      <select id="kpi-div" name="divisi" class="select">
        <option value="">Semua divisi</option>
        <?php foreach ($divisions as $d): ?>
          <option value="<?= e($d['id_divisi']) ?>" <?= $divisi === $d['id_divisi'] ? 'selected' : '' ?>>
            <?= e($d['id_divisi'] . ' — [' . $d['tingkatan'] . '] ' . $d['nama_divisi']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="md:col-span-3">
      <label class="field-label" for="kpi-periode">Periode</label>
      <select id="kpi-periode" name="periode" class="select">
        <option value="">Semua periode</option>
        <?php foreach ($periods as $per): ?>
          <option value="<?= e($per) ?>" <?= $periode === $per ? 'selected' : '' ?>><?= e($per) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="md:col-span-12 flex flex-wrap items-center gap-2 pt-1">
      <button class="btn btn-primary btn-sm">Terapkan Filter</button>
      <a class="btn btn-secondary btn-sm" href="<?= e(base_url('kpi/index.php')) ?>">Reset</a>
      <?php if (!$canCreateAny): ?>
        <span class="text-xs text-slate-500 ml-1">Mode: <strong>View Only</strong> (hanya Manager / Director / Admin yang dapat input KPI)</span>
      <?php endif; ?>
      <?php if ($canCreateAny): ?>
        <a class="btn btn-primary btn-sm ml-auto" href="<?= e(base_url('kpi/create.php')) ?>">+ Tambah KPI</a>
      <?php endif; ?>
    </div>
  </form>
</div>

<div class="card overflow-hidden">
  <div class="overflow-x-auto">
    <table class="table">
      <thead>
        <tr>
          <th>Divisi</th>
          <th>No. KPI</th>
          <th>Periode</th>
          <th>Deskripsi Target</th>
          <th>Capaian</th>
          <th>Tugas Terkait</th>
          <th class="text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$kpis): ?>
          <tr><td colspan="7" class="text-center text-slate-500 py-10">Belum ada data KPI yang sesuai.</td></tr>
        <?php endif; ?>
        <?php foreach ($kpis as $k):
          $pct = (float) $k['persentase_tercapai'];
          $barColor = $pct >= 80 ? 'bg-emerald-600' : ($pct >= 50 ? 'bg-amber-500' : 'bg-rose-500');
          $canManage = user_can_manage_kpi_division($pdo, $authUser, (string) $k['id_divisi']);
        ?>
          <tr>
            <td>
              <div class="font-semibold text-slate-900"><?= e($k['nama_divisi']) ?></div>
              <div class="text-xs text-slate-500"><span class="font-mono"><?= e($k['id_divisi']) ?></span> · <?= e($k['tingkatan']) ?></div>
            </td>
            <td><span class="font-mono text-xs font-semibold px-2 py-1 rounded-md bg-slate-100 text-slate-800"><?= e($k['no_kpi']) ?></span></td>
            <td class="text-xs font-semibold text-slate-700"><?= e($k['periode']) ?></td>
            <td class="max-w-md text-sm text-slate-700"><?= nl2br(e($k['deskripsi_target'])) ?></td>
            <td class="min-w-[140px]">
              <div class="flex items-center justify-between text-xs font-bold mb-1">
                <span><?= number_format($pct, 1) ?>%</span>
              </div>
              <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                <div class="h-full rounded-full <?= $barColor ?>" style="width: <?= min(100, max(0, $pct)) ?>%"></div>
              </div>
            </td>
            <td>
              <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                <?= (int) $k['tugas_selesai'] ?> / <?= (int) $k['jumlah_tugas'] ?> selesai
              </span>
            </td>
            <td>
              <div class="flex justify-end gap-2">
                <?php if ($canManage): ?>
                  <a class="btn btn-secondary btn-sm" href="<?= e(base_url('kpi/edit.php?id_divisi=' . rawurlencode($k['id_divisi']) . '&no_kpi=' . rawurlencode($k['no_kpi']))) ?>">Ubah</a>
                  <form method="post" action="<?= e(base_url('kpi/delete.php')) ?>" onsubmit="return confirm('Hapus KPI ini? Jika masih terhubung dengan Tugas, penghapusan akan ditolak.')">
                    <input type="hidden" name="id_divisi" value="<?= e($k['id_divisi']) ?>">
                    <input type="hidden" name="no_kpi" value="<?= e($k['no_kpi']) ?>">
                    <button class="btn btn-danger btn-sm">Hapus</button>
                  </form>
                <?php else: ?>
                  <span class="text-xs text-slate-400 italic">View only</span>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
