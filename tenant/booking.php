<?php
/** Booking Kos (penyewa) — form pengajuan + konfirmasi */
require_once __DIR__ . '/../includes/layout.php';
require_role('tenant');
$u = current_user();

$kosId = (int)($_GET['kos'] ?? 0);
$st = $pdo->prepare('SELECT k.*, u.name owner_name FROM kos k JOIN users u ON u.id = k.owner_id WHERE k.id = ? AND k.status = "approved"');
$st->execute([$kosId]);
$kos = $st->fetch();
if (!$kos) { flash_set('error', 'Kos tidak ditemukan atau belum disetujui.'); redirect('search.php'); }

$rooms = $pdo->prepare("SELECT * FROM rooms WHERE kos_id = ? AND status = 'available' ORDER BY price");
$rooms->execute([$kosId]);
$rooms = $rooms->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $roomId = (int)($_POST['room_id'] ?? 0);
    $checkin = $_POST['checkin_date'] ?? '';
    $duration = max(1, (int)($_POST['duration'] ?? 1));
    $dtype = ($_POST['duration_type'] ?? 'bulan') === 'tahun' ? 'tahun' : 'bulan';
    $note = trim($_POST['note'] ?? '');

    $st = $pdo->prepare('SELECT r.*, k.name kname FROM rooms r JOIN kos k ON k.id = r.kos_id WHERE r.id = ? AND r.kos_id = ? AND r.status = "available"');
    $st->execute([$roomId, $kosId]);
    $room = $st->fetch();
    if (!$room) flash_set('error', 'Silakan pilih kamar yang tersedia.');
    elseif (!$checkin) flash_set('error', 'Tanggal check-in wajib diisi.');
    else {
        $total = $room['price'] * $duration * ($dtype === 'tahun' ? 12 : 1);
        $code = 'BK-' . date('Y') . strtoupper(bin2hex(random_bytes(3)));
        $pdo->prepare('INSERT INTO bookings (code, tenant_id, kos_id, room_id, checkin_date, duration, duration_type, total_price, status, note) VALUES (?,?,?,?,?,?,?,?,?,?)')
            ->execute([$code, $u['id'], $kosId, $roomId, $checkin, $duration, $dtype, $total, 'pending', $note]);
        $bid = (int)$pdo->lastInsertId();
        $st = $pdo->prepare('SELECT owner_id FROM kos WHERE id = ?');
        $st->execute([$kosId]);
        notify((int)$st->fetchColumn(), 'Booking Baru', "Booking $code menunggu persetujuan Anda.");
        log_activity((int)$u['id'], "Penyewa membuat booking $code");
        flash_set('success', "Pengajuan booking $code terkirim! Menunggu persetujuan pemilik.");
        redirect('tenant/booking_detail.php?id=' . $bid);
    }
}

page_start('Booking Kos', 'dashboard.php');
?>
<a href="<?= BASE_URL ?>detail.php?id=<?= $kosId ?>" class="btn btn-link btn-sm mb-2"><i class="bi bi-arrow-left"></i> Kembali ke detail kos</a>
<div class="row g-3">
  <div class="col-lg-8">
    <div class="card tn-card"><div class="card-body">
      <h3 class="tn-title mb-1">Ajukan Booking</h3>
      <p class="tn-subtitle small mb-3"><i class="bi bi-house-door"></i> <?= e($kos['name']) ?> · <i class="bi bi-geo-alt"></i> <?= e($kos['address']) ?>, <?= e($kos['city']) ?> · Pemilik: <?= e($kos['owner_name']) ?></p>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <label class="form-label fw-bold">1. Pilih Kamar</label>
        <div class="row g-2 mb-3">
          <?php foreach ($rooms as $r): ?>
          <div class="col-md-4">
            <label class="tn-roomopt h-100">
              <input type="radio" name="room_id" value="<?= $r['id'] ?>" class="form-check-input me-1" required onchange="calcTotal(<?= (float)$r['price'] ?>)">
              <b><?= e($r['name']) ?></b><br>
              <span class="small text-muted"><?= e($r['facilities']) ?></span><br>
              <span class="price-tag"><?= rupiah($r['price']) ?>/bln</span>
            </label>
          </div>
          <?php endforeach; if (!$rooms): ?><div class="col-12"><div class="alert alert-warning">Tidak ada kamar tersedia di kos ini.</div></div><?php endif; ?>
        </div>
        <div class="row g-2 mb-3">
          <div class="col-md-4"><label class="form-label fw-bold">2. Tanggal Check-in *</label>
            <input type="date" name="checkin_date" class="form-control" min="<?= date('Y-m-d') ?>" required></div>
          <div class="col-md-3"><label class="form-label fw-bold">3. Durasi *</label>
            <input type="number" name="duration" id="dur" class="form-control" value="1" min="1" max="12" required oninput="calcTotal()"></div>
          <div class="col-md-3"><label class="form-label">&nbsp;</label>
            <select name="duration_type" id="dtype" class="form-select" onchange="calcTotal()">
              <option value="bulan">Bulan</option><option value="tahun">Tahun</option>
            </select></div>
        </div>
        <div class="mb-3"><label class="form-label">Catatan untuk Pemilik (opsional)</label>
          <input type="text" name="note" class="form-control" placeholder="Contoh: minta kamar dekat tangga"></div>
        <button class="btn btn-success px-4" <?= $rooms ? '' : 'disabled' ?>><i class="bi bi-send"></i> Kirim Pengajuan Booking</button>
      </form>
    </div></div>
  </div>
  <div class="col-lg-4">
    <div class="card tn-card"><div class="card-body">
      <h6 class="fw-bold mb-3"><i class="bi bi-receipt text-success"></i> Rincian Biaya</h6>
      <p class="small text-muted">Pilih kamar dan durasi untuk melihat perhitungan.</p>
      <hr>
      <p class="d-flex justify-content-between mb-1"><span>Harga kamar / bulan</span><b id="prc">Rp 0</b></p>
      <p class="d-flex justify-content-between mb-1"><span>Jumlah bulan</span><b id="qty">-</b></p>
      <hr class="my-1">
      <p class="d-flex justify-content-between mb-0 fs-5"><b>Total</b><b id="tot">Rp 0</b></p>
    </div></div>
  </div>
</div>
<script>
let lastPrice = 0;
function calcTotal(price) {
  if (price) lastPrice = price;
  const d = parseInt(document.getElementById('dur').value || 1);
  const t = document.getElementById('dtype').value;
  const months = t === 'tahun' ? d * 12 : d;
  const fmt = n => 'Rp ' + n.toLocaleString('id');
  document.getElementById('prc').textContent = fmt(lastPrice);
  document.getElementById('qty').textContent = months + ' bulan';
  document.getElementById('tot').textContent = fmt(lastPrice * months);
}
</script>
<?php page_end(); ?>
