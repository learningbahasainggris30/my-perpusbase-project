<?php
// admin/data_buku.php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: ../login_admin.php'); exit; }
require_once '../koneksi.php';

$pesan = '';
$tipe  = '';
$edit  = null;
$id_admin = (int)$_SESSION['admin_id'];

// HAPUS
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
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

// SIMPAN / UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['tambah_stok'])) {
    $judul     = mysqli_real_escape_string($koneksi, $_POST['judul_buku']);
    $kat       = (int)$_POST['id_kategori'];
    $pengarang = mysqli_real_escape_string($koneksi, $_POST['pengarang']);
    $penerbit  = mysqli_real_escape_string($koneksi, $_POST['penerbit']);
    $tahun     = (int)$_POST['tahun_terbit'];
    $deskripsi = mysqli_real_escape_string($koneksi, $_POST['deskripsi_buku']);
    $gambar    = mysqli_real_escape_string($koneksi, trim($_POST['gambar_buku']));
    $stok_input = max(0, (int)($_POST['stok'] ?? 0));

    if (isset($_POST['id_buku']) && $_POST['id_buku'] != '') {
        // UPDATE
        $id = (int)$_POST['id_buku'];
        if ($gambar !== '') {
            mysqli_query($koneksi, "UPDATE buku SET judul_buku='$judul', id_kategori=$kat, pengarang='$pengarang',
                penerbit='$penerbit', tahun_terbit=$tahun, gambar_buku='$gambar',
                deskripsi_buku='$deskripsi' WHERE id_buku=$id");
        } else {
            mysqli_query($koneksi, "UPDATE buku SET judul_buku='$judul', id_kategori=$kat, pengarang='$pengarang',
                penerbit='$penerbit', tahun_terbit=$tahun, deskripsi_buku='$deskripsi' WHERE id_buku=$id");
        }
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
                 VALUES ('$judul', $kat, '$pengarang', '$penerbit', $tahun, '$gambar', '$deskripsi', $stok_input)");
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
          <form method="POST">
            <?php if ($edit): ?>
              <input type="hidden" name="id_buku" value="<?= $edit['id_buku'] ?>">
            <?php endif; ?>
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
            <div class="form-row">
              <div class="form-group" style="flex:2">
                <label>URL Gambar Buku</label>
                <input type="url" name="gambar_buku" placeholder="https://contoh.com/gambar-buku.jpg" value="<?= htmlspecialchars($edit['gambar_buku'] ?? '') ?>">
              </div>
              <?php if (!$edit): ?>
              <div class="form-group">
                <label>Stok Awal</label>
                <input type="number" name="stok" min="0" value="1" required>
                <small style="color:#6b7280;font-size:12px;display:block;margin-top:4px;">Jika judul+pengarang sama, stok akan ditambahkan ke data yang ada.</small>
              </div>
              <?php endif; ?>
            </div>

            <div class="form-group" id="preview-wrapper" style="<?= empty($edit['gambar_buku']) ? 'display:none' : '' ?>">
              <label>Preview Gambar</label>
              <img id="preview-img" src="<?= $edit['gambar_buku'] ?? '' ?>" alt="Preview"
                   style="max-height:160px;border-radius:8px;border:1px solid #ddd;object-fit:cover;">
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
          <table class="table">
            <thead>
              <tr><th>No</th><th>Gambar</th><th>Judul</th><th>Kategori</th><th>Pengarang</th><th>Tahun</th><th>Stok</th><th>Aksi</th></tr>
            </thead>
            <tbody>
              <?php $no=1; while($b=mysqli_fetch_assoc($buku_list)): $stok=(int)$b['stok']; ?>
              <tr>
                <td><?= $no++ ?></td>
                <td>
                  <?php if (!empty($b['gambar_buku'])): ?>
                    <img src="<?= htmlspecialchars($b['gambar_buku']) ?>" alt="cover" style="width:48px;height:64px;object-fit:cover;border-radius:4px;border:1px solid #ddd;">
                  <?php else: ?>
                    <div style="width:48px;height:64px;background:#f0f0f0;border-radius:4px;display:flex;align-items:center;justify-content:center;font-size:20px;">📚</div>
                  <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($b['judul_buku']) ?></td>
                <td><?= $b['nama_kategori'] ?? '-' ?></td>
                <td><?= htmlspecialchars($b['pengarang']) ?></td>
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
const urlInput = document.querySelector('input[name="gambar_buku"]');
const previewWrapper = document.getElementById('preview-wrapper');
const previewImg = document.getElementById('preview-img');
if (urlInput) {
  urlInput.addEventListener('input', function() {
    const url = this.value.trim();
    if (url) {
      previewImg.src = url;
      previewWrapper.style.display = '';
      previewImg.onerror = () => { previewWrapper.style.display = 'none'; };
    } else { previewWrapper.style.display = 'none'; }
  });
}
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
