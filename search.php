<?php
/** Pencarian + filter kos (public/penyewa) */
require_once __DIR__ . '/config/functions.php';
require_once __DIR__ . '/includes/public_nav.php';
require_once __DIR__ . '/includes/kos_card.php';

$q = trim($_GET['q'] ?? '');
$city = trim($_GET['city'] ?? '');
$type = $_GET['type'] ?? '';
$cat  = (int)($_GET['category'] ?? 0);
$min  = $_GET['min'] ?? '';
$max  = $_GET['max'] ?? '';
$facs = array_map('intval', (array)($_GET['facilities'] ?? []));
$avail = $_GET['avail'] ?? '';
$sort = $_GET['sort'] ?? 'new';

$sql = kos_query_base();
$params = [];
if ($q !== '') {
    $sql .= ' AND (k.name LIKE ? OR k.address LIKE ? OR k.city LIKE ?)';
    $like = "%$q%"; array_push($params, $like, $like, $like);
}
if ($city !== '') { $sql .= ' AND k.city LIKE ?'; $params[] = "%$city%"; }
if (in_array($type, ['putra','putri','campur'], true)) { $sql .= ' AND k.type = ?'; $params[] = $type; }
if ($cat) { $sql .= ' AND k.category_id = ?'; $params[] = $cat; }
if ($min !== '') { $sql .= ' AND r.price >= ?'; $params[] = (float)$min; }
if ($max !== '') { $sql .= ' AND r.price <= ?'; $params[] = (float)$max; }
if ($avail) { $sql .= ' AND r.status = ?'; $params[] = 'available'; }
if ($facs) {
    $sql .= ' AND (SELECT COUNT(*) FROM kos_facilities kf WHERE kf.kos_id = k.id AND kf.facility_id IN (' . implode(',', $facs) . ')) = ' . count($facs);
}
$sql .= ' GROUP BY k.id HAVING price_min IS NOT NULL';
$sql .= match ($sort) {
    'cheap' => ' ORDER BY price_min ASC',
    'expensive' => ' ORDER BY price_min DESC',
    'rating' => ' ORDER BY avg_rating DESC',
    default => ' ORDER BY k.created_at DESC',
};

$st = $pdo->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$u = current_user();
$favIds = [];
if ($u) {
    $st = $pdo->prepare('SELECT kos_id FROM favorites WHERE user_id = ?');
    $st->execute([$u['id']]);
    $favIds = $st->fetchAll(PDO::FETCH_COLUMN);
}

$facList = $pdo->query('SELECT * FROM facilities ORDER BY name')->fetchAll();
$cities  = $pdo->query("SELECT DISTINCT city FROM kos WHERE status='approved' ORDER BY city")->fetchAll(PDO::FETCH_COLUMN);
$cats    = $pdo->query('SELECT * FROM categories ORDER BY id')->fetchAll();

