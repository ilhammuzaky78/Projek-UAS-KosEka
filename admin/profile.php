<?php

/** Profil Admin */
require_once __DIR__ . '/../includes/layout.php';
require_role('admin');
$u = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $act = $_POST['act'] ?? '';
  if ($act === 'profile') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $photo = handle_upload($_FILES['photo'] ?? null, 'profile');
    if ($name && $email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $st = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
      $st->execute([$email, $u['id']]);
      if ($st->fetch()) flash_set('error', 'Email sudah dipakai akun lain.');
      else {
        if ($photo) {
          delete_upload($u['photo']);
        }
        $pdo->prepare('UPDATE users SET name=?, email=?, phone=?, photo=COALESCE(?, photo) WHERE id=?')
          ->execute([$name, $email, $phone, $photo, $u['id']]);
        flash_set('success', 'Profil diperbarui.');
      }
    } else flash_set('error', 'Data tidak valid.');
  } elseif ($act === 'password') {
    $cur = $_POST['current'] ?? '';
    $new = $_POST['new'] ?? '';
    $conf = $_POST['confirm'] ?? '';
    if (!password_verify($cur, $u['password'])) flash_set('error', 'Password saat ini salah.');
    elseif (strlen($new) < 6) flash_set('error', 'Password baru minimal 6 karakter.');
    elseif ($new !== $conf) flash_set('error', 'Konfirmasi password tidak sama.');
    else {
      $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($new, PASSWORD_DEFAULT), $u['id']]);
      flash_set('success', 'Password berhasil diubah.');
    }
  }
  redirect('admin/profile.php');
}

page_start('Profil Admin', 'profile.php', ['<link href="' . BASE_URL . 'admin/christmas.css" rel="stylesheet">', !empty(current_user()['photo']) ? '<script defer src="' . BASE_URL . 'admin/avatar-fix.js" data-admin-avatar="' . e(str_starts_with(current_user()['photo'], 'http') ? current_user()['photo'] : BASE_URL . ltrim(current_user()['photo'], '/')) . '"></script>' : '']);
?>
<div class="row g-3">
  <div class="col-lg-6">
    <div class="card border-0 shadow-sm mb-3 overflow-hidden">
      <div class="xmas-profile-cover"></div>
      <div class="card-body pt-0">
        <form method="post" enctype="multipart/form-data">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="act" value="profile">
          <div class="text-center mb-3">
            <img src="<?= e($u['photo'] ? (str_starts_with($u['photo'], 'http') ? $u['photo'] : BASE_URL . ltrim($u['photo'], '/')) : 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/icons/person-circle.svg') ?>" style="width:94px;height:94px;border-radius:50%;object-fit:cover" class="mb-2 xmas-profile-avatar">
            <h6 class="fw-bold mb-2"><i class="bi bi-person-gear"></i> Informasi Profil</h6>
            <input type="file" name="photo" class="form-control form-control-sm" accept="image/*">
          </div>
          <div class="mb-2"><label class="form-label small">Nama</label><input type="text" name="name" value="<?= e($u['name']) ?>" class="form-control" required></div>
          <div class="mb-2"><label class="form-label small">Email</label><input type="email" name="email" value="<?= e($u['email']) ?>" class="form-control" required></div>
          <div class="mb-3"><label class="form-label small">No. Telepon</label><input type="text" name="phone" value="<?= e($u['phone'] ?? '') ?>" class="form-control"></div>
          <button class="btn btn-primary rounded-pill"><i class="bi bi-save"></i> Simpan Profil</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <h6 class="fw-bold mb-3"><i class="bi bi-key"></i> Ubah Password</h6>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="act" value="password">
          <div class="mb-2"><label class="form-label small">Password Saat Ini</label><input type="password" name="current" class="form-control" required></div>
          <div class="mb-2"><label class="form-label small">Password Baru</label><input type="password" name="new" class="form-control" required minlength="6"></div>
          <div class="mb-3"><label class="form-label small">Ulangi Password Baru</label><input type="password" name="confirm" class="form-control" required></div>
          <button class="btn btn-warning rounded-pill"><i class="bi bi-shield-lock"></i> Ubah Password</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php page_end(); ?>