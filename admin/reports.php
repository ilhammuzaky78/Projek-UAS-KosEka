<?php

/** Manajemen Pengaduan (admin) */
require_once __DIR__ . '/../includes/layout.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $id = (int)$_POST['id'];
  $act = $_POST['act'] ?? '';
  $note = trim($_POST['note'] ?? '');
  $map = ['process' => 'processing', 'resolve' => 'resolved', 'reject' => 'rejected'];
  if (isset($map[$act])) {
    $pdo->prepare('UPDATE reports SET status = ?, admin_note = ? WHERE id = ?')->execute([$map[$act], $note, $id]);
    $st = $pdo->prepare('SELECT * FROM reports WHERE id = ?');
    $st->execute([$id]);
    $r = $st->fetch();
    notify((int)$r['reporter_id'], 'Pengaduan Diperbarui', "Pengaduan #{$id} kini berstatus " . badge($map[$act]) . '.');
    log_activity(null, 'Admin menindaklanjuti pengaduan #' . $id);
    flash_set('success', 'Status pengaduan diperbarui.');
  }
  redirect('admin/reports.php');
}

$f = $_GET['status'] ?? '';
$sql = "SELECT r.*, u.name reporter_name, u.role reporter_role FROM reports r JOIN users u ON u.id = r.reporter_id";
if (in_array($f, ['new', 'processing', 'resolved', 'rejected'], true)) $sql .= ' WHERE r.status = ' . $pdo->quote($f);
$sql .= ' ORDER BY FIELD(r.status,"new","processing","resolved","rejected"), r.created_at DESC';
$rows = $pdo->query($sql)->fetchAll();

$labels = ['kos' => 'Kos', 'user' => 'Pengguna', 'review' => 'Review'];

page_start('Manajemen Pengaduan', 'reports.php', ['<link href="' . BASE_URL . 'admin/christmas.css" rel="stylesheet">', !empty(current_user()['photo']) ? '<script defer src="' . BASE_URL . 'admin/avatar-fix.js" data-admin-avatar="' . e(str_starts_with(current_user()['photo'], 'http') ? current_user()['photo'] : BASE_URL . ltrim(current_user()['photo'], '/')) . '"></script>' : '']);
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h4 class="fw-bold mb-0">Manajemen Pengaduan</h4>
  <form class="d-flex gap-2">
    <select name="status" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
      <option value="">Semua Status</option>
      <?php foreach (['new' => 'Baru', 'processing' => 'Diproses', 'resolved' => 'Selesai', 'rejected' => 'Ditolak'] as $k2 => $l): ?>
        <option value="<?= $k2 ?>" <?= $f === $k2 ? 'selected' : '' ?>><?= $l ?></option>
      <?php endforeach; ?>
    </select>
  </form>
</div>

<?php foreach ($rows as $r): ?>
  <div class="card border-0 shadow-sm mb-2">
    <div class="card-body">
      <div class="d-flex justify-content-between flex-wrap gap-2">
        <div>
          <b>Pengaduan #<?= $r['id'] ?></b> — <span class="badge bg-secondary"><?= $labels[$r['target_type']] ?></span> (target ID <?= $r['target_id'] ?>)
          <?= badge($r['status']) ?>
          <div class="small text-muted">Pelapor: <b><?= e($r['reporter_name']) ?></b> (<?= e($r['reporter_role']) ?>) · <?= tanggal($r['created_at']) ?></div>
          <div class="mt-1"><span class="badge bg-light text-dark border"><?= e($r['type']) ?></span></div>
        </div>
      </div>
      <p class="mt-2 mb-1"><?= nl2br(e($r['description'])) ?></p>
      <?php if ($r['admin_note']): ?><div class="small alert alert-info py-1 px-2 mb-2">Tindak lanjut: <?= e($r['admin_note']) ?></div><?php endif; ?>
      <?php if (in_array($r['status'], ['new', 'processing'], true)): ?>
        <form method="post" class="d-flex gap-2 mt-2">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="id" value="<?= $r['id'] ?>">
          <input type="text" name="note" class="form-control form-control-sm" placeholder="Catatan tindak lanjut..." value="<?= e($r['admin_note']) ?>" style="max-width:340px">
          <?php if ($r['status'] === 'new'): ?>
            <button name="act" value="process" class="btn btn-sm btn-info"><i class="bi bi-play"></i> Tindak Lanjuti</button>
          <?php endif; ?>
          <button name="act" value="resolve" class="btn btn-sm btn-success"><i class="bi bi-check2-circle"></i> Selesaikan</button>
          <button name="act" value="reject" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x-circle"></i> Tolak</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
<?php endforeach;
if (!$rows): ?><div class="alert alert-info">Belum ada pengaduan.</div><?php endif; ?>
<?php page_end(); ?>