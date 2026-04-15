<?php
// admin/kelola_anggota.php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: ../login_admin.php'); exit; }
require_once '../koneksi.php';

$pesan = ''; $tipe = ''; $edit = null;

if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    mysqli_query($koneksi,"DELETE FROM anggota WHERE id_anggota=$id");
    $pesan = 'Anggota berhasil dihapus.'; $tipe = 'success';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nis    = mysqli_real_escape_string($koneksi, $_POST['nis']);
    $nama   = mysqli_real_escape_string($koneksi, $_POST['nama_anggota']);
    $email  = mysqli_real_escape_string($koneksi, $_POST['email']);
    $kelas  = mysqli_real_escape_string($koneksi, $_POST['kelas']);

    if (isset($_POST['id_anggota']) && $_POST['id_anggota'] != '') {
        $id = (int)$_POST['id_anggota'];
        if (!empty($_POST['password'])) {
            $pass = MD5($_POST['password']);
            mysqli_query($koneksi,"UPDATE anggota SET nis='$nis',nama_anggota='$nama',email='$email',kelas='$kelas',password='$pass' WHERE id_anggota=$id");
        } else {
            mysqli_query($koneksi,"UPDATE anggota SET nis='$nis',nama_anggota='$nama',email='$email',kelas='$kelas' WHERE id_anggota=$id");
        }
        $pesan = 'Anggota berhasil diupdate.'; $tipe = 'success';
    } else {
        $pass = MD5($_POST['password']);
        mysqli_query($koneksi,"INSERT INTO anggota (nis,nama_anggota,email,password,kelas) VALUES ('$nis','$nama','$email','$pass','$kelas')");
        $pesan = 'Anggota berhasil ditambahkan.'; $tipe = 'success';
    }
}

if (isset($_GET['edit'])) {
    $id   = (int)$_GET['edit'];
    $res  = mysqli_query($koneksi,"SELECT * FROM anggota WHERE id_anggota=$id");
    $edit = mysqli_fetch_assoc($res);
}

$anggota_list = mysqli_query($koneksi,"SELECT * FROM anggota ORDER BY id_anggota DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Kelola Anggota - Admin</title>
<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="../css/responsive-fix.css">
</head>
<body>
<div class="layout">
  <?php include 'sidebar.php'; ?>
  <div class="main-content">
    <?php include 'navbar.php'; ?>
    <div class="page-content">
      <div class="page-header"><h1>Kelola Anggota</h1></div>
      <?php if ($pesan): ?><div class="alert alert-<?= $tipe ?>"><?= $pesan ?></div><?php endif; ?>
      <div class="card">
        <div class="card-header"><h3><?= $edit ? 'Edit Anggota' : 'Tambah Anggota' ?></h3></div>
        <div class="card-body">
          <form method="POST">
            <?php if ($edit): ?><input type="hidden" name="id_anggota" value="<?= $edit['id_anggota'] ?>"><?php endif; ?>
            <div class="form-row">
              <div class="form-group">
                <label>NIS</label>
                <input type="text" name="nis" required value="<?= $edit['nis'] ?? '' ?>">
              </div>
              <div class="form-group">
                <label>Nama Anggota</label>
                <input type="text" name="nama_anggota" required value="<?= $edit['nama_anggota'] ?? '' ?>">
              </div>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" value="<?= $edit['email'] ?? '' ?>">
              </div>
              <div class="form-group">
                <label>Kelas</label>
                <input type="text" name="kelas" value="<?= $edit['kelas'] ?? '' ?>">
              </div>
            </div>
            <div class="form-group">
              <label>Password <?= $edit ? '(kosongkan jika tidak diubah)' : '' ?></label>
              <input type="password" name="password" <?= !$edit ? 'required' : '' ?> placeholder="Password baru">
            </div>
            <div class="form-actions">
              <button type="submit" class="btn btn-primary"><?= $edit ? 'Update' : 'Tambah' ?></button>
              <?php if ($edit): ?><a href="kelola_anggota.php" class="btn btn-secondary">Batal</a><?php endif; ?>
            </div>
          </form>
        </div>
      </div>
      <div class="card mt-24">
        <div class="card-header"><h3>Daftar Anggota</h3></div>
        <div class="card-body">
          <table class="table">
            <thead><tr><th>No</th><th>NIS</th><th>Nama</th><th>Email</th><th>Kelas</th><th>Aksi</th></tr></thead>
            <tbody>
              <?php $no=1; while($a=mysqli_fetch_assoc($anggota_list)): ?>
              <tr>
                <td><?= $no++ ?></td>
                <td><?= $a['nis'] ?></td>
                <td><?= $a['nama_anggota'] ?></td>
                <td><?= $a['email'] ?></td>
                <td><?= $a['kelas'] ?></td>
                <td class="action-btns">
                  <a href="?edit=<?= $a['id_anggota'] ?>" class="btn btn-sm btn-warning">Edit</a>
                  <a href="?hapus=<?= $a['id_anggota'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus anggota ini?')">Hapus</a>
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