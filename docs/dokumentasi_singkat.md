# Dokumentasi Singkat — Dasbor Manajemen Kepengurusan GGI

**Nama proses bisnis utama:** Manajemen Kepengurusan & SDM Green Generation Indonesia (GGI) — pemantauan, penugasan, dan evaluasi data pengurus pusat, pengurus daerah, serta divisi.

## Fitur CRUD yang diimplementasikan
1. **Dashboard (`index.php`)** — statistik dinamis (Read): total pengurus, pengurus aktif, perbandingan Pusat/Daerah, jumlah divisi, distribusi pengurus per divisi, dan daftar pengurus terbaru.
2. **Data Divisi** — CRUD penuh pada tabel `Divisi`:
   - Create: tambah divisi (`id_divisi` + `nama_divisi`).
   - Read: daftar divisi dengan jumlah pengurus terkait + pencarian.
   - Update: ubah nama divisi.
   - Delete: hapus divisi dengan konfirmasi; dibatalkan jika masih terhubung pengurus (FK `ON DELETE RESTRICT`).
3. **Data Pengurus** — CRUD pada entitas `Pengurus` + subclass disjoint (`Pengurus_Pusat` / `Pengurus_Daerah`):
   - Create: form dinamis (kategori Pusat/Daerah menampilkan field khusus; `email_org`, `jabatan`, `id_manager`, atau `asal_ggdaerah`).
   - Read: daftar + filter (divisi, kategori, status, pencarian teks).
   - Update: ubah biodata, divisi, status, kategori, dan relasi `id_manager` (validasi tidak boleh self-reference).
   - Delete: hapus pengurus (cascade subclass) dengan `confirm()` JS.
4. **Evaluasi Kinerja** — tabel `Evaluasi_Kinerja` tersedia di skema SQL (Read/Create/Update per pengurus per bulan) sebagai modul pengayaan.

## Cara menjalankan aplikasi
1. **Database** — import `sql/ggi_sdm.sql` ke MySQL/MariaDB (membuat database `ggi_sdm` + tabel + data dummy).
2. **Konfigurasi** — sesuaikan kredensial di `config/db.php`:
   ```php
   const DB_HOST = '127.0.0.1';
   const DB_NAME = 'ggi_sdm';
   const DB_USER = 'root';
   const DB_PASS = '';
   ```
3. **Jalankan** — tempatkan folder `ggi-dashboard` di document root (XAMPP/Laragon) lalu buka `index.php`, atau `php -S localhost:8000` (butuh ekstensi PDO MySQL).
4. **Fitur keamanan** — prepared statements (anti SQL-injection), `htmlspecialchars()` (anti XSS), transaksi untuk operasi CRUD, dan validasi input.
