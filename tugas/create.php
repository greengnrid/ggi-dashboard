<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth.php';
$authUser = require_login();
$pdo = db();

$isEdit = false;
$tugas = [
    'id_tugas' => '',
    'id_divisi' => '',
    'no_kpi' => '',
    'id_pengurus' => (string) ($authUser['id_pengurus'] ?? ''),
    'nama_tugas' => '',
    'deskripsi' => '',
    'start_date' => date('Y-m-d'),
    'end_date' => date('Y-m-d', strtotime('+7 days')),
    'status_penyelesaian' => 'Belum Dikerjakan',
];
$selectedTags = [];

$page_title = 'Tambah Penugasan';
$page_description = 'Buat penugasan baru yang terhubung ke KPI divisi dan tag rekan pengurus jika perlu.';
require __DIR__ . '/form.php';
