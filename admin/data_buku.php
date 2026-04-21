<?php
// admin/data_buku.php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: ../login_admin.php'); exit; }
require_once '../koneksi.php';

$pesan = '';
$tipe  = '';
$edit  = null;
$id_admin = (int)$_SESSION['admin_id'];

// Upload config
$upload_dir = __DIR__ . '/uploads/buku/';
if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
$allowed_mime = ['image/jpeg','image/png','image/webp','image/gif'];
$max_size     = 5 * 1024 * 1024; // 5 MB

/**
 * Proses upload file gambar.
 * Return: path relatif (admin/uploads/buku/namafile.ext) atau string error.
 */
function handle_upload(array $file, string $upload_dir, array $allowed_mime, int $max_size): array {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['error' => 'Gagal upload file (error code: '.$file['error'].')'];
    }
    if ($file['size'] > $max_size) {
        return ['error' => 'Ukuran file melebihi batas 5 MB.'];
    }
    // Validasi MIME type (server-side, bukan hanya ekstensi)
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!in_array($mime, $allowed_mime, true)) {
        return ['error' => 'Tipe file tidak didukung. Gunakan JPG, PNG, WEBP, atau GIF.'];
    }
    // Generate nama unik
    $ext_map = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'];
    $ext     = $ext_map[$mime] ?? 'jpg';
    $filename = 'buku_' . uniqid() . '.' . $ext;
    $dest     = $upload_dir . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['error' => 'Gagal menyimpan file ke server.'];
    }
    return ['path' => 'admin/uploads/buku/' . $filename];
}

/**
 * Hapus file gambar lokal jika bukan URL eksternal.
 */
function hapus_gambar_lokal(string $gambar_path): void {
    if ($gambar_path === '' || preg_match('#^https?://#i', $gambar_path)) return;
    $full = dirname(__DIR__) . '/' . $gambar_path;
    if (is_file($full)) @unlink($full);
}

// HAPUS BUKU
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    // Hapus file gambar lokal jika ada
    $row = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT gambar_buku FROM buku WHERE id_buku=$id"));
    if ($row) hapus_gambar_lokal($row['gambar_buku']);
    mysqli_query($koneksi, "DELETE FROM buku WHERE id_buku=$id");
    $pesan = 'Buku berhasil dihapus.'; $tipe = 'success';
}

