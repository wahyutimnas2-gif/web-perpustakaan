-- ============================================================
--  DATABASE: perpustakaan
--  Sistem Manajemen Perpustakaan & E-Catalog Buku Digital
--  Import file ini lewat phpMyAdmin / HeidiSQL (Laragon).
--  PERHATIAN: import menghapus tabel lama di database perpustakaan.
--  Gunakan hanya untuk instalasi baru/kosong; untuk update gunakan upgrade_database.sql.
--
--  AKUN CONTOH
--    petugas : petugas1 / petugas123   (juga petugas2 / petugas123)
--    anggota : anggota1 .. anggota5 / anggota123
-- ============================================================

CREATE DATABASE IF NOT EXISTS perpustakaan CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE perpustakaan;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS detail_peminjaman;
DROP TABLE IF EXISTS peminjaman;
DROP TABLE IF EXISTS buku;
DROP TABLE IF EXISTS kategori;
DROP TABLE IF EXISTS anggota;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- 1. users
-- ------------------------------------------------------------
CREATE TABLE users (
  id_user    INT(11)      NOT NULL AUTO_INCREMENT,
  username   VARCHAR(50)  NOT NULL,
  password   VARCHAR(255) NOT NULL,
  role       ENUM('petugas','anggota') NOT NULL DEFAULT 'anggota',
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_user),
  UNIQUE KEY uq_username (username)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 2. anggota
