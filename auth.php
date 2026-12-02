<?php
// includes/auth.php - Session Guard + BASE_URL otomatis
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// BASE_URL dihitung otomatis dari lokasi folder project,
// jadi tetap jalan walau nama folder bukan "perpustakaan" (mis. "perpus")
// dan juga di virtual host Laragon (perpus.test).
if (!defined('BASE_URL')) {
    $root    = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
    $docroot = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $base    = ($docroot !== '' && stripos($root, $docroot) === 0) ? substr($root, strlen($docroot)) : '';
    define('BASE_URL', rtrim($base, '/'));
}

// Halaman utama sesuai role
function halaman_utama(string $role): string {
    return BASE_URL . ($role === 'petugas' ? '/petugas/index.php' : '/anggota/katalog.php');
}

function wajib_login(string $role = ''): void {
    // belum login -> kembali ke halaman login
    if (!isset($_SESSION['id_user'])) {
        header('Location: ' . BASE_URL . '/login.php?pesan=harus_login');
        exit;
    }
    // login tetapi role tidak sesuai -> tolak akses
    if ($role !== '' && $_SESSION['role'] !== $role) {
        http_response_code(403);
        die('403 - Akses ditolak untuk role Anda.');
    }
}

function e(?string $teks): string {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// ---------- Helper tambahan ----------
function redirect_ke(string $path): void {
    header('Location: ' . BASE_URL . $path);
    exit;
}

function flash(string $tipe, string $pesan): void {
    $_SESSION['flash'] = [$tipe, $pesan];
}

function ambil_flash(): ?array {
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_cek(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        die('Sesi form tidak valid. Silakan muat ulang halaman.');
    }
}

// Error yang pesannya aman ditampilkan ke pengguna
class AppError extends Exception {}
