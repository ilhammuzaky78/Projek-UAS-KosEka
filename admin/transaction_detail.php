<?php

/** Detail Transaksi (admin) */
require_once __DIR__ . '/../includes/layout.php';
require_role('admin');

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare("SELECT p.*, b.*, p.id pid, p.status pstat, p.amount pamount,
        u1.name tenant_name, u1.email tenant_email, u1.phone tenant_phone,
        u2.name owner_name, u2.phone owner_phone, u2.email owner_email,
        k.name kos_name, k.address kos_addr, k.city, r.name room_name
        FROM payments p JOIN bookings b ON b.id = p.booking_id
        JOIN users u1 ON u1.id = b.tenant_id
        JOIN kos k ON k.id = b.kos_id
        JOIN rooms r ON r.id = b.room_id
        JOIN users u2 ON u2.id = k.owner_id
        WHERE p.id = ?");
$st->execute([$id]);
$t = $st->fetch();
if (!$t) {
  flash_set('error', 'Transaksi tidak ditemukan.');
  redirect('admin/transactions.php');
}

page_start('Detail Transaksi', 'transactions.php', ['<link href="' . BASE_URL . 'admin/christmas.css" rel="stylesheet">', !empty(current_user()['photo']) ? '<script defer src="' . BASE_URL . 'admin/avatar-fix.js" data-admin-avatar="' . e(str_starts_with(current_user()['photo'], 'http') ? current_user()['photo'] : BASE_URL . ltrim(current_user()['photo'], '/')) . '"></script>' : '']);
?>
<a href="transactions.php" class="btn btn-link btn-sm text-decoration-none mb-2"><i class="bi bi-arrow-left"></i> Kembali</a>
<div class="row g-3">
  <div class="col-md-7">
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <h5 class="fw-bold">Invoice <?= e($t['invoice_no']) ?> <?= badge($t['pstat']) ?></h5>
        <table class="table mb-2">
          <tr>
            <th class="w-25">Nominal</th>
            <td><b class="fs-5"><?= rupiah($t['pamount']) ?></b></td>
          </tr>
          <tr>
            <th>Metode</th>
            <td><?= e(strtoupper($t['method'])) ?><?= $t['bank_info'] ? ' — ' . e($t['bank_info']) : '' ?></td>
          </tr>
          <tr>
            <th>Dibuat</th>
            <td><?= tanggal($t['created_at']) ?> <?= date('H:i', strtotime($t['created_at'])) ?></td>
          </tr>
          <tr>
            <th>Dibayar</th>
            <td><?= $t['paid_at'] ? tanggal($t['paid_at']) : '-' ?></td>
          </tr>
          <tr>
            <th>Status Booking</th>
            <td><?= badge($t['status']) ?></td>
          </tr>
          <tr>
            <th>Check-in</th>
            <td><?= tanggal($t['checkin_date']) ?> · <?= (int)$t['duration'] ?> <?= e($t['duration_type']) ?></td>
          </tr>
        </table>
        <?php if ($t['proof']): ?>
          <p class="mb-1"><b>Bukti Pembayaran:</b></p>
          <a href="<?= BASE_URL . e($t['proof']) ?>" target="_blank"><img src="<?= BASE_URL . e($t['proof']) ?>" style="max-width:260px;border-radius:.5rem" alt="Bukti"></a>
        <?php else: ?><p class="text-muted small mb-0"><i class="bi bi-info-circle"></i> Bukti pembayaran belum diunggah.</p><?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-md-5">
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <h6 class="fw-bold"><i class="bi bi-person"></i> Penyewa</h6>
        <p class="small mb-1"><?= e($t['tenant_name']) ?><br><?= e($t['tenant_email']) ?><br><?= e($t['tenant_phone'] ?: '-') ?></p>
        <hr>
        <h6 class="fw-bold"><i class="bi bi-house"></i> Pemilik & Kos</h6>
        <p class="small mb-0"><?= e($t['owner_name']) ?> (<?= e($t['owner_email']) ?>)<br>
          <?= e($t['kos_name']) ?> — <?= e($t['room_name']) ?><br><?= e($t['kos_addr']) ?>, <?= e($t['city']) ?></p>
      </div>
    </div>
    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <h6 class="fw-bold"><i class="bi bi-list-check"></i> Rincian Biaya</h6>
        <p class="mb-1 small"><?= e($t['room_name']) ?> × <?= (int)$t['duration'] ?> <?= e($t['duration_type']) ?></p>
        <hr class="my-1">
        <p class="mb-0 d-flex justify-content-between"><b>Total</b><b><?= rupiah($t['pamount']) ?></b></p>
      </div>
    </div>
  </div>
</div>
<?php page_end(); ?>