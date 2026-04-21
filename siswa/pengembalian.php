<?php
session_start();
if (!isset($_SESSION['siswa_id'])) { header('Location: ../login_siswa.php'); exit; }
require_once '../koneksi.php';

$id_siswa = (int)$_SESSION['siswa_id'];
$pesan = ''; $tipe = '';

// Ambil setting denda
$setting = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM pengaturan_denda LIMIT 1"));
$denda_per_hari   = $setting ? (int)$setting['denda_per_hari']   : 1000;
$maks_pinjam_hari = $setting ? (int)$setting['maks_pinjam_hari'] : 7;

if (isset($_GET['kembali'])) {
    $id_transaksi = (int)$_GET['kembali'];
    $tr = mysqli_fetch_assoc(mysqli_query($koneksi,
      "SELECT * FROM transaksi WHERE id_transaksi=$id_transaksi AND id_anggota=$id_siswa AND status_transaksi='Peminjaman'"));
    if ($tr) {
        $now        = date('Y-m-d H:i:s');
        $tgl_pinjam = date('Y-m-d', strtotime($tr['tgl_pinjam']));
        $batas      = $tr['batas_kembali'] ?? date('Y-m-d', strtotime($tgl_pinjam . " +$maks_pinjam_hari days"));
        $terlambat  = (int)max(0, (strtotime(date('Y-m-d')) - strtotime($batas)) / 86400);
        $denda      = $terlambat * $denda_per_hari;
        $status_denda = $denda > 0 ? 'belum' : 'lunas';

        mysqli_query($koneksi,
          "UPDATE transaksi SET
             tgl_kembali='$now',
             status_transaksi='Pengembalian',
             denda=$denda,
             status_denda='$status_denda'
           WHERE id_transaksi=$id_transaksi");
        // Kembalikan stok buku +1
        mysqli_query($koneksi, "UPDATE buku SET stok = stok + 1 WHERE id_buku={$tr['id_buku']}");
        mysqli_query($koneksi,
          "INSERT INTO riwayat_stok (id_buku, jenis, jumlah, keterangan, id_transaksi)
           VALUES ({$tr['id_buku']}, 'masuk', 1, 'Pengembalian buku oleh anggota', $id_transaksi)");

        if ($denda > 0) {
            $pesan = "Buku dikembalikan. Terlambat $terlambat hari — denda: Rp " . number_format($denda,0,',','.') . ". Silakan bayar ke petugas.";
            $tipe  = 'warning';
        } else {
            $pesan = 'Buku berhasil dikembalikan tepat waktu!';
            $tipe  = 'success';
        }
    } else {
        $pesan = 'Transaksi tidak ditemukan.'; $tipe = 'error';
    }
}

$pinjaman = mysqli_query($koneksi,
  "SELECT t.*,b.judul_buku,b.pengarang FROM transaksi t
   JOIN buku b ON t.id_buku=b.id_buku
   WHERE t.id_anggota=$id_siswa AND t.status_transaksi='Peminjaman'
   ORDER BY t.tgl_pinjam DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Kembalikan Buku</title>
<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="../css/responsive-fix.css">
</head>
<body>
<div class="layout">
  <?php include 'sidebar_siswa.php'; ?>
  <div class="main-content">
    <?php include 'navbar_siswa.php'; ?>
    <div class="page-content">
      <div class="page-header"><h1>Kembalikan Buku</h1></div>
      <?php if ($pesan): ?><div class="alert alert-<?= $tipe ?>"><?= $pesan ?></div><?php endif; ?>
      <div class="card">
        <div class="card-header"><h3>Buku yang Sedang Dipinjam</h3></div>
        <div class="card-body">
          <?php if (mysqli_num_rows($pinjaman) == 0): ?>
            <div class="empty-state">
              <span>📭</span>
              <p>Kamu tidak sedang meminjam buku apapun.</p>
              <a href="peminjaman.php" class="btn btn-primary">Pinjam Buku</a>
            </div>
          <?php else: ?>
          <table class="table" style="table-layout:fixed;">
            <colgroup>
              <col style="width:40px">
              <col style="width:25%">
              <col style="width:18%">
              <col style="width:100px">
              <col style="width:110px">
              <col style="width:120px">
              <col style="width:100px">
            </colgroup>
            <thead>
              <tr><th>No</th><th>Judul Buku</th><th>Pengarang</th><th>Tgl Pinjam</th><th>Batas Kembali</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
              <?php $no=1; while($p=mysqli_fetch_assoc($pinjaman)):
                $tgl_pinjam = date('Y-m-d', strtotime($p['tgl_pinjam']));
                $batas = $p['batas_kembali'] ?? date('Y-m-d', strtotime($tgl_pinjam . " +$maks_pinjam_hari days"));
                $terlambat = (int)max(0, (strtotime(date('Y-m-d')) - strtotime($batas)) / 86400);
              ?>
              <tr>
                <td><?= $no++ ?></td>
                <td title="<?= htmlspecialchars($p['judul_buku']) ?>"><span class="text-truncate"><?= htmlspecialchars($p['judul_buku']) ?></span></td>
                <td title="<?= htmlspecialchars($p['pengarang']) ?>"><span class="text-truncate"><?= htmlspecialchars($p['pengarang']) ?></span></td>
                <td style="white-space:nowrap;"><?= date('d/m/Y', strtotime($p['tgl_pinjam'])) ?></td>
                <td style="white-space:nowrap;"><?= date('d/m/Y', strtotime($batas)) ?></td>
                <td>
                  <?php if ($terlambat > 0): ?>
                    <span class="badge badge-red">Terlambat <?= $terlambat ?> hari</span>
                  <?php else: ?>
                    <span class="badge badge-green">Tepat Waktu</span>
                  <?php endif; ?>
                </td>
                <td>
                  <a href="?kembali=<?= $p['id_transaksi'] ?>" class="btn btn-sm btn-primary"
                     onclick="return confirm('Kembalikan buku ini?<?= $terlambat > 0 ? " Akan ada denda Rp ".number_format($terlambat*$denda_per_hari,0,',','.')."!" : "" ?>')">
                    Kembalikan
                  </a>
                </td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
(function(){
  const toggle = document.getElementById('sidebarToggle');
  const sidebar = document.querySelector('.sidebar');
  const overlay = document.getElementById('sidebarOverlay');
  if(toggle && sidebar && overlay){
    toggle.addEventListener('click', function(){ sidebar.classList.toggle('open'); overlay.classList.toggle('show'); });
    overlay.addEventListener('click', function(){ sidebar.classList.remove('open'); overlay.classList.remove('show'); });
  }
})();
</script>
</body>
</html>