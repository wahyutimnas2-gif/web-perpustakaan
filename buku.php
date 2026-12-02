<?php
// petugas/buku.php - CRUD Data Buku
require __DIR__ . '/../includes/koneksi.php';
require __DIR__ . '/../includes/layout_petugas.php';
wajib_login('petugas');

// ---------- Proses simpan / hapus ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $aksi = $_POST['aksi'] ?? '';
    try {
        if ($aksi === 'hapus') {
            $id = (int)($_POST['id'] ?? 0);
            $s = mysqli_prepare($conn, 'DELETE FROM buku WHERE id_buku = ?');
            mysqli_stmt_bind_param($s, 'i', $id);
            mysqli_stmt_execute($s);
            flash('success', 'Buku berhasil dihapus.');
        } elseif ($aksi === 'simpan') {
            $id          = (int)($_POST['id'] ?? 0);
            $id_kategori = (int)($_POST['id_kategori'] ?? 0);
            $kode        = trim($_POST['kode_buku'] ?? '');
            $judul       = trim($_POST['judul'] ?? '');
            $penulis     = trim($_POST['penulis'] ?? '');
            $penerbit    = trim($_POST['penerbit'] ?? '');
            $tahun       = ($_POST['tahun_terbit'] ?? '') !== '' ? (int)$_POST['tahun_terbit'] : null;
            $stok        = max(0, (int)($_POST['stok'] ?? 0));
            $deskripsi   = trim($_POST['deskripsi'] ?? '');

            if ($kode === '' || $judul === '' || $id_kategori <= 0) {
                flash('error', 'Kode buku, judul, dan kategori wajib diisi.');
                redirect_ke('/petugas/buku.php' . ($id ? '?edit=' . $id : ''));
            }

            if ($id > 0) {
                $s = mysqli_prepare($conn, 'UPDATE buku SET id_kategori=?, kode_buku=?, judul=?, penulis=?, penerbit=?, tahun_terbit=?, stok=?, deskripsi=? WHERE id_buku=?');
                mysqli_stmt_bind_param($s, 'issssiisi', $id_kategori, $kode, $judul, $penulis, $penerbit, $tahun, $stok, $deskripsi, $id);
                mysqli_stmt_execute($s);
                flash('success', 'Data buku berhasil diperbarui.');
            } else {
                $s = mysqli_prepare($conn, 'INSERT INTO buku (id_kategori, kode_buku, judul, penulis, penerbit, tahun_terbit, stok, deskripsi) VALUES (?,?,?,?,?,?,?,?)');
                mysqli_stmt_bind_param($s, 'issssiis', $id_kategori, $kode, $judul, $penulis, $penerbit, $tahun, $stok, $deskripsi);
                mysqli_stmt_execute($s);
                flash('success', 'Buku baru berhasil ditambahkan.');
            }
        }
    } catch (mysqli_sql_exception $ex) {
        $kodeErr = $ex->getCode();
        if ($kodeErr == 1451) {
            flash('error', 'Buku tidak bisa dihapus karena sudah pernah dipinjam.');
        } elseif ($kodeErr == 1062) {
            flash('error', 'Kode buku sudah dipakai buku lain.');
        } else {
            flash('error', 'Terjadi kesalahan database.');
        }
    }
    redirect_ke('/petugas/buku.php');
}

// ---------- Data untuk tampilan ----------
$kategori = mysqli_fetch_all(mysqli_query($conn, 'SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori'), MYSQLI_ASSOC);

$edit = null;
if (isset($_GET['edit'])) {
    $id_edit = (int)$_GET['edit'];
    $s = mysqli_prepare($conn, 'SELECT * FROM buku WHERE id_buku = ?');
    mysqli_stmt_bind_param($s, 'i', $id_edit);
    mysqli_stmt_execute($s);
    $edit = mysqli_fetch_assoc(mysqli_stmt_get_result($s));
}
$v = fn(string $k): string => e((string)($edit[$k] ?? ''));

