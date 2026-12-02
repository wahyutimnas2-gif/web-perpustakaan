<?php
require_once __DIR__ . '/auth.php';

function layout_anggota_start(string $judul, string $deskripsi, string $aktif): void {
    $flash = ambil_flash();
    $menu = [
        'katalog' => ['Katalog Buku', '/anggota/katalog.php'],
        'peminjaman' => ['Peminjaman Saya', '/anggota/peminjaman.php'],
        'denda' => ['Denda Saya', '/anggota/denda.php'],
    ];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?> - Perpustakaan SMK PPLG</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/style.css">
<style>
.member-nav{background:#0f172a;color:#fff;padding:14px 24px;display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap}
.member-brand{font-weight:700;font-size:17px}.member-links{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.member-links a{color:#cbd5e1;text-decoration:none;padding:9px 12px;border-radius:9px;font-size:13px;font-weight:600}
.member-links a.active,.member-links a:hover{background:#2563eb;color:#fff}
.member-user{display:flex;gap:12px;align-items:center;font-size:13px}.member-user a{color:#fff;background:#dc2626;text-decoration:none;padding:8px 12px;border-radius:8px;font-weight:600}
.member-title{margin:26px 0 18px}.member-title h1{margin:0 0 5px;font-size:25px}.member-title p{margin:0;color:#64748b;font-size:14px}
.member-panel{background:#fff;border-radius:14px;padding:20px;box-shadow:0 4px 14px rgba(15,23,42,.07);margin-bottom:18px;overflow-x:auto}
.member-panel h2{font-size:17px;margin:0 0 14px}.member-container{max-width:1120px;margin:0 auto;padding:0 20px 32px}
.member-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:16px}
.member-book{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:18px;box-shadow:0 3px 10px rgba(15,23,42,.04);display:flex;flex-direction:column;gap:8px}
.member-book h3{font-size:16px;margin:0}.member-book .meta{font-size:13px;color:#64748b}.member-book form{margin-top:auto}.member-book button{margin-top:8px}
.member-table{width:100%;border-collapse:collapse;font-size:13px}.member-table th,.member-table td{padding:11px 10px;border-bottom:1px solid #e2e8f0;text-align:left;vertical-align:top}.member-table th{background:#f8fafc;white-space:nowrap}
.status-pill{display:inline-block;padding:4px 9px;border-radius:20px;font-size:12px;font-weight:700;background:#e2e8f0;color:#334155;white-space:nowrap}
.status-pill.menunggu{background:#fef3c7;color:#92400e}.status-pill.dipinjam{background:#dbeafe;color:#1e40af}.status-pill.dikembalikan,.status-pill.lunas{background:#dcfce7;color:#166534}.status-pill.ditolak,.status-pill.belum_bayar{background:#fee2e2;color:#991b1b}
.member-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:14px;margin:18px 0}.member-stat{background:#fff;border:1px solid #e2e8f0;border-radius:13px;padding:17px}.member-stat span{font-size:13px;color:#64748b}.member-stat strong{display:block;font-size:26px;margin-top:6px;color:#1d4ed8}
@media(max-width:680px){.member-nav{align-items:flex-start}.member-nav-inner{width:100%}.member-user{width:100%;justify-content:space-between}.member-container{padding:0 12px 24px}.member-title h1{font-size:22px}}
</style>
</head>
<body>
<header class="member-nav">
  <div class="member-brand">📚 Perpustakaan SMK PPLG</div>
  <nav class="member-links">
    <?php foreach ($menu as $key => [$label, $url]): ?>
      <a class="<?= $key === $aktif ? 'active' : '' ?>" href="<?= BASE_URL . $url ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="member-user"><span>Halo, <b><?= e($_SESSION['username']) ?></b></span><a href="<?= BASE_URL ?>/logout.php" onclick="return confirm('Yakin ingin logout?')">Logout</a></div>
</header>
<main class="member-container">
  <div class="member-title"><h1><?= e($judul) ?></h1><p><?= e($deskripsi) ?></p></div>
  <?php if ($flash): ?><div class="alert <?= e($flash[0]) ?>" style="margin-bottom:16px"><?= e($flash[1]) ?></div><?php endif; ?>
<?php
}

function layout_anggota_end(): void {
?>
</main>
</body>
</html>
<?php
}