// TAMBAH STOK MANUAL
if (isset($_POST['tambah_stok'])) {
    $id_buku    = (int)$_POST['id_buku_stok'];
    $jumlah     = max(1, (int)$_POST['jumlah_tambah']);
    $keterangan = mysqli_real_escape_string($koneksi, trim($_POST['keterangan_stok']));
    if ($keterangan === '') $keterangan = 'Penambahan stok manual';
    mysqli_query($koneksi, "UPDATE buku SET stok = stok + $jumlah WHERE id_buku=$id_buku");
    mysqli_query($koneksi,
        "INSERT INTO riwayat_stok (id_buku, jenis, jumlah, keterangan, id_admin)
         VALUES ($id_buku, 'masuk', $jumlah, '$keterangan', $id_admin)");
    $pesan = "Stok berhasil ditambah sebanyak $jumlah."; $tipe = 'success';
}

// SIMPAN / UPDATE BUKU
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['tambah_stok'])) {
    $judul     = mysqli_real_escape_string($koneksi, $_POST['judul_buku']);
    $kat       = (int)$_POST['id_kategori'];
    $pengarang = mysqli_real_escape_string($koneksi, $_POST['pengarang']);
    $penerbit  = mysqli_real_escape_string($koneksi, $_POST['penerbit']);
    $tahun     = (int)$_POST['tahun_terbit'];
    $deskripsi = mysqli_real_escape_string($koneksi, $_POST['deskripsi_buku']);
    $stok_input = max(0, (int)($_POST['stok'] ?? 0));
    $gambar_source = $_POST['gambar_source'] ?? 'url';

    // --- Tentukan gambar baru ---
    $gambar = '';
    $gambar_lama = '';

    // Ambil gambar lama jika edit
    if (isset($_POST['id_buku']) && $_POST['id_buku'] != '') {
        $id_edit = (int)$_POST['id_buku'];
        $row_old = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT gambar_buku FROM buku WHERE id_buku=$id_edit"));
        $gambar_lama = $row_old['gambar_buku'] ?? '';
    }

    // Prioritas: file upload > URL > gambar lama
    $upload_ok = false;
    if (!empty($_FILES['gambar_file']) && $_FILES['gambar_file']['error'] !== UPLOAD_ERR_NO_FILE) {
        $result = handle_upload($_FILES['gambar_file'], $upload_dir, $allowed_mime, $max_size);
        if (isset($result['error'])) {
            $pesan = $result['error']; $tipe = 'error';
        } else {
            $gambar = $result['path'];
            $upload_ok = true;
            // Hapus file lama jika diganti
            if ($gambar_lama !== '' && $gambar_lama !== $gambar) {
                hapus_gambar_lokal($gambar_lama);
            }
        }
    }

    if (!$upload_ok && $tipe !== 'error') {
        $url_input = trim($_POST['gambar_url'] ?? '');
        if ($url_input !== '') {
            $gambar = $url_input;
            // Jika ganti dari file lokal ke URL, hapus file lokal lama
            if ($gambar_lama !== '' && $gambar_lama !== $gambar) {
                hapus_gambar_lokal($gambar_lama);
            }
        } else {
            // Tidak ada gambar baru → pertahankan gambar lama
            $gambar = $gambar_lama;
        }
    }

    if ($tipe !== 'error') {
        $gambar_escaped = mysqli_real_escape_string($koneksi, $gambar);

        if (isset($_POST['id_buku']) && $_POST['id_buku'] != '') {
            // UPDATE
            $id = (int)$_POST['id_buku'];
            mysqli_query($koneksi, "UPDATE buku SET judul_buku='$judul', id_kategori=$kat, pengarang='$pengarang',
                penerbit='$penerbit', tahun_terbit=$tahun, gambar_buku='$gambar_escaped',
                deskripsi_buku='$deskripsi' WHERE id_buku=$id");
            $pesan = 'Buku berhasil diupdate.'; $tipe = 'success';
        } else {
            // CEK DUPLIKASI
            $cek_duplikat = mysqli_fetch_assoc(mysqli_query($koneksi,
                "SELECT id_buku, stok FROM buku WHERE LOWER(judul_buku)=LOWER('$judul') AND LOWER(pengarang)=LOWER('$pengarang')"));
            if ($cek_duplikat) {
                $id_existing = (int)$cek_duplikat['id_buku'];
                mysqli_query($koneksi, "UPDATE buku SET stok = stok + $stok_input WHERE id_buku=$id_existing");
                if ($stok_input > 0) {
                    mysqli_query($koneksi,
                        "INSERT INTO riwayat_stok (id_buku, jenis, jumlah, keterangan, id_admin)
                         VALUES ($id_existing, 'masuk', $stok_input, 'Penambahan stok — buku sudah ada', $id_admin)");
                }
                $pesan = "Buku \"$judul\" sudah ada. Stok ditambahkan sebanyak $stok_input."; $tipe = 'warning';
            } else {
                mysqli_query($koneksi,
                    "INSERT INTO buku (judul_buku, id_kategori, pengarang, penerbit, tahun_terbit, gambar_buku, deskripsi_buku, stok)
                     VALUES ('$judul', $kat, '$pengarang', '$penerbit', $tahun, '$gambar_escaped', '$deskripsi', $stok_input)");
                $id_new = mysqli_insert_id($koneksi);
                if ($stok_input > 0) {
                    mysqli_query($koneksi,
                        "INSERT INTO riwayat_stok (id_buku, jenis, jumlah, keterangan, id_admin)
                         VALUES ($id_new, 'masuk', $stok_input, 'Stok awal buku baru', $id_admin)");
                }
                $pesan = 'Buku berhasil ditambahkan.'; $tipe = 'success';
            }
        }
    }
}

// EDIT MODE
if (isset($_GET['edit'])) {
    $id   = (int)$_GET['edit'];
    $res  = mysqli_query($koneksi, "SELECT * FROM buku WHERE id_buku=$id");
    $edit = mysqli_fetch_assoc($res);
}

$buku_list     = mysqli_query($koneksi,
    "SELECT b.*, k.nama_kategori FROM buku b
     LEFT JOIN kategori k ON b.id_kategori=k.id_kategori
     ORDER BY b.id_buku DESC");
$kategori_list = mysqli_query($koneksi, "SELECT * FROM kategori");

// Determine active tab for edit mode
$edit_gambar = $edit['gambar_buku'] ?? '';
$is_url = preg_match('#^https?://#i', $edit_gambar);
$active_tab = ($edit && $edit_gambar !== '' && !$is_url) ? 'file' : 'url';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Data Buku - Admin</title>
<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="../css/responsive-fix.css">
<style>
.stok-badge { display:inline-flex; align-items:center; gap:4px; padding:3px 10px; border-radius:20px; font-size:12px; font-weight:600; }
.stok-available { background:#dcfce7; color:#15803d; }
.stok-low       { background:#fef9c3; color:#a16207; }
.stok-empty     { background:#fee2e2; color:#b91c1c; }
.modal-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:999; align-items:center; justify-content:center; }
.modal-overlay.show { display:flex; }
.modal-box { background:#fff; border-radius:14px; padding:28px; width:420px; max-width:90vw; box-shadow:0 8px 32px rgba(0,0,0,.18); }
.modal-box h3 { margin:0 0 6px; font-size:16px; }
.modal-box p  { font-size:13px; color:#777; margin-bottom:16px; }
.modal-actions { display:flex; gap:10px; margin-top:16px; justify-content:flex-end; }

/* Image Upload Tabs */
.img-tabs { display:flex; gap:0; margin-bottom:12px; }
.img-tab {
  flex:1; padding:9px 16px; font-size:13px; font-weight:600; cursor:pointer;
  border:1px solid var(--border); background:#f9fafb; color:#6b7280;
  text-align:center; transition:all .2s; user-select:none;
  display:flex; align-items:center; justify-content:center; gap:6px;
}
.img-tab:first-child { border-radius:8px 0 0 8px; }
.img-tab:last-child  { border-radius:0 8px 8px 0; border-left:none; }
.img-tab.active {
  background:var(--blue); color:#fff; border-color:var(--blue);
}
.img-panel { display:none; }
.img-panel.active { display:block; }

/* Dropzone */
.dropzone {
  border:2px dashed #d1d5db; border-radius:10px; padding:28px 20px;
  text-align:center; cursor:pointer; transition:all .2s;
  background:#fafbfc; position:relative;
}
.dropzone:hover, .dropzone.dragover {
  border-color:var(--blue); background:#eff6ff;
}
.dropzone-icon { font-size:32px; margin-bottom:8px; opacity:.7; }
.dropzone-text { font-size:14px; color:#374151; font-weight:500; margin-bottom:4px; }
.dropzone-hint { font-size:12px; color:#9ca3af; }
.dropzone input[type="file"] {
  position:absolute; inset:0; opacity:0; cursor:pointer; width:100%; height:100%;
}
.dropzone-preview {
  margin-top:12px; display:none;
}
.dropzone-preview img {
  max-height:140px; border-radius:8px; border:1px solid #e5e7eb; object-fit:cover;
}
.dropzone-preview .file-info {
  font-size:12px; color:#6b7280; margin-top:6px;
}
.dropzone-preview .btn-remove {
  display:inline-flex; align-items:center; gap:4px; margin-top:6px;
  font-size:12px; color:#ef4444; cursor:pointer; background:none; border:none; font-weight:600;
}
.dropzone-preview .btn-remove:hover { color:#b91c1c; }

/* Current image indicator */
.current-img-info {
  display:flex; align-items:center; gap:10px; padding:10px 14px;
  background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px;
  font-size:13px; color:#15803d; margin-bottom:12px;
}
.current-img-info img {
  width:40px; height:52px; object-fit:cover; border-radius:4px; border:1px solid #ddd;
}
</style>
</head>
<body>
<div class="layout">
  <?php include 'sidebar.php'; ?>
  <div class="main-content">
    <?php include 'navbar.php'; ?>
    <div class="page-content">
      <div class="page-header"><h1>Data Buku</h1></div>
      <?php if ($pesan): ?>
        <div class="alert alert-<?= $tipe ?>"><?= $pesan ?></div>
      <?php endif; ?>

      <div class="card">
        <div class="card-header">
          <h3><?= $edit ? 'Edit Buku' : 'Tambah Buku Baru' ?></h3>
        </div>
        <div class="card-body">
          <form method="POST" enctype="multipart/form-data">
            <?php if ($edit): ?>
              <input type="hidden" name="id_buku" value="<?= $edit['id_buku'] ?>">
            <?php endif; ?>
            <input type="hidden" name="gambar_source" id="gambarSource" value="<?= $active_tab ?>">

            <div class="form-row">
              <div class="form-group">
                <label>Judul Buku</label>
                <input type="text" name="judul_buku" required value="<?= htmlspecialchars($edit['judul_buku'] ?? '') ?>">
              </div>
              <div class="form-group">
                <label>Kategori</label>
                <select name="id_kategori" required>
                  <option value="">-- Pilih Kategori --</option>
                  <?php mysqli_data_seek($kategori_list,0); while($k=mysqli_fetch_assoc($kategori_list)): ?>
                    <option value="<?= $k['id_kategori'] ?>" <?= ($edit && $edit['id_kategori']==$k['id_kategori'])?'selected':'' ?>><?= $k['nama_kategori'] ?></option>
                  <?php endwhile; ?>
                </select>
              </div>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label>Pengarang</label>
                <input type="text" name="pengarang" value="<?= htmlspecialchars($edit['pengarang'] ?? '') ?>">
              </div>
              <div class="form-group">
                <label>Penerbit</label>
                <input type="text" name="penerbit" value="<?= htmlspecialchars($edit['penerbit'] ?? '') ?>">
              </div>
              <div class="form-group">
                <label>Tahun Terbit</label>
                <input type="number" name="tahun_terbit" min="1900" max="2099" value="<?= $edit['tahun_terbit'] ?? date('Y') ?>">
              </div>
            </div>

            <!-- Gambar Buku: Toggle Tab -->
            <div class="form-group">
              <label>Gambar Cover Buku</label>

              <?php if ($edit && $edit_gambar !== ''): ?>
                <div class="current-img-info">
                  <img src="<?= htmlspecialchars(gambar_src($edit_gambar)) ?>" alt="current">
                  <span>Gambar saat ini tersimpan. Pilih gambar baru di bawah untuk mengganti, atau biarkan kosong untuk mempertahankan.</span>
                </div>
              <?php endif; ?>

              <div class="img-tabs">
                <div class="img-tab <?= $active_tab==='file' ? 'active' : '' ?>" data-tab="file">Upload File</div>
                <div class="img-tab <?= $active_tab==='url'  ? 'active' : '' ?>" data-tab="url">URL</div>
              </div>

              <!-- Panel: Upload File -->
              <div class="img-panel <?= $active_tab==='file' ? 'active' : '' ?>" id="panelFile">
                <div class="dropzone" id="dropzone">
                  <div class="dropzone-icon">📷</div>
                  <div class="dropzone-text">Klik atau seret gambar ke sini</div>
                  <div class="dropzone-hint">JPG, PNG, WEBP, GIF · Maks 5 MB</div>
                  <input type="file" name="gambar_file" id="inputFile"
                         accept=".jpg,.jpeg,.png,.webp,.gif,image/jpeg,image/png,image/webp,image/gif">
                </div>
                <div class="dropzone-preview" id="filePreview">
                  <img id="filePreviewImg" src="" alt="Preview">
                  <div class="file-info" id="fileInfo"></div>
                  <button type="button" class="btn-remove" id="btnRemoveFile">✕ Hapus file</button>
                </div>
              </div>

              <!-- Panel: URL -->
              <div class="img-panel <?= $active_tab==='url' ? 'active' : '' ?>" id="panelUrl">
                <input type="url" name="gambar_url" id="inputUrl"
                       placeholder="https://contoh.com/gambar-buku.jpg"
                       value="<?= ($active_tab==='url' && $is_url) ? htmlspecialchars($edit_gambar) : '' ?>">
                <div id="urlPreview" style="margin-top:10px;<?= ($active_tab==='url' && $is_url) ? '' : 'display:none' ?>">
                  <img id="urlPreviewImg" src="<?= ($active_tab==='url' && $is_url) ? htmlspecialchars($edit_gambar) : '' ?>"
                       alt="Preview" style="max-height:140px;border-radius:8px;border:1px solid #e5e7eb;object-fit:cover;">
                </div>
              </div>
            </div>

            <div class="form-row">
              <?php if (!$edit): ?>
              <div class="form-group">
                <label>Stok Awal</label>
                <input type="number" name="stok" min="0" value="1" required>
                <small style="color:#6b7280;font-size:12px;display:block;margin-top:4px;">Jika judul+pengarang sama, stok akan ditambahkan ke data yang ada.</small>
              </div>
              <?php endif; ?>
            </div>

            <div class="form-group">
              <label>Deskripsi</label>
              <textarea name="deskripsi_buku" rows="3"><?= htmlspecialchars($edit['deskripsi_buku'] ?? '') ?></textarea>
            </div>
            <div class="form-actions">
              <button type="submit" class="btn btn-primary"><?= $edit ? 'Update Buku' : 'Tambah Buku' ?></button>
              <?php if ($edit): ?>
                <a href="data_buku.php" class="btn btn-secondary">Batal</a>
              <?php endif; ?>
            </div>
          </form>
        </div>
      </div>

      <div class="card mt-24">
        <div class="card-header"><h3>Daftar Buku</h3></div>
        <div class="card-body">
          <table class="table table-fixed">
            <thead>
              <tr><th class="col-no">No</th><th class="col-gambar">Gambar</th><th class="col-judul">Judul</th><th class="col-kategori">Kategori</th><th class="col-pengarang">Pengarang</th><th class="col-tahun">Tahun</th><th class="col-stok">Stok</th><th class="col-aksi">Aksi</th></tr>
            </thead>
            <tbody>
              <?php $no=1; while($b=mysqli_fetch_assoc($buku_list)): $stok=(int)$b['stok']; ?>
              <tr>
                <td><?= $no++ ?></td>
                <td>
                  <?php $img = gambar_src($b['gambar_buku']); ?>
                  <?php if ($img !== ''): ?>
                    <img src="<?= htmlspecialchars($img) ?>" alt="cover" style="width:48px;height:64px;object-fit:cover;border-radius:4px;border:1px solid #ddd;">
                  <?php else: ?>
                    <div style="width:48px;height:64px;background:#f0f0f0;border-radius:4px;display:flex;align-items:center;justify-content:center;font-size:20px;">📚</div>
                  <?php endif; ?>
                </td>
                <td class="td-judul" title="<?= htmlspecialchars($b['judul_buku']) ?>"><?= htmlspecialchars($b['judul_buku']) ?></td>
                <td><span class="text-truncate"><?= $b['nama_kategori'] ?? '-' ?></span></td>
                <td><span class="text-truncate"><?= htmlspecialchars($b['pengarang']) ?></span></td>
                <td><?= $b['tahun_terbit'] ?></td>
                <td>
                  <?php if ($stok == 0): ?>
                    <span class="stok-badge stok-empty">📕 Habis (0)</span>
                  <?php elseif ($stok <= 2): ?>
                    <span class="stok-badge stok-low">⚠️ Menipis (<?= $stok ?>)</span>
                  <?php else: ?>
                    <span class="stok-badge stok-available">✅ Tersedia (<?= $stok ?>)</span>
                  <?php endif; ?>
                </td>
                <td style="text-align:center;vertical-align:middle;">
                  <div style="display:flex;gap:6px;justify-content:center;align-items:center;flex-wrap:wrap;">
                    <a href="?edit=<?= $b['id_buku'] ?>" class="btn btn-sm btn-warning">Edit</a>
                    <button class="btn btn-sm btn-primary"
                            onclick="bukaModalStok(<?= $b['id_buku'] ?>, '<?= addslashes(htmlspecialchars($b['judul_buku'])) ?>', <?= $stok ?>)">
                      +&nbsp;Stok
                    </button>
                    <a href="?hapus=<?= $b['id_buku'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus buku ini?')">Hapus</a>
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

<!-- Modal Tambah Stok -->
<div class="modal-overlay" id="modalStok">
  <div class="modal-box">
    <h3>📦 Tambah Stok Buku</h3>
    <p id="modalStokInfo"></p>
    <form method="POST">
      <input type="hidden" name="id_buku_stok" id="inputIdBukuStok">
      <div class="form-group">
        <label>Jumlah Ditambahkan</label>
        <input type="number" name="jumlah_tambah" min="1" value="1" required>
      </div>
      <div class="form-group">
        <label>Keterangan</label>
        <input type="text" name="keterangan_stok" placeholder="Contoh: Bantuan pemerintah, Donasi, dll.">
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-secondary" onclick="tutupModalStok()">Batal</button>
        <button type="submit" name="tambah_stok" class="btn btn-primary">Tambah Stok</button>
      </div>
    </form>
  </div>
</div>

<script>
// === Tab Toggle ===
const tabs = document.querySelectorAll('.img-tab');
const panels = document.querySelectorAll('.img-panel');
const sourceInput = document.getElementById('gambarSource');

tabs.forEach(tab => {
  tab.addEventListener('click', () => {
    const target = tab.dataset.tab;
    tabs.forEach(t => t.classList.remove('active'));
    panels.forEach(p => p.classList.remove('active'));
    tab.classList.add('active');
    document.getElementById(target === 'file' ? 'panelFile' : 'panelUrl').classList.add('active');
    sourceInput.value = target;
  });
});

// === File Upload & Drag-Drop ===
const dropzone     = document.getElementById('dropzone');
const inputFile    = document.getElementById('inputFile');
const filePreview  = document.getElementById('filePreview');
const filePreviewImg = document.getElementById('filePreviewImg');
const fileInfo     = document.getElementById('fileInfo');
const btnRemove    = document.getElementById('btnRemoveFile');

function formatSize(bytes) {
  if (bytes < 1024) return bytes + ' B';
  if (bytes < 1048576) return (bytes/1024).toFixed(1) + ' KB';
  return (bytes/1048576).toFixed(1) + ' MB';
}

function showFilePreview(file) {
  if (!file) return;
  const reader = new FileReader();
  reader.onload = (e) => {
    filePreviewImg.src = e.target.result;
    fileInfo.textContent = file.name + ' (' + formatSize(file.size) + ')';
    filePreview.style.display = 'block';
    dropzone.style.display = 'none';
  };
  reader.readAsDataURL(file);
}

inputFile.addEventListener('change', () => {
  if (inputFile.files.length > 0) showFilePreview(inputFile.files[0]);
});

// Drag & drop
dropzone.addEventListener('dragover', (e) => { e.preventDefault(); dropzone.classList.add('dragover'); });
dropzone.addEventListener('dragleave', () => { dropzone.classList.remove('dragover'); });
dropzone.addEventListener('drop', (e) => {
  e.preventDefault();
  dropzone.classList.remove('dragover');
  if (e.dataTransfer.files.length > 0) {
    inputFile.files = e.dataTransfer.files;
    showFilePreview(e.dataTransfer.files[0]);
  }
});

btnRemove.addEventListener('click', () => {
  inputFile.value = '';
  filePreview.style.display = 'none';
  dropzone.style.display = '';
});

// === URL Preview ===
const inputUrl    = document.getElementById('inputUrl');
const urlPreview  = document.getElementById('urlPreview');
const urlPreviewImg = document.getElementById('urlPreviewImg');

inputUrl.addEventListener('input', function() {
  const url = this.value.trim();
  if (url) {
    urlPreviewImg.src = url;
    urlPreview.style.display = '';
    urlPreviewImg.onerror = () => { urlPreview.style.display = 'none'; };
  } else {
    urlPreview.style.display = 'none';
  }
});

// === Modal Stok ===
function bukaModalStok(id, judul, stokSaat) {
  document.getElementById('inputIdBukuStok').value = id;
  document.getElementById('modalStokInfo').textContent = '"' + judul + '" — Stok saat ini: ' + stokSaat;
  document.getElementById('modalStok').classList.add('show');
}
function tutupModalStok() { document.getElementById('modalStok').classList.remove('show'); }
document.getElementById('modalStok').addEventListener('click', function(e) { if (e.target===this) tutupModalStok(); });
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
