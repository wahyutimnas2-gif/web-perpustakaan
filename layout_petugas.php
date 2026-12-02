<?php
// includes/layout_petugas.php - Sidebar + header + CSS (semua dalam 1 file)
require_once __DIR__ . '/auth.php';

function layout_start(string $judul, string $desc, string $aktif): void {
    $inisial = strtoupper(substr($_SESSION['username'], 0, 1));
    $flash   = ambil_flash();
    $menu = [
        'dashboard'   => ['Dashboard',    '/petugas/index.php',       '<rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/>'],
        'buku'        => ['Data Buku',    '/petugas/buku.php',        '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/>'],
        'anggota'     => ['Data Anggota', '/petugas/anggota.php',     '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0"/>'],
        'peminjaman'  => ['Peminjaman',   '/petugas/peminjaman.php',  '<path d="M5 12h14M13 6l6 6-6 6"/>'],
        'pengembalian'=> ['Pengembalian', '/petugas/pengembalian.php','<path d="M19 12H5M11 6l-6 6 6 6"/>'],
        'laporan'     => ['Laporan',      '/petugas/laporan.php',     '<path d="M6 3h9l4 4v14H6z"/><path d="M9 13h7M9 17h7"/>'],
        'denda'       => ['Denda',        '/petugas/denda.php',       '<circle cx="12" cy="12" r="9"/><path d="M12 7v10M15 9.5c0-1.1-1.3-2-3-2s-3 .9-3 2 1.3 2 3 2 3 .9 3 2-1.3 2-3 2-3-.9-3-2"'],
        'denda'       => ['Denda',        '/petugas/denda.php',       '<circle cx="12" cy="12" r="9"/><path d="M12 7v10M15 9.5c0-1.1-1.3-2-3-2s-3 .9-3 2 1.3 2 3 2 3 .9 3 2-1.3 2-3 2-3-.9-3-2"/>'],
    ];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?> - Perpustakaan</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<style>
:root{--accent:#2563eb}
*{box-sizing:border-box}
body{margin:0;font-family:Inter,system-ui,sans-serif}
a{color:#334155;text-decoration:none}
a:hover{color:#0f172a}
svg{flex-shrink:0}
.layout{display:flex;min-height:100vh;background:#f1f5f9;color:#0f172a}

/* ---------- Sidebar ---------- */
.sidebar{width:248px;flex-shrink:0;background:#0f172a;color:#e2e8f0;padding:24px 16px;display:flex;flex-direction:column;gap:6px}
.brand{display:flex;align-items:center;gap:10px;padding:0 8px 24px}
.brand-icon{width:36px;height:36px;border-radius:10px;background:var(--accent);display:flex;align-items:center;justify-content:center}
.brand-name{font-weight:700;font-size:16px}
.brand-sub{font-size:12px;color:#94a3b8}
.menu{display:flex;align-items:center;gap:12px;padding:12px;border-radius:10px;color:#cbd5e1;font-size:14px;min-height:44px}
.menu:hover{color:#fff;background:#1e293b}
.menu.active{background:var(--accent);color:#fff;font-weight:600}
.menu.active:hover{background:var(--accent)}
.spacer{flex:1}
.menu.logout{background:#1e293b;color:#fecaca;font-weight:600}
.menu.logout:hover{color:#fecaca;background:#334155}

/* ---------- Konten utama ---------- */
.main{flex:1;min-width:0;padding:28px 32px;display:flex;flex-direction:column;gap:24px}
.topbar{display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap}
.topbar h1{margin:0;font-size:26px;font-weight:700}
.topbar .desc{margin-top:4px;font-size:14px;color:#475569}
.topbar-right{display:flex;align-items:center;gap:16px}
.search{display:flex;align-items:center;gap:8px;background:#fff;border:1px solid #cbd5e1;border-radius:10px;padding:0 12px;height:44px;margin:0}
.search input{border:0;outline:0;font:inherit;font-size:14px;width:200px;background:transparent}
.profile{display:flex;align-items:center;gap:10px}
.avatar{width:40px;height:40px;border-radius:50%;background:#dbeafe;color:#1e40af;display:flex;align-items:center;justify-content:center;font-weight:700}
.profile-name{font-size:14px;font-weight:600}
.profile-role{font-size:12px;color:#475569}

/* ---------- Kartu & statistik ---------- */
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px}
.card{background:#fff;border-radius:14px;padding:20px;box-shadow:0 2px 8px rgba(15,23,42,.06)}
.stat-label{font-size:14px;color:#475569}
.stat-value{margin-top:8px;font-size:32px;font-weight:700;color:var(--accent)}
.stat-value.danger{color:#b91c1c}
.stat-note{margin-top:4px;font-size:12px;color:#475569}
.columns{display:grid;grid-template-columns:minmax(0,3fr) minmax(0,2fr);gap:16px;align-items:start}
.side-col{display:flex;flex-direction:column;gap:16px}
.card-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px}
.card h2{margin:0;font-size:17px}
.card-head a.link{font-size:14px;color:var(--accent);font-weight:600}

/* ---------- Tabel ---------- */
.table-wrap{overflow-x:auto}
table{width:100%;border-collapse:collapse;font-size:14px}
thead tr{text-align:left;background:#f8fafc;color:#334155}
th{padding:10px;white-space:nowrap}
td{padding:12px 10px;vertical-align:top}
tbody tr{border-top:1px solid #e2e8f0}
.badge{padding:3px 10px;border-radius:20px;font-size:12px;font-weight:600;white-space:nowrap}
.badge.dipinjam{background:#dbeafe;color:#1e40af}
.badge.dikembalikan{background:#dcfce7;color:#166534}
.badge.terlambat{background:#fee2e2;color:#991b1b}
.empty{padding:16px 10px;color:#475569;text-align:center}
.muted{color:#475569;font-size:13px}
.nowrap{white-space:nowrap}
.right{text-align:right}

/* ---------- Tombol ---------- */
.quick{display:flex;flex-direction:column;gap:10px}
.quick h2{margin-bottom:2px}
.btn{display:block;text-align:center;font-weight:600;font-size:14px;padding:13px;border-radius:10px}
.btn.primary{background:var(--accent);color:#fff}
.btn.primary:hover{color:#fff;opacity:.92}
.btn.outline{background:#fff;color:#0f172a;border:1.5px solid #cbd5e1;padding:12px}
.btn.outline:hover{background:#f8fafc}
.sm{display:inline-block;padding:9px 16px;min-height:40px;border-radius:8px;border:1.5px solid transparent;font:inherit;font-size:13px;font-weight:600;cursor:pointer;text-align:center}
.sm.primary{background:var(--accent);color:#fff}
.sm.primary:hover{color:#fff;opacity:.92}
.sm.outline{background:#fff;color:#0f172a;border-color:#cbd5e1}
.sm.outline:hover{background:#f8fafc}
.sm.danger{background:#fee2e2;color:#991b1b}
.sm.danger:hover{color:#991b1b;background:#fecaca}
.actions{display:flex;gap:8px;flex-wrap:wrap}
.actions form{margin:0}

/* ---------- Form ---------- */
.form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px}
.field label{display:block;font-size:13px;font-weight:600;color:#334155;margin-bottom:6px}
.field input,.field select,.field textarea{width:100%;padding:11px 12px;border:1.5px solid #cbd5e1;border-radius:10px;font:inherit;font-size:14px;background:#fff;color:#0f172a}
.field input:focus,.field select:focus,.field textarea:focus{outline:none;border-color:var(--accent)}
.field.full{grid-column:1/-1}
.form-actions{display:flex;gap:10px;margin-top:16px;flex-wrap:wrap}
.checks{max-height:220px;overflow-y:auto;border:1.5px solid #cbd5e1;border-radius:10px;padding:6px 12px}
.checks label{display:flex;align-items:center;gap:10px;font-weight:400;margin:0;padding:8px 0;border-bottom:1px solid #f1f5f9;font-size:14px}
.checks label:last-child{border-bottom:0}
.checks input{width:auto}

/* ---------- Alert ---------- */
.alert{padding:12px 16px;border-radius:10px;font-size:14px;font-weight:500}
.alert.success{background:#dcfce7;color:#166534}
.alert.error{background:#fee2e2;color:#991b1b}

/* ---------- Stok ---------- */
.stok-title{margin-bottom:12px}
.stok-row{display:flex;justify-content:space-between;padding:10px 0;border-top:1px solid #e2e8f0;font-size:14px}
.stok-row b.red{color:#b91c1c}
.stok-row b.orange{color:#b45309}

/* ---------- Responsif ---------- */
@media (max-width:900px){
  .layout{flex-direction:column}
  .sidebar{width:100%;flex-direction:row;flex-wrap:wrap;padding:12px}
  .brand{padding:0 8px}
  .spacer{display:none}
  .columns{grid-template-columns:1fr}
  .main{padding:20px 16px}
}
/* ---------- Cetak (laporan) ---------- */
@media print{
  .sidebar,.topbar-right,.noprint{display:none!important}
  .layout{background:#fff;display:block}
  .main{padding:0}
  .card{box-shadow:none;padding:0}
}
</style>
</head>
<body>
<div class="layout">

  <aside class="sidebar">
    <div class="brand">
      <div class="brand-icon">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" aria-hidden="true"><path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M4 21V5"/></svg>
      </div>
      <div>
        <div class="brand-name">Perpustakaan</div>
        <div class="brand-sub">E-Catalog SMK PPLG</div>
      </div>
    </div>

    <?php foreach ($menu as $kunci => [$label, $url, $ikon]): ?>
      <a href="<?= BASE_URL . $url ?>" class="menu<?= $kunci === $aktif ? ' active' : '' ?>">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><?= $ikon ?></svg><?= e($label) ?>
      </a>
    <?php endforeach; ?>

    <div class="spacer"></div>

    <a href="<?= BASE_URL ?>/logout.php" class="menu logout" onclick="return confirm('Yakin ingin logout?')">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 21H5V3h4M16 17l5-5-5-5M21 12H9"/></svg>Logout
    </a>
  </aside>

  <main class="main">
    <header class="topbar">
      <div>
        <h1><?= e($judul) ?></h1>
        <div class="desc"><?= e($desc) ?></div>
      </div>
      <div class="topbar-right">
        <form class="search" method="get" action="<?= BASE_URL ?>/petugas/buku.php">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#475569" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4-4"/></svg>
          <input type="search" name="q" aria-label="Cari buku" placeholder="Cari buku atau anggota">
        </form>
        <div class="profile">
          <div class="avatar"><?= e($inisial) ?></div>
          <div>
            <div class="profile-name"><?= e($_SESSION['username']) ?></div>
            <div class="profile-role">Petugas</div>
          </div>
        </div>
      </div>
    </header>

    <?php if ($flash): ?>
      <div class="alert <?= e($flash[0]) ?>"><?= e($flash[1]) ?></div>
    <?php endif; ?>
<?php
}

function layout_end(): void {
?>
  </main>
</div>
</body>
</html>
<?php
}
