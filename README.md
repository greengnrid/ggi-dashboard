# Dashboard Kepengurusan GGI — Fase 4

Aplikasi PHP native + MySQL untuk proses bisnis utama **Manajemen Kepengurusan & SDM Green Generation Indonesia**. Antarmuka mengambil acuan struktur, palet hijau, dan komponen pada file HTML yang diberikan.

## Isi paket
- `index.php` — dashboard ringkasan dinamis
- `pengurus/` — daftar/filter, tambah, ubah, hapus data Pengurus (superclass + subclass Pusat/Daerah)
- `divisi/` — daftar, tambah, ubah, hapus Divisi
- `config/db.php` — konfigurasi PDO
- `sql/ggi_sdm.sql` — skema + data dummy
- `frontend-reference/` — HTML sumber dari ZIP sebagai referensi visual
- `screenshots/` — tangkapan layar halaman HTML sumber
- `docs/` — dokumentasi dan bahan presentasi PDF

## Kebutuhan
PHP 8.1+ dengan ekstensi PDO MySQL, MySQL 8+ atau MariaDB 10.5+, dan browser modern. Tailwind CDN/font memerlukan internet. Belum ada autentikasi; batasi ke server lokal/demo.

## Cara menjalankan (XAMPP di macOS)
1. Pasang/buka XAMPP, nyalakan **Apache** dan **MySQL**.
2. Ekstrak folder `ggi-dashboard` ke `/Applications/XAMPP/htdocs/`.
3. Buka `http://localhost/phpmyadmin`, pilih **Import**, lalu pilih `ggi-dashboard/sql/ggi_sdm.sql` dan jalankan.
4. Periksa `ggi-dashboard/config/db.php`. Default XAMPP: host `127.0.0.1`, database `ggi_sdm`, user `root`, password kosong. Ubah sesuai pengaturan MySQL lokal.
5. Buka `http://localhost/ggi-dashboard/`.
6. Contoh data demo: gunakan daftar Pengurus/Divisi yang sudah masuk dari file SQL. Tidak ada login.

### Alternatif dengan PHP terpasang
Dari folder proyek: `php -S 127.0.0.1:8000`, lalu buka `http://127.0.0.1:8000/`.

## Fitur
- Dashboard: statistik total dan aktif, Pusat/Daerah, jumlah divisi, distribusi anggota per divisi, pengurus terbaru.
- Pengurus: pencarian nama/email/instansi/ID, filter divisi/kategori/status, CRUD dengan transaksi untuk tabel superclass-subclass; validasi email, manager tidak boleh dirinya sendiri, foreign key untuk integritas data.
- Divisi: cari, tambah, ubah nama, hapus dengan peringatan jika masih terhubung.

## Catatan pengujian
Paket ini dibuat di lingkungan yang tidak menyediakan PHP, MySQL/MariaDB, atau XAMPP, sehingga halaman PHP dan koneksi database belum dapat dijalankan di lingkungan pembuat. Jalankan melalui XAMPP sesuai langkah di atas untuk uji end-to-end. Data SQL perlu diimpor ke MySQL/MariaDB, bukan SQLite.
