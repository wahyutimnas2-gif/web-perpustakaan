<?php
require __DIR__ . '/includes/koneksi.php';
require __DIR__ . '/includes/auth.php';

if (isset($_SESSION['id_user'])) {
    header('Location: ' . halaman_utama($_SESSION['role']));
    exit;
}

$error = '';
$old = ['username'=>'','nama'=>'','kelas'=>'','no_hp'=>'','alamat'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $k => $_) { $old[$k] = trim($_POST[$k] ?? ''); }
    $password  = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    if ($old['username'] === '' || $old['nama'] === '' || $password === '') {
        $error = 'Username, nama, dan password wajib diisi.';
    } elseif (!preg_match('/^[A-Za-z0-9_]{4,50}$/', $old['username'])) {
        $error = 'Username 4-50 karakter (huruf, angka, underscore).';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        // cek username unik
        $cek = mysqli_prepare($conn, 'SELECT id_user FROM users WHERE username = ?');
        mysqli_stmt_bind_param($cek, 's', $old['username']);
        mysqli_stmt_execute($cek);
        if (mysqli_fetch_assoc(mysqli_stmt_get_result($cek))) {
            $error = 'Username sudah digunakan.';
        } else {
            mysqli_begin_transaction($conn);
            try {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $s1 = mysqli_prepare($conn, "INSERT INTO users (username, password, role) VALUES (?, ?, 'anggota')");
                mysqli_stmt_bind_param($s1, 'ss', $old['username'], $hash);
                mysqli_stmt_execute($s1);
                $id_user = mysqli_insert_id($conn);

                $nomor = 'AGT' . date('y') . str_pad((string)$id_user, 4, '0', STR_PAD_LEFT);
                $s2 = mysqli_prepare($conn, 'INSERT INTO anggota (id_user, nomor_anggota, nama, kelas, no_hp, alamat) VALUES (?,?,?,?,?,?)');
                mysqli_stmt_bind_param($s2, 'isssss', $id_user, $nomor, $old['nama'], $old['kelas'], $old['no_hp'], $old['alamat']);
                mysqli_stmt_execute($s2);

                mysqli_commit($conn);
                header('Location: ' . BASE_URL . '/login.php?role=anggota&pesan=registrasi');
                exit;
            } catch (Throwable $ex) {
                mysqli_rollback($conn);
                $error = 'Registrasi gagal, coba lagi.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Register Anggota</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/style.css">
</head>
<body>
<div class="wrap">
  <div class="card">
    <div class="icon">📝</div>
    <h1>Daftar Anggota</h1>
    <p class="sub">Buat akun untuk mengakses E-Catalog</p>

    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

    <form method="POST">
      <label>Username</label>
      <input type="text" name="username" value="<?= e($old['username']) ?>" required>
      <label>Nama Lengkap</label>
      <input type="text" name="nama" value="<?= e($old['nama']) ?>" required>
      <label>Kelas</label>
      <input type="text" name="kelas" value="<?= e($old['kelas']) ?>" placeholder="XI PPLG 2">
      <label>No. HP</label>
      <input type="text" name="no_hp" value="<?= e($old['no_hp']) ?>">
      <label>Alamat</label>
      <input type="text" name="alamat" value="<?= e($old['alamat']) ?>">
      <label>Password</label>
      <input type="password" name="password" required>
      <label>Konfirmasi Password</label>
      <input type="password" name="konfirmasi" required>
      <button type="submit">Daftar</button>
    </form>
    <div class="link">Sudah punya akun? <a href="<?= BASE_URL ?>/login.php?role=anggota">Login anggota</a></div>
  </div>
</div>
</body>
</html>
