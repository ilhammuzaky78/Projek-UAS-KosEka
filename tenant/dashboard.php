<?php
/** Dashboard Penyewa */
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/kos_card.php';
require_role('tenant');
$u = current_user();
$uid = (int)$u['id'];

$myFavs = $pdo->query("SELECT k.id FROM favorites f JOIN kos k ON k.id = f.kos_id WHERE f.user_id = $uid LIMIT 8")->fetchAll(PDO::FETCH_COLUMN);
$favKos = $myFavs ? $pdo->query(kos_query_base() . ' AND k.id IN (' . implode(',', array_map('intval', $myFavs)) . ') GROUP BY k.id')->fetchAll() : [];

page_start('Dashboard Penyewa', 'dashboard.php');
?>
<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
  <div>
    <h3 class="tn-title mb-1">Ringkasan Penyewa</h3>
    <p class="tn-subtitle mb-0">Selamat datang kembali, <?= e($u['name']) ?>. Berikut aktivitas sewa dan tagihan Anda.</p>
  </div>
  <a href="<?= BASE_URL ?>search.php" class="btn btn-success"><i class="bi bi-search"></i> Cari Kos</a>
</div>
<?php if ($favKos): ?>
<div id="favGallery" class="carousel slide tn-fav-gallery">
  <span class="tn-fav-frame" aria-hidden="true"></span>
  <div class="tn-fav-head">
    <span class="tn-fav-eyebrow"><i class="bi bi-heart-fill"></i> Favorit Saya</span>
    <h4 class="tn-fav-title">Galeri Kos Favorit</h4>
    <p class="tn-fav-sub">Geser untuk melihat kos yang Anda simpan.</p>
    <a class="tn-fav-all" href="favorites.php">Lihat semua favorit <i class="bi bi-arrow-right"></i></a>
  </div>
  <div class="carousel-inner">
    <?php foreach ($favKos as $i => $k):
      $photo = $k['photo']
        ? (preg_match('#^https?://#', $k['photo']) ? $k['photo'] : BASE_URL . $k['photo'])
        : 'https://images.unsplash.com/photo-1560184897-ae75f418493e?w=1200&q=70';
      $url = BASE_URL . 'detail.php?id=' . (int)$k['id'];
    ?>
    <div class="carousel-item<?= $i === 0 ? ' active' : '' ?>">
      <a href="<?= e($url) ?>" class="tn-fav-slide-link d-block position-relative">
        <img src="<?= e($photo) ?>" class="tn-fav-img" alt="<?= e($k['name']) ?>" onerror="this.src='https://images.unsplash.com/photo-1560184897-ae75f418493e?w=1200&q=70'">
        <span class="tn-fav-badge"><?= e($k['type']) ?></span>
        <div class="tn-fav-caption">
          <h4><?= e($k['name']) ?></h4>
          <div class="tn-fav-meta">
            <span><i class="bi bi-geo-alt"></i> <?= e($k['city']) ?></span>
            <span><i class="bi bi-cash-coin"></i> <?= rupiah($k['price_min']) ?><span class="tn-fav-per">/bln</span></span>
            <span><i class="bi bi-star-fill"></i> <?= number_format((float)$k['avg_rating'], 1) ?></span>
          </div>
        </div>
      </a>
    </div>
    <?php endforeach; ?>
  </div>
  <button class="carousel-control-prev tn-fav-nav" type="button" data-bs-target="#favGallery" data-bs-slide="prev" aria-label="Sebelumnya">
    <span class="tn-fav-nav-btn"><i class="bi bi-chevron-left"></i></span>
  </button>
  <button class="carousel-control-next tn-fav-nav" type="button" data-bs-target="#favGallery" data-bs-slide="next" aria-label="Berikutnya">
    <span class="tn-fav-nav-btn"><i class="bi bi-chevron-right"></i></span>
  </button>
  <div class="carousel-indicators tn-fav-dots">
    <?php foreach ($favKos as $i => $k): ?>
    <button type="button" data-bs-target="#favGallery" data-bs-slide-to="<?= $i ?>"<?= $i === 0 ? ' class="active"' : '' ?> aria-label="Slide <?= $i + 1 ?>"></button>
    <?php endforeach; ?>
  </div>
</div>
<?php else: ?>
<div class="tn-fav-gallery tn-fav-gallery-empty">
  <span class="tn-fav-frame" aria-hidden="true"></span>
  <div class="tn-fav-head">
    <span class="tn-fav-eyebrow"><i class="bi bi-heart-fill"></i> Favorit Saya</span>
    <h4 class="tn-fav-title">Galeri Kos Favorit</h4>
    <p class="tn-fav-sub">Kos yang Anda simpan akan tampil di sini.</p>
  </div>
  <div class="tn-fav-empty">
    <i class="bi bi-heart"></i>
    <p>Belum ada kos favorit.</p>
    <a href="<?= BASE_URL ?>search.php" class="btn btn-success btn-sm"><i class="bi bi-search"></i> Cari Kos</a>
  </div>
</div>
<?php endif; ?>
<?php page_end(['<script>
document.querySelectorAll(".tn-fav-gallery.carousel").forEach(function (el) {
  new bootstrap.Carousel(el, { interval: false, ride: false, touch: true });
});
</script>']); ?>
