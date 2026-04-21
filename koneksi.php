<?php
// koneksi.php
$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'perpus_00';

$koneksi = mysqli_connect($host, $user, $pass, $db);
if (!$koneksi) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
mysqli_set_charset($koneksi, 'utf8mb4');

/**
 * Normalisasi path gambar buku menjadi URL yang bisa di-render oleh browser.
 * - Kosong → ''
 * - URL eksternal (http/https) → tetap
 * - Path lokal (admin/uploads/buku/xxx.jpg) → URL absolut
 */
function gambar_src(string $val): string {
    $val = trim($val);
    if ($val === '') return '';
    // URL eksternal: kembalikan apa adanya
    if (preg_match('#^https?://#i', $val)) return $val;
    // Path lokal: buat URL absolut
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    // Cari base path perpusbase dari SCRIPT_NAME
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    // Ambil bagian sebelum /admin/ atau /siswa/ atau file root
    if (preg_match('#^(/.+?/perpusbase)/#i', $script, $m)) {
        $base = $m[1];
    } else {
        $base = '/perpusbase';
    }
    return $scheme . '://' . $host . $base . '/' . ltrim($val, '/');
}
?>