<?php
session_start();
if (!isset($_SESSION['siswa_id'])) { header('Location: ../login_siswa.php'); exit; }
require_once '../koneksi.php';

$id_siswa = (int)$_SESSION['siswa_id'];
$pesan = ''; $tipe = '';

// Kirim request pinjam
if (isset($_POST['ajukan']) ) {
    $id_buku = (int)$_POST['id_buku'];

    // Cek stok buku masih ada
    $cek_buku = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT stok FROM buku WHERE id_buku=$id_buku"));
    if (!$cek_buku || (int)$cek_buku['stok'] <= 0) {
        $pesan = 'Stok buku habis, tidak dapat dipinjam.'; $tipe = 'error';
    } else {
        // Cek apakah sudah punya request menunggu untuk buku ini
        $cek_req = mysqli_fetch_row(mysqli_query($koneksi,
          "SELECT COUNT(*) FROM peminjaman_request
           WHERE id_anggota=$id_siswa AND id_buku=$id_buku AND status='menunggu'"))[0];
        if ($cek_req > 0) {
            $pesan = 'Kamu sudah mengajukan permintaan untuk buku ini, tunggu persetujuan admin.'; $tipe = 'warning';
        } else {
            mysqli_query($koneksi,
              "INSERT INTO peminjaman_request (id_anggota, id_buku) VALUES ($id_siswa, $id_buku)");
            $pesan = 'Permintaan peminjaman berhasil diajukan! Tunggu persetujuan admin.'; $tipe = 'success';
        }
    }
}

$buku_list = mysqli_query($koneksi,
  "SELECT b.*, k.nama_kategori FROM buku b
   LEFT JOIN kategori k ON b.id_kategori=k.id_kategori
   ORDER BY b.stok DESC, b.judul_buku");

// Ambil id buku yang sudah di-request siswa ini (status menunggu)
$req_list = [];
$req_res = mysqli_query($koneksi,
  "SELECT id_buku FROM peminjaman_request WHERE id_anggota=$id_siswa AND status='menunggu'");
while ($r = mysqli_fetch_row($req_res)) $req_list[] = $r[0];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Katalog Buku</title>
<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="../css/responsive-fix.css">
<style>
.badge-orange { background:#fff7ed; color:#c2410c; border:1px solid #fed7aa; }
.badge-red    { background:#fee2e2; color:#b91c1c; }
.buku-card-empty { opacity:.85; }
.stok-overlay-badge {
  position:absolute; top:8px; left:8px;
  background:rgba(185,28,28,.85); color:#fff;
  font-size:11px; font-weight:700; padding:3px 8px; border-radius:6px;
  backdrop-filter: blur(2px);
}
.buku-img { position:relative; }

/* Modal */
.modal-overlay {
  display: none;
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,.45);
  z-index: 999;
  align-items: center;
  justify-content: center;
}
.modal-overlay.show { display: flex; }
.modal-box {
  background: #fff;
  border-radius: 14px;
  padding: 32px 28px;
  width: 380px;
  max-width: 90vw;
  box-shadow: 0 8px 32px rgba(0,0,0,.18);
  text-align: center;
}
.modal-icon { font-size: 44px; margin-bottom: 12px; }
.modal-title { font-size: 17px; font-weight: 700; margin-bottom: 8px; color: #111; }
.modal-sub { font-size: 13px; color: #777; margin-bottom: 24px; line-height: 1.6; }
.modal-actions { display: flex; gap: 10px; justify-content: center; }
.modal-actions .btn { min-width: 110px; }
.btn-secondary { background:#f3f4f6; color:#374151; border:1px solid #e5e7eb; padding:9px 18px; border-radius:8px; font-size:14px; font-weight:600; cursor:pointer; text-decoration:none; }
.btn-secondary:hover { background:#e5e7eb; }
.btn-requested { background:#f3f4f6 !important; color:#9ca3af !important; cursor:default !important; font-size:13px; border-radius:8px; padding:7px 14px; border:1px solid #e5e7eb; flex:1; text-align:center; }
</style>
</head>
<body>
<div class="layout">
  <?php include 'sidebar_siswa.php'; ?>
  <div class="main-content">
    <?php include 'navbar_siswa.php'; ?>
    <div class="page-content">
      <div class="page-header">
        <h1>Katalog Buku</h1>
        <p id="buku-count-label"></p>
      </div>

      <?php if ($pesan): ?><div class="alert alert-<?= $tipe ?>"><?= $pesan ?></div><?php endif; ?>

      <!-- Search Bar -->
      <div class="katalog-toolbar">
        <div class="search-wrapper">
          <svg class="search-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          <input type="text" id="searchInput" class="search-input" placeholder="Cari judul atau pengarang...">
        </div>
        <select id="filterKategori" class="filter-select">
          <option value="">Semua Kategori</option>
          <?php
            $kat_query = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY nama_kategori");
            while ($kat = mysqli_fetch_assoc($kat_query)):
          ?>
          <option value="<?= htmlspecialchars($kat['nama_kategori']) ?>"><?= htmlspecialchars($kat['nama_kategori']) ?></option>
          <?php endwhile; ?>
        </select>
      </div>

      <!-- Buku Grid -->
      <div class="buku-grid" id="bukuGrid">
        <?php
        mysqli_data_seek($buku_list, 0);
        while ($b = mysqli_fetch_assoc($buku_list)):
          $avg_query = mysqli_query($koneksi, "SELECT AVG(rating) as avg_rating FROM ulasan_buku WHERE id_buku={$b['id_buku']}");
          $avg_data  = mysqli_fetch_assoc($avg_query);
          $avg       = round((float)($avg_data['avg_rating'] ?? 0), 1);
          $sudah_req = in_array($b['id_buku'], $req_list);
          $stok_buku = (int)$b['stok'];
        ?>
        <div class="buku-card <?= $stok_buku == 0 ? 'buku-card-empty' : '' ?>"
             data-judul="<?= strtolower($b['judul_buku']) ?>"
             data-pengarang="<?= strtolower($b['pengarang']) ?>"
             data-kategori="<?= htmlspecialchars($b['nama_kategori'] ?? '') ?>">
          <div class="buku-img">
            <?php if ($avg > 0): ?>
              <span class="buku-rating-badge">⭐ <?= number_format($avg, 1) ?></span>
            <?php endif; ?>
            <?php if ($stok_buku == 0): ?>
              <div class="stok-overlay-badge">📕 Stok Habis</div>
            <?php endif; ?>
            <?php if ($b['gambar_buku']): ?>
              <img src="<?= htmlspecialchars(gambar_src($b['gambar_buku'])) ?>" alt="<?= htmlspecialchars($b['judul_buku']) ?>"
                   style="<?= $stok_buku == 0 ? 'filter:grayscale(60%);opacity:.7;' : '' ?>">
            <?php else: ?>
              <div class="buku-no-img">
                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#ccc" stroke-width="1.5"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
              </div>
            <?php endif; ?>
          </div>
          <div class="buku-info">
            <h4 class="buku-judul" title="<?= htmlspecialchars($b['judul_buku']) ?>"><?= htmlspecialchars($b['judul_buku']) ?></h4>
            <p class="buku-meta"><?= htmlspecialchars($b['pengarang']) ?></p>
            <div class="buku-badges">
              <span class="badge badge-gray"><?= htmlspecialchars($b['nama_kategori'] ?? '-') ?></span>
              <?php if ($stok_buku == 0): ?>
                <span class="badge badge-red">Stok Habis</span>
              <?php elseif ($stok_buku <= 2): ?>
                <span class="badge badge-orange">Stok Menipis (<?= $stok_buku ?>)</span>
              <?php else: ?>
                <span class="badge badge-green">Tersedia (<?= $stok_buku ?>)</span>
              <?php endif; ?>
            </div>
            <div class="buku-actions">
              <a href="detail_buku.php?id=<?= $b['id_buku'] ?>" class="btn btn-outline btn-sm">Detail</a>
              <?php if ($stok_buku == 0): ?>
                <button class="btn btn-sm" disabled style="background:#e5e7eb;color:#9ca3af;cursor:not-allowed;">Habis</button>
              <?php elseif ($sudah_req): ?>
                <span class="btn-requested">Menunggu</span>
              <?php else: ?>
                <button class="btn btn-primary btn-sm"
                        onclick="bukaModal(<?= $b['id_buku'] ?>, '<?= addslashes(htmlspecialchars($b['judul_buku'])) ?>')">
                  Pinjam
                </button>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <?php endwhile; ?>
      </div>

      <p id="no-result" style="display:none;text-align:center;color:#999;margin-top:2rem;">Buku tidak ditemukan.</p>
    </div>
  </div>
</div>

<!-- Modal Konfirmasi -->
<div class="modal-overlay" id="modalPinjam">
  <div class="modal-box">
    <div class="modal-icon">📚</div>
    <div class="modal-title">Ajukan Peminjaman?</div>
    <div class="modal-sub" id="modalSubText">Permintaan akan dikirim ke admin untuk disetujui.</div>
    <form method="POST" id="formPinjam">
      <input type="hidden" name="id_buku" id="inputIdBuku">
      <div class="modal-actions">
        <button type="button" class="btn-secondary" onclick="tutupModal()">Batal</button>
        <button type="submit" name="ajukan" class="btn btn-primary">Ya, Ajukan</button>
      </div>
    </form>
  </div>
</div>

<script>
const searchInput    = document.getElementById('searchInput');
const filterKategori = document.getElementById('filterKategori');
const cards          = document.querySelectorAll('.buku-card');
const noResult       = document.getElementById('no-result');
const countLabel     = document.getElementById('buku-count-label');

function filterBuku() {
  const q = searchInput.value.toLowerCase().trim();
  const kat = filterKategori.value.toLowerCase();
  let visible = 0;
  cards.forEach(card => {
    const match = (card.dataset.judul.includes(q) || card.dataset.pengarang.includes(q))
                  && (kat === '' || card.dataset.kategori.toLowerCase() === kat);
    card.style.display = match ? '' : 'none';
    if (match) visible++;
  });
  noResult.style.display = visible === 0 ? 'block' : 'none';
  countLabel.textContent = visible + ' judul buku ditemukan';
}
countLabel.textContent = cards.length + ' judul buku tersedia di perpustakaan';
searchInput.addEventListener('input', filterBuku);
filterKategori.addEventListener('change', filterBuku);

function bukaModal(idBuku, judul) {
  document.getElementById('inputIdBuku').value = idBuku;
  document.getElementById('modalSubText').textContent = '"' + judul + '" — Permintaan akan dikirim ke admin untuk disetujui.';
  document.getElementById('modalPinjam').classList.add('show');
}
function tutupModal() {
  document.getElementById('modalPinjam').classList.remove('show');
}
document.getElementById('modalPinjam').addEventListener('click', function(e) {
  if (e.target === this) tutupModal();
});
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