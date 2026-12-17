<?php
/** Daftar Kos milik pemilik */
require_once __DIR__ . '/../includes/layout.php';
require_role('owner');
$u = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)$_POST['id'];
    $st = $pdo->prepare('SELECT * FROM kos WHERE id = ? AND owner_id = ?');
    $st->execute([$id, $u['id']]);
    $k = $st->fetch();
    if ($k && ($_POST['act'] ?? '') === 'delete') {
        $ph = $pdo->prepare('SELECT photo FROM kos_photos WHERE kos_id = ?');
        $ph->execute([$id]);
        foreach ($ph->fetchAll(PDO::FETCH_COLUMN) as $p) delete_upload($p);
        $pdo->prepare('DELETE FROM kos WHERE id = ?')->execute([$id]);
        log_activity((int)$u['id'], "Pemilik menghapus kos {$k['name']}");
        flash_set('success', "Kos {$k['name']} dihapus.");
    }
    redirect('owner/kos.php');
}

$rows = $pdo->prepare("SELECT k.*, c.name cat_name,
    (SELECT COUNT(*) FROM rooms r WHERE r.kos_id = k.id) room_count,
    (SELECT photo FROM kos_photos p WHERE p.kos_id = k.id ORDER BY p.id DESC LIMIT 1) photo
    FROM kos k JOIN categories c ON c.id = k.category_id
    WHERE k.owner_id = ? ORDER BY k.created_at DESC");
$rows->execute([$u['id']]);
$rows = $rows->fetchAll();

page_start('Data Kos', 'kos.php', ['<link href="' . BASE_URL . 'owner/christmas.css" rel="stylesheet">']);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="fw-bold mb-0">Data Kos Saya</h4>
  <a href="kos_form.php" class="btn btn-primary rounded-pill"><i class="bi bi-plus-lg"></i> Tambah Kos</a>
</div>
<div class="row g-3">
<?php foreach ($rows as $k):
  $kosImg = 'https://images.unsplash.com/photo-1560184897-ae75f418493e?w=600&q=60';
  if (!empty($k['photo'])) {
      $kosImg = preg_match('#^https?://#i', $k['photo']) || str_starts_with($k['photo'], '/')
          ? $k['photo']
          : '../' . ltrim($k['photo'], '/');
  }
?>
  <div class="col-md-6 col-xl-4">
    <div class="card border-0 shadow-sm h-100 overflow-hidden">
      <img src="<?= e($kosImg) ?>" class="card-img-top" style="width:100%;height:150px;object-fit:cover" onerror="this.src='https://images.unsplash.com/photo-1560184897-ae75f418493e?w=600&q=60'">
      <div class="card-body">
        <div class="d-flex justify-content-between"><b><?= e($k['name']) ?></b><?= badge($k['status']) ?></div>
        <p class="small text-muted mb-1"><i class="bi bi-geo-alt"></i> <?= e($k['city']) ?> · <?= e(ucfirst($k['type'])) ?></p>
        <p class="small mb-2"><?= (int)$k['room_count'] ?> kamar · <?= e($k['cat_name']) ?></p>
        <?php if ($k['admin_note']): ?><div class="small alert alert-danger py-1 px-2 mb-2">Catatan admin: <?= e($k['admin_note']) ?></div><?php endif; ?>
        <div class="d-flex gap-1">
          <a class="btn btn-sm btn-outline-secondary flex-fill" href="kos_detail.php?id=<?= $k['id'] ?>"><i class="bi bi-eye"></i></a>
          <a class="btn btn-sm btn-outline-primary flex-fill" href="kos_form.php?id=<?= $k['id'] ?>"><i class="bi bi-pencil"></i></a>
          <a class="btn btn-sm btn-outline-success flex-fill" href="rooms.php?kos=<?= $k['id'] ?>"><i class="bi bi-door-open"></i> Kamar</a>
          <form method="post" class="flex-fill" onsubmit="return confirm('Hapus kos ini beserta kamar & datanya?')">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="id" value="<?= $k['id'] ?>">
            <button name="act" value="delete" class="btn btn-sm btn-outline-danger w-100"><i class="bi bi-trash"></i></button>
          </form>
        </div>
      </div>
    </div>
  </div>
<?php endforeach; if (!$rows): ?>
  <div class="col-12"><div class="alert alert-info">Belum ada kos. Klik <b>Tambah Kos</b> untuk mendaftarkan properti pertama Anda.</div></div>
<?php endif; ?>
</div>
<?php
$navPhoto = current_user()['photo'] ?? '';
$navPhotoJs = [];
if ($navPhoto && !preg_match('#^https?://#i', $navPhoto) && !str_starts_with($navPhoto, '/')) {
    $navPhotoJs[] = '<script>document.querySelectorAll(".nav-avatar img").forEach(function(img){img.src=' . json_encode('../' . ltrim($navPhoto, '/'), JSON_UNESCAPED_SLASHES) . ';});</script>';
}
page_end($navPhotoJs);
?>
