<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';
$authUser = require_login();
$pdo = db();

$isLead = user_is_manager_or_above($authUser);
$mode = query_param('mode', 'mine');
if (!$isLead || !in_array($mode, ['mine', 'team'], true)) {
    $mode = 'mine';
}

$view = query_param('view', 'daftar');
if (!in_array($view, ['daftar', 'kalender'], true)) {
    $view = 'daftar';
}

$monthParam = query_param('month', date('Y-m'));
if (!preg_match('/^\d{4}-\d{2}$/', $monthParam)) {
    $monthParam = date('Y-m');
}

$q = query_param('q');
$status = query_param('status');
$divisi = query_param('divisi');

$me = (string) ($authUser['id_pengurus'] ?? '');
$subIds = $isLead ? user_subordinate_ids($pdo, $authUser) : [];

$where = [];
$params = [];

if (is_admin($authUser)) {
    if ($mode === 'mine') {
        $where[] = 't.id_pemberi IS NULL';
    }
} elseif ($mode === 'team') {
    if ($subIds) {
        $ph = implode(',', array_fill(0, count($subIds), '?'));
        $where[] = "t.id_pengurus IN ($ph)";
        array_push($params, ...$subIds);
    } else {
        $where[] = '1 = 0';
    }
} else {
    $where[] = '(t.id_pengurus = ? OR t.id_pemberi = ? OR EXISTS (SELECT 1 FROM Tugas_Tag tt WHERE tt.id_tugas = t.id_tugas AND tt.id_pengurus = ?))';
    array_push($params, $me, $me, $me);
}

if ($q !== '') {
    $where[] = '(t.id_tugas LIKE ? OR t.nama_tugas LIKE ? OR t.deskripsi LIKE ? OR p.nama_lengkap LIKE ?)';
    array_push($params, "%$q%", "%$q%", "%$q%", "%$q%");
}
if (in_array($status, ['Belum Dikerjakan', 'Sedang Dikerjakan', 'Selesai'], true)) {
    $where[] = 't.status_penyelesaian = ?';
    $params[] = $status;
}
if ($divisi !== '') {
    $where[] = 't.id_divisi = ?';
    $params[] = $divisi;
}

$sql = "SELECT t.*, d.nama_divisi, k.deskripsi_target, k.periode,
               p.nama_lengkap AS nama_penerima,
               pb.nama_lengkap AS nama_pemberi
        FROM Tugas t
        JOIN Divisi d ON d.id_divisi = t.id_divisi
        JOIN Jobdesk_KPI k ON k.id_divisi = t.id_divisi AND k.no_kpi = t.no_kpi
        JOIN Pengurus p ON p.id_pengurus = t.id_pengurus
        LEFT JOIN Pengurus pb ON pb.id_pengurus = t.id_pemberi"
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
    . ' ORDER BY COALESCE(t.start_date, CURRENT_DATE) ASC, t.created_at DESC, t.id_tugas DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tasks = $stmt->fetchAll();

// Load tags for displayed tasks
$tagsByTask = [];
if ($tasks) {
    $taskIds = array_column($tasks, 'id_tugas');
    $ph = implode(',', array_fill(0, count($taskIds), '?'));
    $tStmt = $pdo->prepare(
        "SELECT tt.id_tugas, tt.id_pengurus, p.nama_lengkap
         FROM Tugas_Tag tt
         JOIN Pengurus p ON p.id_pengurus = tt.id_pengurus
         WHERE tt.id_tugas IN ($ph)
         ORDER BY p.nama_lengkap"
    );
    $tStmt->execute($taskIds);
    foreach ($tStmt->fetchAll() as $tr) {
        $tagsByTask[$tr['id_tugas']][] = $tr;
    }
}

$divisions = $pdo->query('SELECT id_divisi, nama_divisi, tingkatan FROM Divisi')->fetchAll();
sort_divisions_hierarchy($divisions);

$statusBadges = [
    'Belum Dikerjakan' => 'bg-slate-100 text-slate-700',
    'Sedang Dikerjakan' => 'bg-amber-100 text-amber-800',
    'Selesai' => 'bg-emerald-100 text-emerald-800',
];

