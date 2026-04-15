<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: ../login_admin.php'); exit; }
require_once '../koneksi.php';

$anggota_list = mysqli_query($koneksi, "SELECT * FROM anggota ORDER BY nama_anggota");
$jml_anggota  = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(*) FROM anggota"))[0];

$transaksi_list = mysqli_query($koneksi,
  "SELECT t.*, a.nama_anggota, a.kelas, b.judul_buku FROM transaksi t
   JOIN anggota a ON t.id_anggota=a.id_anggota
   JOIN buku b ON t.id_buku=b.id_buku
   ORDER BY t.id_transaksi DESC");
$jml_total   = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(*) FROM transaksi"))[0];
$jml_pinjam  = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(*) FROM transaksi WHERE status_transaksi='Peminjaman'"))[0];
$jml_kembali = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(*) FROM transaksi WHERE status_transaksi='Pengembalian'"))[0];

$buku_list     = mysqli_query($koneksi, "SELECT b.*, k.nama_kategori FROM buku b LEFT JOIN kategori k ON b.id_kategori=k.id_kategori ORDER BY b.judul_buku");
$jml_buku      = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(*) FROM buku"))[0];
$jml_tersedia  = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(*) FROM buku WHERE stok > 0"))[0];
$jml_dipinjam  = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(*) FROM buku WHERE stok = 0"))[0];

$denda_list    = mysqli_query($koneksi,
  "SELECT t.*, a.nama_anggota, a.kelas, b.judul_buku FROM transaksi t
   JOIN anggota a ON t.id_anggota=a.id_anggota
   JOIN buku b ON t.id_buku=b.id_buku
   WHERE t.denda > 0 ORDER BY t.status_denda ASC, t.id_transaksi DESC");
$jml_denda_belum = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COALESCE(SUM(denda),0) FROM transaksi WHERE status_denda='belum' AND denda>0"))[0];
$jml_denda_lunas = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COALESCE(SUM(denda),0) FROM transaksi WHERE status_denda='lunas' AND denda>0"))[0];
$jml_denda_total = $jml_denda_belum + $jml_denda_lunas;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Cetak Laporan - Admin</title>
<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="../css/responsive-fix.css">
<style>
  .lap-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
  .lap-card { background:#fff; border-radius:10px; border:1px solid #e5e7eb; box-shadow:0 1px 3px rgba(0,0,0,.08); padding:24px; }
  .lap-head { display:flex; align-items:center; gap:14px; margin-bottom:10px; }
  .lap-ico { width:46px; height:46px; border-radius:10px; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
  .lap-ico-purple { background:#ede9fe; color:#7c3aed; }
  .lap-ico-blue   { background:#dbeafe; color:#2563eb; }
  .lap-ico-green  { background:#dcfce7; color:#16a34a; }
  .lap-ico-red    { background:#fee2e2; color:#ef4444; }
  .lap-title { font-size:17px; font-weight:700; color:#0f172a; }
  .lap-desc  { font-size:13px; color:#6b7280; margin-bottom:18px; line-height:1.5; }
  .lap-stats { display:flex; gap:12px; margin-bottom:16px; }
  .lap-stat  { flex:1; background:#f8fafc; border-radius:8px; padding:12px; text-align:center; }
  .lap-num   { font-size:22px; font-weight:800; color:#2563eb; }
  .lap-num.orange { color:#ea580c; }
  .lap-num.green  { color:#16a34a; }
  .lap-num.red    { color:#ef4444; }
  .lap-num.sm     { font-size:15px; }
  .lap-label { font-size:11px; color:#6b7280; margin-top:2px; }
  .btn-lap { display:flex; align-items:center; justify-content:center; gap:8px; width:100%; padding:11px; border-radius:8px; font-size:14px; font-weight:700; background:#7c3aed; color:#fff; border:none; cursor:pointer; transition:background .15s; text-decoration:none; }
  .btn-lap:hover      { background:#6d28d9; }
  .btn-lap-blue       { background:#2563eb; }
  .btn-lap-blue:hover { background:#1d4ed8; }
  .btn-lap-green      { background:#16a34a; }
  .btn-lap-green:hover{ background:#15803d; }
  .btn-lap-red        { background:#ef4444; }
  .btn-lap-red:hover  { background:#dc2626; }
  @media(max-width:900px){ .lap-grid { grid-template-columns:1fr; } }
</style>
</head>
<body>
<div class="layout">
  <?php include 'sidebar.php'; ?>
  <div class="main-content">
    <?php include 'navbar.php'; ?>
    <div class="page-content">
      <div class="page-header">
        <h1>Cetak Laporan</h1>
        <p class="page-sub">Cetak laporan anggota, buku, transaksi, dan denda perpustakaan</p>
      </div>
      <div class="lap-grid">

        <!-- Laporan Anggota -->
        <div class="lap-card">
          <div class="lap-head">
            <div class="lap-ico lap-ico-purple">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
            </div>
            <div class="lap-title">Laporan Anggota</div>
          </div>
          <p class="lap-desc">Daftar seluruh anggota perpustakaan beserta data lengkap (NIS, nama, kelas, email).</p>
          <div class="lap-stats">
            <div class="lap-stat">
              <div class="lap-num"><?= $jml_anggota ?></div>
              <div class="lap-label">Total Anggota</div>
            </div>
          </div>
          <table class="table" style="margin-bottom:18px">
            <thead><tr><th>NIS</th><th>Nama</th><th>Kelas</th></tr></thead>
            <tbody>
              <?php mysqli_data_seek($anggota_list, 0); while($a=mysqli_fetch_assoc($anggota_list)): ?>
              <tr><td><?= $a['nis'] ?></td><td><?= $a['nama_anggota'] ?></td><td><?= $a['kelas'] ?></td></tr>
              <?php endwhile; ?>
            </tbody>
          </table>
          <a href="print_anggota.php" target="_blank" class="btn-lap">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            Cetak Laporan Anggota
          </a>
        </div>

        <!-- Laporan Transaksi -->
        <div class="lap-card">
          <div class="lap-head">
            <div class="lap-ico lap-ico-blue">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 1l4 4-4 4"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><path d="M7 23l-4-4 4-4"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>
            </div>
            <div class="lap-title">Laporan Transaksi</div>
          </div>
          <p class="lap-desc">Seluruh riwayat transaksi peminjaman dan pengembalian buku beserta rekap statistik.</p>
          <div class="lap-stats">
            <div class="lap-stat"><div class="lap-num"><?= $jml_total ?></div><div class="lap-label">Total</div></div>
            <div class="lap-stat"><div class="lap-num orange"><?= $jml_pinjam ?></div><div class="lap-label">Dipinjam</div></div>
            <div class="lap-stat"><div class="lap-num green"><?= $jml_kembali ?></div><div class="lap-label">Dikembalikan</div></div>
          </div>
          <table class="table" style="margin-bottom:18px">
            <thead><tr><th>Anggota</th><th>Buku</th><th>Status</th></tr></thead>
            <tbody>
              <?php mysqli_data_seek($transaksi_list, 0); while($t=mysqli_fetch_assoc($transaksi_list)): ?>
              <tr>
                <td><?= $t['nama_anggota'] ?></td>
                <td><?= mb_strimwidth($t['judul_buku'],0,22,'...') ?></td>
                <td><span class="badge badge-<?= $t['status_transaksi']==='Peminjaman'?'orange':'green' ?>"><?= $t['status_transaksi'] ?></span></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
          <a href="print_transaksi.php" target="_blank" class="btn-lap btn-lap-blue">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            Cetak Laporan Transaksi
          </a>
        </div>

        <!-- Laporan Buku -->
        <div class="lap-card">
          <div class="lap-head">
            <div class="lap-ico lap-ico-green">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
            </div>
            <div class="lap-title">Laporan Buku</div>
          </div>
          <p class="lap-desc">Daftar seluruh koleksi buku perpustakaan beserta kategori, pengarang, dan status ketersediaan.</p>
          <div class="lap-stats">
            <div class="lap-stat"><div class="lap-num"><?= $jml_buku ?></div><div class="lap-label">Total Buku</div></div>
            <div class="lap-stat"><div class="lap-num green"><?= $jml_tersedia ?></div><div class="lap-label">Tersedia</div></div>
            <div class="lap-stat"><div class="lap-num orange"><?= $jml_dipinjam ?></div><div class="lap-label">Dipinjam</div></div>
          </div>
          <table class="table" style="margin-bottom:18px">
            <thead><tr><th>Judul</th><th>Kategori</th><th>Status</th></tr></thead>
            <tbody>
              <?php mysqli_data_seek($buku_list, 0); while($b=mysqli_fetch_assoc($buku_list)): ?>
              <tr>
                <td><?= mb_strimwidth($b['judul_buku'],0,22,'...') ?></td>
                <td><?= $b['nama_kategori'] ?? '-' ?></td>
                <td><span class="badge badge-<?= $b['stok']>0?'green':'orange' ?>"><?= $b['stok']>0?'Tersedia':'Dipinjam' ?></span></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
          <a href="print_buku.php" target="_blank" class="btn-lap btn-lap-green">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            Cetak Laporan Buku
          </a>
        </div>

        <!-- Laporan Denda -->
        <div class="lap-card">
          <div class="lap-head">
            <div class="lap-ico lap-ico-red">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
            </div>
            <div class="lap-title">Laporan Denda</div>
          </div>
          <p class="lap-desc">Rekap seluruh denda keterlambatan pengembalian buku beserta status pembayaran.</p>
          <div class="lap-stats">
            <div class="lap-stat"><div class="lap-num sm">Rp <?= number_format($jml_denda_total,0,',','.') ?></div><div class="lap-label">Total</div></div>
            <div class="lap-stat"><div class="lap-num red sm">Rp <?= number_format($jml_denda_belum,0,',','.') ?></div><div class="lap-label">Belum Lunas</div></div>
            <div class="lap-stat"><div class="lap-num green sm">Rp <?= number_format($jml_denda_lunas,0,',','.') ?></div><div class="lap-label">Lunas</div></div>
          </div>
          <table class="table" style="margin-bottom:18px">
            <thead><tr><th>Anggota</th><th>Buku</th><th>Denda</th><th>Status</th></tr></thead>
            <tbody>
              <?php mysqli_data_seek($denda_list, 0); while($d=mysqli_fetch_assoc($denda_list)): ?>
              <tr>
                <td><?= $d['nama_anggota'] ?></td>
                <td><?= mb_strimwidth($d['judul_buku'],0,16,'...') ?></td>
                <td>Rp <?= number_format($d['denda'],0,',','.') ?></td>
                <td><span class="badge badge-<?= $d['status_denda']==='lunas'?'green':'red' ?>"><?= $d['status_denda']==='lunas'?'Lunas':'Belum' ?></span></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
          <a href="print_denda.php" target="_blank" class="btn-lap btn-lap-red">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            Cetak Laporan Denda
          </a>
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