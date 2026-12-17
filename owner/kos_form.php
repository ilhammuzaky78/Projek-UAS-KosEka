<?php
/** Tambah / Edit Kos (pemilik) */
require_once __DIR__ . '/../includes/layout.php';
require_role('owner');
$u = current_user();

$id = (int)($_GET['id'] ?? 0);
$kos = null;
if ($id) {
    $st = $pdo->prepare('SELECT * FROM kos WHERE id = ? AND owner_id = ?');
    $st->execute([$id, $u['id']]);
    $kos = $st->fetch();
    if (!$kos) { flash_set('error', 'Kos tidak ditemukan.'); redirect('owner/kos.php'); }
}

$cats = $pdo->query('SELECT * FROM categories ORDER BY id')->fetchAll();
$facs = $pdo->query('SELECT * FROM facilities ORDER BY name')->fetchAll();
$myFacs = [];
$photos = [];
if ($kos) {
    $st = $pdo->prepare('SELECT facility_id FROM kos_facilities WHERE kos_id = ?');
    $st->execute([$id]); $myFacs = $st->fetchAll(PDO::FETCH_COLUMN);
    $st = $pdo->prepare('SELECT * FROM kos_photos WHERE kos_id = ?');
    $st->execute([$id]); $photos = $st->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['act'] ?? '';
    if ($act === 'photo_del' && $kos) {
        $pid = (int)$_POST['pid'];
        $st = $pdo->prepare('SELECT photo FROM kos_photos WHERE id = ? AND kos_id = ?');
        $st->execute([$pid, $id]);
        delete_upload($st->fetchColumn());
        $pdo->prepare('DELETE FROM kos_photos WHERE id = ?')->execute([$pid]);
        flash_set('success', 'Foto dihapus.');
        redirect('owner/kos_form.php?id=' . $id);
    }
    if ($act === 'save') {
        $data = [
            trim($_POST['name'] ?? ''), (int)$_POST['category_id'], $_POST['type'] ?? 'campur',
            trim($_POST['address'] ?? ''), trim($_POST['city'] ?? ''), trim($_POST['province'] ?? 'DI Yogyakarta'),
            trim($_POST['description'] ?? ''), trim($_POST['rules'] ?? ''),
            $_POST['latitude'] !== '' ? (float)$_POST['latitude'] : null,
            $_POST['longitude'] !== '' ? (float)$_POST['longitude'] : null,
        ];
        if (!$data[0] || !$data[3] || !$data[4]) {
            flash_set('error', 'Nama, alamat, dan kota wajib diisi.');
        } else {
            if ($kos) {
                $pdo->prepare('UPDATE kos SET name=?, category_id=?, type=?, address=?, city=?, province=?, description=?, rules=?, latitude=?, longitude=? WHERE id = ?')
                    ->execute([...$data, $id]);
                $kosId = $id;
                flash_set('success', 'Data kos diperbarui.');
            } else {
                $pdo->prepare("INSERT INTO kos (owner_id, name, category_id, type, address, city, province, description, rules, latitude, longitude)
                               VALUES (?,?,?,?,?,?,?,?,?,?,?)")
                    ->execute([$u['id'], ...$data]);
                $kosId = (int)$pdo->lastInsertId();
                flash_set('success', 'Kos ditambahkan, menunggu verifikasi admin.');
            }
            // fasilitas
            $pdo->prepare('DELETE FROM kos_facilities WHERE kos_id = ?')->execute([$kosId]);
            $ins = $pdo->prepare('INSERT INTO kos_facilities (kos_id, facility_id) VALUES (?,?)');
            foreach ((array)($_POST['facilities'] ?? []) as $fid) $ins->execute([$kosId, (int)$fid]);
            // foto
            $files = $_FILES['photos'] ?? null;
            if ($files && is_array($files['name'])) {
                $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'jfif', 'gif'];
                foreach ($files['name'] as $i => $nm) {
                    $err = $files['error'][$i] ?? UPLOAD_ERR_NO_FILE;
                    if ($err === UPLOAD_ERR_NO_FILE) continue;
                    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
                        flash_set('error', "Foto \"{$nm}\" gagal diunggah: ukuran file melebihi batas server (" . ini_get('upload_max_filesize') . ").");
                        continue;
                    }
                    if ($err !== UPLOAD_ERR_OK) {
                        flash_set('error', "Foto \"{$nm}\" gagal diunggah (kode error: {$err}).");
                        continue;
                    }
                    $rel = handle_upload([
                        'name' => $nm,
                        'type' => $files['type'][$i],
                        'tmp_name' => $files['tmp_name'][$i],
                        'error' => 0,
                        'size' => $files['size'][$i],
                    ], 'kos', $allowedExt);
                    if ($rel) {
                        $pdo->prepare('INSERT INTO kos_photos (kos_id, photo) VALUES (?,?)')->execute([$kosId, $rel]);
                    } else {
                        flash_set('error', "Foto \"{$nm}\" gagal disimpan: gunakan format JPG/JPEG/PNG/WEBP/JFIF maksimal 3MB.");
                    }
                }
            }
            if (!$kos) { log_activity((int)$u['id'], "Pemilik menambahkan data kos baru: {$data[0]}"); redirect('owner/kos.php'); }
            log_activity((int)$u['id'], "Pemilik mengubah data kos {$data[0]}");
            redirect('owner/kos_form.php?id=' . $kosId);
        }
    }
}