$chipColors = [
    'Belum Dikerjakan' => 'bg-slate-100 text-slate-800 border-slate-300 hover:bg-slate-200',
    'Sedang Dikerjakan' => 'bg-amber-50 text-amber-900 border-amber-300 hover:bg-amber-100',
    'Selesai' => 'bg-emerald-50 text-emerald-900 border-emerald-300 hover:bg-emerald-100',
];

$buildUrl = static function (array $overrides = []) use ($mode, $view, $monthParam, $q, $status, $divisi): string {
    $query = array_merge([
        'mode' => $mode,
        'view' => $view,
        'month' => $monthParam,
        'q' => $q,
        'status' => $status,
        'divisi' => $divisi,
    ], $overrides);
    $query = array_filter($query, static fn($v) => $v !== '');
    return base_url('tugas/index.php?' . http_build_query($query));
};

$page_title = 'Penugasan';
$page_description = 'Kelola penugasan pengurus berdasarkan KPI divisi, lengkap dengan rentang tanggal, tag rekan kerja, dan tampilan kalender.';
require __DIR__ . '/../layout/header.php';
?>
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
  <div class="flex flex-wrap items-center gap-2">
    <?php if ($isLead): ?>
      <a href="<?= e($buildUrl(['mode' => 'mine'])) ?>"
         class="btn btn-sm <?= $mode === 'mine' ? 'btn-primary' : 'btn-secondary' ?>">
        Tugas Saya &amp; Tag
      </a>
      <a href="<?= e($buildUrl(['mode' => 'team'])) ?>"
         class="btn btn-sm <?= $mode === 'team' ? 'btn-primary' : 'btn-secondary' ?>">
        <?= is_admin($authUser) ? 'Semua Tugas' : 'Tugas Staff di Bawah Saya' ?>
      </a>
    <?php endif; ?>
  </div>

  <div class="inline-flex rounded-xl bg-white border border-slate-200 p-1 shadow-sm">
    <a href="<?= e($buildUrl(['view' => 'daftar'])) ?>"
       class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors <?= $view === 'daftar' ? 'bg-emerald-700 text-white' : 'text-slate-600 hover:bg-slate-100' ?>">
      Daftar
    </a>
    <a href="<?= e($buildUrl(['view' => 'kalender'])) ?>"
       class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors <?= $view === 'kalender' ? 'bg-emerald-700 text-white' : 'text-slate-600 hover:bg-slate-100' ?>">
      Kalender
    </a>
  </div>
</div>

