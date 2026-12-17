<?php
/** Tagihan (penyewa) */
require_once __DIR__ . '/../includes/layout.php';
require_role('tenant');
$u = current_user();

$sql = "SELECT p.*, b.code bk_code, b.checkin_date, b.status bk_status, k.name kos_name, r.name room_name
        FROM payments p JOIN bookings b ON b.id = p.booking_id JOIN kos k ON k.id = b.kos_id JOIN rooms r ON r.id = b.room_id
        WHERE b.tenant_id = " . (int)$u['id'] . " ORDER BY FIELD(p.status,'pending','unpaid','paid','failed'), p.created_at DESC";
$rows = $pdo->query($sql)->fetchAll();
$due = $pdo->query("SELECT COALESCE(SUM(p.amount),0) FROM payments p JOIN bookings b ON b.id = p.booking_id
    WHERE b.tenant_id = " . (int)$u['id'] . " AND p.status IN ('unpaid','pending')")->fetchColumn();

page_start('Tagihan Saya', 'payments.php');
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h3 class="tn-title mb-0"><i class="bi bi-wallet2"></i> Tagihan Pembayaran</h3>
  <a href="payment_history.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-clock-history"></i> Riwayat Pembayaran</a>
</div>
<?php if ((float)$due > 0): ?>
<div class="alert alert-danger d-flex justify-content-between align-items-center">
  <span><i class="bi bi-exclamation-circle"></i> Total tagihan belum lunas: <b><?= rupiah($due) ?></b></span>
</div>
<?php endif; ?>
<div class="card tn-card"><div class="table-responsive">
<table class="table table-hover align-middle mb-0">
  <thead><tr>
    <th>Invoice</th><th>Kos / Kamar</th><th>Check-in</th><th>Nominal</th><th>Status</th><th></th>
  </tr></thead>
  <tbody>
  <?php foreach ($rows as $p): ?>
  <tr>
    <td><b><?= e($p['invoice_no']) ?></b><br><small class="text-muted"><?= e($p['bk_code']) ?></small></td>
    <td class="small"><?= e($p['kos_name']) ?> — <?= e($p['room_name']) ?></td>
    <td><?= tanggal($p['checkin_date']) ?></td>
    <td class="fw-bold"><?= rupiah($p['amount']) ?></td>
    <td><?= badge($p['status']) ?></td>
    <td>
      <?php if (in_array($p['status'], ['unpaid','pending','failed'], true)): ?>
      <a class="btn btn-sm btn-<?= $p['status'] === 'pending' ? 'warning' : 'primary' ?>" href="payment_detail.php?id=<?= $p['id'] ?>">
        <?= $p['status'] === 'pending' ? 'Menunggu Konfirmasi' : 'Bayar' ?></a>
      <?php else: ?>
      <a class="btn btn-sm btn-outline-secondary" href="payment_detail.php?id=<?= $p['id'] ?>"><i class="bi bi-eye"></i></a>
      <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="6" class="text-center text-muted py-4 tn-empty">Belum ada tagihan.</td></tr><?php endif; ?>
  </tbody>
</table>
</div></div>
<?php page_end(); ?>
