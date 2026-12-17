<?php
/** Pengaduan / Laporan (shared untuk penyewa & pemilik) */
require_once __DIR__ . '/config/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_role('tenant', 'owner');
$u = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $ttype = in_array($_POST['target_type'] ?? '', ['kos','user','review'], true) ? $_POST['target_type'] : 'kos';
    $tid = (int)($_POST['target_id'] ?? 0);
    $type = trim($_POST['type'] ?? 'Lainnya');
    $desc = trim($_POST['description'] ?? '');
    if ($tid <= 0 || $desc === '') {
        flash_set('error', 'Lengkapi target dan deskripsi laporan.');
    } else {
        $pdo->prepare('INSERT INTO reports (reporter_id, target_type, target_id, type, description) VALUES (?,?,?,?,?)')
            ->execute([$u['id'], $ttype, $tid, $type, $desc]);
        log_activity((int)$u['id'], 'Pengguna mengirim laporan/pengaduan baru');
        flash_set('success', 'Laporan terkirim. Admin akan menindaklanjuti.');
    }
    redirect('report.php');
}

$myReports = $pdo->prepare('SELECT * FROM reports WHERE reporter_id = ? ORDER BY created_at DESC');
$myReports->execute([$u['id']]);
$myReports = $myReports->fetchAll();

page_start('Pengaduan', '../report.php');
?>
<div class="row g-3">
  <div class="col-lg-5">
    <div class="card <?= $u['role'] === 'tenant' ? 'tn-card' : 'border-0 shadow-sm' ?> mb-3"><div class="card-body">
      <h6 class="fw-bold mb-3"><i class="bi bi-megaphone"></i> Kirim Laporan / Pengaduan</h6>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <div class="mb-2"><label class="form-label small">Jenis Target</label>
          <select name="target_type" class="form-select">
            <option value="kos">Kos</option>
            <option value="user">Pengguna (pemilik/penyewa)</option>
            <option value="review">Ulasan/Review</option>
          </select></div>
        <div class="mb-2"><label class="form-label small">ID Target</label>
          <input type="number" name="target_id" class="form-control" value="<?= e($_GET['target_id'] ?? '') ?>" required>
          <div class="small text-muted">ID kos terlihat di URL halaman detail kos (?id=...). Untuk ulasan/pengguna, tulis ID yang relevan.</div></div>
        <div class="mb-2"><label class="form-label small">Jenis Laporan</label>
          <select name="type" class="form-select">
            <option>Informasi tidak sesuai</option><option>Penipuan / pembayaran bermasalah</option>
            <option>Konten tidak pantas</option><option>Perilaku tidak pantas</option><option>Lainnya</option>
          </select></div>
        <div class="mb-3"><label class="form-label small">Deskripsi *</label>
          <textarea name="description" rows="4" class="form-control" required placeholder="Jelaskan laporan Anda..."></textarea></div>
        <button class="btn btn-primary rounded-pill"><i class="bi bi-send"></i> Kirim Laporan</button>
      </form>
    </div></div>
  </div>
  <div class="col-lg-7">
    <h6 class="fw-bold mb-3">Laporan Saya</h6>
    <?php foreach ($myReports as $r): ?>
    <div class="card <?= $u['role'] === 'tenant' ? 'tn-card' : 'border-0 shadow-sm' ?> mb-2"><div class="card-body">
      <div class="d-flex justify-content-between">
        <b>#<?= $r['id'] ?> · <?= e(ucfirst($r['target_type'])) ?> (ID <?= $r['target_id'] ?>)</b>
        <?= badge($r['status']) ?>
      </div>
      <span class="badge bg-light text-dark border my-1"><?= e($r['type']) ?></span>
      <p class="small my-1"><?= nl2br(e($r['description'])) ?></p>
      <?php if ($r['admin_note']): ?><div class="small alert alert-info py-1 px-2 mb-0">Tindak lanjut admin: <?= e($r['admin_note']) ?></div><?php endif; ?>
      <div class="small text-muted mt-1"><?= tanggal($r['created_at']) ?></div>
    </div></div>
    <?php endforeach; if (!$myReports): ?><div class="alert alert-info">Belum ada laporan.</div><?php endif; ?>
  </div>
</div>
<?php page_end(); ?>
