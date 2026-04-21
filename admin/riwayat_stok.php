<?php
// admin/riwayat_stok.php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: ../login_admin.php'); exit; }
require_once '../koneksi.php';

// Filter
$filter_buku = isset($_GET['id_buku']) ? (int)$_GET['id_buku'] : 0;
$filter_jenis = isset($_GET['jenis']) && in_array($_GET['jenis'], ['masuk','keluar']) ? $_GET['jenis'] : '';

$where = "WHERE 1=1";
if ($filter_buku > 0) $where .= " AND rs.id_buku=$filter_buku";
if ($filter_jenis !== '') $where .= " AND rs.jenis='$filter_jenis'";

$riwayat = mysqli_query($koneksi,
    "SELECT rs.*, b.judul_buku, b.stok AS stok_saat_ini, p.nama_pengguna
     FROM riwayat_stok rs
     JOIN buku b ON rs.id_buku=b.id_buku
     LEFT JOIN pengguna p ON rs.id_admin=p.id_pengguna
     $where
     ORDER BY rs.tgl_riwayat DESC
     LIMIT 200");

$buku_list = mysqli_query($koneksi, "SELECT id_buku, judul_buku FROM buku ORDER BY judul_buku");

$total_masuk  = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COALESCE(SUM(jumlah),0) FROM riwayat_stok WHERE jenis='masuk'"))[0];
$total_keluar = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COALESCE(SUM(jumlah),0) FROM riwayat_stok WHERE jenis='keluar'"))[0];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Riwayat Stok - Admin</title>
<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="../css/responsive-fix.css">
<style>
.pill-masuk  { display:inline-flex;align-items:center;gap:4px;background:#dcfce7;color:#15803d;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:700; }
.pill-keluar { display:inline-flex;align-items:center;gap:4px;background:#fee2e2;color:#b91c1c;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:700; }
.filter-bar  { display:flex;gap:12px;margin-bottom:20px;flex-wrap:wrap;align-items:flex-end; }
.filter-bar select, .filter-bar a { font-size:14px; }
</style>
</head>
<body>
<div class="layout">
  <?php include 'sidebar.php'; ?>
  <div class="main-content">
    <?php include 'navbar.php'; ?>
    <div class="page-content">
      <div class="page-header"><h1>Riwayat Stok Buku</h1></div>

      <!-- Stats -->
      <div class="stats-grid-4" style="margin-bottom:20px;">
        <div class="stat-card-v2">
          <div class="stat-v2-info">
            <div class="stat-v2-label">Total Stok Masuk</div>
            <div class="stat-v2-num" style="color:#16a34a;"><?= $total_masuk ?></div>
          </div>
          <div class="stat-v2-icon stat-icon-green">📥</div>
        </div>
        <div class="stat-card-v2">
          <div class="stat-v2-info">
            <div class="stat-v2-label">Total Stok Keluar</div>
            <div class="stat-v2-num" style="color:#ef4444;"><?= $total_keluar ?></div>
          </div>
          <div class="stat-v2-icon stat-icon-orange">📤</div>
        </div>
      </div>

      <!-- Filter -->
      <form method="GET" class="filter-bar">
        <div class="form-group" style="margin:0;">
          <label>Filter Buku</label>
          <select name="id_buku">
            <option value="0">Semua Buku</option>
            <?php mysqli_data_seek($buku_list,0); while($b=mysqli_fetch_assoc($buku_list)): ?>
              <option value="<?= $b['id_buku'] ?>" <?= $filter_buku==$b['id_buku']?'selected':'' ?>><?= htmlspecialchars($b['judul_buku']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-group" style="margin:0;">
          <label>Jenis</label>
          <select name="jenis">
            <option value="">Semua</option>
            <option value="masuk"  <?= $filter_jenis==='masuk'?'selected':'' ?>>📥 Masuk</option>
            <option value="keluar" <?= $filter_jenis==='keluar'?'selected':'' ?>>📤 Keluar</option>
          </select>
        </div>
        <button type="submit" class="btn btn-primary" style="align-self:flex-end;">Filter</button>
        <a href="riwayat_stok.php" class="btn btn-secondary" style="align-self:flex-end;">Reset</a>
      </form>

      <div class="card">
        <div class="card-header"><h3>Log Perubahan Stok</h3></div>
        <div class="card-body">
          <?php if (mysqli_num_rows($riwayat) == 0): ?>
            <div class="empty-state"><p>Belum ada riwayat stok.</p></div>
          <?php else: ?>
          <table class="table" style="table-layout:fixed;">
            <colgroup>
              <col style="width:40px">
              <col style="width:120px">
              <col style="width:22%">
              <col style="width:90px">
              <col style="width:55px">
              <col style="width:22%">
              <col style="width:80px">
              <col style="width:90px">
            </colgroup>
            <thead>
              <tr>
                <th>No</th>
                <th>Waktu</th>
                <th>Buku</th>
                <th>Jenis</th>
                <th>Jml</th>
                <th>Keterangan</th>
                <th>Oleh</th>
                <th>Stok</th>
              </tr>
            </thead>
            <tbody>
              <?php $no=1; while($r=mysqli_fetch_assoc($riwayat)): ?>
              <tr>
                <td><?= $no++ ?></td>
                <td style="white-space:nowrap;"><?= date('d/m/Y H:i', strtotime($r['tgl_riwayat'])) ?></td>
                <td title="<?= htmlspecialchars($r['judul_buku']) ?>"><span class="text-truncate"><?= htmlspecialchars($r['judul_buku']) ?></span></td>
                <td>
                  <?php if ($r['jenis']==='masuk'): ?>
                    <span class="pill-masuk">📥 Masuk</span>
                  <?php else: ?>
                    <span class="pill-keluar">📤 Keluar</span>
                  <?php endif; ?>
                </td>
                <td style="font-weight:700;color:<?= $r['jenis']==='masuk'?'#15803d':'#b91c1c' ?>">
                  <?= $r['jenis']==='masuk'?'+':'-' ?><?= $r['jumlah'] ?>
                </td>
                <td title="<?= htmlspecialchars($r['keterangan'] ?? '-') ?>"><span class="text-truncate" style="font-size:13px;"><?= htmlspecialchars($r['keterangan'] ?? '-') ?></span></td>
                <td style="font-size:13px;white-space:nowrap;"><?= $r['nama_pengguna'] ? htmlspecialchars($r['nama_pengguna']) : '<em style="color:#aaa">Sistem</em>' ?></td>
                <td>
                  <?php $sk = (int)$r['stok_saat_ini']; ?>
                  <?php if ($sk==0): ?>
                    <span style="color:#b91c1c;font-weight:700;">0 (Habis)</span>
                  <?php elseif ($sk<=2): ?>
                    <span style="color:#a16207;font-weight:700;"><?= $sk ?> (Menipis)</span>
                  <?php else: ?>
                    <span style="color:#15803d;font-weight:700;"><?= $sk ?></span>
                  <?php endif; ?>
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
