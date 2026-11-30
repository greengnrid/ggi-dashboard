<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
$pdo = db();
$page_title = 'Organizational Chart';
$page_description = 'Bagan struktur organisasi aktif Green Generation Indonesia (Nama, Jabatan, Email, dan Lokasi).';

$divisions = $pdo->query('SELECT id_divisi, nama_divisi, tingkatan, id_induk FROM Divisi')->fetchAll();
sort_divisions_hierarchy($divisions);

$divNodes = [];
$divChildren = [];
foreach ($divisions as $d) {
    $d['members'] = [];
    $divNodes[$d['id_divisi']] = $d;
    $divChildren[$d['id_induk'] ?? ''][] = $d['id_divisi'];
}

$roleOrder = [
    'President' => 1,
    'Director' => 2,
    'General Manager' => 3,
    'Deputy General Manager' => 4,
    'Advisor' => 5,
    'Manager' => 6,
    'Deputy Manager' => 7,
    'Staff' => 8,
];

$memberRows = $pdo->query(
    "SELECT p.id_pengurus, p.nama_lengkap, p.domisili, pp.email_org, p.id_divisi, pp.jabatan, 0 AS is_conc
     FROM Pengurus p
     JOIN Pengurus_Pusat pp ON pp.id_pengurus = p.id_pengurus
     WHERE p.kategori = 'Pusat' AND p.status_aktif = 'Aktif' AND p.id_divisi IS NOT NULL
     UNION ALL
     SELECT p.id_pengurus, p.nama_lengkap, p.domisili, pp.email_org, ppj.id_divisi, ppj.jabatan, 1 AS is_conc
     FROM Pengurus_Pusat_Jabatan ppj
     JOIN Pengurus p ON p.id_pengurus = ppj.id_pengurus
     JOIN Pengurus_Pusat pp ON pp.id_pengurus = p.id_pengurus
     WHERE p.kategori = 'Pusat' AND p.status_aktif = 'Aktif'"
)->fetchAll();

usort($memberRows, static function (array $a, array $b) use ($roleOrder): int {
    $ra = $roleOrder[$a['jabatan']] ?? 99;
    $rb = $roleOrder[$b['jabatan']] ?? 99;
    if ($ra !== $rb) return $ra <=> $rb;
    if ((int)$a['is_conc'] !== (int)$b['is_conc']) return (int)$a['is_conc'] <=> (int)$b['is_conc'];
    return strcmp($a['nama_lengkap'], $b['nama_lengkap']);
});

foreach ($memberRows as $m) {
    if (isset($divNodes[$m['id_divisi']])) {
        $divNodes[$m['id_divisi']]['members'][] = $m;
    }
}

$computeTreeCount = static function (string $id) use (&$computeTreeCount, &$divNodes, $divChildren): int {
    $sum = count($divNodes[$id]['members']);
    foreach ($divChildren[$id] ?? [] as $cid) {
        $sum += $computeTreeCount($cid);
    }
    $divNodes[$id]['tree_count'] = $sum;
    return $sum;
};
foreach ($divChildren[''] ?? [] as $rootId) {
    $computeTreeCount($rootId);
}

$presidentNode = null;
$departments = [];
foreach ($divNodes as $node) {
    if ($node['tingkatan'] === 'President Director' && $presidentNode === null) {
        $presidentNode = $node;
    } elseif ($node['tingkatan'] === 'Department') {
        $departments[] = $node;
    }
}

$treeData = [
    'president' => $presidentNode,
    'departments' => $departments,
    'nodes' => $divNodes,
    'children' => $divChildren,
];

require __DIR__ . '/../layout/header.php';
?>
<div class="card p-4 mb-6">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div class="flex-1 min-w-[240px]">
      <input id="org-search" class="input" placeholder="Cari nama, jabatan, email, lokasi, atau divisi...">
    </div>
    <div id="org-search-info" class="text-xs font-medium text-slate-500">
      Klik salah satu Department untuk memfokuskan cabang hierarki di bawahnya.
    </div>
  </div>
</div>

<div id="org-canvas" class="space-y-2 pb-8"></div>

