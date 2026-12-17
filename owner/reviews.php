<?php
/** Review & Rating (pemilik) — lihat & balas */
require_once __DIR__ . '/../includes/layout.php';
require_role('owner');
$u = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $rid = (int)$_POST['id'];
    $reply = trim($_POST['reply'] ?? '');
    $st = $pdo->prepare('SELECT rv.* FROM reviews rv JOIN kos k ON k.id = rv.kos_id WHERE rv.id = ? AND k.owner_id = ?');
    $st->execute([$rid, $u['id']]);
    if ($st->fetch()) {
        $pdo->prepare('UPDATE reviews SET reply = ? WHERE id = ?')->execute([$reply, $rid]);
        flash_set('success', 'Balasan tersimpan.');
    }
    redirect('owner/reviews.php');
}

$rows = $pdo->prepare("SELECT rv.*, u.name uname, u.photo uphoto, k.name kname, k.id kid
    FROM reviews rv JOIN kos k ON k.id = rv.kos_id JOIN users u ON u.id = rv.user_id
    WHERE k.owner_id = ? ORDER BY rv.created_at DESC");
$rows->execute([$u['id']]);
$rows = $rows->fetchAll();
$avg = $rows ? array_sum(array_column($rows, 'rating')) / count($rows) : 0;

page_start('Review & Rating', 'reviews.php', ['<link href="' . BASE_URL . 'owner/christmas.css" rel="stylesheet">']);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="fw-bold mb-0">Review & Rating Kos Saya</h4>
  <div class="card shadow-sm px-3 py-2"><span class="rating-stars fs-5"><?= str_repeat('<i class="bi bi-star-fill"></i>', round($avg)) ?></span>
  <small class="text-muted">Rata-rata: <b><?= number_format($avg, 1) ?></b> dari <?= count($rows) ?> ulasan</small></div>
</div>
<?php foreach ($rows as $rv):
  $defAvatar = 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/icons/person-circle.svg';
  $rvPhoto = $defAvatar;
  if (!empty($rv['uphoto'])) {
      $rvPhoto = preg_match('#^https?://#i', $rv['uphoto']) || str_starts_with($rv['uphoto'], '/')
          ? $rv['uphoto']
          : '../' . ltrim($rv['uphoto'], '/');
  }
?>
<div class="card border-0 shadow-sm mb-2">
  <div class="card-body">
    <div class="d-flex align-items-center gap-2">
      <img src="<?= e($rvPhoto) ?>" style="width:36px;height:36px;border-radius:50%;object-fit:cover" onerror="this.src='<?= $defAvatar ?>'">
      <div>
        <b><?= e($rv['uname']) ?></b> · <a class="text-decoration-none" href="<?= BASE_URL ?>detail.php?id=<?= $rv['kid'] ?>"><?= e($rv['kname']) ?></a> <?= badge($rv['status']) ?><br>
        <span class="rating-stars small"><?= str_repeat('<i class="bi bi-star-fill"></i>', (int)$rv['rating']) ?></span>
        <span class="text-muted small ms-1"><?= tanggal($rv['created_at']) ?></span>
      </div>
    </div>
    <p class="my-2"><?= nl2br(e($rv['content'])) ?></p>
    <form method="post" class="d-flex gap-2">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="id" value="<?= $rv['id'] ?>">
      <input type="text" name="reply" value="<?= e($rv['reply'] ?? '') ?>" class="form-control form-control-sm" placeholder="Balas ulasan penyewa...">
      <button class="btn btn-sm btn-primary"><i class="bi bi-reply"></i> Balas</button>
    </form>
  </div>
</div>
<?php endforeach; if (!$rows): ?><div class="alert alert-info">Belum ada ulasan.</div><?php endif; ?>
<?php
$navPhoto = current_user()['photo'] ?? '';
$navPhotoJs = [];
if ($navPhoto && !preg_match('#^https?://#i', $navPhoto) && !str_starts_with($navPhoto, '/')) {
    $navPhotoJs[] = '<script>document.querySelectorAll(".nav-avatar img").forEach(function(img){img.src=' . json_encode('../' . ltrim($navPhoto, '/'), JSON_UNESCAPED_SLASHES) . ';});</script>';
}
page_end($navPhotoJs);
?>
