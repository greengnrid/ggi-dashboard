<?php
declare(strict_types=1);
require_once __DIR__ . '/config/db.php';
$pdo = db();
$stats = [
    'active' => (int)$pdo->query("SELECT COUNT(*) FROM Pengurus WHERE status_aktif='Aktif'")->fetchColumn(),
    'center' => (int)$pdo->query("SELECT COUNT(*) FROM Pengurus WHERE kategori='Pusat' AND status_aktif='Aktif'")->fetchColumn(),
    'regional' => (int)$pdo->query("SELECT COUNT(*) FROM Pengurus WHERE kategori='Daerah' AND status_aktif='Aktif'")->fetchColumn(),
    'divisions' => (int)$pdo->query('SELECT COUNT(*) FROM Divisi')->fetchColumn(),
    'ggd_active' => (int)$pdo->query("SELECT COUNT(*) FROM GG_Daerah WHERE status_aktif='Aktif'")->fetchColumn(),
    'inactive_total' => (int)$pdo->query("SELECT COUNT(*) FROM Pengurus WHERE status_aktif='Nonaktif'")->fetchColumn(),
    'inactive_center' => (int)$pdo->query("SELECT COUNT(*) FROM Pengurus WHERE kategori='Pusat' AND status_aktif='Nonaktif'")->fetchColumn(),
    'inactive_regional' => (int)$pdo->query("SELECT COUNT(*) FROM Pengurus WHERE kategori='Daerah' AND status_aktif='Nonaktif'")->fetchColumn(),
    'inactive_ggd' => (int)$pdo->query("SELECT COUNT(*) FROM GG_Daerah WHERE status_aktif='Nonaktif'")->fetchColumn(),
];
$divRows = $pdo->query("SELECT d.id_divisi, d.nama_divisi, d.tingkatan, d.id_induk, COUNT(p.id_pengurus) direct_count FROM Divisi d LEFT JOIN Pengurus p ON p.id_divisi=d.id_divisi AND p.kategori='Pusat' AND p.status_aktif='Aktif' GROUP BY d.id_divisi, d.nama_divisi, d.tingkatan, d.id_induk")->fetchAll();
sort_divisions_hierarchy($divRows);

$divNodes = [];
$divChildren = [];
foreach ($divRows as $r) {
    $r['direct_count'] = (int)$r['direct_count'];
    $r['total_count'] = $r['direct_count'];
    $divNodes[$r['id_divisi']] = $r;
    $parentKey = $r['id_induk'] ?? '';
    $divChildren[$parentKey][] = $r['id_divisi'];
}
$computeTotal = static function (string $id) use (&$computeTotal, &$divNodes, $divChildren): int {
    $sum = $divNodes[$id]['direct_count'];
    foreach ($divChildren[$id] ?? [] as $childId) {
        $sum += $computeTotal($childId);
    }
    $divNodes[$id]['total_count'] = $sum;
    return $sum;
};
foreach ($divChildren[''] ?? [] as $rootId) {
    $computeTotal($rootId);
}
$topDepartments = array_values(array_filter($divNodes, static fn(array $n): bool => $n['tingkatan'] === 'Department'));
$presidentNodes = array_values(array_filter($divNodes, static fn(array $n): bool => $n['tingkatan'] === 'President Director'));
$recent = $pdo->query("SELECT p.id_pengurus, p.nama_lengkap, p.kategori, p.status_aktif, COALESCE(d.nama_divisi, pd.divisi) AS nama_divisi, COALESCE(pp.jabatan, pd.jabatan) jabatan FROM Pengurus p LEFT JOIN Divisi d ON d.id_divisi=p.id_divisi LEFT JOIN Pengurus_Pusat pp ON pp.id_pengurus=p.id_pengurus LEFT JOIN Pengurus_Daerah pd ON pd.id_pengurus=p.id_pengurus WHERE p.status_aktif='Aktif' ORDER BY p.created_at DESC LIMIT 6")->fetchAll();

