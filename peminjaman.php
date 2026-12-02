<?php
// Petugas: input pinjaman langsung + setujui/tolak pengajuan online anggota.
require __DIR__ . '/../includes/koneksi.php';
require __DIR__ . '/../includes/layout_petugas.php';
wajib_login('petugas');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $aksi = $_POST['aksi'] ?? 'manual';
    try {
        if ($aksi === 'setujui' || $aksi === 'tolak') {
            $id_peminjaman = (int)($_POST['id_peminjaman'] ?? 0);
            if ($id_peminjaman <= 0) throw new AppError('Pengajuan tidak valid.');
            mysqli_begin_transaction($conn);

            $stmt = mysqli_prepare($conn,
                "SELECT p.id_peminjaman, p.status, d.id_buku, b.judul, b.stok
                 FROM peminjaman p
                 JOIN detail_peminjaman d ON d.id_peminjaman = p.id_peminjaman
                 JOIN buku b ON b.id_buku = d.id_buku
                 WHERE p.id_peminjaman = ? FOR UPDATE");
            mysqli_stmt_bind_param($stmt, 'i', $id_peminjaman);
            mysqli_stmt_execute($stmt);
            $pengajuan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            if (!$pengajuan || $pengajuan['status'] !== 'menunggu') throw new AppError('Pengajuan tidak ditemukan atau sudah diproses.');

            $id_petugas = (int)$_SESSION['id_user'];
            if ($aksi === 'setujui') {
                $stmt = mysqli_prepare($conn, 'SELECT stok FROM buku WHERE id_buku = ? FOR UPDATE');
                mysqli_stmt_bind_param($stmt, 'i', $pengajuan['id_buku']);
                mysqli_stmt_execute($stmt);
                $stok = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['stok'];
                if ($stok < 1) throw new AppError('Stok buku sudah habis. Pengajuan belum dapat disetujui.');

                $stmt = mysqli_prepare($conn,
                    "UPDATE peminjaman SET id_petugas = ?, tgl_pinjam = CURDATE(),
                     tgl_jatuh_tempo = DATE_ADD(CURDATE(), INTERVAL 7 DAY), status = 'dipinjam'
                     WHERE id_peminjaman = ? AND status = 'menunggu'");
                mysqli_stmt_bind_param($stmt, 'ii', $id_petugas, $id_peminjaman);
                mysqli_stmt_execute($stmt);
                $stmt = mysqli_prepare($conn, 'UPDATE buku SET stok = stok - 1 WHERE id_buku = ? AND stok > 0');
                mysqli_stmt_bind_param($stmt, 'i', $pengajuan['id_buku']);
                mysqli_stmt_execute($stmt);
                if (mysqli_stmt_affected_rows($stmt) !== 1) throw new AppError('Stok berubah. Muat ulang halaman dan coba lagi.');
                flash('success', 'Pengajuan disetujui. Masa pinjam 7 hari dimulai hari ini.');
            } else {
                $stmt = mysqli_prepare($conn, "UPDATE peminjaman SET id_petugas = ?, status = 'ditolak' WHERE id_peminjaman = ? AND status = 'menunggu'");
                mysqli_stmt_bind_param($stmt, 'ii', $id_petugas, $id_peminjaman);
                mysqli_stmt_execute($stmt);
                flash('success', 'Pengajuan peminjaman ditolak. Stok buku tidak berubah.');
            }
            mysqli_commit($conn);
        } else {
            // Input peminjaman langsung oleh petugas (anggota datang ke perpustakaan).
            $id_anggota = (int)($_POST['id_anggota'] ?? 0);
            $daftar_buku = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['buku'] ?? [])), fn($x) => $x > 0)));
            if ($id_anggota <= 0 || count($daftar_buku) === 0) throw new AppError('Pilih anggota dan minimal satu buku.');
            mysqli_begin_transaction($conn);
            foreach ($daftar_buku as $id_buku) {
                $s = mysqli_prepare($conn, 'SELECT judul, stok FROM buku WHERE id_buku = ? FOR UPDATE');
                mysqli_stmt_bind_param($s, 'i', $id_buku);
                mysqli_stmt_execute($s);
                $b = mysqli_fetch_assoc(mysqli_stmt_get_result($s));
                if (!$b || (int)$b['stok'] < 1) throw new AppError('Stok habis: ' . ($b['judul'] ?? 'buku tidak ditemukan'));
            }
            $id_petugas = (int)$_SESSION['id_user'];
            $s = mysqli_prepare($conn,
                "INSERT INTO peminjaman (id_petugas, id_anggota, tgl_pinjam, tgl_jatuh_tempo, status)
                 VALUES (?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 7 DAY), 'dipinjam')");
            mysqli_stmt_bind_param($s, 'ii', $id_petugas, $id_anggota);
            mysqli_stmt_execute($s);
            $id_pinjam = mysqli_insert_id($conn);
            foreach ($daftar_buku as $id_buku) {
                $s = mysqli_prepare($conn, 'INSERT INTO detail_peminjaman (id_peminjaman, id_buku) VALUES (?, ?)');
                mysqli_stmt_bind_param($s, 'ii', $id_pinjam, $id_buku);
                mysqli_stmt_execute($s);
                $s = mysqli_prepare($conn, 'UPDATE buku SET stok = stok - 1 WHERE id_buku = ?');
                mysqli_stmt_bind_param($s, 'i', $id_buku);
                mysqli_stmt_execute($s);
            }
            mysqli_commit($conn);
            flash('success', 'Peminjaman langsung berhasil dicatat. Jatuh tempo 7 hari dari hari ini.');
        }
    } catch (AppError $ex) {
        @mysqli_rollback($conn);
        flash('error', $ex->getMessage());
    } catch (Throwable $ex) {
        @mysqli_rollback($conn);
        flash('error', 'Gagal memproses peminjaman. Pastikan database sudah diperbarui.');
    }
    redirect_ke('/petugas/peminjaman.php');
}

