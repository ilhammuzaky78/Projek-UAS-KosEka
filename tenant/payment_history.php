<?php
/** Riwayat Pembayaran (penyewa) */
require_once __DIR__ . '/../includes/layout.php';
require_role('tenant');
$u = current_user();

$sql = "SELECT p.*, b.code bk_code, b.checkin_date, k.name kos_name, r.name room_name
        FROM payments p JOIN bookings b ON b.id = p.booking_id JOIN kos k ON k.id = b.kos_id JOIN rooms r ON r.id = b.room_id
        WHERE b.tenant_id = " . (int)$u['id'] . " ORDER BY p.created_at DESC";
$rows = $pdo->query($sql)->fetchAll();
$tot = $pdo->query("SELECT COALESCE(SUM(p.amount),0) FROM payments p JOIN bookings b ON b.id = p.booking_id
    WHERE b.tenant_id = " . (int)$u['id'] . " AND p.status='paid'")->fetchColumn();

page_start('Riwayat Pembayaran', 'payment_history.php');
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <h3 class="tn-title mb-0"><i class="bi bi-clock-history"></i> Riwayat Pembayaran</h3>
  <a href="payments.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-wallet2"></i> Tagihan</a>
</div>
<div class="alert alert-success d-flex justify-content-between align-items-center">
  <span><i class="bi bi-cash-coin"></i> Total yang telah dibayar: <b><?= rupiah($tot) ?></b></span>
</div>
<div class="card tn-card"><div class="table-responsive">
<table class="table table-hover align-middle mb-0">
  <thead><tr><th>Invoice</th><th>Booking</th><th>Kos / Kamar</th><th>Nominal</th><th>Tanggal</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $p): ?>
  <tr>
    <td><b><?= e($p['invoice_no']) ?></b></td><td><?= e($p['bk_code']) ?></td>
    <td class="small"><?= e($p['kos_name']) ?> — <?= e($p['room_name']) ?></td>
    <td class="fw-bold"><?= rupiah($p['amount']) ?></td>
    <td><?= tanggal($p['created_at']) ?></td>
    <td><?= badge($p['status']) ?></td>
    <td><a class="btn btn-sm btn-outline-secondary" href="payment_detail.php?id=<?= $p['id'] ?>"><i class="bi bi-eye"></i></a></td>
  </tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4 tn-empty">Belum ada pembayaran.</td></tr><?php endif; ?>
  </tbody>
</table>
</div></div>
<?php page_end(); ?>
