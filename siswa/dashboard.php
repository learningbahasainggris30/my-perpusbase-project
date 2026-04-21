<?php
// siswa/dashboard.php
session_start();
if (!isset($_SESSION['siswa_id'])) {
  header('Location: ../login_siswa.php');
  exit;
}
require_once '../koneksi.php';

$id_siswa = (int)$_SESSION['siswa_id'];
$buku_tersedia = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(*) FROM buku WHERE stok > 0"))[0];
$sedang_pinjam = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(*) FROM transaksi WHERE id_anggota=$id_siswa AND status_transaksi='Peminjaman'"))[0];
$sudah_kembali = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(*) FROM transaksi WHERE id_anggota=$id_siswa AND status_transaksi='Pengembalian'"))[0];
$total_denda_saya = mysqli_fetch_row(mysqli_query($koneksi,"SELECT COALESCE(SUM(denda),0) FROM transaksi WHERE id_anggota=$id_siswa AND status_denda='belum' AND denda>0"))[0];

$riwayat = mysqli_query(
  $koneksi,
  "SELECT t.*,b.judul_buku FROM transaksi t JOIN buku b ON t.id_buku=b.id_buku
   WHERE t.id_anggota=$id_siswa ORDER BY t.id_transaksi DESC LIMIT 5"
);
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Dashboard Siswa</title>
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/responsive-fix.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
  <style>
    /* Trend Section */
    .trend-header {
      display: flex; align-items: center; justify-content: space-between;
      flex-wrap: wrap; gap: 12px;
    }
    .trend-header h3 { margin: 0; }
    .trend-tabs {
      display: inline-flex; background: #f1f5f9; border-radius: 8px; padding: 3px; gap: 2px;
    }
    .trend-tab {
      padding: 6px 16px; font-size: 13px; font-weight: 600; color: #64748b;
      border: none; background: none; border-radius: 6px; cursor: pointer;
      transition: all .2s;
    }
    .trend-tab:hover { color: #334155; }
    .trend-tab.active {
      background: var(--blue, #2563eb); color: #fff; box-shadow: 0 1px 3px rgba(37,99,235,.25);
    }
    .trend-summary {
      display: flex; gap: 16px; margin-bottom: 18px; flex-wrap: wrap;
    }
    .trend-stat {
      display: flex; align-items: center; gap: 10px;
      padding: 10px 16px; border-radius: 10px;
      background: #f8fafc; border: 1px solid #e2e8f0; flex: 1; min-width: 180px;
    }
    .trend-stat-icon {
      width: 36px; height: 36px; border-radius: 8px; display: flex;
      align-items: center; justify-content: center; font-size: 16px; flex-shrink: 0;
    }
    .trend-stat-icon.blue  { background: #dbeafe; }
    .trend-stat-icon.amber { background: #fef3c7; }
    .trend-stat-info { display: flex; flex-direction: column; }
    .trend-stat-num  { font-size: 18px; font-weight: 700; color: #1e293b; line-height: 1.2; }
    .trend-stat-label{ font-size: 12px; color: #64748b; }
    .chart-container {
      position: relative; width: 100%; max-height: 320px;
    }
    .trend-empty {
      text-align: center; padding: 48px 20px; color: #94a3b8;
    }
    .trend-empty-icon { font-size: 40px; margin-bottom: 10px; opacity: .6; }
    .trend-empty-text { font-size: 14px; }
    .trend-loading {
      text-align: center; padding: 48px 20px; color: #94a3b8; font-size: 14px;
    }
    .trend-loading .spinner {
      display: inline-block; width: 24px; height: 24px;
      border: 3px solid #e2e8f0; border-top-color: var(--blue, #2563eb);
      border-radius: 50%; animation: spin .6s linear infinite;
      margin-bottom: 10px;
    }
    @keyframes spin { to { transform: rotate(360deg); } }
  </style>
</head>

<body>
  <div class="layout">
    <?php include 'sidebar_siswa.php'; ?>
    <div class="main-content">
      <?php include 'navbar_siswa.php'; ?>
      <div class="page-content">
        <div class="page-header">
          <h1>Dashboard Siswa</h1>
          <p>Selamat datang, <?= $_SESSION['siswa_nama'] ?>!</p>
        </div>
        <div class="stats-grid">
          <div class="stat-card">
            <div class="stat-icon">
              <div class="stat-v2-icon stat-icon-blue">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" />
                  <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z" />
                </svg>
              </div>
            </div>
            <div class="stat-info"><span class="stat-num"><?= $buku_tersedia ?></span><span class="stat-label">Buku Tersedia</span></div>
          </div>
          <div class="stat-card">
            <div class="stat-icon">
              <div class="stat-v2-icon stat-icon-orange">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <polyline points="9 11 12 14 22 4" />
                  <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
                </svg>
              </div>
            </div>
            <div class="stat-info"><span class="stat-num"><?= $sedang_pinjam ?></span><span class="stat-label">Sedang Dipinjam</span></div>
          </div>
          <div class="stat-card">
            <div class="stat-icon">
              <div class="stat-v2-icon stat-icon-green">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <polyline points="9 11 12 14 22 4" />
                  <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
                </svg>
              </div>
            </div>
            <div class="stat-info"><span class="stat-num"><?= $sudah_kembali ?></span><span class="stat-label">Sudah Dikembalikan</span></div>
          </div>
          <div class="stat-card">
            <div class="stat-icon">
              <div class="stat-v2-icon stat-icon-red">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
              </div>
            </div>
            <div class="stat-info">
              <span class="stat-num" style="font-size:16px">Rp <?= number_format($total_denda_saya,0,',','.') ?></span>
              <span class="stat-label">Total Denda</span>
            </div>
          </div>
        </div>

        <!-- ===== TREND PEMINJAMAN ===== -->
        <div class="card mt-24">
          <div class="card-header trend-header">
            <h3>📊 Trend Peminjaman</h3>
            <div class="trend-tabs" id="trendTabs">
              <button class="trend-tab" data-periode="minggu">Minggu Ini</button>
              <button class="trend-tab active" data-periode="bulan">Bulan Ini</button>
              <button class="trend-tab" data-periode="tahun">Tahun Ini</button>
            </div>
          </div>
          <div class="card-body">
            <!-- Summary -->
            <div class="trend-summary" id="trendSummary">
              <div class="trend-stat">
                <div class="trend-stat-icon blue">📚</div>
                <div class="trend-stat-info">
                  <span class="trend-stat-num" id="trendTotal">-</span>
                  <span class="trend-stat-label">Total Peminjaman</span>
                </div>
              </div>
              <div class="trend-stat">
                <div class="trend-stat-icon amber">🏆</div>
                <div class="trend-stat-info">
                  <span class="trend-stat-num" id="trendTop" style="font-size:15px;">-</span>
                  <span class="trend-stat-label">Kategori Terpopuler</span>
                </div>
              </div>
            </div>

            <!-- Chart / Empty -->
            <div id="trendChartWrap">
              <div class="trend-loading" id="trendLoading">
                <div class="spinner"></div>
                <div>Memuat data...</div>
              </div>
              <div class="chart-container" id="chartContainer" style="display:none;">
                <canvas id="trendChart"></canvas>
              </div>
              <div class="trend-empty" id="trendEmpty" style="display:none;">
                <div class="trend-empty-icon">📭</div>
                <div class="trend-empty-text">Belum ada data peminjaman</div>
              </div>
            </div>
          </div>
        </div>

        <!-- ===== RIWAYAT PEMINJAMAN ===== -->
        <div class="card mt-24">
          <div class="card-header">
            <h3>Riwayat Peminjaman Terakhir</h3>
          </div>
          <div class="card-body">
            <table class="table">
              <thead>
                <tr>
                  <th>No</th>
                  <th>Judul Buku</th>
                  <th>Tgl Pinjam</th>
                  <th>Tgl Kembali</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php $no = 1;
                while ($r = mysqli_fetch_assoc($riwayat)): ?>
                  <tr>
                    <td><?= $no++ ?></td>
                    <td><?= $r['judul_buku'] ?></td>
                    <td><?= $r['tgl_pinjam'] ? date('d/m/Y', strtotime($r['tgl_pinjam'])) : '-' ?></td>
                    <td><?= $r['tgl_kembali'] ? date('d/m/Y', strtotime($r['tgl_kembali'])) : '-' ?></td>
                    <td><span class="badge badge-<?= $r['status_transaksi'] === 'Peminjaman' ? 'orange' : 'green' ?>"><?= $r['status_transaksi'] ?></span></td>
                  </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

<script>
// ===== Trend Chart Logic =====
const trendTabs     = document.querySelectorAll('.trend-tab');
const trendTotal    = document.getElementById('trendTotal');
const trendTop      = document.getElementById('trendTop');
const trendLoading  = document.getElementById('trendLoading');
const chartContainer= document.getElementById('chartContainer');
const trendEmpty    = document.getElementById('trendEmpty');
const ctx           = document.getElementById('trendChart').getContext('2d');

// Color palette
const COLORS = [
  'rgba(59,130,246,.8)',   // blue
  'rgba(16,185,129,.8)',   // green
  'rgba(245,158,11,.8)',   // amber
  'rgba(239,68,68,.8)',    // red
  'rgba(139,92,246,.8)',   // violet
  'rgba(236,72,153,.8)',   // pink
  'rgba(20,184,166,.8)',   // teal
  'rgba(249,115,22,.8)',   // orange
];
const BORDERS = COLORS.map(c => c.replace(',.8)', ',1)'));

let chartInstance = null;

function fetchTrend(periode) {
  trendLoading.style.display  = '';
  chartContainer.style.display = 'none';
  trendEmpty.style.display     = 'none';
  trendTotal.textContent = '-';
  trendTop.textContent   = '-';

  fetch('api_trend.php?periode=' + encodeURIComponent(periode))
    .then(r => r.json())
    .then(json => {
      trendLoading.style.display = 'none';
      trendTotal.textContent = json.total;
      trendTop.textContent   = json.terpopuler;

      if (!json.data || json.data.length === 0) {
        trendEmpty.style.display = '';
        return;
      }

      chartContainer.style.display = '';

      const labels = json.data.map(d => d.kategori);
      const values = json.data.map(d => d.jumlah);
      const bgColors = labels.map((_, i) => COLORS[i % COLORS.length]);
      const bdColors = labels.map((_, i) => BORDERS[i % BORDERS.length]);

      if (chartInstance) chartInstance.destroy();

      chartInstance = new Chart(ctx, {
        type: 'bar',
        data: {
          labels: labels,
          datasets: [{
            label: 'Peminjaman',
            data: values,
            backgroundColor: bgColors,
            borderColor: bdColors,
            borderWidth: 1.5,
            borderRadius: 6,
            maxBarThickness: 56,
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: { display: false },
            tooltip: {
              backgroundColor: '#1e293b',
              titleFont: { size: 13, weight: '600' },
              bodyFont:  { size: 12 },
              padding: 10,
              cornerRadius: 8,
              callbacks: {
                label: function(ctx) {
                  return ctx.parsed.y + ' peminjaman';
                }
              }
            }
          },
          scales: {
            y: {
              beginAtZero: true,
              ticks: {
                stepSize: 1,
                font: { size: 12 },
                color: '#64748b'
              },
              grid: { color: '#f1f5f9' }
            },
            x: {
              ticks: {
                font: { size: 12, weight: '500' },
                color: '#334155'
              },
              grid: { display: false }
            }
          }
        }
      });
    })
    .catch(err => {
      console.error('Trend fetch error:', err);
      trendLoading.style.display = 'none';
      trendEmpty.style.display    = '';
    });
}

// Tab click handlers
trendTabs.forEach(tab => {
  tab.addEventListener('click', function() {
    trendTabs.forEach(t => t.classList.remove('active'));
    this.classList.add('active');
    fetchTrend(this.dataset.periode);
  });
});

// Initial load
fetchTrend('bulan');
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