page_start($kos ? 'Edit Kos' : 'Tambah Kos', $kos ? 'kos.php' : 'kos_form.php', ['<link href="' . BASE_URL . 'owner/christmas.css" rel="stylesheet">']);
?>
<a href="kos.php" class="btn btn-link btn-sm text-decoration-none mb-2"><i class="bi bi-arrow-left"></i> Kembali</a>
<div class="card border-0 shadow-sm"><div class="card-body">
  <h5 class="fw-bold mb-3"><i class="bi bi-house-add"></i> <?= $kos ? 'Edit Kos: ' . e($kos['name']) : 'Tambah Kos Baru' ?></h5>
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="act" value="save">
    <div class="row g-3">
      <div class="col-md-7">
        <div class="mb-2"><label class="form-label">Nama Kos *</label><input type="text" name="name" value="<?= e($kos['name'] ?? '') ?>" class="form-control" required></div>
        <div class="row g-2 mb-2">
          <div class="col-md-4"><label class="form-label">Tipe Kos *</label>
            <select name="type" class="form-select">
              <?php foreach (['putra'=>'Putra','putri'=>'Putri','campur'=>'Campur'] as $v => $l): ?>
              <option value="<?= $v ?>" <?= ($kos['type'] ?? '') === $v ? 'selected' : '' ?>><?= $l ?></option>
              <?php endforeach; ?>
            </select></div>
          <div class="col-md-8"><label class="form-label">Kategori</label>
            <select name="category_id" class="form-select">
              <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= ($kos['category_id'] ?? 1) == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
            </select></div>
        </div>
        <div class="mb-2"><label class="form-label">Alamat Lengkap *</label><input type="text" name="address" value="<?= e($kos['address'] ?? '') ?>" class="form-control" required></div>
        <div class="row g-2 mb-2">
          <div class="col-md-5"><label class="form-label">Kota *</label><input type="text" name="city" value="<?= e($kos['city'] ?? '') ?>" class="form-control" required></div>
          <div class="col-md-7"><label class="form-label">Provinsi</label><input type="text" name="province" value="<?= e($kos['province'] ?? 'DI Yogyakarta') ?>" class="form-control"></div>
        </div>
        <div class="row g-2 mb-2">
          <div class="col-6"><label class="form-label">Latitude (opsional)</label><input type="text" name="latitude" value="<?= e($kos['latitude'] ?? '') ?>" class="form-control" placeholder="-7.7622200"></div>
          <div class="col-6"><label class="form-label">Longitude (opsional)</label><input type="text" name="longitude" value="<?= e($kos['longitude'] ?? '') ?>" class="form-control" placeholder="110.4138000"></div>
        </div>
        <div class="mb-2"><label class="form-label">Deskripsi</label><textarea name="description" rows="3" class="form-control"><?= e($kos['description'] ?? '') ?></textarea></div>
        <div class="mb-2"><label class="form-label">Peraturan Kos</label><textarea name="rules" rows="3" class="form-control"><?= e($kos['rules'] ?? '') ?></textarea></div>
        <div class="mb-2"><label class="form-label">Foto Kos (bisa lebih dari satu)</label><input type="file" name="photos[]" multiple accept="image/*" class="form-control"><div class="form-text">Format JPG/PNG/WEBP/JFIF, ukuran maksimal <?= e(ini_get('upload_max_filesize')) ?> per file.</div></div>
      </div>
      <div class="col-md-5">
        <label class="form-label fw-bold">Fasilitas Kos</label>
        <div class="border rounded p-3" style="max-height:300px;overflow-y:auto">
          <?php foreach ($facs as $f): ?>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="facilities[]" value="<?= $f['id'] ?>" id="cf<?= $f['id'] ?>" <?= in_array($f['id'], $myFacs) ? 'checked' : '' ?>>
            <label class="form-check-label" for="cf<?= $f['id'] ?>"><i class="bi bi-<?= e($f['icon']) ?>"></i> <?= e($f['name']) ?></label>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
    <hr>
    <button class="btn btn-primary rounded-pill"><i class="bi bi-save"></i> <?= $kos ? 'Simpan Perubahan' : 'Daftarkan Kos (Menunggu Verifikasi)' ?></button>
  </form>

  <?php if ($photos): ?>
  <hr><h6 class="fw-bold">Foto Tersimpan</h6>
  <div class="d-flex flex-wrap gap-2">
    <?php foreach ($photos as $p):
      $pSrc = preg_match('#^https?://#i', $p['photo']) || str_starts_with($p['photo'], '/')
          ? $p['photo']
          : '../' . ltrim($p['photo'], '/');
    ?>
    <div class="position-relative">
      <img src="<?= e($pSrc) ?>" style="height:80px;width:110px;object-fit:cover;border-radius:.5rem">
      <form method="post" class="position-absolute top-0 end-0">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="act" value="photo_del"><input type="hidden" name="pid" value="<?= $p['id'] ?>">
        <button class="btn btn-sm btn-danger py-0 px-1"><i class="bi bi-x"></i></button>
      </form>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div></div>
<?php
$navPhoto = current_user()['photo'] ?? '';
$navPhotoJs = [];
if ($navPhoto && !preg_match('#^https?://#i', $navPhoto) && !str_starts_with($navPhoto, '/')) {
    $navPhotoJs[] = '<script>document.querySelectorAll(".nav-avatar img").forEach(function(img){img.src=' . json_encode('../' . ltrim($navPhoto, '/'), JSON_UNESCAPED_SLASHES) . ';});</script>';
}
page_end($navPhotoJs);
?>