$q    = trim($_GET['q'] ?? '');
$like = '%' . $q . '%';
$s = mysqli_prepare($conn,
    'SELECT b.*, k.nama_kategori FROM buku b LEFT JOIN kategori k ON k.id_kategori = b.id_kategori
     WHERE b.judul LIKE ? OR b.penulis LIKE ? OR b.kode_buku LIKE ?
     ORDER BY b.id_buku DESC');
mysqli_stmt_bind_param($s, 'sss', $like, $like, $like);
mysqli_stmt_execute($s);
$daftar = mysqli_stmt_get_result($s);

layout_start('Data Buku', 'Kelola koleksi buku perpustakaan', 'buku');
?>

    <div class="card">
      <div class="card-head"><h2><?= $edit ? 'Edit Buku' : 'Tambah Buku' ?></h2></div>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="simpan">
        <input type="hidden" name="id" value="<?= $edit ? (int)$edit['id_buku'] : 0 ?>">
        <div class="form-grid">
          <div class="field"><label for="kode_buku">Kode Buku</label><input id="kode_buku" name="kode_buku" value="<?= $v('kode_buku') ?>" required></div>
          <div class="field"><label for="judul">Judul</label><input id="judul" name="judul" value="<?= $v('judul') ?>" required></div>
          <div class="field"><label for="id_kategori">Kategori</label>
            <select id="id_kategori" name="id_kategori" required>
              <option value="">- pilih kategori -</option>
              <?php foreach ($kategori as $k): ?>
                <option value="<?= (int)$k['id_kategori'] ?>" <?= ($edit && (int)$edit['id_kategori'] === (int)$k['id_kategori']) ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field"><label for="penulis">Penulis</label><input id="penulis" name="penulis" value="<?= $v('penulis') ?>"></div>
          <div class="field"><label for="penerbit">Penerbit</label><input id="penerbit" name="penerbit" value="<?= $v('penerbit') ?>"></div>
          <div class="field"><label for="tahun_terbit">Tahun Terbit</label><input id="tahun_terbit" type="number" name="tahun_terbit" min="1901" max="2155" value="<?= $v('tahun_terbit') ?>"></div>
          <div class="field"><label for="stok">Stok</label><input id="stok" type="number" name="stok" min="0" value="<?= $edit ? $v('stok') : '1' ?>" required></div>
          <div class="field full"><label for="deskripsi">Deskripsi</label><textarea id="deskripsi" name="deskripsi" rows="3"><?= $v('deskripsi') ?></textarea></div>
        </div>
        <div class="form-actions">
          <button type="submit" class="sm primary"><?= $edit ? 'Simpan Perubahan' : 'Tambah Buku' ?></button>
          <?php if ($edit): ?><a href="<?= BASE_URL ?>/petugas/buku.php" class="sm outline">Batal</a><?php endif; ?>
        </div>
      </form>
    </div>

    <div class="card">
      <div class="card-head">
        <h2>Daftar Buku</h2>
        <form method="get" class="noprint" style="display:flex;gap:8px;margin:0">
          <div class="field"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari judul / penulis / kode" aria-label="Cari buku"></div>
          <button type="submit" class="sm outline">Cari</button>
        </form>
      </div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Kode</th><th>Judul</th><th>Penulis</th><th>Kategori</th><th>Tahun</th><th>Stok</th><th>Aksi</th></tr></thead>
          <tbody>
            <?php if (mysqli_num_rows($daftar) === 0): ?>
              <tr><td colspan="7" class="empty">Buku tidak ditemukan.</td></tr>
            <?php endif; ?>
            <?php while ($b = mysqli_fetch_assoc($daftar)): ?>
              <tr>
                <td class="nowrap"><?= e($b['kode_buku']) ?></td>
                <td><?= e($b['judul']) ?></td>
                <td><?= e($b['penulis']) ?></td>
                <td><?= e($b['nama_kategori']) ?></td>
                <td><?= e((string)$b['tahun_terbit']) ?></td>
                <td><?= (int)$b['stok'] ?></td>
                <td>
                  <div class="actions">
                    <a class="sm outline" href="<?= BASE_URL ?>/petugas/buku.php?edit=<?= (int)$b['id_buku'] ?>">Edit</a>
                    <form method="post" onsubmit="return confirm('Hapus buku ini?')">
                      <?= csrf_field() ?>
                      <input type="hidden" name="aksi" value="hapus">
                      <input type="hidden" name="id" value="<?= (int)$b['id_buku'] ?>">
                      <button type="submit" class="sm danger">Hapus</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

<?php layout_end(); ?>
