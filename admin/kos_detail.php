<?php

/** Detail / Pemeriksaan Kos (admin) */
require_once __DIR__ . '/../includes/layout.php';
require_role('admin');

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT k.*, u.name owner_name, u.email owner_email, u.phone owner_phone, c.name cat_name
                     FROM kos k JOIN users u ON u.id = k.owner_id JOIN categories c ON c.id = k.category_id WHERE k.id = ?');
$st->execute([$id]);
$kos = $st->fetch();
if (!$kos) {
  flash_set('error', 'Kos tidak ditemukan.');
  redirect('admin/kos.php?tab=all');
}

$photos = $pdo->prepare('SELECT photo FROM kos_photos WHERE kos_id = ?');
$photos->execute([$id]);
$photos = $photos->fetchAll(PDO::FETCH_COLUMN);
$rooms = $pdo->prepare('SELECT * FROM rooms WHERE kos_id = ? ORDER BY price');
$rooms->execute([$id]);
$rooms = $rooms->fetchAll();
$facs = $pdo->prepare('SELECT f.name FROM kos_facilities kf JOIN facilities f ON f.id = kf.facility_id WHERE kf.kos_id = ?');
$facs->execute([$id]);
$facs = $facs->fetchAll(PDO::FETCH_COLUMN);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $act = $_POST['act'] ?? '';
  if ($act === 'approve') {
    $pdo->prepare("UPDATE kos SET status='approved', admin_note=NULL WHERE id=?")->execute([$id]);
    notify((int)$kos['owner_id'], 'Kos Disetujui', "Kos {$kos['name']} disetujui admin.");
    flash_set('success', 'Kos disetujui dan dipublikasikan.');
  } elseif ($act === 'reject') {
    $note = trim($_POST['note'] ?? '') ?: 'Data tidak lengkap.';
    $pdo->prepare("UPDATE kos SET status='rejected', admin_note=? WHERE id=?")->execute([$note, $id]);
    notify((int)$kos['owner_id'], 'Kos Ditolak', "Kos {$kos['name']} ditolak. Alasan: $note");
    flash_set('success', 'Kos ditolak.');
  } elseif ($act === 'unpublish') {
    $pdo->prepare("UPDATE kos SET status='pending' WHERE id=?")->execute([$id]);
    flash_set('success', 'Kos dikembalikan ke verifikasi.');
  }
  redirect('admin/kos_detail.php?id=' . $id);
}

page_start('Detail Kos', 'kos.php', ['<link href="' . BASE_URL . 'admin/christmas.css" rel="stylesheet">', !empty(current_user()['photo']) ? '<script defer src="' . BASE_URL . 'admin/avatar-fix.js" data-admin-avatar="' . e(str_starts_with(current_user()['photo'], 'http') ? current_user()['photo'] : BASE_URL . ltrim(current_user()['photo'], '/')) . '"></script>' : '']);
?>
<a href="kos.php?tab=all" class="btn btn-link btn-sm text-decoration-none mb-2"><i class="bi bi-arrow-left"></i> Kembali</a>
<div class="card border-0 shadow-sm mb-3">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-start">
      <div>
        <h4 class="fw-bold mb-0"><?= e($kos['name']) ?> <?= badge($kos['status']) ?></h4>
        <span class="badge bg-primary text-uppercase"><?= e($kos['type']) ?></span> <span class="badge bg-secondary"><?= e($kos['cat_name']) ?></span>
      </div>
    </div>
    <hr>
    <div class="row">
      <div class="col-md-6">
        <p class="mb-1"><b>Pemilik:</b> <?= e($kos['owner_name']) ?> (<?= e($kos['owner_email']) ?> / <?= e($kos['owner_phone'] ?: '-') ?>)</p>
        <p class="mb-1"><b>Alamat:</b> <?= e($kos['address']) ?>, <?= e($kos['city']) ?>, <?= e($kos['province']) ?></p>
        <p class="mb-1"><b>Koordinat:</b> <?= e($kos['latitude'] ?: '-') ?>, <?= e($kos['longitude'] ?: '-') ?></p>
        <p class="mb-1"><b>Deskripsi:</b><br><?= nl2br(e($kos['description'])) ?></p>
        <p class="mb-0"><b>Peraturan:</b><br><?= nl2br(e($kos['rules'] ?: '-')) ?></p>
      </div>
      <div class="col-md-6">
        <p class="mb-2"><b>Fasilitas:</b></p>
        <div class="mb-3"><?php foreach ($facs as $f): ?><span class="badge bg-light text-dark border me-1 mb-1"><?= e($f) ?></span><?php endforeach; ?></div>
        <p class="mb-2"><b>Foto (<?= count($photos) ?>):</b></p>
        <div class="d-flex flex-wrap gap-2 mb-3">
          <?php foreach ($photos as $p): ?><img src="<?= e(str_starts_with($p, 'http') ? $p : BASE_URL . ltrim($p, '/')) ?>" style="height:80px;width:110px;object-fit:cover;border-radius:.5rem"><?php endforeach;
                                                                                                                                                                                                if (!$photos): ?><span class="text-muted small">Tidak ada foto.</span><?php endif; ?>
        </div>
        <table class="table table-sm table-striped">
          <thead>
            <tr>
              <th>Kamar</th>
              <th>Harga</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rooms as $r): ?><tr>
                <td><?= e($r['name']) ?> <span class="text-muted small">(<?= e($r['facilities']) ?>)</span></td>
                <td><?= rupiah($r['price']) ?></td>
                <td><?= badge($r['status']) ?></td>
              </tr><?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <hr>
    <form method="post" class="row g-2 align-items-end">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <div class="col-md-4"><label class="form-label small">Catatan verifikasi (untuk penolakan)</label>
        <input type="text" name="note" class="form-control" placeholder="Contoh: Foto tidak sesuai">
      </div>
      <div class="col-md-8 d-flex gap-2">
        <?php if ($kos['status'] === 'pending'): ?>
          <button name="act" value="approve" class="btn btn-success"><i class="bi bi-check-circle"></i> Setujui Publikasi</button>
          <button name="act" value="reject" class="btn btn-danger"><i class="bi bi-x-circle"></i> Tolak</button>
        <?php else: ?>
          <button name="act" value="unpublish" class="btn btn-warning"><i class="bi bi-arrow-counterclockwise"></i> Kembalikan ke Verifikasi</button>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>
<?php page_end(); ?>