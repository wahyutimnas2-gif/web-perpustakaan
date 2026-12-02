<?php
// petugas/anggota.php - CRUD Data Anggota
require __DIR__ . '/../includes/koneksi.php';
require __DIR__ . '/../includes/layout_petugas.php';
wajib_login('petugas');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $aksi = $_POST['aksi'] ?? '';
    try {
        if ($aksi === 'hapus') {
            $id = (int)($_POST['id'] ?? 0);
            // hapus akun login -> data anggota ikut terhapus (ON DELETE CASCADE)
            $s = mysqli_prepare($conn, 'DELETE FROM users WHERE id_user = (SELECT id_user FROM anggota WHERE id_anggota = ?)');
            mysqli_stmt_bind_param($s, 'i', $id);
            mysqli_stmt_execute($s);
            flash('success', 'Anggota berhasil dihapus.');
        } elseif ($aksi === 'simpan') {
            $id     = (int)($_POST['id'] ?? 0);
            $nama   = trim($_POST['nama'] ?? '');
            $kelas  = trim($_POST['kelas'] ?? '');
            $no_hp  = trim($_POST['no_hp'] ?? '');
            $alamat = trim($_POST['alamat'] ?? '');
            $pass   = $_POST['password'] ?? '';

            if ($nama === '') {
                throw new AppError('Nama wajib diisi.');
            }
            if ($pass !== '' && strlen($pass) < 6) {
                throw new AppError('Password minimal 6 karakter.');
            }

            if ($id > 0) {
                $s = mysqli_prepare($conn, 'UPDATE anggota SET nama=?, kelas=?, no_hp=?, alamat=? WHERE id_anggota=?');
                mysqli_stmt_bind_param($s, 'ssssi', $nama, $kelas, $no_hp, $alamat, $id);
                mysqli_stmt_execute($s);
                if ($pass !== '') {
                    $hash = password_hash($pass, PASSWORD_DEFAULT);
                    $s = mysqli_prepare($conn, 'UPDATE users SET password=? WHERE id_user = (SELECT id_user FROM anggota WHERE id_anggota = ?)');
                    mysqli_stmt_bind_param($s, 'si', $hash, $id);
                    mysqli_stmt_execute($s);
                }
                flash('success', 'Data anggota berhasil diperbarui.');
            } else {
                $username = trim($_POST['username'] ?? '');
                if (!preg_match('/^[A-Za-z0-9_]{4,50}$/', $username)) {
                    throw new AppError('Username 4-50 karakter (huruf, angka, underscore).');
                }
                if ($pass === '') {
                    throw new AppError('Password wajib diisi untuk anggota baru.');
                }
                mysqli_begin_transaction($conn);
                try {
                    $hash = password_hash($pass, PASSWORD_DEFAULT);
                    $s1 = mysqli_prepare($conn, "INSERT INTO users (username, password, role) VALUES (?, ?, 'anggota')");
                    mysqli_stmt_bind_param($s1, 'ss', $username, $hash);
                    mysqli_stmt_execute($s1);
                    $id_user = mysqli_insert_id($conn);

                    $nomor = 'AGT' . date('y') . str_pad((string)$id_user, 4, '0', STR_PAD_LEFT);
                    $s2 = mysqli_prepare($conn, 'INSERT INTO anggota (id_user, nomor_anggota, nama, kelas, no_hp, alamat) VALUES (?,?,?,?,?,?)');
                    mysqli_stmt_bind_param($s2, 'isssss', $id_user, $nomor, $nama, $kelas, $no_hp, $alamat);
                    mysqli_stmt_execute($s2);
                    mysqli_commit($conn);
                } catch (Throwable $ex) {
                    mysqli_rollback($conn);
                    throw $ex;
                }
                flash('success', 'Anggota baru berhasil ditambahkan.');
            }
        }
    } catch (AppError $ex) {
        flash('error', $ex->getMessage());
        redirect_ke('/petugas/anggota.php' . (!empty($_POST['id']) ? '?edit=' . (int)$_POST['id'] : ''));
    } catch (mysqli_sql_exception $ex) {
        $kodeErr = $ex->getCode();
        if ($kodeErr == 1451) {
            flash('error', 'Anggota tidak bisa dihapus karena memiliki riwayat peminjaman.');
        } elseif ($kodeErr == 1062) {
            flash('error', 'Username sudah digunakan.');
        } else {
            flash('error', 'Terjadi kesalahan database.');
        }
    }
    redirect_ke('/petugas/anggota.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $id_edit = (int)$_GET['edit'];
    $s = mysqli_prepare($conn, 'SELECT a.*, u.username FROM anggota a JOIN users u ON u.id_user = a.id_user WHERE a.id_anggota = ?');
    mysqli_stmt_bind_param($s, 'i', $id_edit);
    mysqli_stmt_execute($s);
    $edit = mysqli_fetch_assoc(mysqli_stmt_get_result($s));
}
$v = fn(string $k): string => e((string)($edit[$k] ?? ''));

