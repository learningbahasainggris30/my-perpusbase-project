<?php
// siswa/detail_buku.php
session_start();
if (!isset($_SESSION['siswa_id'])) { header('Location: ../login_siswa.php'); exit; }
require_once '../koneksi.php';

$id_siswa = (int)$_SESSION['siswa_id'];
$id_buku  = (int)($_GET['id'] ?? 0);
if (!$id_buku) { header('Location: peminjaman.php'); exit; }

// Ambil data buku
$res  = mysqli_query($koneksi, "SELECT b.*, k.nama_kategori FROM buku b LEFT JOIN kategori k ON b.id_kategori=k.id_kategori WHERE b.id_buku=$id_buku");
$buku = mysqli_fetch_assoc($res);
if (!$buku) { header('Location: peminjaman.php'); exit; }

$pesan = ''; $tipe = '';

// PINJAM
if (isset($_GET['pinjam'])) {
    if ((int)$buku['stok'] > 0) {
        $now = date('Y-m-d H:i:s');
        mysqli_query($koneksi, "INSERT INTO transaksi (id_anggota,id_buku,tgl_pinjam,status_transaksi) VALUES ($id_siswa,$id_buku,'$now','Peminjaman')");
        $id_tr_dp = mysqli_insert_id($koneksi);
        mysqli_query($koneksi, "UPDATE buku SET stok = stok - 1 WHERE id_buku=$id_buku AND stok > 0");
        mysqli_query($koneksi, "INSERT INTO riwayat_stok (id_buku, jenis, jumlah, keterangan, id_transaksi)
            VALUES ($id_buku, 'keluar', 1, 'Peminjaman langsung oleh siswa', $id_tr_dp)");
        $pesan = 'Buku berhasil dipinjam!'; $tipe = 'success';
        $buku['stok'] = max(0, (int)$buku['stok'] - 1);
    } else {
        $pesan = 'Stok buku habis.'; $tipe = 'error';
    }
}

// KIRIM ULASAN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_ulasan'])) {
    $rating = max(1, min(5, (int)$_POST['rating']));
    $ulasan = mysqli_real_escape_string($koneksi, trim($_POST['ulasan']));
    // Cek sudah pernah ulasan
    $cek = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT id_ulasan FROM ulasan_buku WHERE id_anggota=$id_siswa AND id_buku=$id_buku"));
    if ($cek) {
        $pesan = 'Anda sudah memberikan ulasan untuk buku ini.'; $tipe = 'info';
    } elseif ($ulasan === '') {
        $pesan = 'Komentar tidak boleh kosong.'; $tipe = 'error';
    } else {
        mysqli_query($koneksi, "INSERT INTO ulasan_buku (id_anggota,id_buku,rating,ulasan) VALUES ($id_siswa,$id_buku,$rating,'$ulasan')");
        $pesan = 'Ulasan berhasil dikirim!'; $tipe = 'success';
    }
}

// HAPUS ULASAN
if (isset($_GET['hapus_ulasan'])) {
    $id_ul = (int)$_GET['hapus_ulasan'];
    mysqli_query($koneksi, "DELETE FROM ulasan_buku WHERE id_ulasan=$id_ul AND id_anggota=$id_siswa");
    $pesan = 'Ulasan dihapus.'; $tipe = 'success';
}

// Rating rata-rata
$avg_res  = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT AVG(rating) as avg_r, COUNT(*) as total FROM ulasan_buku WHERE id_buku=$id_buku"));
$avg      = round((float)($avg_res['avg_r'] ?? 0), 1);
$total_ul = (int)$avg_res['total'];

// Cek sudah ulasan
$sudah_ulasan = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT id_ulasan FROM ulasan_buku WHERE id_anggota=$id_siswa AND id_buku=$id_buku"));

