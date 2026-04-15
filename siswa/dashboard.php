<?php
// siswa/dashboard.php
session_start();
if (!isset($_SESSION['siswa_id'])) {
  header('Location: ../login_siswa.php');
  exit;
}
require_once '../koneksi.php';

$id_siswa = (int)$_SESSION['siswa_id'];
$buku_tersedia = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(*) FROM buku WHERE stok > 0"))[0];
$sedang_pinjam = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(*) FROM transaksi WHERE id_anggota=$id_siswa AND status_transaksi='Peminjaman'"))[0];
$sudah_kembali = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(*) FROM transaksi WHERE id_anggota=$id_siswa AND status_transaksi='Pengembalian'"))[0];
$total_denda_saya = mysqli_fetch_row(mysqli_query($koneksi,"SELECT COALESCE(SUM(denda),0) FROM transaksi WHERE id_anggota=$id_siswa AND status_denda='belum' AND denda>0"))[0];

$riwayat = mysqli_query(
  $koneksi,
  "SELECT t.*,b.judul_buku FROM transaksi t JOIN buku b ON t.id_buku=b.id_buku
   WHERE t.id_anggota=$id_siswa ORDER BY t.id_transaksi DESC LIMIT 5"
);
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Dashboard Siswa</title>
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/responsive-fix.css">
</head>

<body>
  <div class="layout">
    <?php include 'sidebar_siswa.php'; ?>
    <div class="main-content">
      <?php include 'navbar_siswa.php'; ?>
      <div class="page-content">
        <div class="page-header">
          <h1>Dashboard Siswa</h1>
          <p>Selamat datang, <?= $_SESSION['siswa_nama'] ?>!</p>
        </div>
        <div class="stats-grid">
          <div class="stat-card">
            <div class="stat-icon">
              <div class="stat-v2-icon stat-icon-blue">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" />
                  <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z" />
                </svg>
              </div>
            </div>
            <div class="stat-info"><span class="stat-num"><?= $buku_tersedia ?></span><span class="stat-label">Buku Tersedia</span></div>
          </div>
          <div class="stat-card">
            <div class="stat-icon">
              <div class="stat-v2-icon stat-icon-orange">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <polyline points="9 11 12 14 22 4" />
                  <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
                </svg>
              </div>
            </div>
            <div class="stat-info"><span class="stat-num"><?= $sedang_pinjam ?></span><span class="stat-label">Sedang Dipinjam</span></div>
          </div>
          <div class="stat-card">
            <div class="stat-icon">
              <div class="stat-v2-icon stat-icon-green">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <polyline points="9 11 12 14 22 4" />
                  <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
                </svg>
              </div>
            </div>
            <div class="stat-info"><span class="stat-num"><?= $sudah_kembali ?></span><span class="stat-label">Sudah Dikembalikan</span></div>
          </div>
          <div class="stat-card">
            <div class="stat-icon">
              <div class="stat-v2-icon stat-icon-red">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
              </div>
            </div>
            <div class="stat-info">
              <span class="stat-num" style="font-size:16px">Rp <?= number_format($total_denda_saya,0,',','.') ?></span>
              <span class="stat-label">Total Denda</span>
            </div>
          </div>
        </div>
        <div class="card mt-24">
          <div class="card-header">
            <h3>Riwayat Peminjaman Terakhir</h3>
          </div>
          <div class="card-body">
            <table class="table">
              <thead>
                <tr>
                  <th>No</th>
                  <th>Judul Buku</th>
                  <th>Tgl Pinjam</th>
                  <th>Tgl Kembali</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php $no = 1;
                while ($r = mysqli_fetch_assoc($riwayat)): ?>
                  <tr>
                    <td><?= $no++ ?></td>
                    <td><?= $r['judul_buku'] ?></td>
                    <td><?= $r['tgl_pinjam'] ? date('d/m/Y', strtotime($r['tgl_pinjam'])) : '-' ?></td>
                    <td><?= $r['tgl_kembali'] ? date('d/m/Y', strtotime($r['tgl_kembali'])) : '-' ?></td>
                    <td><span class="badge badge-<?= $r['status_transaksi'] === 'Peminjaman' ? 'orange' : 'green' ?>"><?= $r['status_transaksi'] ?></span></td>
                  </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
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