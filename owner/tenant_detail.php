<?php
/** Detail Penyewa (pemilik) */
require_once __DIR__ . '/../includes/layout.php';
require_role('owner');
$u = current_user();

$bid = (int)($_GET['bid'] ?? 0);
$st = $pdo->prepare("SELECT b.*, u.*, b.id bkid, k.name kos_name, r.name room_name
    FROM bookings b JOIN users u ON u.id = b.tenant_id JOIN kos k ON k.id = b.kos_id JOIN rooms r ON r.id = b.room_id
    WHERE b.id = ? AND k.owner_id = ?");
$st->execute([$bid, $u['id']]);
$b = $st->fetch();
if (!$b) { flash_set('error', 'Data tidak ditemukan.'); redirect('owner/tenants.php'); }

$tid = $b['tenant_id'];
$otherBookings = $pdo->prepare("SELECT b.*, k.name kos_name, r.name room_name
    FROM bookings b JOIN kos k ON k.id = b.kos_id JOIN rooms r ON r.id = b.room_id
    WHERE b.tenant_id = ? AND k.owner_id = ? ORDER BY b.created_at DESC");
$otherBookings->execute([$tid, $u['id']]);
$otherBookings = $otherBookings->fetchAll();

$payHist = $pdo->prepare("SELECT p.* FROM payments p JOIN bookings b2 ON b2.id = p.booking_id
    JOIN kos k ON k.id = b2.kos_id WHERE b2.tenant_id = ? AND k.owner_id = ? ORDER BY p.created_at DESC");
$payHist->execute([$tid, $u['id']]);
$payHist = $payHist->fetchAll();

page_start('Detail Penyewa', 'tenants.php', ['<link href="' . BASE_URL . 'owner/christmas.css" rel="stylesheet">']);
?>
<a href="tenants.php" class="btn btn-link btn-sm text-decoration-none mb-2"><i class="bi bi-arrow-left"></i> Kembali</a>
<div class="row g-3">
  <div class="col-md-4">
    <div class="card border-0 shadow-sm text-center"><div class="card-body">
      <?php
        $defAvatar = 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/icons/person-circle.svg';
        $tPhoto = $defAvatar;
        if (!empty($b['photo'])) {
            $tPhoto = preg_match('#^https?://#i', $b['photo']) || str_starts_with($b['photo'], '/')
                ? $b['photo']
                : '../' . ltrim($b['photo'], '/');
        }
      ?>
      <img src="<?= e($tPhoto) ?>" style="width:100px;height:100px;border-radius:50%;object-fit:cover" class="mb-2" onerror="this.src='<?= $defAvatar ?>'">
      <h5 class="fw-bold mb-0"><?= e($b['name']) ?></h5>
      <p class="small text-muted">Penyewa</p>
      <p class="small text-start mb-1"><i class="bi bi-envelope"></i> <?= e($b['email']) ?></p>
      <p class="small text-start mb-1"><i class="bi bi-telephone"></i> <?= e($b['phone'] ?: '-') ?></p>
      <p class="small text-start mb-0"><i class="bi bi-calendar"></i> Bergabung <?= tanggal($b['created_at']) ?></p>
      <hr>
      <a href="chat.php" class="btn btn-outline-primary btn-sm rounded-pill"><i class="bi bi-chat-dots"></i> Chat</a>
    </div></div>
  </div>
  <div class="col-md-8">
    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
      <h6 class="fw-bold mb-3">Riwayat Sewa Penyewa Ini</h6>
      <table class="table table-striped align-middle">
        <thead><tr><th>Kode</th><th>Kos / Kamar</th><th>Check-in</th><th>Total</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($otherBookings as $o): ?>
        <tr><td><?= e($o['code']) ?></td><td class="small"><?= e($o['kos_name']) ?> — <?= e($o['room_name']) ?></td>
        <td><?= tanggal($o['checkin_date']) ?></td><td><?= rupiah($o['total_price']) ?></td><td><?= badge($o['status']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div></div>
    <div class="card border-0 shadow-sm"><div class="card-body">
      <h6 class="fw-bold mb-3">Riwayat Pembayaran</h6>
      <table class="table table-striped align-middle mb-0">
        <thead><tr><th>Invoice</th><th>Nominal</th><th>Tanggal</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($payHist as $p): ?>
        <tr><td><?= e($p['invoice_no']) ?></td><td><?= rupiah($p['amount']) ?></td><td><?= tanggal($p['created_at']) ?></td><td><?= badge($p['status']) ?></td></tr>
        <?php endforeach; if (!$payHist): ?><tr><td colspan="4" class="text-muted text-center">Belum ada pembayaran.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div></div>
  </div>
</div>
<?php
$navPhoto = current_user()['photo'] ?? '';
$navPhotoJs = [];
if ($navPhoto && !preg_match('#^https?://#i', $navPhoto) && !str_starts_with($navPhoto, '/')) {
    $navPhotoJs[] = '<script>document.querySelectorAll(".nav-avatar img").forEach(function(img){img.src=' . json_encode('../' . ltrim($navPhoto, '/'), JSON_UNESCAPED_SLASHES) . ';});</script>';
}
page_end($navPhotoJs);
?>
