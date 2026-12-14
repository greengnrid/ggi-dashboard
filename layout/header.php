<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';
$authUser = require_login();

$scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
$inPengurus = strpos($scriptPath, '/pengurus/') !== false;
$inDivisi = strpos($scriptPath, '/divisi/') !== false;
$inGgDaerah = strpos($scriptPath, '/gg_daerah/') !== false;
$inPersebaran = strpos($scriptPath, '/persebaran/') !== false;
$inOrgChart = strpos($scriptPath, '/org_chart/') !== false;
$inKpi = strpos($scriptPath, '/kpi/') !== false;
$inTugas = strpos($scriptPath, '/tugas/') !== false;
$inAkun = basename($scriptPath) === 'akun.php';

$nav = [
    [
        'label' => 'Dashboard',
        'href' => base_url('index.php'),
        'active' => !$inPengurus && !$inDivisi && !$inGgDaerah && !$inPersebaran && !$inOrgChart && !$inKpi && !$inTugas && !$inAkun && basename($scriptPath) === 'index.php',
        'icon' => '<svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>',
    ],
    [
        'label' => 'KPI Divisi',
        'href' => base_url('kpi/index.php'),
        'active' => $inKpi,
        'icon' => '<svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>',
    ],
    [
        'label' => 'Penugasan',
        'href' => base_url('tugas/index.php'),
        'active' => $inTugas,
        'icon' => '<svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>',
    ],
    [
        'label' => 'Data Pengurus',
        'href' => base_url('pengurus/index.php'),
        'active' => $inPengurus,
        'icon' => '<svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>',
    ],
    [
        'label' => 'Data Divisi',
        'href' => base_url('divisi/index.php'),
        'active' => $inDivisi,
        'icon' => '<svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>',
    ],
    [
        'label' => 'Data GG Daerah',
        'href' => base_url('gg_daerah/index.php'),
        'active' => $inGgDaerah,
        'icon' => '<svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>',
    ],
    [
        'label' => 'Persebaran GG',
        'href' => base_url('persebaran/index.php'),
        'active' => $inPersebaran,
        'icon' => '<svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>',
    ],
    [
        'label' => 'Org Chart',
        'href' => base_url('org_chart/index.php'),
        'active' => $inOrgChart,
        'icon' => '<svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v4m0 0H7a2 2 0 00-2 2v2m7-4h5a2 2 0 012 2v2M5 12h4v4H5v-4zm10 0h4v4h-4v-4zm-5-8h4v4h-4V4z"/></svg>',
    ],
];
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($page_title ?? 'Dasbor GGI') ?> — Green Generation Indonesia</title>
<link rel="icon" type="image/webp" href="<?= e(base_url('logo.webp')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>tailwind.config={theme:{extend:{fontFamily:{sans:['Inter','system-ui','sans-serif'],mono:['JetBrains Mono','monospace']}}}}</script>
<style>
body{font-family:Inter,system-ui,sans-serif;background:#f4f7f5;color:#0f172a;-webkit-font-smoothing:antialiased}
.card{background:#fff;border:1px solid rgba(15,23,42,.08);border-radius:16px;box-shadow:0 1px 3px rgba(15,23,42,.04),0 1px 2px rgba(15,23,42,.02)}
.card-hover{transition:transform .16s ease,box-shadow .16s ease}
.card-hover:hover{transform:translateY(-1px);box-shadow:0 8px 20px -6px rgba(6,78,59,.10),0 2px 6px rgba(15,23,42,.04)}
.input,.select{width:100%;border:1px solid #cbd5e1;border-radius:10px;background:#fff;padding:.625rem .875rem;font-size:.925rem;color:#0f172a;transition:border-color .15s ease,box-shadow .15s ease}
.input:focus,.select:focus{outline:none;border-color:#059669;box-shadow:0 0 0 3px rgba(5,150,105,.14)}
.input:disabled,.input[readonly]{background:#f1f5f9;color:#64748b;cursor:not-allowed}
.field-label{display:block;font-size:.82rem;font-weight:600;color:#334155;margin-bottom:.38rem}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:.45rem;padding:.6rem 1rem;border-radius:10px;font-size:.9rem;font-weight:600;text-decoration:none;border:1px solid transparent;cursor:pointer;transition:all .15s ease;white-space:nowrap}
.btn-sm{padding:.42rem .75rem;font-size:.82rem;border-radius:8px}
.btn-primary{background:#047857;color:#fff;box-shadow:0 1px 2px rgba(4,120,87,.25)}.btn-primary:hover{background:#065f46}
.btn-secondary{background:#f1f5f9;color:#1e293b;border-color:#e2e8f0}.btn-secondary:hover{background:#e2e8f0}
.btn-danger{background:#fef2f2;color:#b91c1c;border-color:#fecaca}.btn-danger:hover{background:#fee2e2}
.table{width:100%;border-collapse:collapse}
.table th,.table td{padding:.85rem 1rem;border-bottom:1px solid #f1f5f9;text-align:left;font-size:.9rem;vertical-align:middle}
.table th{font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#64748b;background:#f8fafc;border-bottom:1px solid #e2e8f0}
.table tbody tr{transition:background-color .12s ease}
.table tbody tr:hover{background:#f8faf9}
.table tbody tr:last-child td{border-bottom:none}
.badge{display:inline-flex;align-items:center;gap:.35rem;padding:.25rem .65rem;border-radius:999px;font-size:.76rem;font-weight:600}
.badge-active{background:#dcfce7;color:#166534}.badge-inactive{background:#fee2e2;color:#991b1b}
.badge-pusat{background:#e0f2fe;color:#0369a1}.badge-daerah{background:#ffedd5;color:#c2410c}
.flash{display:flex;align-items:center;gap:.65rem;padding:.85rem 1rem;border-radius:12px;font-size:.92rem;font-weight:600;margin:0 0 1rem;border:1px solid transparent}
.flash-success{background:#ecfdf5;color:#065f46;border-color:#a7f3d0}
.flash-error{background:#fef2f2;color:#991b1b;border-color:#fecaca}
@media (max-width: 639px){
  html{font-size:14px}
  .table th,.table td{padding:.65rem .75rem;font-size:.82rem}
  .input,.select{padding:.5rem .75rem;font-size:.875rem}
  .btn{padding:.5rem .85rem;font-size:.84rem}
}
</style>
</head>
<body>
<div class="min-h-screen flex flex-col md:flex-row overflow-x-hidden">
  <!-- Mobile top bar -->
  <header class="md:hidden sticky top-0 z-30 flex items-center justify-between bg-emerald-950 text-white px-4 py-3 shadow-sm">
    <a href="<?= e(base_url('index.php')) ?>" class="flex items-center gap-3">
      <div class="w-9 h-9 rounded-lg bg-white p-1 flex items-center justify-center shrink-0">
        <img src="<?= e(base_url('logo.webp')) ?>" alt="Logo GGI" class="w-full h-full object-contain">
      </div>
      <div>
        <div class="text-sm font-bold leading-tight">Green Generation Indonesia</div>
        <div class="text-[11px] text-emerald-200/80">Dashboard Kepengurusan</div>
      </div>
    </a>
    <button type="button" id="mobileMenuBtn" aria-label="Buka menu" class="rounded-lg p-2 text-emerald-100 hover:bg-emerald-900">
      <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
    </button>
  </header>

  <!-- Mobile drawer -->
  <div id="mobileNav" class="md:hidden hidden bg-white border-b border-slate-200 px-4 py-3 space-y-1 shadow-sm">
    <?php foreach ($nav as $item): ?>
      <a href="<?= e($item['href']) ?>" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold <?= $item['active'] ? 'bg-emerald-50 text-emerald-800' : 'text-slate-600 hover:bg-slate-100' ?>">
        <?= $item['icon'] ?>
        <span><?= e($item['label']) ?></span>
      </a>
    <?php endforeach; ?>
    <div class="pt-2 mt-2 border-t border-slate-200 flex items-center justify-between gap-2 px-2">
      <div class="min-w-0">
        <div class="text-xs font-bold text-slate-800 truncate"><?= e($authUser['nama_lengkap'] ?? $authUser['email']) ?></div>
        <div class="text-[11px] text-slate-500 truncate"><?= e(user_display_role_label($authUser)) ?></div>
      </div>
      <div class="flex items-center gap-1.5 shrink-0">
        <a href="<?= e(base_url('akun.php')) ?>" class="btn btn-secondary btn-sm">Akun</a>
        <a href="<?= e(base_url('logout.php')) ?>" class="btn btn-danger btn-sm">Keluar</a>
      </div>
    </div>
  </div>

  <!-- Desktop & tablet sidebar -->
  <aside class="hidden md:flex md:w-60 lg:w-[272px] md:shrink-0 md:sticky md:top-0 md:h-screen flex-col border-r border-slate-200/80 bg-white p-4 overflow-y-auto">
    <a href="<?= e(base_url('index.php')) ?>" class="rounded-2xl bg-gradient-to-br from-emerald-900 via-emerald-900 to-emerald-800 p-4 text-white mb-5 shadow-sm flex items-center gap-3.5 group">
      <div class="w-12 h-12 rounded-xl bg-white p-1.5 shadow-sm shrink-0 flex items-center justify-center transition-transform group-hover:scale-105">
        <img src="<?= e(base_url('logo.webp')) ?>" alt="Logo Green Generation Indonesia" class="w-full h-full object-contain">
      </div>
      <div class="min-w-0">
        <p class="text-[10px] font-bold tracking-wider uppercase text-emerald-200/90">GGI HR Dashboard</p>
        <h1 class="mt-0.5 text-sm font-bold leading-snug text-white">Green Generation Indonesia</h1>
      </div>
    </a>

    <div class="px-2 mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">Menu Utama</div>
    <nav class="space-y-1">
      <?php foreach ($nav as $item): ?>
        <a href="<?= e($item['href']) ?>" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-semibold transition-colors <?= $item['active'] ? 'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-200/70' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' ?>">
          <span class="<?= $item['active'] ? 'text-emerald-700' : 'text-slate-400' ?>"><?= $item['icon'] ?></span>
          <span><?= e($item['label']) ?></span>
        </a>
      <?php endforeach; ?>
    </nav>

    <div class="mt-auto pt-4 border-t border-slate-200/80 space-y-2">
      <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3">
        <p class="text-xs font-bold text-slate-900 truncate"><?= e($authUser['nama_lengkap'] ?? 'Administrator') ?></p>
        <p class="text-[11px] text-slate-500 truncate mt-0.5"><?= e($authUser['email']) ?></p>
        <span class="inline-block mt-1.5 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-800 max-w-full truncate">
          <?= e(user_display_role_label($authUser)) ?>
        </span>
      </div>
      <div class="grid grid-cols-2 gap-1.5">
        <a href="<?= e(base_url('akun.php')) ?>" class="btn btn-secondary btn-sm text-xs justify-center <?= $inAkun ? '!bg-emerald-50 !text-emerald-800 !border-emerald-200' : '' ?>">Akun</a>
        <a href="<?= e(base_url('logout.php')) ?>" class="btn btn-danger btn-sm text-xs justify-center">Keluar</a>
      </div>
    </div>
  </aside>

  <main class="flex-1 min-w-0 p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto w-full">
    <div class="mb-6">
      <h2 class="text-xl sm:text-[26px] font-extrabold tracking-tight text-slate-900"><?= e($page_title ?? 'Dasbor GGI') ?></h2>
      <p class="mt-1 text-xs sm:text-sm text-slate-600"><?= e($page_description ?? 'Aplikasi web manajemen kepengurusan GGI') ?></p>
    </div>
    <?php foreach (flash_pop('success') as $message): ?>
      <div class="flash flash-success">
        <svg class="w-5 h-5 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span><?= e($message) ?></span>
      </div>
    <?php endforeach; ?>
    <?php foreach (flash_pop('error') as $message): ?>
      <div class="flash flash-error">
        <svg class="w-5 h-5 shrink-0 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span><?= e($message) ?></span>
      </div>
    <?php endforeach; ?>
    <div>
