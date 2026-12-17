<?php
/** Detail Kos (pemilik) */
require_once __DIR__ . '/../includes/layout.php';
require_role('owner');
$u = current_user();

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT k.*, c.name cat_name FROM kos k JOIN categories c ON c.id = k.category_id WHERE k.id = ? AND k.owner_id = ?');
$st->execute([$id, $u['id']]);
$kos = $st->fetch();
if (!$kos) { flash_set('error', 'Kos tidak ditemukan.'); redirect('owner/kos.php'); }

$photos = $pdo->prepare('SELECT photo FROM kos_photos WHERE kos_id = ? ORDER BY id DESC');
$photos->execute([$id]); $photos = $photos->fetchAll(PDO::FETCH_COLUMN);
$rooms = $pdo->prepare('SELECT * FROM rooms WHERE kos_id = ? ORDER BY price');
$rooms->execute([$id]); $rooms = $rooms->fetchAll();
$facs = $pdo->prepare('SELECT f.name, f.icon FROM kos_facilities kf JOIN facilities f ON f.id = kf.facility_id WHERE kf.kos_id = ?');
$facs->execute([$id]); $facs = $facs->fetchAll();

page_start('Detail Kos', 'kos.php', ['<link href="' . BASE_URL . 'owner/christmas.css" rel="stylesheet">']);
$kosImg = 'https://images.unsplash.com/photo-1560184897-ae75f418493e?w=900&q=60';
if (!empty($photos[0])) {
    $kosImg = preg_match('#^https?://#i', $photos[0]) || str_starts_with($photos[0], '/')
        ? $photos[0]
        : '../' . ltrim($photos[0], '/');
}
?>
<a href="kos.php" class="btn btn-link btn-sm text-decoration-none mb-2"><i class="bi bi-arrow-left"></i> Kembali</a>
<div class="card border-0 shadow-sm mb-3">
  <img src="<?= e($kosImg) ?>" class="detail-photo" onerror="this.src='https://images.unsplash.com/photo-1560184897-ae75f418493e?w=900&q=60'">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
      <div><h4 class="fw-bold mb-0"><?= e($kos['name']) ?> <?= badge($kos['status']) ?></h4>
      <span class="badge bg-primary text-uppercase"><?= e($kos['type']) ?></span> <span class="badge bg-secondary"><?= e($kos['cat_name']) ?></span></div>
      <div class="d-flex gap-2">
        <a href="kos_form.php?id=<?= $id ?>" class="btn btn-primary rounded-pill"><i class="bi bi-pencil"></i> Edit</a>
        <a href="rooms.php?kos=<?= $id ?>" class="btn btn-success rounded-pill"><i class="bi bi-door-open"></i> Kelola Kamar</a>
      </div>
    </div>
    <hr>
    <p class="mb-1"><i class="bi bi-geo-alt"></i> <?= e($kos['address']) ?>, <?= e($kos['city']) ?>, <?= e($kos['province']) ?></p>
    <p class="mb-1 text-muted small"><?= nl2br(e($kos['description'])) ?></p>
    <p class="mb-3 small"><b>Peraturan:</b> <?= nl2br(e($kos['rules'] ?: '-')) ?></p>
    <p class="mb-1 fw-bold">Fasilitas:</p>
    <?php foreach ($facs as $f): ?><span class="badge bg-light text-dark border me-1 mb-1"><i class="bi bi-<?= e($f['icon']) ?>"></i> <?= e($f['name']) ?></span><?php endforeach; ?>
    <?php if ($kos['admin_note']): ?><div class="alert alert-danger small mt-2 mb-0">Catatan admin: <?= e($kos['admin_note']) ?></div><?php endif; ?>
  </div>
</div>
<div class="card border-0 shadow-sm"><div class="card-body">
  <h6 class="fw-bold mb-3">Kamar (<?= count($rooms) ?>)</h6>
  <table class="table align-middle">
    <thead><tr><th>Kamar</th><th>Fasilitas</th><th>Harga</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($rooms as $r): ?>
    <tr><td><b><?= e($r['name']) ?></b></td><td class="small"><?= e($r['facilities']) ?></td><td><?= rupiah($r['price']) ?></td><td><?= badge($r['status']) ?></td></tr>
    <?php endforeach; if (!$rooms): ?><tr><td colspan="4" class="text-muted text-center">Belum ada kamar.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div></div>
<?php
$navPhoto = current_user()['photo'] ?? '';
$navPhotoJs = [];
if ($navPhoto && !preg_match('#^https?://#i', $navPhoto) && !str_starts_with($navPhoto, '/')) {
    $navPhotoJs[] = '<script>document.querySelectorAll(".nav-avatar img").forEach(function(img){img.src=' . json_encode('../' . ltrim($navPhoto, '/'), JSON_UNESCAPED_SLASHES) . ';});</script>';
}
page_end($navPhotoJs);
?>
