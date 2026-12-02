<?php
// Halaman masuk khusus petugas. Proses login dikelola oleh login.php utama.
require __DIR__ . '/../includes/auth.php';
header('Location: ' . BASE_URL . '/login.php?role=petugas');
exit;
