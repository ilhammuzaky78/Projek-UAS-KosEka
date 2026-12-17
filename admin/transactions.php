<?php

/** Manajemen Transaksi (admin) */
require_once __DIR__ . '/../includes/layout.php';
require_role('admin');

$fs = $_GET['status'] ?? '';
$sq = trim($_GET['q'] ?? '');
$sql = "SELECT p.*, b.code bk_code, b.status bk_status, b.checkin_date,
        u1.name tenant_name, u2.name owner_name, k.name kos_name, r.name room_name
        FROM payments p
        JOIN bookings b ON b.id = p.booking_id
        JOIN users u1 ON u1.id = b.tenant_id
        JOIN kos k ON k.id = b.kos_id
        JOIN users u2 ON u2.id = k.owner_id
        JOIN rooms r ON r.id = b.room_id WHERE 1";
$params = [];
if (in_array($fs, ['unpaid', 'pending', 'paid', 'failed'], true)) {
  $sql .= ' AND p.status = ?';
  $params[] = $fs;
}
if ($sq !== '') {
  $sql .= ' AND (p.invoice_no LIKE ? OR u1.name LIKE ? OR k.name LIKE ?)';
  $like = "%$sq%";
  array_push($params, $like, $like, $like);
}
$sql .= ' ORDER BY p.created_at DESC';
$st = $pdo->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

page_start('Manajemen Transaksi', 'transactions.php', ['<link href="' . BASE_URL . 'admin/christmas.css" rel="stylesheet">', !empty(current_user()['photo']) ? '<script defer src="' . BASE_URL . 'admin/avatar-fix.js" data-admin-avatar="' . e(str_starts_with(current_user()['photo'], 'http') ? current_user()['photo'] : BASE_URL . ltrim(current_user()['photo'], '/')) . '"></script>' : '']);
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h4 class="fw-bold mb-0">Manajemen Transaksi</h4>
  <form class="d-flex gap-2">
    <select name="status" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
      <option value="">Semua Status</option>
      <option value="unpaid" <?= $fs === 'unpaid' ? 'selected' : '' ?>>Belum Dibayar</option>
      <option value="pending" <?= $fs === 'pending' ? 'selected' : '' ?>>Menunggu Konfirmasi</option>
      <option value="paid" <?= $fs === 'paid' ? 'selected' : '' ?>>Lunas</option>
      <option value="failed" <?= $fs === 'failed' ? 'selected' : '' ?>>Gagal / Bermasalah</option>
    </select>
    <input type="text" name="q" value="<?= e($sq) ?>" class="form-control form-control-sm" placeholder="Cari invoice / penyewa / kos">
    <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
  </form>
</div>
<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>ID Invoice</th>
          <th>Penyewa</th>
          <th>Pemilik</th>
          <th>Kos / Kamar</th>
          <th>Total</th>
          <th>Tanggal</th>
          <th>Status</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $t): ?>
          <tr>
            <td><b><?= e($t['invoice_no']) ?></b><br><small class="text-muted">BK: <?= e($t['bk_code']) ?></small></td>
            <td><?= e($t['tenant_name']) ?></td>
            <td><?= e($t['owner_name']) ?></td>
            <td class="small"><?= e($t['kos_name']) ?> — <?= e($t['room_name']) ?></td>
            <td class="fw-bold"><?= rupiah($t['amount']) ?></td>
            <td class="small"><?= tanggal($t['created_at']) ?></td>
            <td><?= badge($t['status']) ?></td>
            <td><a class="btn btn-sm btn-outline-secondary" href="transaction_detail.php?id=<?= $t['id'] ?>"><i class="bi bi-eye"></i> Detail</a></td>
          </tr>
        <?php endforeach;
        if (!$rows): ?><tr>
            <td colspan="8" class="text-center text-muted py-4">Tidak ada transaksi.</td>
          </tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php page_end(); ?>