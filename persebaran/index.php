<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
$pdo = db();
$page_title = 'Persebaran Green Generation';
$page_description = 'Peta interaktif persebaran GG Daerah dan Pengurus aktif hingga tingkat Kabupaten/Kota di 38 provinsi.';

// Load active GG Daerah records with active member counts
$ggdRows = $pdo->query(
    "SELECT g.*, COUNT(p.id_pengurus) AS jumlah_pengurus
     FROM GG_Daerah g
     LEFT JOIN Pengurus_Daerah pd ON pd.id_ggdaerah = g.id_ggdaerah
     LEFT JOIN Pengurus p ON p.id_pengurus = pd.id_pengurus AND p.status_aktif = 'Aktif'
     WHERE g.status_aktif = 'Aktif'
     GROUP BY g.id_ggdaerah, g.tingkat_ggd, g.nama_ggdaerah, g.provinsi, g.kabupaten_kota, g.sekolah, g.status_aktif, g.created_at
     ORDER BY g.provinsi, g.kabupaten_kota, g.nama_ggdaerah"
)->fetchAll();

// Load active Pengurus records with parsed domisili (kabupaten_kota, provinsi)
$pengurusRows = $pdo->query(
    "SELECT p.id_pengurus, p.nama_lengkap, p.kategori, p.status_aktif, p.domisili, p.instansi,
            COALESCE(d.nama_divisi, pd.divisi) AS nama_divisi,
            COALESCE(pp.jabatan, pd.jabatan) AS jabatan,
            g.nama_ggdaerah
     FROM Pengurus p
     LEFT JOIN Divisi d ON d.id_divisi = p.id_divisi
     LEFT JOIN Pengurus_Pusat pp ON pp.id_pengurus = p.id_pengurus
     LEFT JOIN Pengurus_Daerah pd ON pd.id_pengurus = p.id_pengurus
     LEFT JOIN GG_Daerah g ON g.id_ggdaerah = pd.id_ggdaerah
     WHERE p.status_aktif = 'Aktif'
     ORDER BY p.nama_lengkap"
)->fetchAll();

foreach ($pengurusRows as &$row) {
    $parts = explode(', ', (string)$row['domisili'], 2);
    $row['kabupaten_kota'] = count($parts) === 2 ? trim($parts[0]) : '';
    $row['provinsi'] = count($parts) === 2 ? trim($parts[1]) : trim((string)$row['domisili']);
}
unset($row);

require __DIR__ . '/../layout/header.php';
?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<div class="card p-4 sm:p-5 mb-5">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-2">
      <span class="text-xs font-bold uppercase tracking-wider text-slate-500 mr-1">Tampilkan Persebaran:</span>
      <button type="button" data-mode="gg_daerah" class="mode-btn btn btn-sm btn-primary">GG Daerah</button>
      <button type="button" data-mode="pengurus" class="mode-btn btn btn-sm btn-secondary">Pengurus (Semua)</button>
      <button type="button" data-mode="pengurus_pusat" class="mode-btn btn btn-sm btn-secondary">Pengurus Pusat</button>
      <button type="button" data-mode="pengurus_daerah" class="mode-btn btn btn-sm btn-secondary">Pengurus Daerah</button>
    </div>
    <div id="map-stats" class="text-xs font-semibold text-emerald-800 bg-emerald-50 px-3 py-1.5 rounded-full"></div>
  </div>
</div>

<div class="card p-4 sm:p-5 mb-5">
  <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
    <div class="flex items-center gap-2 text-sm">
      <button type="button" id="btn-back-id" class="hidden btn btn-secondary btn-sm">&larr; Kembali ke Indonesia</button>
      <div id="map-breadcrumb" class="font-semibold text-slate-800">Indonesia (38 Provinsi)</div>
    </div>
    <div id="map-legend" class="flex flex-wrap items-center gap-2.5 text-xs text-slate-600">
      <span class="font-semibold text-slate-500">Konsentrasi:</span>
      <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded-sm inline-block border border-slate-300" style="background:#e2e8f0"></span> 0</span>
      <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded-sm inline-block" style="background:#a7f3d0"></span> 1</span>
      <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded-sm inline-block" style="background:#34d399"></span> 2–3</span>
      <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded-sm inline-block" style="background:#059669"></span> 4–6</span>
      <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded-sm inline-block" style="background:#064e3b"></span> 7+</span>
    </div>
  </div>
  <div id="persebaran-map" class="w-full h-64 sm:h-80 lg:h-96 rounded-xl border border-slate-200 bg-sky-50/40 z-0"></div>
  <p id="map-hint" class="text-xs text-slate-500 mt-2">Klik salah satu provinsi untuk melihat persebaran hingga tingkat Kabupaten/Kota.</p>
