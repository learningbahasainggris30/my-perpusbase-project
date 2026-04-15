<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: ../login_admin.php'); exit; }
require_once '../koneksi.php';

$pesan = ''; $tipe = '';

// Konfirmasi lunas
if (isset($_GET['lunas'])) {
    $id = (int)$_GET['lunas'];
    mysqli_query($koneksi, "UPDATE transaksi SET status_denda='lunas' WHERE id_transaksi=$id");
    $pesan = 'Denda telah dikonfirmasi lunas.'; $tipe = 'success';
}

// Update pengaturan denda
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $per_hari = (int)$_POST['denda_per_hari'];
    $maks     = (int)$_POST['maks_pinjam_hari'];
    $cek = mysqli_fetch_row(mysqli_query($koneksi,"SELECT COUNT(*) FROM pengaturan_denda"));
    if ($cek[0] > 0) {
        mysqli_query($koneksi,"UPDATE pengaturan_denda SET denda_per_hari=$per_hari,maks_pinjam_hari=$maks WHERE id=1");
    } else {
        mysqli_query($koneksi,"INSERT INTO pengaturan_denda (denda_per_hari,maks_pinjam_hari) VALUES ($per_hari,$maks)");
    }
    $pesan = 'Pengaturan denda disimpan.'; $tipe = 'success';
}

$setting = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT * FROM pengaturan_denda LIMIT 1"));

$total_belum  = mysqli_fetch_row(mysqli_query($koneksi,"SELECT COALESCE(SUM(denda),0) FROM transaksi WHERE status_denda='belum' AND denda>0"))[0];
$total_lunas  = mysqli_fetch_row(mysqli_query($koneksi,"SELECT COALESCE(SUM(denda),0) FROM transaksi WHERE status_denda='lunas' AND denda>0"))[0];

$denda_list = mysqli_query($koneksi,
  "SELECT t.*,a.nama_anggota,a.kelas,b.judul_buku FROM transaksi t
   JOIN anggota a ON t.id_anggota=a.id_anggota
   JOIN buku b ON t.id_buku=b.id_buku
   WHERE t.denda>0
   ORDER BY t.status_denda ASC, t.id_transaksi DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Kas Denda - Admin</title>
<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="../css/responsive-fix.css">
</head>
<body>
<div class="layout">
  <?php include 'sidebar.php'; ?>
  <div class="main-content">
    <?php include 'navbar.php'; ?>
    <div class="page-content">
      <div class="page-header"><h1>Kas Denda</h1></div>
      <?php if ($pesan): ?><div class="alert alert-<?= $tipe ?>"><?= $pesan ?></div><?php endif; ?>

      <!-- Ringkasan -->
      <div class="stats-grid-4" style="grid-template-columns:repeat(2,1fr);max-width:500px">
        <div class="stat-card-v2">
          <div class="stat-v2-info">
            <div class="stat-v2-label">Belum Lunas</div>
            <div class="stat-v2-num" style="font-size:18px;color:#ef4444">Rp <?= number_format($total_belum,0,',','.') ?></div>
          </div>
          <div class="stat-v2-icon stat-icon-red">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
          </div>
        </div>
        <div class="stat-card-v2">
          <div class="stat-v2-info">
            <div class="stat-v2-label">Sudah Lunas</div>
            <div class="stat-v2-num" style="font-size:18px;color:#16a34a">Rp <?= number_format($total_lunas,0,',','.') ?></div>
          </div>
          <div class="stat-v2-icon stat-icon-green">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
          </div>
        </div>
      </div>

      <!-- Pengaturan Denda -->
      <div class="card mt-24">
        <div class="card-header"><h3>Pengaturan Denda</h3></div>
        <div class="card-body">
          <form method="POST">
            <div class="form-row">
              <div class="form-group">
                <label>Denda per Hari (Rp)</label>
                <input type="number" name="denda_per_hari" value="<?= $setting['denda_per_hari'] ?? 1000 ?>" min="0" required>
              </div>
              <div class="form-group">
                <label>Maks Hari Pinjam</label>
                <input type="number" name="maks_pinjam_hari" value="<?= $setting['maks_pinjam_hari'] ?? 7 ?>" min="1" required>
              </div>
            </div>
            <div class="form-actions">
              <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
            </div>
          </form>
        </div>
      </div>

      <!-- Tabel Denda -->
      <div class="card mt-24">
        <div class="card-header"><h3>Daftar Denda Anggota</h3></div>
        <div class="card-body">
          <?php if (mysqli_num_rows($denda_list) == 0): ?>
            <div class="empty-state"><p>Belum ada denda tercatat.</p></div>
          <?php else: ?>
          <table class="table">
            <thead>
              <tr><th>No</th><th>Anggota</th><th>Kelas</th><th>Buku</th><th>Batas Kembali</th><th>Tgl Kembali</th><th>Denda</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
              <?php $no=1; while($d=mysqli_fetch_assoc($denda_list)): ?>
              <tr>
                <td><?= $no++ ?></td>
                <td><?= htmlspecialchars($d['nama_anggota']) ?></td>
                <td><?= htmlspecialchars($d['kelas']) ?></td>
                <td><?= htmlspecialchars($d['judul_buku']) ?></td>
                <td><?= $d['batas_kembali'] ? date('d/m/Y', strtotime($d['batas_kembali'])) : '-' ?></td>
                <td><?= $d['tgl_kembali'] ? date('d/m/Y', strtotime($d['tgl_kembali'])) : '-' ?></td>
                <td><strong>Rp <?= number_format($d['denda'],0,',','.') ?></strong></td>
                <td>
                  <span class="badge badge-<?= $d['status_denda']==='lunas'?'green':'red' ?>">
                    <?= $d['status_denda']==='lunas'?'Lunas':'Belum Lunas' ?>
                  </span>
                </td>
                <td>
                  <?php if ($d['status_denda'] === 'belum'): ?>
                    <a href="?lunas=<?= $d['id_transaksi'] ?>" class="btn btn-sm btn-primary"
                       onclick="return confirm('Konfirmasi denda lunas?')">Lunas</a>
                  <?php else: ?>
                    <span style="color:#aaa;font-size:13px">—</span>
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