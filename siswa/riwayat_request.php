<?php
session_start();
if (!isset($_SESSION['siswa_id'])) { header('Location: ../login_siswa.php'); exit; }
require_once '../koneksi.php';

$id_siswa = (int)$_SESSION['siswa_id'];

// Batalkan request
if (isset($_GET['batal'])) {
    $id_req = (int)$_GET['batal'];
    mysqli_query($koneksi,
      "DELETE FROM peminjaman_request
       WHERE id_request=$id_req AND id_anggota=$id_siswa AND status='menunggu'");
    header('Location: riwayat_request.php?msg=batal');
    exit;
}

$pesan = '';
if (isset($_GET['msg']) && $_GET['msg'] === 'batal') {
    $pesan = 'Permintaan peminjaman berhasil dibatalkan.';
}

$req_list = mysqli_query($koneksi,
  "SELECT pr.*, b.judul_buku, b.pengarang FROM peminjaman_request pr
   JOIN buku b ON pr.id_buku=b.id_buku
   WHERE pr.id_anggota=$id_siswa
   ORDER BY pr.tgl_request DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Status Peminjaman</title>
<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="../css/responsive-fix.css">
<style>
.status-badge {
  display:inline-flex; align-items:center; gap:5px;
  padding:4px 12px; border-radius:20px; font-size:13px; font-weight:600;
}
.status-menunggu  { background:#fef3c7; color:#d97706; }
.status-disetujui { background:#dcfce7; color:#16a34a; }
.status-ditolak   { background:#fee2e2; color:#ef4444; }
.alasan-box { background:#fee2e2; border-left:3px solid #ef4444; padding:8px 12px; border-radius:6px; font-size:13px; color:#991b1b; margin-top:8px; }
.info-box   { background:#eff6ff; border-left:3px solid #3b82f6; padding:8px 12px; border-radius:6px; font-size:13px; color:#1d4ed8; margin-top:8px; }
</style>
</head>
<body>
<div class="layout">
  <?php include 'sidebar_siswa.php'; ?>
  <div class="main-content">
    <?php include 'navbar_siswa.php'; ?>
    <div class="page-content">
      <div class="page-header"><h1>Status Peminjaman</h1></div>

      <?php if ($pesan): ?>
        <div class="alert alert-success"><?= $pesan ?></div>
      <?php endif; ?>

      <div class="card">
        <div class="card-header"><h3>Riwayat Permintaan Pinjam</h3></div>
        <div class="card-body">
          <?php if (mysqli_num_rows($req_list) == 0): ?>
            <div class="empty-state">
              <span>📭</span>
              <p>Belum ada permintaan peminjaman.</p>
              <a href="peminjaman.php" class="btn btn-primary">Lihat Katalog</a>
            </div>
          <?php else: ?>
          <table class="table" style="table-layout:fixed;">
            <colgroup>
              <col style="width:36px">
              <col style="width:22%">
              <col style="width:14%">
              <col style="width:115px">
              <col style="width:110px">
              <col style="width:22%">
              <col style="width:75px">
            </colgroup>
            <thead>
              <tr><th>No</th><th>Judul Buku</th><th>Pengarang</th><th>Tgl Request</th><th>Status</th><th>Keterangan</th><th>Aksi</th></tr>
            </thead>
            <tbody>
              <?php $no=1; while($r=mysqli_fetch_assoc($req_list)): ?>
              <tr>
                <td><?= $no++ ?></td>
                <td title="<?= htmlspecialchars($r['judul_buku']) ?>"><strong class="text-truncate"><?= htmlspecialchars($r['judul_buku']) ?></strong></td>
                <td title="<?= htmlspecialchars($r['pengarang']) ?>"><span class="text-truncate"><?= htmlspecialchars($r['pengarang']) ?></span></td>
                <td style="white-space:nowrap;"><?= date('d/m/Y H:i', strtotime($r['tgl_request'])) ?></td>
                <td>
                  <span class="status-badge status-<?= $r['status'] ?>">
                    <?php
                      $icon = ['menunggu'=>'⏳','disetujui'=>'✅','ditolak'=>'❌'];
                      echo $icon[$r['status']] . ' ' . ucfirst($r['status']);
                    ?>
                  </span>
                </td>
                <td>
                  <?php if ($r['status'] === 'ditolak' && $r['alasan_penolakan']): ?>
                    <div class="alasan-box" title="<?= htmlspecialchars($r['alasan_penolakan']) ?>" style="overflow:hidden;text-overflow:ellipsis;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;">💬 <?= htmlspecialchars($r['alasan_penolakan']) ?></div>
                  <?php elseif ($r['status'] === 'disetujui'): ?>
                    <div class="info-box" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">✅ Disetujui <?= date('d/m/Y', strtotime($r['tgl_diproses'])) ?>. Cek Kembalikan Buku.</div>
                  <?php elseif ($r['status'] === 'menunggu'): ?>
                    <span style="color:#aaa;font-size:13px">Menunggu admin...</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ($r['status'] === 'menunggu'): ?>
                    <a href="?batal=<?= $r['id_request'] ?>"
                       class="btn btn-sm btn-danger"
                       onclick="return confirm('Batalkan permintaan ini?')">Batalkan</a>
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