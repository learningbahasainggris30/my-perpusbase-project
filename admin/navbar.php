<?php // admin/navbar.php
// Ambil foto terbaru dari DB (agar selalu sinkron)
if (isset($_SESSION['admin_id']) && !isset($_SESSION['admin_foto_loaded'])) {
  require_once '../koneksi.php';
  $r = mysqli_fetch_assoc(mysqli_query(
    $koneksi,
    "SELECT foto FROM pengguna WHERE id_pengguna=" . (int)$_SESSION['admin_id']
  ));
  $_SESSION['admin_foto'] = $r['foto'] ?? null;
  $_SESSION['admin_foto_loaded'] = true;
}
$foto_admin = $_SESSION['admin_foto'] ?? null;
?>
<div class="navbar">
  <div class="navbar-left">
    <button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle sidebar">
      <svg viewBox="0 0 24 24"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
    </button>
    <div class="navbar-user-info">
      <div class="navbar-avatar">
        <?php if ($foto_admin && file_exists('../' . $foto_admin)): ?>
          <img src="../<?= htmlspecialchars($foto_admin) ?>?v=<?= time() ?>"
            style="width:34px;height:34px;border-radius:50%;object-fit:cover;" alt="Foto">
        <?php else: ?>
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
            stroke="currentColor" stroke-width="2">
            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
            <circle cx="12" cy="7" r="4" />
          </svg>
        <?php endif; ?>
      </div>
      <div>
        <div class="navbar-greeting">Selamat Datang, <?= htmlspecialchars($_SESSION['admin_nama']) ?>!</div>
        <div class="navbar-role"><?= htmlspecialchars($_SESSION['admin_level']) ?></div>
      </div>
    </div>
  </div>
  <div class="navbar-right">
    <a href="../logout.php" class="navbar-logout">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
        <polyline points="16 17 21 12 16 7"/>
        <line x1="21" y1="12" x2="9" y2="12"/>
      </svg>
      Keluar
    </a>
  </div>
</div>