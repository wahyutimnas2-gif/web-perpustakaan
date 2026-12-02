<?php
// petugas/pengembalian.php - Proses pengembalian + hitung denda
require __DIR__ . '/../includes/koneksi.php';
require __DIR__ . '/../includes/layout_petugas.php';
wajib_login('petugas');

const DENDA_PER_HARI = 1000;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $id_detail = (int)($_POST['id_detail'] ?? 0);

    try {
        mysqli_begin_transaction($conn);

        $s = mysqli_prepare($conn,
            'SELECT d.id_peminjaman, d.id_buku,
                    GREATEST(DATEDIFF(CURDATE(), p.tgl_jatuh_tempo), 0) AS hari_telat
             FROM detail_peminjaman d
             JOIN peminjaman p ON p.id_peminjaman = d.id_peminjaman
             WHERE d.id_detail = ? AND d.tgl_kembali IS NULL AND p.status = \'dipinjam\'
             FOR UPDATE');
        mysqli_stmt_bind_param($s, 'i', $id_detail);
        mysqli_stmt_execute($s);
        $d = mysqli_fetch_assoc(mysqli_stmt_get_result($s));
        if (!$d) {
            throw new AppError('Data peminjaman tidak ditemukan atau sudah dikembalikan.');
        }

        $denda = (int)$d['hari_telat'] * DENDA_PER_HARI;
        $id_pinjam = (int)$d['id_peminjaman'];
        $id_buku   = (int)$d['id_buku'];

        $s = mysqli_prepare($conn, 'UPDATE detail_peminjaman SET tgl_kembali = CURDATE(), denda = ?, status_denda = ?, tgl_bayar = NULL WHERE id_detail = ?');
        $status_denda = $denda > 0 ? 'belum_bayar' : 'lunas';
        mysqli_stmt_bind_param($s, 'isi', $denda, $status_denda, $id_detail);
        mysqli_stmt_execute($s);

        $s = mysqli_prepare($conn, 'UPDATE buku SET stok = stok + 1 WHERE id_buku = ?');
        mysqli_stmt_bind_param($s, 'i', $id_buku);
        mysqli_stmt_execute($s);

        // semua buku di transaksi ini sudah kembali? -> status dikembalikan
        $s = mysqli_prepare($conn, 'SELECT COUNT(*) FROM detail_peminjaman WHERE id_peminjaman = ? AND tgl_kembali IS NULL');
        mysqli_stmt_bind_param($s, 'i', $id_pinjam);
        mysqli_stmt_execute($s);
        $sisa = (int)mysqli_fetch_row(mysqli_stmt_get_result($s))[0];
        if ($sisa === 0) {
            $s = mysqli_prepare($conn, "UPDATE peminjaman SET status = 'dikembalikan' WHERE id_peminjaman = ?");
            mysqli_stmt_bind_param($s, 'i', $id_pinjam);
            mysqli_stmt_execute($s);
        }

        mysqli_commit($conn);
        flash('success', $denda > 0
            ? 'Buku dikembalikan. Terlambat ' . (int)$d['hari_telat'] . ' hari, denda Rp' . number_format($denda, 0, ',', '.') . '.'
            : 'Buku dikembalikan tepat waktu, tanpa denda.');
    } catch (AppError $ex) {
        mysqli_rollback($conn);
        flash('error', $ex->getMessage());
    } catch (Throwable $ex) {
        mysqli_rollback($conn);
        flash('error', 'Gagal memproses pengembalian.');
    }
    redirect_ke('/petugas/pengembalian.php');
}

$belum = mysqli_query($conn,
    "SELECT d.id_detail, a.nama, b.judul, p.tgl_pinjam, p.tgl_jatuh_tempo,
            GREATEST(DATEDIFF(CURDATE(), p.tgl_jatuh_tempo), 0) AS hari_telat
     FROM detail_peminjaman d
     JOIN peminjaman p ON p.id_peminjaman = d.id_peminjaman
     JOIN anggota a ON a.id_anggota = p.id_anggota
     JOIN buku b ON b.id_buku = d.id_buku
     WHERE d.tgl_kembali IS NULL AND p.status = 'dipinjam'
     ORDER BY p.tgl_jatuh_tempo ASC");

$riwayat = mysqli_query($conn,
    'SELECT a.nama, b.judul, d.tgl_kembali, d.denda
     FROM detail_peminjaman d
     JOIN peminjaman p ON p.id_peminjaman = d.id_peminjaman
     JOIN anggota a ON a.id_anggota = p.id_anggota
     JOIN buku b ON b.id_buku = d.id_buku
     WHERE d.tgl_kembali IS NOT NULL
     ORDER BY d.tgl_kembali DESC, d.id_detail DESC
     LIMIT 10');

layout_start('Pengembalian', 'Proses pengembalian buku dan hitung denda', 'pengembalian');
?>

    <div class="card">
      <div class="card-head"><h2>Belum Dikembalikan</h2></div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Anggota</th><th>Buku</th><th>Tgl Pinjam</th><th>Jatuh Tempo</th><th>Denda Saat Ini</th><th>Aksi</th></tr></thead>
          <tbody>
            <?php if (mysqli_num_rows($belum) === 0): ?>
              <tr><td colspan="6" class="empty">Tidak ada buku yang sedang dipinjam.</td></tr>
            <?php endif; ?>
            <?php while ($r = mysqli_fetch_assoc($belum)): ?>
              <?php $telat = (int)$r['hari_telat']; ?>
              <tr>
                <td><?= e($r['nama']) ?></td>
                <td><?= e($r['judul']) ?></td>
                <td class="nowrap"><?= e(date('d/m/Y', strtotime($r['tgl_pinjam']))) ?></td>
                <td class="nowrap"><?= e(date('d/m/Y', strtotime($r['tgl_jatuh_tempo']))) ?>
                  <?php if ($telat > 0): ?><span class="badge terlambat"><?= $telat ?> hari</span><?php endif; ?>
                </td>
                <td class="nowrap">Rp<?= number_format($telat * DENDA_PER_HARI, 0, ',', '.') ?></td>
                <td>
                  <form method="post" style="margin:0" onsubmit="return confirm('Proses pengembalian buku ini?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_detail" value="<?= (int)$r['id_detail'] ?>">
                    <button type="submit" class="sm primary">Kembalikan</button>
                  </form>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><h2>Riwayat Pengembalian Terakhir</h2></div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Anggota</th><th>Buku</th><th>Tgl Kembali</th><th>Denda</th></tr></thead>
          <tbody>
            <?php if (mysqli_num_rows($riwayat) === 0): ?>
              <tr><td colspan="4" class="empty">Belum ada riwayat pengembalian.</td></tr>
            <?php endif; ?>
            <?php while ($r = mysqli_fetch_assoc($riwayat)): ?>
              <tr>
                <td><?= e($r['nama']) ?></td>
                <td><?= e($r['judul']) ?></td>
                <td class="nowrap"><?= e(date('d/m/Y', strtotime($r['tgl_kembali']))) ?></td>
                <td class="nowrap">Rp<?= number_format((int)$r['denda'], 0, ',', '.') ?></td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

<?php layout_end(); ?>
