<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: ../login_admin.php'); exit; }
require_once '../koneksi.php';

$denda_list = mysqli_query($koneksi,
  "SELECT t.*, a.nama_anggota, a.nis, a.kelas, b.judul_buku FROM transaksi t
   JOIN anggota a ON t.id_anggota=a.id_anggota
   JOIN buku b ON t.id_buku=b.id_buku
   WHERE t.denda > 0
   ORDER BY t.status_denda ASC, t.id_transaksi DESC");
$jml_kasus   = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(*) FROM transaksi WHERE denda>0"))[0];
$total_belum = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COALESCE(SUM(denda),0) FROM transaksi WHERE status_denda='belum' AND denda>0"))[0];
$total_lunas = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COALESCE(SUM(denda),0) FROM transaksi WHERE status_denda='lunas' AND denda>0"))[0];
$total_semua = $total_belum + $total_lunas;
$tgl = date('l, j F Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Denda Perpustakaan</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: Arial, sans-serif; font-size: 12px; color: #1e293b; background: #fff; padding: 24px; }
  .header { text-align: center; margin-bottom: 16px; }
  .header h2 { font-size: 20px; font-weight: 700; margin-bottom: 4px; }
  .header p { font-size: 12px; color: #555; }
  .stats { display: flex; gap: 12px; margin-bottom: 16px; }
  .stat-box { flex: 1; border: 1px solid #d1d5db; border-radius: 8px; padding: 10px 14px; text-align: center; }
  .stat-box .num { font-size: 18px; font-weight: 800; color: #1a3a6b; }
  .stat-box .num.red   { color: #ef4444; }
  .stat-box .num.green { color: #16a34a; }
  .stat-box .lbl { font-size: 11px; color: #6b7280; margin-top: 2px; }
  table { width: 100%; border-collapse: collapse; }
  thead tr { background: #1a3a6b; color: white; }
  th { padding: 8px 10px; text-align: left; font-size: 12px; border: 1px solid #1a3a6b; }
  td { border: 1px solid #d1d5db; padding: 7px 10px; font-size: 12px; }
  tr:nth-child(even) td { background: #eff6ff; }
  .badge { display:inline-block; padding:2px 8px; border-radius:20px; font-size:11px; font-weight:600; }
  .badge-green { color: #16a34a; }
  .badge-red   { color: #ef4444; }
  .total-row td { font-weight: 700; background: #f1f5f9 !important; }
  .footer { margin-top: 14px; font-size: 11px; color: #555; }
  .ttd-wrap { display: flex; justify-content: flex-end; margin-top: 40px; }
  .ttd-box  { text-align: center; width: 200px; font-size: 12px; }
  .ttd-line { border-top: 1px solid #111; margin-top: 50px; padding-top: 4px; }
  @media print {
    body { padding: 0; }
    @page { margin: 1cm; }
  }
</style>
</head>
<body>
<div class="header">
  <h2>Laporan Denda Keterlambatan Pengembalian Buku</h2>
  <p>Dicetak: <?= $tgl ?></p>
</div>
<div class="stats">
  <div class="stat-box"><div class="num"><?= $jml_kasus ?></div><div class="lbl">Total Kasus</div></div>
  <div class="stat-box"><div class="num">Rp <?= number_format($total_semua,0,',','.') ?></div><div class="lbl">Total Denda</div></div>
  <div class="stat-box"><div class="num red">Rp <?= number_format($total_belum,0,',','.') ?></div><div class="lbl">Belum Lunas</div></div>
  <div class="stat-box"><div class="num green">Rp <?= number_format($total_lunas,0,',','.') ?></div><div class="lbl">Sudah Lunas</div></div>
</div>
<table>
  <thead>
    <tr>
      <th>No</th>
      <th>NIS</th>
      <th>Nama Anggota</th>
      <th>Kelas</th>
      <th>Judul Buku</th>
      <th>Tgl Pinjam</th>
      <th>Batas Kembali</th>
      <th>Tgl Kembali</th>
      <th>Denda</th>
      <th>Status</th>
    </tr>
  </thead>
  <tbody>
    <?php $no=1; $grand=0; while($d=mysqli_fetch_assoc($denda_list)): $grand+=$d['denda']; ?>
    <tr>
      <td><?= $no++ ?></td>
      <td><?= htmlspecialchars($d['nis']) ?></td>
      <td><?= htmlspecialchars($d['nama_anggota']) ?></td>
      <td><?= htmlspecialchars($d['kelas']) ?></td>
      <td><?= htmlspecialchars($d['judul_buku']) ?></td>
      <td><?= date('d/m/Y', strtotime($d['tgl_pinjam'])) ?></td>
      <td><?= $d['batas_kembali'] ? date('d/m/Y', strtotime($d['batas_kembali'])) : '-' ?></td>
      <td><?= $d['tgl_kembali']   ? date('d/m/Y', strtotime($d['tgl_kembali']))   : '-' ?></td>
      <td><strong>Rp <?= number_format($d['denda'],0,',','.') ?></strong></td>
      <td><span class="badge badge-<?= $d['status_denda']==='lunas'?'green':'red' ?>"><?= $d['status_denda']==='lunas'?'Lunas':'Belum Lunas' ?></span></td>
    </tr>
    <?php endwhile; ?>
    <tr class="total-row">
      <td colspan="8" style="text-align:right">TOTAL DENDA</td>
      <td>Rp <?= number_format($grand,0,',','.') ?></td>
      <td></td>
    </tr>
  </tbody>
</table>
<div class="footer">Total: <?= $jml_kasus ?> kasus denda</div>

<div class="ttd-wrap">
  <div class="ttd-box">
    <div><?= date('d F Y') ?></div>
    <div>Petugas Perpustakaan,</div>
    <div class="ttd-line">( ........................... )</div>
  </div>
</div>

<script>window.onload = function(){ window.print(); }</script>
</body>
</html>