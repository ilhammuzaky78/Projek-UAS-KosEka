<?php
/** Kartu kos reusable. $row minimal: id, name, type, city, price_min, photo, avg_rating, is_fav */
function kos_card(array $row, bool $fav = false): string {
    $typeBadge = ['putra' => 'primary', 'putri' => 'danger', 'campur' => 'success'];
    $photo = $row['photo'] ?: 'https://images.unsplash.com/photo-1560184897-ae75f418493e?w=600&q=60';
    $url = BASE_URL . 'detail.php?id=' . (int)$row['id'];
    ob_start(); ?>
<div class="col-md-4 mb-4">
  <div class="card kos-card h-100 shadow-sm">
    <a href="<?= e($url) ?>" class="position-relative d-block">
      <img src="<?= e($photo) ?>" class="photo" alt="<?= e($row['name']) ?>" onerror="this.src='https://images.unsplash.com/photo-1560184897-ae75f418493e?w=600&q=60'">
      <span class="badge bg-<?= $typeBadge[$row['type']] ?? 'secondary' ?> position-absolute top-0 end-0 m-2 text-uppercase"><?= e($row['type']) ?></span>
      <?php if ($fav): ?><span class="badge bg-danger position-absolute top-0 start-0 m-2"><i class="bi bi-heart-fill"></i></span><?php endif; ?>
    </a>
    <div class="card-body">
      <h6 class="card-title fw-bold mb-1"><a href="<?= e($url) ?>" class="text-decoration-none text-dark"><?= e($row['name']) ?></a></h6>
      <p class="small text-muted mb-2"><i class="bi bi-geo-alt"></i> <?= e($row['city']) ?></p>
      <div class="d-flex justify-content-between align-items-center">
        <span class="price-tag"><?= rupiah($row['price_min']) ?><span class="text-muted small fw-normal">/bln</span></span>
        <span class="rating-stars small"><i class="bi bi-star-fill"></i> <?= number_format((float)$row['avg_rating'], 1) ?></span>
      </div>
    </div>
  </div>
</div>
<?php return ob_get_clean();
}

/** Query dasar daftar kos yang sudah approved + agregat harga & rating. */
function kos_query_base(): string {
    return "SELECT k.id, k.name, k.type, k.city, k.address, k.description,
                   MIN(r.price) AS price_min, MAX(r.price) AS price_max,
                   SUM(r.status='available') AS available_count,
                   (SELECT AVG(rating) FROM reviews rv WHERE rv.kos_id = k.id AND rv.status='published') AS avg_rating,
                   (SELECT photo FROM kos_photos p WHERE p.kos_id = k.id LIMIT 1) AS photo
            FROM kos k
            LEFT JOIN rooms r ON r.kos_id = k.id
            WHERE k.status = 'approved'";
}