<div class="card p-4 sm:p-5 mb-5">
  <form method="get" class="grid gap-3 md:grid-cols-12 items-end">
    <input type="hidden" name="mode" value="<?= e($mode) ?>">
    <input type="hidden" name="view" value="<?= e($view) ?>">
    <input type="hidden" name="month" value="<?= e($monthParam) ?>">
    <div class="md:col-span-5">
      <label class="field-label" for="tugas-q">Kata Kunci</label>
      <input id="tugas-q" name="q" value="<?= e($q) ?>" placeholder="Cari ID, nama tugas, deskripsi, atau penerima..." class="input">
    </div>
    <div class="md:col-span-4">
      <label class="field-label" for="tugas-div">Divisi KPI</label>
      <select id="tugas-div" name="divisi" class="select">
        <option value="">Semua divisi</option>
        <?php foreach ($divisions as $d): ?>
          <option value="<?= e($d['id_divisi']) ?>" <?= $divisi === $d['id_divisi'] ? 'selected' : '' ?>>
            <?= e($d['id_divisi'] . ' — ' . $d['nama_divisi']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="md:col-span-3">
      <label class="field-label" for="tugas-status">Status</label>
      <select id="tugas-status" name="status" class="select">
        <option value="">Semua status</option>
        <?php foreach (['Belum Dikerjakan', 'Sedang Dikerjakan', 'Selesai'] as $st): ?>
          <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e($st) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="md:col-span-12 flex flex-wrap items-center gap-2 pt-1">
      <button class="btn btn-primary btn-sm">Terapkan Filter</button>
      <a class="btn btn-secondary btn-sm" href="<?= e(base_url('tugas/index.php?mode=' . rawurlencode($mode) . '&view=' . rawurlencode($view) . '&month=' . rawurlencode($monthParam))) ?>">Reset</a>
      <span class="text-xs font-medium text-slate-500 ml-1">Menampilkan <strong><?= count($tasks) ?></strong> tugas</span>
      <a class="btn btn-primary btn-sm ml-auto" href="<?= e(base_url('tugas/create.php')) ?>">+ Tambah Penugasan</a>
    </div>
  </form>
</div>

<?php if ($view === 'kalender'): ?>
  <?php
    $monthDt = DateTimeImmutable::createFromFormat('Y-m-d', $monthParam . '-01') ?: new DateTimeImmutable(date('Y-m-01'));
    $prevMonth = $monthDt->modify('-1 month')->format('Y-m');
    $nextMonth = $monthDt->modify('+1 month')->format('Y-m');
    $currMonth = date('Y-m');
    $daysInMonth = (int) $monthDt->format('t');
    $firstDow = (int) $monthDt->format('N'); // 1 (Mon) .. 7 (Sun)
    $todayStr = date('Y-m-d');

    $monthNames = [
        '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
        '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
        '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
    ];
    $monthLabel = ($monthNames[$monthDt->format('m')] ?? $monthDt->format('m')) . ' ' . $monthDt->format('Y');

    // Map tasks to each day of this month
    $tasksByDay = [];
    $undatedTasks = [];
    $monthStartStr = $monthDt->format('Y-m-01');
    $monthEndStr = $monthDt->format('Y-m-' . str_pad((string) $daysInMonth, 2, '0', STR_PAD_LEFT));

    foreach ($tasks as $t) {
        $sd = substr((string) ($t['start_date'] ?? ''), 0, 10);
        $ed = substr((string) ($t['end_date'] ?? ''), 0, 10);
        if ($sd === '' && $ed === '') {
            $undatedTasks[] = $t;
            continue;
        }
        if ($sd === '') {
            $sd = $ed;
        }
        if ($ed === '') {
            $ed = $sd;
        }
        if ($ed < $monthStartStr || $sd > $monthEndStr) {
            continue;
        }
        $loopStart = $sd > $monthStartStr ? $sd : $monthStartStr;
        $loopEnd = $ed < $monthEndStr ? $ed : $monthEndStr;
        $dCur = new DateTimeImmutable($loopStart);
        $dEnd = new DateTimeImmutable($loopEnd);
        while ($dCur <= $dEnd) {
            $tasksByDay[$dCur->format('Y-m-d')][] = $t;
            $dCur = $dCur->modify('+1 day');
        }
    }
  ?>

  <div class="card p-4 sm:p-5">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
      <div>
        <h3 class="text-lg font-extrabold text-slate-900"><?= e($monthLabel) ?></h3>
        <div class="flex flex-wrap items-center gap-3 mt-1 text-[11px] font-semibold">
          <span class="inline-flex items-center gap-1.5 text-slate-600"><span class="w-2.5 h-2.5 rounded-full bg-slate-400"></span>Belum Dikerjakan</span>
          <span class="inline-flex items-center gap-1.5 text-amber-800"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>Sedang Dikerjakan</span>
          <span class="inline-flex items-center gap-1.5 text-emerald-800"><span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span>Selesai</span>
        </div>
      </div>
      <div class="flex items-center gap-1.5">
        <a href="<?= e($buildUrl(['month' => $prevMonth])) ?>" class="btn btn-secondary btn-sm">&larr; Sebelumnya</a>
        <a href="<?= e($buildUrl(['month' => $currMonth])) ?>" class="btn btn-secondary btn-sm">Bulan Ini</a>
        <a href="<?= e($buildUrl(['month' => $nextMonth])) ?>" class="btn btn-secondary btn-sm">Berikutnya &rarr;</a>
      </div>
    </div>

    <div class="overflow-x-auto">
      <div class="min-w-[760px] grid grid-cols-7 border-t border-l border-slate-200 rounded-xl overflow-hidden">
        <?php foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'] as $dayName): ?>
          <div class="bg-slate-50 border-r border-b border-slate-200 px-2.5 py-2 text-[11px] font-bold uppercase tracking-wider text-slate-500 text-center">
            <?= e($dayName) ?>
          </div>
        <?php endforeach; ?>

        <?php for ($blank = 1; $blank < $firstDow; $blank++): ?>
          <div class="min-h-[110px] bg-slate-50/50 border-r border-b border-slate-200 p-2"></div>
        <?php endfor; ?>

        <?php for ($day = 1; $day <= $daysInMonth; $day++):
          $dateStr = $monthDt->format('Y-m-') . str_pad((string) $day, 2, '0', STR_PAD_LEFT);
          $isToday = $dateStr === $todayStr;
          $dayTasks = $tasksByDay[$dateStr] ?? [];
        ?>
          <div class="min-h-[115px] border-r border-b border-slate-200 p-1.5 sm:p-2 <?= $isToday ? 'bg-emerald-50/40' : 'bg-white' ?>">
            <div class="flex items-center justify-between mb-1.5">
              <span class="inline-flex items-center justify-center w-6 h-6 rounded-full text-xs font-bold <?= $isToday ? 'bg-emerald-700 text-white' : 'text-slate-700' ?>">
                <?= $day ?>
              </span>
              <?php if ($dayTasks): ?>
                <span class="text-[10px] font-semibold text-slate-400"><?= count($dayTasks) ?> tugas</span>
              <?php endif; ?>
            </div>
            <div class="space-y-1 max-h-[120px] overflow-y-auto">
              <?php foreach ($dayTasks as $dt):
                $chipCls = $chipColors[$dt['status_penyelesaian']] ?? $chipColors['Belum Dikerjakan'];
                $canEditItem = is_admin($authUser)
                    || ($me !== '' && ((string) $dt['id_pengurus'] === $me || (string) ($dt['id_pemberi'] ?? '') === $me))
                    || in_array((string) $dt['id_pengurus'], $subIds, true);
                $tagNames = array_map(static fn($tg) => '@' . $tg['nama_lengkap'], $tagsByTask[$dt['id_tugas']] ?? []);
                $payload = [
                    'id' => $dt['id_tugas'],
                    'nama' => $dt['nama_tugas'],
                    'deskripsi' => $dt['deskripsi'] ?? '',
                    'kpi' => $dt['nama_divisi'] . ' (' . $dt['no_kpi'] . ')',
                    'penerima' => $dt['nama_penerima'],
                    'pemberi' => $dt['nama_pemberi'] ?? 'Administrator',
                    'tags' => implode(', ', $tagNames) ?: '-',
                    'start' => substr((string) $dt['start_date'], 0, 10),
                    'end' => substr((string) $dt['end_date'], 0, 10),
                    'status' => $dt['status_penyelesaian'],
                    'editUrl' => $canEditItem ? base_url('tugas/edit.php?id=' . rawurlencode($dt['id_tugas'])) : '',
                ];
              ?>
                <button type="button"
                        onclick='openTaskModal(<?= json_encode($payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                        class="w-full text-left px-1.5 py-1 rounded-md border text-[11px] font-semibold leading-tight truncate block transition-colors <?= $chipCls ?>"
                        title="<?= e($dt['nama_tugas'] . ' — ' . $dt['nama_penerima']) ?>">
                  <?= e($dt['nama_tugas']) ?>
                </button>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endfor; ?>

        <?php
          $totalCells = ($firstDow - 1) + $daysInMonth;
          $trailing = (7 - ($totalCells % 7)) % 7;
          for ($tBlank = 0; $tBlank < $trailing; $tBlank++):
        ?>
          <div class="min-h-[110px] bg-slate-50/50 border-r border-b border-slate-200 p-2"></div>
        <?php endfor; ?>
      </div>
    </div>

    <?php if ($undatedTasks): ?>
      <p class="mt-3 text-xs text-slate-500">Catatan: Ada <?= count($undatedTasks) ?> tugas yang belum memiliki Start Date / End Date sehingga tidak tampil di kalender.</p>
    <?php endif; ?>
  </div>

  <!-- Task Detail Modal -->
  <div id="taskModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="bg-white rounded-2xl shadow-xl border border-slate-200 max-w-lg w-full p-5 sm:p-6">
      <div class="flex items-start justify-between gap-3 mb-3">
        <div>
          <span id="tm-id" class="font-mono text-xs font-semibold px-2 py-0.5 rounded bg-slate-100 text-slate-600"></span>
          <h4 id="tm-title" class="text-base font-extrabold text-slate-900 mt-1.5"></h4>
        </div>
        <button type="button" onclick="closeTaskModal()" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">&times;</button>
      </div>
      <p id="tm-desc" class="text-xs text-slate-600 mb-4 whitespace-pre-line"></p>
      <dl class="space-y-2 text-xs border-t border-slate-100 pt-3 mb-4">
        <div class="flex justify-between gap-2"><dt class="text-slate-500">KPI Terkait</dt><dd id="tm-kpi" class="font-semibold text-slate-800 text-right"></dd></div>
        <div class="flex justify-between gap-2"><dt class="text-slate-500">Penanggung Jawab</dt><dd id="tm-penerima" class="font-semibold text-slate-800 text-right"></dd></div>
        <div class="flex justify-between gap-2"><dt class="text-slate-500">Pemberi Tugas</dt><dd id="tm-pemberi" class="font-semibold text-slate-800 text-right"></dd></div>
        <div class="flex justify-between gap-2"><dt class="text-slate-500">Ditag</dt><dd id="tm-tags" class="font-semibold text-slate-800 text-right"></dd></div>
        <div class="flex justify-between gap-2"><dt class="text-slate-500">Rentang Tanggal</dt><dd id="tm-dates" class="font-mono font-semibold text-slate-800 text-right"></dd></div>
        <div class="flex justify-between gap-2"><dt class="text-slate-500">Status</dt><dd id="tm-status" class="font-semibold text-emerald-700 text-right"></dd></div>
      </dl>
      <div class="flex items-center justify-end gap-2">
        <button type="button" onclick="closeTaskModal()" class="btn btn-secondary btn-sm">Tutup</button>
        <a id="tm-edit" href="#" class="btn btn-primary btn-sm hidden">Ubah Tugas</a>
      </div>
    </div>
  </div>
  <script>
  function openTaskModal(data) {
    document.getElementById('tm-id').textContent = data.id;
    document.getElementById('tm-title').textContent = data.nama;
    document.getElementById('tm-desc').textContent = data.deskripsi || 'Tidak ada deskripsi tambahan.';
    document.getElementById('tm-kpi').textContent = data.kpi;
    document.getElementById('tm-penerima').textContent = data.penerima;
    document.getElementById('tm-pemberi').textContent = data.pemberi;
    document.getElementById('tm-tags').textContent = data.tags;
    document.getElementById('tm-dates').textContent = data.start + ' s/d ' + data.end;
    document.getElementById('tm-status').textContent = data.status;
    const editBtn = document.getElementById('tm-edit');
    if (data.editUrl) {
      editBtn.href = data.editUrl;
      editBtn.classList.remove('hidden');
    } else {
      editBtn.classList.add('hidden');
    }
    const modal = document.getElementById('taskModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
  }
  function closeTaskModal() {
    const modal = document.getElementById('taskModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
  }
  </script>
<?php else: ?>
<div class="card overflow-hidden">
  <div class="overflow-x-auto">
    <table class="table">
      <thead>
        <tr>
          <th>Tugas</th>
          <th>Jadwal</th>
          <th>KPI Terkait</th>
          <th>Penanggung Jawab</th>
          <th>Ditag</th>
          <th>Status</th>
          <th class="text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$tasks): ?>
          <tr><td colspan="7" class="text-center text-slate-500 py-10">Belum ada tugas pada mode ini.</td></tr>
        <?php endif; ?>
        <?php foreach ($tasks as $t):
          $tags = $tagsByTask[$t['id_tugas']] ?? [];
          $badgeClass = $statusBadges[$t['status_penyelesaian']] ?? 'bg-slate-100 text-slate-700';
          $isTagged = false;
          foreach ($tags as $tg) {
              if ((string) $tg['id_pengurus'] === $me) {
                  $isTagged = true;
                  break;
              }
          }
          $canEdit = is_admin($authUser)
              || ($me !== '' && ((string) $t['id_pengurus'] === $me || (string) ($t['id_pemberi'] ?? '') === $me))
              || in_array((string) $t['id_pengurus'], $subIds, true);
          $sd = substr((string) ($t['start_date'] ?? ''), 0, 10);
          $ed = substr((string) ($t['end_date'] ?? ''), 0, 10);
        ?>
          <tr>
            <td class="max-w-xs">
              <div class="flex items-center gap-2">
                <span class="font-mono text-[11px] font-semibold px-1.5 py-0.5 rounded bg-slate-100 text-slate-600"><?= e($t['id_tugas']) ?></span>
                <strong class="text-slate-900 text-sm"><?= e($t['nama_tugas']) ?></strong>
              </div>
              <?php if (!empty($t['deskripsi'])): ?>
                <p class="text-xs text-slate-500 mt-1 line-clamp-2"><?= e($t['deskripsi']) ?></p>
              <?php endif; ?>
              <p class="text-[11px] text-slate-400 mt-1">
                Pemberi: <?= e($t['nama_pemberi'] ?? 'Administrator') ?>
              </p>
            </td>
            <td class="text-xs font-mono text-slate-700 whitespace-nowrap">
              <?php if ($sd !== '' || $ed !== ''): ?>
                <div><?= e($sd ?: '-') ?></div>
                <div class="text-slate-400">s/d <?= e($ed ?: '-') ?></div>
              <?php else: ?>
                <span class="text-slate-400 font-sans">-</span>
              <?php endif; ?>
            </td>
            <td class="text-xs">
              <div class="font-semibold text-slate-800"><?= e($t['nama_divisi']) ?></div>
              <div class="text-slate-500"><span class="font-mono"><?= e($t['no_kpi']) ?></span> · <?= e($t['periode']) ?></div>
            </td>
            <td>
              <div class="text-sm font-semibold text-slate-900"><?= e($t['nama_penerima']) ?></div>
              <div class="text-[11px] font-mono text-slate-400"><?= e($t['id_pengurus']) ?></div>
            </td>
            <td>
              <?php if ($tags): ?>
                <div class="flex flex-wrap gap-1 max-w-[180px]">
                  <?php foreach ($tags as $tg): ?>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium <?= (string) $tg['id_pengurus'] === $me ? 'bg-emerald-100 text-emerald-800 font-semibold' : 'bg-slate-100 text-slate-700' ?>">
                      @<?= e($tg['nama_lengkap']) ?>
                    </span>
                  <?php endforeach; ?>
                </div>
              <?php else: ?>
                <span class="text-xs text-slate-400">-</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($canEdit || $isTagged): ?>
                <form method="post" action="<?= e(base_url('tugas/status.php')) ?>" class="inline">
                  <input type="hidden" name="id_tugas" value="<?= e($t['id_tugas']) ?>">
                  <input type="hidden" name="mode" value="<?= e($mode) ?>">
                  <select name="status_penyelesaian" onchange="this.form.submit()" class="rounded-full px-2.5 py-1 text-xs font-semibold border border-slate-200 <?= $badgeClass ?> cursor-pointer">
                    <?php foreach (['Belum Dikerjakan', 'Sedang Dikerjakan', 'Selesai'] as $st): ?>
                      <option value="<?= e($st) ?>" <?= $t['status_penyelesaian'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                  </select>
                </form>
              <?php else: ?>
                <span class="badge <?= $badgeClass ?>"><?= e($t['status_penyelesaian']) ?></span>
              <?php endif; ?>
            </td>
            <td>
              <div class="flex justify-end gap-2">
                <?php if ($canEdit): ?>
                  <a class="btn btn-secondary btn-sm" href="<?= e(base_url('tugas/edit.php?id=' . rawurlencode($t['id_tugas']))) ?>">Ubah</a>
                  <form method="post" action="<?= e(base_url('tugas/delete.php')) ?>" onsubmit="return confirm('Hapus tugas ini?')">
                    <input type="hidden" name="id_tugas" value="<?= e($t['id_tugas']) ?>">
                    <input type="hidden" name="mode" value="<?= e($mode) ?>">
                    <button class="btn btn-danger btn-sm">Hapus</button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../layout/footer.php'; ?>
