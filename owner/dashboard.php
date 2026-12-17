<?php
/** Dashboard Pemilik Kos */
require_once __DIR__ . '/../includes/layout.php';
require_role('owner');
$u = current_user();

$stat = [];
foreach ([
    'prop' => 'SELECT COUNT(*) FROM kos WHERE owner_id = ' . (int)$u['id'],
    'rooms' => "SELECT COUNT(*) FROM rooms r JOIN kos k ON k.id = r.kos_id WHERE k.owner_id = " . (int)$u['id'],
    'free' => "SELECT COUNT(*) FROM rooms r JOIN kos k ON k.id = r.kos_id WHERE k.owner_id = " . (int)$u['id'] . " AND r.status='available'",
    'full' => "SELECT COUNT(*) FROM rooms r JOIN kos k ON k.id = r.kos_id WHERE k.owner_id = " . (int)$u['id'] . " AND r.status='occupied'",
    'tenants' => "SELECT COUNT(DISTINCT b.tenant_id) FROM bookings b JOIN kos k ON k.id = b.kos_id WHERE k.owner_id = " . (int)$u['id'] . " AND b.status IN ('active','finished')",
    'pending' => "SELECT COUNT(*) FROM bookings b JOIN kos k ON k.id = b.kos_id WHERE k.owner_id = " . (int)$u['id'] . " AND b.status='pending'",
    'revenue' => "SELECT COALESCE(SUM(p.amount),0) FROM payments p JOIN bookings b ON b.id = p.booking_id JOIN kos k ON k.id = b.kos_id WHERE k.owner_id = " . (int)$u['id'] . " AND p.status='paid'",
] as $k => $sql) $stat[$k] = (float)$pdo->query($sql)->fetchColumn();

