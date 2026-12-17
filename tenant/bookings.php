<?php
/** Status & Riwayat Booking (penyewa) */
require_once __DIR__ . '/../includes/layout.php';
require_role('tenant');
$u = current_user();

$st = $pdo->prepare("SELECT b.*, k.name kos_name, r.name room_name,
        (SELECT COUNT(*) FROM payments p WHERE p.booking_id = b.id AND p.status IN ('unpaid','pending')) bills
        FROM bookings b JOIN kos k ON k.id = b.kos_id JOIN rooms r ON r.id = b.room_id
        WHERE b.tenant_id = ? ORDER BY b.created_at DESC");
$st->execute([$u['id']]);
$rows = $st->fetchAll();

page_start('Booking Saya', 'bookings.php');
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <h3 class="tn-title mb-0"><i class="bi bi-calendar-check"></i> Booking Saya</h3>
  <a href="<?= BASE_URL ?>search.php" class="btn btn-success btn-sm"><i class="bi bi-plus-lg"></i> Booking Baru</a>
</div>
<div class="card tn-card"><div class="table-responsive">
<table class="table table-hover align-middle mb-0">
  <thead><tr>
    <th>Kode</th><th>Kos / Kamar</th><th>Check-in</th><th>Durasi</th><th>Total</th><th>Status</th><th>Tagihan</th><th></th>
  </tr></thead>
  <tbody>
  <?php foreach ($rows as $b): ?>
  <tr>
    <td><b><?= e($b['code']) ?></b><br><small class="text-muted"><?= tanggal($b['created_at']) ?></small></td>
    <td class="small"><?= e($b['kos_name']) ?><br><?= e($b['room_name']) ?></td>
    <td><?= tanggal($b['checkin_date']) ?></td>
    <td><?= (int)$b['duration'] ?> <?= e($b['duration_type']) ?></td>
    <td class="fw-bold"><?= rupiah($b['total_price']) ?></td>
    <td><?= badge($b['status']) ?></td>
    <td><?= $b['bills'] ? '<span class="badge bg-danger">' . (int)$b['bills'] . ' belum lunas</span>' : '<span class="text-muted small">-</span>' ?></td>
    <td><a class="btn btn-sm btn-outline-secondary" href="booking_detail.php?id=<?= $b['id'] ?>"><i class="bi bi-eye"></i> Detail</a></td>
  </tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="8" class="text-center text-muted py-4 tn-empty">Belum ada booking. <a href="<?= BASE_URL ?>search.php">Cari kos</a></td></tr><?php endif; ?>
  </tbody>
</table>
</div></div>
<?php page_end(); ?>
