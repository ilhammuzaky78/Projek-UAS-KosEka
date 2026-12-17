<?php

/** Detail Pengguna (admin) */
require_once __DIR__ . '/../includes/layout.php';
require_role('admin');

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$st->execute([$id]);
$us = $st->fetch();
if (!$us) {
  flash_set('error', 'Pengguna tidak ditemukan.');
  redirect('admin/users.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $act = $_POST['act'] ?? '';
  if ($us['role'] !== 'admin' && in_array($act, ['block', 'activate'], true)) {
    $pdo->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$act === 'block' ? 'blocked' : 'active', $id]);
    flash_set('success', 'Status akun diperbarui.');
    redirect('admin/user_detail.php?id=' . $id);
  }
}

$kosCount = $sqlK = null;
if ($us['role'] === 'owner') {
  $kosList = $pdo->prepare('SELECT id, name, city, status FROM kos WHERE owner_id = ? ORDER BY created_at DESC');
  $kosList->execute([$id]);
  $kosList = $kosList->fetchAll();
} else {
  $kosList = [];
  $trxList = $pdo->prepare('SELECT b.*, k.name kos_name FROM bookings b JOIN kos k ON k.id = b.kos_id WHERE b.tenant_id = ? ORDER BY b.created_at DESC');
  $trxList->execute([$id]);
  $trxList = $trxList->fetchAll();
}

page_start('Detail Pengguna', 'users.php', ['<link href="' . BASE_URL . 'admin/christmas.css" rel="stylesheet">', !empty(current_user()['photo']) ? '<script defer src="' . BASE_URL . 'admin/avatar-fix.js" data-admin-avatar="' . e(str_starts_with(current_user()['photo'], 'http') ? current_user()['photo'] : BASE_URL . ltrim(current_user()['photo'], '/')) . '"></script>' : '']);
?>
<a href="users.php" class="btn btn-link btn-sm text-decoration-none mb-2"><i class="bi bi-arrow-left"></i> Kembali</a>
<div class="row g-3">
  <div class="col-md-4">
    <div class="card border-0 shadow-sm text-center">
      <div class="card-body">
        <img src="<?= e($us['photo'] ? (str_starts_with($us['photo'], 'http') ? $us['photo'] : BASE_URL . ltrim($us['photo'], '/')) : 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/icons/person-circle.svg') ?>" style="width:110px;height:110px;border-radius:50%;object-fit:cover" class="mb-2">
        <h5 class="fw-bold mb-0"><?= e($us['name']) ?></h5>
        <span class="badge bg-primary text-capitalize mb-2"><?= e($us['role']) ?></span>
        <?= $us['status'] === 'active' ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-danger">Diblokir</span>' ?>
        <hr>
        <p class="small text-start mb-1"><i class="bi bi-envelope"></i> <?= e($us['email']) ?></p>
        <p class="small text-start mb-1"><i class="bi bi-telephone"></i> <?= e($us['phone'] ?: '-') ?></p>
        <p class="small text-start mb-3"><i class="bi bi-calendar"></i> Bergabung <?= tanggal($us['created_at']) ?></p>
        <?php if ($us['role'] !== 'admin'): ?>
          <form method="post">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <?php if ($us['status'] === 'active'): ?>
              <button name="act" value="block" class="btn btn-warning w-100 rounded-pill"><i class="bi bi-slash-circle"></i> Blokir Akun</button>
            <?php else: ?>
              <button name="act" value="activate" class="btn btn-success w-100 rounded-pill"><i class="bi bi-check-circle"></i> Aktifkan Akun</button>
            <?php endif; ?>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-md-8">
    <?php if ($us['role'] === 'owner'): ?>
      <div class="card border-0 shadow-sm">
        <div class="card-body">
          <h6 class="fw-bold mb-3">Kos Milik Pemilik Ini (<?= count($kosList) ?>)</h6>
          <table class="table table-striped align-middle">
            <thead>
              <tr>
                <th>Nama Kos</th>
                <th>Kota</th>
                <th>Status</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($kosList as $k): ?>
                <tr>
                  <td><?= e($k['name']) ?></td>
                  <td><?= e($k['city']) ?></td>
                  <td><?= badge($k['status']) ?></td>
                  <td><a class="btn btn-sm btn-outline-secondary" href="kos_detail.php?id=<?= $k['id'] ?>">Detail</a></td>
                </tr>
              <?php endforeach;
              if (!$kosList): ?><tr>
                  <td colspan="4" class="text-muted text-center">Belum ada kos.</td>
                </tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php else: ?>
      <div class="card border-0 shadow-sm">
        <div class="card-body">
          <h6 class="fw-bold mb-3">Riwayat Booking Penyewa</h6>
          <table class="table table-striped align-middle">
            <thead>
              <tr>
                <th>Kode</th>
                <th>Kos</th>
                <th>Check-in</th>
                <th>Total</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($trxList as $b): ?>
                <tr>
                  <td><?= e($b['code']) ?></td>
                  <td><?= e($b['kos_name']) ?></td>
                  <td><?= tanggal($b['checkin_date']) ?></td>
                  <td><?= rupiah($b['total_price']) ?></td>
                  <td><?= badge($b['status']) ?></td>
                </tr>
              <?php endforeach;
              if (!$trxList): ?><tr>
                  <td colspan="5" class="text-muted text-center">Belum ada booking.</td>
                </tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php page_end(); ?>