</div>

<div class="card overflow-hidden">
  <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
    <div>
      <h3 id="detail-title" class="text-base font-bold text-slate-900">Detail Persebaran</h3>
      <p id="detail-subtitle" class="text-xs text-slate-500 mt-0.5"></p>
    </div>
    <button type="button" id="btn-clear-kab" class="hidden btn btn-secondary btn-sm">Tampilkan Semua di Provinsi Ini</button>
  </div>
  <div class="overflow-x-auto">
    <table class="table">
      <thead id="detail-thead"></thead>
      <tbody id="detail-tbody"></tbody>
    </table>
  </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
  const ggdData = <?= json_encode($ggdRows, JSON_UNESCAPED_UNICODE) ?>;
  const pengurusData = <?= json_encode($pengurusRows, JSON_UNESCAPED_UNICODE) ?>;
  const provUrl = <?= json_encode(base_url('assets/data/indonesia-38-provinces.geojson')) ?>;
  const provCdnUrl = 'https://cdn.jsdelivr.net/gh/denyherianto/indonesia-geojson-topojson-maps-with-38-provinces@main/GeoJSON/indonesia-38-provinces.geojson';
  const kabUrl = <?= json_encode(base_url('assets/data/indonesia-38-kabupaten.geojson')) ?>;
  const kabCdnUrl = 'https://cdn.jsdelivr.net/gh/ardian28/GeoJson-Indonesia-38-Provinsi@main/Kabupaten/38%20Provinsi%20Indonesia%20-%20Kabupaten.json';

  async function fetchGeoJson(localUrl, cdnUrl) {
    try {
      const res = await fetch(localUrl);
      if (res.ok) return await res.json();
    } catch (_) {}
    const res = await fetch(cdnUrl);
    return await res.json();
  }

  let mode = 'gg_daerah';
  let selectedProv = null;
  let selectedKab = null;
  let provGeo = null;
  let kabGeo = null;
  let currentLayer = null;

  const map = L.map('persebaran-map', { zoomControl: true, attributionControl: false }).setView([-2.2, 118], 4);

  const btnBack = document.getElementById('btn-back-id');
  const btnClearKab = document.getElementById('btn-clear-kab');
  const breadcrumbEl = document.getElementById('map-breadcrumb');
  const statsEl = document.getElementById('map-stats');
  const hintEl = document.getElementById('map-hint');
  const detailTitle = document.getElementById('detail-title');
  const detailSub = document.getElementById('detail-subtitle');
  const detailThead = document.getElementById('detail-thead');
  const detailTbody = document.getElementById('detail-tbody');

  function norm(s) {
    return (s || '').toString().trim().toLowerCase();
  }

  function getActiveDataset() {
    if (mode === 'gg_daerah') return ggdData;
    if (mode === 'pengurus_pusat') return pengurusData.filter(r => r.kategori === 'Pusat');
    if (mode === 'pengurus_daerah') return pengurusData.filter(r => r.kategori === 'Daerah');
    return pengurusData;
  }

  function countByProvince(rows) {
    const counts = new Map();
    rows.forEach(r => {
      const k = norm(r.provinsi);
      if (k) counts.set(k, (counts.get(k) || 0) + 1);
    });
    return counts;
  }

  function countByKab(rows, provName) {
    const counts = new Map();
    const pNorm = norm(provName);
    rows.forEach(r => {
      if (norm(r.provinsi) === pNorm && r.kabupaten_kota) {
        const k = norm(r.kabupaten_kota);
        counts.set(k, (counts.get(k) || 0) + 1);
      }
    });
    return counts;
  }

  const COLORS = ['#e2e8f0', '#a7f3d0', '#34d399', '#059669', '#064e3b'];
  const legendEl = document.getElementById('map-legend');

  function getThresholds(countsMap) {
    let maxCount = 0;
    countsMap.forEach(v => { if (v > maxCount) maxCount = v; });
    if (maxCount <= 4) {
      return [1, 2, 3];
    }
    const b1 = Math.max(1, Math.floor(maxCount * 0.25));
    const b2 = Math.max(b1 + 1, Math.floor(maxCount * 0.50));
    const b3 = Math.max(b2 + 1, Math.floor(maxCount * 0.75));
    return [b1, b2, b3];
  }

  function fillColor(count, thresholds) {
    if (!count) return COLORS[0];
    const [b1, b2, b3] = thresholds;
    if (count > b3) return COLORS[4];
    if (count > b2) return COLORS[3];
    if (count > b1) return COLORS[2];
    return COLORS[1];
  }

  function renderLegend(thresholds) {
    const [b1, b2, b3] = thresholds;
    const rangeLabel = (from, to) => (from === to ? `${from}` : `${from}–${to}`);
    const items = [
      { color: COLORS[0], text: '0', border: true },
      { color: COLORS[1], text: rangeLabel(1, b1) },
      { color: COLORS[2], text: rangeLabel(b1 + 1, b2) },
      { color: COLORS[3], text: rangeLabel(b2 + 1, b3) },
      { color: COLORS[4], text: `${b3 + 1}+` },
    ];
    legendEl.innerHTML = '<span class="font-semibold text-slate-500">Konsentrasi:</span>' +
      items.map(it =>
        `<span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded-sm inline-block ${it.border ? 'border border-slate-300' : ''}" style="background:${it.color}"></span> ${it.text}</span>`
      ).join('');
  }

  function renderMap() {
    if (currentLayer) {
      map.removeLayer(currentLayer);
      currentLayer = null;
    }

    const rows = getActiveDataset();
    const labelUnit = mode === 'gg_daerah' ? 'GG Daerah' : 'Pengurus';

    if (!selectedProv) {
      btnBack.classList.add('hidden');
      btnClearKab.classList.add('hidden');
      breadcrumbEl.textContent = 'Indonesia (38 Provinsi)';
      hintEl.textContent = 'Klik salah satu provinsi untuk melihat persebaran hingga tingkat Kabupaten/Kota.';

      const provCounts = countByProvince(rows);
      const thresholds = getThresholds(provCounts);
      renderLegend(thresholds);
      statsEl.textContent = `${rows.length} ${labelUnit} di ${provCounts.size} Provinsi`;

      currentLayer = L.geoJSON(provGeo, {
        style: f => {
          const cnt = provCounts.get(norm(f.properties.PROVINSI)) || 0;
          return {
            color: '#64748b',
            weight: 0.9,
            fillColor: fillColor(cnt, thresholds),
            fillOpacity: cnt ? 0.85 : 0.6
          };
        },
        onEachFeature: (f, layer) => {
          const name = f.properties.PROVINSI;
          const cnt = provCounts.get(norm(name)) || 0;
          layer.bindTooltip(`<strong>${name}</strong><br>${cnt} ${labelUnit}`, { sticky: true });
          layer.on('click', () => enterProvince(name));
        }
      }).addTo(map);
      map.fitBounds(currentLayer.getBounds(), { padding: [10, 10] });
    } else {
      btnBack.classList.remove('hidden');
      btnClearKab.classList.toggle('hidden', !selectedKab);
      breadcrumbEl.textContent = selectedKab
        ? `Indonesia › ${selectedProv} › ${selectedKab}`
        : `Indonesia › ${selectedProv}`;
      hintEl.textContent = 'Klik salah satu Kabupaten/Kota untuk memfilter tabel di bawah.';

      const kabCounts = countByKab(rows, selectedProv);
      const thresholds = getThresholds(kabCounts);
      renderLegend(thresholds);
      const provTotal = rows.filter(r => norm(r.provinsi) === norm(selectedProv)).length;
      statsEl.textContent = `${provTotal} ${labelUnit} di ${selectedProv}`;

      const filteredFeatures = kabGeo.features.filter(f => norm(f.properties.WADMPR) === norm(selectedProv));
      currentLayer = L.geoJSON({ type: 'FeatureCollection', features: filteredFeatures }, {
        style: f => {
          const kabName = f.properties.WADMKK;
          const cnt = kabCounts.get(norm(kabName)) || 0;
          const isSel = selectedKab && norm(selectedKab) === norm(kabName);
          return {
            color: isSel ? '#064e3b' : '#475569',
            weight: isSel ? 2.2 : 0.9,
            fillColor: fillColor(cnt, thresholds),
            fillOpacity: cnt ? 0.88 : 0.55
          };
        },
        onEachFeature: (f, layer) => {
          const kabName = f.properties.WADMKK;
          const cnt = kabCounts.get(norm(kabName)) || 0;
          layer.bindTooltip(`<strong>${kabName}</strong><br>${cnt} ${labelUnit}`, { sticky: true });
          layer.on('click', () => {
            selectedKab = (selectedKab && norm(selectedKab) === norm(kabName)) ? null : kabName;
            renderMap();
            renderTable();
          });
        }
      }).addTo(map);

      if (filteredFeatures.length) {
        map.fitBounds(currentLayer.getBounds(), { padding: [16, 16] });
      }
    }
  }

  function enterProvince(provName) {
    selectedProv = provName;
    selectedKab = null;
    if (kabGeo) {
      renderMap();
      renderTable();
      return;
    }
    hintEl.textContent = 'Memuat peta Kabupaten/Kota...';
    fetchGeoJson(kabUrl, kabCdnUrl)
      .then(data => {
        kabGeo = data;
        renderMap();
        renderTable();
      });
  }

  function esc(str) {
    return (str ?? '').toString()
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function renderTable() {
    let rows = getActiveDataset();
    if (selectedProv) {
      rows = rows.filter(r => norm(r.provinsi) === norm(selectedProv));
    }
    if (selectedKab) {
      rows = rows.filter(r => norm(r.kabupaten_kota) === norm(selectedKab));
    }

    const scopeText = selectedKab
      ? `${selectedKab}, ${selectedProv}`
      : (selectedProv ? `Provinsi ${selectedProv}` : 'Seluruh Indonesia');

    if (mode === 'gg_daerah') {
      detailTitle.textContent = `Daftar GG Daerah — ${scopeText}`;
      detailSub.textContent = `Menampilkan ${rows.length} unit GG Daerah.`;
      detailThead.innerHTML = '<tr><th>ID</th><th>Nama GG Daerah</th><th>Provinsi</th><th>Kabupaten/Kota</th><th>Sekolah</th><th>Pengurus</th><th>Status</th></tr>';
      detailTbody.innerHTML = rows.length
        ? rows.map(r => `
            <tr>
              <td><span class="font-mono text-xs font-semibold px-2 py-1 rounded-md bg-slate-100 text-slate-700">${esc(r.id_ggdaerah)}</span></td>
              <td><strong class="text-slate-900">${esc(r.nama_ggdaerah)}</strong></td>
              <td>${esc(r.provinsi)}</td>
              <td>${r.kabupaten_kota ? esc(r.kabupaten_kota) : '<span class="text-slate-400 italic">-</span>'}</td>
              <td>${r.sekolah ? esc(r.sekolah) : '<span class="text-slate-400 italic">-</span>'}</td>
              <td><span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800">${Number(r.jumlah_pengurus)} pengurus</span></td>
              <td><span class="badge ${r.status_aktif === 'Aktif' ? 'badge-active' : 'badge-inactive'}">${esc(r.status_aktif)}</span></td>
            </tr>`).join('')
        : '<tr><td colspan="7" class="text-center text-slate-500 py-8">Belum ada data GG Daerah di wilayah ini.</td></tr>';
    } else {
      detailTitle.textContent = `Daftar Pengurus — ${scopeText}`;
      detailSub.textContent = `Menampilkan ${rows.length} pengurus berdasarkan domisili.`;
      detailThead.innerHTML = '<tr><th>ID</th><th>Nama Pengurus</th><th>Kategori</th><th>Divisi / GG Daerah</th><th>Jabatan</th><th>Domisili</th><th>Status</th></tr>';
      detailTbody.innerHTML = rows.length
        ? rows.map(r => `
            <tr>
              <td><span class="font-mono text-xs font-semibold px-2 py-1 rounded-md bg-slate-100 text-slate-700">${esc(r.id_pengurus)}</span></td>
              <td><strong class="text-slate-900">${esc(r.nama_lengkap)}</strong><div class="text-xs text-slate-500">${esc(r.instansi)}</div></td>
              <td><span class="badge ${r.kategori === 'Pusat' ? 'badge-pusat' : 'badge-daerah'}">${esc(r.kategori)}</span></td>
              <td>${esc(r.nama_divisi)}${r.nama_ggdaerah ? `<div class="text-xs text-slate-500">${esc(r.nama_ggdaerah)}</div>` : ''}</td>
              <td>${esc(r.jabatan)}</td>
              <td class="text-xs text-slate-600">${esc(r.domisili)}</td>
              <td><span class="badge ${r.status_aktif === 'Aktif' ? 'badge-active' : 'badge-inactive'}">${esc(r.status_aktif)}</span></td>
            </tr>`).join('')
        : '<tr><td colspan="7" class="text-center text-slate-500 py-8">Belum ada data pengurus di wilayah ini.</td></tr>';
    }
  }

  document.querySelectorAll('.mode-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      mode = btn.dataset.mode;
      document.querySelectorAll('.mode-btn').forEach(b => {
        b.classList.toggle('btn-primary', b === btn);
        b.classList.toggle('btn-secondary', b !== btn);
      });
      renderMap();
      renderTable();
    });
  });

  btnBack.addEventListener('click', () => {
    selectedProv = null;
    selectedKab = null;
    renderMap();
    renderTable();
  });

  btnClearKab.addEventListener('click', () => {
    selectedKab = null;
    renderMap();
    renderTable();
  });

  fetchGeoJson(provUrl, provCdnUrl)
    .then(data => {
      provGeo = data;
      renderMap();
      renderTable();
    });
})();
</script>
<?php require __DIR__ . '/../layout/footer.php'; ?>