-- ------------------------------------------------------------
CREATE TABLE anggota (
  id_anggota    INT(11)      NOT NULL AUTO_INCREMENT,
  id_user       INT(11)      NOT NULL,
  nomor_anggota VARCHAR(20)  NOT NULL,
  nama          VARCHAR(100) NOT NULL,
  kelas         VARCHAR(20)  DEFAULT NULL,
  no_hp         VARCHAR(15)  DEFAULT NULL,
  alamat        TEXT,
  PRIMARY KEY (id_anggota),
  UNIQUE KEY uq_nomor_anggota (nomor_anggota),
  UNIQUE KEY uq_anggota_user (id_user),
  CONSTRAINT fk_anggota_user FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 3. kategori
-- ------------------------------------------------------------
CREATE TABLE kategori (
  id_kategori   INT(11)     NOT NULL AUTO_INCREMENT,
  nama_kategori VARCHAR(50) NOT NULL,
  lokasi_rak    VARCHAR(30) DEFAULT NULL,
  PRIMARY KEY (id_kategori)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 4. buku
-- ------------------------------------------------------------
CREATE TABLE buku (
  id_buku      INT(11)      NOT NULL AUTO_INCREMENT,
  id_kategori  INT(11)      DEFAULT NULL,
  kode_buku    VARCHAR(20)  NOT NULL,
  judul        VARCHAR(150) NOT NULL,
  penulis      VARCHAR(100) DEFAULT NULL,
  penerbit     VARCHAR(100) DEFAULT NULL,
  tahun_terbit YEAR(4)      DEFAULT NULL,
  stok         INT(11)      NOT NULL DEFAULT 0,
  deskripsi    TEXT,
  cover        VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (id_buku),
  UNIQUE KEY uq_kode_buku (kode_buku),
  CONSTRAINT fk_buku_kategori FOREIGN KEY (id_kategori) REFERENCES kategori(id_kategori)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 5. peminjaman
-- ------------------------------------------------------------
CREATE TABLE peminjaman (
  id_peminjaman   INT(11) NOT NULL AUTO_INCREMENT,
  id_petugas      INT(11) DEFAULT NULL,
  id_anggota      INT(11) NOT NULL,
  tgl_pengajuan   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  tgl_pinjam      DATE DEFAULT NULL,
  tgl_jatuh_tempo DATE DEFAULT NULL,
  status          ENUM('menunggu','dipinjam','dikembalikan','ditolak') NOT NULL DEFAULT 'menunggu',
  PRIMARY KEY (id_peminjaman),
  CONSTRAINT fk_pinjam_petugas FOREIGN KEY (id_petugas) REFERENCES users(id_user),
  CONSTRAINT fk_pinjam_anggota FOREIGN KEY (id_anggota) REFERENCES anggota(id_anggota)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 6. detail_peminjaman
-- ------------------------------------------------------------
CREATE TABLE detail_peminjaman (
  id_detail     INT(11) NOT NULL AUTO_INCREMENT,
  id_peminjaman INT(11) NOT NULL,
  id_buku       INT(11) NOT NULL,
  tgl_kembali  DATE    DEFAULT NULL,
  denda         INT(11) NOT NULL DEFAULT 0,
  status_denda  ENUM('belum_bayar','lunas') NOT NULL DEFAULT 'belum_bayar',
  tgl_bayar     DATE DEFAULT NULL,
  PRIMARY KEY (id_detail),
  CONSTRAINT fk_detail_pinjam FOREIGN KEY (id_peminjaman) REFERENCES peminjaman(id_peminjaman) ON DELETE CASCADE,
  CONSTRAINT fk_detail_buku   FOREIGN KEY (id_buku) REFERENCES buku(id_buku)
) ENGINE=InnoDB;

-- ============================================================
--  DATA CONTOH
-- ============================================================

-- users (id 1-2 petugas, id 3-7 anggota)
INSERT INTO users (id_user, username, password, role) VALUES
 (1,'petugas1','$2y$10$ZOYiewDySKPEo3uN4mMGr.2EaX4Zl4J9fbukjKvgNgG4FszAsxCWe','petugas'),
 (2,'petugas2','$2y$10$ZOYiewDySKPEo3uN4mMGr.2EaX4Zl4J9fbukjKvgNgG4FszAsxCWe','petugas'),
 (3,'anggota1','$2y$10$FqbYW7xTP6yDquQ6fsyng.U6hbYvaT.fqb.mtPrLA2O/vVq.eyXwu','anggota'),
 (4,'anggota2','$2y$10$FqbYW7xTP6yDquQ6fsyng.U6hbYvaT.fqb.mtPrLA2O/vVq.eyXwu','anggota'),
 (5,'anggota3','$2y$10$FqbYW7xTP6yDquQ6fsyng.U6hbYvaT.fqb.mtPrLA2O/vVq.eyXwu','anggota'),
 (6,'anggota4','$2y$10$FqbYW7xTP6yDquQ6fsyng.U6hbYvaT.fqb.mtPrLA2O/vVq.eyXwu','anggota'),
 (7,'anggota5','$2y$10$FqbYW7xTP6yDquQ6fsyng.U6hbYvaT.fqb.mtPrLA2O/vVq.eyXwu','anggota');

INSERT INTO anggota (id_anggota, id_user, nomor_anggota, nama, kelas, no_hp, alamat) VALUES
 (1,3,'AGT260003','Aisyah Putri',   'XI PPLG 2','081200000001','Jl. Merdeka No. 1'),
 (2,4,'AGT260004','Budi Santoso',   'XI PPLG 2','081200000002','Jl. Melati No. 2'),
 (3,5,'AGT260005','Citra Lestari',  'XI PPLG 1','081200000003','Jl. Mawar No. 3'),
 (4,6,'AGT260006','Dimas Pratama',  'XI PPLG 1','081200000004','Jl. Kenanga No. 4'),
 (5,7,'AGT260007','Eka Wulandari',  'XI PPLG 3','081200000005','Jl. Anggrek No. 5');

INSERT INTO kategori (id_kategori, nama_kategori, lokasi_rak) VALUES
 (1,'Pemrograman','Rak A1'),
 (2,'Novel','Rak B2'),
 (3,'Sains','Rak C3'),
 (4,'Matematika','Rak C4'),
 (5,'Sejarah','Rak D1'),
 (6,'Bahasa','Rak D2');

INSERT INTO buku (id_buku, id_kategori, kode_buku, judul, penulis, penerbit, tahun_terbit, stok, deskripsi) VALUES
 (1, 1,'PRG-001','Belajar PHP & MySQL','Budi Raharjo','Informatika',2022,4,'Dasar PHP dan MySQL untuk pemula.'),
 (2, 1,'PRG-002','HTML & CSS Praktis','Andi Nugroho','Elex Media',2021,3,'Membuat tampilan web modern.'),
 (3, 2,'NVL-001','Laskar Pelangi','Andrea Hirata','Bentang',2005,3,'Novel tentang persahabatan dan pendidikan.'),
 (4, 3,'SNS-001','Fisika Dasar','Haliday','Erlangga',2019,1,'Konsep dasar fisika.'),
 (5, 1,'PRG-003','JavaScript untuk Pemula','Rudi Hartono','Informatika',2023,5,'Mengenal JavaScript dari nol.'),
 (6, 4,'MTK-001','Matematika Kelas XI','Tim Penulis','Erlangga',2020,4,'Buku pelajaran matematika kelas XI.'),
 (7, 2,'NVL-002','Bumi Manusia','Pramoedya Ananta Toer','Lentera Dipantara',1980,2,'Novel sejarah era kolonial.'),
 (8, 5,'SJR-001','Sejarah Indonesia Modern','M.C. Ricklefs','Serambi',2008,3,'Sejarah Indonesia sejak 1200.'),
 (9, 6,'BHS-001','Kamus Besar Bahasa Indonesia','Tim Redaksi','Balai Pustaka',2016,6,'Kamus bahasa Indonesia.'),
 (10,3,'SNS-002','Kimia Dasar','Raymond Chang','Erlangga',2018,4,'Konsep dasar kimia.'),
 (11,1,'PRG-004','Basis Data Relasional','Fathansyah','Informatika',2020,5,'Perancangan basis data dan ERD.'),
 (12,2,'NVL-003','Negeri 5 Menara','Ahmad Fuadi','Gramedia',2009,4,'Novel inspiratif tentang pesantren.');

-- Peminjaman contoh (tanggal relatif terhadap hari ini)
INSERT INTO peminjaman (id_peminjaman, id_petugas, id_anggota, tgl_pinjam, tgl_jatuh_tempo, status) VALUES
 (1,1,1, DATE_SUB(CURDATE(), INTERVAL 3 DAY),  DATE_ADD(CURDATE(), INTERVAL 4 DAY),  'dipinjam'),
 (2,1,2, DATE_SUB(CURDATE(), INTERVAL 12 DAY), DATE_SUB(CURDATE(), INTERVAL 5 DAY),  'dipinjam'),
 (3,2,3, DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_SUB(CURDATE(), INTERVAL 13 DAY), 'dikembalikan'),
 (4,1,4, DATE_SUB(CURDATE(), INTERVAL 6 DAY),  DATE_ADD(CURDATE(), INTERVAL 1 DAY),  'dipinjam'),
 (5,2,5, DATE_SUB(CURDATE(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 8 DAY),  'dikembalikan');

INSERT INTO detail_peminjaman (id_detail, id_peminjaman, id_buku, tgl_kembali, denda, status_denda, tgl_bayar) VALUES
 (1,1,1, NULL, 0, 'lunas', NULL),
 (2,2,3, NULL, 0, 'lunas', NULL),
 (3,3,2, DATE_SUB(CURDATE(), INTERVAL 10 DAY), 3000, 'belum_bayar', NULL),
 (4,4,4, NULL, 0, 'lunas', NULL),
 (5,4,5, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 0, 'lunas', NULL),
 (6,5,6, DATE_SUB(CURDATE(), INTERVAL 8 DAY), 0, 'lunas', NULL);
