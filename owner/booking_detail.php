<?php
/** Detail Booking (pemilik) */
require_once __DIR__ . '/../includes/layout.php';
require_role('owner');
$u = current_user();

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare("SELECT b.*, k.name kos_name, k.address, k.city, r.name room_name, r.price room_price,
        u.name tenant_name, u.email tenant_email, u.phone tenant_phone, u.photo tenant_photo
        FROM bookings b JOIN kos k ON k.id = b.kos_id JOIN rooms r ON r.id = b.room_id
        JOIN users u ON u.id = b.tenant_id
        WHERE b.id = ? AND k.owner_id = ?");
$st->execute([$id, $u['id']]);
$b = $st->fetch();
if (!$b) { flash_set('error', 'Booking tidak ditemukan.'); redirect('owner/bookings.php'); }

$pays = $pdo->prepare('SELECT * FROM payments WHERE booking_id = ? ORDER BY created_at DESC');
$pays->execute([$id]);
$pays = $pays->fetchAll();

page_start('Detail Booking', 'bookings.php', ['<link href="' . BASE_URL . 'owner/christmas.css" rel="stylesheet">']);
?>
<a href="bookings.php" class="btn btn-link btn-sm text-decoration-none mb-2"><i class="bi bi-arrow-left"></i> Kembali</a>
<div class="row g-3">
  <div class="col-md-7">
    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
      <div class="d-flex justify-content-between"><h5 class="fw-bold mb-0">Booking <?= e($b['code']) ?></h5><?= badge($b['status']) ?></div>
      <hr>
      <table class="table">
        <tr><th class="w-25">Kos</th><td><?= e($b['kos_name']) ?></td></tr>
        <tr><th>Kamar</th><td><?= e($b['room_name']) ?> (<?= rupiah($b['room_price']) ?>/bln)</td></tr>
        <tr><th>Check-in</th><td><?= tanggal($b['checkin_date']) ?></td></tr>
        <tr><th>Durasi</th><td><?= (int)$b['duration'] ?> <?= e($b['duration_type']) ?></td></tr>
        <tr><th>Total Biaya</th><td><b class="fs-5"><?= rupiah($b['total_price']) ?></b></td></tr>
        <?php if ($b['note']): ?><tr><th>Catatan</th><td class="text-muted"><?= e($b['note']) ?></td></tr><?php endif; ?>
      </table>
      <div class="small text-muted"><i class="bi bi-geo-alt"></i> <?= e($b['address']) ?>, <?= e($b['city']) ?></div>
    </div></div>
    <div class="card border-0 shadow-sm"><div class="card-body">
      <h6 class="fw-bold mb-2">Tagihan Terkait</h6>
      <table class="table table-striped mb-0">
        <thead><tr><th>Invoice</th><th>Nominal</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($pays as $p): ?>
        <tr><td><a href="payments.php"><?= e($p['invoice_no']) ?></a></td><td><?= rupiah($p['amount']) ?></td><td><?= badge($p['status']) ?></td></tr>
        <?php endforeach; if (!$pays): ?><tr><td colspan="3" class="text-muted text-center">Belum ada tagihan.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div></div>
  </div>
  <div class="col-md-5">
    <div class="card border-0 shadow-sm"><div class="card-body text-center">
      <?php
        $defAvatar = 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/icons/person-circle.svg';
        $tenantPhoto = $defAvatar;
        if (!empty($b['tenant_photo'])) {
            $tenantPhoto = preg_match('#^https?://#i', $b['tenant_photo']) || str_starts_with($b['tenant_photo'], '/')
                ? $b['tenant_photo']
                : '../' . ltrim($b['tenant_photo'], '/');
        }
      ?>
      <img src="<?= e($tenantPhoto) ?>" style="width:90px;height:90px;border-radius:50%;object-fit:cover" class="mb-2" onerror="this.src='<?= $defAvatar ?>'">
      <h6 class="fw-bold mb-0"><?= e($b['tenant_name']) ?></h6>
      <p class="small text-muted mb-2">Calon Penyewa</p>
      <p class="small mb-1"><i class="bi bi-envelope"></i> <?= e($b['tenant_email']) ?></p>
      <p class="small mb-3"><i class="bi bi-telephone"></i> <?= e($b['tenant_phone'] ?: '-') ?></p>
      <a href="chat.php" class="btn btn-outline-primary btn-sm rounded-pill"><i class="bi bi-chat-dots"></i> Hubungi via Chat</a>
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
