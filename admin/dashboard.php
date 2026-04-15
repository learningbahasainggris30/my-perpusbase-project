<?php
// admin/dashboard.php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: ../login_admin.php'); exit; }
require_once '../koneksi.php';

$jml_buku     = mysqli_fetch_row(mysqli_query($koneksi,"SELECT COUNT(*) FROM buku"))[0];
$jml_tersedia = mysqli_fetch_row(mysqli_query($koneksi,"SELECT COUNT(*) FROM buku WHERE stok > 0"))[0];
$jml_anggota  = mysqli_fetch_row(mysqli_query($koneksi,"SELECT COUNT(*) FROM anggota"))[0];
$total_denda_belum = mysqli_fetch_row($koneksi->query("SELECT COALESCE(SUM(denda),0) FROM transaksi WHERE status_denda='belum' AND denda>0"))[0];
$jml_pinjam   = mysqli_fetch_row(mysqli_query($koneksi,"SELECT COUNT(*) FROM transaksi WHERE status_transaksi='Peminjaman'"))[0];
$jml_request = mysqli_fetch_row(mysqli_query($koneksi,"SELECT COUNT(*) FROM peminjaman_request WHERE status='menunggu'"))[0];

$transaksi_terbaru = mysqli_query($koneksi,
  "SELECT t.*, a.nama_anggota, a.kelas, b.judul_buku FROM transaksi t
   JOIN anggota a ON t.id_anggota=a.id_anggota
   JOIN buku b ON t.id_buku=b.id_buku
   ORDER BY t.id_transaksi DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard Admin</title>
<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="../css/responsive-fix.css">
</head>
<body>
<div class="layout">
  <?php include 'sidebar.php'; ?>
  <div class="main-content">
    <?php include 'navbar.php'; ?>
    <div class="page-content">
      <div class="page-header">
        <h1>Dashboard Admin</h1>
        <p class="page-sub">Ringkasan sistem perpustakaan</p>
      </div>

      <!-- Stats Row -->
      <div class="stats-grid-4">
        <div class="stat-card-v2">
          <div class="stat-v2-info">
            <div class="stat-v2-label">Total Buku</div>
            <div class="stat-v2-num"><?= $jml_buku ?></div>
          </div>
          <div class="stat-v2-icon stat-icon-blue">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
          </div>
        </div>
        <div class="stat-card-v2">
          <div class="stat-v2-info">
            <div class="stat-v2-label">Buku Tersedia</div>
            <div class="stat-v2-num"><?= $jml_tersedia ?></div>
          </div>
          <div class="stat-v2-icon stat-icon-green">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
          </div>
        </div>
        <div class="stat-card-v2">
          <div class="stat-v2-info">
            <div class="stat-v2-label">Total Anggota</div>
            <div class="stat-v2-num"><?= $jml_anggota ?></div>
          </div>
          <div class="stat-v2-icon stat-icon-purple">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          </div>
        </div>
        <div class="stat-card-v2">
          <div class="stat-v2-info">
            <div class="stat-v2-label">Sedang Dipinjam</div>
            <div class="stat-v2-num"><?= $jml_pinjam ?></div>
          </div>
          <div class="stat-v2-icon stat-icon-orange">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 1l4 4-4 4"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><path d="M7 23l-4-4 4-4"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>
          </div>
        </div>
        <div class="stat-card-v2">
            <div class="stat-v2-info">
              <div class="stat-v2-label">Denda Belum Lunas</div>
              <div class="stat-v2-num" style="font-size:18px">Rp <?= number_format($total_denda_belum,0,',','.') ?></div>
            </div>
            <div class="stat-v2-icon stat-icon-red">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
            </div>
        </div>
        <div class="stat-card-v2">
            <div class="stat-v2-info">
              <div class="stat-v2-label">Permintaan Pinjam</div>
              <div class="stat-v2-num"><?= $jml_request ?></div>
            </div>
            <div class="stat-v2-icon" style="background:#fef3c7;color:#d97706">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/><line x1="6" y1="1" x2="6" y2="4"/><line x1="10" y1="1" x2="10" y2="4"/><line x1="14" y1="1" x2="14" y2="4"/></svg>
            </div>
        </div>
      </div>

      <!-- Shortcut Menu -->
      <div class="shortcut-grid mt-24">
        <a href="data_buku.php" class="shortcut-card">
          <div class="shortcut-icon shortcut-blue">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
          </div>
          <div class="shortcut-info">
            <div class="shortcut-title">Kelola Buku</div>
            <div class="shortcut-sub">Tambah, edit, hapus buku</div>
          </div>
        </a>
        <a href="kelola_anggota.php" class="shortcut-card">
          <div class="shortcut-icon shortcut-purple">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          </div>
          <div class="shortcut-info">
            <div class="shortcut-title">Kelola Anggota</div>
            <div class="shortcut-sub">Manajemen data anggota</div>
          </div>
        </a>
        <a href="transaksi.php" class="shortcut-card">
          <div class="shortcut-icon shortcut-orange">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 1l4 4-4 4"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><path d="M7 23l-4-4 4-4"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>
          </div>
          <div class="shortcut-info">
            <div class="shortcut-title">Transaksi</div>
            <div class="shortcut-sub">Kelola peminjaman buku</div>
          </div>
        </a>
        <a href="permintaan_pinjam.php" class="shortcut-card">
          <div class="shortcut-icon" style="background:#fef3c7;color:#d97706">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/><line x1="6" y1="1" x2="6" y2="4"/><line x1="10" y1="1" x2="10" y2="4"/><line x1="14" y1="1" x2="14" y2="4"/></svg>
          </div>
          <div class="shortcut-info">
            <div class="shortcut-title">Permintaan Pinjam</div>
            <div class="shortcut-sub"><?= $jml_request ?> menunggu persetujuan</div>
          </div>
        </a>
      </div>

      <!-- Transaksi Terbaru -->
      <div class="card mt-24">
        <div class="card-header">
          <h3>Transaksi Terbaru</h3>
        </div>
        <div class="card-body p-0">
          <?php if (mysqli_num_rows($transaksi_terbaru) == 0): ?>
            <div class="empty-table">Belum ada transaksi</div>
          <?php else: ?>
            <?php while($row=mysqli_fetch_assoc($transaksi_terbaru)): ?>
            <div class="transaksi-row">
              <div class="transaksi-info">
                <div class="transaksi-judul"><?= $row['judul_buku'] ?></div>
                <div class="transaksi-meta"><?= $row['nama_anggota'] ?> &middot; <?= date('d/m/Y', strtotime($row['tgl_pinjam'])) ?></div>
              </div>
              <span class="badge badge-<?= $row['status_transaksi']==='Peminjaman'?'orange':'green' ?>"><?= $row['status_transaksi'] ?></span>
            </div>
            <?php endwhile; ?>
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