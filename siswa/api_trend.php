<?php
// siswa/api_trend.php — JSON endpoint for borrowing trends by category
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['siswa_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require_once '../koneksi.php';

$id_siswa = (int)$_SESSION['siswa_id'];
$periode  = $_GET['periode'] ?? 'bulan';

// Build date filter
switch ($periode) {
    case 'minggu':
        // Monday of current week
        $start = date('Y-m-d', strtotime('monday this week'));
        $end   = date('Y-m-d 23:59:59');
        $label = 'Minggu Ini';
        break;
    case 'tahun':
        $start = date('Y-01-01');
        $end   = date('Y-12-31 23:59:59');
        $label = 'Tahun ' . date('Y');
        break;
    case 'bulan':
    default:
        $start = date('Y-m-01');
        $end   = date('Y-m-t 23:59:59');
        $label = date('F Y');
        break;
}

$start_esc = mysqli_real_escape_string($koneksi, $start);
$end_esc   = mysqli_real_escape_string($koneksi, $end);

// Query: jumlah peminjaman per kategori untuk siswa ini
$sql = "
    SELECT k.nama_kategori AS kategori, COUNT(*) AS jumlah
    FROM transaksi t
    JOIN buku b ON t.id_buku = b.id_buku
    LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
    WHERE t.id_anggota = $id_siswa
      AND t.tgl_pinjam >= '$start_esc'
      AND t.tgl_pinjam <= '$end_esc'
    GROUP BY k.id_kategori, k.nama_kategori
    ORDER BY jumlah DESC
";

$result = mysqli_query($koneksi, $sql);
$data   = [];
$total  = 0;
$top    = '-';

while ($row = mysqli_fetch_assoc($result)) {
    $nama = $row['kategori'] ?? 'Tanpa Kategori';
    $jml  = (int)$row['jumlah'];
    $data[] = ['kategori' => $nama, 'jumlah' => $jml];
    $total += $jml;
}

if (!empty($data)) {
    $top = $data[0]['kategori'];
}

echo json_encode([
    'periode'   => $label,
    'total'     => $total,
    'terpopuler'=> $top,
    'data'      => $data
], JSON_UNESCAPED_UNICODE);
