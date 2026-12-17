<?php
/**
 * Kartu kos versi tema Natal untuk dashboard penyewa (tenant).
 * Menghasilkan kartu saja (tanpa kolom grid) agar bisa diletakkan
 * di dalam kolom oleh pemanggil. File kartu publik tidak diubah.
 */
require_once __DIR__ . '/kos_card.php';

function tenant_kos_card(array $row, bool $fav = false): string {
    $typeBadge = ['putra' => 'primary', 'putri' => 'danger', 'campur' => 'success'];
    $photo = $row['photo']
        ? (preg_match('#^https?://#', $row['photo']) ? $row['photo'] : BASE_URL . $row['photo'])
        : 'https://images.unsplash.com/photo-1560184897-ae75f418493e?w=600&q=60';
    $url = BASE_URL . 'detail.php?id=' . (int)$row['id'];
    ob_start(); ?>
<div class="card tn-kos-card h-100">
  <a href="<?= e($url) ?>" class="position-relative d-block">
    <img src="<?= e($photo) ?>" class="tn-photo" alt="<?= e($row['name']) ?>" onerror="this.src='https://images.unsplash.com/photo-1560184897-ae75f418493e?w=600&q=60'">
    <span class="badge bg-<?= $typeBadge[$row['type']] ?? 'secondary' ?> position-absolute top-0 end-0 m-2 text-uppercase"><?= e($row['type']) ?></span>
    <?php if ($fav): ?><span class="badge bg-danger position-absolute top-0 start-0 m-2"><i class="bi bi-heart-fill"></i></span><?php endif; ?>
  </a>
  <div class="card-body">
    <h6 class="card-title fw-bold mb-1"><a href="<?= e($url) ?>" class="text-decoration-none"><?= e($row['name']) ?></a></h6>
    <p class="small text-muted mb-2"><i class="bi bi-geo-alt"></i> <?= e($row['city']) ?></p>
    <div class="d-flex justify-content-between align-items-center">
      <span class="price-tag"><?= rupiah($row['price_min']) ?><span class="text-muted small fw-normal">/bln</span></span>
      <span class="rating-stars small"><i class="bi bi-star-fill"></i> <?= number_format((float)$row['avg_rating'], 1) ?></span>
    </div>
  </div>
</div>
<?php return ob_get_clean();
}
