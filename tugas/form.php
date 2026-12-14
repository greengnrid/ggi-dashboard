<?php
declare(strict_types=1);
$kpis = $pdo->query(
    "SELECT k.id_divisi, k.no_kpi, k.periode, k.deskripsi_target, d.nama_divisi
     FROM Jobdesk_KPI k
     JOIN Divisi d ON d.id_divisi = k.id_divisi
     ORDER BY k.id_divisi, k.no_kpi"
)->fetchAll();

$pengurusList = $pdo->query(
    "SELECT p.id_pengurus, p.nama_lengkap, COALESCE(d.nama_divisi, pd.divisi) AS nama_divisi, COALESCE(pp.jabatan, pd.jabatan) AS jabatan
     FROM Pengurus p
     LEFT JOIN Divisi d ON d.id_divisi = p.id_divisi
     LEFT JOIN Pengurus_Pusat pp ON pp.id_pengurus = p.id_pengurus
     LEFT JOIN Pengurus_Daerah pd ON pd.id_pengurus = p.id_pengurus
     WHERE p.status_aktif = 'Aktif'
     ORDER BY p.nama_lengkap"
)->fetchAll();

$selectedKpiKey = ($tugas['id_divisi'] !== '' && $tugas['no_kpi'] !== '')
    ? ($tugas['id_divisi'] . '|' . $tugas['no_kpi'])
    : '';

require __DIR__ . '/../layout/header.php';
?>
<?php if (!$kpis): ?>
  <div class="flash flash-error">
    Belum ada data KPI di sistem. Minta Manager / Director / Admin untuk menambahkan minimal 1 KPI di tab <strong>KPI Divisi</strong> terlebih dahulu sebelum membuat tugas.
  </div>
<?php endif; ?>

<div class="card p-5 sm:p-6 max-w-2xl">
  <form method="post" action="<?= e(base_url('tugas/save.php')) ?>" class="space-y-4">
    <input type="hidden" name="id_tugas" value="<?= e($tugas['id_tugas']) ?>">

    <div>
      <label class="field-label" for="kpi_key">KPI Divisi Terkait</label>
      <select id="kpi_key" name="kpi_key" class="select" required <?= !$kpis ? 'disabled' : '' ?>>
        <option value="">-- Pilih KPI Divisi --</option>
        <?php foreach ($kpis as $k):
          $val = $k['id_divisi'] . '|' . $k['no_kpi'];
          $shortTarget = mb_strimwidth((string) $k['deskripsi_target'], 0, 70, '...');
        ?>
          <option value="<?= e($val) ?>" <?= $selectedKpiKey === $val ? 'selected' : '' ?>>
            <?= e('[' . $k['id_divisi'] . ' ' . $k['nama_divisi'] . '] ' . $k['no_kpi'] . ' (' . $k['periode'] . ') — ' . $shortTarget) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div>
      <label class="field-label" for="nama_tugas">Nama Tugas</label>
      <input id="nama_tugas" name="nama_tugas" maxlength="100" required value="<?= e($tugas['nama_tugas']) ?>" placeholder="Misal: Susun laporan progres bulanan..." class="input">
    </div>

    <div>
      <label class="field-label" for="deskripsi">Deskripsi Detail (Opsional)</label>
      <textarea id="deskripsi" name="deskripsi" rows="3" class="input" placeholder="Detail instruksi atau catatan tugas..."><?= e($tugas['deskripsi'] ?? '') ?></textarea>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
      <div>
        <label class="field-label" for="start_date">Tanggal Mulai (Start Date)</label>
        <input id="start_date" name="start_date" type="date" required value="<?= e((string) ($tugas['start_date'] ?? '')) ?>" class="input">
      </div>
      <div>
        <label class="field-label" for="end_date">Tanggal Selesai (End Date)</label>
        <input id="end_date" name="end_date" type="date" required value="<?= e((string) ($tugas['end_date'] ?? '')) ?>" class="input">
      </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
      <div>
        <label class="field-label" for="id_pengurus">Penanggung Jawab (Assignee)</label>
        <select id="id_pengurus" name="id_pengurus" class="select" required>
          <option value="">-- Pilih Pengurus --</option>
          <?php foreach ($pengurusList as $p): ?>
            <option value="<?= e($p['id_pengurus']) ?>" <?= (string) $tugas['id_pengurus'] === (string) $p['id_pengurus'] ? 'selected' : '' ?>>
              <?= e($p['nama_lengkap'] . ' (' . ($p['jabatan'] ?? '-') . ' - ' . ($p['nama_divisi'] ?? '-') . ')') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="field-label" for="status_penyelesaian">Status Penyelesaian</label>
        <select id="status_penyelesaian" name="status_penyelesaian" class="select" required>
          <?php foreach (['Belum Dikerjakan', 'Sedang Dikerjakan', 'Selesai'] as $st): ?>
            <option value="<?= e($st) ?>" <?= $tugas['status_penyelesaian'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div>
      <label class="field-label" for="tags-search">Tag Pengurus Terkait (Opsional)</label>
      <input id="tags-search" type="text" placeholder="Ketik nama pengurus untuk menyaring daftar tag..." class="input mb-2 !py-1.5 !text-xs">
      <div id="tags-box" class="max-h-44 overflow-y-auto rounded-xl border border-slate-200 p-2.5 space-y-1 bg-slate-50/50">
        <?php foreach ($pengurusList as $p):
          $checked = in_array((string) $p['id_pengurus'], $selectedTags, true);
        ?>
          <label class="tag-option flex items-center gap-2.5 px-2 py-1 rounded-lg hover:bg-white cursor-pointer text-xs">
            <input type="checkbox" name="tags[]" value="<?= e($p['id_pengurus']) ?>" <?= $checked ? 'checked' : '' ?> class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-600">
            <span class="font-semibold text-slate-800"><?= e($p['nama_lengkap']) ?></span>
            <span class="text-slate-400"><?= e(($p['jabatan'] ?? '-') . ' · ' . ($p['nama_divisi'] ?? '-')) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="flex items-center gap-2 pt-2">
      <button type="submit" class="btn btn-primary" <?= !$kpis ? 'disabled' : '' ?>><?= $isEdit ? 'Simpan Perubahan' : 'Buat Penugasan' ?></button>
      <a href="<?= e(base_url('tugas/index.php')) ?>" class="btn btn-secondary">Batal</a>
    </div>
  </form>
</div>

<script>
const tagSearch = document.getElementById('tags-search');
if (tagSearch) {
  tagSearch.addEventListener('input', () => {
    const q = tagSearch.value.trim().toLowerCase();
    document.querySelectorAll('#tags-box .tag-option').forEach(el => {
      el.style.display = el.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  });
}
</script>
<?php require __DIR__ . '/../layout/footer.php'; ?>