public_header('Pencarian Kos');
?>
<style>
  /* Tema Natal halaman pencarian — disamakan persis dengan login & dashboard tenant:
     Hijau #004000, Merah #FF0000, Putih/Cream #F5F5DC */
  body.bg-light {
    background-color: #004000 !important;
    color: #F5F5DC;
    font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
    position: relative;
    overflow-x: hidden;
  }

  /* Navbar Natal */
  .navbar {
    background: rgba(0, 64, 0, 0.96) !important;
    border-bottom: 1.5px solid rgba(245, 245, 220, 0.25);
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.25);
    position: relative;
    z-index: 1030;
  }
  .navbar .navbar-brand {
    color: #F5F5DC !important;
    font-weight: 800;
  }
  .navbar .navbar-brand i {
    color: #FF0000 !important;
  }
  .navbar .nav-link {
    color: #F5F5DC !important;
    font-weight: 600;
    transition: 0.2s;
  }
  .navbar .nav-link:hover {
    color: #FF0000 !important;
  }
  .navbar .btn-light,
  .navbar .btn-outline-light {
    background-color: #FF0000 !important;
    color: #F5F5DC !important;
    border: 2px solid #F5F5DC !important;
    font-weight: 700;
    transition: 0.2s;
  }
  .navbar .btn-light:hover,
  .navbar .btn-outline-light:hover {
    background-color: #F5F5DC !important;
    color: #004000 !important;
    border-color: #F5F5DC !important;
  }

  /* Ornamen Santa menggantung (identik dengan login & tenant) */
  .xmas-santa-hang {
    position: fixed;
    top: 56px;
    right: 12px;
    width: 180px;
    height: auto;
    pointer-events: none;
    user-select: none;
    z-index: 1;
    opacity: 0.9;
    transform-origin: top center;
    animation: xmasSantaSway 4s ease-in-out infinite alternate;
  }
  @keyframes xmasSantaSway {
    0% { transform: rotate(-2.5deg); }
    100% { transform: rotate(2.5deg); }
  }
  @media (max-width: 767.98px) {
    .xmas-santa-hang { width: 110px; right: 6px; opacity: 0.72; }
  }

  /* Kontainer utama di atas ornamen Santa */
  .container.my-4 {
    position: relative;
    z-index: 2;
  }

  /* Panel Filter Kiri (meniru panel kiri cream #F5F5DC pada halaman login) */
  .xmas-filter-card {
    background-color: #F5F5DC !important;
    color: #004000;
    border: 2px solid #F5F5DC !important;
    border-radius: 1.25rem !important;
    box-shadow: 0 12px 28px rgba(0, 0, 0, 0.28) !important;
  }
  .xmas-filter-card h6 {
    color: #004000;
    font-weight: 800;
  }
  .xmas-filter-card h6 i {
    color: #FF0000;
  }
  .xmas-filter-card .form-label,
  .xmas-filter-card .form-check-label {
    color: #004000;
  }
  .xmas-filter-card .form-control,
  .xmas-filter-card .form-select {
    background-color: rgba(255, 255, 255, 0.85);
    border: 1.5px solid rgba(0, 64, 0, 0.45);
    color: #004000;
    border-radius: 999px;
    padding: 0.42rem 0.9rem;
  }
  .xmas-filter-card .form-control::placeholder {
    color: rgba(0, 64, 0, 0.55);
  }
  .xmas-filter-card .form-control:focus,
  .xmas-filter-card .form-select:focus {
    background-color: #ffffff;
    border-color: #FF0000;
    box-shadow: 0 0 0 0.2rem rgba(255, 0, 0, 0.22);
    color: #004000;
  }
  .xmas-filter-card .form-check-input {
    border-color: #004000;
  }
  .xmas-filter-card .form-check-input:checked {
    background-color: #FF0000;
    border-color: #FF0000;
  }
  .xmas-filter-card .btn-primary {
    background-color: #FF0000;
    color: #F5F5DC;
    border: 2px solid #004000;
    font-weight: 700;
    padding: 0.5rem 1rem;
    transition: 0.2s;
  }
  .xmas-filter-card .btn-primary:hover {
    background-color: #004000;
    color: #F5F5DC;
    border-color: #004000;
  }
  .xmas-filter-card .btn-outline-secondary {
    background-color: transparent;
    color: #004000;
    border: 1.5px solid #004000;
    font-weight: 600;
    padding: 0.45rem 1rem;
    transition: 0.2s;
  }
  .xmas-filter-card .btn-outline-secondary:hover {
    background-color: #004000;
    color: #F5F5DC;
    border-color: #004000;
  }
  .xmas-filter-art {
    margin-top: 1.1rem;
    padding-top: 0.85rem;
    border-top: 1px solid rgba(0, 64, 0, 0.18);
    text-align: center;
  }
  .xmas-filter-art img {
    display: block;
    margin: 0 auto;
    user-select: none;
    pointer-events: none;
  }
  .xmas-filter-art .xmas-mini-tree { max-width: 96px; width: 100%; height: auto; }
  .xmas-filter-art .xmas-mini-sleigh { max-width: 118px; width: 100%; height: auto; margin-top: 0.25rem; opacity: 0.9; }
  .xmas-filter-art .xmas-copy {
    margin-top: 0.35rem;
    font-size: 0.72rem;
    color: #004000;
    opacity: 0.75;
  }

  /* Hasil Pencarian & Kartu Kos */
  .xmas-search-count {
    color: rgba(245, 245, 220, 0.88) !important;
    font-weight: 500;
  }
  .xmas-search-count b {
    color: #F5F5DC;
  }
  .kos-card {
    background-color: #F5F5DC !important;
    border: 2px solid #F5F5DC !important;
    border-radius: 1.25rem !important;
    overflow: hidden;
    transition: transform 0.2s, box-shadow 0.2s, border-color 0.2s;
  }
  .kos-card:hover {
    transform: translateY(-4px);
    border-color: #FF0000 !important;
    box-shadow: 0 12px 28px rgba(0, 0, 0, 0.35) !important;
  }
  .kos-card .card-body {
    background-color: #F5F5DC;
    color: #004000;
  }
  .kos-card .card-title a {
    color: #004000 !important;
    font-weight: 700;
  }
  .kos-card .card-title a:hover {
    color: #FF0000 !important;
  }
  .kos-card .text-muted {
    color: rgba(0, 64, 0, 0.72) !important;
  }
  .kos-card .price-tag {
    color: #FF0000 !important;
    font-weight: 800;
  }
  .kos-card .rating-stars {
    color: #FF0000 !important;
  }
  .kos-card .badge {
    border-radius: 999px;
    font-weight: 700;
    padding: 0.4em 0.75em;
  }
  .kos-card .badge.bg-primary {
    background-color: #004000 !important;
    color: #F5F5DC !important;
    border: 1.5px solid #F5F5DC;
  }
  .kos-card .badge.bg-danger {
    background-color: #FF0000 !important;
    color: #F5F5DC !important;
    border: 1.5px solid #F5F5DC;
  }
  .kos-card .badge.bg-success {
    background-color: #F5F5DC !important;
    color: #004000 !important;
    border: 1.5px solid #004000;
  }

  /* Alert kosong / flash */
  .alert-info {
    background-color: rgba(0, 0, 0, 0.28);
    color: #F5F5DC;
    border: 1.5px solid rgba(245, 245, 220, 0.45);
    border-radius: 1rem;
  }

  /* Footer Natal */
  footer.bg-dark {
    background-color: #003100 !important;
    color: #F5F5DC !important;
    border-top: 3px solid #FF0000;
    position: relative;
    z-index: 2;
  }
  footer.bg-dark hr {
    border-color: rgba(245, 245, 220, 0.25) !important;
  }
