<?php

/** Verifikasi & Manajemen Data Kos (admin) */
require_once __DIR__ . '/../includes/layout.php';
require_role('admin');

$tab = $_GET['tab'] ?? 'all';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $id = (int)$_POST['id'];
  $act = $_POST['act'] ?? '';
  $st = $pdo->prepare('SELECT k.*, u.name owner_name FROM kos k JOIN users u ON u.id = k.owner_id WHERE k.id = ?');
  $st->execute([$id]);
  $k = $st->fetch();
  if ($k) {
    if ($act === 'approve') {
      $pdo->prepare("UPDATE kos SET status='approved', admin_note=NULL WHERE id = ?")->execute([$id]);
      log_activity(null, "Admin menyetujui publikasi {$k['name']}");
      notify((int)$k['owner_id'], 'Kos Disetujui', "Kos {$k['name']} telah disetujui admin dan tampil di pencarian.");
      flash_set('success', "Kos {$k['name']} disetujui dan dipublikasikan.");
    } elseif ($act === 'reject') {
      $note = trim($_POST['note'] ?? '') ?: 'Data tidak lengkap / tidak memenuhi ketentuan.';
      $pdo->prepare("UPDATE kos SET status='rejected', admin_note=? WHERE id = ?")->execute([$note, $id]);
      log_activity(null, "Admin menolak publikasi {$k['name']}");
      notify((int)$k['owner_id'], 'Kos Ditolak', "Kos {$k['name']} ditolak admin. Alasan: $note");
      flash_set('success', "Kos {$k['name']} ditolak.");
    } elseif ($act === 'delete') {
      $pdo->prepare('DELETE FROM kos WHERE id = ?')->execute([$id]);
      log_activity(null, "Admin menghapus data kos {$k['name']}");
      flash_set('success', "Data kos dihapus.");
    } elseif ($act === 'unpublish') {
      $pdo->prepare("UPDATE kos SET status='pending' WHERE id = ?")->execute([$id]);
      flash_set('success', 'Kos dikembalikan ke verifikasi.');
    }
  }
  redirect('admin/kos.php?tab=' . e($tab));
}

$sql = "SELECT k.*, u.name owner_name, u.email owner_email,
        (SELECT COUNT(*) FROM rooms r WHERE r.kos_id = k.id) room_count,
        (SELECT photo FROM kos_photos p WHERE p.kos_id = k.id LIMIT 1) photo
        FROM kos k JOIN users u ON u.id = k.owner_id";
if ($tab === 'pending') $sql .= " WHERE k.status = 'pending'";
if ($tab === 'approved') $sql .= " WHERE k.status = 'approved'";
if ($tab === 'rejected') $sql .= " WHERE k.status = 'rejected'";
if (isset($_GET['q']) && trim($_GET['q']) !== '') {
  $sql .= ($tab === 'all' ? ' WHERE' : ' AND') . " k.name LIKE ?";
  $params[] = '%' . trim($_GET['q']) . '%';
}
$sql .= ' ORDER BY k.created_at DESC';
$st = $pdo->prepare($sql);
$st->execute($params ?? []);
$rows = $st->fetchAll();

page_start($tab === 'all' ? 'Data Kos' : 'Verifikasi Kos', $tab === 'all' ? 'kos.php' : 'kos.php?tab=pending', ['<link href="' . BASE_URL . 'admin/christmas.css" rel="stylesheet">', !empty(current_user()['photo']) ? '<script defer src="' . BASE_URL . 'admin/avatar-fix.js" data-admin-avatar="' . e(str_starts_with(current_user()['photo'], 'http') ? current_user()['photo'] : BASE_URL . ltrim(current_user()['photo'], '/')) . '"></script>' : '']);
?>
<h4 class="fw-bold mb-3"><?= $tab === 'all' ? 'Data Kos' : 'Verifikasi Kos' ?></h4>
<?php if ($tab !== 'all'): ?>
  <ul class="nav nav-pills mb-3">
    <li class="nav-item"><a class="nav-link <?= $tab === 'pending' ? 'active' : '' ?>" href="?tab=pending">Menunggu Verifikasi</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'approved' ? 'active' : '' ?>" href="?tab=approved">Disetujui</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'rejected' ? 'active' : '' ?>" href="?tab=rejected">Ditolak</a></li>
  </ul>
<?php endif; ?>

<div class="row g-3">
  <?php foreach ($rows as $k): ?>
    <div class="col-md-6 col-xl-4">
      <div class="card border-0 shadow-sm h-100">
        <img src="<?= e($k['photo'] ? (str_starts_with($k['photo'], 'http') ? $k['photo'] : BASE_URL . ltrim($k['photo'], '/')) : 'https://images.unsplash.com/photo-1560184897-ae75f418493e?w=600&q=60') ?>" style="height:150px;object-fit:cover" class="card-img-top" onerror="this.src='https://images.unsplash.com/photo-1560184897-ae75f418493e?w=600&q=60'">
        <div class="card-body">
          <div class="d-flex justify-content-between"><b><?= e($k['name']) ?></b><?= badge($k['status']) ?></div>
          <p class="small text-muted mb-1"><i class="bi bi-geo-alt"></i> <?= e($k['address']) ?>, <?= e($k['city']) ?></p>
          <p class="small mb-1">Pemilik: <b><?= e($k['owner_name']) ?></b></p>
          <p class="small mb-1">Tipe: <?= e(ucfirst($k['type'])) ?> · Kamar: <?= (int)$k['room_count'] ?></p>
          <?php if ($k['admin_note']): ?><div class="small alert alert-danger py-1 px-2 mb-1">Catatan: <?= e($k['admin_note']) ?></div><?php endif; ?>
          <div class="d-flex gap-1 mt-2">
            <a class="btn btn-sm btn-outline-secondary flex-fill" href="kos_detail.php?id=<?= $k['id'] ?>"><i class="bi bi-eye"></i> Periksa</a>
            <?php if ($k['status'] === 'pending'): ?>
              <form method="post" class="d-flex gap-1 flex-fill" onsubmit="return confirm('Setujui kos ini?')">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="id" value="<?= $k['id'] ?>">
                <button name="act" value="approve" class="btn btn-sm btn-success flex-fill"><i class="bi bi-check"></i> Setujui</button>
              </form>
              <form method="post" class="d-flex gap-1 flex-fill" onsubmit="return confirm('Tolak kos ini?')">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="id" value="<?= $k['id'] ?>">
                <button name="act" value="reject" class="btn btn-sm btn-danger flex-fill"><i class="bi bi-x"></i> Tolak</button>
              </form>
            <?php else: ?>
              <form method="post" class="d-flex gap-1 flex-fill" onsubmit="return confirm('Hapus data kos ini?')">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="id" value="<?= $k['id'] ?>">
                <button name="act" value="delete" class="btn btn-sm btn-outline-danger flex-fill"><i class="bi bi-trash"></i> Hapus</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach;
  if (!$rows): ?>
    <div class="col-12">
      <div class="alert alert-info">Tidak ada data pada tab ini.</div>
    </div>
  <?php endif; ?>
</div>
<?php page_end(); ?>