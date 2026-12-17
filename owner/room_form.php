<?php
/** Tambah / Edit Kamar (pemilik) */
require_once __DIR__ . '/../includes/layout.php';
require_role('owner');
$u = current_user();

$kosId = (int)($_GET['kos'] ?? 0);
$st = $pdo->prepare('SELECT * FROM kos WHERE id = ? AND owner_id = ?');
$st->execute([$kosId, $u['id']]);
$kos = $st->fetch();
if (!$kos) { flash_set('error', 'Kos tidak ditemukan.'); redirect('owner/kos.php'); }

$rid = (int)($_GET['id'] ?? 0);
$room = null;
if ($rid) {
    $st = $pdo->prepare('SELECT r.* FROM rooms r WHERE r.id = ? AND r.kos_id = ?');
    $st->execute([$rid, $kosId]);
    $room = $st->fetch();
    if (!$room) { flash_set('error', 'Kamar tidak ditemukan.'); redirect('owner/rooms.php?kos=' . $kosId); }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $facilities = trim($_POST['facilities'] ?? '');
    $status = in_array($_POST['status'] ?? '', ['available','occupied','maintenance'], true) ? $_POST['status'] : 'available';
    $photo = handle_upload($_FILES['photo'] ?? null, 'kos');
    if (!$name || $price <= 0) flash_set('error', 'Nama kamar dan harga wajib diisi.');
    else {
        if ($room) {
            if ($photo) delete_upload($room['photo']);
            $pdo->prepare('UPDATE rooms SET name=?, price=?, facilities=?, status=?, photo=COALESCE(?, photo) WHERE id=?')
                ->execute([$name, $price, $facilities, $status, $photo, $rid]);
            flash_set('success', 'Kamar diperbarui.');
        } else {
            $pdo->prepare('INSERT INTO rooms (kos_id, name, price, facilities, status, photo) VALUES (?,?,?,?,?,?)')
                ->execute([$kosId, $name, $price, $facilities, $status, $photo]);
            flash_set('success', 'Kamar ditambahkan.');
        }
        log_activity((int)$u['id'], "Pemilik mengelola kamar {$name} di {$kos['name']}");
        redirect('owner/rooms.php?kos=' . $kosId);
    }
}

page_start($room ? 'Edit Kamar' : 'Tambah Kamar', 'rooms.php', ['<link href="' . BASE_URL . 'owner/christmas.css" rel="stylesheet">']);
?>
<a href="rooms.php?kos=<?= $kosId ?>" class="btn btn-link btn-sm text-decoration-none mb-2"><i class="bi bi-arrow-left"></i> Kembali</a>
<div class="card border-0 shadow-sm" style="max-width:640px"><div class="card-body">
  <h5 class="fw-bold mb-3"><?= $room ? 'Edit Kamar' : 'Tambah Kamar' ?> — <?= e($kos['name']) ?></h5>
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <div class="mb-2"><label class="form-label">Nama / Nomor Kamar *</label><input type="text" name="name" value="<?= e($room['name'] ?? '') ?>" class="form-control" required placeholder="Kamar 101"></div>
    <div class="mb-2"><label class="form-label">Harga per Bulan *</label>
      <div class="input-group"><span class="input-group-text">Rp</span>
      <input type="number" name="price" value="<?= e($room['price'] ?? '') ?>" class="form-control" required min="1000" step="1000"></div></div>
    <div class="mb-2"><label class="form-label">Fasilitas Kamar (pisahkan dengan koma)</label>
      <input type="text" name="facilities" value="<?= e($room['facilities'] ?? '') ?>" class="form-control" placeholder="AC, Kasur, Lemari, Meja"></div>
    <div class="row g-2 mb-3">
      <div class="col-md-6"><label class="form-label">Status Kamar</label>
        <select name="status" class="form-select">
          <?php foreach (['available'=>'Tersedia','occupied'=>'Terisi','maintenance'=>'Perbaikan'] as $v => $l): ?>
          <option value="<?= $v ?>" <?= ($room['status'] ?? '') === $v ? 'selected' : '' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select></div>
      <div class="col-md-6"><label class="form-label">Foto Kamar</label>
        <?php if (!empty($room['photo'])):
          $curRoomPhoto = preg_match('#^https?://#i', $room['photo']) || str_starts_with($room['photo'], '/')
              ? $room['photo']
              : '../' . ltrim($room['photo'], '/');
        ?>
        <div class="mb-2"><img src="<?= e($curRoomPhoto) ?>" alt="Foto Kamar" style="height:80px;width:110px;object-fit:cover;border-radius:.5rem" onerror="this.style.display='none'"></div>
        <?php endif; ?>
        <input type="file" name="photo" accept="image/*" class="form-control"></div>
    </div>
    <button class="btn btn-primary rounded-pill"><i class="bi bi-save"></i> Simpan</button>
  </form>
</div></div>
<?php
$navPhoto = current_user()['photo'] ?? '';
$navPhotoJs = [];
if ($navPhoto && !preg_match('#^https?://#i', $navPhoto) && !str_starts_with($navPhoto, '/')) {
    $navPhotoJs[] = '<script>document.querySelectorAll(".nav-avatar img").forEach(function(img){img.src=' . json_encode('../' . ltrim($navPhoto, '/'), JSON_UNESCAPED_SLASHES) . ';});</script>';
}
page_end($navPhotoJs);
?>
