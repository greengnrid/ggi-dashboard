<?php
// Shared pengurus create/edit form renderer.
$isEdit = isset($p);
$selectedCategory = $p['kategori'] ?? '';
$rolesMap = division_roles_map();
$currentPusatRole = $pp['jabatan'] ?? '';
$concRoles = $concRoles ?? [];
$wilayah = wilayah_indonesia();

$domisiliKab = '';
$domisiliProv = '';
if (!empty($p['domisili']) && strpos($p['domisili'], ', ') !== false) {
    [$domisiliKab, $domisiliProv] = explode(', ', $p['domisili'], 2);
}

$divisions = $pdo->query('SELECT id_divisi, nama_divisi, tingkatan, id_induk FROM Divisi')->fetchAll();
sort_divisions_hierarchy($divisions);
$divMeta = [];
foreach ($divisions as $d) {
    $divMeta[$d['id_divisi']] = [
        'tingkatan' => $d['tingkatan'],
        'id_induk' => $d['id_induk'] ?? '',
    ];
}
$leaderRows = $pdo->query(
    "SELECT p.id_pengurus, p.nama_lengkap, p.id_divisi, pp.jabatan, 0 AS is_conc
     FROM Pengurus p
     JOIN Pengurus_Pusat pp ON pp.id_pengurus = p.id_pengurus
     WHERE p.kategori = 'Pusat' AND p.status_aktif = 'Aktif'
       AND pp.jabatan IN ('President','Director','General Manager','Manager')
     UNION ALL
     SELECT p.id_pengurus, p.nama_lengkap, ppj.id_divisi, ppj.jabatan, 1 AS is_conc
     FROM Pengurus_Pusat_Jabatan ppj
     JOIN Pengurus p ON p.id_pengurus = ppj.id_pengurus
     WHERE p.kategori = 'Pusat' AND p.status_aktif = 'Aktif'
       AND ppj.jabatan IN ('President','Director','General Manager','Manager')"
)->fetchAll();
$ggDaerahStmt = $pdo->prepare("SELECT id_ggdaerah, tingkat_ggd, nama_ggdaerah, provinsi, kabupaten_kota, sekolah FROM GG_Daerah WHERE status_aktif = 'Aktif' OR id_ggdaerah = ? ORDER BY provinsi, tingkat_ggd, kabupaten_kota, nama_ggdaerah");
$ggDaerahStmt->execute([$pd['id_ggdaerah'] ?? '']);
$ggDaerahList = $ggDaerahStmt->fetchAll();

