<?php
/** Daftar Favorit (penyewa) */
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/kos_card.php';
require_once __DIR__ . '/../includes/tenant_kos_card.php';
require_role('tenant');
$u = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $kid = (int)$_POST['kos_id'];
    $pdo->prepare('DELETE FROM favorites WHERE user_id = ? AND kos_id = ?')->execute([$u['id'], $kid]);
    flash_set('success', 'Kos dihapus dari favorit.');
    redirect('tenant/favorites.php');
}

$rows = $pdo->prepare(kos_query_base() . ' AND k.id IN (SELECT kos_id FROM favorites WHERE user_id = ?) GROUP BY k.id ORDER BY k.created_at DESC');
$rows->execute([$u['id']]);
$rows = $rows->fetchAll();

page_start('Kos Favorit', 'favorites.php');
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <h3 class="tn-title mb-0"><i class="bi bi-heart-fill text-danger"></i> Kos Favorit Saya</h3>
  <a href="<?= BASE_URL ?>search.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-search"></i> Cari Kos Lain</a>
</div>
<div class="row">
<?php foreach ($rows as $k): ?>
  <div class="col-md-6 col-xl-4 mb-4">
    <?= tenant_kos_card($k, true) ?>
    <form method="post" class="mt-2">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="kos_id" value="<?= $k['id'] ?>">
      <button class="btn btn-sm btn-outline-danger w-100"><i class="bi bi-trash"></i> Hapus dari Favorit</button>
    </form>
  </div>
<?php endforeach; if (!$rows): ?>
  <div class="col-12"><div class="alert alert-info"><i class="bi bi-info-circle"></i> Belum ada kos favorit. Temukan kos di <a href="<?= BASE_URL ?>search.php">halaman pencarian</a>.</div></div>
<?php endif; ?>
</div>
<?php page_end(); ?>