</style>
<img src="<?= BASE_URL ?>assets/santa-hanging.png" alt="" class="xmas-santa-hang" aria-hidden="true">
<div class="row">
  <div class="col-lg-3 mb-4">
    <div class="card border-0 shadow-sm filter-sticky xmas-filter-card">
      <div class="card-body">
        <h6 class="fw-bold mb-3"><i class="bi bi-funnel"></i> Filter Kos</h6>
        <form method="get">
          <label class="form-label small fw-bold">Kata Kunci</label>
          <input type="text" name="q" value="<?= e($q) ?>" class="form-control form-control-sm mb-3" placeholder="Nama / alamat / daerah">

          <label class="form-label small fw-bold">Kota</label>
          <input type="text" name="city" value="<?= e($city) ?>" list="cityList" class="form-control form-control-sm mb-3" placeholder="Nama kota">
          <datalist id="cityList"><?php foreach ($cities as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist>

          <label class="form-label small fw-bold">Tipe Kos</label>
          <select name="type" class="form-select form-select-sm mb-3">
            <option value="">Semua Tipe</option>
            <option value="putra" <?= $type==='putra'?'selected':'' ?>>Putra</option>
            <option value="putri" <?= $type==='putri'?'selected':'' ?>>Putri</option>
            <option value="campur" <?= $type==='campur'?'selected':'' ?>>Campur</option>
          </select>

          <label class="form-label small fw-bold">Kategori</label>
          <select name="category" class="form-select form-select-sm mb-3">
            <option value="">Semua</option>
            <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $cat===$c['id']?'selected':'' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
          </select>

          <label class="form-label small fw-bold">Rentang Harga (per bulan)</label>
          <div class="d-flex gap-2 mb-3">
            <input type="number" name="min" value="<?= e($min) ?>" class="form-control form-control-sm" placeholder="Min">
            <input type="number" name="max" value="<?= e($max) ?>" class="form-control form-control-sm" placeholder="Maks">
          </div>

          <label class="form-label small fw-bold">Fasilitas</label>
          <?php foreach ($facList as $f): ?>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="facilities[]" value="<?= $f['id'] ?>" id="f<?= $f['id'] ?>"
              <?= in_array($f['id'], $facs, true) ? 'checked' : '' ?>>
            <label class="form-check-label small" for="f<?= $f['id'] ?>"><?= e($f['name']) ?></label>
          </div>
          <?php endforeach; ?>

          <div class="form-check mt-2">
            <input class="form-check-input" type="checkbox" name="avail" value="1" <?= $avail?'checked':'' ?> id="avail">
            <label class="form-check-label small" for="avail">Hanya kamar tersedia</label>
          </div>

          <label class="form-label small fw-bold mt-3">Urutkan</label>
          <select name="sort" class="form-select form-select-sm mb-3">
            <option value="new" <?= $sort==='new'?'selected':'' ?>>Terbaru</option>
            <option value="cheap" <?= $sort==='cheap'?'selected':'' ?>>Harga Termurah</option>
            <option value="expensive" <?= $sort==='expensive'?'selected':'' ?>>Harga Tertinggi</option>
            <option value="rating" <?= $sort==='rating'?'selected':'' ?>>Rating Tertinggi</option>
          </select>
          <button class="btn btn-primary btn-sm w-100 rounded-pill">Terapkan Filter</button>
          <a href="<?= BASE_URL ?>search.php" class="btn btn-outline-secondary btn-sm w-100 mt-2 rounded-pill">Reset</a>
        </form>
        <div class="xmas-filter-art" aria-hidden="true">
          <img src="<?= BASE_URL ?>assets/natal-tree.png" alt="" class="xmas-mini-tree">
          <img src="<?= BASE_URL ?>assets/santa-sleigh.png" alt="" class="xmas-mini-sleigh">
          <div class="xmas-copy">&copy; <?= date('Y') ?> <?= e(setting('site_name', 'KosEka')) ?> · Edisi Natal</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-lg-9">
    <p class="xmas-search-count">Ditemukan <b><?= count($rows) ?></b> kos<?= $q ? ' untuk "' . e($q) . '"' : '' ?></p>
    <div class="row">
      <?php if (!$rows): ?><div class="col-12"><div class="alert alert-info">Tidak ada kos yang cocok dengan filter Anda.</div></div><?php endif; ?>
      <?php foreach ($rows as $r) echo kos_card($r, in_array($r['id'], $favIds)); ?>
    </div>
  </div>
</div>
<?php public_footer(); ?>
