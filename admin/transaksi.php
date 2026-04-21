<?php
// admin/transaksi.php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: ../login_admin.php'); exit; }
require_once '../koneksi.php';

$pesan = ''; $tipe = ''; $edit = null;

if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    // Kembalikan stok buku jika transaksi (Peminjaman) dihapus admin
    $tr = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT id_buku,status_transaksi FROM transaksi WHERE id_transaksi=$id"));
    if ($tr && $tr['status_transaksi']==='Peminjaman') {
        mysqli_query($koneksi,"UPDATE buku SET stok = stok + 1 WHERE id_buku={$tr['id_buku']}");
        $id_adm_tr = (int)$_SESSION['admin_id'];
        mysqli_query($koneksi,"INSERT INTO riwayat_stok (id_buku, jenis, jumlah, keterangan, id_admin)
            VALUES ({$tr['id_buku']}, 'masuk', 1, 'Stok kembali — transaksi dihapus admin', $id_adm_tr)");
    }
    mysqli_query($koneksi,"DELETE FROM transaksi WHERE id_transaksi=$id");
    $pesan = 'Transaksi dihapus.'; $tipe = 'success';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_anggota  = (int)$_POST['id_anggota'];
    $id_buku     = (int)$_POST['id_buku'];
    $tgl_pinjam  = $_POST['tgl_pinjam'];
    $tgl_kembali = !empty($_POST['tgl_kembali']) ? "'{$_POST['tgl_kembali']}'" : 'NULL';
    $status      = $_POST['status_transaksi'] === 'Pengembalian' ? 'Pengembalian' : 'Peminjaman';

    // Ambil setting denda
    $setting = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM pengaturan_denda LIMIT 1"));
    $maks_pinjam_hari = $setting ? (int)$setting['maks_pinjam_hari'] : 7;
    $denda_per_hari   = $setting ? (int)$setting['denda_per_hari']   : 1000;

    if (isset($_POST['id_transaksi']) && $_POST['id_transaksi'] != '') {
        $id = (int)$_POST['id_transaksi'];

        // Hitung denda jika diupdate jadi Pengembalian
        $denda = 0; $status_denda = 'lunas';
        if ($status === 'Pengembalian' && !empty($_POST['tgl_kembali'])) {
            $tr_lama = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT batas_kembali,tgl_pinjam FROM transaksi WHERE id_transaksi=$id"));
            $batas = $tr_lama['batas_kembali'] ?? date('Y-m-d', strtotime(date('Y-m-d', strtotime($tr_lama['tgl_pinjam'])) . " +$maks_pinjam_hari days"));
            $tgl_kembali_val = date('Y-m-d', strtotime($_POST['tgl_kembali']));
            $terlambat = (int)max(0, (strtotime($tgl_kembali_val) - strtotime($batas)) / 86400);
            $denda = $terlambat * $denda_per_hari;
            $status_denda = $denda > 0 ? 'belum' : 'lunas';
        }

        mysqli_query($koneksi,"UPDATE transaksi SET id_anggota=$id_anggota,id_buku=$id_buku,tgl_pinjam='$tgl_pinjam',tgl_kembali=$tgl_kembali,status_transaksi='$status',denda=$denda,status_denda='$status_denda' WHERE id_transaksi=$id");
        // Sesuaikan stok berdasarkan perubahan status transaksi
        $tr_lama2 = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT status_transaksi FROM transaksi WHERE id_transaksi=$id"));
        $id_adm_u = (int)$_SESSION['admin_id'];
        if ($status === 'Pengembalian') {
            mysqli_query($koneksi,"UPDATE buku SET stok = stok + 1 WHERE id_buku=$id_buku");
            mysqli_query($koneksi,"INSERT INTO riwayat_stok (id_buku, jenis, jumlah, keterangan, id_admin, id_transaksi)
                VALUES ($id_buku, 'masuk', 1, 'Pengembalian buku (edit admin)', $id_adm_u, $id)");
        }
        $pesan = 'Transaksi diupdate.'; $tipe = 'success';
    } else {
        $batas_kembali = date('Y-m-d', strtotime(date('Y-m-d', strtotime($tgl_pinjam)) . " +$maks_pinjam_hari days"));
        mysqli_query($koneksi,"INSERT INTO transaksi (id_anggota,id_buku,tgl_pinjam,batas_kembali,tgl_kembali,status_transaksi) VALUES ($id_anggota,$id_buku,'$tgl_pinjam','$batas_kembali',$tgl_kembali,'$status')");
        $id_tr_new = mysqli_insert_id($koneksi);
        $id_adm_n = (int)$_SESSION['admin_id'];
        if ($status === 'Peminjaman') {
            mysqli_query($koneksi,"UPDATE buku SET stok = stok - 1 WHERE id_buku=$id_buku AND stok > 0");
            mysqli_query($koneksi,"INSERT INTO riwayat_stok (id_buku, jenis, jumlah, keterangan, id_admin, id_transaksi)
                VALUES ($id_buku, 'keluar', 1, 'Peminjaman manual oleh admin', $id_adm_n, $id_tr_new)");
        }
        $pesan = 'Transaksi ditambahkan.'; $tipe = 'success';
    }
}

if (isset($_GET['edit'])) {
    $id   = (int)$_GET['edit'];
    $res  = mysqli_query($koneksi,"SELECT * FROM transaksi WHERE id_transaksi=$id");
    $edit = mysqli_fetch_assoc($res);
}

$transaksi_list = mysqli_query($koneksi,
  "SELECT t.*,a.nama_anggota,b.judul_buku FROM transaksi t
   JOIN anggota a ON t.id_anggota=a.id_anggota
   JOIN buku b ON t.id_buku=b.id_buku
   ORDER BY t.id_transaksi DESC");
$anggota_list = mysqli_query($koneksi,"SELECT id_anggota,nama_anggota FROM anggota ORDER BY nama_anggota");
$buku_list    = mysqli_query($koneksi,"SELECT id_buku,judul_buku FROM buku ORDER BY judul_buku");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Transaksi - Admin</title>
<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="../css/responsive-fix.css">
</head>
<body>
<div class="layout">
  <?php include 'sidebar.php'; ?>
  <div class="main-content">
    <?php include 'navbar.php'; ?>
    <div class="page-content">
      <div class="page-header"><h1>Kelola Transaksi</h1></div>
      <?php if ($pesan): ?><div class="alert alert-<?= $tipe ?>"><?= $pesan ?></div><?php endif; ?>
      <div class="card">
        <div class="card-header"><h3><?= $edit ? 'Edit Transaksi' : 'Tambah Transaksi' ?></h3></div>
        <div class="card-body">
          <form method="POST">
            <?php if ($edit): ?><input type="hidden" name="id_transaksi" value="<?= $edit['id_transaksi'] ?>"><?php endif; ?>
            <div class="form-row">
              <div class="form-group">
                <label>Anggota</label>
                <select name="id_anggota" required>
                  <option value="">-- Pilih Anggota --</option>
                  <?php while($a=mysqli_fetch_assoc($anggota_list)): ?>
                    <option value="<?= $a['id_anggota'] ?>" <?= ($edit && $edit['id_anggota']==$a['id_anggota'])?'selected':'' ?>><?= $a['nama_anggota'] ?></option>
                  <?php endwhile; ?>
                </select>
              </div>
              <div class="form-group">
                <label>Buku</label>
                <select name="id_buku" required>
                  <option value="">-- Pilih Buku --</option>
                  <?php while($b=mysqli_fetch_assoc($buku_list)): ?>
                    <option value="<?= $b['id_buku'] ?>" <?= ($edit && $edit['id_buku']==$b['id_buku'])?'selected':'' ?>><?= $b['judul_buku'] ?></option>
                  <?php endwhile; ?>
                </select>
              </div>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label>Tanggal Pinjam</label>
                <input type="datetime-local" name="tgl_pinjam" value="<?= $edit ? date('Y-m-dTH:i', strtotime($edit['tgl_pinjam'])) : date('Y-m-dTH:i') ?>">
              </div>
              <div class="form-group">
                <label>Tanggal Kembali</label>
                <input type="datetime-local" name="tgl_kembali" value="<?= ($edit && $edit['tgl_kembali']) ? date('Y-m-dTH:i', strtotime($edit['tgl_kembali'])) : '' ?>">
              </div>
              <div class="form-group">
                <label>Status</label>
                <select name="status_transaksi">
                  <option value="Peminjaman" <?= (!$edit || $edit['status_transaksi']==='Peminjaman')?'selected':'' ?>>Peminjaman</option>
                  <option value="Pengembalian" <?= ($edit && $edit['status_transaksi']==='Pengembalian')?'selected':'' ?>>Pengembalian</option>
                </select>
              </div>
            </div>
            <div class="form-actions">
              <button type="submit" class="btn btn-primary"><?= $edit ? 'Update' : 'Tambah' ?></button>
              <?php if ($edit): ?><a href="transaksi.php" class="btn btn-secondary">Batal</a><?php endif; ?>
            </div>
          </form>
        </div>
      </div>
      <div class="card mt-24">
        <div class="card-header"><h3>Semua Transaksi</h3></div>
        <div class="card-body">
          <table class="table" style="table-layout:fixed;">
            <colgroup>
              <col style="width:40px">
              <col style="width:18%">
              <col style="width:22%">
              <col style="width:120px">
              <col style="width:120px">
              <col style="width:110px">
              <col style="width:130px">
            </colgroup>
            <thead><tr><th>No</th><th>Anggota</th><th>Buku</th><th>Tgl Pinjam</th><th>Tgl Kembali</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
              <?php $no=1; while($t=mysqli_fetch_assoc($transaksi_list)): ?>
              <tr>
                <td><?= $no++ ?></td>
                <td title="<?= htmlspecialchars($t['nama_anggota']) ?>"><span class="text-truncate"><?= htmlspecialchars($t['nama_anggota']) ?></span></td>
                <td title="<?= htmlspecialchars($t['judul_buku']) ?>"><span class="text-truncate"><?= htmlspecialchars($t['judul_buku']) ?></span></td>
                <td style="white-space:nowrap;"><?= $t['tgl_pinjam'] ? date('d/m/Y H:i', strtotime($t['tgl_pinjam'])) : '-' ?></td>
                <td style="white-space:nowrap;"><?= $t['tgl_kembali'] ? date('d/m/Y H:i', strtotime($t['tgl_kembali'])) : '-' ?></td>
                <td><span class="badge badge-<?= $t['status_transaksi']==='Peminjaman'?'orange':'green' ?>"><?= $t['status_transaksi'] ?></span></td>
                <td>
                  <div style="display:flex;gap:6px;flex-wrap:nowrap;">
                    <a href="?edit=<?= $t['id_transaksi'] ?>" class="btn btn-sm btn-warning">Edit</a>
                    <a href="?hapus=<?= $t['id_transaksi'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus transaksi?')">Hapus</a>
                  </div>
                </td>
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