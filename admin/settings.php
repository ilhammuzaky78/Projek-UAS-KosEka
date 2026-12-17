<?php

/** Pengaturan Website (admin): info site, banner, notifikasi */
require_once __DIR__ . '/../includes/layout.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $act = $_POST['act'] ?? '';
  if ($act === 'info') {
    foreach (['site_name', 'site_tagline', 'site_desc', 'contact_email', 'contact_phone', 'help_content'] as $key) {
      setting_save($key, trim($_POST[$key] ?? ''));
    }
    flash_set('success', 'Informasi website disimpan.');
  } elseif ($act === 'notif') {
    setting_save('notif_enabled', ($_POST['notif_enabled'] ?? '0') === '1' ? '1' : '0');
    flash_set('success', 'Pengaturan notifikasi disimpan.');
  } elseif ($act === 'banner_add') {
    $img = handle_upload($_FILES['image'] ?? null, 'banner');
    $pdo->prepare('INSERT INTO banners (title, image, link, is_active) VALUES (?,?,?,1)')
      ->execute([trim($_POST['title'] ?? 'Banner'), $img, trim($_POST['link'] ?? '') ?: 'search.php']);
    flash_set('success', 'Banner ditambahkan.');
  } elseif ($act === 'banner_toggle') {
    $id = (int)$_POST['id'];
    $pdo->prepare('UPDATE banners SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
    flash_set('success', 'Status banner diubah.');
  } elseif ($act === 'banner_del') {
    $id = (int)$_POST['id'];
    $st = $pdo->prepare('SELECT image FROM banners WHERE id = ?');
    $st->execute([$id]);
    delete_upload($st->fetchColumn());
    $pdo->prepare('DELETE FROM banners WHERE id = ?')->execute([$id]);
    flash_set('success', 'Banner dihapus.');
  }
  log_activity(null, 'Admin mengubah pengaturan website');
  redirect('admin/settings.php');
}

$banners = $pdo->query('SELECT * FROM banners ORDER BY id DESC')->fetchAll();

page_start('Pengaturan Website', 'settings.php', ['<link href="' . BASE_URL . 'admin/christmas.css" rel="stylesheet">', !empty(current_user()['photo']) ? '<script defer src="' . BASE_URL . 'admin/avatar-fix.js" data-admin-avatar="' . e(str_starts_with(current_user()['photo'], 'http') ? current_user()['photo'] : BASE_URL . ltrim(current_user()['photo'], '/')) . '"></script>' : '']);
?>
<div class="row g-3">
  <div class="col-lg-7">
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <h6 class="fw-bold mb-3"><i class="bi bi-globe"></i> Informasi Website</h6>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="act" value="info">
          <div class="mb-2"><label class="form-label small">Nama Website</label><input type="text" name="site_name" value="<?= e(setting('site_name')) ?>" class="form-control"></div>
          <div class="mb-2"><label class="form-label small">Tagline</label><input type="text" name="site_tagline" value="<?= e(setting('site_tagline')) ?>" class="form-control"></div>
          <div class="mb-2"><label class="form-label small">Deskripsi</label><textarea name="site_desc" rows="2" class="form-control"><?= e(setting('site_desc')) ?></textarea></div>
          <div class="row g-2 mb-2">
            <div class="col-md-6"><label class="form-label small">Email Kontak</label><input type="text" name="contact_email" value="<?= e(setting('contact_email')) ?>" class="form-control"></div>
            <div class="col-md-6"><label class="form-label small">Telepon Kontak</label><input type="text" name="contact_phone" value="<?= e(setting('contact_phone')) ?>" class="form-control"></div>
          </div>
          <div class="mb-3"><label class="form-label small">Isi Halaman Bantuan</label><textarea name="help_content" rows="6" class="form-control"><?= e(setting('help_content')) ?></textarea></div>
          <button class="btn btn-primary rounded-pill"><i class="bi bi-save"></i> Simpan</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <h6 class="fw-bold mb-3"><i class="bi bi-bell"></i> Notifikasi Sistem</h6>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="act" value="notif">
          <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" name="notif_enabled" value="1" id="nf" <?= setting('notif_enabled', '1') === '1' ? 'checked' : '' ?>>
            <label class="form-check-label" for="nf">Aktifkan notifikasi untuk pengguna (email/pemberitahuan dalam aplikasi)</label>
          </div>
          <button class="btn btn-primary rounded-pill"><i class="bi bi-save"></i> Simpan</button>
        </form>
      </div>
    </div>
    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <h6 class="fw-bold mb-3"><i class="bi bi-image"></i> Banner Promosi</h6>
        <form method="post" enctype="multipart/form-data" class="mb-3">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="act" value="banner_add">
          <div class="mb-2"><input type="text" name="title" class="form-control" placeholder="Judul banner" required></div>
          <div class="mb-2"><input type="url" name="link" class="form-control" placeholder="Link tujuan (opsional)"></div>
          <div class="mb-2"><input type="file" name="image" class="form-control" accept="image/*"></div>
          <button class="btn btn-primary btn-sm rounded-pill"><i class="bi bi-plus-lg"></i> Tambah Banner</button>
        </form>
        <table class="table table-sm align-middle">
          <thead>
            <tr>
              <th>Banner</th>
              <th>Aktif</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($banners as $b): ?>
              <tr>
                <td><b class="small d-block"><?= e($b['title']) ?></b>
                  <?php if ($b['image']): ?><img src="<?= BASE_URL . e($b['image']) ?>" style="height:40px;border-radius:.3rem"><?php endif; ?></td>
                <td><?= $b['is_active'] ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-secondary">Nonaktif</span>' ?></td>
                <td>
                  <form method="post" class="d-inline"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="id" value="<?= $b['id'] ?>">
                    <button name="act" value="banner_toggle" class="btn btn-sm btn-outline-primary"><i class="bi bi-toggle-on"></i></button>
                  </form>
                  <form method="post" class="d-inline" onsubmit="return confirm('Hapus banner?')"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="id" value="<?= $b['id'] ?>">
                    <button name="act" value="banner_del" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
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
<?php page_end(); ?>