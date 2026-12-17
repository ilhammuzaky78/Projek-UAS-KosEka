<?php
/** Dashboard Admin */
require_once __DIR__ . '/../includes/layout.php';
require_role('admin');

$stat = [];
foreach ([
    'total_users' => "SELECT COUNT(*) FROM users WHERE role IN ('tenant','owner')",
    'owners' => "SELECT COUNT(*) FROM users WHERE role='owner'",
    'tenants' => "SELECT COUNT(*) FROM users WHERE role='tenant'",
    'kos_total' => "SELECT COUNT(*) FROM kos",
    'kos_pending' => "SELECT COUNT(*) FROM kos WHERE status='pending'",
    'rooms_free' => "SELECT COUNT(*) FROM rooms WHERE status='available'",
    'rooms_full' => "SELECT COUNT(*) FROM rooms WHERE status='occupied'",
    'trx_total' => "SELECT COUNT(*) FROM payments",
    'trx_paid' => "SELECT COUNT(*) FROM payments WHERE status='paid'",
    'trx_value' => "SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='paid'",
    'reports_new' => "SELECT COUNT(*) FROM reports WHERE status IN ('new','processing')",
] as $k => $sql) $stat[$k] = (float)$pdo->query($sql)->fetchColumn();

$activities = $pdo->query('SELECT a.*, u.name FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.created_at DESC LIMIT 10')->fetchAll();