$pending = mysqli_query($conn,
    "SELECT p.id_peminjaman, p.tgl_pengajuan, a.nama, a.nomor_anggota,
            GROUP_CONCAT(b.judul SEPARATOR ', ') AS buku
     FROM peminjaman p
     JOIN anggota a ON a.id_anggota = p.id_anggota
     JOIN detail_peminjaman d ON d.id_peminjaman = p.id_peminjaman
     JOIN buku b ON b.id_buku = d.id_buku
     WHERE p.status = 'menunggu'
     GROUP BY p.id_peminjaman, p.tgl_pengajuan, a.nama, a.nomor_anggota
     ORDER BY p.tgl_pengajuan ASC");
$anggota = mysqli_fetch_all(mysqli_query($conn, 'SELECT id_anggota, nomor_anggota, nama FROM anggota ORDER BY nama'), MYSQLI_ASSOC);
$buku = mysqli_fetch_all(mysqli_query($conn, 'SELECT id_buku, judul, stok FROM buku WHERE stok > 0 ORDER BY judul'), MYSQLI_ASSOC);
$daftar = mysqli_query($conn,
    "SELECT p.id_peminjaman, a.nama, p.tgl_pinjam, p.tgl_jatuh_tempo, p.status,
            GROUP_CONCAT(b.judul SEPARATOR ', ') AS buku,
            (p.status = 'dipinjam' AND p.tgl_jatuh_tempo < CURDATE()) AS terlambat
     FROM peminjaman p
     JOIN anggota a ON a.id_anggota = p.id_anggota
     JOIN detail_peminjaman d ON d.id_peminjaman = p.id_peminjaman
     JOIN buku b ON b.id_buku = d.id_buku
     GROUP BY p.id_peminjaman, a.nama, p.tgl_pinjam, p.tgl_jatuh_tempo, p.status
     ORDER BY p.id_peminjaman DESC LIMIT 50");

layout_start('Peminjaman', 'Kelola pengajuan online dan catat peminjaman langsung', 'peminjaman');
?>
    <div class="card">
      <div class="card-head"><h2>Pengajuan Online dari Anggota</h2></div>
      <div class="table-wrap"><table>
        <thead><tr><th>No.</th><th>Anggota</th><th>Buku</th><th>Tanggal Pengajuan</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php if (mysqli_num_rows($pending) === 0): ?><tr><td colspan="5" class="empty">Belum ada pengajuan baru dari anggota.</td></tr><?php endif; ?>
        <?php while ($r = mysqli_fetch_assoc($pending)): ?>
          <tr>
            <td>#<?= (int)$r['id_peminjaman'] ?></td>
            <td><?= e($r['nama']) ?><br><small class="muted"><?= e($r['nomor_anggota']) ?></small></td>
            <td><?= e($r['buku']) ?></td>
            <td><?= e(date('d/m/Y H:i', strtotime($r['tgl_pengajuan']))) ?></td>
            <td><div class="actions">
              <form method="post" onsubmit="return confirm('Setujui pengajuan ini?')"><?= csrf_field() ?><input type="hidden" name="aksi" value="setujui"><input type="hidden" name="id_peminjaman" value="<?= (int)$r['id_peminjaman'] ?>"><button class="sm primary" type="submit">Setujui</button></form>
              <form method="post" onsubmit="return confirm('Tolak pengajuan ini?')"><?= csrf_field() ?><input type="hidden" name="aksi" value="tolak"><input type="hidden" name="id_peminjaman" value="<?= (int)$r['id_peminjaman'] ?>"><button class="sm danger" type="submit">Tolak</button></form>
            </div></td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table></div>
    </div>

    <div class="card">
      <div class="card-head"><h2>Catat Peminjaman Langsung</h2></div>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="manual">
        <div class="form-grid">
          <div class="field"><label for="id_anggota">Anggota</label><select id="id_anggota" name="id_anggota" required><option value="">- pilih anggota -</option><?php foreach ($anggota as $a): ?><option value="<?= (int)$a['id_anggota'] ?>"><?= e($a['nomor_anggota'] . ' - ' . $a['nama']) ?></option><?php endforeach; ?></select></div>
          <div class="field"><label>Buku yang dipinjam</label><div class="checks"><?php if (!$buku): ?><div class="empty">Semua buku sedang habis.</div><?php endif; ?><?php foreach ($buku as $b): ?><label><input type="checkbox" name="buku[]" value="<?= (int)$b['id_buku'] ?>"> <?= e($b['judul']) ?> <span class="muted">(stok <?= (int)$b['stok'] ?>)</span></label><?php endforeach; ?></div></div>
        </div>
        <div class="muted" style="margin-top:12px">Lama pinjam 7 hari. Denda Rp1.000 per hari per buku.</div>
        <div class="form-actions"><button type="submit" class="sm primary">Simpan Peminjaman</button></div>
      </form>
    </div>

    <div class="card">
      <div class="card-head"><h2>Semua Riwayat Peminjaman</h2></div>
      <div class="table-wrap"><table>
        <thead><tr><th>#</th><th>Anggota</th><th>Buku</th><th>Tgl Pinjam</th><th>Jatuh Tempo</th><th>Status</th></tr></thead>
        <tbody>
        <?php if (mysqli_num_rows($daftar) === 0): ?><tr><td colspan="6" class="empty">Belum ada data peminjaman.</td></tr><?php endif; ?>
        <?php while ($p = mysqli_fetch_assoc($daftar)): ?>
          <tr><td><?= (int)$p['id_peminjaman'] ?></td><td><?= e($p['nama']) ?></td><td><?= e($p['buku']) ?></td>
            <td class="nowrap"><?= $p['tgl_pinjam'] ? e(date('d/m/Y', strtotime($p['tgl_pinjam']))) : '-' ?></td>
            <td class="nowrap"><?= $p['tgl_jatuh_tempo'] ? e(date('d/m/Y', strtotime($p['tgl_jatuh_tempo']))) : '-' ?></td>
            <td><?php if ((int)$p['terlambat'] === 1): ?><span class="badge terlambat">terlambat</span><?php else: ?><span class="badge <?= e($p['status']) ?>"><?= e($p['status']) ?></span><?php endif; ?></td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table></div>
    </div>
<?php layout_end(); ?>