require __DIR__ . '/../layout/header.php';
?>
<form method="post" action="<?= e(base_url('pengurus/save.php')) ?>" class="card p-5 sm:p-6 max-w-4xl space-y-6" data-pengurus-form>
  <?php if ($isEdit): ?>
    <input type="hidden" name="id" value="<?= e($p['id_pengurus']) ?>">
    <input type="hidden" name="id_pengurus" value="<?= e($p['id_pengurus']) ?>">
  <?php endif; ?>

  <div>
    <h3 class="text-sm font-bold uppercase tracking-wider text-emerald-800 mb-1">1. Pilih Kategori Kepengurusan</h3>
    <p class="text-xs text-slate-500 mb-3">Pilih kategori terlebih dahulu untuk menampilkan data umum dan detail kepengurusan.</p>
    <div class="grid gap-3 sm:grid-cols-2">
      <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-4 cursor-pointer transition-colors hover:border-emerald-400 has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50/60">
        <input type="radio" name="kategori" value="Pusat" <?= $selectedCategory === 'Pusat' ? 'checked' : '' ?> required class="mt-1 accent-emerald-700">
        <div>
          <div class="font-semibold text-slate-900">Pengurus Pusat</div>
          <div class="text-xs text-slate-500 mt-0.5">Memilih divisi &amp; jabatan sesuai struktur nasional</div>
        </div>
      </label>
      <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-4 cursor-pointer transition-colors hover:border-emerald-400 has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50/60">
        <input type="radio" name="kategori" value="Daerah" <?= $selectedCategory === 'Daerah' ? 'checked' : '' ?> required class="mt-1 accent-emerald-700">
        <div>
          <div class="font-semibold text-slate-900">Pengurus Daerah</div>
          <div class="text-xs text-slate-500 mt-0.5">Perwakilan GG Daerah dengan isian divisi &amp; jabatan manual</div>
        </div>
      </label>
    </div>
  </div>

  <div id="general-section" class="space-y-6" <?= $selectedCategory === '' ? 'style="display:none"' : '' ?>>
    <hr class="border-slate-100">

    <div>
      <h3 class="text-sm font-bold uppercase tracking-wider text-emerald-800 mb-4">2. Data Umum Pengurus</h3>
      <div class="grid gap-4 md:grid-cols-2">
        <div>
          <label class="field-label" for="id_pengurus">ID Pengurus</label>
          <?php if ($isEdit): ?>
            <input id="id_pengurus" class="input font-mono bg-slate-50 text-slate-600" value="<?= e($p['id_pengurus']) ?>" disabled>
          <?php else: ?>
            <input id="id_pengurus" class="input font-mono bg-slate-50 text-slate-500" readonly value="Otomatis: P/D-YYYY-NNN">
            <p class="text-xs text-slate-500 mt-1">Dibuat otomatis sesuai kategori, tahun bergabung, dan urutan di tahun tersebut.</p>
          <?php endif; ?>
        </div>
        <div>
          <label class="field-label" for="nama_lengkap">Nama Lengkap</label>
          <input id="nama_lengkap" class="input" name="nama_lengkap" required maxlength="100" value="<?= e($p['nama_lengkap'] ?? '') ?>" placeholder="Nama lengkap pengurus">
        </div>
        <div>
          <label class="field-label" for="instansi">Instansi / Kampus</label>
          <input id="instansi" class="input" name="instansi" required maxlength="100" value="<?= e($p['instansi'] ?? '') ?>" placeholder="Contoh: Universitas Indonesia">
        </div>
        <div>
          <label class="field-label" for="domisili_provinsi">Domisili (Provinsi)</label>
          <select id="domisili_provinsi" class="select" name="domisili_provinsi" required>
            <option value="">-- Pilih Provinsi --</option>
            <?php foreach (array_keys($wilayah) as $prov): ?>
              <option value="<?= e($prov) ?>" <?= $domisiliProv === $prov ? 'selected' : '' ?>><?= e($prov) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="field-label" for="domisili_kabupaten">Domisili (Kabupaten / Kota)</label>
          <select id="domisili_kabupaten" class="select" name="domisili_kabupaten" required data-current="<?= e($domisiliKab) ?>">
            <option value="">-- Pilih Provinsi dahulu --</option>
          </select>
        </div>
        <div>
          <label class="field-label" for="email">Email Pribadi</label>
          <input id="email" class="input" type="email" name="email" required maxlength="100" value="<?= e($p['email'] ?? '') ?>" placeholder="nama@email.com">
        </div>
        <div>
          <label class="field-label" for="no_hp">No. HP / WhatsApp</label>
          <input id="no_hp" class="input" name="no_hp" required maxlength="20" value="<?= e($p['no_hp'] ?? '') ?>" placeholder="08xxxxxxxxxx">
        </div>
        <div>
          <label class="field-label" for="tahun_bergabung">Tahun Bergabung</label>
          <input id="tahun_bergabung" class="input" type="number" name="tahun_bergabung" required min="2000" max="2099" value="<?= e((string)($p['tahun_bergabung'] ?? date('Y'))) ?>" placeholder="2026">
        </div>
        <div>
          <label class="field-label" for="status_aktif">Status</label>
          <select id="status_aktif" class="select" name="status_aktif">
            <option <?= ($p['status_aktif'] ?? 'Aktif') === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
            <option <?= ($p['status_aktif'] ?? '') === 'Nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
          </select>
        </div>
      </div>
    </div>

    <div class="panel-pusat rounded-xl bg-slate-50 border border-slate-200/80 p-4 sm:p-5 space-y-4" <?= $selectedCategory === 'Pusat' ? '' : 'style="display:none"' ?>>
      <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600">3. Detail Pengurus Pusat</h4>
      <div class="grid gap-4 md:grid-cols-2">
        <div>
          <label class="field-label" for="id_divisi">Divisi Pusat</label>
          <select id="id_divisi" class="select" name="id_divisi">
            <option value="">-- Pilih divisi --</option>
            <?php foreach ($divisions as $d): ?>
              <option
                value="<?= e($d['id_divisi']) ?>"
                data-tingkatan="<?= e($d['tingkatan']) ?>"
                <?= ($p['id_divisi'] ?? '') === $d['id_divisi'] ? 'selected' : '' ?>
              >
                <?= e($d['id_divisi'] . ' — [' . $d['tingkatan'] . '] ' . $d['nama_divisi']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="field-label" for="jabatan">Jabatan Pusat</label>
          <select id="jabatan" class="select" name="jabatan" data-current="<?= e($currentPusatRole) ?>">
            <option value="">-- Pilih divisi terlebih dahulu --</option>
          </select>
        </div>
      </div>

      <div id="conc-container" class="space-y-3">
        <?php foreach ($concRoles as $cr): ?>
          <div class="conc-row grid gap-3 md:grid-cols-12 items-end rounded-xl border border-slate-200 bg-white p-3">
            <div class="md:col-span-6">
              <label class="field-label">Divisi Pusat (Conc.)</label>
              <select class="select conc-divisi" name="conc_divisi[]" required>
                <option value="">-- Pilih divisi --</option>
                <?php foreach ($divisions as $d): ?>
                  <option value="<?= e($d['id_divisi']) ?>" data-tingkatan="<?= e($d['tingkatan']) ?>" <?= $cr['id_divisi'] === $d['id_divisi'] ? 'selected' : '' ?>>
                    <?= e($d['id_divisi'] . ' — [' . $d['tingkatan'] . '] ' . $d['nama_divisi']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="md:col-span-4">
              <label class="field-label">Jabatan (Conc.)</label>
              <select class="select conc-jabatan" name="conc_jabatan[]" required data-current="<?= e($cr['jabatan']) ?>">
                <option value="">-- Pilih divisi dahulu --</option>
              </select>
            </div>
            <div class="md:col-span-2 flex justify-end">
              <button type="button" class="btn btn-danger btn-sm conc-remove w-full md:w-auto">Hapus</button>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div>
        <button type="button" id="btn-add-conc" class="btn btn-secondary btn-sm">+ Tambah Jabatan Lainnya (Conc.)</button>
      </div>

      <div class="grid gap-4 md:grid-cols-2 pt-2 border-t border-slate-200/80">
        <div>
          <label class="field-label" for="email_org">Email Organisasi</label>
          <input id="email_org" class="input" name="email_org" type="email" value="<?= e($pp['email_org'] ?? '') ?>" placeholder="nama@greengeneration.id">
        </div>
        <div>
          <label class="field-label">Atasan Langsung (Otomatis)</label>
          <input id="auto-manager-preview" class="input bg-slate-50 text-slate-600" readonly value="Otomatis mengikuti hierarki divisi">
        </div>
      </div>
    </div>

    <div class="panel-daerah rounded-xl bg-slate-50 border border-slate-200/80 p-4 sm:p-5" <?= $selectedCategory === 'Daerah' ? '' : 'style="display:none"' ?>>
      <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-3">3. Detail Pengurus Daerah</h4>
      <div class="grid gap-4 md:grid-cols-3">
        <div>
          <label class="field-label" for="id_ggdaerah">Asal GG Daerah</label>
          <select id="id_ggdaerah" class="select" name="id_ggdaerah">
            <option value="">-- Pilih GG Daerah yang tersedia --</option>
            <?php foreach ($ggDaerahList as $ggd):
              $loc = $ggd['kabupaten_kota'] ? ($ggd['kabupaten_kota'] . ', ' . $ggd['provinsi']) : $ggd['provinsi'];
              $label = $ggd['id_ggdaerah'] . ' — ' . $ggd['nama_ggdaerah'] . ' (' . $loc . ')';
              if (!empty($ggd['sekolah'])) {
                  $label .= ' · ' . $ggd['sekolah'];
              }
            ?>
              <option value="<?= e($ggd['id_ggdaerah']) ?>" <?= ($pd['id_ggdaerah'] ?? '') === $ggd['id_ggdaerah'] ? 'selected' : '' ?>>
                <?= e($label) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="field-label" for="divisi_daerah">Divisi Daerah (Manual)</label>
          <input id="divisi_daerah" class="input" name="divisi_daerah" value="<?= e($pd['divisi'] ?? '') ?>" placeholder="Contoh: Media & Kampanye">
        </div>
        <div>
          <label class="field-label" for="jabatan_daerah">Jabatan Daerah (Manual)</label>
          <input id="jabatan_daerah" class="input" name="jabatan_daerah" value="<?= e($pd['jabatan'] ?? '') ?>" placeholder="Contoh: Koordinator Daerah">
        </div>
      </div>
    </div>

    <div class="flex items-center gap-3 pt-2">
      <button class="btn btn-primary"><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Pengurus' ?></button>
      <a class="btn btn-secondary" href="<?= e(base_url('pengurus/index.php')) ?>">Batal</a>
    </div>
  </div>
</form>

<script>
(function () {
  const rolesMap = <?= json_encode($rolesMap, JSON_UNESCAPED_UNICODE) ?>;
  const wilayah = <?= json_encode($wilayah, JSON_UNESCAPED_UNICODE) ?>;
  const divMeta = <?= json_encode($divMeta, JSON_UNESCAPED_UNICODE) ?>;
  const activeLeaders = <?= json_encode($leaderRows, JSON_UNESCAPED_UNICODE) ?>;
  const selfId = <?= json_encode($isEdit ? $p['id_pengurus'] : '', JSON_UNESCAPED_UNICODE) ?>;
  const autoManagerPreview = document.getElementById('auto-manager-preview');
  const generalSection = document.getElementById('general-section');
  const panelPusat = document.querySelector('.panel-pusat');
  const panelDaerah = document.querySelector('.panel-daerah');
  const divSelect = document.getElementById('id_divisi');
  const roleSelect = document.getElementById('jabatan');
  const domProvSelect = document.getElementById('domisili_provinsi');
  const domKabSelect = document.getElementById('domisili_kabupaten');

  const pusatRequired = ['id_divisi', 'jabatan', 'email_org'];
  const daerahRequired = ['id_ggdaerah', 'divisi_daerah', 'jabatan_daerah'];

  function syncDomisiliKab() {
    const list = wilayah[domProvSelect.value] || [];
    const desired = domKabSelect.dataset.current || domKabSelect.value;
    domKabSelect.innerHTML = '';

    const first = document.createElement('option');
    first.value = '';
    first.textContent = list.length ? '-- Pilih Kabupaten/Kota --' : '-- Pilih Provinsi dahulu --';
    domKabSelect.appendChild(first);

    list.forEach(item => {
      const opt = document.createElement('option');
      opt.value = item;
      opt.textContent = item;
      if (item === desired) opt.selected = true;
      domKabSelect.appendChild(opt);
    });
    domKabSelect.dataset.current = '';
  }

  domProvSelect.addEventListener('change', syncDomisiliKab);
  syncDomisiliKab();

  function fillRoleOptions(divEl, roleEl, suffix = '') {
    const selectedOpt = divEl.options[divEl.selectedIndex];
    const level = selectedOpt ? (selectedOpt.dataset.tingkatan || '') : '';
    const roles = rolesMap[level] || [];
    const desired = roleEl.dataset.current || roleEl.value;

    roleEl.innerHTML = '';
    if (roles.length === 0) {
      const opt = document.createElement('option');
      opt.value = '';
      opt.textContent = '-- Pilih divisi terlebih dahulu --';
      roleEl.appendChild(opt);
      return;
    }

    roles.forEach(role => {
      const opt = document.createElement('option');
      opt.value = role;
      opt.textContent = suffix ? `${role} ${suffix}` : role;
      if (role === desired) opt.selected = true;
      roleEl.appendChild(opt);
    });
    roleEl.dataset.current = '';
  }

  function syncManagerOptions() {
    const divId = divSelect.value;
    const role = roleSelect.value;
    const meta = divMeta[divId];
    if (!meta || !role) {
      autoManagerPreview.value = 'Otomatis mengikuti hierarki divisi';
      return;
    }

    let targetDiv = null;
    let targetRole = null;
    if (meta.tingkatan === 'Section') {
      targetDiv = role === 'Manager' ? meta.id_induk : divId;
      targetRole = role === 'Manager' ? 'General Manager' : 'Manager';
    } else if (meta.tingkatan === 'General Manager') {
      targetDiv = role === 'General Manager' ? meta.id_induk : divId;
      targetRole = role === 'General Manager' ? 'Director' : 'General Manager';
    } else if (meta.tingkatan === 'Department' && role === 'Director') {
      targetDiv = meta.id_induk;
      targetRole = 'President';
    }

    if (!targetDiv || !targetRole) {
      autoManagerPreview.value = 'Tidak ada (Puncak Organisasi)';
      return;
    }

    const found = activeLeaders.find(l => l.id_divisi === targetDiv && l.jabatan === targetRole && l.id_pengurus !== selfId);
    autoManagerPreview.value = found
      ? `${found.nama_lengkap} (${targetRole}${Number(found.is_conc) === 1 ? ' Conc.' : ''})`
      : `Belum ada ${targetRole} aktif di atasnya`;
  }

  function syncRoles() {
    fillRoleOptions(divSelect, roleSelect);
    syncManagerOptions();
  }

  roleSelect.addEventListener('change', syncManagerOptions);

  const concContainer = document.getElementById('conc-container');
  const btnAddConc = document.getElementById('btn-add-conc');
  const divisionOptionsHtml = divSelect.innerHTML;

  function bindConcRow(row) {
    const cDiv = row.querySelector('.conc-divisi');
    const cRole = row.querySelector('.conc-jabatan');
    const btnDel = row.querySelector('.conc-remove');
    cDiv.addEventListener('change', () => fillRoleOptions(cDiv, cRole, '(Conc.)'));
    btnDel.addEventListener('click', () => row.remove());
    fillRoleOptions(cDiv, cRole, '(Conc.)');
  }

  concContainer.querySelectorAll('.conc-row').forEach(bindConcRow);

  btnAddConc.addEventListener('click', () => {
    const row = document.createElement('div');
    row.className = 'conc-row grid gap-3 md:grid-cols-12 items-end rounded-xl border border-slate-200 bg-white p-3';
    row.innerHTML = `
      <div class="md:col-span-6">
        <label class="field-label">Divisi Pusat (Conc.)</label>
        <select class="select conc-divisi" name="conc_divisi[]" required>${divisionOptionsHtml}</select>
      </div>
      <div class="md:col-span-4">
        <label class="field-label">Jabatan (Conc.)</label>
        <select class="select conc-jabatan" name="conc_jabatan[]" required>
          <option value="">-- Pilih divisi terlebih dahulu --</option>
        </select>
      </div>
      <div class="md:col-span-2 flex justify-end">
        <button type="button" class="btn btn-danger btn-sm conc-remove w-full md:w-auto">Hapus</button>
      </div>
    `;
    concContainer.appendChild(row);
    bindConcRow(row);
  });

  function syncCategory(category) {
    if (!category) {
      generalSection.style.display = 'none';
      return;
    }
    generalSection.style.display = 'block';
    const isPusat = category === 'Pusat';
    panelPusat.style.display = isPusat ? 'block' : 'none';
    panelDaerah.style.display = isPusat ? 'none' : 'block';

    pusatRequired.forEach(id => {
      document.getElementById(id).required = isPusat;
    });
    concContainer.querySelectorAll('.conc-divisi, .conc-jabatan').forEach(el => {
      el.required = isPusat;
    });
    daerahRequired.forEach(id => {
      document.getElementById(id).required = !isPusat;
    });

    if (isPusat) syncRoles();
  }

  document.querySelectorAll('input[name=kategori]').forEach(radio => {
    radio.addEventListener('change', () => syncCategory(radio.value));
  });
  divSelect.addEventListener('change', syncRoles);

  const checked = document.querySelector('input[name=kategori]:checked');
  syncCategory(checked ? checked.value : '');
})();
</script>
<?php require __DIR__ . '/../layout/footer.php'; ?>
