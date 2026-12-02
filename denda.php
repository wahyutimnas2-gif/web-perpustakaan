<?php
require __DIR__ . '/../includes/koneksi.php';
require __DIR__ . '/../includes/layout_petugas.php';
wajib_login('petugas');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $id_detail = (int)($_POST['id_detail'] ?? 0);
    try {
        $stmt = mysqli_prepare($conn,
            "UPDATE detail_peminjaman
             SET status_denda = 'lunas', tgl_bayar = CURDATE()
             WHERE id_detail = ? AND denda > 0 AND status_denda = 'belum_bayar' AND tgl_kembali IS NOT NULL");
        mysqli_stmt_bind_param($stmt, 'i', $id_detail);
        mysqli_stmt_execute($stmt);
        if (mysqli_stmt_affected_rows($stmt) === 1) flash('success', 'Pembayaran denda berhasil dicatat sebagai lunas.');
        else flash('error', 'Denda tidak ditemukan, belum final, atau sudah lunas.');
    } catch (Throwable $ex) {
        flash('error', 'Gagal memperbarui status pembayaran. Pastikan database sudah diperbarui.');
    }
    redirect_ke('/petugas/denda.php');
}

$rows = mysqli_query($conn,
    "SELECT d.id_detail, a.nama, a.nomor_anggota, b.judul, d.denda, d.status_denda, d.tgl_kembali, d.tgl_bayar
     FROM detail_peminjaman d
     JOIN peminjaman p ON p.id_peminjaman = d.id_peminjaman
     JOIN anggota a ON a.id_anggota = p.id_anggota
     JOIN buku b ON b.id_buku = d.id_buku
     WHERE d.denda > 0
     ORDER BY (d.status_denda = 'belum_bayar') DESC, d.id_detail DESC");
$summary = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COALESCE(SUM(CASE WHEN status_denda='belum_bayar' THEN denda ELSE 0 END),0) AS belum,
            COALESCE(SUM(CASE WHEN status_denda='lunas' THEN denda ELSE 0 END),0) AS lunas
     FROM detail_peminjaman WHERE denda > 0"));

layout_start('Denda', 'Kelola tagihan denda dan catat pembayaran anggota', 'denda');
?>
<section class="stats">
  <div class="card"><div class="stat-label">Total Belum Dibayar</div><div class="stat-value danger">Rp<?= number_format((int)$summary['belum'], 0, ',', '.') ?></div></div>
  <div class="card"><div class="stat-label">Total Sudah Dibayar</div><div class="stat-value">Rp<?= number_format((int)$summary['lunas'], 0, ',', '.') ?></div></div>
</section>
<div class="card"><div class="card-head"><h2>Daftar Denda</h2></div><div class="table-wrap"><table>
<thead><tr><th>Anggota</th><th>Buku</th><th>Tgl Kembali</th><th>Jumlah Denda</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
<?php if (mysqli_num_rows($rows) === 0): ?><tr><td colspan="6" class="empty">Belum ada denda tercatat.</td></tr><?php endif; ?>
<?php while ($r = mysqli_fetch_assoc($rows)): ?>
<tr><td><?= e($r['nama']) ?><br><small class="muted"><?= e($r['nomor_anggota']) ?></small></td><td><?= e($r['judul']) ?></td><td><?= e(date('d/m/Y', strtotime($r['tgl_kembali']))) ?></td><td><b>Rp<?= number_format((int)$r['denda'], 0, ',', '.') ?></b></td><td><span class="badge <?= $r['status_denda'] === 'lunas' ? 'dikembalikan' : 'terlambat' ?>"><?= e($r['status_denda']) ?></span><?php if ($r['tgl_bayar']): ?><br><small class="muted">Dibayar <?= e(date('d/m/Y', strtotime($r['tgl_bayar']))) ?></small><?php endif; ?></td><td>
<?php if ($r['status_denda'] === 'belum_bayar'): ?><form method="post" onsubmit="return confirm('Tandai denda ini sudah dibayar?')" style="margin:0"><?= csrf_field() ?><input type="hidden" name="id_detail" value="<?= (int)$r['id_detail'] ?>"><button type="submit" class="sm primary">Tandai Lunas</button></form><?php else: ?><span class="muted">Selesai</span><?php endif; ?>
</td></tr>
<?php endwhile; ?>
</tbody></table></div></div>
<?php layout_end(); ?>
