<?php
// Shared GG Daerah create/edit form renderer.
$isEdit = isset($region);
$page_title = $isEdit ? 'Ubah GG Daerah' : 'Tambah GG Daerah';
$page_description = 'Kelola informasi GG Daerah berdasarkan tingkat Provinsi, Kabupaten/Kota, atau Sekolah.';
$wilayah = wilayah_indonesia();
$levels = array_keys(ggdaerah_levels());
$selectedLevel = $region['tingkat_ggd'] ?? 'Kabupaten/Kota';
$selectedProv = $region['provinsi'] ?? '';
$selectedKab = $region['kabupaten_kota'] ?? '';

require __DIR__ . '/../layout/header.php';
?>
<form method="post" action="<?= e(base_url('gg_daerah/save.php')) ?>" class="card p-5 sm:p-6 max-w-2xl space-y-4">
  <div class="grid gap-4 sm:grid-cols-2">
    <div>
      <label class="field-label" for="id_ggdaerah">ID GG Daerah</label>
      <?php if ($isEdit): ?>
        <input id="id_ggdaerah" class="input font-mono bg-slate-50 text-slate-600" readonly value="<?= e($region['id_ggdaerah']) ?>">
        <input type="hidden" name="original_id" value="<?= e($region['id_ggdaerah']) ?>">
      <?php else: ?>
        <input id="id_ggdaerah" class="input font-mono bg-slate-50 text-slate-500" readonly value="Otomatis: GGD-PROV/KAB/SEK-NNN">
      <?php endif; ?>
    </div>
    <div>
      <label class="field-label" for="tingkat_ggd">Tingkat GG Daerah</label>
      <select id="tingkat_ggd" class="select" name="tingkat_ggd" required>
        <?php foreach ($levels as $lvl): ?>
          <option value="<?= e($lvl) ?>" <?= $selectedLevel === $lvl ? 'selected' : '' ?>><?= e($lvl) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>

  <div class="grid gap-4 sm:grid-cols-2">
    <div>
      <label class="field-label" for="nama_ggdaerah">Nama GG Daerah</label>
      <input id="nama_ggdaerah" class="input" name="nama_ggdaerah" maxlength="100" required value="<?= e($region['nama_ggdaerah'] ?? '') ?>" placeholder="Contoh: GG Daerah Bandung">
    </div>
    <div>
      <label class="field-label" for="status_aktif">Status</label>
      <select id="status_aktif" class="select" name="status_aktif">
        <option <?= ($region['status_aktif'] ?? 'Aktif') === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
        <option <?= ($region['status_aktif'] ?? '') === 'Nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
      </select>
    </div>
  </div>

  <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-4 space-y-4">
    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600">Hierarki Wilayah (Provinsi → Kabupaten/Kota → Sekolah)</h4>
    <div class="grid gap-4 sm:grid-cols-2">
      <div>
        <label class="field-label" for="provinsi">Provinsi</label>
        <select id="provinsi" class="select" name="provinsi" required>
          <option value="">-- Pilih Provinsi --</option>
          <?php foreach (array_keys($wilayah) as $prov): ?>
            <option value="<?= e($prov) ?>" <?= $selectedProv === $prov ? 'selected' : '' ?>><?= e($prov) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div id="kab-wrap">
        <label class="field-label" for="kabupaten_kota">Kabupaten / Kota</label>
        <select id="kabupaten_kota" class="select" name="kabupaten_kota" data-current="<?= e($selectedKab) ?>">
          <option value="">-- Pilih Provinsi dahulu --</option>
        </select>
      </div>
    </div>
    <div id="sekolah-wrap">
      <label class="field-label" for="sekolah">Sekolah (Isian Manual)</label>
      <input id="sekolah" class="input" name="sekolah" maxlength="150" value="<?= e($region['sekolah'] ?? '') ?>" placeholder="Contoh: SMAN 3 Bandung">
    </div>
    <p id="level-note" class="text-xs text-slate-500"></p>
  </div>

  <div class="pt-2 flex items-center gap-2">
    <button class="btn btn-primary">Simpan GG Daerah</button>
    <a class="btn btn-secondary" href="<?= e(base_url('gg_daerah/index.php')) ?>">Batal</a>
  </div>
</form>

<script>
(function () {
  const wilayah = <?= json_encode($wilayah, JSON_UNESCAPED_UNICODE) ?>;
  const levelSelect = document.getElementById('tingkat_ggd');
  const provSelect = document.getElementById('provinsi');
  const kabSelect = document.getElementById('kabupaten_kota');
  const sekolahInput = document.getElementById('sekolah');
  const kabWrap = document.getElementById('kab-wrap');
  const sekolahWrap = document.getElementById('sekolah-wrap');
  const levelNote = document.getElementById('level-note');

  function syncLevel() {
    const lvl = levelSelect.value;
    const needKab = (lvl === 'Kabupaten/Kota' || lvl === 'Sekolah');
    const needSek = (lvl === 'Sekolah');

    kabWrap.style.display = needKab ? 'block' : 'none';
    kabSelect.required = needKab;
    if (!needKab) kabSelect.value = '';

    sekolahWrap.style.display = needSek ? 'block' : 'none';
    sekolahInput.required = needSek;
    if (!needSek) sekolahInput.value = '';

    if (lvl === 'Provinsi') {
      levelNote.textContent = 'Maksimal 1 GG Daerah tingkat Provinsi per provinsi (ID: GGD-PROV-NNN).';
    } else if (lvl === 'Kabupaten/Kota') {
      levelNote.textContent = 'Maksimal 1 GG Daerah tingkat Kabupaten/Kota per kabupaten/kota (ID: GGD-KAB-NNN).';
    } else {
      levelNote.textContent = 'Unit GG Daerah tingkat Sekolah (ID: GGD-SEK-NNN).';
    }
  }

  function syncKab() {
    const list = wilayah[provSelect.value] || [];
    const desired = kabSelect.dataset.current || kabSelect.value;
    kabSelect.innerHTML = '';

    const firstOpt = document.createElement('option');
    firstOpt.value = '';
    firstOpt.textContent = list.length ? '-- Pilih Kabupaten/Kota --' : '-- Pilih Provinsi dahulu --';
    kabSelect.appendChild(firstOpt);

    list.forEach(item => {
      const opt = document.createElement('option');
      opt.value = item;
      opt.textContent = item;
      if (item === desired) opt.selected = true;
      kabSelect.appendChild(opt);
    });
    kabSelect.dataset.current = '';
  }

  levelSelect.addEventListener('change', syncLevel);
  provSelect.addEventListener('change', syncKab);
  syncLevel();
  syncKab();
})();
</script>
<?php require __DIR__ . '/../layout/footer.php'; ?>
