<?php

/** Manajemen Kategori, Fasilitas & Tipe Kos (admin) */
require_once __DIR__ . '/../includes/layout.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $act = $_POST['act'] ?? '';
  if ($act === 'cat_add') {
    $name = trim($_POST['name'] ?? '');
    if ($name) {
      $pdo->prepare('INSERT IGNORE INTO categories (name) VALUES (?)')->execute([$name]);
      flash_set('success', 'Kategori ditambahkan.');
    }
  } elseif ($act === 'cat_edit') {
    $id = (int)$_POST['id'];
    $name = trim($_POST['name'] ?? '');
    if ($name) {
      $pdo->prepare('UPDATE categories SET name=? WHERE id=?')->execute([$name, $id]);
      flash_set('success', 'Kategori diubah.');
    }
  } elseif ($act === 'cat_del') {
    $id = (int)$_POST['id'];
    try {
      $pdo->prepare('DELETE FROM categories WHERE id=?')->execute([$id]);
      flash_set('success', 'Kategori dihapus.');
    } catch (Exception) {
      flash_set('error', 'Kategori masih dipakai data kos.');
    }
  } elseif ($act === 'fac_add') {
    $name = trim($_POST['name'] ?? '');
    $icon = trim($_POST['icon'] ?? '') ?: 'check';
    if ($name) {
      $pdo->prepare('INSERT IGNORE INTO facilities (name, icon) VALUES (?,?)')->execute([$name, $icon]);
      flash_set('success', 'Fasilitas ditambahkan.');
    }
  } elseif ($act === 'fac_edit') {
    $id = (int)$_POST['id'];
    $name = trim($_POST['name'] ?? '');
    $icon = trim($_POST['icon'] ?? '') ?: 'check';
    if ($name) {
      $pdo->prepare('UPDATE facilities SET name=?, icon=? WHERE id=?')->execute([$name, $icon, $id]);
      flash_set('success', 'Fasilitas diubah.');
    }
  } elseif ($act === 'fac_del') {
    $id = (int)$_POST['id'];
    try {
      $pdo->prepare('DELETE FROM facilities WHERE id=?')->execute([$id]);
      flash_set('success', 'Fasilitas dihapus.');
    } catch (Exception) {
      flash_set('error', 'Fasilitas masih dipakai data kos.');
    }
  }
  redirect('admin/categories.php');
}

$cats = $pdo->query('SELECT c.*, (SELECT COUNT(*) FROM kos k WHERE k.category_id = c.id) used FROM categories c ORDER BY id')->fetchAll();
$facs = $pdo->query('SELECT f.*, (SELECT COUNT(*) FROM kos_facilities kf WHERE kf.facility_id = f.id) used FROM facilities f ORDER BY name')->fetchAll();

page_start('Kategori & Fasilitas', 'categories.php', ['<link href="' . BASE_URL . 'admin/christmas.css" rel="stylesheet">', !empty(current_user()['photo']) ? '<script defer src="' . BASE_URL . 'admin/avatar-fix.js" data-admin-avatar="' . e(str_starts_with(current_user()['photo'], 'http') ? current_user()['photo'] : BASE_URL . ltrim(current_user()['photo'], '/')) . '"></script>' : '']);
?>
<div class="row g-3">
  <div class="col-lg-6">
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <h6 class="fw-bold">Kategori Kos</h6>
        <form method="post" class="d-flex gap-2 mb-3">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="act" value="cat_add">
          <input type="text" name="name" class="form-control" placeholder="Nama kategori baru" required>
          <button class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah</button>
        </form>
        <table class="table align-middle">
          <thead>
            <tr>
              <th>Kategori</th>
              <th>Dipakai</th>
              <th style="width:150px">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($cats as $c): ?>
              <tr>
                <td>
                  <form method="post" class="d-flex gap-1" id="catf<?= $c['id'] ?>">
                    <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="act" value="cat_edit"><input type="hidden" name="id" value="<?= $c['id'] ?>">
                    <input type="text" name="name" value="<?= e($c['name']) ?>" class="form-control form-control-sm">
                  </form>
                </td>
                <td><?= (int)$c['used'] ?> kos</td>
                <td>
                  <button type="submit" form="catf<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-save"></i></button>
                  <form method="post" class="d-inline" onsubmit="return confirm('Hapus kategori ini?')">
                    <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="act" value="cat_del"><input type="hidden" name="id" value="<?= $c['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <h6 class="fw-bold">Daftar Fasilitas</h6>
        <form method="post" class="row g-2 mb-3">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="act" value="fac_add">
          <div class="col-7"><input type="text" name="name" class="form-control" placeholder="Nama fasilitas" required></div>
          <div class="col-3"><input type="text" name="icon" class="form-control" placeholder="Icon (bootstrap-icons)" value="check"></div>
          <div class="col-2"><button class="btn btn-primary w-100"><i class="bi bi-plus-lg"></i></button></div>
        </form>
        <table class="table align-middle">
          <thead>
            <tr>
              <th>Fasilitas</th>
              <th>Icon</th>
              <th>Dipakai</th>
              <th style="width:150px">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($facs as $f): ?>
              <tr>
                <td>
                  <form method="post" id="facf<?= $f['id'] ?>">
                    <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="act" value="fac_edit"><input type="hidden" name="id" value="<?= $f['id'] ?>">
                    <input type="text" name="name" value="<?= e($f['name']) ?>" class="form-control form-control-sm" style="width:180px">
                  </form>
                </td>
                <td><input form="facf<?= $f['id'] ?>" type="text" name="icon" value="<?= e($f['icon']) ?>" class="form-control form-control-sm" style="width:100px"></td>
                <td><?= (int)$f['used'] ?> kos</td>
                <td>
                  <button type="submit" form="facf<?= $f['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-save"></i></button>
                  <form method="post" class="d-inline" onsubmit="return confirm('Hapus fasilitas ini?')">
                    <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="act" value="fac_del"><input type="hidden" name="id" value="<?= $f['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body">
    <h6 class="fw-bold mb-2">Tipe Kos (bawaan sistem)</h6>
    <div class="d-flex gap-2">
      <span class="badge bg-primary fs-6">Putra</span>
      <span class="badge bg-danger fs-6">Putri</span>
      <span class="badge bg-success fs-6">Campur</span>
    </div>
  </div>
</div>
<?php page_end(); ?>