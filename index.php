<?php
// petugas/index.php - Dashboard Petugas
require __DIR__ . '/../includes/koneksi.php';
require __DIR__ . '/../includes/layout_petugas.php';
wajib_login('petugas');

// ---------- Data statistik ----------
$total_buku    = (int) mysqli_fetch_row(mysqli_query($conn, 'SELECT COUNT(*) FROM buku'))[0];
$total_anggota = (int) mysqli_fetch_row(mysqli_query($conn, 'SELECT COUNT(*) FROM anggota'))[0];
$dipinjam      = (int) mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM peminjaman WHERE status='dipinjam'"))[0];
$terlambat     = (int) mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM peminjaman WHERE status='dipinjam' AND tgl_jatuh_tempo < CURDATE()"))[0];
$menunggu      = (int) mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM peminjaman WHERE status='menunggu'"))[0];
$menunggu      = (int) mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM peminjaman WHERE status='menunggu'"))[0];

// ---------- Peminjaman terbaru ----------
$peminjaman = mysqli_query($conn,
  "SELECT a.nama, b.judul, p.tgl_jatuh_tempo, p.status
   FROM peminjaman p
   JOIN anggota a ON a.id_anggota = p.id_anggota
   JOIN detail_peminjaman d ON d.id_peminjaman = p.id_peminjaman
   JOIN buku b ON b.id_buku = d.id_buku
   ORDER BY p.id_peminjaman DESC, d.id_detail DESC
   LIMIT 4");

// ---------- Stok menipis ----------
$stok = mysqli_query($conn, 'SELECT judul, stok FROM buku WHERE stok <= 5 ORDER BY stok ASC, judul ASC LIMIT 3');

layout_start('Dashboard Petugas', 'Ringkasan aktivitas perpustakaan hari ini', 'dashboard');
?>

    <section class="stats">
      <div class="card"><div class="stat-label">Total Buku</div><div class="stat-value"><?= $total_buku ?></div><div class="stat-note">dari tabel buku</div></div>
      <div class="card"><div class="stat-label">Total Anggota</div><div class="stat-value"><?= $total_anggota ?></div><div class="stat-note">dari tabel anggota</div></div>
      <div class="card"><div class="stat-label">Sedang Dipinjam</div><div class="stat-value"><?= $dipinjam ?></div><div class="stat-note">status dipinjam</div></div>
      <div class="card"><div class="stat-label">Terlambat</div><div class="stat-value danger"><?= $terlambat ?></div><div class="stat-note">denda Rp1.000/hari</div></div>
      <div class="card"><div class="stat-label">Pengajuan Menunggu</div><div class="stat-value"><?= $menunggu ?></div><div class="stat-note">perlu persetujuan petugas</div></div>
      <div class="card"><div class="stat-label">Pengajuan Menunggu</div><div class="stat-value"><?= $menunggu ?></div><div class="stat-note">perlu persetujuan petugas</div></div>
    </section>

    <section class="columns">

      <div class="card">
        <div class="card-head">
          <h2>Peminjaman Terbaru</h2>
          <a class="link" href="<?= BASE_URL ?>/petugas/peminjaman.php">Lihat semua</a>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr><th>Anggota</th><th>Buku</th><th>Jatuh Tempo</th><th>Status</th></tr>
            </thead>
            <tbody>
              <?php if (mysqli_num_rows($peminjaman) === 0): ?>
                <tr><td colspan="4" class="empty">Belum ada data peminjaman.</td></tr>
              <?php endif; ?>
              <?php while ($p = mysqli_fetch_assoc($peminjaman)): ?>
                <tr>
                  <td><?= e($p['nama']) ?></td>
                  <td><?= e($p['judul']) ?></td>
                  <td><?= $p['tgl_jatuh_tempo'] ? e(date('d/m/Y', strtotime($p['tgl_jatuh_tempo']))) : 'Menunggu persetujuan' ?></td>
                  <td><span class="badge <?= e($p['status']) ?>"><?= e($p['status']) ?></span></td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="side-col">
        <div class="card quick">
          <h2>Aksi Cepat</h2>
          <a href="<?= BASE_URL ?>/petugas/peminjaman.php" class="btn primary">Catat Peminjaman Baru</a>
          <a href="<?= BASE_URL ?>/petugas/pengembalian.php" class="btn outline">Proses Pengembalian</a>
          <a href="<?= BASE_URL ?>/petugas/denda.php" class="btn outline">Kelola Denda</a>
          <a href="<?= BASE_URL ?>/petugas/denda.php" class="btn outline">Kelola Denda</a>
          <a href="<?= BASE_URL ?>/petugas/buku.php" class="btn outline">Tambah Buku</a>
        </div>

        <div class="card">
          <h2 class="stok-title">Stok Menipis</h2>
          <?php if (mysqli_num_rows($stok) === 0): ?>
            <div class="empty">Semua stok aman.</div>
          <?php endif; ?>
          <?php while ($s = mysqli_fetch_assoc($stok)): ?>
            <div class="stok-row">
              <span><?= e($s['judul']) ?></span>
              <b class="<?= $s['stok'] <= 2 ? 'red' : 'orange' ?>"><?= (int)$s['stok'] ?> sisa</b>
            </div>
          <?php endwhile; ?>
        </div>
      </div>

    </section>

<?php layout_end(); ?>
