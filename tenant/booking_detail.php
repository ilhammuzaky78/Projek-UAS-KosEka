<?php
/** Status / Detail Booking (penyewa) — konfirmasi booking */
require_once __DIR__ . '/../includes/layout.php';
require_role('tenant');
$u = current_user();

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare("SELECT b.*, k.name kos_name, k.address, k.city, k.owner_id, r.name room_name, r.price room_price,
        u2.name owner_name, u2.phone owner_phone
        FROM bookings b JOIN kos k ON k.id = b.kos_id JOIN rooms r ON r.id = b.room_id
        JOIN users u2 ON u2.id = k.owner_id
        WHERE b.id = ? AND b.tenant_id = ?");
$st->execute([$id, $u['id']]);
$b = $st->fetch();
if (!$b) { flash_set('error', 'Booking tidak ditemukan.'); redirect('tenant/bookings.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['act'] ?? '') === 'chat') {
        $st = $pdo->prepare('SELECT id FROM conversations
            WHERE tenant_id = ? AND owner_id = ? AND (kos_id = ? OR kos_id IS NULL)');
        $st->execute([$u['id'], $b['owner_id'], $b['kos_id']]);
        $conv = $st->fetch();
        if ($conv) {
            $cid = (int)$conv['id'];
        } else {
            $pdo->prepare('INSERT INTO conversations (tenant_id, owner_id, kos_id) VALUES (?,?,?)')
                ->execute([$u['id'], $b['owner_id'], $b['kos_id']]);
            $cid = (int)$pdo->lastInsertId();
        }
        redirect('tenant/chat.php?c=' . $cid);
    }
    if (($_POST['act'] ?? '') === 'cancel' && $b['status'] === 'pending') {
        $pdo->prepare("UPDATE bookings SET status='cancelled' WHERE id = ?")->execute([$id]);
        notify((int)$b['owner_id'], 'Booking Dibatalkan', "Booking {$b['code']} dibatalkan penyewa.");
        flash_set('success', 'Booking dibatalkan.');
        redirect('tenant/bookings.php');
    }
}

$pays = $pdo->prepare('SELECT * FROM payments WHERE booking_id = ? ORDER BY created_at DESC');
$pays->execute([$id]);
$pays = $pays->fetchAll();

page_start('Status Booking', 'bookings.php');
?>
<a href="bookings.php" class="btn btn-link btn-sm mb-2"><i class="bi bi-arrow-left"></i> Kembali</a>
<div class="row g-3">
  <div class="col-lg-7">
    <div class="card tn-card mb-3"><div class="card-body">
      <div class="d-flex justify-content-between align-items-start">
        <div><small class="text-muted">Konfirmasi Booking</small><h3 class="tn-title mb-0"><?= e($b['code']) ?></h3></div>
        <?= badge($b['status']) ?>
      </div>
      <hr>
      <div class="table-responsive">
      <table class="table">
        <tr><th class="w-25">Kos</th><td><?= e($b['kos_name']) ?> — <?= e($b['room_name']) ?></td></tr>
        <tr><th>Alamat</th><td class="small"><?= e($b['address']) ?>, <?= e($b['city']) ?></td></tr>
        <tr><th>Pemilik</th><td><?= e($b['owner_name']) ?> (<?= e($b['owner_phone'] ?: '-') ?>)</td></tr>
        <tr><th>Check-in</th><td><?= tanggal($b['checkin_date']) ?></td></tr>
        <tr><th>Durasi</th><td><?= (int)$b['duration'] ?> <?= e($b['duration_type']) ?></td></tr>
        <tr><th>Rincian</th><td class="small"><?= rupiah($b['room_price']) ?> × <?= (int)$b['duration'] ?> <?= e($b['duration_type']) ?><?= $b['duration_type'] === 'tahun' ? ' (12 bulan/tahun)' : '' ?></td></tr>
        <tr><th>Total Biaya</th><td><b class="fs-5"><?= rupiah($b['total_price']) ?></b></td></tr>
        <?php if ($b['note']): ?><tr><th>Catatan</th><td class="text-muted"><?= e($b['note']) ?></td></tr><?php endif; ?>
      </table>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <form method="post" class="d-inline">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
          <button name="act" value="chat" class="btn btn-outline-primary"><i class="bi bi-chat-dots"></i> Chat Pemilik</button>
        </form>
        <?php if ($b['status'] === 'pending'): ?>
        <form method="post" onsubmit="return confirm('Batalkan pengajuan booking ini?')">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
          <button name="act" value="cancel" class="btn btn-outline-danger"><i class="bi bi-x-circle"></i> Batalkan</button>
        </form>
        <?php endif; ?>
        <?php foreach ($pays as $p): if ($p['status'] === 'unpaid'): ?>
        <a href="payment_detail.php?id=<?= $p['id'] ?>" class="btn btn-success"><i class="bi bi-wallet2"></i> Bayar Sekarang</a>
        <?php endif; endforeach; ?>
      </div>
    </div></div>
    <div class="card tn-card"><div class="card-body">
      <h6 class="fw-bold mb-2"><i class="bi bi-receipt text-success"></i> Tagihan Booking Ini</h6>
      <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead><tr><th>Invoice</th><th>Nominal</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($pays as $p): ?>
        <tr><td><?= e($p['invoice_no']) ?></td><td><?= rupiah($p['amount']) ?></td><td><?= badge($p['status']) ?></td>
        <td><a class="btn btn-sm btn-outline-secondary" href="payment_detail.php?id=<?= $p['id'] ?>">Lihat</a></td></tr>
        <?php endforeach; if (!$pays): ?><tr><td colspan="4" class="text-muted text-center tn-empty">Tagihan akan muncul setelah pemilik menyetujui booking.</td></tr><?php endif; ?>
        </tbody>
      </table>
      </div>
    </div></div>
  </div>
  <div class="col-lg-5">
    <div class="card tn-card"><div class="card-body">
      <h6 class="fw-bold mb-3"><i class="bi bi-diagram-3 text-success"></i> Alur Booking</h6>
      <?php
      $steps = ['pending' => 'Pengajuan dikirim', 'approved' => 'Disetujui pemilik', 'active' => 'Sewa berjalan'];
      $curIdx = match ($b['status']) { 'pending' => 1, 'approved' => 2, 'active' => 3, 'finished' => 4, default => 0 };
      $flow = ['Pengajuan Booking', 'Persetujuan Pemilik', 'Pembayaran', 'Sewa Aktif', 'Selesai'];
      foreach ($flow as $i => $s): $done = ($i + 1) <= $curIdx; $active = ($i + 1) === $curIdx; ?>
      <div class="tn-step <?= $done ? 'done' : '' ?> <?= $active ? 'now' : '' ?>">
        <span class="tn-step-dot"><?= $done ? '<i class="bi bi-check-lg"></i>' : $i + 1 ?></span>
        <span class="small <?= $active ? 'fw-bold' : '' ?>"><?= $s ?></span>
        <?php if ($active): ?><span class="badge bg-warning ms-auto">Sekarang</span><?php endif; ?>
      </div>
      <?php endforeach; ?>
      <hr>
      <p class="small text-muted mb-0">Status pembayaran dapat dipantau di menu <a href="payments.php">Tagihan</a>.</p>
    </div></div>
  </div>
</div>
<?php page_end(); ?>
