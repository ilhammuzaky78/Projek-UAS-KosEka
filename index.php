<?php
/** Halaman utama (public) */
require_once __DIR__ . '/config/functions.php';
require_once __DIR__ . '/includes/public_nav.php';
require_once __DIR__ . '/includes/kos_card.php';

$banner = $pdo->query('SELECT * FROM banners WHERE is_active = 1 ORDER BY id DESC LIMIT 1')->fetch();
$featured = $pdo->query(kos_query_base() . ' GROUP BY k.id ORDER BY avg_rating DESC, k.created_at DESC LIMIT 6')->fetchAll();
$cities = $pdo->query("SELECT DISTINCT city FROM kos WHERE status='approved' ORDER BY city")->fetchAll(PDO::FETCH_COLUMN);
$cats = $pdo->query('SELECT * FROM categories ORDER BY id')->fetchAll();

$bannerImg = ($banner && !empty($banner['image'])) ? $banner['image'] : 'https://images.unsplash.com/photo-1554995207-c18c203602cb?w=1400&q=60';
public_header('Beranda');
?>
<style>
  /* Tema Natal khusus dashboard awal (index.php): Merah #FF0000, Hijau #004000, Putih/Cream #F5F5DC */
  body.bg-light {
    background-color: #F5F5DC !important;
    color: #004000;
    position: relative;
  }
  .navbar {
    background: linear-gradient(90deg, #004000 0%, #FF0000 50%, #004000 100%) !important;
    border-bottom: 3px solid #F5F5DC;
    box-shadow: 0 4px 12px rgba(0, 64, 0, 0.25);
  }
  .navbar .navbar-brand,
  .navbar .nav-link {
    color: #F5F5DC !important;
  }
  .navbar .nav-link:hover {
    color: #ffffff !important;
    text-shadow: 0 0 8px rgba(245, 245, 220, 0.8);
  }
  .navbar .btn-light {
    background-color: #F5F5DC !important;
    color: #004000 !important;
    border-color: #F5F5DC !important;
    font-weight: 700;
  }
  .navbar .btn-light:hover {
    background-color: #FF0000 !important;
    color: #F5F5DC !important;
    border-color: #F5F5DC !important;
  }

  /* Banner ornamen Natal di tengah tepat di bawah header */
  .xmas-top-banner {
    margin: -1.5rem auto 1rem;
    text-align: center;
  }
  .xmas-top-banner img {
    max-width: 680px;
    width: 100%;
    height: auto;
    mix-blend-mode: multiply;
    pointer-events: none;
    user-select: none;
  }

  /* Salju jatuh ringan */
  .xmas-snow {
    position: fixed;
    inset: 0;
    pointer-events: none;
    z-index: 1030;
    overflow: hidden;
  }
  .xmas-flake {
    position: absolute;
    top: -2rem;
    color: #F5F5DC;
    text-shadow: 0 0 4px rgba(0, 64, 0, 0.35);
    user-select: none;
    animation: xmasFall linear infinite;
  }
  @keyframes xmasFall {
    0% { transform: translateY(-10vh) rotate(0deg); opacity: 0.9; }
    100% { transform: translateY(110vh) rotate(360deg); opacity: 0.25; }
  }

  /* Hero Natal (tanpa gradasi warna) */
  .hero.xmas-hero {
    background: linear-gradient(rgba(0, 0, 0, 0.45), rgba(0, 0, 0, 0.45)),
                url('https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?w=1600') center/cover !important;
    border: 3px solid #F5F5DC;
    box-shadow: 0 12px 30px rgba(0, 64, 0, 0.22);
    color: #F5F5DC !important;
    position: relative;
    overflow: hidden;
  }
  .xmas-badge {
    display: inline-block;
    background-color: #FF0000;
    color: #F5F5DC;
    border: 2px solid #F5F5DC;
    padding: 0.35rem 1rem;
    border-radius: 999px;
    font-weight: 700;
    font-size: 0.9rem;
    margin-bottom: 1rem;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
  }
  .xmas-hero .form-control,
  .xmas-hero .form-select {
    background-color: #F5F5DC;
    border: 2px solid #004000;
    color: #004000;
  }
  .xmas-hero .btn-xmas-search {
    background-color: #FF0000;
    color: #F5F5DC;
    border: 2px solid #F5F5DC;
  }
  .xmas-hero .btn-xmas-search:hover {
    background-color: #004000;
    color: #F5F5DC;
    border-color: #F5F5DC;
  }

  /* Banner Promo Natal (tanpa gradasi warna) */
  .xmas-banner {
    border: 2px solid #004000 !important;
    border-radius: 1rem !important;
  }
  .xmas-banner .card-img-overlay {
    background: rgba(0, 0, 0, 0.4) !important;
  }
  .xmas-banner h4 {
    color: #F5F5DC !important;
  }
  .xmas-banner .btn {
    background-color: #FF0000 !important;
    color: #F5F5DC !important;
    border: 2px solid #F5F5DC !important;
    font-weight: 700;
  }
  .xmas-banner .btn:hover {
    background-color: #004000 !important;
  }

  /* Judul & Kartu Kos */
  .xmas-heading {
    color: #004000;
    border-left: 5px solid #FF0000;
    padding-left: 0.65rem;
  }
  .kos-card {
    background-color: #ffffff;
    border: 2px solid #004000 !important;
  }
  .kos-card:hover {
    box-shadow: 0 10px 24px rgba(255, 0, 0, 0.18) !important;
    border-color: #FF0000 !important;
  }
  .kos-card .card-body {
    background-color: #F5F5DC;
  }
  .kos-card .card-title a {
    color: #004000 !important;
  }
  .kos-card .price-tag {
    color: #FF0000 !important;
  }

  /* Tombol Kota & Kategori */
  .btn-xmas-city {
    color: #004000;
    border: 1.5px solid #004000;
    background-color: #F5F5DC;
    font-weight: 600;
  }
  .btn-xmas-city:hover {
    background-color: #004000;
    color: #F5F5DC;
  }
  .btn-xmas-cat {
    color: #FF0000;
    border: 1.5px solid #FF0000;
    background-color: #F5F5DC;
    font-weight: 600;
  }
  .btn-xmas-cat:hover {
    background-color: #FF0000;
    color: #F5F5DC;
  }

  /* Kartu Fitur */
  .xmas-feature-card {
    background-color: #ffffff;
    border: 2px solid #004000 !important;
    border-top: 5px solid #FF0000 !important;
    border-radius: 1rem;
  }
  .xmas-feature-card h6 {
    color: #004000;
  }

  /* Footer Natal */
  footer.bg-dark {
    background-color: #004000 !important;
    color: #F5F5DC !important;
    border-top: 5px solid #FF0000;
    position: relative;
    z-index: 1;
  }
  footer.bg-dark hr {
    border-color: rgba(245, 245, 220, 0.35) !important;
  }

  /* Hiasan bunga Natal paten di 4 pojok halaman (tidak ikut scroll, di depan latar hijau) */
  .xmas-corner {
    position: absolute;
    width: 175px;
    height: auto;
    pointer-events: none;
    z-index: 1050;
    user-select: none;
  }
  .xmas-corner-tl { top: 58px; left: 0; }
  .xmas-corner-tr { top: 58px; right: 0; transform: scaleX(-1); }
  .xmas-corner-bl { bottom: 210px; left: 0; transform: scaleY(-1); }
  .xmas-corner-br { bottom: 210px; right: 0; transform: scale(-1, -1); }
  @media (max-width: 991.98px) {
    .xmas-corner { width: 100px; opacity: 0.85; }
  }
</style>

<img src="<?= BASE_URL ?>assets/natal-corner.png" alt="" class="xmas-corner xmas-corner-tl" aria-hidden="true">
<img src="<?= BASE_URL ?>assets/natal-corner.png" alt="" class="xmas-corner xmas-corner-tr" aria-hidden="true">
<img src="<?= BASE_URL ?>assets/natal-corner.png" alt="" class="xmas-corner xmas-corner-bl" aria-hidden="true">
<img src="<?= BASE_URL ?>assets/natal-corner.png" alt="" class="xmas-corner xmas-corner-br" aria-hidden="true">

<div class="xmas-snow" aria-hidden="true">
  <span class="xmas-flake" style="left:6%;font-size:1.1rem;animation-duration:10s;animation-delay:0s;">❄</span>
  <span class="xmas-flake" style="left:18%;font-size:0.9rem;animation-duration:13s;animation-delay:2s;">❅</span>
  <span class="xmas-flake" style="left:31%;font-size:1.2rem;animation-duration:11s;animation-delay:4s;">❆</span>
  <span class="xmas-flake" style="left:47%;font-size:0.95rem;animation-duration:14s;animation-delay:1s;">❄</span>
  <span class="xmas-flake" style="left:62%;font-size:1.15rem;animation-duration:9.5s;animation-delay:3s;">❅</span>
  <span class="xmas-flake" style="left:76%;font-size:1rem;animation-duration:12s;animation-delay:5s;">❆</span>
  <span class="xmas-flake" style="left:90%;font-size:1.1rem;animation-duration:10.5s;animation-delay:1.5s;">❄</span>
</div>

<div class="xmas-top-banner">
  <img src="<?= BASE_URL ?>assets/natal-banner-top.jpg" alt="Merry Christmas & Happy New Year">
</div>

<div class="hero xmas-hero text-center p-5 mb-5">
  <div class="xmas-badge">🎄 Spesial Natal &amp; Akhir Tahun 🎅</div>
  <h1 class="display-5">Temukan Kos Impianmu dengan <?= e(setting('site_name', 'KosEka')) ?></h1>
  <p class="lead mb-4"><?= e(setting('site_tagline')) ?></p>
  <form action="<?= BASE_URL ?>search.php" method="get" class="row g-2 justify-content-center">
    <div class="col-md-5"><input type="text" name="q" class="form-control form-control-lg" placeholder="Cari nama kos, daerah, atau alamat..."></div>
    <div class="col-md-3">
      <select name="city" class="form-select form-select-lg">
        <option value="">Semua Kota</option>
        <?php foreach ($cities as $c): ?><option value="<?= e($c) ?>"><?= e($c) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2"><button class="btn btn-xmas-search btn-lg w-100 fw-bold"><i class="bi bi-search"></i> Cari</button></div>
  </form>
</div>

<?php if ($banner): ?>
<div class="card xmas-banner mb-5 border-0 shadow-sm overflow-hidden">
  <img src="<?= e($bannerImg) ?>" class="w-100" style="height:180px;object-fit:cover" alt="Banner">
  <div class="card-img-overlay d-flex align-items-center justify-content-between px-4">
    <h4 class="fw-bold mb-0">🎁 <?= e($banner['title']) ?></h4>
    <a href="<?= BASE_URL . e($banner['link'] ?: 'search.php') ?>" class="btn">Lihat Promo</a>
  </div>
</div>
<?php endif; ?>

<h5 class="fw-bold mb-3 xmas-heading"><i class="bi bi-fire" style="color:#FF0000"></i> Kos Rekomendasi Natal 🎄</h5>
<div class="row">
  <?php if (!$featured): ?><div class="col-12"><div class="alert alert-info">Belum ada kos yang dipublikasikan.</div></div><?php endif; ?>
  <?php foreach ($featured as $k) echo kos_card($k); ?>
</div>

<div class="row mt-4">
  <div class="col-md-6 mb-3">
    <h5 class="fw-bold mb-3 xmas-heading"><i class="bi bi-geo-alt" style="color:#FF0000"></i> Kota Populer</h5>
    <div class="d-flex flex-wrap gap-2">
      <?php foreach ($cities as $c): ?>
      <a class="btn btn-xmas-city rounded-pill" href="<?= BASE_URL ?>search.php?city=<?= urlencode($c) ?>"><?= e($c) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="col-md-6 mb-3">
    <h5 class="fw-bold mb-3 xmas-heading"><i class="bi bi-tags" style="color:#004000"></i> Kategori</h5>
    <div class="d-flex flex-wrap gap-2">
      <?php foreach ($cats as $c): ?>
      <a class="btn btn-xmas-cat rounded-pill" href="<?= BASE_URL ?>search.php?category=<?= (int)$c['id'] ?>"><?= e($c['name']) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="row g-3 mt-2 mb-3">
  <div class="col-md-4"><div class="card xmas-feature-card shadow-sm p-4 text-center h-100"><i class="bi bi-search fs-1" style="color:#FF0000"></i><h6 class="fw-bold mt-2">Cari &amp; Bandingkan</h6><p class="small text-muted mb-0">Filter berdasarkan harga, tipe, fasilitas, dan lokasi.</p></div></div>
  <div class="col-md-4"><div class="card xmas-feature-card shadow-sm p-4 text-center h-100"><i class="bi bi-calendar-check fs-1" style="color:#004000"></i><h6 class="fw-bold mt-2">Booking Mudah</h6><p class="small text-muted mb-0">Ajukan booking, tunggu persetujuan pemilik.</p></div></div>
  <div class="col-md-4"><div class="card xmas-feature-card shadow-sm p-4 text-center h-100"><i class="bi bi-shield-check fs-1" style="color:#FF0000"></i><h6 class="fw-bold mt-2">Terverifikasi</h6><p class="small text-muted mb-0">Semua kos diverifikasi admin sebelum tayang.</p></div></div>
</div>
<?php public_footer(); ?>
<script>
  (function () {
    function posBottomCorners() {
      var f = document.querySelector('footer');
      if (!f) return;
      var h = f.offsetHeight + 'px';
      document.querySelectorAll('.xmas-corner-bl, .xmas-corner-br').forEach(function (el) {
        el.style.bottom = h;
      });
    }
    posBottomCorners();
    window.addEventListener('resize', posBottomCorners);
  })();
</script>
