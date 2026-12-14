-- Green Generation Indonesia - Manajemen Kepengurusan
-- Import ke MySQL 8+ / MariaDB 10.5+ (utf8mb4)
CREATE DATABASE IF NOT EXISTS ggi_sdm CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ggi_sdm;

SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS Tugas_Tag;
DROP TABLE IF EXISTS Tugas;
DROP TABLE IF EXISTS Jobdesk_KPI;
DROP TABLE IF EXISTS Akun_Pengguna;
DROP TABLE IF EXISTS Evaluasi_Kinerja;
DROP TABLE IF EXISTS Pengurus_Daerah;
DROP TABLE IF EXISTS GG_Daerah;
DROP TABLE IF EXISTS Pengurus_Pusat_Jabatan;
DROP TABLE IF EXISTS Pengurus_Pusat;
DROP TABLE IF EXISTS Pengurus;
DROP TABLE IF EXISTS Divisi;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE Divisi (
  id_divisi VARCHAR(20) PRIMARY KEY,
  nama_divisi VARCHAR(100) NOT NULL,
  tingkatan ENUM('President Director','Department','General Manager','Section') NOT NULL,
  id_induk VARCHAR(20) NULL,
  CONSTRAINT uq_divisi_tingkatan_nama UNIQUE (tingkatan, nama_divisi),
  CONSTRAINT fk_divisi_induk FOREIGN KEY (id_induk) REFERENCES Divisi(id_divisi)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE Pengurus (
  id_pengurus VARCHAR(12) PRIMARY KEY,
  id_divisi VARCHAR(20) NULL,
  nama_lengkap VARCHAR(100) NOT NULL,
  instansi VARCHAR(100) NOT NULL,
  domisili VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  no_hp VARCHAR(20) NOT NULL,
  tahun_bergabung SMALLINT UNSIGNED NOT NULL,
  status_aktif ENUM('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif',
  kategori ENUM('Pusat','Daerah') NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pengurus_divisi FOREIGN KEY (id_divisi) REFERENCES Divisi(id_divisi)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE Pengurus_Pusat (
  id_pengurus VARCHAR(12) PRIMARY KEY,
  email_org VARCHAR(100) NOT NULL UNIQUE,
  jabatan VARCHAR(50) NOT NULL,
  id_manager VARCHAR(12) NULL,
  CONSTRAINT fk_pusat_pengurus FOREIGN KEY (id_pengurus) REFERENCES Pengurus(id_pengurus)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_pusat_manager FOREIGN KEY (id_manager) REFERENCES Pengurus_Pusat(id_pengurus)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE Pengurus_Pusat_Jabatan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_pengurus VARCHAR(12) NOT NULL,
  id_divisi VARCHAR(20) NOT NULL,
  jabatan VARCHAR(50) NOT NULL,
  is_concurrent TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT uq_ppj_pengurus_divisi_jabatan UNIQUE (id_pengurus, id_divisi, jabatan),
  CONSTRAINT fk_ppj_pengurus FOREIGN KEY (id_pengurus) REFERENCES Pengurus_Pusat(id_pengurus)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_ppj_divisi FOREIGN KEY (id_divisi) REFERENCES Divisi(id_divisi)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE GG_Daerah (
  id_ggdaerah VARCHAR(16) PRIMARY KEY,
  tingkat_ggd ENUM('Provinsi','Kabupaten/Kota','Sekolah') NOT NULL,
  nama_ggdaerah VARCHAR(100) NOT NULL,
  provinsi VARCHAR(100) NOT NULL,
  kabupaten_kota VARCHAR(100) NULL,
  sekolah VARCHAR(150) NULL,
  status_aktif ENUM('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE Pengurus_Daerah (
  id_pengurus VARCHAR(12) PRIMARY KEY,
  id_ggdaerah VARCHAR(16) NOT NULL,
  divisi VARCHAR(100) NOT NULL,
  jabatan VARCHAR(50) NOT NULL,
  CONSTRAINT fk_daerah_pengurus FOREIGN KEY (id_pengurus) REFERENCES Pengurus(id_pengurus)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_daerah_ggdaerah FOREIGN KEY (id_ggdaerah) REFERENCES GG_Daerah(id_ggdaerah)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE Evaluasi_Kinerja (
  id_pengurus VARCHAR(12) NOT NULL,
  bulan TINYINT NOT NULL,
  periode VARCHAR(20) NOT NULL,
  skor_kehadiran_rapat DECIMAL(5,2) NOT NULL DEFAULT 0 CHECK (skor_kehadiran_rapat >= 0),
  skor_penyelesaian_tugas DECIMAL(5,2) NOT NULL DEFAULT 0 CHECK (skor_penyelesaian_tugas >= 0),
  nilai_akhir DECIMAL(5,2) NOT NULL DEFAULT 0 CHECK (nilai_akhir >= 0),
  PRIMARY KEY (id_pengurus, bulan, periode),
  CONSTRAINT fk_evaluasi_pengurus FOREIGN KEY (id_pengurus) REFERENCES Pengurus(id_pengurus)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Akun_Pengguna (
  id_user INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','user') NOT NULL DEFAULT 'user',
  id_pengurus VARCHAR(12) NULL UNIQUE,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_akun_pengurus FOREIGN KEY (id_pengurus) REFERENCES Pengurus(id_pengurus)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Jobdesk_KPI (
  id_divisi VARCHAR(20) NOT NULL,
  no_kpi VARCHAR(10) NOT NULL,
  periode VARCHAR(20) NOT NULL,
  deskripsi_target TEXT NOT NULL,
  persentase_tercapai DECIMAL(5,2) NOT NULL DEFAULT 0 CHECK (persentase_tercapai >= 0 AND persentase_tercapai <= 100),
  PRIMARY KEY (id_divisi, no_kpi),
  CONSTRAINT fk_kpi_divisi FOREIGN KEY (id_divisi) REFERENCES Divisi(id_divisi)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Tugas (
  id_tugas VARCHAR(12) PRIMARY KEY,
  id_divisi VARCHAR(20) NOT NULL,
  no_kpi VARCHAR(10) NOT NULL,
  id_pengurus VARCHAR(12) NOT NULL,
  id_pemberi VARCHAR(12) NULL,
  nama_tugas VARCHAR(100) NOT NULL,
  deskripsi TEXT NULL,
  start_date DATE NULL,
  end_date DATE NULL,
  status_penyelesaian ENUM('Belum Dikerjakan','Sedang Dikerjakan','Selesai') NOT NULL DEFAULT 'Belum Dikerjakan',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_tugas_kpi FOREIGN KEY (id_divisi, no_kpi) REFERENCES Jobdesk_KPI(id_divisi, no_kpi)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_tugas_pengurus FOREIGN KEY (id_pengurus) REFERENCES Pengurus(id_pengurus)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_tugas_pemberi FOREIGN KEY (id_pemberi) REFERENCES Pengurus(id_pengurus)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE Tugas_Tag (
  id_tugas VARCHAR(12) NOT NULL,
  id_pengurus VARCHAR(12) NOT NULL,
  PRIMARY KEY (id_tugas, id_pengurus),
  CONSTRAINT fk_tag_tugas FOREIGN KEY (id_tugas) REFERENCES Tugas(id_tugas)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_tag_pengurus FOREIGN KEY (id_pengurus) REFERENCES Pengurus(id_pengurus)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO Divisi (id_divisi, nama_divisi, tingkatan, id_induk) VALUES
('1','President','President Director',NULL),
('1.1','Project Management','Department','1'),
('1.1.1','Project Management','General Manager','1.1'),
('1.1.1.1','National and General Project','Section','1.1.1'),
('1.1.1.2','Waste and Conservation Project','Section','1.1.1'),
('1.1.1.3','GG Kelana Project','Section','1.1.1'),
('1.2','Strategic Project Research & Development','Department','1'),
('1.2.1','Strategic Project Research & Development','General Manager','1.2'),
('1.2.1.1','International Project','Section','1.2.1'),
('1.2.1.2','Strategic Project','Section','1.2.1'),
('1.2.1.3','Project Officer','Section','1.2.1'),
('1.3','Communication and Partnership','Department','1'),
('1.3.1','Communication and Partnership','General Manager','1.3'),
('1.3.1.1','Partnership','Section','1.3.1'),
('1.3.1.2','Digital Media and Creative','Section','1.3.1'),
('1.3.1.3','Group Branding and Media Social','Section','1.3.1'),
('1.4','Administration','Department','1'),
('1.4.1','Administration','General Manager','1.4'),
('1.4.1.1','JGH & Jakarta Representative','Section','1.4.1'),
('1.4.1.2','Secretariat, Data Management and Digitalization','Section','1.4.1'),
('1.5','Regional Development','Department','1'),
('1.5.1','People and Regional','General Manager','1.5'),
('1.5.1.1','Regional Expansion','Section','1.5.1'),
('1.5.1.2','Regional Development','Section','1.5.1'),
('1.5.1.3','Human Resource Development','Section','1.5.1'),
('1.5.1.4','Duta Generasi Hijau Indonesia','Section','1.5.1');

INSERT INTO Pengurus (id_pengurus,id_divisi,nama_lengkap,instansi,domisili,email,no_hp,tahun_bergabung,status_aktif,kategori) VALUES
('P-2026-001','1','Richardo Nugroho Liemanto','IPB University','Kota Bogor, Jawa Barat','richardo@example.org','081200000001',2026,'Aktif','Pusat'),
('P-2026-002','1.4.1.2','Nayyara Varda Wistan','IPB University','Kota Bogor, Jawa Barat','nayyara@example.org','081200000002',2026,'Aktif','Pusat'),
('P-2026-003','1.1.1.3','Muhammad Rakha Achmad Bagdja','IPB University','Kota Bogor, Jawa Barat','rakha@example.org','081200000003',2026,'Aktif','Pusat'),
('P-2026-004','1.1.1.2','Lathifa Nurul Fauzi','IPB University','Kota Bogor, Jawa Barat','lathifa@example.org','081200000004',2026,'Aktif','Pusat'),
('P-2026-005','1.3.1.2','Alya Putri','Universitas Indonesia','Kota Depok, Jawa Barat','alya@example.org','081200000005',2026,'Aktif','Pusat'),
('D-2026-001',NULL,'Bima Pratama','Universitas Padjadjaran','Kota Bandung, Jawa Barat','bima@example.org','081200000006',2026,'Aktif','Daerah'),
('D-2026-002',NULL,'Citra Lestari','Universitas Gadjah Mada','Kota Yogyakarta, Daerah Istimewa Yogyakarta','citra@example.org','081200000007',2026,'Aktif','Daerah'),
('D-2026-003',NULL,'Dimas Saputra','Universitas Airlangga','Kota Surabaya, Jawa Timur','dimas@example.org','081200000008',2026,'Aktif','Daerah'),
('D-2026-004',NULL,'Eka Wulandari','Universitas Hasanuddin','Kota Makassar, Sulawesi Selatan','eka@example.org','081200000009',2026,'Nonaktif','Daerah'),
('D-2026-005',NULL,'Fajar Hidayat','Universitas Brawijaya','Kota Malang, Jawa Timur','fajar@example.org','081200000010',2026,'Aktif','Daerah');

INSERT INTO Pengurus_Pusat VALUES
('P-2026-001','richardo@greengeneration.id','President',NULL),
('P-2026-002','nayyara@greengeneration.id','Deputy Manager','P-2026-001'),
('P-2026-003','rakha@greengeneration.id','Manager','P-2026-001'),
('P-2026-004','lathifa@greengeneration.id','Manager','P-2026-001'),
('P-2026-005','alya@greengeneration.id','Manager','P-2026-001');

INSERT INTO GG_Daerah (id_ggdaerah,tingkat_ggd,nama_ggdaerah,provinsi,kabupaten_kota,sekolah,status_aktif) VALUES
('GGD-KAB-001','Kabupaten/Kota','GG Daerah Bandung','Jawa Barat','Kota Bandung',NULL,'Aktif'),
('GGD-KAB-002','Kabupaten/Kota','GG Daerah Yogyakarta','Daerah Istimewa Yogyakarta','Kota Yogyakarta',NULL,'Aktif'),
('GGD-KAB-003','Kabupaten/Kota','GG Daerah Surabaya','Jawa Timur','Kota Surabaya',NULL,'Aktif'),
('GGD-KAB-004','Kabupaten/Kota','GG Daerah Makassar','Sulawesi Selatan','Kota Makassar',NULL,'Aktif'),
('GGD-SEK-001','Sekolah','GG SMAN 1 Malang','Jawa Timur','Kota Malang','SMAN 1 Malang','Aktif');

INSERT INTO Pengurus_Daerah (id_pengurus,id_ggdaerah,divisi,jabatan) VALUES
('D-2026-001','GGD-KAB-001','BPH (Badan Pengurus Harian)','Ketua Regional'),
('D-2026-002','GGD-KAB-002','Kesekretariatan','Sekretaris'),
('D-2026-003','GGD-KAB-003','Hubungan Masyarakat & Media','Kepala Divisi'),
('D-2026-004','GGD-KAB-004','Kaderisasi & PSDM','Staf Divisi'),
('D-2026-005','GGD-SEK-001','Program & Aksi Lingkungan','Kepala Divisi');

INSERT INTO Evaluasi_Kinerja VALUES
('P-2026-001',1,'2025/2026',95,90,92.5),('P-2026-002',1,'2025/2026',90,88,89),
('P-2026-003',1,'2025/2026',85,92,88.5),('D-2026-001',1,'2025/2026',88,90,89),
('D-2026-002',1,'2025/2026',92,86,89);
