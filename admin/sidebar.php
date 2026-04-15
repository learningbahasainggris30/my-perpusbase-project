<?php // admin/sidebar.php ?>
<div class="sidebar">
  <div class="sidebar-brand">
    <div class="sidebar-logo">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
    </div>
    <div>
      <div class="sidebar-brand-name">Perpusbase</div>
      <div class="sidebar-brand-sub">Panel Admin</div>
    </div>
  </div>
  <div class="sidebar-menu-label">MENU</div>
  <nav class="sidebar-nav">
    <a href="dashboard.php" class="nav-item <?= basename($_SERVER['PHP_SELF'])=='dashboard.php'?'active':'' ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
      <span>Dashboard</span>
    </a>
    <a href="data_buku.php" class="nav-item <?= basename($_SERVER['PHP_SELF'])=='data_buku.php'?'active':'' ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
      <span>Data Buku</span>
    </a>
    <a href="riwayat_stok.php" class="nav-item <?= basename($_SERVER['PHP_SELF'])=='riwayat_stok.php'?'active':'' ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
      <span>Riwayat Stok</span>
    </a>
    <a href="kelola_anggota.php" class="nav-item <?= basename($_SERVER['PHP_SELF'])=='kelola_anggota.php'?'active':'' ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
      <span>Kelola Anggota</span>
    </a>
    <a href="permintaan_pinjam.php" class="nav-item <?= basename($_SERVER['PHP_SELF'])=='permintaan_pinjam.php'?'active':'' ?>">
      <?php
        $jml_req = mysqli_fetch_row(mysqli_query($koneksi,
          "SELECT COUNT(*) FROM peminjaman_request WHERE status='menunggu'"))[0];
      ?>
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/><line x1="6" y1="1" x2="6" y2="4"/><line x1="10" y1="1" x2="10" y2="4"/><line x1="14" y1="1" x2="14" y2="4"/></svg>
      <span>Permintaan Pinjam</span>
      <?php if ($jml_req > 0): ?>
        <span style="background:#ef4444;color:#fff;font-size:11px;font-weight:700;padding:1px 7px;border-radius:20px;margin-left:auto;"><?= $jml_req ?></span>
      <?php endif; ?>
    </a>
    <a href="transaksi.php" class="nav-item <?= basename($_SERVER['PHP_SELF'])=='transaksi.php'?'active':'' ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 1l4 4-4 4"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><path d="M7 23l-4-4 4-4"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>
      <span>Transaksi</span>
    </a>
    <a href="kas_denda.php" class="nav-item <?= basename($_SERVER['PHP_SELF'])=='kas_denda.php'?'active':'' ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
      <span>Kas Denda</span>
    </a>
    <a href="cetak_laporan.php" class="nav-item <?= basename($_SERVER['PHP_SELF'])=='cetak_laporan.php'?'active':'' ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
      <span>Cetak Laporan</span>
    </a>
    <a href="edit_profil.php" class="nav-item <?= basename($_SERVER['PHP_SELF'])=='edit_profil.php'?'active':'' ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
      <span>Edit Profil</span>
    </a>
  </nav>
</div>
<div class="sidebar-overlay" id="sidebarOverlay"></div>