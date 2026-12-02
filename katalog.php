<?php
require __DIR__ . '/../includes/koneksi.php';
require __DIR__ . '/../includes/layout_anggota.php';
wajib_login('anggota');

function anggota_id_login(mysqli $conn): int {
    $id_user = (int)$_SESSION['id_user'];
    $stmt = mysqli_prepare($conn, 'SELECT id_anggota FROM anggota WHERE id_user = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $id_user);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$row) {
        http_response_code(403);
        die('Profil anggota tidak ditemukan. Hubungi petugas perpustakaan.');
    }
    return (int)$row['id_anggota'];
}

$id_anggota = anggota_id_login($conn);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $id_buku = (int)($_POST['id_buku'] ?? 0);
    try {
        if ($id_buku <= 0) throw new AppError('Buku tidak valid.');
        mysqli_begin_transaction($conn);

        $stmt = mysqli_prepare($conn, 'SELECT judul, stok FROM buku WHERE id_buku = ? FOR UPDATE');
        mysqli_stmt_bind_param($stmt, 'i', $id_buku);
        mysqli_stmt_execute($stmt);
        $book = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        if (!$book) throw new AppError('Buku tidak ditemukan.');
        if ((int)$book['stok'] < 1) throw new AppError('Stok buku sedang habis.');

        $cek = mysqli_prepare($conn,
            "SELECT COUNT(*) AS total FROM detail_peminjaman d
             JOIN peminjaman p ON p.id_peminjaman = d.id_peminjaman
             WHERE p.id_anggota = ? AND d.id_buku = ?
               AND (p.status = 'menunggu' OR (p.status = 'dipinjam' AND d.tgl_kembali IS NULL))");
        mysqli_stmt_bind_param($cek, 'ii', $id_anggota, $id_buku);
        mysqli_stmt_execute($cek);
        $exists = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($cek))['total'];
        if ($exists > 0) throw new AppError('Kamu masih memiliki pengajuan atau pinjaman aktif untuk buku ini.');

        // Stok baru dikurangi setelah petugas menyetujui pengajuan.
        $stmt = mysqli_prepare($conn,
            "INSERT INTO peminjaman (id_petugas, id_anggota, tgl_pinjam, tgl_jatuh_tempo, status)
             VALUES (NULL, ?, NULL, NULL, 'menunggu')");
        mysqli_stmt_bind_param($stmt, 'i', $id_anggota);
        mysqli_stmt_execute($stmt);
        $id_peminjaman = mysqli_insert_id($conn);

        $stmt = mysqli_prepare($conn, 'INSERT INTO detail_peminjaman (id_peminjaman, id_buku) VALUES (?, ?)');
        mysqli_stmt_bind_param($stmt, 'ii', $id_peminjaman, $id_buku);
        mysqli_stmt_execute($stmt);

        mysqli_commit($conn);
        flash('success', 'Pengajuan peminjaman berhasil dikirim. Tunggu persetujuan petugas.');
    } catch (AppError $ex) {
        mysqli_rollback($conn);
        flash('error', $ex->getMessage());
    } catch (Throwable $ex) {
        mysqli_rollback($conn);
        flash('error', 'Pengajuan gagal disimpan. Periksa database atau hubungi petugas.');
    }
    redirect_ke('/anggota/katalog.php');
}

$cari = trim($_GET['cari'] ?? '');
$like = '%' . $cari . '%';
$stmt = mysqli_prepare($conn,
  'SELECT b.id_buku, b.judul, b.penulis, b.tahun_terbit, b.stok, b.deskripsi, k.nama_kategori, k.lokasi_rak
   FROM buku b LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
   WHERE b.judul LIKE ? OR b.penulis LIKE ? ORDER BY b.judul');
mysqli_stmt_bind_param($stmt, 'ss', $like, $like);
mysqli_stmt_execute($stmt);
$buku = mysqli_stmt_get_result($stmt);

layout_anggota_start('Katalog Buku', 'Cari buku dan kirim pengajuan peminjaman kepada petugas.', 'katalog');
?>
<div class="member-panel">
  <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;margin:0">
    <input type="text" name="cari" value="<?= e($cari) ?>" placeholder="Cari judul atau penulis..." style="flex:1;min-width:190px">
    <button type="submit" style="width:auto;margin:0;padding:11px 20px">Cari Buku</button>
  </form>
</div>
<div class="member-grid">
<?php if (mysqli_num_rows($buku) === 0): ?>
  <div class="member-panel">Buku tidak ditemukan.</div>
<?php endif; ?>
<?php while ($b = mysqli_fetch_assoc($buku)): ?>
  <article class="member-book">
    <h3><?= e($b['judul']) ?></h3>
    <div class="meta">Penulis: <?= e($b['penulis'] ?? '-') ?> · <?= e((string)($b['tahun_terbit'] ?? '-')) ?></div>
    <div class="meta">Kategori: <?= e($b['nama_kategori'] ?? '-') ?></div>
    <div class="meta">Lokasi: <?= e($b['lokasi_rak'] ?? '-') ?></div>
    <?php if (!empty($b['deskripsi'])): ?><div class="meta"><?= e($b['deskripsi']) ?></div><?php endif; ?>
    <span class="status-pill <?= (int)$b['stok'] > 0 ? 'dipinjam' : 'ditolak' ?>">Stok tersedia: <?= (int)$b['stok'] ?></span>
    <?php if ((int)$b['stok'] > 0): ?>
      <form method="post" onsubmit="return confirm('Kirim pengajuan pinjam buku ini?')">
        <?= csrf_field() ?>
        <input type="hidden" name="id_buku" value="<?= (int)$b['id_buku'] ?>">
        <button type="submit" style="margin-top:4px">Ajukan Peminjaman</button>
      </form>
    <?php else: ?>
      <button type="button" disabled style="margin-top:4px;background:#94a3b8;cursor:not-allowed">Stok Habis</button>
    <?php endif; ?>
  </article>
<?php endwhile; ?>
</div>
<?php layout_anggota_end(); ?>
