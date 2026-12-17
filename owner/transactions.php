<?php
/** Riwayat Transaksi (pemilik) */
require_once __DIR__ . '/../includes/layout.php';
require_role('owner');
$u = current_user();

$sql = "SELECT p.*, b.code bk_code, b.checkin_date, u.name tenant_name, k.name kos_name, r.name room_name
        FROM payments p JOIN bookings b ON b.id = p.booking_id
        JOIN kos k ON k.id = b.kos_id JOIN rooms r ON r.id = b.room_id JOIN users u ON u.id = b.tenant_id
        WHERE k.owner_id = " . (int)$u['id'] . " ORDER BY p.created_at DESC";
$rows = $pdo->query($sql)->fetchAll();
$tot = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments p JOIN bookings b ON b.id = p.booking_id
    JOIN kos k ON k.id = b.kos_id WHERE k.owner_id = " . (int)$u['id'] . " AND p.status='paid'")->fetchColumn();

page_start('Riwayat Transaksi', 'transactions.php', ['<link href="' . BASE_URL . 'owner/christmas.css" rel="stylesheet">']);
?>
<h4 class="fw-bold mb-3">Riwayat Transaksi</h4>
<div class="alert alert-success d-flex justify-content-between">
  <span><i class="bi bi-cash-coin"></i> Total pemasukan lunas: <b><?= rupiah($tot) ?></b></span>
  <a class="btn btn-sm btn-outline-success" href="payments.php">Kelola Tagihan</a>
</div>
<div class="card border-0 shadow-sm"><div class="table-responsive">
<table class="table table-striped align-middle mb-0">
  <thead><tr><th>Invoice</th><th>Booking</th><th>Penyewa</th><th>Kamar</th><th>Nominal</th><th>Tanggal</th><th>Status</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $p): ?>
  <tr>
    <td><b><?= e($p['invoice_no']) ?></b></td><td><?= e($p['bk_code']) ?></td>
    <td><?= e($p['tenant_name']) ?></td>
    <td class="small"><?= e($p['kos_name']) ?> — <?= e($p['room_name']) ?></td>
    <td class="fw-bold"><?= rupiah($p['amount']) ?></td>
    <td><?= tanggal($p['created_at']) ?></td>
    <td><?= badge($p['status']) ?></td>
  </tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">Belum ada transaksi.</td></tr><?php endif; ?>
  </tbody>
</table>
</div></div>
<?php
$navPhoto = current_user()['photo'] ?? '';
$navPhotoJs = [];
if ($navPhoto && !preg_match('#^https?://#i', $navPhoto) && !str_starts_with($navPhoto, '/')) {
    $navPhotoJs[] = '<script>document.querySelectorAll(".nav-avatar img").forEach(function(img){img.src=' . json_encode('../' . ltrim($navPhoto, '/'), JSON_UNESCAPED_SLASHES) . ';});</script>';
}
page_end($navPhotoJs);
?>
