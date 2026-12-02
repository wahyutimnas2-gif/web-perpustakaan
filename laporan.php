<?php
require __DIR__ . '/../includes/koneksi.php';
require __DIR__ . '/../includes/layout_petugas.php';
wajib_login('petugas');

$valid = fn(string $t): bool => (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $t);
$dari = $_GET['dari'] ?? date('Y-m-d', strtotime('-30 days'));
$sampai = $_GET['sampai'] ?? date('Y-m-d');
if (!$valid($dari)) $dari = date('Y-m-d', strtotime('-30 days'));
if (!$valid($sampai)) $sampai = date('Y-m-d');

$stmt = mysqli_prepare($conn,
    "SELECT p.tgl_pinjam, p.tgl_jatuh_tempo, a.nama, b.judul, d.tgl_kembali, d.denda, d.status_denda
     FROM detail_peminjaman d
     JOIN peminjaman p ON p.id_peminjaman = d.id_peminjaman
     JOIN anggota a ON a.id_anggota = p.id_anggota
     JOIN buku b ON b.id_buku = d.id_buku
     WHERE p.status IN ('dipinjam','dikembalikan') AND p.tgl_pinjam BETWEEN ? AND ?
     ORDER BY p.tgl_pinjam DESC, d.id_detail DESC");
mysqli_stmt_bind_param($stmt, 'ss', $dari, $sampai);
mysqli_stmt_execute($stmt);
$baris = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
$total = count($baris);
$belum_kembali = 0;
$total_denda = 0;
foreach ($baris as $r) {
    if ($r['tgl_kembali'] === null) $belum_kembali++;
    $total_denda += (int)$r['denda'];
}
layout_start('Laporan', 'Laporan peminjaman berdasarkan periode', 'laporan');
?>
<div class="card noprint"><form method="get" class="form-grid" style="align-items:end">
  <div class="field"><label for="dari">Dari tanggal</label><input id="dari" type="date" name="dari" value="<?= e($dari) ?>"></div>
  <div class="field"><label for="sampai">Sampai tanggal</label><input id="sampai" type="date" name="sampai" value="<?= e($sampai) ?>"></div>
  <div class="actions"><button type="submit" class="sm primary">Tampilkan</button><button type="button" class="sm outline" onclick="window.print()">Cetak</button></div>
</form></div>
<section class="stats">
  <div class="card"><div class="stat-label">Total Transaksi Buku</div><div class="stat-value"><?= $total ?></div><div class="stat-note"><?= e(date('d/m/Y', strtotime($dari))) ?> - <?= e(date('d/m/Y', strtotime($sampai))) ?></div></div>
  <div class="card"><div class="stat-label">Belum Dikembalikan</div><div class="stat-value"><?= $belum_kembali ?></div><div class="stat-note">pada periode ini</div></div>
  <div class="card"><div class="stat-label">Total Denda</div><div class="stat-value danger">Rp<?= number_format($total_denda, 0, ',', '.') ?></div><div class="stat-note">Rp1.000/hari</div></div>
</section>
<div class="card"><div class="card-head"><h2>Rincian Peminjaman</h2></div><div class="table-wrap"><table>
<thead><tr><th>Tgl Pinjam</th><th>Anggota</th><th>Buku</th><th>Jatuh Tempo</th><th>Tgl Kembali</th><th>Denda</th><th>Status Bayar</th></tr></thead><tbody>
<?php if (!$total): ?><tr><td colspan="7" class="empty">Tidak ada data pada periode ini.</td></tr><?php endif; ?>
<?php foreach ($baris as $r): ?><tr>
<td class="nowrap"><?= e(date('d/m/Y', strtotime($r['tgl_pinjam']))) ?></td><td><?= e($r['nama']) ?></td><td><?= e($r['judul']) ?></td>
<td class="nowrap"><?= $r['tgl_jatuh_tempo'] ? e(date('d/m/Y', strtotime($r['tgl_jatuh_tempo']))) : '-' ?></td>
<td class="nowrap"><?= $r['tgl_kembali'] ? e(date('d/m/Y', strtotime($r['tgl_kembali']))) : '<span class="badge dipinjam">belum</span>' ?></td>
<td class="nowrap">Rp<?= number_format((int)$r['denda'], 0, ',', '.') ?></td><td><?= e($r['status_denda'] === 'lunas' ? 'Lunas' : ((int)$r['denda'] > 0 ? 'Belum dibayar' : '-')) ?></td>
</tr><?php endforeach; ?>
</tbody></table></div></div>
<?php layout_end(); ?>
