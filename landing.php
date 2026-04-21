<?php
require_once 'koneksi.php';

$sql_popular = "
    SELECT
        b.id_buku,
        b.judul_buku,
        b.pengarang,
        b.gambar_buku,
        b.stok,
        k.nama_kategori
    FROM buku b
    LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
    ORDER BY b.id_buku DESC
    LIMIT 8
";
$result_popular = mysqli_query($koneksi, $sql_popular);
$books_popular  = $result_popular ? mysqli_fetch_all($result_popular, MYSQLI_ASSOC) : [];

$result_total = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM buku");
$row_total    = $result_total ? mysqli_fetch_assoc($result_total) : null;
$total_buku   = $row_total ? (int)$row_total['total'] : 0;

$url_katalog = 'katalog_siswa.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Perpustakaan Modern</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Roboto:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/landing.css" />
  <link rel="stylesheet" href="css/queries-laptop.css">
<link rel="stylesheet" href="css/queries-tablet.css">
<link rel="stylesheet" href="css/queries-handphone.css">
</head>
<body>

  <nav class="navbar" id="navbar">
    <div class="nav-inner">
      <a href="#hero" class="nav-logo">
        <div class="nav-logo-icon">
          <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.966 8.966 0 00-6 2.292m0-14.25v14.25"/></svg>
        </div>
        <span class="nav-logo-text">Perpusbase</span>
      </a>
      <div class="nav-links">
        <a href="#hero" class="nav-link">Beranda</a>
        <a href="#tata-tertib" class="nav-link">Tentang</a>
        <a href="#popular" class="nav-link">Katalog</a>
      </div>
      <a href="index.php" class="nav-cta">
        <button class="btn btn-gold" style="padding:0.5rem 1.25rem;">Masuk</button>
      </a>
      <button class="mobile-toggle" id="mobile-toggle" aria-label="Toggle menu">
        <svg id="icon-menu" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="#2F2F2F" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
        <svg id="icon-close" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="#2F2F2F" stroke-width="2" style="display:none;"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
      </button>
    </div>
    <div class="mobile-menu" id="mobile-menu">
      <a href="#hero" class="nav-link">Beranda</a>
        <a href="#tata-tertib" class="nav-link">Tentang</a>
        <a href="#popular" class="nav-link">Katalog</a>
      <div class="mobile-cta">
        <a href="index.php">
        <button class="btn-mobile-gold">Masuk</button>
        </a>
      </div>
    </div>
  </nav>

  <main>
    <!-- HERO -->
    <section id="hero" class="grain-overlay">
      <div class="hero-bg">
        <img src="image/hero-bg.jpg" alt="Reading Room">
        <div class="hero-bg-overlay-l"></div>
        <div class="hero-bg-overlay-b"></div>
      </div>
      <div class="hero-content">
        <div class="hero-inner">
          <h1 class="hero-title fade-up">Jelajahi<br>Dunia<br><span class="hero-title-accent">Digital</span></h1>
          <p class="hero-desc fade-up">Akses ribuan koleksi literatur, fiksi, dan ilmu pengetahuan secara digital. Masuk sebagai siswa untuk mulai meminjam buku hari ini.</p>
          <div class="hero-cta fade-up">
            <a href="#popular" class="btn btn-gold">Explore Buku <svg class="btn-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg></a>
            <!-- <a href="#cta" class="btn btn-ghost">Daftar Member</a> -->
          </div>
        </div>
      </div>
      <div class="scroll-hint">
        <!-- <span class="scroll-hint-text">Scroll</span> -->
        <div class="scroll-hint-line"></div>
      </div>
    </section>

    <!-- TATA TERTIB -->
    <section id="tata-tertib">
      <div class="container">
        <div class="tata-tertib-header text-center fade-up">
          <!-- <span class="section-label">Tata Tertib</span> -->
          <h2 class="section-title">Nyaman untuk Semua</h2>
          <p class="section-desc">Kami menjaga lingkungan yang kondusif agar setiap pengunjung dapat menikmati waktu membaca dengan tenang.</p>
        </div>
        <div class="rules-grid">
          <div class="rule-card fade-up">
            <div class="rule-icon rule-icon-green"><svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="#6E8C69" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z"/></svg></div>
            <h3 class="rule-title">Jaga Ketenangan</h3>
            <p class="rule-desc">Matikan atau senyapkan ponsel saat berada di area baca utama. Gunakan bisikan jika perlu berkomunikasi.</p>
          </div>
          <div class="rule-card fade-up">
            <div class="rule-icon rule-icon-gold"><svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="#D8A23A" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707"/></svg></div>
            <h3 class="rule-title">Rawat Koleksi</h3>
            <p class="rule-desc">Kembalikan buku ke tempat semula setelah digunakan. Laporkan kerusakan kepada petugas agar segera ditangani.</p>
          </div>
          <div class="rule-card fade-up">
            <div class="rule-icon rule-icon-dark"><svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="#2F2F2F" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div>
            <h3 class="rule-title">Daftarkan Diri</h3>
            <p class="rule-desc">Pengunjung wajib memiliki kartu anggota untuk meminjam buku. Kunjungi meja resepsionis untuk mendaftar secara gratis.</p>
          </div>
        </div>
      </div>
    </section>

    <!-- RECOMMENDATION -->
    <section id="recommendation" class="grain-overlay">
      <div class="rec-bg-blob" style="top:-3rem;left:-3rem;width:16rem;height:16rem;background:rgba(110,140,105,0.2);"></div>
      <div class="rec-bg-blob" style="bottom:-3rem;right:-3rem;width:16rem;height:16rem;background:rgba(216,162,58,0.2);"></div>
      <div class="container rec-inner">
        <div class="rec-layout">
          <div class="rec-cover fade-up">
            <img src="https://images.unsplash.com/photo-1544947950-fa07a98d237f?w=400&q=80" alt="Sapiens">
            <div class="rec-cover-overlay"></div>
          </div>
          <div class="fade-up">
            <span class="rec-label">Rekomendasi Minggu Ini</span>
            <h2 class="rec-title">Sapiens: Riwayat<br>Singkat Umat Manusia</h2>
            <p class="rec-author">Yuval Noah Harari</p>
            <p class="rec-desc">Sebuah perjalanan melalui sejarah umat manusia — dari Homo sapiens primitif hingga era digital. Buku yang mengubah cara pandang jutaan pembaca di seluruh dunia.</p>
            <div class="rec-tags">
              <span class="rec-tag">Sejarah</span>
              <span class="rec-tag">Ilmu Pengetahuan</span>
              <span class="rec-tag">Filsafat</span>
            </div>
            <div class="rec-rating">
              <div class="rec-stars">
                <svg class="star-icon" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                <svg class="star-icon" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                <svg class="star-icon" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                <svg class="star-icon" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                <svg class="star-icon" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
              </div>
              <span class="rec-rating-text">4.8 dari 1.234 ulasan</span>
            </div>
            <!-- <button class="btn btn-tyle="margin-top:1.5rem;">Pinjam Sekarang <svg class="btn-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg></button> -->
          </div>
        </div>
      </div>
    </section>

    <!-- CTA MEMBERSHIP -->
    <!-- <section id="cta" class="grain-overlay">
      <div class="cta-bg"><img src="https://images.unsplash.com/photo-1481627834876-b7833e8f5570?w=1600&q=80" alt="Library"></div>
      <div class="container cta-inner">
        <div class="cta-header text-center fade-up">
          <span class="section-label">Keanggotaan</span>
          <h2 class="section-title">Bergabung &amp; Dapatkan<br>Akses Penuh</h2>
          <p class="cta-desc">Daftar sebagai anggota dan nikmati akses ke seluruh koleksi, ruang baca premium, serta event eksklusif sepanjang tahun.</p>
        </div>
        <div class="pricing-grid">
          <div class="pricing-card fade-up">
            <div class="pricing-tier">Gratis</div>
            <div class="pricing-price">Rp 0</div>
            <div class="pricing-period">per bulan</div>
            <ul class="pricing-features">
              <li class="pricing-feature"><svg class="feature-check" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>Akses ruang baca</li>
              <li class="pricing-feature"><svg class="feature-check" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>Pinjam 2 buku/bulan</li>
              <li class="pricing-feature pricing-feature-disabled"><svg class="feature-cross" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>Event eksklusif</li>
            </ul>
            <button class="btn btn-outline btn-full">Mulai Gratis</button>
          </div>
          <div class="pricing-card pricing-card-featured fade-up">
            <div class="pricing-top-badge">Terpopuler</div>
            <div class="pricing-tier pricing-tier-light">Premium</div>
            <div class="pricing-price pricing-price-light">Rp 29K</div>
            <div class="pricing-period pricing-period-light">per bulan</div>
            <ul class="pricing-features">
              <li class="pricing-feature pricing-feature-light"><svg class="feature-check feature-check-light" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>Akses ruang baca premium</li>
              <li class="pricing-feature pricing-feature-light"><svg class="feature-check feature-check-light" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>Pinjam 10 buku/bulan</li>
              <li class="pricing-feature pricing-feature-light"><svg class="feature-check feature-check-light" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>Akses semua event</li>
            </ul>
            <button class="btn btn-gold btn-full">Pilih Premium</button>
          </div>
          <div class="pricing-card fade-up">
            <div class="pricing-tier">Institusi</div>
            <div class="pricing-price">Custom</div>
            <div class="pricing-period">hubungi kami</div>
            <ul class="pricing-features">
              <li class="pricing-feature"><svg class="feature-check" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>Multi-pengguna</li>
              <li class="pricing-feature"><svg class="feature-check" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>Laporan bulanan</li>
              <li class="pricing-feature"><svg class="feature-check" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>Dukungan prioritas</li>
            </ul>
            <button class="btn btn-outline btn-full">Hubungi Kami</button>
          </div>
        </div>
      </div>
    </section> -->

    <!-- POPULAR BOOKS -->