<script>
(function () {
  const tree = <?= json_encode($treeData, JSON_UNESCAPED_UNICODE) ?>;
  const canvas = document.getElementById('org-canvas');
  const searchInput = document.getElementById('org-search');
  const searchInfo = document.getElementById('org-search-info');

  let focusedDeptId = tree.departments.length ? tree.departments[0].id_divisi : null;
  let expandedSections = new Set();

  function esc(str) {
    return (str ?? '').toString()
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function initials(name) {
    return (name || 'GG').trim().split(/\s+/).slice(0, 2).map(w => w[0] || '').join('').toUpperCase();
  }

  function personBlock(m, compact = false) {
    const concBadge = Number(m.is_conc) === 1
      ? '<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-semibold">Conc.</span>'
      : '';
    return `
      <div class="flex items-start gap-3 ${compact ? 'py-2 border-t border-slate-100 first:border-t-0' : ''}">
        <div class="w-9 h-9 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold flex items-center justify-center shrink-0">
          ${esc(initials(m.nama_lengkap))}
        </div>
        <div class="min-w-0 flex-1">
          <div class="font-semibold text-sm text-slate-900 truncate">${esc(m.nama_lengkap)}</div>
          <div class="text-xs font-medium text-emerald-800 flex flex-wrap items-center gap-1.5 mt-0.5">
            <span>${esc(m.jabatan)}</span>${concBadge}
          </div>
          <div class="text-xs text-slate-500 mt-1 truncate">
            <a href="mailto:${esc(m.email_org)}" class="hover:text-emerald-700 hover:underline">${esc(m.email_org)}</a>
          </div>
          <div class="text-xs text-slate-400 truncate">${esc(m.domisili)}</div>
        </div>
      </div>`;
  }

  function renderSearchResults(q) {
    const matches = [];
    Object.values(tree.nodes).forEach(node => {
      node.members.forEach(m => {
        const hay = `${m.nama_lengkap} ${m.jabatan} ${m.email_org} ${m.domisili} ${node.nama_divisi} ${node.tingkatan}`.toLowerCase();
        if (hay.includes(q)) {
          matches.push({ node, m });
        }
      });
    });

    searchInfo.textContent = `Ditemukan ${matches.length} hasil untuk "${searchInput.value.trim()}".`;
    if (!matches.length) {
      canvas.innerHTML = '<div class="card p-10 text-center text-slate-500 text-sm">Tidak ada pengurus atau divisi yang cocok.</div>';
      return;
    }

    canvas.innerHTML = `
      <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        ${matches.map(({ node, m }) => `
          <div class="card p-4 border border-slate-200 hover:border-emerald-300 transition-colors">
            <div class="flex items-center justify-between gap-2 mb-2.5 pb-2 border-b border-slate-100">
              <span class="text-[11px] font-bold text-emerald-800 truncate">${esc(node.nama_divisi)}</span>
              <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 shrink-0">${esc(node.tingkatan)}</span>
            </div>
            ${personBlock(m)}
          </div>
        `).join('')}
      </div>`;
  }

  function renderTree() {
    searchInfo.textContent = 'Klik salah satu Department untuk memfokuskan cabang hierarki di bawahnya.';
    const pres = tree.president;
    const presPerson = pres && pres.members.length ? pres.members[0] : null;

    // 1. President Root
    let html = `
      <div class="flex flex-col items-center">
        <div class="w-full max-w-sm card p-4 border-2 border-emerald-200 shadow-sm bg-white">
          <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 mb-2">President Director</div>
          ${presPerson
            ? personBlock(presPerson)
            : '<div class="text-xs text-slate-400 italic">Posisi President kosong</div>'}
        </div>
        <div class="w-0.5 h-6 bg-emerald-300"></div>
        <div class="hidden lg:block w-[82%] h-0.5 bg-slate-300"></div>
      </div>`;

    // 2. Departments Row
    html += `<div class="grid gap-3 md:grid-cols-2 xl:grid-cols-5 pt-2">`;
    tree.departments.forEach(dept => {
      const isFocused = dept.id_divisi === focusedDeptId;
      const director = dept.members.find(m => m.jabatan === 'Director') || dept.members[0] || null;
      html += `
        <button type="button" data-dept-btn="${esc(dept.id_divisi)}"
          class="text-left card p-4 transition-all relative cursor-pointer ${isFocused ? 'border-2 border-emerald-600 ring-2 ring-emerald-100 shadow-md' : 'border border-slate-200 hover:border-emerald-300'}">
          ${isFocused ? '<span class="absolute -top-2.5 right-3 px-2 py-0.5 rounded-full bg-emerald-700 text-white text-[10px] font-bold tracking-wider">FOCUSED</span>' : ''}
          <div class="flex items-center justify-between gap-2 mb-2">
            <span class="text-[10px] font-bold uppercase tracking-wider text-sky-700 truncate">${esc(dept.nama_divisi)}</span>
            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-xs font-bold shrink-0">${dept.tree_count}</span>
          </div>
          ${director
            ? personBlock(director)
            : '<div class="text-xs text-slate-400 italic py-2">Director kosong</div>'}
          <div class="mt-3 pt-2 border-t border-slate-100 text-center text-xs font-semibold ${isFocused ? 'text-emerald-700' : 'text-slate-500'}">
            ${isFocused ? 'Cabang sedang dibuka ↓' : 'Lihat cabang ↓'}
          </div>
        </button>`;
    });
    html += `</div>`;

    // 3. Focused Department -> General Manager -> Sections
    const focusedDept = tree.nodes[focusedDeptId];
    if (focusedDept) {
      const gmIds = tree.children[focusedDept.id_divisi] || [];
      const dir = focusedDept.members.find(m => m.jabatan === 'Director');
      const focusLabel = dir ? `${focusedDept.nama_divisi} — ${dir.nama_lengkap}` : focusedDept.nama_divisi;

      html += `
        <div class="flex flex-col items-center pt-2">
          <div class="w-0.5 h-5 bg-emerald-400"></div>
          <div class="px-4 py-1.5 rounded-full bg-emerald-50 border border-emerald-300 text-emerald-900 text-xs font-bold flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
            <span>${esc(focusLabel)}</span>
          </div>
          <div class="w-0.5 h-5 bg-emerald-400"></div>
        </div>`;

      gmIds.forEach(gmId => {
        const gm = tree.nodes[gmId];
        const secIds = tree.children[gmId] || [];
        const gmLeader = gm.members.find(m => m.jabatan === 'General Manager');
        const gmSupport = gm.members.filter(m => m !== gmLeader);

        html += `
          <div class="card p-4 sm:p-5 border-t-4 border-t-emerald-600 space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-4 pb-3 border-b border-slate-100">
              <div class="min-w-0">
                <span class="text-[10px] font-bold uppercase tracking-wider text-amber-700">General Manager · ${esc(gm.nama_divisi)}</span>
                <div class="mt-2 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                  ${gmLeader ? `<div class="rounded-xl border border-amber-200/80 bg-amber-50/40 p-3">${personBlock(gmLeader)}</div>` : ''}
                  ${gmSupport.map(s => `<div class="rounded-xl border border-slate-200 bg-slate-50/50 p-3">${personBlock(s)}</div>`).join('')}
                </div>
              </div>
              <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-800 text-xs font-bold shrink-0">${gm.tree_count} pengurus</span>
            </div>

            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
              ${secIds.map(secId => {
                const sec = tree.nodes[secId];
                const manager = sec.members.find(m => m.jabatan === 'Manager') || null;
                const team = sec.members.filter(m => m !== manager);
                const isOpen = expandedSections.has(secId);

                return `
                  <div class="rounded-xl border border-slate-200 bg-white p-4 flex flex-col justify-between">
                    <div>
                      <div class="flex items-center justify-between gap-2 mb-2.5">
                        <span class="text-xs font-bold text-slate-800 truncate">${esc(sec.nama_divisi)}</span>
                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-xs font-bold shrink-0">${sec.members.length}</span>
                      </div>
                      ${manager
                        ? personBlock(manager)
                        : '<div class="text-xs text-slate-400 italic py-2">Manager kosong</div>'}
                    </div>

                    ${team.length ? `
                      <div class="mt-3 pt-2.5 border-t border-slate-100">
                        <button type="button" data-sec-toggle="${esc(secId)}"
                          class="text-xs font-semibold text-emerald-700 hover:text-emerald-900 flex items-center justify-between w-full cursor-pointer">
                          <span>${isOpen ? 'Sembunyikan anggota ↑' : `Lihat ${team.length} anggota (Deputy & Staff) ↓`}</span>
                          <span class="flex -space-x-1.5">
                            ${team.slice(0, 3).map(t => `<span class="w-6 h-6 rounded-full bg-emerald-100 border border-white text-[10px] font-bold text-emerald-800 flex items-center justify-center">${esc(initials(t.nama_lengkap))}</span>`).join('')}
                            ${team.length > 3 ? `<span class="w-6 h-6 rounded-full bg-slate-200 border border-white text-[10px] font-bold text-slate-700 flex items-center justify-center">+${team.length - 3}</span>` : ''}
                          </span>
                        </button>
                        ${isOpen ? `<div class="mt-2 space-y-1 max-h-72 overflow-y-auto pr-1">${team.map(t => personBlock(t, true)).join('')}</div>` : ''}
                      </div>
                    ` : ''}
                  </div>`;
              }).join('')}
            </div>
          </div>`;
      });
    }

    canvas.innerHTML = html;

    canvas.querySelectorAll('[data-dept-btn]').forEach(btn => {
      btn.addEventListener('click', () => {
        focusedDeptId = btn.dataset.deptBtn;
        renderTree();
      });
    });
    canvas.querySelectorAll('[data-sec-toggle]').forEach(btn => {
      btn.addEventListener('click', () => {
        const sid = btn.dataset.secToggle;
        if (expandedSections.has(sid)) expandedSections.delete(sid);
        else expandedSections.add(sid);
        renderTree();
      });
    });
  }

  searchInput.addEventListener('input', () => {
    const q = searchInput.value.trim().toLowerCase();
    if (q) renderSearchResults(q);
    else renderTree();
  });

  renderTree();
})();
</script>
<?php require __DIR__ . '/../layout/footer.php'; ?>
