# Dokumentasi Pembaruan Fitur — GGI HR Dashboard

**Tanggal Pembaruan:** 13 Desember 2026  
**URL Produksi:** https://ggi-dashboard.vercel.app  

---

## Ringkasan Pembaruan

Pembaruan ini menambahkan sistem autentikasi pengguna, dua modul baru (**KPI Divisi** dan **Penugasan** lengkap dengan rentang tanggal dan tampilan **Kalender**), penyesuaian skema basis data PostgreSQL/MySQL, serta migrasi deployment Vercel ke container runtime PHP 8.3 resmi.

---

## 1. Sistem Login & Manajemen Akun

- **Halaman Login & Logout:** [login.php](file:///c:/Users/Richardo%20Lienanto/.gemini/antigravity/code_folder/ggi-dashboard/login.php), [logout.php](file:///c:/Users/Richardo%20Lienanto/.gemini/antigravity/code_folder/ggi-dashboard/logout.php)
  - Mendukung login menggunakan `email` pada `Akun_Pengguna`, `email` pada `Pengurus`, maupun `email_org` pada `Pengurus_Pusat`.
  - Menggunakan *signed HTTP-only cookie* (`ggi_auth` bertanda tangan HMAC-SHA256) di [config/auth.php](file:///c:/Users/Richardo%20Lienanto/.gemini/antigravity/code_folder/ggi-dashboard/config/auth.php) sehingga kompatibel penuh dengan lingkungan serverless/stateless.
  - Seluruh halaman dashboard dan endpoint aksi (`save.php`, `delete.php`) kini terproteksi dan otomatis mengarahkan pengguna yang belum login ke `login.php`.
- **Pengaturan Akun:** [akun.php](file:///c:/Users/Richardo%20Lienanto/.gemini/antigravity/code_folder/ggi-dashboard/akun.php)
  - Semua pengguna dapat mengganti password akunnya sendiri.
  - **Admin** (`admin@greengnr.org`) memiliki panel **Kelola Akun Pengurus** untuk membuat atau mereset password akun login pengurus.

---

## 2. Tab KPI Divisi (`kpi/`)

Mengimplementasikan entitas `Jobdesk_KPI` sesuai rancangan basis data (`BasDat/P6_KELOMPOK13_LAPORAN4.docx`).

- **Berkas:** [kpi/index.php](file:///c:/Users/Richardo%20Lienanto/.gemini/antigravity/code_folder/ggi-dashboard/kpi/index.php), [kpi/create.php](file:///c:/Users/Richardo%20Lienanto/.gemini/antigravity/code_folder/ggi-dashboard/kpi/create.php), [kpi/edit.php](file:///c:/Users/Richardo%20Lienanto/.gemini/antigravity/code_folder/ggi-dashboard/kpi/edit.php), [kpi/form.php](file:///c:/Users/Richardo%20Lienanto/.gemini/antigravity/code_folder/ggi-dashboard/kpi/form.php), [kpi/save.php](file:///c:/Users/Richardo%20Lienanto/.gemini/antigravity/code_folder/ggi-dashboard/kpi/save.php), [kpi/delete.php](file:///c:/Users/Richardo%20Lienanto/.gemini/antigravity/code_folder/ggi-dashboard/kpi/delete.php)
- **Atribut:** `id_divisi` (PK, FK), `no_kpi` (PK), `periode`, `deskripsi_target`, `persentase_tercapai` (0–100%).
- **Hak Akses Berjenjang:**
  | Peran / Jabatan | Hak Akses KPI |
  |---|---|
  | **Admin / President** | Melihat, menambah, mengubah, dan menghapus KPI seluruh divisi. |
  | **Director / General Manager / Deputy GM** | Mengelola KPI divisi yang dipimpin beserta seluruh divisi di bawah hierarkinya. |
  | **Manager / Deputy Manager** | Mengelola KPI khusus divisi Section yang dinaunginya (termasuk jabatan rangkap). |
  | **Staff / Advisor / Pengurus Daerah** | **View Only** (hanya dapat melihat & memfilter KPI). |

---

## 3. Tab Penugasan, Tagging & Kalender (`tugas/`)

Mengimplementasikan entitas `Tugas` beserta fitur pemberian tugas, *tagging* rekan pengurus, rentang tanggal pelaksanaan, dan tampilan kalender bulanan.

- **Berkas:** [tugas/index.php](file:///c:/Users/Richardo%20Lienanto/.gemini/antigravity/code_folder/ggi-dashboard/tugas/index.php), [tugas/create.php](file:///c:/Users/Richardo%20Lienanto/.gemini/antigravity/code_folder/ggi-dashboard/tugas/create.php), [tugas/edit.php](file:///c:/Users/Richardo%20Lienanto/.gemini/antigravity/code_folder/ggi-dashboard/tugas/edit.php), [tugas/form.php](file:///c:/Users/Richardo%20Lienanto/.gemini/antigravity/code_folder/ggi-dashboard/tugas/form.php), [tugas/save.php](file:///c:/Users/Richardo%20Lienanto/.gemini/antigravity/code_folder/ggi-dashboard/tugas/save.php), [tugas/status.php](file:///c:/Users/Richardo%20Lienanto/.gemini/antigravity/code_folder/ggi-dashboard/tugas/status.php), [tugas/delete.php](file:///c:/Users/Richardo%20Lienanto/.gemini/antigravity/code_folder/ggi-dashboard/tugas/delete.php)
- **Atribut & Fitur Utama:**
  - Setiap tugas terhubung ke `Jobdesk_KPI` (`id_divisi`, `no_kpi`), penanggung jawab (`id_pengurus`), pemberi tugas (`id_pemberi`), `start_date`, `end_date`, dan `status_penyelesaian` (`Belum Dikerjakan`, `Sedang Dikerjakan`, `Selesai`).
  - Mendukung multi-tag pengurus melalui tabel asosiatif `Tugas_Tag`.
  - Validasi tanggal memastikan `end_date >= start_date`.
- **Aturan Visibilitas & Mode Manager:**
  - **Semua Pengguna:** Dapat membuat penugasan baru untuk siapa saja.
  - **Staff / Non-Manager:** Hanya dapat melihat tugas miliknya (`id_pengurus` / `id_pemberi`) dan tugas yang men-tag dirinya.
  - **Manager ke Atas:** Memiliki dua mode tampilan:
    1. **Tugas Saya & Tag** — tugas milik pribadi dan yang men-tag dirinya.
    2. **Tugas Staff di Bawah Saya** — tugas seluruh bawahan dalam hierarki `id_manager` maupun divisi di bawah naungannya.
- **Tampilan Daftar & Kalender:**
  - Tersedia switcher **Daftar** | **Kalender** di bagian atas tab Penugasan.
  - **Kalender Bulanan** menampilkan tugas pada setiap tanggal di antara `start_date` hingga `end_date` dengan warna sesuai status, navigasi antarbulan (`Sebelumnya`, `Bulan Ini`, `Berikutnya`), serta modal detail saat tugas diklik.

---

## 4. Perubahan Skema Basis Data

Skema baru ditambahkan ke [sql/ggi_sdm_postgres.sql](file:///c:/Users/Richardo%20Lienanto/.gemini/antigravity/code_folder/ggi-dashboard/sql/ggi_sdm_postgres.sql) dan [sql/ggi_sdm.sql](file:///c:/Users/Richardo%20Lienanto/.gemini/antigravity/code_folder/ggi-dashboard/sql/ggi_sdm.sql), serta telah dimigrasikan ke Supabase:

1. **`Akun_Pengguna`** — menyimpan kredensial login (`email`, `password_hash`, `role`, `id_pengurus`, `is_active`).
2. **`Jobdesk_KPI`** — menyimpan target KPI per divisi (`id_divisi`, `no_kpi`, `periode`, `deskripsi_target`, `persentase_tercapai`).
3. **`Tugas`** — menyimpan penugasan pengurus (`id_tugas`, `id_divisi`, `no_kpi`, `id_pengurus`, `id_pemberi`, `nama_tugas`, `deskripsi`, `start_date`, `end_date`, `status_penyelesaian`).
4. **`Tugas_Tag`** — relasi *many-to-many* antara `Tugas` dan `Pengurus` untuk fitur *tagging*.

### Data Awal & Akun Demo di Supabase
- **10 data `Jobdesk_KPI`** dan **10 data `Tugas`** (`TGS-0001`–`TGS-0010` dengan jadwal Desember 2026) beserta **7 `Tugas_Tag`**.
- **Akun Admin:** `admin@greengnr.org` (password: `@GGIndonesia`).
- **Akun Demo Peran** (password: `ggi12345`):
  - Director (`1.1`): `org.p-2025-010@greengeneration.id`
  - Manager (`1.1.1.1`): `org.p-2024-020@greengeneration.id`
  - Staff (`1.1.1.1`): `org.p-2026-057@greengeneration.id`

---

## 5. Infrastruktur Deployment Vercel

Runtime komunitas `vercel-php` mengalami error `ERR_MODULE_NOT_FOUND` pada bootstrap Node/Rust terbaru Vercel. Deployment telah dimigrasikan ke **Container Image resmi Vercel**:
- [Dockerfile.vercel](file:///c:/Users/Richardo%20Lienanto/.gemini/antigravity/code_folder/ggi-dashboard/Dockerfile.vercel): menggunakan image `php:8.3-apache` dengan ekstensi `pdo`, `pdo_pgsql`, `pdo_mysql`, serta pembatasan akses langsung ke folder internal (`api`, `config`, `layout`, `sql`, dll.).
- [vercel.json](file:///c:/Users/Richardo%20Lienanto/.gemini/antigravity/code_folder/ggi-dashboard/vercel.json): mendaftarkan service `web` berbasis `container` dan mengarahkan seluruh traffic ke container tersebut.
- [.dockerignore](file:///c:/Users/Richardo%20Lienanto/.gemini/antigravity/code_folder/ggi-dashboard/.dockerignore) & [.vercelignore](file:///c:/Users/Richardo%20Lienanto/.gemini/antigravity/code_folder/ggi-dashboard/.vercelignore): mengecualikan berkas arsip, dokumentasi, dan `.env*` dari image produksi.
