<?php
declare(strict_types=1);
$manageableDivIds = user_manageable_kpi_divisions($pdo, $authUser);
$allDivs = $pdo->query('SELECT id_divisi, nama_divisi, tingkatan FROM Divisi')->fetchAll();
sort_divisions_hierarchy($allDivs);
$allowedDivs = array_values(array_filter($allDivs, static fn(array $d): bool => in_array((string) $d['id_divisi'], $manageableDivIds, true)));

require __DIR__ . '/../layout/header.php';
?>
<div class="card p-5 sm:p-6 max-w-2xl">
  <form method="post" action="<?= e(base_url('kpi/save.php')) ?>" class="space-y-4">
    <input type="hidden" name="is_edit" value="<?= $isEdit ? '1' : '0' ?>">
    <?php if ($isEdit): ?>
      <input type="hidden" name="orig_id_divisi" value="<?= e($kpi['id_divisi']) ?>">
      <input type="hidden" name="orig_no_kpi" value="<?= e($kpi['no_kpi']) ?>">
    <?php endif; ?>

    <div>
      <label class="field-label" for="kpi_divisi">Divisi</label>
      <select id="kpi_divisi" name="id_divisi" class="select" required>
        <?php foreach ($allowedDivs as $d): ?>
          <option value="<?= e($d['id_divisi']) ?>" <?= (string) $kpi['id_divisi'] === (string) $d['id_divisi'] ? 'selected' : '' ?>>
            <?= e($d['id_divisi'] . ' — [' . $d['tingkatan'] . '] ' . $d['nama_divisi']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
      <div>
        <label class="field-label" for="no_kpi">No. KPI</label>
        <input id="no_kpi" name="no_kpi" maxlength="10" required value="<?= e($kpi['no_kpi']) ?>" placeholder="Misal: KPI-01" class="input font-mono">
      </div>
      <div>
        <label class="field-label" for="periode">Periode</label>
        <input id="periode" name="periode" maxlength="20" required value="<?= e($kpi['periode']) ?>" placeholder="Misal: 2025/2026" class="input">
      </div>
    </div>

    <div>
      <label class="field-label" for="deskripsi_target">Deskripsi Target KPI</label>
      <textarea id="deskripsi_target" name="deskripsi_target" rows="4" required class="input" placeholder="Uraikan target terukur divisi..."><?= e($kpi['deskripsi_target']) ?></textarea>
    </div>

    <div>
      <label class="field-label" for="persentase_tercapai">Persentase Tercapai (0 - 100%)</label>
      <input id="persentase_tercapai" name="persentase_tercapai" type="number" step="0.01" min="0" max="100" required value="<?= e((string) $kpi['persentase_tercapai']) ?>" class="input">
    </div>

    <div class="flex items-center gap-2 pt-2">
      <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Simpan Perubahan' : 'Simpan KPI' ?></button>
      <a href="<?= e(base_url('kpi/index.php')) ?>" class="btn btn-secondary">Batal</a>
    </div>
  </form>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
