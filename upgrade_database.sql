-- MIGRASI SATU KALI DARI DATABASE VERSI SEBELUMNYA
-- Pilih database perpustakaan di phpMyAdmin sebelum menjalankan script ini.
-- Jalankan hanya satu kali pada database lama yang belum memiliki kolom-kolom di bawah.

USE perpustakaan;

ALTER TABLE peminjaman
  MODIFY id_petugas INT(11) NULL,
  MODIFY tgl_pinjam DATE NULL,
  MODIFY tgl_jatuh_tempo DATE NULL,
  MODIFY status ENUM('menunggu','dipinjam','dikembalikan','ditolak') NOT NULL DEFAULT 'menunggu',
  ADD COLUMN tgl_pengajuan TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER id_anggota;

ALTER TABLE detail_peminjaman
  ADD COLUMN status_denda ENUM('belum_bayar','lunas') NOT NULL DEFAULT 'belum_bayar' AFTER denda,
  ADD COLUMN tgl_bayar DATE NULL AFTER status_denda;

UPDATE detail_peminjaman
SET status_denda = CASE WHEN denda > 0 THEN 'belum_bayar' ELSE 'lunas' END;

-- Data pinjaman lama tetap dipertahankan. Denda lama yang > 0 akan ditandai belum dibayar.