$kpiCards = [
    ['Pengurus Aktif', $stats['active'], 'bg-green-50 text-green-700', '<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>'],
    ['Pusat Aktif', $stats['center'], 'bg-sky-50 text-sky-700', '<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>'],
    ['Daerah Aktif', $stats['regional'], 'bg-amber-50 text-amber-700', '<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>'],
    ['GG Daerah Aktif', $stats['ggd_active'], 'bg-emerald-50 text-emerald-700', '<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064"/></svg>'],
    ['Total Divisi', $stats['divisions'], 'bg-teal-50 text-teal-700', '<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>'],
    ['Pengurus Nonaktif', $stats['inactive_total'], 'bg-rose-50 text-rose-700', '<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>'],
];

$page_title = 'Dashboard Kepengurusan GGI';
$page_description = 'Ringkasan data pengurus, struktur pusat-daerah, dan distribusi divisi Green Generation Indonesia.';
require __DIR__ . '/layout/header.php';
?>
<div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3 xl:grid-cols-6">
  <?php foreach ($kpiCards as [$label, $value, $iconClass, $iconSvg]): ?>
    <div class="card card-hover p-4 sm:p-5">
      <div class="flex items-start justify-between gap-2 sm:gap-3">
        <div class="min-w-0">
          <p class="text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-slate-500 truncate"><?= e($label) ?></p>
          <p class="mt-1.5 sm:mt-2 text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900"><?= $value ?></p>
        </div>
        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl flex items-center justify-center shrink-0 <?= $iconClass ?>">
          <?= $iconSvg ?>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-12">
  <section class="card p-4 sm:p-6 xl:col-span-5 min-w-0">
    <div class="flex items-start justify-between gap-3 mb-5">
      <div class="min-w-0">
        <h3 class="text-base font-bold text-slate-900">Distribusi Pengurus Pusat Aktif per Department</h3>
        <p class="text-xs text-slate-500 mt-0.5">Total pengurus aktif di bawah tiap Department. Klik untuk buka layer hingga Section.</p>
      </div>
      <a class="text-xs font-semibold text-emerald-700 hover:text-emerald-800 shrink-0 whitespace-nowrap" href="<?= e(base_url('divisi/index.php')) ?>">Kelola →</a>
    </div>
    <div class="space-y-3">
      <?php foreach ($presidentNodes as $pres):
        $pCount = $pres['direct_count'];
        $pPct = $stats['center'] ? round($pCount * 100 / $stats['center'], 1) : 0;
      ?>
        <div class="rounded-xl border border-slate-100 bg-slate-50/70 px-3.5 py-2.5 flex items-center justify-between text-sm">
          <span class="font-semibold text-slate-800">
            <span class="text-xs font-normal text-purple-700 bg-purple-50 px-2 py-0.5 rounded-full mr-1.5">President</span>
            <?= e($pres['nama_divisi']) ?>
          </span>
          <span class="font-semibold text-slate-900"><?= $pCount ?> <span class="text-xs font-normal text-slate-400">(<?= $pPct ?>%)</span></span>
        </div>
      <?php endforeach; ?>

      <?php foreach ($topDepartments as $dept):
        $deptCount = $dept['total_count'];
        $deptPct = $stats['center'] ? round($deptCount * 100 / $stats['center'], 1) : 0;
        $gmIds = $divChildren[$dept['id_divisi']] ?? [];
      ?>
        <details class="group rounded-xl border border-slate-200/80 bg-white overflow-hidden">
          <summary class="cursor-pointer list-none p-3.5 hover:bg-slate-50/80 transition-colors">
            <div class="mb-2 flex items-center justify-between gap-2 text-sm">
              <span class="font-semibold text-slate-800 flex items-center gap-2 min-w-0">
                <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform group-open:rotate-90" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                <span class="truncate"><?= e($dept['nama_divisi']) ?></span>
              </span>
              <span class="shrink-0 font-semibold text-slate-900"><?= $deptCount ?> <span class="text-xs font-normal text-slate-400">(<?= $deptPct ?>%)</span></span>
            </div>
            <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
              <div class="h-full rounded-full bg-gradient-to-r from-emerald-600 to-emerald-500" style="width:<?= min(100, $deptPct) ?>%"></div>
            </div>
          </summary>

          <div class="border-t border-slate-100 bg-slate-50/60 px-3.5 py-2.5 space-y-2 text-xs">
            <?php if ($dept['direct_count'] > 0): ?>
              <div class="flex items-center justify-between text-slate-600 pl-2">
                <span>Langsung di Department</span>
                <span class="font-semibold text-slate-800"><?= $dept['direct_count'] ?></span>
              </div>
            <?php endif; ?>

            <?php foreach ($gmIds as $gmId):
              $gm = $divNodes[$gmId];
              $secIds = $divChildren[$gmId] ?? [];
            ?>
              <details class="group/gm rounded-lg border border-slate-200/70 bg-white">
                <summary class="cursor-pointer list-none px-3 py-2 flex items-center justify-between gap-2 hover:bg-slate-50">
                  <span class="font-medium text-slate-700 flex items-center gap-1.5 min-w-0">
                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform group-open/gm:rotate-90" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    <span class="text-[11px] px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 shrink-0">GM</span>
                    <span class="truncate"><?= e($gm['nama_divisi']) ?></span>
                  </span>
                  <span class="font-semibold text-slate-900 shrink-0"><?= $gm['total_count'] ?></span>
                </summary>
                <div class="border-t border-slate-100 px-3 py-2 space-y-1.5 bg-slate-50/40">
                  <?php if ($gm['direct_count'] > 0): ?>
                    <div class="flex items-center justify-between text-slate-500 pl-3">
                      <span>Langsung di General Manager</span>
                      <span class="font-semibold text-slate-700"><?= $gm['direct_count'] ?></span>
                    </div>
                  <?php endif; ?>
                  <?php foreach ($secIds as $secId):
                    $sec = $divNodes[$secId];
                  ?>
                    <div class="flex items-center justify-between text-slate-600 pl-3">
                      <span class="truncate pr-2">└ <?= e($sec['nama_divisi']) ?></span>
                      <span class="font-semibold text-slate-800 shrink-0"><?= $sec['direct_count'] ?></span>
                    </div>
                  <?php endforeach; ?>
                </div>
              </details>
            <?php endforeach; ?>
          </div>
        </details>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="card overflow-hidden xl:col-span-7 min-w-0">
    <div class="p-5 sm:px-6 border-b border-slate-100 flex items-center justify-between gap-3">
      <div>
        <h3 class="text-base font-bold text-slate-900">Pengurus Terbaru</h3>
        <p class="text-xs text-slate-500 mt-0.5">6 data kepengurusan yang terakhir ditambahkan</p>
      </div>
      <div class="flex items-center gap-2">
        <a class="btn btn-primary btn-sm" href="<?= e(base_url('pengurus/create.php')) ?>">+ Tambah</a>
        <a class="btn btn-secondary btn-sm" href="<?= e(base_url('pengurus/index.php')) ?>">Lihat semua</a>
      </div>
    </div>
    <div class="overflow-x-auto">
      <table class="table">
        <thead>
          <tr>
            <th>Nama &amp; Jabatan</th>
            <th>Divisi</th>
            <th>Kategori</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$recent): ?>
            <tr><td colspan="4" class="text-center text-slate-500 py-8">Belum ada data pengurus.</td></tr>
          <?php endif; ?>
          <?php foreach ($recent as $p):
            $initials = strtoupper(substr(trim($p['nama_lengkap']), 0, 2));
          ?>
            <tr>
              <td>
                <div class="flex items-center gap-3">
                  <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold flex items-center justify-center shrink-0"><?= e($initials) ?></div>
                  <div class="min-w-0">
                    <div class="font-semibold text-slate-900 truncate"><?= e($p['nama_lengkap']) ?></div>
                    <div class="text-xs text-slate-500 truncate"><?= e($p['jabatan']) ?></div>
                  </div>
                </div>
              </td>
              <td class="text-slate-700"><?= e($p['nama_divisi']) ?></td>
              <td><span class="badge <?= $p['kategori'] === 'Pusat' ? 'badge-pusat' : 'badge-daerah' ?>"><?= e($p['kategori']) ?></span></td>
              <td>
                <span class="badge <?= $p['status_aktif'] === 'Aktif' ? 'badge-active' : 'badge-inactive' ?>">
                  <span class="w-1.5 h-1.5 rounded-full <?= $p['status_aktif'] === 'Aktif' ? 'bg-emerald-600' : 'bg-red-600' ?>"></span>
                  <?= e($p['status_aktif']) ?>
                </span>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
