<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: ../login_admin.php'); exit; }
require_once '../koneksi.php';

$pesan = ''; $tipe = '';

// SETUJUI
if (isset($_GET['setujui'])) {
    $id_req = (int)$_GET['setujui'];
    $req = mysqli_fetch_assoc(mysqli_query($koneksi,
      "SELECT * FROM peminjaman_request WHERE id_request=$id_req AND status='menunggu'"));
    if ($req) {
        $cek_buku = mysqli_fetch_assoc(mysqli_query($koneksi,
          "SELECT stok FROM buku WHERE id_buku={$req['id_buku']}"));
        if ($cek_buku && (int)$cek_buku['stok'] > 0) {
            // Ambil setting denda untuk batas_kembali
            $setting = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM pengaturan_denda LIMIT 1"));
            $maks = $setting ? (int)$setting['maks_pinjam_hari'] : 7;

            $now   = date('Y-m-d H:i:s');
            $batas = date('Y-m-d', strtotime("+$maks days"));

            // Insert transaksi
            mysqli_query($koneksi,
              "INSERT INTO transaksi (id_anggota,id_buku,tgl_pinjam,batas_kembali,status_transaksi)
               VALUES ({$req['id_anggota']},{$req['id_buku']},'$now','$batas','Peminjaman')");
            $id_tr_baru = mysqli_insert_id($koneksi);

            // Kurangi stok 1
            mysqli_query($koneksi, "UPDATE buku SET stok = stok - 1 WHERE id_buku={$req['id_buku']} AND stok > 0");

            // Catat riwayat stok keluar
            $id_adm = (int)$_SESSION['admin_id'];
            mysqli_query($koneksi,
              "INSERT INTO riwayat_stok (id_buku, jenis, jumlah, keterangan, id_admin, id_transaksi)
               VALUES ({$req['id_buku']}, 'keluar', 1, 'Peminjaman disetujui', $id_adm, $id_tr_baru)");

            // Update request
            mysqli_query($koneksi,
              "UPDATE peminjaman_request SET status='disetujui', tgl_diproses='$now',
               id_admin={$_SESSION['admin_id']} WHERE id_request=$id_req");

            $pesan = 'Permintaan disetujui, buku berhasil dipinjamkan.'; $tipe = 'success';
        } else {
            $pesan = 'Stok buku habis, tidak bisa disetujui.'; $tipe = 'error';
        }
    }
}

// TOLAK
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tolak'])) {
    $id_req = (int)$_POST['id_request'];
    $alasan = mysqli_real_escape_string($koneksi, trim($_POST['alasan_penolakan']));
    if ($alasan === '') {
        $pesan = 'Alasan penolakan wajib diisi.'; $tipe = 'error';
    } else {
        $now = date('Y-m-d H:i:s');
        mysqli_query($koneksi,
          "UPDATE peminjaman_request SET status='ditolak', alasan_penolakan='$alasan',
           tgl_diproses='$now', id_admin={$_SESSION['admin_id']}
           WHERE id_request=$id_req AND status='menunggu'");
        $pesan = 'Permintaan berhasil ditolak.'; $tipe = 'success';
    }
}

// Filter tab
$tab = $_GET['tab'] ?? 'menunggu';
$where = in_array($tab, ['menunggu','disetujui','ditolak']) ? "WHERE pr.status='$tab'" : "WHERE pr.status='menunggu'";

$req_list = mysqli_query($koneksi,
  "SELECT pr.*, a.nama_anggota, a.nis, a.kelas, b.judul_buku, b.pengarang
   FROM peminjaman_request pr
   JOIN anggota a ON pr.id_anggota=a.id_anggota
   JOIN buku b ON pr.id_buku=b.id_buku
   $where ORDER BY pr.tgl_request DESC");

$jml_menunggu  = mysqli_fetch_row(mysqli_query($koneksi,"SELECT COUNT(*) FROM peminjaman_request WHERE status='menunggu'"))[0];
$jml_disetujui = mysqli_fetch_row(mysqli_query($koneksi,"SELECT COUNT(*) FROM peminjaman_request WHERE status='disetujui'"))[0];
$jml_ditolak   = mysqli_fetch_row(mysqli_query($koneksi,"SELECT COUNT(*) FROM peminjaman_request WHERE status='ditolak'"))[0];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Permintaan Peminjaman - Admin</title>
<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="../css/responsive-fix.css">
<style>
.tab-bar { display:flex; gap:8px; margin-bottom:20px; }
.tab-btn { padding:8px 20px; border-radius:8px; font-size:14px; font-weight:600; border:none; cursor:pointer; background:#f3f4f6; color:#555; text-decoration:none; display:inline-flex; align-items:center; gap:6px; }
.tab-btn.active { background:#2563eb; color:#fff; }
.tab-btn .tab-count { background:rgba(255,255,255,.25); font-size:11px; padding:1px 7px; border-radius:20px; }
.tab-btn:not(.active) .tab-count { background:#e5e7eb; color:#374151; }
.tab-btn.tab-yellow.active { background:#d97706; }
.tab-btn.tab-green.active  { background:#16a34a; }
.tab-btn.tab-red.active    { background:#ef4444; }

/* Modal tolak */
.modal-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:999; align-items:center; justify-content:center; }
.modal-overlay.show { display:flex; }
.modal-box { background:#fff; border-radius:14px; padding:28px; width:420px; max-width:90vw; box-shadow:0 8px 32px rgba(0,0,0,.18); }
.modal-box h3 { margin:0 0 6px; font-size:16px; }
.modal-box p  { font-size:13px; color:#777; margin-bottom:16px; }
.modal-box textarea { width:100%; padding:10px 14px; border:1px solid #e0e0e0; border-radius:8px; font-size:14px; resize:vertical; outline:none; font-family:inherit; box-sizing:border-box; }
.modal-box textarea:focus { border-color:#ef4444; }
.modal-actions { display:flex; gap:10px; margin-top:16px; justify-content:flex-end; }
.btn-danger { background:#ef4444; color:#fff; padding:9px 18px; border:none; border-radius:8px; font-size:14px; font-weight:600; cursor:pointer; }
.btn-danger:hover { background:#dc2626; }
.btn-cancel { background:#f3f4f6; color:#374151; padding:9px 18px; border:1px solid #e5e7eb; border-radius:8px; font-size:14px; cursor:pointer; }

.req-info { line-height:1.6; }
.req-info strong { color:#111; }
.req-info small  { color:#888; font-size:12px; }
.alasan-box { background:#fee2e2; border-left:3px solid #ef4444; padding:8px 12px; border-radius:6px; font-size:13px; color:#991b1b; margin-top:6px; }
</style>
</head>
<body>
<div class="layout">
  <?php include 'sidebar.php'; ?>
  <div class="main-content">
    <?php include 'navbar.php'; ?>
    <div class="page-content">
      <div class="page-header"><h1>Permintaan Peminjaman</h1></div>
      <?php if ($pesan): ?><div class="alert alert-<?= $tipe ?>"><?= $pesan ?></div><?php endif; ?>

      <!-- Tab -->
      <div class="tab-bar">
        <a href="?tab=menunggu" class="tab-btn tab-yellow <?= $tab==='menunggu'?'active':'' ?>">
          ⏳ Menunggu <span class="tab-count"><?= $jml_menunggu ?></span>
        </a>
        <a href="?tab=disetujui" class="tab-btn tab-green <?= $tab==='disetujui'?'active':'' ?>">
          ✅ Disetujui <span class="tab-count"><?= $jml_disetujui ?></span>
        </a>
        <a href="?tab=ditolak" class="tab-btn tab-red <?= $tab==='ditolak'?'active':'' ?>">
          ❌ Ditolak <span class="tab-count"><?= $jml_ditolak ?></span>
        </a>
      </div>

      <div class="card">
        <div class="card-body">
          <?php if (mysqli_num_rows($req_list) == 0): ?>
            <div class="empty-state"><p>Tidak ada permintaan <?= $tab ?>.</p></div>
          <?php else: ?>
          <table class="table" style="table-layout:fixed;">
            <thead>
              <tr>
                <th style="width:40px;">No</th>
                <th style="width:22%;">Anggota</th>
                <th style="width:22%;">Buku</th>
                <th style="width:115px;">Tgl Request</th>
                <?php if ($tab === 'menunggu'): ?>
                  <th>Aksi</th>
                <?php elseif ($tab === 'ditolak'): ?>
                  <th>Alasan Penolakan</th>
                  <th style="width:115px;">Tgl Diproses</th>
                <?php else: ?>
                  <th style="width:115px;">Tgl Disetujui</th>
                <?php endif; ?>
              </tr>
            </thead>
            <tbody>
              <?php $no=1; while($r=mysqli_fetch_assoc($req_list)): ?>
              <tr>
                <td><?= $no++ ?></td>
                <td>
                  <div class="req-info">
                    <strong title="<?= htmlspecialchars($r['nama_anggota']) ?>"><?= htmlspecialchars($r['nama_anggota']) ?></strong><br>
                    <small>NIS: <?= $r['nis'] ?> &middot; Kelas <?= $r['kelas'] ?></small>
                  </div>
                </td>
                <td>
                  <div class="req-info">
                    <strong title="<?= htmlspecialchars($r['judul_buku']) ?>" class="text-truncate"><?= htmlspecialchars($r['judul_buku']) ?></strong><br>
                    <small class="text-truncate" style="display:block;"><?= htmlspecialchars($r['pengarang']) ?></small>
                  </div>
                </td>
                <td style="white-space:nowrap;"><?= date('d/m/Y H:i', strtotime($r['tgl_request'])) ?></td>
                <?php if ($tab === 'menunggu'): ?>
                <td>
                  <div style="display:flex;gap:6px;">
                    <a href="?setujui=<?= $r['id_request'] ?>&tab=menunggu"
                       class="btn btn-sm btn-primary"
                       onclick="return confirm('Setujui permintaan ini? Buku akan langsung dipinjamkan.')">
                      ✅ Setujui
                    </a>
                    <button class="btn btn-sm btn-danger"
                            onclick="bukaTolak(<?= $r['id_request'] ?>, '<?= addslashes(htmlspecialchars($r['nama_anggota'])) ?>', '<?= addslashes(htmlspecialchars($r['judul_buku'])) ?>')">
                      ❌ Tolak
                    </button>
                  </div>
                </td>
                <?php elseif ($tab === 'ditolak'): ?>
                <td>
                  <div class="alasan-box" title="<?= htmlspecialchars($r['alasan_penolakan']) ?>" style="overflow:hidden;text-overflow:ellipsis;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;"><?= htmlspecialchars($r['alasan_penolakan']) ?></div>
                </td>
                <td style="white-space:nowrap;"><?= $r['tgl_diproses'] ? date('d/m/Y H:i', strtotime($r['tgl_diproses'])) : '-' ?></td>
                <?php else: ?>
                <td style="white-space:nowrap;"><?= $r['tgl_diproses'] ? date('d/m/Y H:i', strtotime($r['tgl_diproses'])) : '-' ?></td>
                <?php endif; ?>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
          <?php endif; ?>
        </div>
      </div>

    </div>
  </div>
</div>

<!-- Modal Tolak -->
<div class="modal-overlay" id="modalTolak">
  <div class="modal-box">
    <h3>❌ Tolak Permintaan</h3>
    <p id="modalTolakInfo">Pastikan kamu sudah mengisi alasan penolakan.</p>
    <form method="POST">
      <input type="hidden" name="id_request" id="inputReqId">
      <textarea name="alasan_penolakan" rows="4" placeholder="Tulis alasan penolakan..." required></textarea>
      <div class="modal-actions">
        <button type="button" class="btn-cancel" onclick="tutupTolak()">Batal</button>
        <button type="submit" name="tolak" class="btn-danger">Tolak Permintaan</button>
      </div>
    </form>
  </div>
</div>

<script>
function bukaTolak(id, nama, judul) {
  document.getElementById('inputReqId').value = id;
  document.getElementById('modalTolakInfo').textContent = nama + ' meminta buku "' + judul + '"';
  document.getElementById('modalTolak').classList.add('show');
}
function tutupTolak() {
  document.getElementById('modalTolak').classList.remove('show');
}
document.getElementById('modalTolak').addEventListener('click', function(e){
  if (e.target === this) tutupTolak();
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