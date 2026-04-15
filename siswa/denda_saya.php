<?php
session_start();
if (!isset($_SESSION['siswa_id'])) { header('Location: ../login_siswa.php'); exit; }
require_once '../koneksi.php';

$id_siswa = (int)$_SESSION['siswa_id'];

$denda_list = mysqli_query($koneksi,
  "SELECT t.*, b.judul_buku FROM transaksi t
   JOIN buku b ON t.id_buku=b.id_buku
   WHERE t.id_anggota=$id_siswa AND t.denda>0
   ORDER BY t.id_transaksi DESC");

$total_belum = mysqli_fetch_row(mysqli_query($koneksi,
  "SELECT COALESCE(SUM(denda),0) FROM transaksi WHERE id_anggota=$id_siswa AND status_denda='belum' AND denda>0"
))[0];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Denda Saya</title>
<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="../css/responsive-fix.css">
</head>
<body>
<div class="layout">
  <?php include 'sidebar_siswa.php'; ?>
  <div class="main-content">
    <?php include 'navbar_siswa.php'; ?>
    <div class="page-content">
      <div class="page-header"><h1>Denda Saya</h1></div>

      <?php if ($total_belum > 0): ?>
      <div class="alert alert-warning">
        ⚠️ Kamu memiliki denda belum lunas sebesar <strong>Rp <?= number_format($total_belum,0,',','.') ?></strong>. Silakan bayar ke petugas perpustakaan.
      </div>
      <?php endif; ?>

      <div class="card">
        <div class="card-header"><h3>Riwayat Denda</h3></div>
        <div class="card-body">
          <?php if (mysqli_num_rows($denda_list) == 0): ?>
            <div class="empty-state">
              <span>✅</span>
              <p>Tidak ada denda. Terus jaga ketepatan waktu pengembalian!</p>
            </div>
          <?php else: ?>
          <table class="table">
            <thead>
              <tr><th>No</th><th>Judul Buku</th><th>Tgl Pinjam</th><th>Tgl Kembali</th><th>Batas Kembali</th><th>Denda</th><th>Status</th></tr>
            </thead>
            <tbody>
              <?php $no=1; while($d=mysqli_fetch_assoc($denda_list)): ?>
              <tr>
                <td><?= $no++ ?></td>
                <td><?= htmlspecialchars($d['judul_buku']) ?></td>
                <td><?= date('d/m/Y', strtotime($d['tgl_pinjam'])) ?></td>
                <td><?= $d['tgl_kembali'] ? date('d/m/Y', strtotime($d['tgl_kembali'])) : '-' ?></td>
                <td><?= $d['batas_kembali'] ? date('d/m/Y', strtotime($d['batas_kembali'])) : '-' ?></td>
                <td><strong>Rp <?= number_format($d['denda'],0,',','.') ?></strong></td>
                <td>
                  <span class="badge badge-<?= $d['status_denda']==='lunas'?'green':'red' ?>">
                    <?= $d['status_denda'] === 'lunas' ? 'Lunas' : 'Belum Lunas' ?>
                  </span>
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