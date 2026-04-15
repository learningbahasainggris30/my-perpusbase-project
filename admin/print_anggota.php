<?php
// admin/print_anggota.php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: ../login_admin.php'); exit; }
require_once '../koneksi.php';

$anggota_list = mysqli_query($koneksi, "SELECT * FROM anggota ORDER BY nama_anggota");
$jml = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(*) FROM anggota"))[0];
$tgl = date('l, j F Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Anggota Perpustakaan</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: Arial, sans-serif; font-size: 12px; color: #1e293b; background: #fff; padding: 24px; }
  .header { text-align: center; margin-bottom: 16px; }
  .header h2 { font-size: 20px; font-weight: 700; margin-bottom: 4px; }
  .header p { font-size: 12px; color: #555; }
  table { width: 100%; border-collapse: collapse; margin-top: 14px; }
  thead tr { background: #1a3a6b; color: white; }
  th { padding: 8px 10px; text-align: left; font-size: 12px; border: 1px solid #1a3a6b; }
  td { border: 1px solid #d1d5db; padding: 7px 10px; font-size: 12px; }
  tr:nth-child(even) td { background: #eff6ff; }
  .footer { margin-top: 14px; font-size: 11px; color: #555; }
  @media print {
    body { padding: 0; }
    @page { margin: 1cm; }
  }
</style>
</head>
<body>
<div class="header">
  <h2>Laporan Anggota Perpustakaan</h2>
  <p>Dicetak: <?= $tgl ?></p>
</div>
<table>
  <thead>
    <tr><th>No</th><th>NIS</th><th>Nama Anggota</th><th>Kelas</th><th>No. Telp</th><th>Email</th></tr>
  </thead>
  <tbody>
    <?php $no=1; while($a=mysqli_fetch_assoc($anggota_list)): ?>
    <tr>
      <td><?= $no++ ?></td>
      <td><?= $a['nis'] ?></td>
      <td><?= $a['nama_anggota'] ?></td>
      <td><?= $a['kelas'] ?></td>
      <td>-</td>
      <td><?= $a['email'] ?></td>
    </tr>
    <?php endwhile; ?>
  </tbody>
</table>
<div class="footer">Total: <?= $jml ?> anggota terdaftar</div>
<script>window.onload = function(){ window.print(); }</script>
</body>
</html>