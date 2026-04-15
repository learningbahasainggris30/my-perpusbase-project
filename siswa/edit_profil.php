<?php
session_start();
if (!isset($_SESSION['siswa_id'])) { header('Location: ../login_siswa.php'); exit; }
require_once '../koneksi.php';

$id = (int)$_SESSION['siswa_id'];
$pesan = ''; $tipe = '';
$siswa = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM anggota WHERE id_anggota=$id"));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // --- Hapus Foto ---
    if (isset($_POST['hapus_foto'])) {
        $foto_lama = $siswa['foto'];
        if ($foto_lama && file_exists('../' . $foto_lama)) {
            unlink('../' . $foto_lama);
        }
        mysqli_query($koneksi, "UPDATE anggota SET foto=NULL WHERE id_anggota=$id");
        $_SESSION['siswa_foto'] = null;
        $pesan = 'Foto berhasil dihapus.'; $tipe = 'success';
        $siswa = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM anggota WHERE id_anggota=$id"));

    // --- Simpan Profil ---
    } else {
        $nama  = mysqli_real_escape_string($koneksi, $_POST['nama_anggota']);
        $email = mysqli_real_escape_string($koneksi, $_POST['email']);
        $kelas = mysqli_real_escape_string($koneksi, $_POST['kelas']);
        $foto_path = $siswa['foto']; // default: foto lama

        // Jika ada upload foto baru
        if (!empty($_FILES['foto']['name']) && $_FILES['foto']['error'] === 0) {
            $ekstensi_ok = ['image/jpeg','image/png','image/gif','image/webp'];
            $tipe_file   = mime_content_type($_FILES['foto']['tmp_name']);

            if (!in_array($tipe_file, $ekstensi_ok)) {
                $pesan = 'Format file tidak didukung!'; $tipe = 'error';
            } elseif ($_FILES['foto']['size'] > 5 * 1024 * 1024) {
                $pesan = 'Ukuran file maksimal 5MB!'; $tipe = 'error';
            } else {
                // Hapus foto lama
                if ($foto_path && file_exists('../' . $foto_path)) {
                    unlink('../' . $foto_path);
                }

                // Nama file: nis_nama.ext
                $ext       = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
                $nis       = preg_replace('/\s+/', '', $siswa['nis']);
                $nama_file = $nis . '_' . preg_replace('/\s+/', '_', strtolower($nama)) . '.' . $ext;
                $folder    = '../siswa/foto_profil/';

                if (!is_dir($folder)) mkdir($folder, 0755, true);

                if (move_uploaded_file($_FILES['foto']['tmp_name'], $folder . $nama_file)) {
                    $foto_path = 'siswa/foto_profil/' . $nama_file;
                } else {
                    $pesan = 'Gagal menyimpan foto!'; $tipe = 'error';
                }
            }
        }

        if ($tipe !== 'error') {
            $foto_sql = $foto_path
                ? "foto='".mysqli_real_escape_string($koneksi,$foto_path)."'"
                : "foto=foto";
            mysqli_query($koneksi,
                "UPDATE anggota SET nama_anggota='$nama',email='$email',kelas='$kelas',$foto_sql
                 WHERE id_anggota=$id");
            $_SESSION['siswa_nama'] = $nama;
            $_SESSION['siswa_foto'] = $foto_path;
            $pesan = 'Profil berhasil diperbarui!'; $tipe = 'success';
            $siswa = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM anggota WHERE id_anggota=$id"));
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Edit Profil - Siswa</title>
<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="../css/responsive-fix.css">
<style>
  .profil-wrap{max-width:560px;margin:0 auto}
  .foto-section{background:#fff;border-radius:10px;border:1px solid #e5e7eb;padding:28px;text-align:center;margin-bottom:20px}
  .foto-section h3{font-size:14px;font-weight:600;text-align:left;margin-bottom:18px}
  .foto-preview{width:90px;height:90px;border-radius:50%;object-fit:cover;border:3px solid #e5e7eb;margin-bottom:14px;display:block;margin-left:auto;margin-right:auto}
  .foto-inisial{width:90px;height:90px;border-radius:50%;background:#1a3a6b;color:#fff;font-size:32px;font-weight:700;display:flex;align-items:center;justify-content:center;margin:0 auto 14px}
  .foto-btns{display:flex;flex-direction:column;align-items:center;gap:8px}
  .btn-upload{display:inline-flex;align-items:center;gap:6px;padding:8px 18px;background:#f1f5f9;border:1px solid #e2e8f0;border-radius:7px;font-size:13px;font-weight:600;cursor:pointer;color:#374151}
  .btn-upload:hover{background:#e2e8f0}
  .foto-info{font-size:11px;color:#9ca3af;margin-top:2px}
  .info-section{background:#fff;border-radius:10px;border:1px solid #e5e7eb;padding:28px}
  .info-section h3{font-size:14px;font-weight:600;margin-bottom:20px}
  .btn-simpan{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:12px;background:#2563eb;color:#fff;border:none;border-radius:8px;font-size:15px;font-weight:700;cursor:pointer;margin-top:8px}
  .btn-simpan:hover{background:#1d4ed8}
  #foto_input_siswa{display:none}
</style>
</head>
<body>
<div class="layout">
  <?php include 'sidebar_siswa.php'; ?>
  <div class="main-content">
    <?php include 'navbar_siswa.php'; ?>
    <div class="page-content">
      <div class="page-header"><h1>Edit Profil</h1></div>
      <?php if ($pesan): ?><div class="alert alert-<?= $tipe ?>"><?= htmlspecialchars($pesan) ?></div><?php endif; ?>
      <div class="profil-wrap">

        <!-- Form gabungan -->
        <form method="POST" enctype="multipart/form-data">

          <!-- Foto -->
          <div class="foto-section">
            <h3>Foto Profil</h3>
            <?php if (!empty($siswa['foto']) && file_exists('../' . $siswa['foto'])): ?>
              <img src="../<?= htmlspecialchars($siswa['foto']) ?>?v=<?= time() ?>"
                   class="foto-preview" id="foto_preview_siswa" alt="Foto">
            <?php else: ?>
              <div class="foto-inisial" id="foto_inisial_siswa">
                <?= strtoupper(substr($siswa['nama_anggota'], 0, 1)) ?>
              </div>
            <?php endif; ?>
            <div class="foto-btns">
              <label for="foto_input_siswa" class="btn-upload">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                  <circle cx="12" cy="13" r="4"/>
                </svg>
                Tambah / Ganti Foto
              </label>
              <input type="file" id="foto_input_siswa" name="foto" accept="image/*"
                     onchange="previewFoto(this,'foto_preview_siswa','foto_inisial_siswa')" style="display:none">
              <span class="foto-info">JPG, PNG, GIF, WEBP. Maks 5MB.</span>
            </div>
          </div>

          <!-- Info -->
          <div class="info-section">
            <h3>Informasi Siswa</h3>
            <div class="form-group">
              <label>NIS</label>
              <input type="text" value="<?= htmlspecialchars($siswa['nis']) ?>"
                     disabled style="background:#f8fafc;color:#9ca3af;cursor:not-allowed">
            </div>
            <div class="form-group">
              <label>Nama Lengkap</label>
              <input type="text" name="nama_anggota" required value="<?= htmlspecialchars($siswa['nama_anggota']) ?>">
            </div>
            <div class="form-group">
              <label>Email</label>
              <input type="email" name="email" value="<?= htmlspecialchars($siswa['email']) ?>">
            </div>
            <div class="form-group">
              <label>Kelas</label>
              <input type="text" name="kelas" value="<?= htmlspecialchars($siswa['kelas']) ?>">
            </div>
            <button type="submit" class="btn-simpan" style="margin-top:20px">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                <polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/>
              </svg>
              Simpan Perubahan
            </button>
          </div>
        </form>

        <!-- Hapus foto -->
        <?php if (!empty($siswa['foto']) && file_exists('../' . $siswa['foto'])): ?>
        <form method="POST" style="margin-top:10px;text-align:center"
              onsubmit="return confirm('Hapus foto profil?')">
          <button type="submit" name="hapus_foto" value="1"
                  class="btn btn-sm btn-danger" style="border-radius:7px">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <polyline points="3 6 5 6 21 6"/>
              <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
            </svg>
            Hapus Foto
          </button>
        </form>
        <?php endif; ?>

      </div>
    </div>
  </div>
</div>
<script>
function previewFoto(input, previewId, inisialId) {
  if (input.files && input.files[0]) {
    var reader = new FileReader();
    reader.onload = function(e) {
      var img     = document.getElementById(previewId);
      var inisial = document.getElementById(inisialId);
      if (!img) {
        img = document.createElement('img');
        img.id        = previewId;
        img.className = 'foto-preview';
        img.alt       = 'Foto';
        if (inisial) inisial.replaceWith(img);
      }
      img.src = e.target.result;
      var navAvatar = document.querySelector('.navbar-avatar img');
      if (navAvatar) navAvatar.src = e.target.result;
    };
    reader.readAsDataURL(input.files[0]);
  }
}
</script>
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