$q    = trim($_GET['q'] ?? '');
$like = '%' . $q . '%';
$s = mysqli_prepare($conn,
    'SELECT a.*, u.username FROM anggota a JOIN users u ON u.id_user = a.id_user
     WHERE a.nama LIKE ? OR a.nomor_anggota LIKE ? OR u.username LIKE ?
     ORDER BY a.id_anggota DESC');
mysqli_stmt_bind_param($s, 'sss', $like, $like, $like);
mysqli_stmt_execute($s);
$daftar = mysqli_stmt_get_result($s);

layout_start('Data Anggota', 'Kelola anggota perpustakaan', 'anggota');
?>

    <div class="card">
      <div class="card-head"><h2><?= $edit ? 'Edit Anggota' : 'Tambah Anggota' ?></h2></div>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="simpan">
        <input type="hidden" name="id" value="<?= $edit ? (int)$edit['id_anggota'] : 0 ?>">
        <div class="form-grid">
          <div class="field"><label for="username">Username</label><input id="username" name="username" value="<?= $v('username') ?>" <?= $edit ? 'disabled' : 'required' ?>></div>
          <div class="field"><label for="password"><?= $edit ? 'Password Baru (kosongkan jika tidak diubah)' : 'Password' ?></label><input id="password" type="password" name="password" <?= $edit ? '' : 'required' ?>></div>
          <div class="field"><label for="nama">Nama Lengkap</label><input id="nama" name="nama" value="<?= $v('nama') ?>" required></div>
          <div class="field"><label for="kelas">Kelas</label><input id="kelas" name="kelas" value="<?= $v('kelas') ?>" placeholder="XI PPLG 2"></div>
          <div class="field"><label for="no_hp">No. HP</label><input id="no_hp" name="no_hp" value="<?= $v('no_hp') ?>"></div>
          <div class="field"><label for="alamat">Alamat</label><input id="alamat" name="alamat" value="<?= $v('alamat') ?>"></div>
        </div>
        <div class="form-actions">
          <button type="submit" class="sm primary"><?= $edit ? 'Simpan Perubahan' : 'Tambah Anggota' ?></button>
          <?php if ($edit): ?><a href="<?= BASE_URL ?>/petugas/anggota.php" class="sm outline">Batal</a><?php endif; ?>
        </div>
      </form>
    </div>

    <div class="card">
      <div class="card-head">
        <h2>Daftar Anggota</h2>
        <form method="get" style="display:flex;gap:8px;margin:0">
          <div class="field"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama / nomor / username" aria-label="Cari anggota"></div>
          <button type="submit" class="sm outline">Cari</button>
        </form>
      </div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>No. Anggota</th><th>Nama</th><th>Username</th><th>Kelas</th><th>No. HP</th><th>Aksi</th></tr></thead>
          <tbody>
            <?php if (mysqli_num_rows($daftar) === 0): ?>
              <tr><td colspan="6" class="empty">Anggota tidak ditemukan.</td></tr>
            <?php endif; ?>
            <?php while ($a = mysqli_fetch_assoc($daftar)): ?>
              <tr>
                <td class="nowrap"><?= e($a['nomor_anggota']) ?></td>
                <td><?= e($a['nama']) ?></td>
                <td><?= e($a['username']) ?></td>
                <td><?= e($a['kelas']) ?></td>
                <td><?= e($a['no_hp']) ?></td>
                <td>
                  <div class="actions">
                    <a class="sm outline" href="<?= BASE_URL ?>/petugas/anggota.php?edit=<?= (int)$a['id_anggota'] ?>">Edit</a>
                    <form method="post" onsubmit="return confirm('Hapus anggota ini?')">
                      <?= csrf_field() ?>
                      <input type="hidden" name="aksi" value="hapus">
                      <input type="hidden" name="id" value="<?= (int)$a['id_anggota'] ?>">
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
