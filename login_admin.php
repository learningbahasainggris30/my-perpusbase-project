<?php
// login_admin.php
session_start();
require_once 'koneksi.php';

if (isset($_SESSION['admin_id'])) {
    header('Location: admin/dashboard.php'); exit;
}

$pesan = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password = MD5($_POST['password']);
    $sql = "SELECT * FROM pengguna WHERE username='$username' AND password='$password'";
    $hasil = mysqli_query($koneksi, $sql);
    if (mysqli_num_rows($hasil) === 1) {
        $data = mysqli_fetch_assoc($hasil);
        $_SESSION['admin_id']   = $data['id_pengguna'];
        $_SESSION['admin_nama'] = $data['nama_pengguna'];
        $_SESSION['admin_level']= $data['level'];
        $_SESSION['admin_foto'] = $row['foto'];
        header('Location: admin/dashboard.php'); exit;
    } else {
        $pesan = 'Username atau password salah!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Login Admin - Perpustakaan Digital</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body class="auth-bg center-content">
<div class="auth-card auth-card-sm">
  <!-- <div class="auth-logo">📚</div> -->
  <h2>Login Admin</h2>
  <p class="auth-sub">Masuk sebagai Admin / Petugas</p>
  <?php if ($pesan): ?>
    <div class="alert alert-error"><?= $pesan ?></div>
  <?php endif; ?>
  <form method="POST" autocomplete="off">
    <div class="form-group">
      <label>Username</label>
      <input type="text" name="username" required placeholder="Masukkan username">
    </div>
    <div class="form-group">
      <label>Password</label>
      <input type="password" name="password" required placeholder="Masukkan password">
    </div>
    <button type="submit" class="btn btn-primary btn-full">Login</button>
  </form>
  <div class="auth-footer">
    <a href="index.php">Kembali</a>
  </div>
</div>
</body>
</html>