<section id="popular">
  <div class="container">
 
    <!-- Header -->
    <div class="popular-header fade-up">
      <div class="popular-header-left">
        <h2 class="section-title">Buku Terpopuler</h2>
        <p class="popular-sub"><?= $total_buku ?> judul tersedia di perpustakaan</p>
      </div>
      <a href="index.php" class="popular-see-all">
        Masuk
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24"
             stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round"
                d="M17 8l4 4m0 0l-4 4m4-4H3"/>
        </svg>
      </a>
    </div>
 
    <!-- Grid buku -->
    <div class="books-grid">
 
      <?php if (empty($books_popular)): ?>
        <!-- Kosong: tampilkan placeholder -->
        <div class="books-empty fade-up">
          <svg width="48" height="48" fill="none" viewBox="0 0 24 24"
               stroke="#6F6F6F" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3
                     .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6
                     2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18
                     3 .512v14.25A8.987 8.987 0 0018 18a8.966 8.966 0
                     00-6 2.292m0-14.25v14.25"/>
          </svg>
          <p>Belum ada buku yang ditambahkan.</p>
        </div>
 
      <?php else: ?>
 
        <?php foreach ($books_popular as $book):
          $img_src = !empty($book['gambar_buku']) ? htmlspecialchars(gambar_src($book['gambar_buku'])) : '';
 
          $stok_val     = (int)($book['stok'] ?? 0);
          $is_tersedia  = ($stok_val > 0);
          $is_menipis   = ($stok_val > 0 && $stok_val <= 2);
          $kategori     = htmlspecialchars($book['nama_kategori'] ?? '-');
          $judul        = htmlspecialchars($book['judul_buku']);
          $pengarang    = htmlspecialchars($book['pengarang']);
          $id           = (int)$book['id_buku'];
        ?>
 
        <div class="book-card fade-up">
 
          <!-- Cover -->
          <div class="book-cover">
            <?php if ($img_src): ?>
              <img src="<?= $img_src ?>" alt="<?= $judul ?>">
            <?php else: ?>
              <!-- Placeholder jika gambar kosong -->
              <div class="book-cover-placeholder">
                <svg width="40" height="40" fill="none" viewBox="0 0 24 24"
                     stroke="#BDBDBD" stroke-width="1.5">
                  <path stroke-linecap="round" stroke-linejoin="round"
                        d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3
                           .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6
                           2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18
                           3 .512v14.25A8.987 8.987 0 0018 18a8.966 8.966 0
                           00-6 2.292m0-14.25v14.25"/>
                </svg>
              </div>
            <?php endif; ?>
          </div>
 
          <!-- Info -->
        <div class="deksripsi-wrap">
          <div class="book-title"><?= $judul ?></div>
          <!-- <div class="book-author"><?= $pengarang ?></div> -->
 
          <div class="book-meta">
            <!-- <span class="book-kategori"><?= $kategori ?></span> -->
            <?php if ($stok_val == 0): ?>
              <span class="pill-borrowed">Stok Habis</span>
            <?php elseif ($is_menipis): ?>
              <span class="pill-available" style="background:#fef9c3;color:#a16207;">Stok Menipis (<?= $stok_val ?>)</span>
            <?php else: ?>
              <span class="pill-available">Tersedia (<?= $stok_val ?>)</span>
            <?php endif; ?>
          </div>
        </div>
 
          <!-- Tombol aksi -->
          <!-- <div class="book-actions">
            <a href="katalog.php?detail=<?= $id ?>" class="btn-book-detail">
              <svg width="14" height="14" fill="none" viewBox="0 0 24 24"
                   stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0
                         8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542
                         7-4.477 0-8.268-2.943-9.542-7z"/>
              </svg>
              Detail
            </a>
            <?php if ($is_tersedia): ?>
              <a href="katalog.php?pinjam=<?= $id ?>" class="btn-book-pinjam">
                Pinjam
              </a>
            <?php else: ?>
              <span class="btn-book-disabled">Dipinjam</span>
            <?php endif; ?>
          </div> -->
 
        </div><!-- /.book-card -->
 
        <?php endforeach; ?>
 
      <?php endif; ?>
    </div><!-- /.books-grid -->
 
  </div>
