<?php
/** Manajemen Kamar (pemilik) */
require_once __DIR__ . '/../includes/layout.php';
require_role('owner');
$u = current_user();

$myKos = $pdo->prepare('SELECT id, name FROM kos WHERE owner_id = ? ORDER BY name');
$myKos->execute([$u['id']]);
$myKos = $myKos->fetchAll();
if (!$myKos) { flash_set('error', 'Daftarkan kos terlebih dahulu.'); redirect('owner/kos_form.php'); }

$kosId = (int)($_GET['kos'] ?? 0);
if (!in_array($kosId, array_column($myKos, 'id'), true)) $kosId = (int)$myKos[0]['id'];
$curKos = $myKos[array_search($kosId, array_column($myKos, 'id'), true)];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['act'] ?? '';
    $rid = (int)$_POST['id'];
    // pastikan kamar milik kos milik pemilik
    $st = $pdo->prepare('SELECT r.*, k.owner_id, k.name kname FROM rooms r JOIN kos k ON k.id = r.kos_id WHERE r.id = ? AND k.owner_id = ?');
    $st->execute([$rid, $u['id']]);
    $r = $st->fetch();
    if ($r) {
        if ($act === 'del') {
            $pdo->prepare('DELETE FROM rooms WHERE id = ?')->execute([$rid]);
            flash_set('success', 'Kamar dihapus.');
        } elseif ($act === 'status') {
            $st = $pdo->prepare("UPDATE rooms SET status = ? WHERE id = ?")->execute([$_POST['status'] ?? 'available', $rid]);
            flash_set('success', 'Status kamar diperbarui.');
        }
    }
    redirect('owner/rooms.php?kos=' . $kosId);
}

$rooms = $pdo->prepare('SELECT * FROM rooms WHERE kos_id = ? ORDER BY price');
$rooms->execute([$kosId]);
$rooms = $rooms->fetchAll();

page_start('Manajemen Kamar', 'rooms.php', ['<link href="' . BASE_URL . 'owner/christmas.css" rel="stylesheet">']);
?>
<h4 class="fw-bold mb-3">Manajemen Kamar</h4>
<div class="d-flex gap-2 mb-3 flex-wrap align-items-center">
  <select class="form-select w-auto" onchange="location.href='rooms.php?kos='+this.value">
    <?php foreach ($myKos as $k): ?><option value="<?= $k['id'] ?>" <?= $kosId === (int)$k['id'] ? 'selected' : '' ?>><?= e($k['name']) ?></option><?php endforeach; ?>
  </select>
  <a class="btn btn-primary rounded-pill" href="room_form.php?kos=<?= $kosId ?>"><i class="bi bi-plus-lg"></i> Tambah Kamar</a>
</div>
<div class="row g-3">
<?php foreach ($rooms as $r):
  $roomImg = 'https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af?w=400&q=60';
  if (!empty($r['photo'])) {
      $roomImg = preg_match('#^https?://#i', $r['photo']) || str_starts_with($r['photo'], '/')
          ? $r['photo']
          : '../' . ltrim($r['photo'], '/');
  }
?>
  <div class="col-md-4">
    <div class="card border-0 shadow-sm room-card h-100 overflow-hidden">
      <img src="<?= e($roomImg) ?>" class="card-img-top" style="width:100%;height:150px;object-fit:cover" onerror="this.src='https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af?w=400&q=60'">
      <div class="card-body">
        <div class="d-flex justify-content-between"><b><?= e($r['name']) ?></b><?= badge($r['status']) ?></div>
        <div class="small text-muted mb-1"><?= e($r['facilities']) ?></div>
        <div class="price-tag mb-2"><?= rupiah($r['price']) ?>/bln</div>
        <div class="d-flex gap-1">
          <a class="btn btn-sm btn-outline-primary flex-fill" href="room_form.php?kos=<?= $kosId ?>&id=<?= $r['id'] ?>"><i class="bi bi-pencil"></i></a>
          <form method="post" class="d-flex gap-1 flex-fill" onsubmit="return confirm('Hapus kamar ini?')">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="id" value="<?= $r['id'] ?>">
            <button name="act" value="del" class="btn btn-sm btn-outline-danger flex-fill"><i class="bi bi-trash"></i></button>
          </form>
        </div>
        <form method="post" class="d-flex gap-1 mt-2">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="id" value="<?= $r['id'] ?>">
          <select name="status" class="form-select form-select-sm">
            <?php foreach (['available'=>'Tersedia','occupied'=>'Terisi','maintenance'=>'Perbaikan'] as $v => $l): ?>
            <option value="<?= $v ?>" <?= $r['status'] === $v ? 'selected' : '' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select>
          <button name="act" value="status" class="btn btn-sm btn-outline-secondary">Set</button>
        </form>
      </div>
    </div>
  </div>
<?php endforeach; if (!$rooms): ?>
  <div class="col-12"><div class="alert alert-info">Belum ada kamar di <?= e($curKos['name']) ?>.</div></div>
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
