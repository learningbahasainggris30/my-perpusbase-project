<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: ../login_admin.php'); exit; }
require_once '../koneksi.php';

$buku_list    = mysqli_query($koneksi, "SELECT b.*, k.nama_kategori FROM buku b LEFT JOIN kategori k ON b.id_kategori=k.id_kategori ORDER BY b.judul_buku");
$jml_buku     = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(*) FROM buku"))[0];
$jml_tersedia = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(*) FROM buku WHERE stok > 0"))[0];
$jml_dipinjam = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(*) FROM buku WHERE stok = 0"))[0];
$tgl = date('l, j F Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Buku Perpustakaan</title>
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
  .badge-green  { color: #16a34a; }
  .badge-orange { color: #ea580c; }
  .footer { margin-top: 14px; font-size: 11px; color: #555; }
  @media print {
    body { padding: 0; }
    @page { margin: 1cm; }
  }
</style>
</head>
<body>
<div class="header">
  <h2>Laporan Koleksi Buku Perpustakaan</h2>
  <p>Dicetak: <?= $tgl ?></p>
</div>
<div class="stats">
  <div class="stat-box"><div class="num"><?= $jml_buku ?></div><div class="lbl">Total Buku</div></div>
  <div class="stat-box"><div class="num green"><?= $jml_tersedia ?></div><div class="lbl">Tersedia</div></div>
  <div class="stat-box"><div class="num orange"><?= $jml_dipinjam ?></div><div class="lbl">Sedang Dipinjam</div></div>
</div>
<table>
  <thead>
    <tr><th>No</th><th>Judul Buku</th><th>Pengarang</th><th>Penerbit</th><th>Tahun</th><th>Kategori</th><th>Status</th></tr>
  </thead>
  <tbody>
    <?php $no=1; while($b=mysqli_fetch_assoc($buku_list)): ?>
    <tr>
      <td><?= $no++ ?></td>
      <td><?= htmlspecialchars($b['judul_buku']) ?></td>
      <td><?= htmlspecialchars($b['pengarang']) ?></td>
      <td><?= htmlspecialchars($b['penerbit']) ?></td>
      <td><?= $b['tahun_terbit'] ?></td>
      <td><?= htmlspecialchars($b['nama_kategori'] ?? '-') ?></td>
      <td>
          <?php $sk=(int)$b['stok']; ?>
          <?php if($sk==0): ?><span class="badge badge-orange">Habis (0)</span>
          <?php elseif($sk<=2): ?><span class="badge" style="color:#a16207;">Menipis (<?=$sk?>)</span>
          <?php else: ?><span class="badge badge-green">Tersedia (<?=$sk?>)</span>
          <?php endif; ?>
        </td>
    </tr>
    <?php endwhile; ?>
  </tbody>
</table>
<div class="footer">Total: <?= $jml_buku ?> buku &nbsp;|&nbsp; Tersedia: <?= $jml_tersedia ?> &nbsp;|&nbsp; Dipinjam: <?= $jml_dipinjam ?></div>
<script>window.onload = function(){ window.print(); }</script>
</body>
</html>