</section>

    <!-- EVENTS -->
    <!-- <section id="events">
      <div class="container">
        <div class="events-header text-center fade-up">
          <span class="section-label">Agenda</span>
          <h2 class="section-title">Event Mendatang</h2>
          <p class="section-desc">Bergabunglah dalam berbagai kegiatan literasi, diskusi buku, dan workshop menarik bersama komunitas kami.</p>
        </div>
        <div class="events-grid">
          <div class="event-card fade-up"><div class="event-img-wrapper"><img class="event-img" src="https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=400&q=80" alt="Workshop"></div><div class="event-body"><div class="event-meta"><span class="badge badge-gold">Workshop</span><span class="event-date">15 Mar 2026</span></div><h3 class="event-title">Workshop Menulis Kreatif bersama Dee Lestari</h3><p class="event-desc">Pelajari teknik menulis fiksi dari salah satu penulis bestseller Indonesia dalam sesi interaktif 3 jam.</p><div class="event-footer"><span class="event-location">📍 Ruang Seminar A</span><button class="event-link">Daftar →</button></div></div></div>
          <div class="event-card fade-up"><div class="event-img-wrapper"><img class="event-img" src="https://images.unsplash.com/photo-1475721027785-f74eccf877e2?w=400&q=80" alt="Book Club"></div><div class="event-body"><div class="event-meta"><span class="badge badge-green">Book Club</span><span class="event-date">22 Mar 2026</span></div><h3 class="event-title">Diskusi Buku: "Atomic Habits" — Bangun Kebiasaan Baik</h3><p class="event-desc">Diskusi mendalam tentang strategi membangun kebiasaan baik dan meninggalkan kebiasaan buruk.</p><div class="event-footer"><span class="event-location">📍 Area Komunitas</span><button class="event-link">Daftar →</button></div></div></div>
          <div class="event-card fade-up"><div class="event-img-wrapper"><img class="event-img" src="https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=400&q=80" alt="Pameran"></div><div class="event-body"><div class="event-meta"><span class="badge badge-amber">Pameran</span><span class="event-date">1–7 Apr 2026</span></div><h3 class="event-title">Pameran Foto: "Buku &amp; Ruang" — Karya Fotografer Lokal</h3><p class="event-desc">Nikmati karya 20 fotografer lokal yang mengabadikan keindahan ruang baca dan momen membaca.</p><div class="event-footer"><span class="event-location">📍 Galeri Utama</span><button class="event-link">Info →</button></div></div></div>
          <div class="event-card fade-up"><div class="event-img-wrapper"><img class="event-img" src="https://images.unsplash.com/photo-1524178232363-1fb2b075b655?w=400&q=80" alt="Seminar"></div><div class="event-body"><div class="event-meta"><span class="badge badge-violet">Seminar</span><span class="event-date">12 Apr 2026</span></div><h3 class="event-title">Literasi Digital: Membaca Cerdas di Era Informasi</h3><p class="event-desc">Seminar tentang keterampilan membaca kritis dan memilah informasi di tengah banjir konten digital.</p><div class="event-footer"><span class="event-location">📍 Online &amp; Offline</span><button class="event-link">Daftar →</button></div></div></div>
        </div>
        <div class="events-cta"><a href="#" class="btn btn-outline">Lihat Semua Event <svg class="btn-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg></a></div>
      </div>
    </section> -->

    <!-- CATEGORY -->
    <!-- <section id="category">
      <div class="container">
        <div class="category-header text-center fade-up">
          <span class="section-label">Koleksi</span>
          <h2 class="section-title">Jelajahi Kategori</h2>
        </div>
        <div class="category-grid">
          <div class="category-card fade-up"><div class="category-emoji-wrap bg-rose">📖</div><div class="category-name">Sastra &amp; Fiksi</div><div class="category-count">8.240 judul</div></div>
          <div class="category-card fade-up"><div class="category-emoji-wrap bg-blue">🔬</div><div class="category-name">Sains &amp; Teknologi</div><div class="category-count">6.530 judul</div></div>
          <div class="category-card fade-up"><div class="category-emoji-wrap bg-amber">💼</div><div class="category-name">Bisnis &amp; Karier</div><div class="category-count">5.920 judul</div></div>
          <div class="category-card fade-up"><div class="category-emoji-wrap bg-violet">🧘</div><div class="category-name">Pengembangan Diri</div><div class="category-count">4.180 judul</div></div>
          <div class="category-card fade-up"><div class="category-emoji-wrap bg-green">🌍</div><div class="category-name">Sejarah &amp; Budaya</div><div class="category-count">7.650 judul</div></div>
          <div class="category-card fade-up"><div class="category-emoji-wrap bg-gold">🎨</div><div class="category-name">Seni &amp; Desain</div><div class="category-count">3.290 judul</div></div>
        </div>
      </div>
    </section> -->

    <!-- TESTIMONIALS -->
    <!-- <section id="testimonials">
      <div class="container">
        <div class="testimonials-header text-center fade-up">
          <span class="section-label">Testimoni</span>
          <h2 class="section-title">Apa Kata Mereka</h2>
        </div>
        <div class="testimonials-grid">
          <div class="testimonial-card fade-up"><div class="testimonial-stars"><svg class="star-icon" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg><svg class="star-icon" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg><svg class="star-icon" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg><svg class="star-icon" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg><svg class="star-icon" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg></div><p class="testimonial-text">"Perpustakaan ini benar-benar mengubah cara saya menikmati membaca. Koleksinya lengkap, ruangannya nyaman, dan staffnya sangat membantu."</p><div class="testimonial-author"><div class="author-avatar avatar-green">AR</div><div><div class="author-name">Andi Ramadhan</div><div class="author-role">Anggota Premium</div></div></div></div>
          <div class="testimonial-card fade-up"><div class="testimonial-stars"><svg class="star-icon" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg><svg class="star-icon" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg><svg class="star-icon" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg><svg class="star-icon" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg><svg class="star-icon" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg></div><p class="testimonial-text">"Event-event yang diselenggarakan sangat berkualitas. Saya sudah mengikuti 5 workshop dan semuanya memberikan ilmu yang berharga."</p><div class="testimonial-author"><div class="author-avatar avatar-gold">SW</div><div><div class="author-name">Sari Wulandari</div><div class="author-role">Anggota 3 Tahun</div></div></div></div>
          <div class="testimonial-card fade-up"><div class="testimonial-stars"><svg class="star-icon" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg><svg class="star-icon" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg><svg class="star-icon" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg><svg class="star-icon" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg><svg class="star-icon" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg></div><p class="testimonial-text">"Sebagai orang tua, saya sangat mengapresiasi program literasi untuk anak-anak. Anak saya jadi semakin cinta membaca sejak sering diajak ke sini."</p><div class="testimonial-author"><div class="author-avatar avatar-dark">RP</div><div><div class="author-name">Rini Puspita</div><div class="author-role">Anggota Keluarga</div></div></div></div>
        </div>
      </div>
    </section>
  </main> -->

  <footer id="footer">
    <div class="container">
      <div class="footer-grid">
        <div class="footer-brand">
          <div class="footer-logo">
            <div class="footer-logo-icon"><svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.966 8.966 0 00-6 2.292m0-14.25v14.25"/></svg></div>
            <span class="footer-logo-text">Perpusbase</span>
          </div>
          <p class="footer-tagline">Ruang tumbuh bersama buku. Perpustakaan modern dengan koleksi lengkap dan komunitas yang hangat sejak 2010.</p>
          <div class="footer-socials">
            <a href="#" class="social-btn" aria-label="Facebook"><svg width="16" height="16" viewBox="0 0 24 24" fill="white"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg></a>
            <a href="#" class="social-btn" aria-label="Instagram"><svg width="16" height="16" viewBox="0 0 24 24" fill="white"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg></a>
          </div>
        </div>
        <div>
          <div class="footer-col-title">Layanan</div>
          <ul class="footer-links">
            <li><a href="#" class="footer-link">Katalog Buku</a></li>
            <li><a href="#" class="footer-link">Ruang Baca</a></li>
            <li><a href="#" class="footer-link">Peminjaman</a></li>
            <li><a href="#" class="footer-link">Event &amp; Workshop</a></li>
          </ul>
        </div>
        <div>
          <div class="footer-col-title">Informasi</div>
          <ul class="footer-links">
            <li><a href="#" class="footer-link">Tentang Kami</a></li>
            <li><a href="#" class="footer-link">Jam Operasional</a></li>
            <li><a href="#" class="footer-link">Keanggotaan</a></li>
            <li><a href="#" class="footer-link">Kontak</a></li>
          </ul>
        </div>
      </div>
      <div class="footer-bottom">
        <span class="footer-copy">© 2026 Perpustakaan. Semua hak dilindungi.</span>
        <div class="footer-address">
          <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
          Jl. Mayorkusmanto No. 1, Klaten, Jawa Tengah
        </div>
      </div>
    </div>
  </footer>

  <script>
    const navbar = document.getElementById('navbar');
    window.addEventListener('scroll', () => { navbar.classList.toggle('scrolled', window.scrollY > 100); }, { passive: true });
    const toggle = document.getElementById('mobile-toggle');
    const menu = document.getElementById('mobile-menu');
    const iconMenu = document.getElementById('icon-menu');
    const iconClose = document.getElementById('icon-close');
    let menuOpen = false;
    toggle.addEventListener('click', () => {
      menuOpen = !menuOpen;
      menu.classList.toggle('open', menuOpen);
      iconMenu.style.display = menuOpen ? 'none' : 'block';
      iconClose.style.display = menuOpen ? 'block' : 'none';
    });
    menu.querySelectorAll('a').forEach(link => {
      link.addEventListener('click', () => {
        menuOpen = false;
        menu.classList.remove('open');
        iconMenu.style.display = 'block';
        iconClose.style.display = 'none';
      });
    });
    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => { if (entry.isIntersecting) { entry.target.classList.add('visible'); observer.unobserve(entry.target); } });
    }, { threshold: 0.12 });
    document.querySelectorAll('.fade-up').forEach(el => observer.observe(el));
  </script>
</body>
</html>