// Grafik pertumbuhan pengguna 6 bulan terakhir
$growth = $pdo->query("SELECT DATE_FORMAT(created_at,'%Y-%m') ym, COUNT(*) c FROM users
    WHERE role IN ('tenant','owner') AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY ym ORDER BY ym")->fetchAll(PDO::FETCH_KEY_PAIR);
// Grafik transaksi 6 bulan terakhir
$trx = $pdo->query("SELECT DATE_FORMAT(created_at,'%Y-%m') ym, COUNT(*) c FROM payments
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY ym ORDER BY ym")->fetchAll(PDO::FETCH_KEY_PAIR);

page_start('Dashboard Admin', 'dashboard', ['<link href="' . BASE_URL . 'admin/christmas.css" rel="stylesheet">', !empty(current_user()['photo']) ? '<script defer src="' . BASE_URL . 'admin/avatar-fix.js" data-admin-avatar="' . e(str_starts_with(current_user()['photo'], 'http') ? current_user()['photo'] : BASE_URL . ltrim(current_user()['photo'], '/')) . '"></script>' : '']);
$chartJs = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>';
?>

<div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-4">
  <div>
    <h4 class="fw-bold mb-1">Dashboard Admin</h4>
    <div class="small text-muted">Ringkasan operasional pengguna, properti, dan pembayaran.</div>
  </div>
  <?php if ($stat['kos_pending'] > 0): ?>
  <a href="kos.php?tab=pending" class="btn btn-sm btn-danger">
    <i class="bi bi-clipboard-check me-1"></i><?= (int)$stat['kos_pending'] ?> Kos Menunggu Verifikasi
  </a>
  <?php endif; ?>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-8">
    <div class="row g-3 h-100">
      <div class="col-sm-6">
        <div class="xmas-kpi">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <span class="xmas-kpi-label">Total Pengguna</span>
            <img src="<?= BASE_URL ?>assets/admin/users.png" alt="Total Pengguna" class="xmas-kpi-photo">
          </div>
          <div class="xmas-kpi-value"><?= (int)$stat['total_users'] ?></div>
          <div class="small text-muted mt-1">Akun aktif penyewa &amp; pemilik</div>
        </div>
      </div>
      <div class="col-sm-6">
        <div class="xmas-kpi accent-red">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <span class="xmas-kpi-label">Total Kos</span>
            <img src="<?= BASE_URL ?>assets/admin/kos.png" alt="Total Kos" class="xmas-kpi-photo">
          </div>
          <div class="xmas-kpi-value"><?= (int)$stat['kos_total'] ?></div>
          <div class="small text-muted mt-1"><?= (int)$stat['kos_pending'] ?> menunggu verifikasi</div>
        </div>
      </div>
      <div class="col-sm-6">
        <div class="xmas-kpi accent-beige">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <span class="xmas-kpi-label">Pemilik Kos</span>
            <img src="<?= BASE_URL ?>assets/admin/owner.png" alt="Pemilik Kos" class="xmas-kpi-photo">
          </div>
          <div class="xmas-kpi-value"><?= (int)$stat['owners'] ?></div>
          <div class="small text-muted mt-1">Mitra pengelola properti</div>
        </div>
      </div>
      <div class="col-sm-6">
        <div class="xmas-kpi accent-beige">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <span class="xmas-kpi-label">Penyewa</span>
            <img src="<?= BASE_URL ?>assets/admin/tenant.png" alt="Penyewa" class="xmas-kpi-photo">
          </div>
          <div class="xmas-kpi-value"><?= (int)$stat['tenants'] ?></div>
          <div class="small text-muted mt-1">Pengguna pencari &amp; penghuni</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="xmas-photo-card h-100">
      <div class="xmas-photo-card-body">
        <div class="label mb-1">Nilai Transaksi Lunas</div>
        <div class="amount mb-2"><?= rupiah($stat['trx_value']) ?></div>
        <div class="d-flex justify-content-between align-items-center pt-2 border-top border-light border-opacity-25 small">
          <span class="opacity-75"><?= (int)$stat['trx_paid'] ?> transaksi lunas</span>
          <a href="transactions.php" class="text-white text-decoration-none fw-semibold">Lihat semua <i class="bi bi-arrow-right-short"></i></a>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-7">
    <div class="card h-100"><div class="card-body">
      <h6 class="fw-bold mb-3">Grafik Pertumbuhan Pengguna</h6>
      <canvas id="chartUsers" height="145"></canvas>
    </div></div>
  </div>
  <div class="col-lg-5 d-flex flex-column gap-3">
    <div class="card xmas-room-strip">
      <div class="xmas-room-thumb d-none d-sm-block"></div>
      <div class="card-body py-3 d-flex align-items-center justify-content-around text-center flex-fill">
        <div>
          <div class="xmas-kpi-label mb-1">Kamar Tersedia</div>
          <div class="xmas-kpi-value fs-4 text-success"><?= (int)$stat['rooms_free'] ?></div>
        </div>
        <div class="vr opacity-25"></div>
        <div>
          <div class="xmas-kpi-label mb-1">Kamar Terisi</div>
          <div class="xmas-kpi-value fs-4"><?= (int)$stat['rooms_full'] ?></div>
        </div>
      </div>
    </div>
    <div class="card flex-fill"><div class="card-body">
      <h6 class="fw-bold mb-3">Grafik Transaksi</h6>
      <canvas id="chartTrx" height="120"></canvas>
    </div></div>
  </div>
</div>

<div class="card"><div class="card-body">
  <h6 class="fw-bold mb-3">Aktivitas Terbaru</h6>
  <table class="table table-striped align-middle">
    <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th></tr></thead>
    <tbody>
    <?php foreach ($activities as $a): ?>
      <tr><td class="small text-nowrap"><?= tanggal($a['created_at']) ?> <?= date('H:i', strtotime($a['created_at'])) ?></td>
      <td><?= e($a['name'] ?? 'Sistem') ?></td><td class="small"><?= e($a['action']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div></div>

<?= $chartJs ?>
<script>
const gMap = <?= json_encode($growth) ?>, tMap = <?= json_encode($trx) ?>;
const namaBulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
const now = new Date();
const m = [];
for (let i = 5; i >= 0; i--) {
  const d = new Date(now.getFullYear(), now.getMonth() - i, 1);
  m.push(d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0'));
}
const months = m.map(s => { const [y, mo] = s.split('-'); return namaBulan[mo - 1] + ' ' + y; });
const g = m.map(k => Number(gMap[k] || 0));
const t = m.map(k => Number(tMap[k] || 0));
new Chart(document.getElementById('chartUsers'), { type: 'line',
  data: { labels: months, datasets: [{ label: 'Pengguna Baru', data: g, fill: true, borderColor: '#235d43', backgroundColor: 'rgba(35,93,67,.10)', tension: .35, pointRadius: 4, pointBackgroundColor: '#235d43' }] },
  options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } });
new Chart(document.getElementById('chartTrx'), { type: 'bar',
  data: { labels: months, datasets: [{ label: 'Transaksi', data: t, backgroundColor: '#b8322e', borderRadius: 5, maxBarThickness: 36 }] },
  options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } });
</script>
<?php page_end(); ?>
