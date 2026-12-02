PERPUSTAKAAN SMK PPLG - PHP + MYSQL (LARAGON)
============================================================

FITUR PETUGAS
- Login petugas dan dashboard statistik.
- Kelola buku dan data anggota.
- Mencatat peminjaman langsung di perpustakaan.
- Melihat pengajuan peminjaman online dari anggota.
- Menyetujui atau menolak pengajuan anggota.
- Memproses pengembalian dan menghitung denda otomatis.
- Mencatat pembayaran denda (status lunas/belum dibayar).
- Melihat dan mencetak laporan peminjaman.

FITUR ANGGOTA / SISWA
- Daftar akun dan login anggota.
- Mencari dan melihat katalog buku beserta stok.
- Mengajukan peminjaman buku secara online.
- Melihat status pengajuan (menunggu, disetujui/dipinjam, ditolak, dikembalikan).
- Melihat jadwal peminjaman dan tanggal jatuh tempo.
- Melihat riwayat peminjaman.
- Melihat tagihan denda, termasuk estimasi denda berjalan jika terlambat.

ALUR PEMINJAMAN ONLINE
1. Anggota login, buka Katalog Buku, lalu klik Ajukan Peminjaman.
2. Pengajuan masuk ke menu Peminjaman petugas dengan status Menunggu.
3. Petugas menyetujui atau menolak pengajuan.
4. Jika disetujui, stok buku berkurang dan masa peminjaman 7 hari dimulai pada tanggal persetujuan.
5. Petugas mencatat pengembalian. Jika terlambat, denda dihitung Rp1.000 per hari per buku.
6. Anggota melihat denda di menu Denda Saya. Petugas mencatat pembayaran melalui menu Denda.

INSTALASI BARU DI LARAGON
1. Ekstrak folder "perpustakaan" ke C:\laragon\www\perpustakaan
2. Jalankan Laragon, lalu klik Start All.
3. Buka phpMyAdmin, buat/import database dari file perpustakaan.sql.
   File ini membuat database "perpustakaan" beserta tabel dan data contoh.
4. Periksa includes/koneksi.php. Default Laragon: host=localhost, user=root,
   password kosong, database=perpustakaan.
5. Buka http://localhost/perpustakaan/login.php

UPDATE DATABASE LAMA
Jika kamu sudah memakai database dari ZIP versi sebelumnya dan ingin menjaga
semua data transaksi, JANGAN import ulang perpustakaan.sql karena file itu
menghapus lalu membuat ulang tabel contoh.
Sebagai gantinya:
1. Backup database perpustakaan terlebih dahulu dari phpMyAdmin (Export).
2. Pilih database perpustakaan di phpMyAdmin.
3. Import file upgrade_database.sql SATU KALI.
4. Upload/ganti file project dengan versi ZIP terbaru.

AKUN DEMO (setelah import database baru)
Petugas : petugas1 / petugas123
Petugas : petugas2 / petugas123
Anggota : anggota1 / anggota123
Anggota : anggota2 sampai anggota5 / anggota123

ALAMAT HALAMAN
Login/pilih akun : http://localhost/perpustakaan/login.php
Login petugas    : http://localhost/perpustakaan/petugas/login.php
Login anggota    : http://localhost/perpustakaan/anggota/login.php
Daftar anggota   : http://localhost/perpustakaan/register.php

ATURAN DEFAULT
Lama peminjaman: 7 hari sejak disetujui petugas.
Denda: Rp1.000 per hari per buku.
Stok baru dikurangi ketika petugas menyetujui pengajuan (atau ketika petugas
mencatat peminjaman langsung), bukan ketika anggota baru mengirim pengajuan.
Anggota tidak dapat mengubah status pembayaran denda sendiri; petugas yang
menandai pembayaran telah diterima.
