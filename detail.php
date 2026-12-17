<?php
/** Detail kos (public) + favorit + mulai chat + lapor */
require_once __DIR__ . '/config/functions.php';
require_once __DIR__ . '/includes/public_nav.php';
require_once __DIR__ . '/includes/kos_card.php';

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare(
    "SELECT k.*,
            MIN(r.price) AS price_min, MAX(r.price) AS price_max,
            SUM(r.status='available') AS available_count,
            (SELECT AVG(rating) FROM reviews rv WHERE rv.kos_id = k.id AND rv.status='published') AS avg_rating,
            (SELECT photo FROM kos_photos p WHERE p.kos_id = k.id LIMIT 1) AS photo
     FROM kos k
     LEFT JOIN rooms r ON r.kos_id = k.id
     WHERE k.status = 'approved' AND k.id = ?
     GROUP BY k.id"
);
$st->execute([$id]);
$kos = $st->fetch();
if (!$kos) { public_header('Tidak Ditemukan'); echo '<div class="alert alert-danger">Kos tidak ditemukan.</div>'; public_footer(); exit; }

$photos = $pdo->prepare('SELECT photo FROM kos_photos WHERE kos_id = ?');
$photos->execute([$id]);
$photos = $photos->fetchAll(PDO::FETCH_COLUMN);

$facRows = $pdo->prepare('SELECT f.name, f.icon FROM kos_facilities kf JOIN facilities f ON f.id = kf.facility_id WHERE kf.kos_id = ?');
$facRows->execute([$id]);
$facRows = $facRows->fetchAll();

$rooms = $pdo->prepare("SELECT * FROM rooms WHERE kos_id = ? ORDER BY price");
$rooms->execute([$id]);
$rooms = $rooms->fetchAll();

$revs = $pdo->prepare("SELECT rv.*, u.name, u.photo FROM reviews rv JOIN users u ON u.id = rv.user_id WHERE rv.kos_id = ? AND rv.status='published' ORDER BY rv.created_at DESC");
$revs->execute([$id]);
$revs = $revs->fetchAll();

$owner = $pdo->prepare('SELECT id, name, photo FROM users WHERE id = ?');
$owner->execute([$kos['owner_id'] ?? null]);
$owner = $owner->fetch();

$u = current_user();
$isFav = false;
if ($u) {
    $st = $pdo->prepare('SELECT id FROM favorites WHERE user_id = ? AND kos_id = ?');
    $st->execute([$u['id'], $id]);
    $isFav = (bool)$st->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['act'] ?? '';
    if (!$u) { flash_set('error', 'Silakan login terlebih dahulu.'); redirect('login.php'); }
    if ($u['role'] === 'tenant') {
        if ($act === 'fav') {
            if ($isFav) $pdo->prepare('DELETE FROM favorites WHERE user_id = ? AND kos_id = ?')->execute([$u['id'], $id]);
            else $pdo->prepare('INSERT INTO favorites (user_id, kos_id) VALUES (?,?)')->execute([$u['id'], $id]);
            flash_set('success', $isFav ? 'Dihapus dari favorit.' : 'Ditambahkan ke favorit.');
        } elseif ($act === 'chat') {
            $st = $pdo->prepare('SELECT id FROM conversations WHERE tenant_id = ? AND owner_id = ? AND (kos_id = ? OR kos_id IS NULL)');
            $st->execute([$u['id'], $kos['owner_id'], $id]);
            $conv = $st->fetch();
            if (!$conv) {
                $pdo->prepare('INSERT INTO conversations (tenant_id, owner_id, kos_id) VALUES (?,?,?)')->execute([$u['id'], $kos['owner_id'], $id]);
                $cid = $pdo->lastInsertId();
            } else $cid = $conv['id'];
            redirect('tenant/chat.php?c=' . $cid);
        }
    }
    redirect('detail.php?id=' . $id);
}

$mainPhoto = $photos[0] ?? 'https://images.unsplash.com/photo-1560184897-ae75f418493e?w=900&q=60';
$lat = $kos['latitude'] ?? null;
$lng = $kos['longitude'] ?? null;
$mapUrl = ($lat !== null && $lat !== '' && $lng !== null && $lng !== '')
    ? 'https://www.openstreetmap.org/export/embed.html?bbox=' . ((float)$lng - 0.005) . ',' . ((float)$lat - 0.005) . ',' . ((float)$lng + 0.005) . ',' . ((float)$lat + 0.005) . '&layer=mapnik&marker=' . $lat . ',' . $lng
    : null;