$revRows = $pdo->query("SELECT DATE_FORMAT(p.created_at,'%Y-%m') ym, COALESCE(SUM(p.amount),0) total
    FROM payments p JOIN bookings b ON b.id = p.booking_id JOIN kos k ON k.id = b.kos_id
    WHERE k.owner_id = " . (int)$u['id'] . " AND p.status='paid' AND p.created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY ym ORDER BY ym")->fetchAll(PDO::FETCH_KEY_PAIR);

$bkRows = $pdo->query("SELECT DATE_FORMAT(b.created_at,'%Y-%m') ym, COUNT(*) c
    FROM bookings b JOIN kos k ON k.id = b.kos_id
    WHERE k.owner_id = " . (int)$u['id'] . " AND b.created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY ym ORDER BY ym")->fetchAll(PDO::FETCH_KEY_PAIR);

$paidCount = (int)$pdo->query("SELECT COUNT(*) FROM payments p JOIN bookings b ON b.id = p.booking_id JOIN kos k ON k.id = b.kos_id WHERE k.owner_id = " . (int)$u['id'] . " AND p.status='paid'")->fetchColumn();

$bulanLbl = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',7=>'Jul',8=>'Agu',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'];
$chartLabels = [];
$chartData = [];
$bookingData = [];
for ($i = 5; $i >= 0; $i--) {
    $ts = strtotime(date('Y-m-01') . " -{$i} months");
    $ym = date('Y-m', $ts);
    $chartLabels[] = $bulanLbl[(int)date('n', $ts)] . ' ' . date('Y', $ts);
    $chartData[] = (float)($revRows[$ym] ?? 0);
    $bookingData[] = (int)($bkRows[$ym] ?? 0);
}

$latest = $pdo->query("SELECT b.*, k.name kos_name, u.name tenant_name FROM bookings b
    JOIN kos k ON k.id = b.kos_id JOIN users u ON u.id = b.tenant_id
    WHERE k.owner_id = " . (int)$u['id'] . " ORDER BY b.created_at DESC LIMIT 6")->fetchAll();

page_start('Dashboard Pemilik', 'dashboard.php', ['<link href="' . BASE_URL . 'owner/christmas.css" rel="stylesheet">']);
?>

<div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-4">
  <div>
    <h4 class="fw-bold mb-1">Dashboard Pemilik</h4>
    <div class="small text-muted">Ringkasan operasional properti, kamar, penyewa, dan pendapatan.</div>
  </div>
  <?php if ($stat['pending'] > 0): ?>
  <a href="bookings.php?status=pending" class="btn btn-sm btn-danger">
    <i class="bi bi-calendar-check me-1"></i><?= (int)$stat['pending'] ?> Booking Menunggu Konfirmasi
  </a>
  <?php endif; ?>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-8">
    <div class="row g-3 h-100">
      <div class="col-sm-6">
        <div class="xmas-kpi">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <span class="xmas-kpi-label">Total Properti</span>
            <img src="<?= BASE_URL ?>assets/admin/kos.png" alt="Total Properti" class="xmas-kpi-photo">
          </div>
          <div class="xmas-kpi-value"><?= (int)$stat['prop'] ?></div>
          <div class="small text-muted mt-1">Properti kos yang dikelola</div>
        </div>
      </div>
      <div class="col-sm-6">
        <div class="xmas-kpi accent-red">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <span class="xmas-kpi-label">Total Kamar</span>
            <img src="<?= BASE_URL ?>assets/admin/owner.png" alt="Total Kamar" class="xmas-kpi-photo">
          </div>
          <div class="xmas-kpi-value"><?= (int)$stat['rooms'] ?></div>
          <div class="small text-muted mt-1"><?= (int)$stat['free'] ?> tersedia</div>
        </div>
      </div>
      <div class="col-sm-6">
        <div class="xmas-kpi accent-beige">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <span class="xmas-kpi-label">Total Penyewa</span>
            <img src="<?= BASE_URL ?>assets/admin/tenant.png" alt="Total Penyewa" class="xmas-kpi-photo">
          </div>
          <div class="xmas-kpi-value"><?= (int)$stat['tenants'] ?></div>
          <div class="small text-muted mt-1">Penghuni aktif &amp; selesai</div>
        </div>
      </div>
      <div class="col-sm-6">
        <div class="xmas-kpi accent-beige">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <span class="xmas-kpi-label">Booking Menunggu</span>
            <img src="<?= BASE_URL ?>assets/admin/users.png" alt="Booking Menunggu" class="xmas-kpi-photo">
          </div>
          <div class="xmas-kpi-value"><?= (int)$stat['pending'] ?></div>
          <div class="small text-muted mt-1">Pengajuan perlu diproses</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="xmas-photo-card h-100">
      <div class="xmas-photo-card-body">
        <div class="label mb-1">Total Pendapatan Lunas</div>
        <div class="amount mb-2"><?= rupiah($stat['revenue']) ?></div>
        <div class="d-flex justify-content-between align-items-center pt-2 border-top border-light border-opacity-25 small">
          <span class="opacity-75"><?= $paidCount ?> transaksi lunas</span>
          <a href="transactions.php" class="text-white text-decoration-none fw-semibold">Lihat semua <i class="bi bi-arrow-right-short"></i></a>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-7">
    <div class="card h-100"><div class="card-body">
      <h6 class="fw-bold mb-3">Grafik Pendapatan (6 Bulan Terakhir)</h6>
      <canvas id="chartRev" height="145"></canvas>
    </div></div>
  </div>
  <div class="col-lg-5 d-flex flex-column gap-3">
    <div class="card xmas-room-strip">
      <div class="xmas-room-thumb d-none d-sm-block"></div>
      <div class="card-body py-3 d-flex align-items-center justify-content-around text-center flex-fill">
        <div>
          <div class="xmas-kpi-label mb-1">Kamar Tersedia</div>
          <div class="xmas-kpi-value fs-4 text-success"><?= (int)$stat['free'] ?></div>
        </div>
        <div class="vr opacity-25"></div>
        <div>
          <div class="xmas-kpi-label mb-1">Kamar Terisi</div>
          <div class="xmas-kpi-value fs-4"><?= (int)$stat['full'] ?></div>
        </div>
      </div>
    </div>
    <div class="card flex-fill"><div class="card-body">
      <h6 class="fw-bold mb-3">Grafik Booking</h6>
      <canvas id="chartBk" height="120"></canvas>
    </div></div>
  </div>
</div>

<div class="card"><div class="card-body">
  <h6 class="fw-bold mb-3">Booking Terbaru</h6>
  <div class="table-responsive">
  <table class="table table-striped align-middle mb-0">
    <thead><tr><th>Kode</th><th>Penyewa</th><th>Kos</th><th>Check-in</th><th>Total</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($latest as $b): ?>
    <tr><td><b><?= e($b['code']) ?></b></td><td><?= e($b['tenant_name']) ?></td><td><?= e($b['kos_name']) ?></td>
    <td><?= tanggal($b['checkin_date']) ?></td><td><?= rupiah($b['total_price']) ?></td><td><?= badge($b['status']) ?></td></tr>
    <?php endforeach; if (!$latest): ?><tr><td colspan="6" class="text-center text-muted">Belum ada booking.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
</div></div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('chartRev'), { type: 'line',
  data: { labels: <?= json_encode($chartLabels) ?>, datasets: [{ label: 'Pendapatan', data: <?= json_encode($chartData) ?>, fill: true, borderColor: '#235d43', backgroundColor: 'rgba(35,93,67,.10)', tension: .35, pointRadius: 4, pointBackgroundColor: '#235d43' }] },
  options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { callback: v => 'Rp ' + v.toLocaleString('id') } } } } });
new Chart(document.getElementById('chartBk'), { type: 'bar',
  data: { labels: <?= json_encode($chartLabels) ?>, datasets: [{ label: 'Booking', data: <?= json_encode($bookingData) ?>, backgroundColor: '#b8322e', borderRadius: 5, maxBarThickness: 36 }] },
  options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } });
</script>
<?php
$navPhoto = current_user()['photo'] ?? '';
$navPhotoJs = [];
if ($navPhoto && !preg_match('#^https?://#i', $navPhoto) && !str_starts_with($navPhoto, '/')) {
    $navPhotoJs[] = '<script>document.querySelectorAll(".nav-avatar img").forEach(function(img){img.src=' . json_encode('../' . ltrim($navPhoto, '/'), JSON_UNESCAPED_SLASHES) . ';});</script>';
}
page_end($navPhotoJs);
?>
