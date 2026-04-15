<?php // siswa/sidebar_siswa.php ?>
<div class="sidebar">
  <div class="sidebar-brand">
    <div class="sidebar-logo">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
    </div>
    <div>
      <div class="sidebar-brand-name">Perpusbase</div>
      <div class="sidebar-brand-sub">Portal Siswa</div>
    </div>
  </div>
  <div class="sidebar-menu-label">MENU</div>
  <nav class="sidebar-nav">
    <a href="dashboard.php" class="nav-item <?= basename($_SERVER['PHP_SELF'])=='dashboard.php'?'active':'' ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
      <span>Dashboard</span>
    </a>
    <a href="peminjaman.php" class="nav-item <?= basename($_SERVER['PHP_SELF'])=='peminjaman.php'?'active':'' ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
      <span>Katalog Buku</span>
    </a>
    <a href="riwayat_request.php" class="nav-item <?= basename($_SERVER['PHP_SELF'])=='riwayat_request.php'?'active':'' ?>">
      <?php
        $jml_menunggu = mysqli_fetch_row(mysqli_query($koneksi,
          "SELECT COUNT(*) FROM peminjaman_request WHERE id_anggota={$_SESSION['siswa_id']} AND status='menunggu'"))[0];
      ?>
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
      <span>Status Pinjam</span>
      <?php if ($jml_menunggu > 0): ?>
        <span style="background:#f59e0b;color:#fff;font-size:11px;font-weight:700;padding:1px 7px;border-radius:20px;margin-left:auto;"><?= $jml_menunggu ?></span>
      <?php endif; ?>
    </a>
    <a href="pengembalian.php" class="nav-item <?= basename($_SERVER['PHP_SELF'])=='pengembalian.php'?'active':'' ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 1l4 4-4 4"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><path d="M7 23l-4-4 4-4"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>
      <span>Kembalikan Buku</span>
    </a>
    <a href="denda_saya.php" class="nav-item <?= basename($_SERVER['PHP_SELF'])=='denda_saya.php'?'active':'' ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
      <span>Denda Saya</span>
    </a>
    <a href="edit_profil.php" class="nav-item <?= basename($_SERVER['PHP_SELF'])=='edit_profil.php'?'active':'' ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
      <span>Edit Profil</span>
    </a>
  </nav>
</div>
<div class="sidebar-overlay" id="sidebarOverlay"></div>