public_header(e($kos['name']));
?>
<style>
  /* Tema Natal halaman detail kos — disamakan persis dengan login, tenant & search:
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
  .navbar .navbar-brand { color: #F5F5DC !important; font-weight: 800; }
  .navbar .navbar-brand i { color: #FF0000 !important; }
  .navbar .nav-link { color: #F5F5DC !important; font-weight: 600; transition: 0.2s; }
  .navbar .nav-link:hover { color: #FF0000 !important; }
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

  /* Ornamen Santa menggantung */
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

  .container.my-4 { position: relative; z-index: 2; }

  /* Foto utama & galeri kecil */
  .detail-photo {
    border: 2px solid rgba(245, 245, 220, 0.45);
    border-radius: 1.25rem;
    box-shadow: 0 12px 28px rgba(0, 0, 0, 0.28);
  }
  .xmas-thumb {
    border: 1.5px solid rgba(245, 245, 220, 0.45);
    border-radius: 0.75rem;
  }

  /* Kartu Ringkasan Kos (panel Cream #F5F5DC seperti sisi kiri login) */
  .xmas-summary-card {
    background-color: #F5F5DC !important;
    color: #004000;
    border: 2px solid #F5F5DC !important;
    border-radius: 1.25rem !important;
    box-shadow: 0 12px 28px rgba(0, 0, 0, 0.28) !important;
  }
  .xmas-summary-card h4 { color: #004000; font-weight: 800; }
  .xmas-summary-card .text-muted { color: rgba(0, 64, 0, 0.75) !important; }
  .xmas-summary-card .badge.bg-primary {
    background-color: #004000 !important;
    color: #F5F5DC !important;
    border-radius: 999px;
    padding: 0.42em 0.85em;
  }
  .xmas-summary-card .price-tag { color: #FF0000 !important; font-weight: 800; }
  .xmas-summary-card .rating-stars { color: #FF0000 !important; }
  .xmas-summary-card .btn { font-weight: 700; transition: 0.2s; }
  .xmas-summary-card .btn-outline-danger {
    color: #FF0000;
    border: 2px solid #FF0000;
    background-color: transparent;
  }
  .xmas-summary-card .btn-outline-danger:hover,
  .xmas-summary-card .btn-danger {
    background-color: #FF0000;
    border: 2px solid #FF0000;
    color: #F5F5DC;
  }
  .xmas-summary-card .btn-primary {
    background-color: #004000;
    border: 2px solid #004000;
    color: #F5F5DC;
  }
  .xmas-summary-card .btn-primary:hover {
    background-color: #FF0000;
    border-color: #FF0000;
    color: #F5F5DC;
  }
  .xmas-summary-card .btn-outline-primary {
    color: #004000;
    border: 2px solid #004000;
    background-color: transparent;
  }
  .xmas-summary-card .btn-outline-primary:hover {
    background-color: #004000;
    color: #F5F5DC;
  }
  .xmas-summary-card .btn-success {
    background-color: #FF0000;
    border: 2px solid #004000;
    color: #F5F5DC;
  }
  .xmas-summary-card .btn-success:hover {
    background-color: #004000;
    border-color: #004000;
    color: #F5F5DC;
  }
  .xmas-summary-card .btn-link {
    color: #004000 !important;
    font-weight: 600;
    text-decoration: underline;
  }
  .xmas-summary-card .btn-link:hover { color: #FF0000 !important; }

  /* Kartu Konten Detail (panel gelap di atas hijau #004000 seperti tenant) */
  .xmas-detail-card {
    background-color: rgba(0, 0, 0, 0.28) !important;
    color: #F5F5DC;
    border: 1.5px solid rgba(245, 245, 220, 0.45) !important;
    border-radius: 1.25rem !important;
    box-shadow: 0 10px 26px rgba(0, 0, 0, 0.22) !important;
  }
  .xmas-detail-card h6 { color: #F5F5DC; font-weight: 700; }
  .xmas-detail-card h6 i { color: #FF0000; }
  .xmas-detail-card .text-muted { color: rgba(245, 245, 220, 0.78) !important; }
  .xmas-detail-card .text-primary { color: #FF0000 !important; }
  .xmas-detail-card .border-bottom { border-bottom-color: rgba(245, 245, 220, 0.22) !important; }
  .xmas-detail-card .rating-stars { color: #FF0000 !important; }

  /* Kartu Kamar */
  .xmas-detail-card .room-card {
    background-color: #F5F5DC;
    color: #004000;
    border: 2px solid #F5F5DC;
    border-radius: 1rem;
    overflow: hidden;
    transition: transform 0.2s, border-color 0.2s;
  }
  .xmas-detail-card .room-card:hover {
    transform: translateY(-3px);
    border-color: #FF0000;
  }
  .xmas-detail-card .room-card .text-muted { color: rgba(0, 64, 0, 0.72) !important; }
  .xmas-detail-card .room-card .price-tag { color: #FF0000 !important; font-weight: 800; }
  .xmas-detail-card .room-card .badge { border-radius: 999px; font-weight: 700; }
  .xmas-detail-card .room-card .badge.bg-success { background-color: #004000 !important; color: #F5F5DC !important; }
  .xmas-detail-card .room-card .badge.bg-secondary { background-color: rgba(0, 64, 0, 0.2) !important; color: #004000 !important; }
  .xmas-detail-card .room-card .badge.bg-warning { background-color: #FF0000 !important; color: #F5F5DC !important; }
  .xmas-detail-card .room-card .btn-outline-primary {
    background-color: #FF0000;
    border: 1.5px solid #004000;
    color: #F5F5DC;
    border-radius: 999px;
    font-weight: 700;
  }
  .xmas-detail-card .room-card .btn-outline-primary:hover {
    background-color: #004000;
    border-color: #004000;
    color: #F5F5DC;
  }

  /* Balasan ulasan pemilik */
  .xmas-reply-box {
    background-color: #F5F5DC;
    color: #004000;
    border-radius: 0.75rem;
    padding: 0.55rem 0.75rem;
  }
  .xmas-reply-box i { color: #FF0000; }

  /* Alert flash */
  .alert-success { background-color: rgba(245, 245, 220, 0.14); color: #F5F5DC; border: 1.5px solid #F5F5DC; border-radius: 1rem; }
  .alert-danger { background-color: rgba(255, 0, 0, 0.24); color: #F5F5DC; border: 1.5px solid #FF0000; border-radius: 1rem; }
  .alert .btn-close { filter: invert(1); }

  /* Footer Natal */
  footer.bg-dark {
    background-color: #003100 !important;
    color: #F5F5DC !important;
    border-top: 3px solid #FF0000;
    position: relative;
    z-index: 2;
  }
  footer.bg-dark hr { border-color: rgba(245, 245, 220, 0.25) !important; }
</style>
<img src="<?= BASE_URL ?>assets/santa-hanging.png" alt="" class="xmas-santa-hang" aria-hidden="true">
<div class="row mb-3">
  <div class="col-md-8">
    <img src="<?= e($mainPhoto) ?>" class="detail-photo" alt="<?= e($kos['name']) ?>" onerror="this.src='https://images.unsplash.com/photo-1560184897-ae75f418493e?w=900&q=60'">
    <?php if (count($photos) > 1): ?>
    <div class="d-flex gap-2 mt-2 overflow-auto">
      <?php foreach (array_slice($photos, 1) as $p): ?><img src="<?= e($p) ?>" class="xmas-thumb" style="height:80px;width:110px;object-fit:cover"><?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
  <div class="col-md-4">
    <div class="card border-0 shadow-sm h-100 xmas-summary-card"><div class="card-body">
      <span class="badge bg-primary text-uppercase mb-2"><?= e($kos['type']) ?></span>
      <h4 class="fw-bold"><?= e($kos['name']) ?></h4>
      <p class="text-muted"><i class="bi bi-geo-alt"></i> <?= e($kos['address']) ?>, <?= e($kos['city']) ?></p>
      <p class="price-tag fs-4 mb-1"><?= rupiah($kos['price_min']) ?><span class="text-muted fs-6 fw-normal">/bulan mulai</span></p>
      <p class="small mb-2">Rating: <span class="rating-stars"><i class="bi bi-star-fill"></i></span> <b><?= number_format((float)$kos['avg_rating'], 1) ?></b> (<?= count($revs) ?> ulasan)</p>
      <p class="small mb-1"><i class="bi bi-door-open"></i> <?= (int)$kos['available_count'] ?> kamar tersedia</p>
      <p class="small text-muted mb-3">Pemilik: <b><?= e($owner['name'] ?? '-') ?></b></p>
      <form method="post" class="d-grid gap-2">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <?php if ($u && $u['role'] === 'tenant'): ?>
        <button name="act" value="fav" class="btn btn-<?= $isFav ? 'danger' : 'outline-danger' ?> rounded-pill"><i class="bi bi-heart<?= $isFav ? '-fill' : '' ?>"></i> <?= $isFav ? 'Hapus Favorit' : 'Tambah Favorit' ?></button>
        <button name="act" value="chat" class="btn btn-primary rounded-pill"><i class="bi bi-chat-dots"></i> Hubungi Pemilik</button>
        <a href="<?= BASE_URL ?>tenant/booking.php?kos=<?= $id ?>" class="btn btn-success rounded-pill"><i class="bi bi-calendar-check"></i> Booking Sekarang</a>
        <a href="<?= BASE_URL ?>report.php?target_type=kos&target_id=<?= $id ?>" class="btn btn-link btn-sm text-secondary"><i class="bi bi-flag"></i> Laporkan kos ini</a>
        <?php else: ?>
        <a href="<?= BASE_URL ?>login.php" class="btn btn-primary rounded-pill">Login untuk Booking</a>
        <a href="<?= BASE_URL ?>register.php" class="btn btn-outline-primary rounded-pill">Daftar Akun Penyewa</a>
        <?php endif; ?>
      </form>
    </div></div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-8">
    <div class="card border-0 shadow-sm mb-3 xmas-detail-card"><div class="card-body">
      <h6 class="fw-bold mb-2"><i class="bi bi-info-circle"></i> Deskripsi</h6>
      <p class="mb-3"><?= nl2br(e($kos['description'])) ?></p>
      <h6 class="fw-bold mb-2"><i class="bi bi-journal-text"></i> Peraturan Kos</h6>
      <p class="mb-0 text-muted"><?= nl2br(e(($kos['rules'] ?? '') ?: 'Belum ada peraturan khusus.')) ?></p>
    </div></div>
    <div class="card border-0 shadow-sm mb-3 xmas-detail-card"><div class="card-body">
      <h6 class="fw-bold mb-3"><i class="bi bi-list-check"></i> Fasilitas</h6>
      <div class="row">
        <?php foreach ($facRows as $f): ?>
        <div class="col-md-4 mb-2"><i class="bi bi-<?= e($f['icon']) ?> text-primary"></i> <?= e($f['name']) ?></div>
        <?php endforeach; if (!$facRows): ?><div class="col-12 text-muted small">Belum ada fasilitas.</div><?php endif; ?>
      </div>
    </div></div>
    <div class="card border-0 shadow-sm mb-3 xmas-detail-card"><div class="card-body">
      <h6 class="fw-bold mb-3"><i class="bi bi-door-open"></i> Daftar Kamar</h6>
      <div class="row g-3">
        <?php foreach ($rooms as $r): ?>
        <div class="col-md-4">
          <div class="card room-card"><img src="<?= e($r['photo'] ?: 'https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af?w=400&q=60') ?>" onerror="this.src='https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af?w=400&q=60'">
          <div class="card-body p-2">
            <b><?= e($r['name']) ?></b>
            <div class="small text-muted"><?= e($r['facilities']) ?></div>
            <div class="d-flex justify-content-between align-items-center mt-1">
              <span class="price-tag"><?= rupiah($r['price']) ?></span>
              <?= badge($r['status']) ?>
            </div>
            <?php if ($r['status'] === 'available' && $u && $u['role'] === 'tenant'): ?>
            <a href="<?= BASE_URL ?>tenant/booking.php?kos=<?= $id ?>&room=<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary w-100 mt-2">Pilih</a>
            <?php endif; ?>
          </div></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div></div>
    <div class="card border-0 shadow-sm xmas-detail-card"><div class="card-body">
      <h6 class="fw-bold mb-3"><i class="bi bi-map"></i> Lokasi</h6>
      <?php if ($mapUrl): ?>
      <iframe src="<?= e($mapUrl) ?>" style="width:100%;height:280px;border:0;border-radius:.75rem" loading="lazy"></iframe>
      <?php else: ?><p class="text-muted small mb-0">Lokasi peta belum tersedia.</p><?php endif; ?>
    </div></div>
  </div>
  <div class="col-md-4">
    <div class="card border-0 shadow-sm xmas-detail-card"><div class="card-body">
      <h6 class="fw-bold mb-3"><i class="bi bi-star"></i> Review & Rating</h6>
      <?php foreach ($revs as $rv): ?>
      <div class="border-bottom pb-2 mb-2">
        <div class="d-flex align-items-center gap-2">
          <img src="<?= e($rv['photo'] ?: 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/icons/person-circle.svg') ?>" style="width:34px;height:34px;border-radius:50%;object-fit:cover;border:1.5px solid #F5F5DC;background:#F5F5DC">
          <div><b class="small"><?= e($rv['name']) ?></b><br>
          <span class="rating-stars small"><?= str_repeat('<i class="bi bi-star-fill"></i>', (int)$rv['rating']) ?></span></div>
        </div>
        <p class="small mb-1 mt-1"><?= e($rv['content']) ?></p>
        <?php if ($rv['reply']): ?><div class="small xmas-reply-box"><i class="bi bi-arrow-return-right"></i> <b>Pemilik:</b> <?= e($rv['reply']) ?></div><?php endif; ?>
      </div>
      <?php endforeach; if (!$revs): ?><p class="text-muted small mb-0">Belum ada ulasan.</p><?php endif; ?>
    </div></div>
  </div>
</div>
<?php public_footer(); ?>
