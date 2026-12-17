<?php

/** Manajemen Review (admin) — moderasi */
require_once __DIR__ . '/../includes/layout.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $id = (int)$_POST['id'];
  $act = $_POST['act'] ?? '';
  $st = $pdo->prepare('SELECT rv.*, u.name uname, k.name kname FROM reviews rv JOIN users u ON u.id = rv.user_id JOIN kos k ON k.id = rv.kos_id WHERE rv.id = ?');
  $st->execute([$id]);
  $rv = $st->fetch();
  if ($rv) {
    if ($act === 'hide') {
      $pdo->prepare("UPDATE reviews SET status='hidden' WHERE id=?")->execute([$id]);
      flash_set('success', 'Ulasan disembunyikan.');
    } elseif ($act === 'show') {
      $pdo->prepare("UPDATE reviews SET status='published' WHERE id=?")->execute([$id]);
      flash_set('success', 'Ulasan ditampilkan kembali.');
    } elseif ($act === 'delete') {
      $pdo->prepare('DELETE FROM reviews WHERE id=?')->execute([$id]);
      log_activity(null, 'Admin menghapus ulasan yang melanggar ketentuan');
      flash_set('success', 'Ulasan dihapus.');
    }
  }
  redirect('admin/reviews.php');
}

$fs = $_GET['status'] ?? '';
$sql = 'SELECT rv.*, u.name uname, u.photo uphoto, k.name kname FROM reviews rv JOIN users u ON u.id = rv.user_id JOIN kos k ON k.id = rv.kos_id';
if (in_array($fs, ['published', 'hidden'], true)) $sql .= ' WHERE rv.status = ' . $pdo->quote($fs);
$sql .= ' ORDER BY rv.created_at DESC';
$rows = $pdo->query($sql)->fetchAll();

page_start('Manajemen Review', 'reviews.php', ['<link href="' . BASE_URL . 'admin/christmas.css" rel="stylesheet">', !empty(current_user()['photo']) ? '<script defer src="' . BASE_URL . 'admin/avatar-fix.js" data-admin-avatar="' . e(str_starts_with(current_user()['photo'], 'http') ? current_user()['photo'] : BASE_URL . ltrim(current_user()['photo'], '/')) . '"></script>' : '']);
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h4 class="fw-bold mb-0">Manajemen Review & Rating</h4>
  <form class="d-flex gap-2">
    <select name="status" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
      <option value="">Semua</option>
      <option value="published" <?= $fs === 'published' ? 'selected' : '' ?>>Tampil</option>
      <option value="hidden" <?= $fs === 'hidden' ? 'selected' : '' ?>>Disembunyikan</option>
    </select>
  </form>
</div>
<?php foreach ($rows as $rv): ?>
  <div class="card border-0 shadow-sm mb-2 <?= $rv['status'] === 'hidden' ? 'opacity-75' : '' ?>">
    <div class="card-body">
      <div class="d-flex align-items-center gap-2">
        <img src="<?= e($rv['uphoto'] ? (str_starts_with($rv['uphoto'], 'http') ? $rv['uphoto'] : BASE_URL . ltrim($rv['uphoto'], '/')) : 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/icons/person-circle.svg') ?>" style="width:36px;height:36px;border-radius:50%;object-fit:cover">
        <div>
          <b><?= e($rv['uname']) ?></b> · <a href="<?= BASE_URL ?>detail.php?id=<?= $rv['kos_id'] ?>" class="text-decoration-none"><?= e($rv['kname']) ?></a> <?= badge($rv['status']) ?><br>
          <span class="rating-stars small"><?= str_repeat('<i class="bi bi-star-fill"></i>', (int)$rv['rating']) ?></span>
          <span class="text-muted small ms-1"><?= tanggal($rv['created_at']) ?></span>
        </div>
      </div>
      <p class="my-2"><?= nl2br(e($rv['content'])) ?></p>
      <?php if ($rv['reply']): ?><div class="small bg-light rounded p-2 text-secondary mb-2"><i class="bi bi-arrow-return-right"></i> <b>Balasan pemilik:</b> <?= e($rv['reply']) ?></div><?php endif; ?>
      <form method="post" class="d-flex gap-2">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="id" value="<?= $rv['id'] ?>">
        <?php if ($rv['status'] === 'published'): ?>
          <button name="act" value="hide" class="btn btn-sm btn-outline-warning"><i class="bi bi-eye-slash"></i> Sembunyikan</button>
        <?php else: ?>
          <button name="act" value="show" class="btn btn-sm btn-outline-success"><i class="bi bi-eye"></i> Tampilkan</button>
        <?php endif; ?>
        <button name="act" value="delete" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus ulasan ini?')"><i class="bi bi-trash"></i> Hapus</button>
      </form>
    </div>
  </div>
<?php endforeach;
if (!$rows): ?><div class="alert alert-info">Belum ada ulasan.</div><?php endif; ?>
<?php page_end(); ?>