<?php
// login_siswa.php
session_start();
require_once 'koneksi.php';

if (isset($_SESSION['siswa_id'])) {
    header('Location: siswa/dashboard.php'); exit;
}

$pesan = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nis      = mysqli_real_escape_string($koneksi, $_POST['nis']);
    $password = MD5($_POST['password']);
    $sql = "SELECT * FROM anggota WHERE nis='$nis' AND password='$password'";
    $hasil = mysqli_query($koneksi, $sql);
    if (mysqli_num_rows($hasil) === 1) {
        $data = mysqli_fetch_assoc($hasil);
        $_SESSION['siswa_id']   = $data['id_anggota'];
        $_SESSION['siswa_nama'] = $data['nama_anggota'];
        $_SESSION['siswa_nis']  = $data['nis'];
        $_SESSION['siswa_foto'] = $data['foto']; // Simpan foto ke session
        header('Location: siswa/dashboard.php'); exit;
    } else {
        $pesan = 'NIS atau password salah!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Login Siswa - Perpustakaan Digital</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body class="auth-bg center-content">
<div class="auth-card auth-card-sm">
  <!-- <div class="auth-logo">🎓</div> -->
  <h2>Login Siswa</h2>
  <p class="auth-sub">Masuk menggunakan NIS dan password</p>
  <?php if ($pesan): ?>
    <div class="alert alert-error"><?= $pesan ?></div>
  <?php endif; ?>
  <form method="POST" autocomplete="off">
    <div class="form-group">
      <label>NIS</label>
      <input type="text" name="nis" required placeholder="Masukkan NIS kamu">
    </div>
    <div class="form-group">
      <label>Password</label>
      <input type="password" name="password" required placeholder="Masukkan password">
    </div>
    <button type="submit" class="btn btn-primary btn-full">Login</button>
  </form>
  <div class="auth-footer">
    Belum punya akun? <a href="index.php">Daftar akun baru</a>
  </div>
</div>
</body>
</html>