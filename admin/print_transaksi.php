<?php
// admin/print_transaksi.php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: ../login_admin.php'); exit; }
require_once '../koneksi.php';

$transaksi_list = mysqli_query($koneksi,
  "SELECT t.*, a.nama_anggota, b.judul_buku FROM transaksi t
   JOIN anggota a ON t.id_anggota=a.id_anggota
   JOIN buku b ON t.id_buku=b.id_buku
   ORDER BY t.id_transaksi DESC");
$jml_total   = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(*) FROM transaksi"))[0];
$jml_pinjam  = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(*) FROM transaksi WHERE status_transaksi='Peminjaman'"))[0];
$jml_kembali = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(*) FROM transaksi WHERE status_transaksi='Pengembalian'"))[0];
$tgl = date('l, j F Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Pengguna (Transaksi) Perpustakaan</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: Arial, sans-serif; font-size: 12px; color: #1e293b; background: #fff; padding: 24px; }
  .header { text-align: center; margin-bottom: 16px; }
  .header h2 { font-size: 20px; font-weight: 700; margin-bottom: 4px; }
  .header p { font-size: 12px; color: #555; }
  .stats { display: flex; gap: 12px; margin-bottom: 16px; }
  .stat-box { flex: 1; border: 1px solid #d1d5db; border-radius: 8px; padding: 10px 14px; text-align: center; }
  .stat-box .num { font-size: 22px; font-weight: 800; color: #1a3a6b; }
  .stat-box .num.orange { color: #ea580c; }
  .stat-box .num.green  { color: #16a34a; }
  .stat-box .lbl { font-size: 11px; color: #6b7280; margin-top: 2px; }
  table { width: 100%; border-collapse: collapse; }
  thead tr { background: #1a3a6b; color: white; }
  th { padding: 8px 10px; text-align: left; font-size: 12px; border: 1px solid #1a3a6b; }
  td { border: 1px solid #d1d5db; padding: 7px 10px; font-size: 12px; }
  tr:nth-child(even) td { background: #eff6ff; }
  .badge { display:inline-block; padding:2px 8px; border-radius:20px; font-size:11px; font-weight:600; }
  .badge-orange { color:#ea580c; }
  .badge-green  { color:#16a34a; }
  .footer { margin-top: 14px; font-size: 11px; color: #555; }
  @media print {
    body { padding: 0; }
    @page { margin: 1cm; }
  }
</style>
</head>
<body>
<div class="header">
  <h2>Laporan Pengguna Perpustakaan</h2>
  <p>Dicetak: <?= $tgl ?></p>
</div>
<div class="stats">
  <div class="stat-box"><div class="num"><?= $jml_total ?></div><div class="lbl">Total Transaksi</div></div>
  <div class="stat-box"><div class="num orange"><?= $jml_pinjam ?></div><div class="lbl">Sedang Dipinjam</div></div>
  <div class="stat-box"><div class="num green"><?= $jml_kembali ?></div><div class="lbl">Sudah Dikembalikan</div></div>
</div>
<table>
  <thead>
    <tr><th>No</th><th>Nama Anggota</th><th>Judul Buku</th><th>Tgl Pinjam</th><th>Rencana Kembali</th><th>Aktual Kembali</th><th>Status</th></tr>
  </thead>
  <tbody>
    <?php $no=1; while($t=mysqli_fetch_assoc($transaksi_list)): ?>
    <tr>
      <td><?= $no++ ?></td>
      <td><?= $t['nama_anggota'] ?></td>
      <td><?= $t['judul_buku'] ?></td>
      <td><?= $t['tgl_pinjam'] ? date('d/m/Y', strtotime($t['tgl_pinjam'])) : '-' ?></td>
      <td>-</td>
      <td><?= $t['tgl_kembali'] ? date('d/m/Y', strtotime($t['tgl_kembali'])) : '-' ?></td>
      <td><span class="badge badge-<?= $t['status_transaksi']==='Peminjaman'?'orange':'green' ?>"><?= $t['status_transaksi'] ?></span></td>
    </tr>
    <?php endwhile; ?>
  </tbody>
</table>
<div class="footer">Total: <?= $jml_total ?> transaksi</div>
<script>window.onload = function(){ window.print(); }</script>
</body>
</html>