// Daftar ulasan
$ulasan_list = mysqli_query($koneksi,
  "SELECT u.*, a.nama_anggota FROM ulasan_buku u
   LEFT JOIN anggota a ON u.id_anggota=a.id_anggota
   WHERE u.id_buku=$id_buku ORDER BY u.id_ulasan DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Detail Buku</title>
<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="../css/responsive-fix.css">
<style>
.detail-wrap { max-width: 780px; margin: 0 auto; }
.back-link { display:inline-flex; align-items:center; gap:6px; color:#555; text-decoration:none; font-size:14px; margin-bottom:20px; }
.back-link:hover { color:#4f8ef7; }

/* Card buku */
.detail-card { background:#fff; border-radius:14px; padding:28px; display:flex; gap:24px; box-shadow:0 1px 6px rgba(0,0,0,.08); margin-bottom:20px; }
.detail-cover { width:140px; min-width:140px; height:190px; background:#f5f5f5; border-radius:10px; overflow:hidden; display:flex; align-items:center; justify-content:center; }
.detail-cover img { width:100%; height:100%; object-fit:cover; }
.detail-body { flex:1; }
.detail-body h2 { margin:0 0 4px; font-size:22px; }
.detail-author { color:#777; font-size:14px; margin:0 0 12px; }
.detail-badges { display:flex; gap:8px; margin-bottom:14px; flex-wrap:wrap; }
.detail-meta { display:flex; gap:32px; margin-bottom:12px; font-size:14px; color:#444; }
.detail-meta span b { color:#111; }
.detail-desc { font-size:14px; color:#555; line-height:1.65; margin-bottom:14px; }
.star-display { display:flex; align-items:center; gap:8px; }
.stars { display:flex; gap:2px; }
.star-filled { color:#f59e0b; font-size:20px; }
.star-empty  { color:#ddd;    font-size:20px; }
.rating-text { font-size:14px; color:#777; }

/* Info box */
.info-box { background:#eff6ff; border-left:4px solid #4f8ef7; border-radius:8px; padding:12px 16px; font-size:14px; color:#2563eb; margin-bottom:20px; }

/* Form ulasan */
.ulasan-card { background:#fff; border-radius:14px; padding:24px; box-shadow:0 1px 6px rgba(0,0,0,.08); margin-bottom:20px; }
.ulasan-card h3 { margin:0 0 16px; font-size:16px; }
.star-picker { display:flex; gap:4px; margin-bottom:14px; flex-direction:row-reverse; justify-content:flex-end; }
.star-picker input { display:none; }
.star-picker label { font-size:28px; color:#ddd; cursor:pointer; transition:color .15s; }
.star-picker input:checked ~ label,
.star-picker label:hover,
.star-picker label:hover ~ label { color:#f59e0b; }
.ulasan-textarea { width:100%; padding:10px 14px; border:1px solid #e0e0e0; border-radius:8px; font-size:14px; resize:vertical; outline:none; box-sizing:border-box; font-family:inherit; }
.ulasan-textarea:focus { border-color:#4f8ef7; }
.rating-label { font-size:13px; color:#555; margin-bottom:6px; }

/* List ulasan */
.ulasan-item { display:flex; gap:12px; padding:16px 0; border-bottom:1px solid #f0f0f0; }
.ulasan-item:last-child { border-bottom:none; }
.ulasan-avatar { width:38px; height:38px; border-radius:50%; background:#e8edf5; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.ulasan-avatar svg { width:20px; height:20px; color:#94a3b8; }
.ulasan-content { flex:1; }
.ulasan-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:4px; }
.ulasan-name { font-weight:600; font-size:14px; }
.ulasan-stars { display:flex; gap:2px; margin-bottom:4px; }
.ulasan-stars span { font-size:15px; }
.ulasan-text { font-size:14px; color:#444; margin-bottom:4px; }
.ulasan-date { font-size:12px; color:#aaa; }
.btn-hapus-ul { background:none; border:none; cursor:pointer; color:#ef4444; padding:2px; line-height:1; }
.btn-hapus-ul:hover { opacity:.7; }
.empty-ulasan { text-align:center; color:#bbb; font-size:14px; padding:24px 0; }

@media(max-width:580px){
  .detail-card { flex-direction:column; }
  .detail-cover { width:100%; height:200px; }
}
</style>
</head>
<body>
<div class="layout">
  <?php include 'sidebar_siswa.php'; ?>
  <div class="main-content">
    <?php include 'navbar_siswa.php'; ?>
    <div class="page-content">
      <div class="detail-wrap">

        <a href="peminjaman.php" class="back-link">
          ← Kembali ke Katalog
        </a>

        <?php if ($pesan): ?>
          <div class="alert alert-<?= $tipe ?>"><?= $pesan ?></div>
        <?php endif; ?>

        <!-- Info Buku -->
        <div class="detail-card">
          <div class="detail-cover">
            <?php if ($buku['gambar_buku']): ?>
              <img src="<?= htmlspecialchars(gambar_src($buku['gambar_buku'])) ?>" alt="<?= htmlspecialchars($buku['judul_buku']) ?>">
            <?php else: ?>
              <svg xmlns="http://www.w3.org/2000/svg" width="52" height="52" viewBox="0 0 24 24" fill="none" stroke="#ccc" stroke-width="1.5"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
            <?php endif; ?>
          </div>
          <div class="detail-body">
            <h2><?= htmlspecialchars($buku['judul_buku']) ?></h2>
            <p class="detail-author"><?= htmlspecialchars($buku['pengarang']) ?></p>
            <div class="detail-badges">
              <span class="badge badge-gray"><?= htmlspecialchars($buku['nama_kategori'] ?? '-') ?></span>
              <?php $stok_d = (int)$buku['stok']; ?>
              <?php if ($stok_d == 0): ?>
                <span class="badge badge-red">Stok Habis</span>
              <?php elseif ($stok_d <= 2): ?>
                <span class="badge badge-orange" style="background:#fff7ed;color:#c2410c;">⚠️ Stok Menipis (<?= $stok_d ?>)</span>
              <?php else: ?>
                <span class="badge badge-green">✅ Tersedia (<?= $stok_d ?>)</span>
              <?php endif; ?>
            </div>
            <div class="detail-meta">
              <span>Penerbit: <b><?= htmlspecialchars($buku['penerbit']) ?></b></span>
              <span>Tahun: <b><?= $buku['tahun_terbit'] ?></b></span>
            </div>
            <p class="detail-desc"><?= nl2br(htmlspecialchars($buku['deskripsi_buku'])) ?></p>
            <!-- Rating -->
            <div class="star-display">
              <div class="stars">
                <?php for ($i=1;$i<=5;$i++): ?>
                  <span class="<?= $i <= round($avg) ? 'star-filled' : 'star-empty' ?>">★</span>
                <?php endfor; ?>
              </div>
              <span class="rating-text"><?= $avg > 0 ? $avg : '-' ?> (<?= $total_ul ?> ulasan)</span>
            </div>
            <!-- Tombol Pinjam -->
            <div style="margin-top:16px;">
              <?php if ((int)$buku['stok'] > 0): ?>
                <a href="?id=<?= $id_buku ?>&pinjam=1" class="btn btn-primary" onclick="return confirm('Pinjam buku ini?')">Pinjam Buku</a>
              <?php else: ?>
                <button class="btn" disabled style="background:#e5e7eb;color:#9ca3af;cursor:not-allowed;">📕 Stok Habis</button>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Form Ulasan -->
        <?php if ($sudah_ulasan): ?>
          <div class="info-box">Anda sudah memberikan ulasan untuk buku ini.</div>
        <?php else: ?>
          <div class="ulasan-card">
            <h3>Tulis Ulasan</h3>
            <form method="POST">
              <p class="rating-label">Rating:</p>
              <div class="star-picker">
                <?php for ($i=5;$i>=1;$i--): ?>
                  <input type="radio" name="rating" id="star<?= $i ?>" value="<?= $i ?>" <?= $i===5?'checked':'' ?>>
                  <label for="star<?= $i ?>">★</label>
                <?php endfor; ?>
              </div>
              <textarea name="ulasan" class="ulasan-textarea" rows="4" placeholder="Tulis komentar Anda tentang buku ini..." required></textarea>
              <div style="margin-top:12px;">
                <button type="submit" name="kirim_ulasan" class="btn btn-primary">Kirim Ulasan</button>
              </div>
            </form>
          </div>
        <?php endif; ?>

        <!-- Daftar Ulasan -->
        <div class="ulasan-card">
          <h3>Ulasan Pembaca (<?= $total_ul ?>)</h3>
          <?php if ($total_ul === 0): ?>
            <div class="empty-ulasan">Belum ada ulasan. Jadilah yang pertama!</div>
          <?php else: ?>
            <?php while ($ul = mysqli_fetch_assoc($ulasan_list)):
              $tgl = date('d F Y', strtotime($ul['id_ulasan'] ? date('Y-m-d') : 'now'));
            ?>
            <div class="ulasan-item">
              <div class="ulasan-avatar">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
              </div>
              <div class="ulasan-content">
                <div class="ulasan-header">
                  <span class="ulasan-name"><?= htmlspecialchars($ul['nama_anggota']) ?></span>
                  <?php if ($ul['id_anggota'] == $id_siswa): ?>
                    <a href="?id=<?= $id_buku ?>&hapus_ulasan=<?= $ul['id_ulasan'] ?>" class="btn-hapus-ul" onclick="return confirm('Hapus ulasan ini?')" title="Hapus ulasan">
                      🗑
                    </a>
                  <?php endif; ?>
                </div>
                <div class="ulasan-stars">
                  <?php for ($i=1;$i<=5;$i++): ?>
                    <span><?= $i <= $ul['rating'] ? '★' : '☆' ?></span>
                  <?php endfor; ?>
                </div>
                <p class="ulasan-text"><?= nl2br(htmlspecialchars($ul['ulasan'])) ?></p>
                <span class="ulasan-date"><?= date('d F Y', strtotime($ul['created_at'])) ?></span>>
              </div>
            </div>
            <?php endwhile; ?>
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