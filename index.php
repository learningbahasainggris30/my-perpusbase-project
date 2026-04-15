<?php
// index.php - Homepage + Registrasi Siswa
require_once 'koneksi.php';

$pesan = '';
$tipe  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['daftar'])) {
    $nis      = mysqli_real_escape_string($koneksi, $_POST['nis']);
    $nama     = mysqli_real_escape_string($koneksi, $_POST['nama_anggota']);
    $email    = mysqli_real_escape_string($koneksi, $_POST['email']);
    $password = MD5($_POST['password']);
    $kelas    = mysqli_real_escape_string($koneksi, $_POST['kelas']);
    $foto     = null;

    // Cek NIS sudah ada
    $cek = mysqli_query($koneksi, "SELECT id_anggota FROM anggota WHERE nis='$nis'");
    if (mysqli_num_rows($cek) > 0) {
        $pesan = 'NIS sudah terdaftar!';
        $tipe  = 'error';
    } else {
        if (!empty($_FILES['foto']['name'])) {
            $foto = mysqli_real_escape_string($koneksi, file_get_contents($_FILES['foto']['tmp_name']));
            $sql  = "INSERT INTO anggota (nis,nama_anggota,email,password,kelas,foto) VALUES ('$nis','$nama','$email','$password','$kelas','$foto')";
        } else {
            $sql = "INSERT INTO anggota (nis,nama_anggota,email,password,kelas) VALUES ('$nis','$nama','$email','$password','$kelas')";
        }
        if (mysqli_query($koneksi, $sql)) {
            $pesan = 'Registrasi berhasil! Silakan login.';
            $tipe  = 'success';
        } else {
            $pesan = 'Gagal mendaftar: ' . mysqli_error($koneksi);
            $tipe  = 'error';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Perpustakaan Digital</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body class="auth-bg">
<div class="hero-container">
  <div class="hero-left">
    <div class="hero-brand">
      <!-- <span class="hero-icon">📚</span> -->
      <h1>Perpustakaan<br><span>Digital</span></h1>
      <p>Jelajahi ribuan cerita dan ilmu dalam genggamanmu. Silakan login menggunakan akun siswa untuk meminjam koleksi buku favoritmu sekarang!</p>
    </div>
    <div class="hero-links">
      <a href="login_admin.php" class="btn btn-outline-white">Login Admin</a>
      <a href="login_siswa.php" class="btn btn-white">Login Siswa</a>
    </div>
  </div>
  <div class="hero-right">
    <div class="auth-card">
      <h2>Daftar Akun Siswa</h2>
      <p class="auth-sub">Isi data diri kamu untuk mendaftar</p>
      <?php if ($pesan): ?>
        <div class="alert alert-<?= $tipe ?>"><?= $pesan ?></div>
      <?php endif; ?>
      <form method="POST" enctype="multipart/form-data" autocomplete="off">
        <div class="form-row">
          <div class="form-group">
            <label>NIS</label>
            <input type="text" name="nis" required placeholder="Masukkan NIS">
          </div>
          <div class="form-group">
            <label>Kelas</label>
            <input type="text" name="kelas" required placeholder="Contoh: XII PPLG">
          </div>
        </div>
        <div class="form-group">
          <label>Nama Lengkap</label>
          <input type="text" name="nama_anggota" required placeholder="Nama lengkap">
        </div>
        <div class="form-group">
          <label>Email</label>
          <input type="email" name="email" placeholder="email@contoh.com">
        </div>
        <div class="form-group">
          <label>Password</label>
          <input type="password" name="password" required placeholder="Buat password">
        </div>
        <!-- <div class="form-group">
          <label>Foto (opsional)</label>
          <input type="file" name="foto" accept="image/*">
        </div> -->
        <button type="submit" name="daftar" class="btn btn-primary btn-full">Daftar Sekarang</button>
        <div class="auth-footer">
              <a href="landing.php">Keluar</a>
        </div>
      </form>
    </div>
  </div>
</div>
</body>
</html>