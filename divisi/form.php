<?php
// Shared division create/edit form renderer.
$isEdit = isset($division);
$page_title = $isEdit ? 'Ubah Divisi' : 'Tambah Divisi';
$page_description = 'Kelola data divisi, tingkatan jabatan, dan struktur pertanggungjawaban.';

$allDivisions = db()->query('SELECT id_divisi, nama_divisi, tingkatan FROM Divisi')->fetchAll();
sort_divisions_hierarchy($allDivisions);

$levels = division_levels();
$selectedLevel = $division['tingkatan'] ?? 'Section';
$selectedParent = $division['id_induk'] ?? '';

require __DIR__ . '/../layout/header.php';
?>
<form method="post" action="<?= e(base_url('divisi/save.php')) ?>" class="card p-5 sm:p-6 max-w-xl space-y-4">
  <div>
    <label class="field-label" for="id_divisi">ID Divisi (PK)</label>
    <?php if ($isEdit): ?>
      <input id="id_divisi" class="input font-mono bg-slate-50 text-slate-600" name="id_divisi" readonly value="<?= e($division['id_divisi']) ?>">
      <input type="hidden" name="original_id" value="<?= e($division['id_divisi']) ?>">
    <?php else: ?>
      <input id="id_divisi" class="input font-mono bg-slate-50 text-slate-500" readonly value="Otomatis berdasarkan hierarki (mis. 1.1.1.4)">
      <p class="text-xs text-slate-500 mt-1">Nomor ID dibuat otomatis oleh sistem mengikuti divisi induk dan urutan cabang.</p>
    <?php endif; ?>
  </div>

  <div>
    <label class="field-label" for="tingkatan">Tingkatan Divisi</label>
    <select id="tingkatan" class="select" name="tingkatan" required>
      <?php foreach ($levels as $lvl): ?>
        <option value="<?= e($lvl) ?>" <?= $selectedLevel === $lvl ? 'selected' : '' ?>><?= e($lvl) ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div id="parent-field">
    <label class="field-label" for="id_induk">Bertanggung Jawab Kepada</label>
    <select id="id_induk" class="select" name="id_induk">
      <option value="">-- Pilih divisi di atasnya --</option>
      <?php foreach ($allDivisions as $opt): ?>
        <?php if ($isEdit && $opt['id_divisi'] === $division['id_divisi']) continue; ?>
        <option
          value="<?= e($opt['id_divisi']) ?>"
          data-tingkatan="<?= e($opt['tingkatan']) ?>"
          <?= $selectedParent === $opt['id_divisi'] ? 'selected' : '' ?>
        >
          <?= e($opt['id_divisi'] . ' — [' . $opt['tingkatan'] . '] ' . $opt['nama_divisi']) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <p id="parent-hint" class="text-xs text-slate-500 mt-1"></p>
  </div>

  <div>
    <label class="field-label" for="nama_divisi">Nama Divisi</label>
    <input id="nama_divisi" class="input" name="nama_divisi" maxlength="100" required value="<?= e($division['nama_divisi'] ?? '') ?>" placeholder="Contoh: NATIONAL AND GENERAL PROJECT">
  </div>

  <div class="pt-2 flex items-center gap-2">
    <button class="btn btn-primary">Simpan Divisi</button>
    <a class="btn btn-secondary" href="<?= e(base_url('divisi/index.php')) ?>">Batal</a>
  </div>
</form>

<script>
(function () {
  const parentMap = {
    'President Director': null,
    'Department': 'President Director',
    'General Manager': 'Department',
    'Section': 'General Manager'
  };
  const levelSelect = document.getElementById('tingkatan');
  const parentField = document.getElementById('parent-field');
  const parentSelect = document.getElementById('id_induk');
  const parentHint = document.getElementById('parent-hint');

  function syncParentOptions() {
    const level = levelSelect.value;
    const expectedParent = parentMap[level];

    if (!expectedParent) {
      parentField.classList.add('hidden');
      parentSelect.required = false;
      parentSelect.value = '';
      parentHint.textContent = '';
      return;
    }

    parentField.classList.remove('hidden');
    parentSelect.required = true;
    parentHint.textContent = 'Menampilkan pilihan divisi tingkat ' + expectedParent + '.';

    let firstValid = null;
    let currentStillValid = false;
    Array.from(parentSelect.options).forEach((opt, idx) => {
      if (idx === 0) return;
      const match = opt.dataset.tingkatan === expectedParent;
      opt.hidden = !match;
      opt.disabled = !match;
      if (match) {
        if (!firstValid) firstValid = opt.value;
        if (opt.value === parentSelect.value) currentStillValid = true;
      }
    });

    if (!currentStillValid) {
      parentSelect.value = firstValid || '';
    }
  }

  levelSelect.addEventListener('change', syncParentOptions);
  syncParentOptions();
})();
</script>
<?php require __DIR__ . '/../layout/footer.php'; ?>
